<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ErreurApplication;
use PDO;
use Throwable;

final class SimulationPaiementLivreService
{
    private const METHODES = [
        'orange_money' => 'Orange Money',
        'mtn_money' => 'MTN Mobile Money',
        'wave' => 'Wave',
        'moov_money' => 'Moov Money',
        'visa' => 'Visa',
        'mastercard' => 'Mastercard',
        'virement' => 'Virement bancaire',
        'paiement_livraison' => 'Paiement à la livraison',
    ];

    public function __construct(private readonly PDO $connexion)
    {
    }

    public static function methodes(): array
    {
        return self::METHODES;
    }

    public function commande(string $numeroCommande, ?int $utilisateurId, ?string $jetonInvite = null): array
    {
        $commande = $this->chargerCommande($numeroCommande);
        $this->verifierAcces($commande, $utilisateurId, $jetonInvite);

        return $this->ajouterArticles($commande);
    }

    public function commandeInvite(string $jetonInvite): array
    {
        $commande = $this->commandeParJeton($jetonInvite);
        if ($commande === null) {
            throw new ErreurApplication('Le lien sécurisé de cette commande est invalide ou expiré.', 404);
        }

        return $this->ajouterArticles($commande);
    }

    public function simuler(
        string $numeroCommande,
        ?int $utilisateurId,
        ?string $jetonInvite,
        string $methode,
        string $scenario,
        string $cleIdempotence
    ): array {
        ModePaiementService::exigerSimulation();
        if (!isset(self::METHODES[$methode])
            || !in_array($scenario, ['success', 'failed', 'cancelled'], true)
            || preg_match('/^[a-f0-9]{64}$/', $cleIdempotence) !== 1) {
            throw new ErreurApplication('Les paramètres de la simulation sont invalides.', 422);
        }

        $this->connexion->beginTransaction();
        try {
            $commande = $this->ajouterArticles($this->chargerCommande($numeroCommande, true));
            $this->verifierAcces($commande, $utilisateurId, $jetonInvite);
            $simulationExistante = $this->simulationParCle($cleIdempotence);
            if ($simulationExistante !== null) {
                if ((int) $simulationExistante['commande_id'] !== (int) $commande['id']) {
                    throw new ErreurApplication('Cette clé de simulation a déjà été utilisée.', 409);
                }
                $this->connexion->commit();
                return $simulationExistante;
            }

            if ($commande['statut_paiement'] === 'simule') {
                $reussite = $this->simulationReussie((int) $commande['id']);
                if ($reussite !== null) {
                    $this->connexion->commit();
                    return $reussite;
                }
                throw new ErreurApplication('Le statut de cette commande ne permet plus de simulation.', 409);
            }
            if (!in_array($commande['statut_paiement'], ['en_attente', 'echoue'], true)
                || (float) $commande['montant_total'] <= 0) {
                throw new ErreurApplication('Cette commande ne peut pas être payée en simulation.', 409);
            }

            $contientPhysique = false;
            foreach ($commande['articles'] as $article) {
                $contientPhysique = $contientPhysique || $article['format_livre'] === 'physique';
            }
            if ($methode === 'paiement_livraison' && !$contientPhysique) {
                throw new ErreurApplication('Le paiement à la livraison est réservé aux commandes physiques.', 422);
            }

            $statutSimulation = match ($scenario) {
                'success' => 'simulated_success',
                'failed' => 'simulated_failed',
                default => 'simulated_cancelled',
            };
            $reference = 'SIM-' . gmdate('Ymd') . '-' . strtoupper(bin2hex(random_bytes(6)));
            $creation = $this->connexion->prepare(
                "INSERT INTO simulations_paiement
                 (commande_id, reference_transaction, methode, montant, devise, mode, statut, cle_idempotence)
                 VALUES (:commande, :reference, :methode, :montant, :devise, 'simulation', :statut, :cle)"
            );
            $creation->execute([
                'commande' => $commande['id'],
                'reference' => $reference,
                'methode' => $methode,
                'montant' => $commande['montant_total'],
                'devise' => $commande['devise'],
                'statut' => $statutSimulation,
                'cle' => $cleIdempotence,
            ]);
            $simulationId = (int) $this->connexion->lastInsertId();

            if ($scenario === 'success') {
                $this->connexion->prepare(
                    "UPDATE commandes
                     SET statut = 'confirmee', statut_paiement = 'simule', updated_at = :updated
                     WHERE id = :id"
                )->execute(['id' => $commande['id'], 'updated' => gmdate('Y-m-d H:i:s')]);
                $this->accorderAccesNumerique($commande);
                $this->connexion->prepare(
                    "INSERT INTO historique_commandes
                     (commande_id, ancien_statut, nouveau_statut, commentaire, modifie_par)
                     VALUES (:commande, :ancien, 'confirmee',
                             'Simulation réussie; aucun paiement réel n’a été effectué.', :utilisateur)"
                )->execute([
                    'commande' => $commande['id'],
                    'ancien' => $commande['statut'],
                    'utilisateur' => $utilisateurId,
                ]);
                $this->mettreEnFileConfirmation($commande, $reference, $jetonInvite);
            } elseif ($scenario === 'failed') {
                $this->connexion->prepare(
                    "UPDATE commandes SET statut_paiement = 'echoue', updated_at = :updated WHERE id = :id"
                )->execute(['id' => $commande['id'], 'updated' => gmdate('Y-m-d H:i:s')]);
            } else {
                $this->connexion->prepare(
                    "UPDATE commandes SET statut_paiement = 'en_attente', updated_at = :updated WHERE id = :id"
                )->execute(['id' => $commande['id'], 'updated' => gmdate('Y-m-d H:i:s')]);
            }

            $this->connexion->commit();

            return [
                'id' => $simulationId,
                'commande_id' => (int) $commande['id'],
                'reference_transaction' => $reference,
                'methode' => $methode,
                'montant' => (float) $commande['montant_total'],
                'devise' => $commande['devise'],
                'statut' => $statutSimulation,
            ];
        } catch (Throwable $exception) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $exception;
        }
    }

    public function fichierNumeriqueInvite(string $jetonInvite, int $livreId): ?array
    {
        $commande = $this->commandeParJeton($jetonInvite);
        if ($commande === null || $commande['statut_paiement'] !== 'simule'
            || $this->simulationReussie((int) $commande['id']) === null) {
            throw new ErreurApplication('Un paiement simulé réussi est nécessaire pour accéder à ce livre.', 403);
        }

        $referenceLivre = $this->connexion->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite'
            ? 'article.reference_produit = \'LIVRE:\' || livre.id'
            : 'article.reference_produit = CONCAT(\'LIVRE:\', livre.id)';
        $requete = $this->connexion->prepare(
            "SELECT livre.id, livre.titre, livre.fichier_numerique
             FROM commande_articles article
             INNER JOIN livres livre ON {$referenceLivre}
             WHERE article.commande_id = :commande AND article.format_livre = 'numerique'
               AND livre.id = :livre AND livre.statut = 'publie' LIMIT 1"
        );
        $requete->execute(['commande' => $commande['id'], 'livre' => $livreId]);
        $livre = $requete->fetch(PDO::FETCH_ASSOC);

        return $livre ?: null;
    }

    private function chargerCommande(string $numeroCommande, bool $verrouiller = false): array
    {
        $sql = 'SELECT id, utilisateur_id, numero_commande, nom_client, email_client, telephone_client,
                       adresse_livraison, ville_livraison, commune_livraison, quartier_livraison,
                       mode_livraison, sous_total, montant_reduction, frais_livraison, montant_total,
                       devise, statut, statut_paiement, created_at
                FROM commandes WHERE numero_commande = :numero LIMIT 1';
        if ($verrouiller && $this->connexion->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite') {
            $sql .= ' FOR UPDATE';
        }
        $requete = $this->connexion->prepare($sql);
        $requete->execute(['numero' => $numeroCommande]);
        $commande = $requete->fetch(PDO::FETCH_ASSOC);
        if (!$commande) {
            throw new ErreurApplication('Commande introuvable.', 404);
        }

        return $commande;
    }

    private function ajouterArticles(array $commande): array
    {
        $referenceLivre = $this->connexion->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite'
            ? 'article.reference_produit = \'LIVRE:\' || livre.id'
            : 'article.reference_produit = CONCAT(\'LIVRE:\', livre.id)';
        $articles = $this->connexion->prepare(
            "SELECT article.nom_produit, article.reference_produit, article.format_livre,
                    article.quantite, article.prix_unitaire, article.remise, article.total_ligne,
                    livre.id AS livre_id, livre.slug, livre.auteur, livre.couverture
             FROM commande_articles article
             LEFT JOIN livres livre ON {$referenceLivre}
             WHERE article.commande_id = :commande AND article.reference_produit LIKE 'LIVRE:%'
             ORDER BY article.id"
        );
        $articles->execute(['commande' => $commande['id']]);
        $commande['articles'] = $articles->fetchAll(PDO::FETCH_ASSOC);
        if ($commande['articles'] === []) {
            throw new ErreurApplication('Cette commande ne contient aucun livre.', 409);
        }

        $simulation = $this->simulationReussie((int) $commande['id']);
        if ($simulation === null) {
            $requete = $this->connexion->prepare(
                'SELECT reference_transaction, methode, montant, devise, statut, created_at
                 FROM simulations_paiement WHERE commande_id = :commande ORDER BY id DESC LIMIT 1'
            );
            $requete->execute(['commande' => $commande['id']]);
            $simulation = $requete->fetch(PDO::FETCH_ASSOC) ?: null;
        }
        $commande['simulation'] = $simulation;

        return $commande;
    }

    private function verifierAcces(array $commande, ?int $utilisateurId, ?string $jetonInvite): void
    {
        if ($utilisateurId !== null && $commande['utilisateur_id'] !== null
            && (int) $commande['utilisateur_id'] === $utilisateurId) {
            return;
        }
        if (is_string($jetonInvite) && preg_match('/^[a-f0-9]{64}$/', $jetonInvite) === 1) {
            $requete = $this->connexion->prepare(
                'SELECT 1 FROM acces_invite_livres
                 WHERE commande_id = :commande AND jeton_hash = :jeton AND expire_le >= :maintenant'
            );
            $requete->execute([
                'commande' => $commande['id'],
                'jeton' => hash('sha256', $jetonInvite),
                'maintenant' => gmdate('Y-m-d H:i:s'),
            ]);
            if ($requete->fetchColumn() !== false) {
                return;
            }
        }
        throw new ErreurApplication('Commande introuvable.', 404);
    }

    private function commandeParJeton(string $jetonInvite): ?array
    {
        if (preg_match('/^[a-f0-9]{64}$/', $jetonInvite) !== 1) {
            return null;
        }
        $requete = $this->connexion->prepare(
            'SELECT commande.id, commande.utilisateur_id, commande.numero_commande, commande.nom_client,
                    commande.email_client, commande.telephone_client, commande.adresse_livraison,
                    commande.ville_livraison, commande.commune_livraison, commande.quartier_livraison,
                    commande.mode_livraison, commande.sous_total, commande.montant_reduction,
                    commande.frais_livraison, commande.montant_total, commande.devise, commande.statut,
                    commande.statut_paiement, commande.created_at
             FROM acces_invite_livres acces
             INNER JOIN commandes commande ON commande.id = acces.commande_id
             WHERE acces.jeton_hash = :jeton AND acces.expire_le >= :maintenant LIMIT 1'
        );
        $requete->execute([
            'jeton' => hash('sha256', $jetonInvite),
            'maintenant' => gmdate('Y-m-d H:i:s'),
        ]);
        $commande = $requete->fetch(PDO::FETCH_ASSOC);

        return $commande ?: null;
    }

    private function simulationParCle(string $cle): ?array
    {
        $requete = $this->connexion->prepare(
            'SELECT id, commande_id, reference_transaction, methode, montant, devise, statut
             FROM simulations_paiement WHERE cle_idempotence = :cle LIMIT 1'
        );
        $requete->execute(['cle' => $cle]);
        $simulation = $requete->fetch(PDO::FETCH_ASSOC);

        return $simulation ?: null;
    }

    private function simulationReussie(int $commandeId): ?array
    {
        $requete = $this->connexion->prepare(
            "SELECT id, commande_id, reference_transaction, methode, montant, devise, statut, created_at
             FROM simulations_paiement
             WHERE commande_id = :commande AND statut = 'simulated_success'
             ORDER BY id DESC LIMIT 1"
        );
        $requete->execute(['commande' => $commandeId]);
        $simulation = $requete->fetch(PDO::FETCH_ASSOC);

        return $simulation ?: null;
    }

    private function accorderAccesNumerique(array $commande): void
    {
        if ($commande['utilisateur_id'] === null) {
            return;
        }
        $requete = $this->connexion->prepare(
            "SELECT reference_produit FROM commande_articles
             WHERE commande_id = :commande AND format_livre = 'numerique'"
        );
        $requete->execute(['commande' => $commande['id']]);
        $sqlInsertion = $this->connexion->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite'
            ? "INSERT INTO droits_acces_livres (utilisateur_id, livre_id, commande_id, statut)
               VALUES (:utilisateur, :livre, :commande, 'actif')
               ON CONFLICT(commande_id, livre_id) DO NOTHING"
            : "INSERT INTO droits_acces_livres (utilisateur_id, livre_id, commande_id, statut)
               VALUES (:utilisateur, :livre, :commande, 'actif')
               ON DUPLICATE KEY UPDATE id = id";
        $insertion = $this->connexion->prepare($sqlInsertion);
        foreach ($requete->fetchAll(PDO::FETCH_COLUMN) as $reference) {
            if (!is_string($reference) || preg_match('/^LIVRE:([1-9][0-9]*)$/', $reference, $matches) !== 1) {
                throw new ErreurApplication('La référence du livre de la commande est invalide.', 409);
            }
            $insertion->execute([
                'utilisateur' => $commande['utilisateur_id'],
                'livre' => (int) $matches[1],
                'commande' => $commande['id'],
            ]);
        }
    }

    private function mettreEnFileConfirmation(array $commande, string $reference, ?string $jetonInvite): void
    {
        $base = rtrim((string) ($_ENV['APP_URL'] ?? getenv('APP_URL') ?: ''), '/');
        $lien = $jetonInvite !== null
            ? $base . '/commande-invite/' . rawurlencode($jetonInvite)
            : $base . '/paiement-livre/' . rawurlencode((string) $commande['numero_commande']);
        (new EmailQueueService($this->connexion))->mettreEnFile(
            (string) $commande['email_client'],
            'paiement_simule_confirme',
            [
                'prenom' => (string) strtok((string) $commande['nom_client'], ' '),
                'numero_commande' => (string) $commande['numero_commande'],
                'montant' => number_format((float) $commande['montant_total'], 0, ',', ' ') . ' ' . $commande['devise'],
                'reference_transaction' => $reference,
                'lien_commande' => $lien,
            ],
            'transactionnel',
            $commande['utilisateur_id'] !== null ? (int) $commande['utilisateur_id'] : null,
            hash('sha256', 'paiement-simule:' . (int) $commande['id'])
        );
    }

    private function cleProprietaire(?int $utilisateurId, string $identifiantInvite): string
    {
        if ($utilisateurId !== null && $utilisateurId > 0) {
            return hash('sha256', 'utilisateur:' . $utilisateurId);
        }
        if (preg_match('/^[a-f0-9]{48}$/', $identifiantInvite) !== 1) {
            throw new ErreurApplication('La session du panier est invalide.', 422);
        }

        return hash('sha256', 'invite:' . $identifiantInvite);
    }
}
