<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ErreurApplication;

final class EtatCheckout
{
    /** Réactiver uniquement après validation du paiement et des règles de livraison. */
    public const OUVERT = false;

    public static function exigerOuvert(): void
    {
        if (!self::OUVERT) {
            throw new ErreurApplication('Les commandes et paiements en ligne sont temporairement fermés.', 503);
        }
    }
}
