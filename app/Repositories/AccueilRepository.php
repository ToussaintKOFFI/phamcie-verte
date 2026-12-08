<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class AccueilRepository
{
    public function __construct(private readonly PDO $connexion)
    {
    }

    public function chargerContenu(): array
    {
        return [
            'banniere' => $this->chargerBanniere('accueil'),
            'banniere_promo' => $this->chargerBanniere('promotion_accueil'),
            'presentation' => $this->chargerPresentation(),
            'categories' => $this->chargerCategories(),
            'produits' => $this->chargerProduitsMisEnAvant(),
            'plantes' => $this->chargerPlantes(),
            'formations' => $this->chargerFormations(),
            'livres' => $this->chargerLivres(),
            'articles' => $this->chargerArticles(),
            'evenements' => $this->chargerEvenements(),
            'statistiques' => $this->chargerStatistiques(),
            'temoignages' => $this->chargerTemoignages(),
            'parametres' => (new SiteRepository($this->connexion))->chargerParametres(),
        ];
    }

    public function rechercher(string $terme): array
    {
        $motif = '%' . $terme . '%';

        return [
            'produits' => $this->rechercherDans(
                "SELECT id, nom AS titre, slug, 'Produit' AS type
                 FROM produits
                 WHERE statut = 'publie' AND nom LIKE :motif
                 ORDER BY est_mis_en_avant DESC, nom ASC
                 LIMIT 5",
                ['motif' => $motif]
            ),
            'plantes' => $this->rechercherDans(
                "SELECT id, nom_courant AS titre, nom_scientifique AS detail, 'Plante' AS type
                 FROM plantes
                 WHERE statut = 'publie'
                   AND (nom_courant LIKE :motif_courant OR nom_scientifique LIKE :motif_scientifique)
                 ORDER BY nom_courant ASC
                 LIMIT 5",
                ['motif_courant' => $motif, 'motif_scientifique' => $motif]
            ),
            'formations' => $this->rechercherDans(
                "SELECT id, titre, slug, 'Formation' AS type
                 FROM formations
                 WHERE statut = 'publie' AND titre LIKE :motif
                 ORDER BY titre ASC
                 LIMIT 5",
                ['motif' => $motif]
            ),
            'livres' => $this->rechercherDans(
                "SELECT id, titre, slug, 'Livre' AS type
                 FROM livres
                 WHERE statut = 'publie' AND titre LIKE :motif
                 ORDER BY titre ASC
                 LIMIT 5",
                ['motif' => $motif]
            ),
            'articles' => $this->rechercherDans(
                "SELECT id, titre, slug, 'Article' AS type
                 FROM articles
                 WHERE statut = 'publie' AND titre LIKE :motif
                   AND (date_publication IS NULL OR date_publication <= NOW())
                 ORDER BY date_publication DESC, id DESC
                 LIMIT 5",
                ['motif' => $motif]
            ),
        ];
    }

    private function chargerBanniere(string $position): ?array
    {
        $requete = $this->connexion->prepare(
            'SELECT titre, sous_titre, image, texte_bouton, lien_bouton
             FROM bannieres
             WHERE statut = 1 AND position = :position
               AND (date_debut IS NULL OR date_debut <= NOW())
               AND (date_fin IS NULL OR date_fin >= NOW())
             ORDER BY ordre ASC, id DESC
             LIMIT 1'
        );
        $requete->execute(['position' => $position]);

        return $requete->fetch() ?: null;
    }

    private function chargerPresentation(): ?array
    {
        $requete = $this->connexion->prepare(
            "SELECT titre, contenu, image_couverture
             FROM pages
             WHERE slug = 'accueil-presentation' AND statut = 'publie'
             LIMIT 1"
        );
        $requete->execute();

        return $requete->fetch() ?: null;
    }

    private function chargerCategories(): array
    {
        $requete = $this->connexion->query(
            "SELECT c.id, c.nom, c.slug, c.description, c.image,
                    (SELECT COUNT(*)
                     FROM produits p
                     WHERE p.categorie_id = c.id AND p.statut = 'publie') AS nombre_produits
             FROM categories c
             WHERE c.statut = 1
               AND EXISTS (SELECT 1 FROM produits p WHERE p.categorie_id = c.id AND p.statut = 'publie')
             ORDER BY c.ordre_affichage ASC, c.nom ASC
             LIMIT 8"
        );

        return $requete->fetchAll();
    }

    private function chargerProduitsMisEnAvant(): array
    {
        $requete = $this->connexion->query(
            "SELECT p.id, p.nom, p.slug, p.description, p.prix_vente, p.prix_promotionnel,
                    p.type_produit, p.created_at, c.nom AS categorie_nom,
                    pi.chemin_image, pi.texte_alternatif,
                    (SELECT COALESCE(SUM(lp.quantite_restante), 0)
                     FROM lots_produits lp
                     WHERE lp.produit_id = p.id AND lp.statut = 'disponible'
                       AND lp.quantite_restante > 0
                       AND (lp.date_peremption IS NULL OR lp.date_peremption >= CURDATE())) AS stock_disponible,
                    (SELECT AVG(ap.note)
                     FROM avis_produits ap
                     WHERE ap.produit_id = p.id AND ap.statut = 'publie') AS note_moyenne
             FROM produits p
             INNER JOIN categories c ON c.id = p.categorie_id AND c.statut = 1
             LEFT JOIN produit_images pi ON pi.id = (
               SELECT pi_principale.id
               FROM produit_images pi_principale
               WHERE pi_principale.produit_id = p.id AND pi_principale.est_principale = 1
               ORDER BY pi_principale.ordre ASC, pi_principale.id ASC
               LIMIT 1
             )
             WHERE p.statut = 'publie' AND p.est_mis_en_avant = 1
             ORDER BY p.updated_at DESC, p.id DESC
             LIMIT 4"
        );

        return $requete->fetchAll();
    }

    private function chargerPlantes(): array
    {
        $requete = $this->connexion->query(
            "SELECT p.id, p.nom_courant, p.nom_scientifique, p.description,
                    p.precautions, p.contre_indications,
                    (SELECT pi.chemin_image
                     FROM plante_images pi
                     WHERE pi.plante_id = p.id
                     ORDER BY pi.id ASC
                     LIMIT 1) AS image
             FROM plantes p
             WHERE p.statut = 'publie'
             ORDER BY p.updated_at DESC, p.id DESC
             LIMIT 3"
        );

        return $requete->fetchAll();
    }

    private function chargerFormations(): array
    {
        $requete = $this->connexion->query(
            "SELECT f.id, f.titre, f.slug, f.description, f.image, f.type_formation,
                    f.niveau, f.duree_heures, f.prix,
                    (SELECT MIN(sf.date_debut)
                     FROM sessions_formation sf
                     WHERE sf.formation_id = f.id
                       AND sf.statut = 'ouverte'
                       AND sf.date_debut >= NOW()) AS prochaine_session
             FROM formations f
             WHERE f.statut = 'publie'
             ORDER BY f.created_at DESC, f.id DESC
             LIMIT 3"
        );

        return $requete->fetchAll();
    }

    private function chargerLivres(): array
    {
        $requete = $this->connexion->query(
            "SELECT l.id, l.titre, l.slug, l.auteur, l.description,
                    l.couverture, l.type_livre, l.prix,
                    (SELECT cl.nom
                     FROM collection_livres cll
                     INNER JOIN collections_livres cl ON cl.id = cll.collection_id AND cl.statut = 1
                     WHERE cll.livre_id = l.id
                     ORDER BY cll.ordre ASC, cll.id ASC
                     LIMIT 1) AS collection
             FROM livres l
             WHERE l.statut = 'publie'
             ORDER BY l.created_at DESC, l.id DESC
             LIMIT 3"
        );

        return $requete->fetchAll();
    }

    private function chargerArticles(): array
    {
        $requete = $this->connexion->query(
            "SELECT a.id, a.titre, a.slug, a.resume, a.image, a.date_publication,
                    EXISTS(SELECT 1 FROM articles_sante sante WHERE sante.article_id = a.id) AS est_sante,
                    CONCAT_WS(' ', u.prenom, u.nom) AS auteur,
                    (SELECT ca.nom
                     FROM article_categories ac
                     INNER JOIN categories_articles ca ON ca.id = ac.categorie_id
                     WHERE ac.article_id = a.id
                     ORDER BY ca.nom ASC
                     LIMIT 1) AS categorie
             FROM articles a
             LEFT JOIN utilisateurs u ON u.id = a.auteur_id
             WHERE a.statut = 'publie'
               AND (a.date_publication IS NULL OR a.date_publication <= NOW())
             ORDER BY COALESCE(a.date_publication, a.created_at) DESC, a.id DESC
             LIMIT 3"
        );

        return $requete->fetchAll();
    }

    private function chargerEvenements(): array
    {
        $requete = $this->connexion->query(
            "SELECT id, titre, slug, description, image, lieu, date_debut, prix
             FROM evenements
             WHERE statut = 'publie' AND date_debut >= NOW()
             ORDER BY date_debut ASC, id DESC
             LIMIT 3"
        );

        return $requete->fetchAll();
    }

    private function chargerStatistiques(): array
    {
        $statistiques = $this->connexion->query(
            "SELECT
                (SELECT COUNT(*) FROM produits WHERE statut = 'publie') AS produits,
                (SELECT COUNT(*) FROM formations WHERE statut = 'publie') AS formations,
                (SELECT COUNT(*) FROM livres WHERE statut = 'publie') AS livres,
                (SELECT COUNT(*) FROM plantes WHERE statut = 'publie') AS plantes,
                (SELECT COUNT(*) FROM articles
                 WHERE statut = 'publie'
                   AND (date_publication IS NULL OR date_publication <= NOW())) AS conseils"
        )->fetch(PDO::FETCH_ASSOC);

        return array_map(static fn(mixed $valeur): int => (int) $valeur, $statistiques ?: []);
    }

    private function chargerTemoignages(): array
    {
        $requete = $this->connexion->query(
            "SELECT t.nom_affiche, t.contenu, t.note, u.photo
             FROM temoignages t
             LEFT JOIN utilisateurs u ON u.id = t.utilisateur_id
             WHERE t.statut = 'publie'
             ORDER BY t.created_at DESC, t.id DESC
             LIMIT 6"
        );

        return $requete->fetchAll();
    }

    private function rechercherDans(string $sql, array $parametres): array
    {
        $requete = $this->connexion->prepare($sql);
        $requete->execute($parametres);

        return $requete->fetchAll();
    }
}
