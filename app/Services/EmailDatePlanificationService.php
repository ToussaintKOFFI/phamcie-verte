<?php

declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;

final class EmailDatePlanificationService
{
    public static function normaliser(mixed $valeur, ?string $dateExistante = null): ?string
    {
        if ($valeur === '' || $valeur === null) {
            return null;
        }
        if (!is_string($valeur) || preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $valeur) !== 1) {
            throw new RuntimeException('La date de programmation est invalide.');
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $valeur, new DateTimeZone('UTC'));
        $erreurs = DateTimeImmutable::getLastErrors();
        if ($date === false || ($erreurs !== false && ($erreurs['warning_count'] > 0 || $erreurs['error_count'] > 0))
            || $date->format('Y-m-d\TH:i') !== $valeur) {
            throw new RuntimeException('La date de programmation est invalide.');
        }

        $dateFormatee = $date->format('Y-m-d H:i:s');
        if ($dateFormatee !== $dateExistante && $dateFormatee <= gmdate('Y-m-d H:i:s')) {
            throw new RuntimeException('La date de programmation doit être dans le futur.');
        }

        return $dateFormatee;
    }
}
