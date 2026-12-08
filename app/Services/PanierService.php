<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ErreurApplication;
use PDO;
use Throwable;

final class PanierService
{
    public function __construct(private readonly PDO $connexion)
    {
    }

    public function ajouter(int $produitId, int $quantite, ?int $utilisateurId, string $identifiantInvite): int
    {
        if ($produitId < 1 || $quantite < 1 || $quantite > 99) {
            throw new ErreurApplication('Produit ou quantité invalide.', 422);
        }

        $this->connexion->beginTransaction();
        try {
            $produit = $this->chargerProduit($produitId);
            if ($produit === null) {
                throw new ErreurApplication('Ce produit n’est plus disponible.', 404);
            }

            $panierId = $this->trouverOuCreerPanier($utilisateurId, $identifiantInvite);
            $quantiteExistante = $this->quantiteExistante($panierId, $produitId);
            $nouvelleQuantite = $quantiteExistante + $quantite;

            if ($produit['type_produit'] === 'physique') {
                $stock = $this->stockDisponible($produitId);
                if ($nouvelleQuantite > $stock) {
                    throw new ErreurApplication('La quantité demandée dépasse le stock disponible.', 409);
                }
            }

            $prix = $produit['prix_promotionnel'] !== null
                && (float) $produit['prix_promotionnel'] > 0
                && (float) $produit['prix_promotionnel'] < (float) $produit['prix_vente']
                ? $produit['prix_promotionnel']
                : $produit['prix_vente'];

            $requete = $this->connexion->prepare(
                'INSERT INTO panier_articles (panier_id, produit_id, quantite, prix_unitaire)
                 VALUES (:panier_id, :produit_id, :quantite, :prix)
                 ON DUPLICATE KEY UPDATE
                   quantite = quantite + VALUES(quantite),
                   prix_unitaire = VALUES(prix_unitaire)'
            );
            $requete->execute([
                'panier_id' => $panierId,
                'produit_id' => $produitId,
                'quantite' => $quantite,
                'prix' => $prix,
            ]);

            $this->marquerModificationPanier($panierId);

            $compteur = $this->compterArticles($panierId);
            $this->connexion->commit();

            return $compteur;
        } catch (Throwable $exception) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $exception;
        }
    }

    public function compterPourVisiteur(?int $utilisateurId, string $identifiantInvite): int
    {
        if ($utilisateurId !== null) {
            $requete = $this->connexion->prepare(
                "SELECT COUNT(DISTINCT pa.produit_id)
                 FROM paniers p
                 INNER JOIN panier_articles pa ON pa.panier_id = p.id
                 WHERE p.utilisateur_id = :utilisateur_id AND p.statut = 'actif'"
            );
            $requete->execute(['utilisateur_id' => $utilisateurId]);
        } else {
            $requete = $this->connexion->prepare(
                "SELECT COUNT(DISTINCT pa.produit_id)
                 FROM paniers p
                 INNER JOIN panier_articles pa ON pa.panier_id = p.id
                 WHERE p.identifiant_invite = :invite AND p.statut = 'actif'"
            );
            $requete->execute(['invite' => $identifiantInvite]);
        }

        return (int) $requete->fetchColumn();
    }

    public function associerInviteAuClient(int $utilisateurId, string $identifiantInvite): void
    {
        if ($utilisateurId < 1 || $identifiantInvite === '' || strlen($identifiantInvite) > 150) {
            throw new ErreurApplication('L’association du panier au compte est invalide.', 422);
        }

        $requete = $this->connexion->prepare(
            "UPDATE paniers
             SET utilisateur_id = :utilisateur_id, identifiant_invite = NULL
             WHERE identifiant_invite = :invite AND statut = 'actif'"
        );
        $requete->execute([
            'utilisateur_id' => $utilisateurId,
            'invite' => $identifiantInvite,
        ]);
    }

    public function chargerPourVisiteur(?int $utilisateurId, string $identifiantInvite): array
    {
        $requete = $this->connexion->prepare(
            "SELECT pa.id AS ligne_id, pa.quantite, pa.prix_unitaire,
                    p.id AS produit_id, p.reference, p.slug, p.nom, p.description, p.type_produit,
                    c.nom AS categorie_nom,
                    CASE WHEN pa.prix_unitaire = p.prix_promotionnel
                              AND p.prix_promotionnel > 0
                              AND p.prix_promotionnel < p.prix_vente
                         THEN p.prix_vente ELSE NULL END AS prix_original,
                   CASE WHEN p.type_produit = 'numerique' THEN 99
                        ELSE COALESCE((
                          SELECT SUM(lp.quantite_restante)
                          FROM lots_produits lp
                          WHERE lp.produit_id = p.id AND lp.statut = 'disponible'
                            AND lp.quantite_restante > 0
                            AND (lp.date_peremption IS NULL OR lp.date_peremption >= CURDATE())
                        ), 0)
                   END AS stock_disponible,
                    pi.chemin_image, pi.texte_alternatif
             FROM paniers panier
             INNER JOIN panier_articles pa ON pa.panier_id = panier.id
             INNER JOIN produits p ON p.id = pa.produit_id
             LEFT JOIN categories c ON c.id = p.categorie_id
             LEFT JOIN produit_images pi ON pi.id = (
               SELECT image.id
               FROM produit_images image
               WHERE image.produit_id = p.id AND image.est_principale = 1
               ORDER BY image.ordre ASC, image.id ASC
               LIMIT 1
             )
             WHERE panier.statut = 'actif'
               AND ((:user_filter IS NOT NULL AND panier.utilisateur_id = :user_match)
                 OR (:invite_filter IS NOT NULL AND panier.identifiant_invite = :invite_match))
             ORDER BY pa.id DESC"
        );
        $requete->execute([
            'user_filter' => $utilisateurId,
            'user_match' => $utilisateurId,
            'invite_filter' => $utilisateurId === null ? $identifiantInvite : null,
            'invite_match' => $utilisateurId === null ? $identifiantInvite : null,
        ]);
        $articles = $requete->fetchAll();

        foreach ($articles as &$article) {
            $article['total_ligne'] = (float) $article['prix_unitaire'] * (int) $article['quantite'];
        }
        unset($article);

        return $articles;
    }

    public function marquerRepris(?int $utilisateurId, string $identifiantInvite): void
    {
        $requete = $this->connexion->prepare(
            "SELECT id FROM paniers WHERE statut = 'actif'
             AND ((:user_filter IS NOT NULL AND utilisateur_id = :user_match)
               OR (:invite_filter IS NOT NULL AND identifiant_invite = :invite_match))
             ORDER BY id DESC LIMIT 1"
        );
        $requete->execute([
            'user_filter' => $utilisateurId,
            'user_match' => $utilisateurId,
            'invite_filter' => $utilisateurId === null && $identifiantInvite !== '' ? $identifiantInvite : null,
            'invite_match' => $utilisateurId === null && $identifiantInvite !== '' ? $identifiantInvite : null,
        ]);
        $panierId = $requete->fetchColumn();
        if ($panierId !== false) {
            $miseAJour = $this->connexion->prepare(
                "UPDATE paniers_abandonnes SET statut = 'repris'
                 WHERE panier_id = :panier AND statut = 'a_reprendre'"
            );
            $miseAJour->execute(['panier' => (int) $panierId]);
        }
    }

    public function modifierQuantite(
        int $ligneId,
        int $quantite,
        ?int $utilisateurId,
        string $identifiantInvite
    ): int {
        if ($ligneId < 1 || $quantite < 1 || $quantite > 99) {
            throw new ErreurApplication('Produit ou quantité invalide.', 422);
        }

        $this->connexion->beginTransaction();
        try {
            $requete = $this->connexion->prepare(
                "SELECT pa.panier_id, pa.produit_id
                 FROM panier_articles pa
                 INNER JOIN paniers panier ON panier.id = pa.panier_id
                 WHERE pa.id = :ligne_id AND panier.statut = 'actif'
                   AND ((:user_filter IS NOT NULL AND panier.utilisateur_id = :user_match)
                     OR (:invite_filter IS NOT NULL AND panier.identifiant_invite = :invite_match))
                 FOR UPDATE"
            );
            $requete->execute([
                'ligne_id' => $ligneId,
                'user_filter' => $utilisateurId,
                'user_match' => $utilisateurId,
                'invite_filter' => $utilisateurId === null ? $identifiantInvite : null,
                'invite_match' => $utilisateurId === null ? $identifiantInvite : null,
            ]);
            $ligne = $requete->fetch();
            if (!$ligne) {
                throw new ErreurApplication('Cette ligne de panier est introuvable.', 404);
            }

            $produit = $this->chargerProduit((int) $ligne['produit_id']);
            if ($produit === null) {
                throw new ErreurApplication('Ce produit n’est plus disponible.', 404);
            }
            if ($produit['type_produit'] === 'physique' && $quantite > $this->stockDisponible((int) $produit['id'])) {
                throw new ErreurApplication('La quantité demandée dépasse le stock disponible.', 409);
            }

            $prix = $produit['prix_promotionnel'] !== null
                && (float) $produit['prix_promotionnel'] > 0
                && (float) $produit['prix_promotionnel'] < (float) $produit['prix_vente']
                ? $produit['prix_promotionnel']
                : $produit['prix_vente'];
            $miseAJour = $this->connexion->prepare(
                'UPDATE panier_articles
                 SET quantite = :quantite, prix_unitaire = :prix
                 WHERE id = :ligne_id AND panier_id = :panier_id'
            );
            $miseAJour->execute([
                'quantite' => $quantite,
                'prix' => $prix,
                'ligne_id' => $ligneId,
                'panier_id' => $ligne['panier_id'],
            ]);

            $this->marquerModificationPanier((int) $ligne['panier_id']);

            $compteur = $this->compterArticles((int) $ligne['panier_id']);
            $this->connexion->commit();

            return $compteur;
        } catch (Throwable $exception) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $exception;
        }
    }

    public function retirerPourVisiteur(int $ligneId, ?int $utilisateurId, string $identifiantInvite): void
    {
        $trouver = $this->connexion->prepare(
            "SELECT pa.panier_id FROM panier_articles pa
             INNER JOIN paniers panier ON panier.id = pa.panier_id
             WHERE pa.id = :ligne_id AND panier.statut = 'actif'
               AND ((:user_filter IS NOT NULL AND panier.utilisateur_id = :user_match)
                 OR (:invite_filter IS NOT NULL AND panier.identifiant_invite = :invite_match)) LIMIT 1"
        );
        $trouver->execute([
            'ligne_id' => $ligneId,
            'user_filter' => $utilisateurId,
            'user_match' => $utilisateurId,
            'invite_filter' => $utilisateurId === null ? $identifiantInvite : null,
            'invite_match' => $utilisateurId === null ? $identifiantInvite : null,
        ]);
        $panierId = $trouver->fetchColumn();
        $requete = $this->connexion->prepare(
            "DELETE pa FROM panier_articles pa
             INNER JOIN paniers panier ON panier.id = pa.panier_id
             WHERE pa.id = :ligne_id AND panier.statut = 'actif'
               AND ((:user_filter IS NOT NULL AND panier.utilisateur_id = :user_match)
                 OR (:invite_filter IS NOT NULL AND panier.identifiant_invite = :invite_match))"
        );
        $requete->execute([
            'ligne_id' => $ligneId,
            'user_filter' => $utilisateurId,
            'user_match' => $utilisateurId,
            'invite_filter' => $utilisateurId === null ? $identifiantInvite : null,
            'invite_match' => $utilisateurId === null ? $identifiantInvite : null,
        ]);
        if ($panierId !== false && $requete->rowCount() > 0) {
            $this->marquerModificationPanier((int) $panierId);
        }
    }

    private function marquerModificationPanier(int $panierId): void
    {
        $miseAJour = $this->connexion->prepare('UPDATE paniers SET updated_at = UTC_TIMESTAMP() WHERE id = :id');
        $miseAJour->execute(['id' => $panierId]);
        $reprendre = $this->connexion->prepare(
            "UPDATE paniers_abandonnes SET statut = 'repris'
             WHERE panier_id = :panier AND statut = 'a_reprendre'"
        );
        $reprendre->execute(['panier' => $panierId]);
    }

    private function chargerProduit(int $produitId): ?array
    {
        $requete = $this->connexion->prepare(
            "SELECT id, type_produit, prix_vente, prix_promotionnel
             FROM produits
             WHERE id = :id AND statut = 'publie'
             FOR UPDATE"
        );
        $requete->execute(['id' => $produitId]);

        return $requete->fetch() ?: null;
    }

    private function trouverOuCreerPanier(?int $utilisateurId, string $identifiantInvite): int
    {
        if ($utilisateurId !== null) {
            $requete = $this->connexion->prepare(
                "SELECT id FROM paniers
                 WHERE utilisateur_id = :utilisateur_id AND statut = 'actif'
                 ORDER BY id DESC LIMIT 1 FOR UPDATE"
            );
            $requete->execute(['utilisateur_id' => $utilisateurId]);
        } else {
            $requete = $this->connexion->prepare(
                "SELECT id FROM paniers
                 WHERE identifiant_invite = :invite AND statut = 'actif'
                 ORDER BY id DESC LIMIT 1 FOR UPDATE"
            );
            $requete->execute(['invite' => $identifiantInvite]);
        }

        $panierId = $requete->fetchColumn();
        if ($panierId !== false) {
            return (int) $panierId;
        }

        $requete = $this->connexion->prepare(
            "INSERT INTO paniers (utilisateur_id, identifiant_invite, statut)
             VALUES (:utilisateur_id, :invite, 'actif')"
        );
        $requete->execute([
            'utilisateur_id' => $utilisateurId,
            'invite' => $utilisateurId === null ? $identifiantInvite : null,
        ]);

        return (int) $this->connexion->lastInsertId();
    }

    private function quantiteExistante(int $panierId, int $produitId): int
    {
        $requete = $this->connexion->prepare(
            'SELECT quantite FROM panier_articles
             WHERE panier_id = :panier_id AND produit_id = :produit_id
             FOR UPDATE'
        );
        $requete->execute(['panier_id' => $panierId, 'produit_id' => $produitId]);
        $quantite = $requete->fetchColumn();

        return $quantite === false ? 0 : (int) $quantite;
    }

    private function stockDisponible(int $produitId): int
    {
        $requete = $this->connexion->prepare(
            "SELECT COALESCE(SUM(quantite_restante), 0)
             FROM lots_produits
             WHERE produit_id = :produit_id AND statut = 'disponible'
               AND quantite_restante > 0
               AND (date_peremption IS NULL OR date_peremption >= CURDATE())"
        );
        $requete->execute(['produit_id' => $produitId]);

        return (int) $requete->fetchColumn();
    }

    private function compterArticles(int $panierId): int
    {
        $requete = $this->connexion->prepare(
            'SELECT COUNT(DISTINCT produit_id)
             FROM panier_articles WHERE panier_id = :panier_id'
        );
        $requete->execute(['panier_id' => $panierId]);

        return (int) $requete->fetchColumn();
    }
}
