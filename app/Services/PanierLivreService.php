<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ErreurApplication;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

final class PanierLivreService
{
    public function __construct(private readonly PDO $connexion)
    {
    }

    public function ajouter(int $livreId, ?int $utilisateurId, string $identifiantInvite): int
    {
        ModePaiementService::exigerSimulation();
        $cleProprietaire = $this->cleProprietaire($utilisateurId, $identifiantInvite);
        if ($livreId < 1) {
            throw new ErreurApplication('Le livre demandé est invalide.', 422);
        }

        $this->connexion->beginTransaction();
        try {
            $livre = $this->chargerLivre($livreId, true);
            if ($livre === null || (float) $livre['prix'] <= 0) {
                throw new ErreurApplication('Ce livre n’est plus disponible à la vente.', 409);
            }
            if ($livre['type_livre'] === 'numerique') {
                $this->verifierFichierNumerique($livre['fichier_numerique']);
            }

            $panierId = $this->trouverOuCreerPanier($utilisateurId, $identifiantInvite, $cleProprietaire);
            $sql = $this->connexion->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite'
                ? 'INSERT INTO panier_livres_articles (panier_id, livre_id, quantite)
                   VALUES (:panier, :livre, 1)
                   ON CONFLICT(panier_id, livre_id) DO UPDATE SET quantite = MIN(99, quantite + 1)'
                : 'INSERT INTO panier_livres_articles (panier_id, livre_id, quantite)
                   VALUES (:panier, :livre, 1)
                   ON DUPLICATE KEY UPDATE quantite = LEAST(99, quantite + VALUES(quantite))';
            $this->connexion->prepare($sql)->execute(['panier' => $panierId, 'livre' => $livreId]);
            $dateModification = $this->connexion->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite'
                ? "UPDATE paniers_livres SET updated_at = datetime('now') WHERE id = :id"
                : 'UPDATE paniers_livres SET updated_at = UTC_TIMESTAMP() WHERE id = :id';
            $this->connexion->prepare($dateModification)->execute(['id' => $panierId]);

            $compter = $this->connexion->prepare(
                'SELECT COUNT(DISTINCT livre_id) FROM panier_livres_articles WHERE panier_id = :panier'
            );
            $compter->execute(['panier' => $panierId]);
            $nombre = (int) $compter->fetchColumn();
            $this->connexion->commit();

            return $nombre;
        } catch (Throwable $exception) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            if ($exception instanceof PDOException && $exception->getCode() === '23000') {
                $panier = $this->connexion->prepare(
                    "SELECT id FROM paniers_livres
                     WHERE cle_proprietaire = :cle AND statut = 'actif' LIMIT 1"
                );
                $panier->execute(['cle' => $cleProprietaire]);
                if ($panier->fetchColumn() !== false) {
                    return $this->ajouter($livreId, $utilisateurId, $identifiantInvite);
                }
            }
            throw $exception;
        }
    }

    public function charger(?int $utilisateurId, string $identifiantInvite): array
    {
        $cleProprietaire = $this->cleProprietaire($utilisateurId, $identifiantInvite);
        $requete = $this->connexion->prepare(
            "SELECT article.id AS ligne_id, article.livre_id, article.quantite,
                    livre.titre, livre.slug, livre.auteur, livre.description,
                    livre.couverture, livre.type_livre,
                    (SELECT collection.nom
                     FROM collection_livres lien
                     INNER JOIN collections_livres collection
                       ON collection.id = lien.collection_id AND collection.statut = 1
                     WHERE lien.livre_id = livre.id
                     ORDER BY lien.ordre, lien.id LIMIT 1) AS collection,
                    livre.prix, livre.fichier_numerique,
                    (livre.fichier_numerique IS NOT NULL AND livre.fichier_numerique <> '') AS a_fichier_numerique
             FROM paniers_livres panier
             INNER JOIN panier_livres_articles article ON article.panier_id = panier.id
             INNER JOIN livres livre ON livre.id = article.livre_id
             WHERE panier.cle_proprietaire = :cle AND panier.statut = 'actif'
             ORDER BY article.id"
        );
        $requete->execute(['cle' => $cleProprietaire]);
        $articles = $requete->fetchAll(PDO::FETCH_ASSOC);
        foreach ($articles as &$article) {
            $article['total_ligne'] = (float) $article['prix'] * (int) $article['quantite'];
            unset($article['fichier_numerique']);
        }
        unset($article);

        return $articles;
    }

    public function compter(?int $utilisateurId, string $identifiantInvite): int
    {
        $requete = $this->connexion->prepare(
            "SELECT COUNT(DISTINCT article.livre_id)
             FROM panier_livres_articles article
             INNER JOIN paniers_livres panier ON panier.id = article.panier_id
             WHERE panier.cle_proprietaire = :cle AND panier.statut = 'actif'"
        );
        $requete->execute(['cle' => $this->cleProprietaire($utilisateurId, $identifiantInvite)]);

        return (int) $requete->fetchColumn();
    }

    public function modifier(int $ligneId, int $quantite, ?int $utilisateurId, string $identifiantInvite): void
    {
        if ($ligneId < 1 || $quantite < 1 || $quantite > 99) {
            throw new ErreurApplication('La ligne de panier ou sa quantité est invalide.', 422);
        }
        $cleProprietaire = $this->cleProprietaire($utilisateurId, $identifiantInvite);
        $requete = $this->connexion->prepare(
            "SELECT article.livre_id, livre.type_livre, livre.fichier_numerique
             FROM panier_livres_articles article
             INNER JOIN paniers_livres panier ON panier.id = article.panier_id
             INNER JOIN livres livre ON livre.id = article.livre_id
             WHERE article.id = :ligne AND panier.cle_proprietaire = :cle AND panier.statut = 'actif'
             LIMIT 1"
        );
        $requete->execute(['ligne' => $ligneId, 'cle' => $cleProprietaire]);
        $ligne = $requete->fetch(PDO::FETCH_ASSOC);
        if (!$ligne) {
            throw new ErreurApplication('Cette ligne de panier est introuvable.', 404);
        }
        if ($ligne['type_livre'] === 'numerique' && $quantite > 1) {
            throw new ErreurApplication('Un livre numérique ne peut être acheté qu’en un seul exemplaire.', 422);
        }

        if ($this->connexion->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $miseAJour = $this->connexion->prepare(
                "UPDATE panier_livres_articles SET quantite = :quantite
                 WHERE id = :ligne AND panier_id = (
                   SELECT id FROM paniers_livres WHERE cle_proprietaire = :cle AND statut = 'actif'
                 )"
            );
        } else {
            $miseAJour = $this->connexion->prepare(
                "UPDATE panier_livres_articles article
                 INNER JOIN paniers_livres panier ON panier.id = article.panier_id
                 SET article.quantite = :quantite, panier.updated_at = UTC_TIMESTAMP()
                 WHERE article.id = :ligne AND panier.cle_proprietaire = :cle AND panier.statut = 'actif'"
            );
        }
        $miseAJour->execute(['quantite' => $quantite, 'ligne' => $ligneId, 'cle' => $cleProprietaire]);
        if ($miseAJour->rowCount() < 1) {
            throw new ErreurApplication('Cette ligne de panier est introuvable.', 404);
        }
    }

    public function retirer(int $ligneId, ?int $utilisateurId, string $identifiantInvite): void
    {
        if ($ligneId < 1) {
            throw new ErreurApplication('La ligne de panier est invalide.', 422);
        }
        $cleProprietaire = $this->cleProprietaire($utilisateurId, $identifiantInvite);
        if ($this->connexion->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $requete = $this->connexion->prepare(
                "DELETE FROM panier_livres_articles
                 WHERE id = :ligne AND panier_id = (
                   SELECT id FROM paniers_livres WHERE cle_proprietaire = :cle AND statut = 'actif'
                 )"
            );
        } else {
            $requete = $this->connexion->prepare(
                "DELETE article FROM panier_livres_articles article
                 INNER JOIN paniers_livres panier ON panier.id = article.panier_id
                 WHERE article.id = :ligne AND panier.cle_proprietaire = :cle AND panier.statut = 'actif'"
            );
        }
        $requete->execute(['ligne' => $ligneId, 'cle' => $cleProprietaire]);
        if ($requete->rowCount() < 1) {
            throw new ErreurApplication('Cette ligne de panier est introuvable.', 404);
        }
    }

    public function associerInviteAuClient(int $utilisateurId, string $identifiantInvite): void
    {
        if ($utilisateurId < 1 || preg_match('/^[a-f0-9]{48}$/', $identifiantInvite) !== 1) {
            throw new ErreurApplication('L’association du panier au compte est invalide.', 422);
        }
        $cleInvite = hash('sha256', 'invite:' . $identifiantInvite);
        $cleUtilisateur = hash('sha256', 'utilisateur:' . $utilisateurId);
        $this->connexion->beginTransaction();
        try {
            $sql = "SELECT id FROM paniers_livres
                    WHERE cle_proprietaire = :cle AND statut = 'actif' LIMIT 1";
            if ($this->connexion->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite') {
                $sql .= ' FOR UPDATE';
            }
            $requete = $this->connexion->prepare($sql);
            $requete->execute(['cle' => $cleInvite]);
            $panierInvite = $requete->fetchColumn();
            if ($panierInvite === false) {
                $this->connexion->commit();
                return;
            }
            $requete->execute(['cle' => $cleUtilisateur]);
            $panierUtilisateur = $requete->fetchColumn();
            if ($panierUtilisateur === false) {
                $this->connexion->prepare(
                    'UPDATE paniers_livres
                     SET utilisateur_id = :utilisateur, identifiant_invite = NULL,
                         cle_proprietaire = :cle, updated_at = :updated
                     WHERE id = :id'
                )->execute([
                    'utilisateur' => $utilisateurId,
                    'cle' => $cleUtilisateur,
                    'updated' => gmdate('Y-m-d H:i:s'),
                    'id' => $panierInvite,
                ]);
                $this->connexion->commit();
                return;
            }

            $articles = $this->connexion->prepare(
                'SELECT article.livre_id, article.quantite, livre.type_livre
                 FROM panier_livres_articles article
                 INNER JOIN livres livre ON livre.id = article.livre_id
                 WHERE article.panier_id = :panier'
            );
            $articles->execute(['panier' => $panierInvite]);
            $sqlFusion = $this->connexion->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite'
                ? 'INSERT INTO panier_livres_articles (panier_id, livre_id, quantite)
                   VALUES (:panier, :livre, :quantite)
                   ON CONFLICT(panier_id, livre_id) DO UPDATE SET quantite = MIN(99, quantite + excluded.quantite)'
                : 'INSERT INTO panier_livres_articles (panier_id, livre_id, quantite)
                   VALUES (:panier, :livre, :quantite)
                   ON DUPLICATE KEY UPDATE quantite = LEAST(99, quantite + VALUES(quantite))';
            $fusion = $this->connexion->prepare($sqlFusion);
            foreach ($articles->fetchAll(PDO::FETCH_ASSOC) as $article) {
                $fusion->execute([
                    'panier' => $panierUtilisateur,
                    'livre' => $article['livre_id'],
                    'quantite' => $article['type_livre'] === 'numerique' ? 1 : (int) $article['quantite'],
                ]);
            }
            $this->connexion->prepare(
                "UPDATE paniers_livres
                 SET statut = 'converti', cle_proprietaire = NULL, updated_at = :updated WHERE id = :id"
            )->execute([
                'updated' => gmdate('Y-m-d H:i:s'),
                'id' => $panierInvite,
            ]);
            $this->connexion->commit();
        } catch (Throwable $exception) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $exception;
        }
    }

    private function trouverOuCreerPanier(?int $utilisateurId, string $identifiantInvite, string $cleProprietaire): int
    {
        $sql = "SELECT id FROM paniers_livres
                WHERE cle_proprietaire = :cle AND statut = 'actif' LIMIT 1";
        if ($this->connexion->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite') {
            $sql .= ' FOR UPDATE';
        }
        $requete = $this->connexion->prepare($sql);
        $requete->execute(['cle' => $cleProprietaire]);
        $panierId = $requete->fetchColumn();
        if ($panierId !== false) {
            return (int) $panierId;
        }

        $creation = $this->connexion->prepare(
            "INSERT INTO paniers_livres (utilisateur_id, identifiant_invite, cle_proprietaire, statut)
             VALUES (:utilisateur, :invite, :cle, 'actif')"
        );
        $creation->execute([
            'utilisateur' => $utilisateurId,
            'invite' => $utilisateurId === null ? $identifiantInvite : null,
            'cle' => $cleProprietaire,
        ]);

        return (int) $this->connexion->lastInsertId();
    }

    private function chargerLivre(int $livreId, bool $verrouiller): ?array
    {
        $sql = "SELECT id, type_livre, prix, fichier_numerique
                FROM livres WHERE id = :id AND statut = 'publie'";
        if ($verrouiller && $this->connexion->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite') {
            $sql .= ' FOR UPDATE';
        }
        $requete = $this->connexion->prepare($sql);
        $requete->execute(['id' => $livreId]);
        $livre = $requete->fetch(PDO::FETCH_ASSOC);

        return $livre ?: null;
    }

    private function verifierFichierNumerique(?string $fichier): void
    {
        try {
            (new LivreFichierService())->cheminAbsolu($fichier);
        } catch (RuntimeException $exception) {
            throw new ErreurApplication('Le fichier du livre numérique est indisponible.', 409, $exception);
        }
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
