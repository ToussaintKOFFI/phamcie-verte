<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Exceptions\ErreurApplication;
use App\Helpers\AdminAccess;
use App\Helpers\JetonCsrf;
use App\Services\AdministrationAffichage;
use App\Services\MediaAdministrationService;

final class MediaAdministrationController
{
    public function index(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['contenu.gerer']);
        $recherche = $_GET['q'] ?? '';
        if (!is_string($recherche) || strlen($recherche) > 100) {
            throw new ErreurApplication('Le terme de recherche est invalide.', 422);
        }
        $medias = (new MediaAdministrationService($connexion))->lister(trim($recherche) === '' ? null : trim($recherche));
        AdministrationAffichage::rendre(
            $connexion,
            $utilisateurId,
            'medias',
            ['medias' => $medias, 'recherche' => trim($recherche)],
            'Médiathèque',
            'Gestion des contenus'
        );
    }

    public function televerser(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['contenu.gerer']);
        $this->verifierPost();
        (new MediaAdministrationService($connexion))->televerser($_FILES['image'] ?? [], $utilisateurId);
        $_SESSION['message_admin'] = 'Le média a été téléversé et ajouté à la bibliothèque.';
        $this->rediriger('/admin/medias');
    }

    public function supprimer(): void
    {
        $connexion = Database::connexion();
        AdminAccess::exiger($connexion, ['contenu.gerer']);
        $this->verifierPost();
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            throw new ErreurApplication('Le média sélectionné est invalide.', 422);
        }
        (new MediaAdministrationService($connexion))->supprimer((int) $id);
        $_SESSION['message_admin'] = 'Le média inutilisé a été supprimé.';
        $this->rediriger('/admin/medias');
    }

    private function verifierPost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
            throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 419);
        }
    }

    private function rediriger(string $url): never
    {
        header('Location: ' . \App\Helpers\Html::url($url), true, 303);
        exit;
    }
}
