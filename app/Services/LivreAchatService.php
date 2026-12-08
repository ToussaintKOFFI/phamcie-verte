<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ErreurApplication;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

final class LivreAchatService
{
    public function __construct(private readonly PDO $connexion)
    {
    }

    public function creerCommande(int $utilisateurId, int $livreId, string $cleIdempotence): array
    {
        EtatCheckout::exigerOuvert();
        if ($utilisateurId < 1 || $livreId < 1 || preg_match('/^[a-f0-9]{64}$/', $cleIdempotence) !== 1) {
            throw new ErreurApplication('La demande d’achat est invalide.', 422);
        }

        try {
            $this->connexion->beginTransaction();
            $commandeExistante = $this->commandeParCle($utilisateurId, $cleIdempotence);
            if ($commandeExistante !== null) {
                if ((int) $commandeExistante['livre_id'] !== $livreId) {
                    throw new ErreurApplication('Cette demande d’achat a déjà été utilisée.', 409);
                }
                $this->connexion->commit();
                return $commandeExistante;
            }

            $livreRequete = $this->connexion->prepare(
                "SELECT id, titre, slug, prix, type_livre, fichier_numerique
                 FROM livres
                 WHERE id = :id AND statut = 'publie'
                 FOR UPDATE"
            );
            $livreRequete->execute(['id' => $livreId]);
            $livre = $livreRequete->fetch();
            if (!$livre || !in_array($livre['type_livre'], ['numerique', 'mixte'], true)
                || empty($livre['fichier_numerique'])) {
                throw new ErreurApplication('Ce livre numérique n’est pas disponible à l’achat.', 409);
            }
            try {
                (new LivreFichierService())->cheminAbsolu($livre['fichier_numerique']);
            } catch (RuntimeException $exception) {
                throw new ErreurApplication('Le fichier de ce livre est momentanément indisponible.', 409, $exception);
            }
            if ((float) $livre['prix'] <= 0) {
                throw new ErreurApplication('Ce livre gratuit ne nécessite pas de commande payante.', 409);
            }

            $utilisateurRequete = $this->connexion->prepare(
                "SELECT id, nom, prenom, email, telephone,
                        LEFT(CONCAT(prenom, ' ', nom), 150) AS nom_client
                 FROM utilisateurs
                 WHERE id = :id AND statut = 'actif'
                 LIMIT 1"
            );
            $utilisateurRequete->execute(['id' => $utilisateurId]);
            $utilisateur = $utilisateurRequete->fetch();
            if (!$utilisateur) {
                throw new ErreurApplication('Connectez-vous avec un compte client actif pour acheter ce livre.', 403);
            }

            if ($this->aDroitActif($utilisateurId, $livreId)) {
                throw new ErreurApplication('Ce livre figure déjà dans votre bibliothèque personnelle.', 409);
            }

            $commandePayee = $this->commandePayeePourLivre($utilisateurId, $livreId);
            if ($commandePayee !== null) {
                $this->accorderDroit($utilisateurId, $livreId, (int) $commandePayee['id']);
                $this->connexion->commit();
                return $commandePayee;
            }

            $commandeEnAttente = $this->commandeEnAttentePourLivre($utilisateurId, $livreId);
            if ($commandeEnAttente !== null) {
                $this->connexion->commit();
                return $commandeEnAttente;
            }

            $numeroCommande = 'LIV-' . gmdate('Ymd') . '-' . strtoupper(bin2hex(random_bytes(5)));
            $nomClient = trim($utilisateur['nom_client']);
            $creationCommande = $this->connexion->prepare(
                "INSERT INTO commandes
                 (utilisateur_id, numero_commande, nom_client, email_client, telephone_client,
                  sous_total, montant_reduction, frais_livraison, montant_total, devise,
                  statut, statut_paiement, cle_idempotence, notes)
                 VALUES
                 (:utilisateur, :numero, :nom, :email, :telephone,
                  :sous_total, 0, 0, :montant_total, 'XOF',
                  'en_attente', 'en_attente', :cle, :notes)"
            );
            $creationCommande->execute([
                'utilisateur' => $utilisateurId,
                'numero' => $numeroCommande,
                'nom' => $nomClient,
                'email' => $utilisateur['email'],
                'telephone' => $utilisateur['telephone'] ?? '',
                'sous_total' => $livre['prix'],
                'montant_total' => $livre['prix'],
                'cle' => $cleIdempotence,
                'notes' => 'Achat numérique du livre #' . $livreId,
            ]);
            $commandeId = (int) $this->connexion->lastInsertId();

            $creationLigne = $this->connexion->prepare(
                'INSERT INTO commande_articles
                 (commande_id, produit_id, nom_produit, reference_produit, quantite, prix_unitaire, remise, total_ligne)
                 VALUES (:commande, NULL, :nom, :reference, 1, :prix, 0, :total)'
            );
            $creationLigne->execute([
                'commande' => $commandeId,
                'nom' => $livre['titre'],
                'reference' => 'LIVRE:' . $livreId,
                'prix' => $livre['prix'],
                'total' => $livre['prix'],
            ]);

            $this->connexion->prepare(
                "INSERT INTO historique_commandes
                 (commande_id, ancien_statut, nouveau_statut, commentaire, modifie_par)
                 VALUES (:commande, NULL, 'en_attente', 'Commande numérique créée; aucun paiement n’est encore confirmé.', :utilisateur)"
            )->execute(['commande' => $commandeId, 'utilisateur' => $utilisateurId]);

            $this->connexion->commit();

            return [
                'id' => $commandeId,
                'numero_commande' => $numeroCommande,
                'livre_id' => $livreId,
                'statut' => 'en_attente',
                'statut_paiement' => 'en_attente',
            ];
        } catch (Throwable $exception) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            if ($exception instanceof PDOException && $exception->getCode() === '23000') {
                $commandeExistante = $this->trouverCommandeParCle($utilisateurId, $cleIdempotence);
                if ($commandeExistante !== null && (int) $commandeExistante['livre_id'] === $livreId) {
                    return $commandeExistante;
                }
            }
            throw $exception;
        }
    }

    private function commandeParCle(int $utilisateurId, string $cleIdempotence): ?array
    {
        $requete = $this->connexion->prepare(
            "SELECT commande.id, commande.numero_commande, commande.statut, commande.statut_paiement,
                    ligne.reference_produit
             FROM commandes commande
             INNER JOIN commande_articles ligne ON ligne.commande_id = commande.id
             WHERE commande.utilisateur_id = :utilisateur
               AND commande.cle_idempotence = :cle
             LIMIT 1 FOR UPDATE"
        );
        $requete->execute(['utilisateur' => $utilisateurId, 'cle' => $cleIdempotence]);
        $commande = $requete->fetch();
        if (!$commande) {
            return null;
        }

        $livreId = $this->livreIdDepuisReference($commande['reference_produit']);
        if ($livreId === null) {
            throw new ErreurApplication('Cette clé d’achat ne correspond pas à un livre.', 409);
        }

        return [
            'id' => (int) $commande['id'],
            'numero_commande' => $commande['numero_commande'],
            'livre_id' => $livreId,
            'statut' => $commande['statut'],
            'statut_paiement' => $commande['statut_paiement'],
        ];
    }

    private function commandeEnAttentePourLivre(int $utilisateurId, int $livreId): ?array
    {
        $requete = $this->connexion->prepare(
            "SELECT commande.id, commande.numero_commande, commande.statut, commande.statut_paiement
             FROM commandes commande
             INNER JOIN commande_articles ligne ON ligne.commande_id = commande.id
             WHERE commande.utilisateur_id = :utilisateur
               AND ligne.reference_produit = :reference
               AND commande.statut = 'en_attente'
               AND commande.statut_paiement = 'en_attente'
             ORDER BY commande.id DESC
             LIMIT 1 FOR UPDATE"
        );
        $requete->execute([
            'utilisateur' => $utilisateurId,
            'reference' => 'LIVRE:' . $livreId,
        ]);
        $commande = $requete->fetch();
        if (!$commande) {
            return null;
        }

        return [
            'id' => (int) $commande['id'],
            'numero_commande' => $commande['numero_commande'],
            'livre_id' => $livreId,
            'statut' => $commande['statut'],
            'statut_paiement' => $commande['statut_paiement'],
        ];
    }

    private function commandePayeePourLivre(int $utilisateurId, int $livreId): ?array
    {
        $requete = $this->connexion->prepare(
            "SELECT commande.id, commande.numero_commande, commande.statut, commande.statut_paiement
             FROM commandes commande
             INNER JOIN commande_articles ligne ON ligne.commande_id = commande.id
             WHERE commande.utilisateur_id = :utilisateur
               AND ligne.reference_produit = :reference
               AND commande.statut_paiement = 'paye'
             ORDER BY commande.id DESC
             LIMIT 1 FOR UPDATE"
        );
        $requete->execute([
            'utilisateur' => $utilisateurId,
            'reference' => 'LIVRE:' . $livreId,
        ]);
        $commande = $requete->fetch();
        if (!$commande) {
            return null;
        }

        return [
            'id' => (int) $commande['id'],
            'numero_commande' => $commande['numero_commande'],
            'livre_id' => $livreId,
            'statut' => $commande['statut'],
            'statut_paiement' => $commande['statut_paiement'],
        ];
    }

    private function accorderDroit(int $utilisateurId, int $livreId, int $commandeId): void
    {
        $requete = $this->connexion->prepare(
            "INSERT INTO droits_acces_livres (utilisateur_id, livre_id, commande_id, statut)
             VALUES (:utilisateur, :livre, :commande, 'actif')
             ON DUPLICATE KEY UPDATE id = id"
        );
        $requete->execute([
            'utilisateur' => $utilisateurId,
            'livre' => $livreId,
            'commande' => $commandeId,
        ]);
    }

    private function trouverCommandeParCle(int $utilisateurId, string $cleIdempotence): ?array
    {
        $requete = $this->connexion->prepare(
            'SELECT commande.id, commande.numero_commande, commande.statut, commande.statut_paiement,
                    ligne.reference_produit
             FROM commandes commande
             INNER JOIN commande_articles ligne ON ligne.commande_id = commande.id
             WHERE commande.utilisateur_id = :utilisateur AND commande.cle_idempotence = :cle
             LIMIT 1'
        );
        $requete->execute(['utilisateur' => $utilisateurId, 'cle' => $cleIdempotence]);
        $commande = $requete->fetch();
        if (!$commande) {
            return null;
        }
        $livreId = $this->livreIdDepuisReference($commande['reference_produit']);

        return $livreId === null ? null : [
            'id' => (int) $commande['id'],
            'numero_commande' => $commande['numero_commande'],
            'livre_id' => $livreId,
            'statut' => $commande['statut'],
            'statut_paiement' => $commande['statut_paiement'],
        ];
    }

    private function aDroitActif(int $utilisateurId, int $livreId): bool
    {
        $requete = $this->connexion->prepare(
            "SELECT 1 FROM droits_acces_livres droit
             INNER JOIN utilisateurs utilisateur
               ON utilisateur.id = droit.utilisateur_id AND utilisateur.statut = 'actif'
             LEFT JOIN commandes commande ON commande.id = droit.commande_id
             WHERE droit.utilisateur_id = :utilisateur AND droit.livre_id = :livre
               AND droit.statut = 'actif'
               AND droit.date_debut <= NOW()
               AND (droit.date_fin IS NULL OR droit.date_fin >= NOW())
               AND (
                    droit.commande_id IS NULL
                    OR (commande.utilisateur_id = droit.utilisateur_id AND commande.statut_paiement = 'paye')
               )
             LIMIT 1"
        );
        $requete->execute(['utilisateur' => $utilisateurId, 'livre' => $livreId]);

        return $requete->fetchColumn() !== false;
    }

    private function livreIdDepuisReference(mixed $reference): ?int
    {
        if (!is_string($reference) || preg_match('/^LIVRE:([1-9][0-9]*)$/', $reference, $correspondance) !== 1) {
            return null;
        }

        $livreId = filter_var($correspondance[1], FILTER_VALIDATE_INT);

        return $livreId === false ? null : $livreId;
    }
}
