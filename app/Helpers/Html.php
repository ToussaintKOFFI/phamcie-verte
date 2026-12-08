<?php

declare(strict_types=1);

namespace App\Helpers;

final class Html
{
    public static function echapper(?string $valeur): string
    {
        return htmlspecialchars($valeur ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function extrait(?string $texte, int $longueur = 150): string
    {
        $texte = trim(strip_tags($texte ?? ''));
        if (function_exists('mb_substr')) {
            return mb_substr($texte, 0, $longueur, 'UTF-8');
        }

        return substr($texte, 0, $longueur);
    }

    public static function texte(?string $valeur): string
    {
        return nl2br(self::echapper($valeur), false);
    }

    public static function url(string $chemin): string
    {
        if (!str_starts_with($chemin, '/') || str_starts_with($chemin, '//')) {
            return $chemin;
        }

        $cheminBase = parse_url($_ENV['APP_URL'] ?? '', PHP_URL_PATH);
        if (!is_string($cheminBase)) {
            return $chemin;
        }

        return rtrim($cheminBase, '/') . $chemin;
    }
}
