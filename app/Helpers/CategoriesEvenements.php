<?php

declare(strict_types=1);

namespace App\Helpers;

final class CategoriesEvenements
{
    /** @return array<string, string> */
    public static function options(): array
    {
        return [
            'atelier' => 'Ateliers',
            'conference' => 'Conférences',
            'webinaire' => 'Webinaires',
            'salon' => 'Salons',
            'special' => 'Événements spéciaux',
        ];
    }

    public static function libelle(?string $categorie): string
    {
        return self::options()[$categorie ?? ''] ?? 'Rencontres';
    }
}
