<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\AdminAccess;
use App\Repositories\ClientRepository;
use PDO;

final class AuthentificationService
{
    public function __construct(private readonly PDO $connexion)
    {
    }

    /**
     * @return array{utilisateur: ?array, authentifie: bool}
     */
    public function verifier(string $courriel, string $motDePasse, bool $administrateurUniquement = false): array
    {
        $utilisateur = (new ClientRepository($this->connexion))->trouverParCourriel($courriel);
        $authentifie = $utilisateur !== null
            && $utilisateur['statut'] === 'actif'
            && password_verify($motDePasse, $utilisateur['mot_de_passe']);

        if ($authentifie && $administrateurUniquement) {
            $authentifie = AdminAccess::estAdministrateur($this->connexion, (int) $utilisateur['id']);
        }

        return [
            'utilisateur' => $utilisateur,
            'authentifie' => $authentifie,
        ];
    }
}
