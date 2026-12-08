<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ErreurApplication;

final class ModePaiementService
{
    public static function estSimulation(): bool
    {
        return self::mode() === 'simulation';
    }

    public static function exigerSimulation(): void
    {
        if (!self::estSimulation()) {
            throw new ErreurApplication('Les paiements de livres ne sont disponibles qu’en mode simulation.', 503);
        }
    }

    public static function mode(): string
    {
        $mode = $_ENV['PAYMENT_MODE'] ?? getenv('PAYMENT_MODE');

        return is_string($mode) && trim($mode) !== '' ? strtolower(trim($mode)) : 'simulation';
    }
}
