<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Exceptions\ErreurApplication;
use App\Helpers\AdminAccess;
use App\Helpers\JetonCsrf;
use App\Services\AdministrationAffichage;
use PDO;

final class RoleAdministrationController
{
    public function index(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['roles.gerer']);
        $roles = $connexion->query(
            'SELECT role.id, role.nom, role.description, COUNT(DISTINCT utilisateur_role.utilisateur_id) AS utilisateurs,
                    COUNT(DISTINCT role_permission.permission_id) AS permissions
             FROM roles role
             LEFT JOIN utilisateur_roles utilisateur_role ON utilisateur_role.role_id = role.id
             LEFT JOIN role_permissions role_permission ON role_permission.role_id = role.id
             GROUP BY role.id ORDER BY role.nom'
        )->fetchAll();
        $roleId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if ($roleId === false || $roleId < 1) {
            $roleId = null;
        }
        $role = null;
        $permissionsRole = [];
        if ($roleId !== null) {
            $requete = $connexion->prepare('SELECT id, nom, description FROM roles WHERE id = :id');
            $requete->execute(['id' => $roleId]);
            $role = $requete->fetch();
            if (!$role) {
                throw new ErreurApplication('Rôle introuvable.', 404);
            }
            $affectations = $connexion->prepare('SELECT permission_id FROM role_permissions WHERE role_id = :id');
            $affectations->execute(['id' => $roleId]);
            $permissionsRole = array_fill_keys($affectations->fetchAll(PDO::FETCH_COLUMN), true);
        }
        $permissions = $connexion->query(
            'SELECT id, nom, description, module FROM permissions ORDER BY module, nom'
        )->fetchAll();

        AdministrationAffichage::rendre(
            $connexion,
            $utilisateurId,
            'roles',
            [
                'roles' => $roles,
                'role' => $role,
                'permissionsRole' => $permissionsRole,
                'permissionsDisponibles' => $permissions,
            ],
            'Rôles et permissions',
            'Sécurité et accès'
        );
    }

    public function enregistrer(): void
    {
        $connexion = Database::connexion();
        $acteurId = AdminAccess::exiger($connexion, ['roles.gerer']);
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
            throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 419);
        }
        $roleId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if ($roleId === false || $roleId < 1) {
            throw new ErreurApplication('Le rôle sélectionné est invalide.', 422);
        }
        $roleRequete = $connexion->prepare('SELECT id, nom, description FROM roles WHERE id = :id');
        $roleRequete->execute(['id' => $roleId]);
        $role = $roleRequete->fetch();
        if (!$role) {
            throw new ErreurApplication('Rôle introuvable.', 404);
        }
        if ($role['nom'] === 'super_administrateur') {
            throw new ErreurApplication('Les permissions du rôle super-administrateur sont protégées.', 409);
        }
        $description = $_POST['description'] ?? '';
        if (!is_string($description) || strlen($description) > 1000) {
            throw new ErreurApplication('La description du rôle est invalide.', 422);
        }
        $permissionIds = $_POST['permissions'] ?? [];
        if (!is_array($permissionIds) || count($permissionIds) > 200) {
            throw new ErreurApplication('La sélection des permissions est invalide.', 422);
        }
        $ids = [];
        foreach ($permissionIds as $permissionId) {
            $valide = filter_var($permissionId, FILTER_VALIDATE_INT);
            if ($valide === false || $valide < 1) {
                throw new ErreurApplication('Une permission sélectionnée est invalide.', 422);
            }
            $ids[] = (int) $valide;
        }
        $ids = array_values(array_unique($ids));
        $permissionsActeur = $this->permissionsUtilisateur($connexion, $acteurId);
        if ($ids) {
            $marqueurs = implode(',', array_fill(0, count($ids), '?'));
            $requetePermissions = $connexion->prepare("SELECT id, nom FROM permissions WHERE id IN ({$marqueurs})");
            $requetePermissions->execute($ids);
            $permissionsValides = $requetePermissions->fetchAll(PDO::FETCH_KEY_PAIR);
            if (count($permissionsValides) !== count($ids)) {
                throw new ErreurApplication('Une permission sélectionnée n’existe plus.', 422);
            }
            foreach ($permissionsValides as $nom) {
                if (!isset($permissionsActeur[$nom])) {
                    throw new ErreurApplication('Vous ne pouvez pas accorder une permission que vous ne possédez pas.', 403);
                }
            }
        }

        $rolesActeur = $connexion->prepare('SELECT role_id FROM utilisateur_roles WHERE utilisateur_id = :id');
        $rolesActeur->execute(['id' => $acteurId]);
        $acteurAffecteAuRole = in_array($roleId, array_map('intval', $rolesActeur->fetchAll(PDO::FETCH_COLUMN)), true);
        if ($acteurAffecteAuRole && !in_array('roles.gerer', array_values($permissionsValides ?? []), true)) {
            $autresDroits = $this->permissionsUtilisateurHorsRole($connexion, $acteurId, $roleId);
            if (!isset($autresDroits['roles.gerer'])) {
                throw new ErreurApplication('Cette modification vous retirerait votre accès à la gestion des rôles.', 409);
            }
        }

        $avant = $connexion->prepare(
            'SELECT permission.nom FROM role_permissions role_permission
             INNER JOIN permissions permission ON permission.id = role_permission.permission_id
             WHERE role_permission.role_id = :id ORDER BY permission.nom'
        );
        $avant->execute(['id' => $roleId]);
        $permissionsAvant = $avant->fetchAll(PDO::FETCH_COLUMN);
        $connexion->beginTransaction();
        try {
            $connexion->prepare('UPDATE roles SET description = :description WHERE id = :id')
                ->execute(['description' => trim($description) === '' ? null : trim($description), 'id' => $roleId]);
            $connexion->prepare('DELETE FROM role_permissions WHERE role_id = :id')->execute(['id' => $roleId]);
            $ajout = $connexion->prepare('INSERT INTO role_permissions (role_id, permission_id) VALUES (:role, :permission)');
            foreach ($ids as $permissionId) {
                $ajout->execute(['role' => $roleId, 'permission' => $permissionId]);
            }
            $journal = $connexion->prepare(
                'INSERT INTO journaux_activites
                 (utilisateur_id, action, module, description, adresse_ip, navigateur, donnees_avant, donnees_apres)
                 VALUES (:utilisateur, \'permissions_role_modifiees\', \'administration\', :description, :ip, :navigateur, :avant, :apres)'
            );
            $journal->execute([
                'utilisateur' => $acteurId,
                'description' => 'Permissions du rôle #' . $roleId . ' mises à jour.',
                'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
                'navigateur' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 1000),
                'avant' => json_encode(['description' => $role['description'], 'permissions' => $permissionsAvant], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'apres' => json_encode(['description' => trim($description), 'permissions' => array_values($permissionsValides ?? [])], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            ]);
            $connexion->commit();
        } catch (\Throwable $exception) {
            if ($connexion->inTransaction()) {
                $connexion->rollBack();
            }
            throw $exception;
        }
        $_SESSION['message_admin'] = 'Le rôle et ses permissions ont été mis à jour.';
        header('Location: ' . \App\Helpers\Html::url('/admin/roles?id=' . $roleId), true, 303);
        exit;
    }

    private function permissionsUtilisateur(PDO $connexion, int $id): array
    {
        $requete = $connexion->prepare(
            'SELECT DISTINCT permission.nom
             FROM utilisateur_roles utilisateur_role
             INNER JOIN role_permissions role_permission ON role_permission.role_id = utilisateur_role.role_id
             INNER JOIN permissions permission ON permission.id = role_permission.permission_id
             WHERE utilisateur_role.utilisateur_id = :id'
        );
        $requete->execute(['id' => $id]);

        return array_fill_keys($requete->fetchAll(PDO::FETCH_COLUMN), true);
    }

    private function permissionsUtilisateurHorsRole(PDO $connexion, int $id, int $roleId): array
    {
        $requete = $connexion->prepare(
            'SELECT DISTINCT permission.nom
             FROM utilisateur_roles utilisateur_role
             INNER JOIN role_permissions role_permission ON role_permission.role_id = utilisateur_role.role_id
             INNER JOIN permissions permission ON permission.id = role_permission.permission_id
             WHERE utilisateur_role.utilisateur_id = :id AND utilisateur_role.role_id <> :role_id'
        );
        $requete->execute(['id' => $id, 'role_id' => $roleId]);

        return array_fill_keys($requete->fetchAll(PDO::FETCH_COLUMN), true);
    }
}
