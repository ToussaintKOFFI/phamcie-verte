<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class ActualitesRepository
{
    public function __construct(private readonly PDO $connexion)
    {
    }

    public function lister(int $page = 1, int $parPage = 12): array
    {
        $requete = $this->connexion->prepare(
            "SELECT article.id, article.titre, article.slug, article.resume, article.image,
                    article.date_publication,
                    CONCAT_WS(' ', auteur.prenom, auteur.nom) AS auteur,
                    (SELECT categorie.nom FROM article_categories lien
                     INNER JOIN categories_articles categorie ON categorie.id = lien.categorie_id
                     WHERE lien.article_id = article.id ORDER BY categorie.nom LIMIT 1) AS categorie
             FROM articles article
             LEFT JOIN utilisateurs auteur ON auteur.id = article.auteur_id
             WHERE article.statut = 'publie'
               AND (article.date_publication IS NULL OR article.date_publication <= NOW())
               AND NOT EXISTS (SELECT 1 FROM articles_sante sante WHERE sante.article_id = article.id)
             ORDER BY COALESCE(article.date_publication, article.created_at) DESC, article.id DESC
             LIMIT :limite OFFSET :debut"
        );
        $parPage = max(1, min($parPage, 48));
        $requete->bindValue(':limite', $parPage, PDO::PARAM_INT);
        $requete->bindValue(':debut', (max(1, $page) - 1) * $parPage, PDO::PARAM_INT);
        $requete->execute();

        return $requete->fetchAll();
    }

    public function compter(): int
    {
        return (int) $this->connexion->query(
            "SELECT COUNT(*)
             FROM articles article
             WHERE article.statut = 'publie'
               AND (article.date_publication IS NULL OR article.date_publication <= NOW())
               AND NOT EXISTS (SELECT 1 FROM articles_sante sante WHERE sante.article_id = article.id)"
        )->fetchColumn();
    }

    public function trouver(string $slug): ?array
    {
        $requete = $this->connexion->prepare(
            "SELECT article.id, article.titre, article.slug, article.resume, article.contenu,
                    article.image, article.date_publication, article.meta_titre, article.meta_description,
                    CONCAT_WS(' ', auteur.prenom, auteur.nom) AS auteur,
                    (SELECT categorie.nom FROM article_categories lien
                     INNER JOIN categories_articles categorie ON categorie.id = lien.categorie_id
                     WHERE lien.article_id = article.id ORDER BY categorie.nom LIMIT 1) AS categorie
             FROM articles article
             LEFT JOIN utilisateurs auteur ON auteur.id = article.auteur_id
             WHERE article.slug = :slug
               AND article.statut = 'publie'
               AND (article.date_publication IS NULL OR article.date_publication <= NOW())
               AND NOT EXISTS (SELECT 1 FROM articles_sante sante WHERE sante.article_id = article.id)
             LIMIT 1"
        );
        $requete->execute(['slug' => $slug]);
        $article = $requete->fetch();

        return $article ?: null;
    }
}
