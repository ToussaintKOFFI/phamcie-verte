<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\JetonCsrf;
use PDO;

final class AdministrationAffichage
{
    public static function rendre(
        PDO $connexion,
        int $utilisateurId,
        string $vue,
        array $variables,
        string $titre,
        string $espace,
        array $feuillesStyle = []
    ): void {
        $jetonCsrf = JetonCsrf::obtenir();
        $messageAdmin = $variables['messageAdmin'] ?? $_SESSION['message_admin'] ?? '';
        unset($_SESSION['message_admin']);
        $adminContexte = AdministrationContexte::charger($connexion, $utilisateurId);
        $titrePageAdmin = $titre;
        $espaceAdmin = $espace;
        $feuillesStyleAdmin = $feuillesStyle;
        extract($variables, EXTR_SKIP);

        $repertoire = dirname(__DIR__, 2) . '/resources/views/admin';
        if (str_starts_with($vue, 'contact/')) {
            $repertoire = dirname(__DIR__, 2) . '/resources/views/admin-contact';
            $vue = substr($vue, strlen('contact/'));
        } elseif (str_starts_with($vue, 'sante/')) {
            $repertoire = dirname(__DIR__, 2) . '/resources/views/admin-sante';
            $vue = substr($vue, strlen('sante/'));
        }

        ob_start();
        require $repertoire . '/' . $vue . '.php';
        $contenu = (string) ob_get_clean();
        require dirname(__DIR__, 2) . '/resources/views/layouts/administration.php';
    }
}
