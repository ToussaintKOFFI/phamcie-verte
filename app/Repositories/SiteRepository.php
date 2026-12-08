<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class SiteRepository
{
    public function __construct(private readonly PDO $connexion)
    {
    }

    public function chargerParametres(): array
    {
        $requete = $this->connexion->query(
            "SELECT cle, valeur
             FROM parametres
             WHERE groupe IN ('site', 'contact', 'accueil')"
        );
        $parametres = [];
        foreach ($requete->fetchAll() as $parametre) {
            $parametres[$parametre['cle']] = $parametre['valeur'];
        }
        $parametres['_navigation_public'] = $this->decoderLiens($parametres['site.navigation_public'] ?? null);
        $parametres['_footer_links_public'] = $this->decoderLiens($parametres['site.footer_links_public'] ?? null);

        return $parametres;
    }

    private function decoderLiens(?string $json): ?array
    {
        if ($json === null || $json === '') {
            return null;
        }
        try {
            $donnees = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }
        if (!is_array($donnees)) {
            return null;
        }
        $liens = [];
        foreach ($donnees as $lien) {
            if (!is_array($lien)
                || !is_string($lien['libelle'] ?? null)
                || !is_string($lien['url'] ?? null)
                || trim($lien['libelle']) === ''
                || strlen($lien['libelle']) > 60
                || !$this->urlValide($lien['url'])) {
                continue;
            }
            $liens[] = ['libelle' => trim($lien['libelle']), 'url' => $lien['url']];
            if (count($liens) >= 12) {
                break;
            }
        }

        return $liens ?: null;
    }

    private function urlValide(string $url): bool
    {
        if (str_starts_with($url, '/') && !str_starts_with($url, '//') && !str_contains($url, '\\')) {
            return preg_match('~^/[A-Za-z0-9/_.,?=&%#:+-]*$~', $url) === 1
                && !in_array('..', explode('/', (string) parse_url($url, PHP_URL_PATH)), true);
        }
        if (str_starts_with($url, '#')) {
            return preg_match('/^#[A-Za-z0-9_-]+$/', $url) === 1;
        }
        if (str_starts_with(strtolower($url), 'mailto:')) {
            return filter_var(substr($url, 7), FILTER_VALIDATE_EMAIL) !== false;
        }

        return filter_var($url, FILTER_VALIDATE_URL) !== false
            && strtolower((string) parse_url($url, PHP_URL_SCHEME)) === 'https'
            && parse_url($url, PHP_URL_HOST) !== null;
    }
}
