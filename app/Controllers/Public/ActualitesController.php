<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Core\Database;
use App\Exceptions\ErreurApplication;
use App\Helpers\ContextePublic;
use App\Helpers\Html;
use App\Repositories\ActualitesRepository;

final class ActualitesController
{
    public function index(): void
    {
        $connexion = Database::connexion();
        $repository = new ActualitesRepository($connexion);
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($page === false) {
            throw new ErreurApplication('La page demandée est invalide.', 422);
        }
        $total = $repository->compter();
        $parPage = 12;
        $pages = max(1, (int) ceil($total / $parPage));
        if ($page > $pages) {
            throw new ErreurApplication('Cette page du journal est introuvable.', 404);
        }
        $actualites = $repository->lister($page, $parPage);
        $this->afficher('actualites', $connexion, [
            'actualites' => $actualites,
            'page' => $page,
            'pages' => $pages,
            'titre' => 'Actualités | La Pharmacie Verte',
            'description' => 'Les articles et actualités publiés par La Pharmacie Verte.',
        ]);
    }

    public function article(string $slug): void
    {
        $connexion = Database::connexion();
        $article = (new ActualitesRepository($connexion))->trouver($slug);
        if ($article === null) {
            throw new ErreurApplication('Cet article est introuvable.', 404);
        }

        $this->afficher('actualite', $connexion, [
            'article' => $article,
            'titre' => $article['meta_titre'] ?: $article['titre'] . ' | La Pharmacie Verte',
            'description' => Html::extrait($article['meta_description'] ?: $article['resume'], 160),
        ]);
    }

    private function afficher(string $vue, \PDO $connexion, array $donneesPage): void
    {
        $contexte = ContextePublic::charger($connexion);
        extract($contexte, EXTR_SKIP);
        extract($donneesPage, EXTR_SKIP);
        $pageCourante = 'actualites';
        $donnees = ['banniere' => null];
        $feuillesStyle = ['sante-naturelle.css', 'pages-editoriales.css'];
        $inclureAccueilJs = true;
        $inclureScenesThree = false;
        $schemaOrg = null;

        ob_start();
        require dirname(__DIR__, 3) . '/resources/views/public/' . $vue . '.php';
        $contenu = (string) ob_get_clean();
        require dirname(__DIR__, 3) . '/resources/views/layouts/public.php';
    }
}
