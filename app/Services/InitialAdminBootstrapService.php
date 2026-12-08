<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ErreurApplication;
use PDO;
use Throwable;

final class InitialAdminBootstrapService
{
    public function estDisponible(PDO $connexion): bool
    {
        $requete = $connexion->query(
            "SELECT role.id
             FROM roles role
             WHERE role.nom = 'super_administrateur'
               AND NOT EXISTS (
                   SELECT 1 FROM utilisateur_roles utilisateur_role
                   WHERE utilisateur_role.role_id = role.id
               )
             LIMIT 1"
        );

        return $requete->fetchColumn() !== false;
    }

    public function creer(PDO $connexion, string $nom, string $prenom, string $email, string $hashMotDePasse): int
    {
        $connexion->beginTransaction();
        try {
            $verifierRole = $connexion->prepare(
                "SELECT id FROM roles WHERE nom = 'super_administrateur'"
                . ($connexion->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '')
            );
            $verifierRole->execute();
            $roleId = $verifierRole->fetchColumn();
            if ($roleId === false) {
                throw new ErreurApplication('Le rôle super-administrateur n’est pas configuré.', 409);
            }

            $verifierCompte = $connexion->prepare(
                'SELECT COUNT(*) FROM utilisateur_roles WHERE role_id = :role_id'
            );
            $verifierCompte->execute(['role_id' => $roleId]);
            if ((int) $verifierCompte->fetchColumn() > 0) {
                throw new ErreurApplication('La configuration initiale est déjà terminée.', 409);
            }

            $nombrePermissions = (int) $connexion->query('SELECT COUNT(*) FROM permissions')->fetchColumn();
            if ($nombrePermissions === 0) {
                throw new ErreurApplication('Aucune permission n’est configurée pour le rôle administrateur.', 409);
            }

            $creation = $connexion->prepare(
                "INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, statut)
                 VALUES (:nom, :prenom, :email, :mot_de_passe, 'actif')"
            );
            $creation->execute([
                'nom' => $nom,
                'prenom' => $prenom,
                'email' => $email,
                'mot_de_passe' => $hashMotDePasse,
            ]);
            $utilisateurId = (int) $connexion->lastInsertId();

            $ajoutPermissions = $connexion->prepare(
                'INSERT INTO role_permissions (role_id, permission_id)
                 SELECT :role_id, permission.id
                 FROM permissions permission
                 WHERE NOT EXISTS (
                     SELECT 1 FROM role_permissions existante
                     WHERE existante.role_id = :role_id_existant
                       AND existante.permission_id = permission.id
                 )'
            );
            $ajoutPermissions->execute([
                'role_id' => $roleId,
                'role_id_existant' => $roleId,
            ]);

            $connexion->prepare(
                'INSERT INTO utilisateur_roles (utilisateur_id, role_id)
                 VALUES (:utilisateur_id, :role_id)'
            )->execute([
                'utilisateur_id' => $utilisateurId,
                'role_id' => $roleId,
            ]);

            $journal = $connexion->prepare(
                "INSERT INTO journaux_activites
                 (utilisateur_id, action, module, description, adresse_ip, navigateur, donnees_avant, donnees_apres)
                 VALUES (:utilisateur_id, 'super_administrateur_initialise', 'administration',
                         'Création du premier compte super-administrateur.', :ip, :navigateur, :avant, :apres)"
            );
            $journal->execute([
                'utilisateur_id' => $utilisateurId,
                'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
                'navigateur' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 1000),
                'avant' => json_encode([], JSON_THROW_ON_ERROR),
                'apres' => json_encode(['email' => $email], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            ]);

            $connexion->commit();

            return $utilisateurId;
        } catch (Throwable $exception) {
            if ($connexion->inTransaction()) {
                $connexion->rollBack();
            }
            throw $exception;
        }
    }
}
