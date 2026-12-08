<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Core\Database;
use App\Exceptions\ErreurApplication;
use App\Helpers\ContextePublic;
use App\Helpers\Html;

final class LegaleController
{
    public function page(): void
    {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $segments = array_values(array_filter(explode('/', $uri)));
        $slug = (string) end($segments);
        $mapper = [
            'cgv' => 'cgv',
            'cgu' => 'cgu',
            'confidentialite' => 'confidentialite',
            'livraison' => 'livraison',
            'remboursements' => 'remboursements',
            'mentions-legales' => 'mentions-legales',
        ];
        $slug = $mapper[$slug] ?? '';
        if ($slug === '') {
            throw new ErreurApplication('Page introuvable.', 404);
        }
        $requete = Database::connexion()->prepare(
            "SELECT titre, contenu, meta_titre, meta_description
             FROM pages
             WHERE slug = :slug AND statut = 'publie'
             LIMIT 1"
        );
        $requete->execute(['slug' => $slug]);
        $page = $requete->fetch();

        $connexion = Database::connexion();
        extract(ContextePublic::charger($connexion), EXTR_SKIP);
        $titre = $page['meta_titre'] ?? ($page['titre'] ?? 'Informations légales');
        $description = $page['meta_description'] ?? 'Informations légales de La Pharmacie Verte.';
        $pageCourante = 'pharmacie';
        $donnees = ['banniere' => null];
        $feuillesStyle = ['boutique.css'];
        $inclureAccueilJs = true;
        $inclureScenesThree = false;
        $schemaOrg = null;
        ob_start();
        require dirname(__DIR__, 3) . '/resources/views/public/legale.php';
        $contenu = (string) ob_get_clean();
        require dirname(__DIR__, 3) . '/resources/views/layouts/public.php';
    }
}
