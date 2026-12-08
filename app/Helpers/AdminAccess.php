<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Exceptions\ErreurApplication;
use PDO;

final class AdminAccess
{
    private const PERMISSIONS_ADMINISTRATIVES = [
        'tableau_bord.consulter',
        'audit.consulter',
        'utilisateurs.consulter',
        'utilisateurs.gerer',
        'roles.gerer',
        'produits.consulter',
        'produits.gerer',
        'commandes.consulter',
        'commandes.gerer',
        'paiements.consulter',
        'stocks.gerer',
        'formations.gerer',
        'contenu.gerer',
        'rapports.consulter',
        'sante_naturelle.gerer',
        'sante_naturelle.verifier',
        'sante_naturelle.publier',
        'contact.demandes.consulter',
        'contact.demandes.gerer',
        'contact.faq.gerer',
        'contact.coordonnees.gerer',
        'emails.gerer',
    ];

    public static function exiger(PDO $connexion, array $permissions): int
    {
        $utilisateurId = self::utilisateurConnecteId();

        if (!self::aUnePermission($connexion, (int) $utilisateurId, $permissions)) {
            throw new ErreurApplication('Vous ne disposez pas des autorisations nécessaires.', 403);
        }

        return (int) $utilisateurId;
    }

    public static function exigerAdministrateur(PDO $connexion): int
    {
        $utilisateurId = self::utilisateurConnecteId();
        if (!self::estAdministrateur($connexion, $utilisateurId)) {
            throw new ErreurApplication('Vous ne disposez pas des autorisations nécessaires.', 403);
        }

        return $utilisateurId;
    }

    public static function aUnePermission(PDO $connexion, int $utilisateurId, array $permissions): bool
    {
        if (!$permissions) {
            throw new \LogicException('Une permission est nécessaire pour accéder à l’administration.');
        }

        $marqueurs = implode(', ', array_fill(0, count($permissions), '?'));
        $requete = $connexion->prepare(
            "SELECT COUNT(DISTINCT permission.nom)
             FROM utilisateurs utilisateur
             INNER JOIN utilisateur_roles utilisateur_role ON utilisateur_role.utilisateur_id = utilisateur.id
             INNER JOIN role_permissions role_permission ON role_permission.role_id = utilisateur_role.role_id
             INNER JOIN permissions permission ON permission.id = role_permission.permission_id
             WHERE utilisateur.id = ? AND utilisateur.statut = 'actif'
               AND permission.nom IN (" . $marqueurs . ')'
        );
        $requete->execute(array_merge([$utilisateurId], $permissions));

        return (int) $requete->fetchColumn() > 0;
    }

    public static function estAdministrateur(PDO $connexion, int $utilisateurId): bool
    {
        return self::aUnePermission($connexion, $utilisateurId, self::PERMISSIONS_ADMINISTRATIVES);
    }

    private static function utilisateurConnecteId(): int
    {
        $utilisateurId = filter_var($_SESSION['utilisateur_id'] ?? null, FILTER_VALIDATE_INT);
        if ($utilisateurId === false || $utilisateurId < 1) {
            header('Location: ' . Html::url('/admin/connexion'), true, 303);
            exit;
        }

        return (int) $utilisateurId;
    }
}
