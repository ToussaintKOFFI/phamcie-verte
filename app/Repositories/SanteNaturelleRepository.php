<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class SanteNaturelleRepository
{
    public function __construct(private readonly PDO $connexion)
    {
    }

    public function chargerAccueil(): array
    {
        $page = $this->connexion->prepare(
            "SELECT titre, contenu, image_couverture, meta_titre, meta_description
             FROM pages WHERE slug = 'sante-naturelle' AND statut = 'publie' LIMIT 1"
        );
        $page->execute();

        return [
            'presentation' => $page->fetch() ?: null,
            'categories' => $this->chargerCategoriesPlantes(),
            'plantes' => $this->chargerSelectionPlantes(6),
            'articles' => $this->chargerListeArticles('', '', 1, 3)['articles'],
            'produits' => $this->chargerProduitsAssociesAccueil(4),
        ];
    }

    public function chargerCategoriesPlantes(): array
    {
        return $this->connexion->query(
            "SELECT c.id, c.nom, c.slug, c.description,
                    COUNT(DISTINCT CASE WHEN p.statut = 'publie' THEN p.id END) AS nombre_plantes
             FROM categories_plantes c
             LEFT JOIN plante_categories pc ON pc.categorie_id = c.id
             LEFT JOIN plantes p ON p.id = pc.plante_id
             WHERE c.statut = 1
             GROUP BY c.id
             ORDER BY c.ordre_affichage, c.nom"
        )->fetchAll();
    }

    public function chargerPlantes(string $recherche, string $categorieSlug, string $propriete, int $page): array
    {
        [$where, $parametres] = $this->conditionsPlantes($recherche, $categorieSlug, $propriete);
        $requeteTotal = $this->connexion->prepare(
            "SELECT COUNT(DISTINCT p.id) FROM plantes p {$where}"
        );
        $requeteTotal->execute($parametres);
        $total = (int) $requeteTotal->fetchColumn();
        $parPage = 12;
        $offset = ($page - 1) * $parPage;
        $requete = $this->connexion->prepare(
            "SELECT p.id, p.nom_courant, p.nom_scientifique, p.nom_local, p.slug,
                    CASE WHEN EXISTS (
                      SELECT 1 FROM plante_sources lien
                      INNER JOIN sources_documentaires source ON source.id = lien.source_id AND source.est_verifiee = 1
                      WHERE lien.plante_id = p.id
                    ) THEN p.description ELSE NULL END AS description,
                    EXISTS (
                      SELECT 1 FROM plante_sources lien
                      INNER JOIN sources_documentaires source ON source.id = lien.source_id AND source.est_verifiee = 1
                      WHERE lien.plante_id = p.id
                    ) AS informations_verifiees,
                    p.a_la_une, p.ordre_affichage,
                    (SELECT image.chemin_image
                     FROM plante_images image
                     WHERE image.plante_id = p.id
                     ORDER BY image.est_principale DESC, image.ordre, image.id
                     LIMIT 1) AS chemin_image,
                    (SELECT image.texte_alternatif
                     FROM plante_images image
                     WHERE image.plante_id = p.id
                     ORDER BY image.est_principale DESC, image.ordre, image.id
                     LIMIT 1) AS texte_alternatif
             FROM plantes p {$where}
             ORDER BY p.a_la_une DESC, p.ordre_affichage, p.nom_courant, p.id
             LIMIT :limite OFFSET :debut"
        );
        foreach ($parametres as $nom => $valeur) {
            $requete->bindValue(':' . $nom, $valeur);
        }
        $requete->bindValue(':limite', $parPage, PDO::PARAM_INT);
        $requete->bindValue(':debut', $offset, PDO::PARAM_INT);
        $requete->execute();

        return [
            'plantes' => $requete->fetchAll(),
            'total' => $total,
            'par_page' => $parPage,
            'page' => $page,
            'pages' => max(1, (int) ceil($total / $parPage)),
        ];
    }

    public function chargerSelectionPlantes(int $limite): array
    {
        $requete = $this->connexion->prepare(
            "SELECT p.id, p.nom_courant, p.nom_scientifique, p.nom_local, p.slug,
                    CASE WHEN EXISTS (
                      SELECT 1 FROM plante_sources lien
                      INNER JOIN sources_documentaires source ON source.id = lien.source_id AND source.est_verifiee = 1
                      WHERE lien.plante_id = p.id
                    ) THEN p.description ELSE NULL END AS description,
                    EXISTS (
                      SELECT 1 FROM plante_sources lien
                      INNER JOIN sources_documentaires source ON source.id = lien.source_id AND source.est_verifiee = 1
                      WHERE lien.plante_id = p.id
                    ) AS informations_verifiees,
                    p.a_la_une,
                    (SELECT image.chemin_image
                     FROM plante_images image
                     WHERE image.plante_id = p.id
                     ORDER BY image.est_principale DESC, image.ordre, image.id
                     LIMIT 1) AS chemin_image,
                    (SELECT image.texte_alternatif
                     FROM plante_images image
                     WHERE image.plante_id = p.id
                     ORDER BY image.est_principale DESC, image.ordre, image.id
                     LIMIT 1) AS texte_alternatif
             FROM plantes p
             WHERE p.statut = 'publie'
             ORDER BY p.a_la_une DESC, p.ordre_affichage, p.nom_courant
             LIMIT :limite"
        );
        $requete->bindValue(':limite', $limite, PDO::PARAM_INT);
        $requete->execute();

        return $requete->fetchAll();
    }

    public function trouverPlante(string $slug): ?array
    {
        $requete = $this->connexion->prepare(
            "SELECT p.* FROM plantes p
             WHERE p.slug = :slug AND p.statut = 'publie' LIMIT 1"
        );
        $requete->execute(['slug' => $slug]);
        $plante = $requete->fetch();
        if (!$plante) {
            return null;
        }

        $plante['images'] = $this->chargerImagesPlante((int) $plante['id']);
        $plante['categories'] = $this->chargerCategoriesPourPlante((int) $plante['id']);
        $plante['sources'] = $this->chargerSourcesPlante((int) $plante['id']);
        $plante['informations'] = $this->chargerInformationsPlante((int) $plante['id']);
        $plante['produits'] = $this->chargerProduitsPlante((int) $plante['id']);
        $plante['articles'] = $this->chargerArticlesPourPlante((int) $plante['id']);
        $plante['informations_verifiees'] = count($plante['sources']) > 0;
        if (!$plante['informations_verifiees']) {
            foreach ([
                'description',
                'usages_traditionnels',
                'niveau_preuve_scientifique',
                'precautions',
                'interactions',
                'contre_indications',
                'references_scientifiques',
            ] as $champ) {
                $plante[$champ] = null;
            }
        }

        return $plante;
    }

    public function chargerListeArticles(string $recherche, string $categorieSlug, int $page, int $parPage = 9): array
    {
        [$where, $parametres] = $this->conditionsArticles($recherche, $categorieSlug);
        $total = $this->connexion->prepare(
            "SELECT COUNT(DISTINCT a.id) FROM articles a
             INNER JOIN articles_sante sante ON sante.article_id = a.id {$where}"
        );
        $total->execute($parametres);
        $nombre = (int) $total->fetchColumn();

        $requete = $this->connexion->prepare(
            "SELECT a.id, a.titre, a.slug, a.resume, a.image, a.date_publication,
                    auteur.nom AS auteur_nom, auteur.prenom AS auteur_prenom,
                    GROUP_CONCAT(DISTINCT categorie.nom ORDER BY categorie.ordre_affichage SEPARATOR ', ') AS categories
             FROM articles a
             INNER JOIN articles_sante sante ON sante.article_id = a.id
             LEFT JOIN utilisateurs auteur ON auteur.id = a.auteur_id
             LEFT JOIN article_sante_categories lien_categorie ON lien_categorie.article_id = a.id
             LEFT JOIN categories_sante categorie ON categorie.id = lien_categorie.categorie_id AND categorie.statut = 1
             {$where}
             GROUP BY a.id, auteur.nom, auteur.prenom
             ORDER BY a.date_publication DESC, a.id DESC
             LIMIT :limite OFFSET :debut"
        );
        foreach ($parametres as $nom => $valeur) {
            $requete->bindValue(':' . $nom, $valeur);
        }
        $requete->bindValue(':limite', $parPage, PDO::PARAM_INT);
        $requete->bindValue(':debut', ($page - 1) * $parPage, PDO::PARAM_INT);
        $requete->execute();

        return [
            'articles' => $requete->fetchAll(),
            'total' => $nombre,
            'par_page' => $parPage,
            'page' => $page,
            'pages' => max(1, (int) ceil($nombre / $parPage)),
        ];
    }

    public function trouverArticle(string $slug): ?array
    {
        $requete = $this->connexion->prepare(
            "SELECT a.*, auteur.nom AS auteur_nom, auteur.prenom AS auteur_prenom
             FROM articles a
             INNER JOIN articles_sante sante ON sante.article_id = a.id
             LEFT JOIN utilisateurs auteur ON auteur.id = a.auteur_id
             WHERE a.slug = :slug AND a.statut = 'publie'
               AND sante.statut_revision = 'valide'
               AND (a.date_publication IS NULL OR a.date_publication <= NOW())
               AND EXISTS (
                 SELECT 1 FROM articles_sources lien
                 INNER JOIN sources_documentaires source ON source.id = lien.source_id AND source.est_verifiee = 1
                 WHERE lien.article_id = a.id
               )
             LIMIT 1"
        );
        $requete->execute(['slug' => $slug]);
        $article = $requete->fetch();
        if (!$article) {
            return null;
        }

        $article['sources'] = $this->chargerSourcesArticle((int) $article['id']);
        $article['categories'] = $this->chargerCategoriesArticle((int) $article['id']);
        $article['plantes'] = $this->chargerPlantesArticle((int) $article['id']);

        return $article;
    }

    public function chargerCategoriesArticles(): array
    {
        return $this->connexion->query(
            'SELECT id, nom, slug, description
             FROM categories_sante WHERE statut = 1
             ORDER BY ordre_affichage, nom'
        )->fetchAll();
    }

    private function conditionsPlantes(string $recherche, string $categorieSlug, string $propriete): array
    {
        $conditions = ["p.statut = 'publie'"];
        $parametres = [];
        if ($recherche !== '') {
            $conditions[] = '(p.nom_courant LIKE :recherche_nom
                OR p.nom_scientifique LIKE :recherche_scientifique
                OR p.nom_local LIKE :recherche_local)';
            $like = '%' . $recherche . '%';
            $parametres += [
                'recherche_nom' => $like,
                'recherche_scientifique' => $like,
                'recherche_local' => $like,
            ];
        }
        if ($categorieSlug !== '') {
            $conditions[] = 'EXISTS (
                SELECT 1 FROM plante_categories pc
                INNER JOIN categories_plantes categorie ON categorie.id = pc.categorie_id AND categorie.statut = 1
                WHERE pc.plante_id = p.id AND categorie.slug = :categorie_slug
            )';
            $parametres['categorie_slug'] = $categorieSlug;
        }
        if ($propriete !== '') {
            $conditions[] = 'EXISTS (
                SELECT 1 FROM informations_plantes information
                WHERE information.plante_id = p.id
                  AND information.statut_verification = \'verifiee\'
                  AND information.propriete LIKE :propriete
                  AND EXISTS (
                    SELECT 1 FROM information_sources lien
                    INNER JOIN sources_documentaires source ON source.id = lien.source_id AND source.est_verifiee = 1
                    WHERE lien.information_id = information.id
                  )
            )';
            $parametres['propriete'] = '%' . $propriete . '%';
        }

        return ['WHERE ' . implode(' AND ', $conditions), $parametres];
    }

    private function conditionsArticles(string $recherche, string $categorieSlug): array
    {
        $conditions = [
            "a.statut = 'publie'",
            "sante.statut_revision = 'valide'",
            '(a.date_publication IS NULL OR a.date_publication <= NOW())',
            "EXISTS (
                SELECT 1 FROM articles_sources lien
                INNER JOIN sources_documentaires source ON source.id = lien.source_id AND source.est_verifiee = 1
                WHERE lien.article_id = a.id
            )",
        ];
        $parametres = [];
        if ($recherche !== '') {
            $conditions[] = '(a.titre LIKE :recherche_titre OR a.resume LIKE :recherche_resume)';
            $like = '%' . $recherche . '%';
            $parametres += ['recherche_titre' => $like, 'recherche_resume' => $like];
        }
        if ($categorieSlug !== '') {
            $conditions[] = 'EXISTS (
                SELECT 1 FROM article_sante_categories lien_categorie
                INNER JOIN categories_sante categorie ON categorie.id = lien_categorie.categorie_id
                WHERE lien_categorie.article_id = a.id
                  AND categorie.slug = :categorie_slug AND categorie.statut = 1
            )';
            $parametres['categorie_slug'] = $categorieSlug;
        }

        return ['WHERE ' . implode(' AND ', $conditions), $parametres];
    }

    private function chargerImagesPlante(int $planteId): array
    {
        $requete = $this->connexion->prepare(
            'SELECT chemin_image, COALESCE(NULLIF(texte_alternatif, \'\'), description) AS texte_alternatif,
                    est_principale, ordre
             FROM plante_images WHERE plante_id = :id
             ORDER BY est_principale DESC, ordre, id'
        );
        $requete->execute(['id' => $planteId]);

        return $requete->fetchAll();
    }

    private function chargerCategoriesPourPlante(int $planteId): array
    {
        $requete = $this->connexion->prepare(
            'SELECT categorie.nom, categorie.slug
             FROM plante_categories lien
             INNER JOIN categories_plantes categorie ON categorie.id = lien.categorie_id AND categorie.statut = 1
             WHERE lien.plante_id = :id ORDER BY categorie.ordre_affichage, categorie.nom'
        );
        $requete->execute(['id' => $planteId]);

        return $requete->fetchAll();
    }

    private function chargerSourcesPlante(int $planteId): array
    {
        $requete = $this->connexion->prepare(
            'SELECT source.id, source.titre, source.auteur, source.publication, source.annee,
                    source.doi, source.url, source.type_source
             FROM plante_sources lien
             INNER JOIN sources_documentaires source ON source.id = lien.source_id AND source.est_verifiee = 1
             WHERE lien.plante_id = :id ORDER BY source.annee DESC, source.titre'
        );
        $requete->execute(['id' => $planteId]);

        return $requete->fetchAll();
    }

    private function chargerInformationsPlante(int $planteId): array
    {
        $requete = $this->connexion->prepare(
            "SELECT information.id, information.propriete, information.resume, information.niveau_preuve,
                    source.id AS source_id, source.titre AS source_titre, source.auteur AS source_auteur,
                    source.publication AS source_publication, source.annee AS source_annee,
                    source.doi AS source_doi, source.url AS source_url
             FROM informations_plantes information
             INNER JOIN information_sources lien ON lien.information_id = information.id
             INNER JOIN sources_documentaires source ON source.id = lien.source_id AND source.est_verifiee = 1
             WHERE information.plante_id = :id AND information.statut_verification = 'verifiee'
             ORDER BY information.ordre, information.id, source.annee DESC"
        );
        $requete->execute(['id' => $planteId]);
        $informations = [];
        foreach ($requete->fetchAll() as $ligne) {
            $id = (int) $ligne['id'];
            if (!isset($informations[$id])) {
                $informations[$id] = [
                    'propriete' => $ligne['propriete'],
                    'resume' => $ligne['resume'],
                    'niveau_preuve' => $ligne['niveau_preuve'],
                    'sources' => [],
                ];
            }
            $informations[$id]['sources'][] = [
                'titre' => $ligne['source_titre'],
                'auteur' => $ligne['source_auteur'],
                'publication' => $ligne['source_publication'],
                'annee' => $ligne['source_annee'],
                'doi' => $ligne['source_doi'],
                'url' => $ligne['source_url'],
            ];
        }

        return array_values($informations);
    }

    private function chargerProduitsPlante(int $planteId): array
    {
        $requete = $this->connexion->prepare(
            "SELECT produit.id, produit.nom, produit.slug, produit.prix_vente, produit.prix_promotionnel,
                    (SELECT image.chemin_image FROM produit_images image
                     WHERE image.produit_id = produit.id
                     ORDER BY image.est_principale DESC, image.ordre, image.id LIMIT 1) AS chemin_image
             FROM plante_produits lien
             INNER JOIN produits produit ON produit.id = lien.produit_id AND produit.statut = 'publie'
             WHERE lien.plante_id = :id ORDER BY produit.nom"
        );
        $requete->execute(['id' => $planteId]);

        return $requete->fetchAll();
    }

    private function chargerArticlesPourPlante(int $planteId): array
    {
        $requete = $this->connexion->prepare(
            "SELECT article.titre, article.slug, article.resume, article.image, article.date_publication
             FROM articles_plantes lien
             INNER JOIN articles article ON article.id = lien.article_id AND article.statut = 'publie'
             INNER JOIN articles_sante sante ON sante.article_id = article.id AND sante.statut_revision = 'valide'
             WHERE lien.plante_id = :id
               AND EXISTS (
                 SELECT 1 FROM articles_sources source_lien
                 INNER JOIN sources_documentaires source ON source.id = source_lien.source_id AND source.est_verifiee = 1
                 WHERE source_lien.article_id = article.id
               )
             ORDER BY article.date_publication DESC, article.id DESC LIMIT 4"
        );
        $requete->execute(['id' => $planteId]);

        return $requete->fetchAll();
    }

    private function chargerSourcesArticle(int $articleId): array
    {
        $requete = $this->connexion->prepare(
            'SELECT source.titre, source.auteur, source.publication, source.annee,
                    source.doi, source.url, source.type_source
             FROM articles_sources lien
             INNER JOIN sources_documentaires source ON source.id = lien.source_id AND source.est_verifiee = 1
             WHERE lien.article_id = :id ORDER BY source.annee DESC, source.titre'
        );
        $requete->execute(['id' => $articleId]);

        return $requete->fetchAll();
    }

    private function chargerCategoriesArticle(int $articleId): array
    {
        $requete = $this->connexion->prepare(
            'SELECT categorie.nom, categorie.slug
             FROM article_sante_categories lien
             INNER JOIN categories_sante categorie ON categorie.id = lien.categorie_id AND categorie.statut = 1
             WHERE lien.article_id = :id ORDER BY categorie.ordre_affichage, categorie.nom'
        );
        $requete->execute(['id' => $articleId]);

        return $requete->fetchAll();
    }

    private function chargerPlantesArticle(int $articleId): array
    {
        $requete = $this->connexion->prepare(
            "SELECT plante.nom_courant, plante.slug
             FROM articles_plantes lien
             INNER JOIN plantes plante ON plante.id = lien.plante_id AND plante.statut = 'publie'
             WHERE lien.article_id = :id ORDER BY plante.nom_courant"
        );
        $requete->execute(['id' => $articleId]);

        return $requete->fetchAll();
    }

    private function chargerProduitsAssociesAccueil(int $limite): array
    {
        $requete = $this->connexion->prepare(
            "SELECT DISTINCT produit.id, produit.nom, produit.slug, produit.prix_vente, produit.prix_promotionnel,
                    produit.type_produit,
                    CASE WHEN produit.type_produit = 'numerique' THEN 99 ELSE COALESCE((
                        SELECT SUM(lot.quantite_restante)
                        FROM lots_produits lot
                        WHERE lot.produit_id = produit.id AND lot.statut = 'disponible'
                          AND lot.quantite_restante > 0
                          AND (lot.date_peremption IS NULL OR lot.date_peremption >= CURDATE())
                    ), 0) END AS stock_disponible,
                    (SELECT image.chemin_image FROM produit_images image
                     WHERE image.produit_id = produit.id
                     ORDER BY image.est_principale DESC, image.ordre, image.id LIMIT 1) AS chemin_image
             FROM plante_produits lien
             INNER JOIN plantes plante ON plante.id = lien.plante_id AND plante.statut = 'publie'
             INNER JOIN produits produit ON produit.id = lien.produit_id AND produit.statut = 'publie'
             ORDER BY produit.updated_at DESC, produit.id DESC
             LIMIT :limite"
        );
        $requete->bindValue(':limite', $limite, PDO::PARAM_INT);
        $requete->execute();

        return $requete->fetchAll();
    }
}
