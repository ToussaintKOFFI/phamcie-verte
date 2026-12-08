<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Core\Database;
use App\Exceptions\ErreurApplication;
use App\Helpers\ContextePublic;
use App\Helpers\Html;
use App\Helpers\JetonCsrf;
use App\Services\PanierService;
use App\Services\PanierLivreService;
use JsonException;

final class PanierController
{
    public function index(): void
    {
        $service = new PanierService(Database::connexion());
        $utilisateurId = $this->utilisateurConnecteId();
        $identifiantInvite = $this->identifiantInvite();
        $service->marquerRepris($utilisateurId, $identifiantInvite);
        $articlesPanier = $service->chargerPourVisiteur($utilisateurId, $identifiantInvite);
        $nombreArticlesPanier = $service->compterPourVisiteur($utilisateurId, $identifiantInvite);
        $sousTotal = array_sum(array_column($articlesPanier, 'total_ligne'));
        $articlesLivresPanier = (new PanierLivreService(Database::connexion()))->charger(
            $utilisateurId,
            $identifiantInvite
        );
        $nombreArticlesPanier += count($articlesLivresPanier);
        $sousTotalLivres = array_sum(array_column($articlesLivresPanier, 'total_ligne'));
        $jetonCsrf = JetonCsrf::obtenir();
        $donnees = ['banniere' => null];
        $titre = 'Mon panier | La Pharmacie Verte';
        $description = 'Consultez les articles de votre panier.';
        $feuillesStyle = ['panier.css'];
        $inclurePanierJs = true;
        $contenu = '';
        ob_start();
        require dirname(__DIR__, 3) . '/resources/views/public/panier.php';
        $contenu = (string) ob_get_clean();
        require dirname(__DIR__, 3) . '/resources/views/layouts/public.php';
    }

    public function ajouter(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            throw new ErreurApplication('Méthode non autorisée.', 405);
        }

        $estJson = str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json');
        if ($estJson) {
            try {
                $donnees = json_decode((string) file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $exception) {
                throw new ErreurApplication('La demande reçue est invalide.', 400, $exception);
            }
        } else {
            $donnees = $_POST;
        }
        if (!is_array($donnees)) {
            throw new ErreurApplication('La demande reçue est invalide.', 400);
        }
        $jeton = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($donnees['_jeton_csrf'] ?? null);
        if (!JetonCsrf::estValide($jeton)) {
            throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 419);
        }

        $produitId = filter_var($donnees['produit_id'] ?? null, FILTER_VALIDATE_INT);
        $quantite = filter_var($donnees['quantite'] ?? 1, FILTER_VALIDATE_INT);
        if ($produitId === false || $quantite === false) {
            throw new ErreurApplication('Produit ou quantité invalide.', 422);
        }

        $utilisateurId = filter_var($_SESSION['utilisateur_id'] ?? null, FILTER_VALIDATE_INT);
        $utilisateurId = $utilisateurId !== false && $utilisateurId > 0 ? $utilisateurId : null;
        if ($utilisateurId === null && (!isset($_SESSION['identifiant_invite']) || !is_string($_SESSION['identifiant_invite']))) {
            $_SESSION['identifiant_invite'] = bin2hex(random_bytes(24));
        }
        $identifiantInvite = (string) ($_SESSION['identifiant_invite'] ?? '');

        $connexion = Database::connexion();
        (new PanierService($connexion))->ajouter(
            (int) $produitId,
            (int) $quantite,
            $utilisateurId,
            $identifiantInvite
        );

        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
            $nombreArticles = ContextePublic::compterArticlesPanier(
                $connexion,
                $utilisateurId,
                $identifiantInvite
            );
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(
                ['succes' => true, 'nombre_articles' => $nombreArticles, 'message' => 'Produit ajouté au panier.'],
                JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
            );
            return;
        }

        header('Location: ' . Html::url('/panier'), true, 303);
        exit;
    }

    public function retirer(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
            throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 419);
        }

        $ligneId = filter_var($_POST['ligne_id'] ?? null, FILTER_VALIDATE_INT);
        if ($ligneId === false || $ligneId < 1) {
            throw new ErreurApplication('La ligne de panier est invalide.', 422);
        }

        $service = new PanierService(Database::connexion());
        $service->retirerPourVisiteur((int) $ligneId, $this->utilisateurConnecteId(), $this->identifiantInvite());
        header('Location: ' . Html::url('/panier'), true, 303);
        exit;
    }

    public function modifier(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
            throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 419);
        }

        $ligneId = filter_var($_POST['ligne_id'] ?? null, FILTER_VALIDATE_INT);
        $quantite = filter_var($_POST['quantite'] ?? null, FILTER_VALIDATE_INT);
        if ($ligneId === false || $quantite === false) {
            throw new ErreurApplication('La ligne de panier ou sa quantité est invalide.', 422);
        }

        $service = new PanierService(Database::connexion());
        $service->modifierQuantite(
            (int) $ligneId,
            (int) $quantite,
            $this->utilisateurConnecteId(),
            $this->identifiantInvite()
        );
        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
            $this->repondreJson(['succes' => true]);
            return;
        }

        header('Location: ' . Html::url('/panier'), true, 303);
        exit;
    }

    public function modifierLivre(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
            throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 419);
        }
        $ligneId = filter_var($_POST['ligne_id'] ?? null, FILTER_VALIDATE_INT);
        $quantite = filter_var($_POST['quantite'] ?? null, FILTER_VALIDATE_INT);
        if ($ligneId === false || $quantite === false) {
            throw new ErreurApplication('La ligne de panier ou sa quantité est invalide.', 422);
        }

        (new PanierLivreService(Database::connexion()))->modifier(
            (int) $ligneId,
            (int) $quantite,
            $this->utilisateurConnecteId(),
            $this->identifiantInvite()
        );
        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
            $this->repondreJson(['succes' => true]);
            return;
        }

        header('Location: ' . Html::url('/panier'), true, 303);
        exit;
    }

    public function retirerLivre(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
            throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 419);
        }
        $ligneId = filter_var($_POST['ligne_id'] ?? null, FILTER_VALIDATE_INT);
        if ($ligneId === false) {
            throw new ErreurApplication('La ligne de panier est invalide.', 422);
        }

        (new PanierLivreService(Database::connexion()))->retirer(
            (int) $ligneId,
            $this->utilisateurConnecteId(),
            $this->identifiantInvite()
        );
        header('Location: ' . Html::url('/panier'), true, 303);
        exit;
    }

    private function repondreJson(array $donnees): void
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    private function utilisateurConnecteId(): ?int
    {
        if (($_SESSION['type_connexion'] ?? 'client') !== 'client') {
            return null;
        }
        $identifiant = filter_var($_SESSION['utilisateur_id'] ?? null, FILTER_VALIDATE_INT);

        return $identifiant !== false && $identifiant > 0 ? $identifiant : null;
    }

    private function identifiantInvite(): string
    {
        if (!isset($_SESSION['identifiant_invite']) || !is_string($_SESSION['identifiant_invite'])) {
            $_SESSION['identifiant_invite'] = bin2hex(random_bytes(24));
        }

        return $_SESSION['identifiant_invite'];
    }
}
