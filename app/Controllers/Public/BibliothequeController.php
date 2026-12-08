<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Core\Database;
use App\Exceptions\ErreurApplication;
use App\Helpers\ContextePublic;
use App\Helpers\Html;
use App\Helpers\JetonCsrf;
use App\Repositories\BibliothequeRepository;
use App\Services\LivreFichierService;
use App\Services\ModePaiementService;
use App\Services\PanierLivreService;
use RuntimeException;

final class BibliothequeController
{
    private const LIVRES_PAR_PAGE = 12;

    public function index(): void
    {
        $connexion = Database::connexion();
        $repository = new BibliothequeRepository($connexion);
        $recherche = $_GET['q'] ?? '';
        if (!is_string($recherche) || strlen($recherche) > 200) {
            throw new ErreurApplication('La recherche de la bibliothèque est invalide.', 422);
        }
        $recherche = trim($recherche);
        $collections = $repository->listerCollectionsPubliees();
        $collectionValeur = $_GET['collection'] ?? '';
        $collectionId = null;
        if ($collectionValeur !== '') {
            $collectionId = filter_var($collectionValeur, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($collectionId === false || !in_array((int) $collectionId, array_map(
                static fn(array $collection): int => (int) $collection['id'],
                $collections
            ), true)) {
                throw new ErreurApplication('La collection demandée est introuvable.', 404);
            }
            $collectionId = (int) $collectionId;
        }
        $collectionSelectionnee = null;
        $collectionMumy = null;
        foreach ($collections as $collection) {
            if ((int) $collection['id'] === $collectionId) {
                $collectionSelectionnee = $collection;
            }
            if ($collectionMumy === null && stripos((string) $collection['nom'], 'mumy') !== false) {
                $collectionMumy = $collection;
            }
        }
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($page === false) {
            throw new ErreurApplication('La page demandée est invalide.', 422);
        }
        $total = $repository->compterLivresPublies($recherche, $collectionId);
        $pages = max(1, (int) ceil($total / self::LIVRES_PAR_PAGE));
        if ($page > $pages) {
            throw new ErreurApplication('Cette page de la bibliothèque est introuvable.', 404);
        }
        $livres = $repository->listerLivresPublies(
            self::LIVRES_PAR_PAGE,
            ($page - 1) * self::LIVRES_PAR_PAGE,
            $recherche,
            $collectionId
        );
        $this->afficher('bibliotheque', $connexion, [
            'livres' => $livres,
            'collections' => $collections,
            'collectionSelectionnee' => $collectionSelectionnee,
            'collectionMumy' => $collectionMumy,
            'recherche' => $recherche,
            'jetonCsrf' => JetonCsrf::obtenir(),
            'page' => $page,
            'pages' => $pages,
            'titre' => 'Bibliothèque | La Pharmacie Verte',
            'description' => 'Découvrez les livres et ressources publiés par La Pharmacie Verte.',
        ]);
    }

    public function livre(string $slug): void
    {
        $connexion = Database::connexion();
        $repository = new BibliothequeRepository($connexion);
        $livre = $repository->trouverLivrePublie($slug);
        if ($livre === null) {
            throw new ErreurApplication('Livre introuvable.', 404);
        }
        $utilisateurId = $this->utilisateurConnecteId();
        $aAccesLivre = $utilisateurId !== null
            && (int) $livre['a_fichier_numerique'] === 1
            && $repository->aDroitActif($utilisateurId, (int) $livre['id']);
        $peutAcheter = (float) $livre['prix'] > 0
            && in_array($livre['type_livre'], ['physique', 'numerique', 'mixte'], true);
        $fichierIndisponible = false;
        if ($peutAcheter && $livre['type_livre'] === 'numerique') {
            $fichier = $repository->trouverFichierPublie($slug);
            try {
                (new LivreFichierService())->cheminAbsolu($fichier['fichier_numerique'] ?? null);
            } catch (RuntimeException) {
                $peutAcheter = false;
                $fichierIndisponible = true;
            }
        }
        $reprendreAchat = ($_SESSION['reprendre_achat_livre'] ?? null) === $slug;
        if ($reprendreAchat) {
            unset($_SESSION['reprendre_achat_livre']);
        }
        $this->afficher('livre', $connexion, [
            'livre' => $livre,
            'aAccesLivre' => $aAccesLivre,
            'peutAcheter' => $peutAcheter,
            'checkoutOuvert' => ModePaiementService::estSimulation(),
            'fichierIndisponible' => $fichierIndisponible,
            'reprendreAchat' => $reprendreAchat,
            'jetonCsrf' => JetonCsrf::obtenir(),
            'titre' => $livre['titre'] . ' | Bibliothèque',
            'description' => Html::extrait($livre['description'], 160),
        ]);
    }

    public function acheter(string $slug): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            throw new ErreurApplication('Méthode non autorisée.', 405);
        }
        if (!JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
            throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 419);
        }
        ModePaiementService::exigerSimulation();

        $connexion = Database::connexion();
        $repository = new BibliothequeRepository($connexion);
        $livre = $repository->trouverLivrePublie($slug);
        if ($livre === null) {
            throw new ErreurApplication('Livre introuvable.', 404);
        }
        $disponible = in_array($livre['type_livre'], ['physique', 'numerique', 'mixte'], true)
            && (float) $livre['prix'] > 0;
        if (!$disponible) {
            throw new ErreurApplication('Ce livre n’est pas disponible à l’achat.', 409);
        }
        if ($livre['type_livre'] === 'numerique') {
            $fichier = $repository->trouverFichierPublie($slug);
            try {
                (new LivreFichierService())->cheminAbsolu($fichier['fichier_numerique'] ?? null);
            } catch (RuntimeException $exception) {
                throw new ErreurApplication('Le fichier de ce livre est momentanément indisponible.', 409, $exception);
            }
        }

        $utilisateurId = $this->utilisateurConnecteId();
        if (($_SESSION['type_connexion'] ?? 'client') !== 'client') {
            $utilisateurId = null;
        }
        if (!isset($_SESSION['identifiant_invite']) || !is_string($_SESSION['identifiant_invite'])) {
            $_SESSION['identifiant_invite'] = bin2hex(random_bytes(24));
        }
        (new PanierLivreService($connexion))->ajouter(
            (int) $livre['id'],
            $utilisateurId,
            (string) $_SESSION['identifiant_invite']
        );

        header('Location: ' . Html::url('/panier'), true, 303);
    }

    public function extrait(string $slug): void
    {
        $livre = (new BibliothequeRepository(Database::connexion()))->trouverExtraitPublie($slug);
        if ($livre === null || empty($livre['extrait_gratuit'])) {
            throw new ErreurApplication('Aucun extrait gratuit n’est disponible pour ce livre.', 404);
        }

        $this->servirPdf((new LivreFichierService())->cheminAbsolu($livre['extrait_gratuit']), false);
    }

    public function lire(string $slug): void
    {
        $this->servirLivreNumerique($slug, false);
    }

    public function telecharger(string $slug): void
    {
        $this->servirLivreNumerique($slug, true);
    }

    private function servirLivreNumerique(string $slug, bool $telecharger): void
    {
        $utilisateurId = $this->utilisateurConnecteId();
        if ($utilisateurId === null) {
            header('Location: ' . Html::url('/client/connexion'), true, 303);
            exit;
        }

        $repository = new BibliothequeRepository(Database::connexion());
        $livre = $repository->trouverFichierPublie($slug);
        if ($livre === null || empty($livre['fichier_numerique'])) {
            throw new ErreurApplication('Le document numérique est introuvable.', 404);
        }
        if (!$repository->aDroitActif($utilisateurId, (int) $livre['id'])) {
            throw new ErreurApplication('Un droit d’accès actif est nécessaire pour consulter ce livre.', 403);
        }

        $fichier = (new LivreFichierService())->cheminAbsolu($livre['fichier_numerique']);
        $this->servirPdf($fichier, $telecharger);
    }

    private function servirPdf(string $fichier, bool $telecharger): never
    {
        $taille = filesize($fichier);
        if (!is_int($taille)) {
            throw new RuntimeException('Impossible de déterminer la taille du document.');
        }

        header('Content-Type: application/pdf');
        header('Content-Length: ' . $taille);
        header('Content-Disposition: ' . ($telecharger ? 'attachment' : 'inline') . '; filename="livre.pdf"');
        header('Cache-Control: private, no-store, max-age=0');
        header('X-Content-Type-Options: nosniff');
        readfile($fichier);
        exit;
    }

    private function utilisateurConnecteId(): ?int
    {
        $id = filter_var($_SESSION['utilisateur_id'] ?? null, FILTER_VALIDATE_INT);

        return $id !== false && $id !== null && $id > 0 ? $id : null;
    }

    private function afficher(string $vue, \PDO $connexion, array $donneesPage): void
    {
        extract(ContextePublic::charger($connexion), EXTR_SKIP);
        extract($donneesPage, EXTR_SKIP);
        $pageCourante = 'bibliotheque';
        $donnees = ['banniere' => null];
        $feuillesStyle = ['bibliotheque.css', 'learning-pages.css', 'learning-reference.css'];
        $inclureAccueilJs = true;
        $inclureLearningPagesJs = true;
        $inclureScenesThree = false;
        $schemaOrg = null;

        ob_start();
        require dirname(__DIR__, 3) . '/resources/views/public/' . $vue . '.php';
        $contenu = (string) ob_get_clean();
        require dirname(__DIR__, 3) . '/resources/views/layouts/public.php';
    }
}
