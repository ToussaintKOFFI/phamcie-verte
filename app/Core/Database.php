<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $connexion = null;

    public static function connexion(): PDO
    {
        if (self::$connexion === null) {
            $hote = self::variable('DB_HOST') ?? '127.0.0.1';
            $port = self::variable('DB_PORT') ?? '3306';
            $base = self::variable('DB_DATABASE');
            $utilisateur = self::variable('DB_USERNAME');
            $motDePasse = self::variable('DB_PASSWORD') ?? '';

            if ($base === null || $base === '' || $utilisateur === null || $utilisateur === '') {
                throw new RuntimeException('La configuration de la base de données est incomplète.');
            }

            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                $hote,
                $port,
                $base
            );

            try {
                self::$connexion = new PDO($dsn, $utilisateur, $motDePasse, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
                self::$connexion->exec("SET time_zone = '+00:00'");
            } catch (PDOException $exception) {
                throw new RuntimeException('Connexion à la base de données impossible.', 500, $exception);
            }
        }

        return self::$connexion;
    }

    private static function variable(string $nom): ?string
    {
        $valeur = $_ENV[$nom] ?? getenv($nom);

        return is_string($valeur) ? $valeur : null;
    }
}
