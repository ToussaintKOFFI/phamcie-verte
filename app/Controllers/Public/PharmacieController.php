<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Core\Database;
use App\Helpers\ContextePublic;
use App\Helpers\Html;
use App\Helpers\JetonCsrf;
use App\Repositories\PharmacieRepository;
use App\Repositories\SiteRepository;

final class PharmacieController
{
    public function index(): void
    {
        $connexion = Database::connexion();
        $donnees = (new PharmacieRepository($connexion))->chargerContenu();
        $parametres = (new SiteRepository($connexion))->chargerParametres();
        $logo = $this->lienValide($parametres['site.logo_url'] ?? null) ?? '';
        $telephone = $parametres['contact.telephone'] ?? '';
        $telephoneLien = preg_replace('/[^0-9+]/', '', $telephone);
        $emailContact = filter_var($parametres['contact.email'] ?? '', FILTER_VALIDATE_EMAIL) ?: '';
        $whatsappNumero = preg_replace('/\D+/', '', $parametres['contact.whatsapp'] ?? '');
        $lienWhatsApp = strlen($whatsappNumero) >= 8
            ? 'https://wa.me/' . $whatsappNumero
            : '';
        $utilisateurId = $this->utilisateurConnecteId();
        $identifiantInvite = $this->identifiantInvite();
        $nombreArticlesPanier = ContextePublic::compterArticlesPanier(
            $connexion,
            $utilisateurId,
            $identifiantInvite
        );
        $pagePresentation = $donnees['presentation'];
        $titre = !empty($pagePresentation['meta_titre'])
            ? $pagePresentation['meta_titre']
            : 'La Pharmacie | La Pharmacie Verte';
        $description = !empty($pagePresentation['meta_description'])
            ? $pagePresentation['meta_description']
            : 'Découvrez l’identité, l’histoire, la mission et les engagements de La Pharmacie Verte.';
        $pageCourante = 'pharmacie';
        $jetonCsrf = JetonCsrf::obtenir();
        $inclureAccueilJs = true;
        $inclureScenesThree = true;
        $feuillesStyle = ['immersive.css', 'pharmacie.css', 'pages-editoriales.css'];
        $schemaOrg = json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'Pharmacy',
            'name' => 'La Pharmacie Verte',
            'url' => rtrim((string) ($_ENV['APP_URL'] ?? ''), '/') . '/pharmacie',
        ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        ob_start();
        require dirname(__DIR__, 3) . '/resources/views/public/pharmacie.php';
        $contenu = (string) ob_get_clean();
        require dirname(__DIR__, 3) . '/resources/views/layouts/public.php';
    }

    private function utilisateurConnecteId(): ?int
    {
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

    private function lienValide(mixed $lien): ?string
    {
        if (!is_string($lien) || $lien === '' || str_contains($lien, '\\')) {
            return null;
        }

        if (str_starts_with($lien, '/') && !str_starts_with($lien, '//')) {
            return $lien;
        }

        $schema = parse_url($lien, PHP_URL_SCHEME);
        $hote = parse_url($lien, PHP_URL_HOST);
        if (filter_var($lien, FILTER_VALIDATE_URL) && $hote !== null && in_array(strtolower((string) $schema), ['http', 'https'], true)) {
            return $lien;
        }

        return null;
    }
}
