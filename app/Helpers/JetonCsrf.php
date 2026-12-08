<?php

declare(strict_types=1);

namespace App\Helpers;

final class JetonCsrf
{
    public static function obtenir(): string
    {
        if (empty($_SESSION['_jeton_csrf'])) {
            $_SESSION['_jeton_csrf'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_jeton_csrf'];
    }

    public static function estValide(mixed $jeton): bool
    {
        return is_string($jeton)
            && isset($_SESSION['_jeton_csrf'])
            && hash_equals($_SESSION['_jeton_csrf'], $jeton);
    }
}
