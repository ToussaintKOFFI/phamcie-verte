<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Core\Database;
use App\Exceptions\ErreurApplication;
use App\Helpers\ContextePublic;
use App\Helpers\Html;
use App\Helpers\JetonCsrf;
use App\Repositories\SanteNaturelleRepository;

final class SanteNaturelleController
{
    public function index(): void
    {
        $connexion = Database::connexion();
        $donnees = (new SanteNaturelleRepository($connexion))->chargerAccueil();
        $this->afficher('accueil', $connexion, [
            'donnees' => $donnees,
            'titre' => !empty($donnees['presentation']['meta_titre'])
                ? $donnees['presentation']['meta_titre']
                : 'Santé naturelle | La Pharmacie Verte',
            'description' => !empty($donnees['presentation']['meta_description'])
                ? $donnees['presentation']['meta_description']
                : 'Explorez les plantes, les savoirs traditionnels et les informations documentées de la Pharmacie Verte.',
        ]);
    }

    public function plantes(): void
    {
        $recherche = $this->parametreTexte('q', 100);
        $categorieSlug = $this->parametreSlug('categorie');
        $propriete = $this->parametreTexte('propriete', 120);
        $page = $this->parametrePage();
        $connexion = Database::connexion();
        $depot = new SanteNaturelleRepository($connexion);
        $categories = $depot->chargerCategoriesPlantes();
        if ($categorieSlug !== '' && !array_filter($categories, static fn(array $categorie): bool => $categorie['slug'] === $categorieSlug)) {
            throw new ErreurApplication('Cette catégorie de plantes est introuvable.', 404);
        }

        $resultats = $depot->chargerPlantes($recherche, $categorieSlug, $propriete, $page);
        $this->afficher('plantes', $connexion, [
            'resultats' => $resultats,
            'categories' => $categories,
            'recherche' => $recherche,
            'categorieSlug' => $categorieSlug,
            'propriete' => $propriete,
            'titre' => 'Explorer les plantes | La Pharmacie Verte',
            'description' => 'Recherchez les plantes publiées et consultez les informations accompagnées de sources.',
        ]);
    }

    public function plante(string $slug): void
    {
        $connexion = Database::connexion();
        $plante = (new SanteNaturelleRepository($connexion))->trouverPlante($slug);
        if ($plante === null) {
            throw new ErreurApplication('Cette fiche plante est introuvable.', 404);
        }

        $this->afficher('plante', $connexion, [
            'plante' => $plante,
            'jetonCsrf' => JetonCsrf::obtenir(),
            'titre' => $plante['nom_courant'] . ' | Santé naturelle | La Pharmacie Verte',
            'description' => Html::extrait($plante['description'] ?? 'Fiche botanique et références documentaires.', 160),
        ]);
    }

    public function conseils(): void
    {
        $recherche = $this->parametreTexte('q', 100);
        $categorieSlug = $this->parametreSlug('categorie');
        $page = $this->parametrePage();
        $connexion = Database::connexion();
        $depot = new SanteNaturelleRepository($connexion);
        $categories = $depot->chargerCategoriesArticles();
        if ($categorieSlug !== '' && !array_filter($categories, static fn(array $categorie): bool => $categorie['slug'] === $categorieSlug)) {
            throw new ErreurApplication('Cette catégorie de conseils est introuvable.', 404);
        }

        $resultats = $depot->chargerListeArticles($recherche, $categorieSlug, $page);
        $this->afficher('conseils', $connexion, [
            'resultats' => $resultats,
            'categories' => $categories,
            'recherche' => $recherche,
            'categorieSlug' => $categorieSlug,
            'titre' => 'Conseils documentés | La Pharmacie Verte',
            'description' => 'Articles de santé naturelle publiés avec leurs sources documentaires.',
        ]);
    }

    public function conseil(string $slug): void
    {
        $connexion = Database::connexion();
        $article = (new SanteNaturelleRepository($connexion))->trouverArticle($slug);
        if ($article === null) {
            throw new ErreurApplication('Cet article est introuvable.', 404);
        }

        $this->afficher('conseil', $connexion, [
            'article' => $article,
            'titre' => $article['meta_titre'] ?: $article['titre'] . ' | Santé naturelle',
            'description' => Html::extrait($article['meta_description'] ?: $article['resume'], 160),
        ]);
    }

    private function afficher(string $vue, \PDO $connexion, array $donneesPage): void
    {
        $contexte = ContextePublic::charger($connexion, (string) ($donneesPage['recherche'] ?? ''));
        extract($contexte, EXTR_SKIP);
        extract($donneesPage, EXTR_SKIP);
        $pageCourante = 'sante-naturelle';
        $feuillesStyle = ['sante-naturelle.css', 'pages-editoriales.css'];
        $inclureAccueilJs = true;
        $inclureScenesThree = false;
        $inclureSanteNaturelleJs = true;
        $schemaOrg = null;

        ob_start();
        require dirname(__DIR__, 3) . '/resources/views/public/sante-naturelle/' . $vue . '.php';
        $contenu = (string) ob_get_clean();
        require dirname(__DIR__, 3) . '/resources/views/layouts/public.php';
    }

    private function parametreTexte(string $nom, int $maximum): string
    {
        $valeur = $_GET[$nom] ?? '';
        if (!is_string($valeur)) {
            throw new ErreurApplication('Un filtre demandé est invalide.', 422);
        }
        $valeur = trim($valeur);
        $longueur = preg_match_all('/./us', $valeur);
        if ($longueur === false || $longueur > $maximum) {
            throw new ErreurApplication('Un filtre demandé est invalide.', 422);
        }

        return $valeur;
    }

    private function parametreSlug(string $nom): string
    {
        $valeur = $this->parametreTexte($nom, 180);
        if ($valeur !== '' && !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $valeur)) {
            throw new ErreurApplication('Une catégorie demandée est invalide.', 422);
        }

        return $valeur;
    }

    private function parametrePage(): int
    {
        $valeur = $_GET['page'] ?? '1';
        $page = filter_var($valeur, FILTER_VALIDATE_INT);
        if ($page === false || $page < 1 || $page > 10000) {
            throw new ErreurApplication('La page demandée est invalide.', 422);
        }

        return $page;
    }
}
