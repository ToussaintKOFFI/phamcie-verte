<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ErreurApplication;
use PDO;
use Throwable;

final class CommandeLivreService
{
    public function __construct(private readonly PDO $connexion)
    {
    }

    public function creerDepuisPanier(
        ?int $utilisateurId,
        string $identifiantInvite,
        array $client,
        array $livraison,
        array $formats,
        string $cleIdempotence,
        ?string $jetonInvite
    ): array {
        ModePaiementService::exigerSimulation();
        if (preg_match('/^[a-f0-9]{64}$/', $cleIdempotence) !== 1
            || ($utilisateurId === null && preg_match('/^[a-f0-9]{64}$/', (string) $jetonInvite) !== 1)) {
            throw new ErreurApplication('La demande de commande est invalide.', 422);
        }
        $cleProprietaire = $this->cleProprietaire($utilisateurId, $identifiantInvite);

        $this->connexion->beginTransaction();
        try {
            $existante = $this->commandeParCle($cleIdempotence);
            if ($existante !== null) {
                $this->verifierProprietaireCommande($existante, $utilisateurId, $jetonInvite);
                $this->connexion->commit();
                return $existante;
            }

            $clientCommande = $this->chargerClient($utilisateurId, $client);
            $panier = $this->trouverPanier($cleProprietaire);
            if ($panier === null) {
                throw new ErreurApplication('Le panier de livres est vide.', 409);
            }

            $articles = $this->chargerArticles((int) $panier['id']);
            if ($articles === []) {
                throw new ErreurApplication('Le panier de livres est vide.', 409);
            }

            $sousTotal = 0.0;
            $contientPhysique = false;
            foreach ($articles as &$article) {
                $format = $formats[(string) $article['livre_id']] ?? null;
                if (!is_string($format) || !in_array($format, ['physique', 'numerique'], true)) {
                    throw new ErreurApplication('Choisissez un format valide pour chaque livre.', 422);
                }
                $this->verifierFormat($article, $format);
                if ($format === 'numerique' && (int) $article['quantite'] !== 1) {
                    throw new ErreurApplication('Un livre numérique ne peut être acheté qu’en un seul exemplaire.', 422);
                }
                $article['format_livre'] = $format;
                $article['total_ligne'] = (float) $article['prix'] * (int) $article['quantite'];
                $sousTotal += $article['total_ligne'];
                $contientPhysique = $contientPhysique || $format === 'physique';
            }
            unset($article);

            $detailsLivraison = $this->validerLivraison($contientPhysique, $livraison);
            $fraisLivraison = $contientPhysique ? $this->fraisLivraison() : 0.0;
            $montantTotal = $sousTotal + $fraisLivraison;
            $numeroCommande = 'LIV-' . gmdate('Ymd') . '-' . strtoupper(bin2hex(random_bytes(5)));
            $adresse = $contientPhysique ? trim((string) $detailsLivraison['adresse']) : null;
            $nomClient = $this->texte($clientCommande['prenom'] . ' ' . $clientCommande['nom'], 150);
            if ($nomClient === null) {
                throw new ErreurApplication('Le nom complet de l’acheteur est trop long.', 422);
            }

            $creation = $this->connexion->prepare(
                "INSERT INTO commandes
                 (utilisateur_id, numero_commande, nom_client, email_client, telephone_client,
                  adresse_livraison, ville_livraison, commune_livraison, quartier_livraison, mode_livraison,
                  sous_total, montant_reduction, frais_livraison, montant_total, devise,
                  statut, statut_paiement, cle_idempotence, notes)
                 VALUES
                 (:utilisateur, :numero, :nom, :email, :telephone,
                  :adresse, :ville, :commune, :quartier, :mode_livraison,
                  :sous_total, 0, :frais, :total, 'XOF',
                  'en_attente', 'en_attente', :cle, 'Achat de livre; paiement exclusivement simulé.')"
            );
            $creation->execute([
                'utilisateur' => $utilisateurId,
                'numero' => $numeroCommande,
                'nom' => $nomClient,
                'email' => $clientCommande['email'],
                'telephone' => $clientCommande['telephone'],
                'adresse' => $adresse,
                'ville' => $detailsLivraison['ville'],
                'commune' => $detailsLivraison['commune'],
                'quartier' => $detailsLivraison['quartier'],
                'mode_livraison' => $detailsLivraison['mode'],
                'sous_total' => $sousTotal,
                'frais' => $fraisLivraison,
                'total' => $montantTotal,
                'cle' => $cleIdempotence,
            ]);
            $commandeId = (int) $this->connexion->lastInsertId();

            $creationArticle = $this->connexion->prepare(
                'INSERT INTO commande_articles
                 (commande_id, produit_id, nom_produit, reference_produit, format_livre,
                  quantite, prix_unitaire, remise, total_ligne)
                 VALUES (:commande, NULL, :titre, :reference, :format, :quantite, :prix, 0, :total)'
            );
            foreach ($articles as $article) {
                $creationArticle->execute([
                    'commande' => $commandeId,
                    'titre' => $article['titre'],
                    'reference' => 'LIVRE:' . (int) $article['livre_id'],
                    'format' => $article['format_livre'],
                    'quantite' => (int) $article['quantite'],
                    'prix' => (float) $article['prix'],
                    'total' => (float) $article['total_ligne'],
                ]);
            }

            $this->connexion->prepare(
                "INSERT INTO historique_commandes
                 (commande_id, ancien_statut, nouveau_statut, commentaire, modifie_par)
                 VALUES (:commande, NULL, 'en_attente', 'Commande de livres créée; paiement en attente de simulation.', :utilisateur)"
            )->execute(['commande' => $commandeId, 'utilisateur' => $utilisateurId]);

            if ($utilisateurId === null) {
                $this->connexion->prepare(
                    'INSERT INTO acces_invite_livres (commande_id, jeton_hash, expire_le)
                     VALUES (:commande, :jeton, :expiration)'
                )->execute([
                    'commande' => $commandeId,
                    'jeton' => hash('sha256', (string) $jetonInvite),
                    'expiration' => gmdate('Y-m-d H:i:s', time() + 30 * 86400),
                ]);
            }

            $this->connexion->prepare(
                'UPDATE paniers_livres SET statut = \'converti\', cle_proprietaire = NULL, updated_at = :updated
                 WHERE id = :id AND statut = \'actif\''
            )->execute(['id' => $panier['id'], 'updated' => gmdate('Y-m-d H:i:s')]);

            $this->connexion->commit();

            return [
                'id' => $commandeId,
                'numero_commande' => $numeroCommande,
                'montant_total' => $montantTotal,
                'devise' => 'XOF',
                'utilisateur_id' => $utilisateurId,
            ];
        } catch (Throwable $exception) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $exception;
        }
    }

    private function chargerClient(?int $utilisateurId, array $client): array
    {
        if ($utilisateurId !== null) {
            $requete = $this->connexion->prepare(
                "SELECT nom, prenom, email, telephone FROM utilisateurs
                 WHERE id = :id AND statut = 'actif' LIMIT 1"
            );
            $requete->execute(['id' => $utilisateurId]);
            $compte = $requete->fetch(PDO::FETCH_ASSOC);
            if (!$compte) {
                throw new ErreurApplication('Le compte client est introuvable ou inactif.', 403);
            }
            $telephone = is_string($client['telephone'] ?? null)
                ? trim($client['telephone'])
                : trim((string) ($compte['telephone'] ?? ''));
            if (preg_match('/^[0-9+(). -]{7,30}$/', $telephone) !== 1) {
                throw new ErreurApplication('Le numéro de téléphone de l’acheteur est invalide.', 422);
            }

            return [
                'nom' => (string) $compte['nom'],
                'prenom' => (string) $compte['prenom'],
                'email' => (string) $compte['email'],
                'telephone' => $telephone,
            ];
        }

        $nom = $this->texte($client['nom'] ?? null, 100);
        $prenom = $this->texte($client['prenom'] ?? null, 100);
        $email = is_string($client['email'] ?? null) ? strtolower(trim($client['email'])) : '';
        $telephone = is_string($client['telephone'] ?? null) ? trim($client['telephone']) : '';
        if ($nom === null || $prenom === null || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || strlen($email) > 150 || preg_match('/^[0-9+(). -]{7,30}$/', $telephone) !== 1) {
            throw new ErreurApplication('Les coordonnées de l’acheteur invité sont invalides.', 422);
        }

        return compact('nom', 'prenom', 'email', 'telephone');
    }

    private function trouverPanier(string $cleProprietaire): ?array
    {
        $sql = "SELECT id FROM paniers_livres
                WHERE cle_proprietaire = :cle AND statut = 'actif'
                ORDER BY id DESC LIMIT 1";
        if ($this->connexion->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite') {
            $sql .= ' FOR UPDATE';
        }
        $requete = $this->connexion->prepare($sql);
        $requete->execute(['cle' => $cleProprietaire]);
        $panier = $requete->fetch(PDO::FETCH_ASSOC);

        return $panier ?: null;
    }

    private function chargerArticles(int $panierId): array
    {
        $sql = "SELECT article.livre_id, article.quantite, livre.titre, livre.prix,
                       livre.type_livre, livre.fichier_numerique
                FROM panier_livres_articles article
                INNER JOIN livres livre ON livre.id = article.livre_id
                WHERE article.panier_id = :panier AND livre.statut = 'publie'
                ORDER BY article.id";
        if ($this->connexion->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite') {
            $sql .= ' FOR UPDATE';
        }
        $requete = $this->connexion->prepare($sql);
        $requete->execute(['panier' => $panierId]);

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    private function verifierFormat(array $article, string $format): void
    {
        if ($article['type_livre'] === 'physique' && $format !== 'physique'
            || $article['type_livre'] === 'numerique' && $format !== 'numerique'
            || !in_array($article['type_livre'], ['physique', 'numerique', 'mixte'], true)) {
            throw new ErreurApplication('Le format choisi n’est pas disponible pour ce livre.', 409);
        }
        if ($format === 'numerique') {
            try {
                (new LivreFichierService())->cheminAbsolu($article['fichier_numerique']);
            } catch (\RuntimeException $exception) {
                throw new ErreurApplication('Le fichier numérique de ce livre est indisponible.', 409, $exception);
            }
        }
    }

    private function validerLivraison(bool $contientPhysique, array $livraison): array
    {
        if (!$contientPhysique) {
            return ['adresse' => '', 'ville' => null, 'commune' => null, 'quartier' => null, 'mode' => null];
        }

        $ville = $this->texte($livraison['ville'] ?? null, 120);
        $commune = $this->texte($livraison['commune'] ?? null, 120);
        $quartier = $this->texte($livraison['quartier'] ?? null, 120);
        $adresse = $this->texte($livraison['adresse'] ?? null, 1000);
        $mode = $livraison['mode'] ?? null;
        if ($ville === null || $commune === null || $quartier === null || $adresse === null
            || $mode !== 'standard') {
            throw new ErreurApplication('Les informations de livraison physique sont incomplètes.', 422);
        }

        return compact('adresse', 'ville', 'commune', 'quartier') + ['mode' => $mode];
    }

    private function fraisLivraison(): float
    {
        $requete = $this->connexion->prepare(
            "SELECT valeur FROM parametres WHERE cle = 'site.frais_livraison_livres' AND groupe = 'site' LIMIT 1"
        );
        $requete->execute();
        $valeur = $requete->fetchColumn();
        if ($valeur === false || !is_numeric($valeur) || (float) $valeur < 0 || (float) $valeur > 5000000) {
            throw new ErreurApplication('Le forfait de livraison des livres doit être configuré dans les paramètres du site.', 409);
        }

        return (float) $valeur;
    }

    private function commandeParCle(string $cleIdempotence): ?array
    {
        $requete = $this->connexion->prepare(
            'SELECT id, numero_commande, montant_total, devise, utilisateur_id
             FROM commandes WHERE cle_idempotence = :cle LIMIT 1'
        );
        $requete->execute(['cle' => $cleIdempotence]);
        $commande = $requete->fetch(PDO::FETCH_ASSOC);

        return $commande ?: null;
    }

    private function verifierProprietaireCommande(array $commande, ?int $utilisateurId, ?string $jetonInvite): void
    {
        if ($utilisateurId !== null && (int) $commande['utilisateur_id'] === $utilisateurId) {
            return;
        }
        if ($utilisateurId === null && is_string($jetonInvite)) {
            $requete = $this->connexion->prepare(
                'SELECT 1 FROM acces_invite_livres
                 WHERE commande_id = :commande AND jeton_hash = :jeton AND expire_le >= UTC_TIMESTAMP()'
            );
            $requete->execute(['commande' => $commande['id'], 'jeton' => hash('sha256', $jetonInvite)]);
            if ($requete->fetchColumn() !== false) {
                return;
            }
        }
        throw new ErreurApplication('Cette commande ne vous appartient pas.', 403);
    }

    private function texte(mixed $valeur, int $maximum): ?string
    {
        if (!is_string($valeur)) {
            return null;
        }
        $texte = trim($valeur);
        $longueur = preg_match_all('/./us', $texte);

        return $texte !== '' && $longueur !== false && $longueur <= $maximum
            && preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $texte) !== 1
            ? $texte
            : null;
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
