<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class BoutiqueRepository
{
    private const STOCK_SQL = "LEFT JOIN (
        SELECT produit_id, SUM(quantite_restante) AS quantite
        FROM lots_produits
        WHERE statut = 'disponible'
          AND quantite_restante > 0
          AND (date_peremption IS NULL OR date_peremption >= CURDATE())
        GROUP BY produit_id
    ) stock ON stock.produit_id = p.id";

    public function __construct(private readonly PDO $connexion)
    {
    }

    public function chargerCategories(): array
    {
        $requete = $this->connexion->query(
            "SELECT c.id, c.nom, c.slug, c.description, c.image,
                    COUNT(p.id) AS nombre_produits
             FROM categories c
             LEFT JOIN produits p ON p.categorie_id = c.id AND p.statut = 'publie'
             WHERE c.statut = 1
             GROUP BY c.id, c.nom, c.slug, c.description, c.image, c.ordre_affichage
             ORDER BY c.ordre_affichage ASC, c.nom ASC"
        );

        return $requete->fetchAll();
    }

    public function trouverCategorie(string $slug): ?array
    {
        $requete = $this->connexion->prepare(
            'SELECT id, nom, slug, description, image
             FROM categories
             WHERE slug = :slug AND statut = 1
             LIMIT 1'
        );
        $requete->execute(['slug' => $slug]);

        return $requete->fetch() ?: null;
    }

    public function compterProduits(array $filtres): int
    {
        $parametres = [];
        $where = $this->construireConditions($filtres, $parametres);
        $requete = $this->connexion->prepare(
            "SELECT COUNT(*)
             FROM produits p
             INNER JOIN categories c ON c.id = p.categorie_id AND c.statut = 1
             " . self::STOCK_SQL . "
             WHERE " . $where
        );
        $requete->execute($parametres);

        return (int) $requete->fetchColumn();
    }

    public function chargerProduits(array $filtres, int $limite, int $decalage): array
    {
        $parametres = [];
        $where = $this->construireConditions($filtres, $parametres);
        $ordre = match ($filtres['tri']) {
            'prix_croissant' => 'p.prix_vente ASC, p.id DESC',
            'prix_decroissant' => 'p.prix_vente DESC, p.id DESC',
            'popularite' => 'ventes.quantite_vendue DESC, p.created_at DESC, p.id DESC',
            default => 'p.created_at DESC, p.id DESC',
        };
        $requete = $this->connexion->prepare(
            "SELECT p.id, p.reference, p.nom, p.slug, p.description, p.prix_vente,
                    p.prix_promotionnel, p.type_produit, p.created_at,
                    c.nom AS categorie_nom, c.slug AS categorie_slug,
                    COALESCE(stock.quantite, 0) AS stock_disponible,
                    image.chemin_image, image.texte_alternatif
             FROM produits p
             INNER JOIN categories c ON c.id = p.categorie_id AND c.statut = 1
             " . self::STOCK_SQL . "
             LEFT JOIN produit_images image ON image.id = (
               SELECT pi.id
               FROM produit_images pi
               WHERE pi.produit_id = p.id AND pi.est_principale = 1
               ORDER BY pi.ordre ASC, pi.id ASC
               LIMIT 1
             )
             LEFT JOIN (
               SELECT ca.produit_id, SUM(ca.quantite) AS quantite_vendue
               FROM commande_articles ca
               INNER JOIN commandes cmd ON cmd.id = ca.commande_id
                 AND cmd.statut IN ('payee', 'en_preparation', 'expediee', 'livree')
               GROUP BY ca.produit_id
             ) ventes ON ventes.produit_id = p.id
             WHERE " . $where . "
             ORDER BY " . $ordre . "
             LIMIT " . max(1, min($limite, 48)) . "
             OFFSET " . max(0, $decalage)
        );
        $requete->execute($parametres);

        return $requete->fetchAll();
    }

    public function trouverProduit(string $slug): ?array
    {
        $requete = $this->connexion->prepare(
            "SELECT p.id, p.reference, p.nom, p.slug, p.description, p.composition,
                    p.origine, p.conditionnement, p.prix_vente, p.prix_promotionnel,
                    p.poids, p.unite, p.usages_autorises, p.precautions,
                    p.contre_indications, p.conservation, p.informations_reglementaires,
                    p.type_produit, p.created_at, c.id AS categorie_id, c.nom AS categorie_nom,
                    c.slug AS categorie_slug, COALESCE(stock.quantite, 0) AS stock_disponible
             FROM produits p
             INNER JOIN categories c ON c.id = p.categorie_id AND c.statut = 1
             " . self::STOCK_SQL . "
             WHERE p.slug = :slug AND p.statut = 'publie'
             LIMIT 1"
        );
        $requete->execute(['slug' => $slug]);
        $produit = $requete->fetch();
        if (!$produit) {
            return null;
        }

        $images = $this->connexion->prepare(
            'SELECT chemin_image, texte_alternatif
             FROM produit_images
             WHERE produit_id = :produit_id
             ORDER BY est_principale DESC, ordre ASC, id ASC'
        );
        $images->execute(['produit_id' => $produit['id']]);
        $produit['images'] = $images->fetchAll();
        $produit['stock_disponible'] = $produit['type_produit'] === 'numerique'
            ? 1
            : (int) $produit['stock_disponible'];

        return $produit;
    }

    public function chargerProduitsAssocies(int $produitId, int $categorieId, int $limite = 4): array
    {
        $requete = $this->connexion->prepare(
            "SELECT p.id, p.nom, p.slug, p.prix_vente, p.prix_promotionnel,
                    p.type_produit, c.nom AS categorie_nom,
                    COALESCE(stock.quantite, 0) AS stock_disponible,
                    image.chemin_image, image.texte_alternatif
             FROM produits p
             INNER JOIN categories c ON c.id = p.categorie_id AND c.statut = 1
             " . self::STOCK_SQL . "
             LEFT JOIN produit_images image ON image.id = (
               SELECT pi.id FROM produit_images pi
               WHERE pi.produit_id = p.id AND pi.est_principale = 1
               ORDER BY pi.ordre ASC, pi.id ASC LIMIT 1
             )
             WHERE p.statut = 'publie' AND p.categorie_id = :categorie_id AND p.id <> :produit_id
             ORDER BY p.est_mis_en_avant DESC, p.created_at DESC, p.id DESC
             LIMIT " . max(1, min($limite, 8))
        );
        $requete->execute(['categorie_id' => $categorieId, 'produit_id' => $produitId]);

        return $requete->fetchAll();
    }

    private function construireConditions(array $filtres, array &$parametres): string
    {
        $conditions = ["p.statut = 'publie'"];

        if ($filtres['recherche'] !== '') {
            $conditions[] = '(p.nom LIKE :nom OR p.description LIKE :description)';
            $motif = '%' . $filtres['recherche'] . '%';
            $parametres['nom'] = $motif;
            $parametres['description'] = $motif;
        }
        if ($filtres['categorie'] !== null) {
            $conditions[] = 'c.slug = :categorie';
            $parametres['categorie'] = $filtres['categorie'];
        }
        if ($filtres['prix_min'] !== null) {
            $conditions[] = "(CASE WHEN p.prix_promotionnel > 0 AND p.prix_promotionnel < p.prix_vente
                                   THEN p.prix_promotionnel ELSE p.prix_vente END) >= :prix_min";
            $parametres['prix_min'] = $filtres['prix_min'];
        }
        if ($filtres['prix_max'] !== null) {
            $conditions[] = "(CASE WHEN p.prix_promotionnel > 0 AND p.prix_promotionnel < p.prix_vente
                                   THEN p.prix_promotionnel ELSE p.prix_vente END) <= :prix_max";
            $parametres['prix_max'] = $filtres['prix_max'];
        }
        if ($filtres['promotion']) {
            $conditions[] = 'p.prix_promotionnel IS NOT NULL AND p.prix_promotionnel > 0 AND p.prix_promotionnel < p.prix_vente';
        }
        if ($filtres['disponible']) {
            $conditions[] = "(p.type_produit = 'numerique' OR COALESCE(stock.quantite, 0) > 0)";
        }
        if ($filtres['nouveau']) {
            $conditions[] = 'p.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
        }

        return implode(' AND ', $conditions);
    }
}
