<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

final class NotificationService
{
    public function __construct(private readonly PDO $connexion)
    {
    }

    public function creer(
        int $utilisateurId,
        string $titre,
        string $message,
        string $type = 'information',
        string $canal = 'interne'
    ): int {
        $insert = $this->connexion->prepare(
            "INSERT INTO notifications
             (utilisateur_id, titre, message, type, canal, est_lue)
             VALUES (:utilisateur_id, :titre, :message, :type, :canal, 0)"
        );
        $insert->execute([
            'utilisateur_id' => $utilisateurId,
            'titre' => $titre,
            'message' => $message,
            'type' => $type,
            'canal' => $canal,
        ]);

        return (int) $this->connexion->lastInsertId();
    }
}
