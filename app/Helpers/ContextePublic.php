<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Repositories\SiteRepository;
use App\Services\PanierService;
use App\Services\PanierLivreService;
use PDO;

final class ContextePublic
{
    public static function charger(PDO $connexion, string $recherche = ''): array
    {
        $parametres = (new SiteRepository($connexion))->chargerParametres();
        $logo = self::lienValide($parametres['site.logo_url'] ?? null) ?? '';
        $telephone = $parametres['contact.telephone'] ?? '';
        $telephoneLien = preg_replace('/[^0-9+]/', '', $telephone);
        $emailContact = filter_var($parametres['contact.email'] ?? '', FILTER_VALIDATE_EMAIL) ?: '';
        $whatsappNumero = preg_replace('/\D+/', '', $parametres['contact.whatsapp'] ?? '');
        $lienWhatsApp = strlen($whatsappNumero) >= 8 ? 'https://wa.me/' . $whatsappNumero : '';
        $identifiantUtilisateur = filter_var($_SESSION['utilisateur_id'] ?? null, FILTER_VALIDATE_INT);
        $utilisateurId = $identifiantUtilisateur !== false && $identifiantUtilisateur > 0
            ? $identifiantUtilisateur
            : null;
        if (!isset($_SESSION['identifiant_invite']) || !is_string($_SESSION['identifiant_invite'])) {
            $_SESSION['identifiant_invite'] = bin2hex(random_bytes(24));
        }
        $nombreArticlesPanier = self::compterArticlesPanier(
            $connexion,
            $utilisateurId,
            (string) $_SESSION['identifiant_invite']
        );
        $termeRecherche = $recherche;

        return compact(
            'parametres',
            'logo',
            'telephone',
            'telephoneLien',
            'emailContact',
            'lienWhatsApp',
            'nombreArticlesPanier',
            'termeRecherche'
        );
    }

    public static function compterArticlesPanier(PDO $connexion, ?int $utilisateurId, string $identifiantInvite): int
    {
        return (new PanierService($connexion))->compterPourVisiteur($utilisateurId, $identifiantInvite)
            + (new PanierLivreService($connexion))->compter($utilisateurId, $identifiantInvite);
    }

    private static function lienValide(mixed $lien): ?string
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
