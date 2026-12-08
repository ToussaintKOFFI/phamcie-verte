<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Exceptions\ErreurApplication;
use App\Helpers\AdminAccess;
use App\Helpers\JetonCsrf;
use App\Services\AdministrationAffichage;
use App\Services\ChangementMotDePasseService;
use App\Services\PhotoProfilService;
use PDO;

final class UtilisateurAdministrationController
{
    public function index(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['utilisateurs.consulter', 'utilisateurs.gerer']);
        $terme = $this->texteOptionnel($_GET['q'] ?? '', 100, 'recherche');
        $statut = $_GET['statut'] ?? '';
        if (!is_string($statut) || !in_array($statut, ['', 'actif', 'suspendu', 'bloque'], true)) {
            throw new ErreurApplication('Le filtre de statut est invalide.', 422);
        }
        $roleId = $this->identifiantOptionnel($_GET['role'] ?? '');
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        if ($page === false || $page < 1 || $page > 10000) {
            throw new ErreurApplication('La page demandée est invalide.', 422);
        }

        $conditions = [];
        $parametres = [];
        if ($terme !== null) {
            $conditions[] = '(utilisateur.nom LIKE :terme_nom OR utilisateur.prenom LIKE :terme_prenom OR utilisateur.email LIKE :terme_email)';
            $parametres['terme_nom'] = '%' . $terme . '%';
            $parametres['terme_prenom'] = '%' . $terme . '%';
            $parametres['terme_email'] = '%' . $terme . '%';
        }
        if ($statut !== '') {
            $conditions[] = 'utilisateur.statut = :statut';
            $parametres['statut'] = $statut;
        }
        if ($roleId !== null) {
            $conditions[] = 'EXISTS (SELECT 1 FROM utilisateur_roles filtre_role WHERE filtre_role.utilisateur_id = utilisateur.id AND filtre_role.role_id = :role_id)';
            $parametres['role_id'] = $roleId;
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $compte = $connexion->prepare("SELECT COUNT(*) FROM utilisateurs utilisateur {$where}");
        $compte->execute($parametres);
        $total = (int) $compte->fetchColumn();

        $requete = $connexion->prepare(
            "SELECT utilisateur.id, utilisateur.nom, utilisateur.prenom, utilisateur.email,
                    utilisateur.telephone, utilisateur.statut, utilisateur.derniere_connexion,
                    utilisateur.created_at,
                    COALESCE(GROUP_CONCAT(role.nom ORDER BY role.nom SEPARATOR ', '), '') AS roles
             FROM utilisateurs utilisateur
             LEFT JOIN utilisateur_roles utilisateur_role ON utilisateur_role.utilisateur_id = utilisateur.id
             LEFT JOIN roles role ON role.id = utilisateur_role.role_id
             {$where}
             GROUP BY utilisateur.id
             ORDER BY utilisateur.created_at DESC, utilisateur.id DESC
             LIMIT 25 OFFSET " . (($page - 1) * 25)
        );
        $requete->execute($parametres);
        $roles = $connexion->query('SELECT id, nom FROM roles ORDER BY nom')->fetchAll();
        $rolesAttribuables = $this->rolesAttribuables(
            $this->rolesAdministratifs($connexion),
            $this->permissionsUtilisateur($connexion, $utilisateurId)
        );

        AdministrationAffichage::rendre(
            $connexion,
            $utilisateurId,
            'utilisateurs',
            [
                'utilisateurs' => $requete->fetchAll(),
                'rolesDisponibles' => $roles,
                'rolesAttribuables' => $rolesAttribuables,
                'total' => $total,
                'page' => $page,
                'terme' => $terme ?? '',
                'statutFiltre' => $statut,
                'roleFiltre' => $roleId,
            ],
            'Utilisateurs',
            'Gestion des comptes'
        );
    }

    public function detail(): void
    {
        $connexion = Database::connexion();
        $utilisateurConnecteId = AdminAccess::exigerAdministrateur($connexion);
        $id = $this->identifiant($_GET['id'] ?? null, 'utilisateur');
        if ($id !== $utilisateurConnecteId
            && !AdminAccess::aUnePermission($connexion, $utilisateurConnecteId, ['utilisateurs.consulter', 'utilisateurs.gerer'])) {
            throw new ErreurApplication('Vous ne disposez pas des autorisations nécessaires.', 403);
        }
        $requete = $connexion->prepare(
            'SELECT id, nom, prenom, email, telephone, photo, statut, email_verifie_le, derniere_connexion, created_at, updated_at
             FROM utilisateurs WHERE id = :id'
        );
        $requete->execute(['id' => $id]);
        $utilisateur = $requete->fetch();
        if (!$utilisateur) {
            throw new ErreurApplication('Utilisateur introuvable.', 404);
        }

        $roles = $connexion->prepare(
            'SELECT role.id, role.nom
             FROM utilisateur_roles utilisateur_role
             INNER JOIN roles role ON role.id = utilisateur_role.role_id
             WHERE utilisateur_role.utilisateur_id = :id ORDER BY role.nom'
        );
        $roles->execute(['id' => $id]);
        $rolesDisponibles = $connexion->query(
            "SELECT id, nom FROM roles WHERE nom NOT IN ('client', 'super_administrateur') ORDER BY nom"
        )->fetchAll();
        $historique = $connexion->prepare(
            'SELECT action, module, description, created_at
             FROM journaux_activites WHERE utilisateur_id = :id
             ORDER BY created_at DESC, id DESC LIMIT 50'
        );
        $historique->execute(['id' => $id]);

        AdministrationAffichage::rendre(
            $connexion,
            $utilisateurConnecteId,
            'utilisateur-detail',
            [
                'utilisateur' => $utilisateur,
                'rolesUtilisateur' => $roles->fetchAll(),
                'rolesDisponibles' => $rolesDisponibles,
                'historique' => $historique->fetchAll(),
                'estSuperAdministrateur' => $this->estSuperAdministrateur($connexion, $id),
            ],
            'Profil utilisateur',
            'Gestion des comptes'
        );
    }

    public function changerMonMotDePasse(): void
    {
        $connexion = Database::connexion();
        $acteurId = AdminAccess::exigerAdministrateur($connexion);
        $this->verifierPost();
        $connexion->beginTransaction();
        try {
            (new ChangementMotDePasseService($connexion))->changer(
                $acteurId,
                $_POST['mot_de_passe_actuel'] ?? null,
                $_POST['nouveau_mot_de_passe'] ?? null,
                $_POST['confirmation_mot_de_passe'] ?? null
            );
            $this->journaliser(
                $connexion,
                $acteurId,
                'mot_de_passe_modifie',
                'Mot de passe du compte administrateur modifié.',
                [],
                []
            );
            $connexion->commit();
        } catch (\Throwable $exception) {
            if ($connexion->inTransaction()) {
                $connexion->rollBack();
            }
            throw $exception;
        }

        if (!session_regenerate_id(true)) {
            throw new ErreurApplication('Le mot de passe a été modifié, mais la session doit être renouvelée. Reconnectez-vous.', 500);
        }
        $_SESSION['_jeton_csrf'] = bin2hex(random_bytes(32));
        $_SESSION['message_admin'] = 'Votre mot de passe a été modifié.';
        $this->rediriger('/admin/utilisateur?id=' . $acteurId);
    }

    public function changerMaPhoto(): void
    {
        $connexion = Database::connexion();
        $acteurId = AdminAccess::exigerAdministrateur($connexion);
        $this->verifierPost();
        $photo = (new PhotoProfilService())->televerser($_FILES['photo'] ?? null);
        if ($photo === null) {
            throw new ErreurApplication('Choisissez une photo avant de l’enregistrer.', 422);
        }

        $requete = $connexion->prepare('UPDATE utilisateurs SET photo = :photo WHERE id = :id AND statut = \'actif\'');
        $requete->execute(['photo' => $photo, 'id' => $acteurId]);
        $this->journaliser(
            $connexion,
            $acteurId,
            'photo_profil_modifiee',
            'Photo de profil administrateur mise à jour.',
            [],
            ['photo' => $photo]
        );
        $_SESSION['message_admin'] = 'Votre photo de profil a été mise à jour.';
        $this->rediriger('/admin/utilisateur?id=' . $acteurId);
    }

    public function enregistrer(): void
    {
        $connexion = Database::connexion();
        $acteurId = AdminAccess::exiger($connexion, ['utilisateurs.gerer']);
        $this->verifierPost();
        $id = $this->identifiant($_POST['id'] ?? null, 'utilisateur');
        $nom = $this->texteObligatoire($_POST['nom'] ?? null, 100, 'nom');
        $prenom = $this->texteObligatoire($_POST['prenom'] ?? null, 100, 'prénom');
        $email = $this->texteObligatoire($_POST['email'] ?? null, 150, 'adresse e-mail');
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new ErreurApplication('L’adresse e-mail est invalide.', 422);
        }
        $telephone = $this->texteOptionnel($_POST['telephone'] ?? '', 30, 'téléphone');
        $avant = $this->chargerCible($connexion, $id);
        $doublon = $connexion->prepare('SELECT COUNT(*) FROM utilisateurs WHERE email = :email AND id <> :id');
        $doublon->execute(['email' => $email, 'id' => $id]);
        if ((int) $doublon->fetchColumn() > 0) {
            throw new ErreurApplication('Cette adresse e-mail est déjà utilisée.', 409);
        }

        $requete = $connexion->prepare(
            'UPDATE utilisateurs
             SET nom = :nom, prenom = :prenom, email = :email, email_verifie_le = :email_verifie_le, telephone = :telephone
             WHERE id = :id'
        );
        $requete->bindValue(':nom', $nom);
        $requete->bindValue(':prenom', $prenom);
        $requete->bindValue(':email', $email);
        $requete->bindValue(':email_verifie_le', $avant['email'] === $email ? $avant['email_verifie_le'] : null, ($avant['email'] === $email && $avant['email_verifie_le'] !== null) ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $requete->bindValue(':telephone', $telephone, $telephone === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $requete->bindValue(':id', $id, PDO::PARAM_INT);
        $requete->execute();
        $this->journaliser($connexion, $acteurId, 'utilisateur_modifie', 'Profil utilisateur #' . $id . ' mis à jour.', $avant, [
            'nom' => $nom, 'prenom' => $prenom, 'email' => $email, 'telephone' => $telephone,
        ]);
        $_SESSION['message_admin'] = 'Le profil a été mis à jour.';
        $this->rediriger('/admin/utilisateur?id=' . $id);
    }

    public function creerAdministrateur(): void
    {
        $connexion = Database::connexion();
        $acteurId = AdminAccess::exiger($connexion, ['utilisateurs.gerer']);
        $this->verifierPost();
        $nom = $this->texteObligatoire($_POST['nom'] ?? null, 100, 'nom');
        $prenom = $this->texteObligatoire($_POST['prenom'] ?? null, 100, 'prénom');
        $email = strtolower($this->texteObligatoire($_POST['email'] ?? null, 150, 'adresse e-mail'));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new ErreurApplication('L’adresse e-mail est invalide.', 422);
        }
        $telephone = $this->texteOptionnel($_POST['telephone'] ?? '', 30, 'téléphone');
        if ($telephone !== null && !preg_match('/^\+?[0-9\s().-]{6,30}$/', $telephone)) {
            throw new ErreurApplication('Le numéro de téléphone est invalide.', 422);
        }
        $motDePasse = $_POST['mot_de_passe'] ?? null;
        $confirmation = $_POST['confirmation_mot_de_passe'] ?? null;
        $longueurMotDePasse = is_string($motDePasse) ? preg_match_all('/./us', $motDePasse) : false;
        if ($longueurMotDePasse === false || $longueurMotDePasse < 8 || strlen($motDePasse) > 200
            || !is_string($confirmation) || !hash_equals($motDePasse, $confirmation)) {
            throw new ErreurApplication('Le mot de passe doit comporter au moins 8 caractères et les deux saisies doivent correspondre.', 422);
        }

        $rolesPostes = $_POST['roles'] ?? [];
        if (!is_array($rolesPostes) || !$rolesPostes || count($rolesPostes) > 30) {
            throw new ErreurApplication('Sélectionnez au moins un rôle administratif valide.', 422);
        }
        $roleIds = [];
        foreach ($rolesPostes as $roleId) {
            $roleIds[] = $this->identifiant($roleId, 'rôle');
        }
        $roleIds = array_values(array_unique($roleIds));
        $rolesAdministratifs = $this->rolesAdministratifs($connexion);
        $permissionsActeur = $this->permissionsUtilisateur($connexion, $acteurId);
        foreach ($roleIds as $roleId) {
            if (!isset($rolesAdministratifs[$roleId])) {
                throw new ErreurApplication('Un rôle sélectionné n’est pas attribuable.', 422);
            }
            foreach ($rolesAdministratifs[$roleId]['permissions'] as $permission) {
                if (!isset($permissionsActeur[$permission])) {
                    throw new ErreurApplication('Un rôle sélectionné accorde des droits que vous ne possédez pas.', 403);
                }
            }
        }

        $connexion->beginTransaction();
        try {
            $creation = $connexion->prepare(
                "INSERT INTO utilisateurs (nom, prenom, email, telephone, mot_de_passe, statut)
                 VALUES (:nom, :prenom, :email, :telephone, :mot_de_passe, 'actif')"
            );
            $creation->execute([
                'nom' => $nom,
                'prenom' => $prenom,
                'email' => $email,
                'telephone' => $telephone,
                'mot_de_passe' => password_hash($motDePasse, PASSWORD_DEFAULT),
            ]);
            $nouvelUtilisateurId = (int) $connexion->lastInsertId();
            $ajoutRole = $connexion->prepare(
                'INSERT INTO utilisateur_roles (utilisateur_id, role_id) VALUES (:utilisateur, :role)'
            );
            foreach ($roleIds as $roleId) {
                $ajoutRole->execute(['utilisateur' => $nouvelUtilisateurId, 'role' => $roleId]);
            }
            $this->journaliser(
                $connexion,
                $acteurId,
                'administrateur_cree',
                'Nouveau compte administrateur #' . $nouvelUtilisateurId . ' créé.',
                [],
                [
                    'nom' => $nom,
                    'prenom' => $prenom,
                    'email' => $email,
                    'roles' => array_values(array_map(
                        static fn(int $roleId): string => $rolesAdministratifs[$roleId]['nom'],
                        $roleIds
                    )),
                ]
            );
            $connexion->commit();
        } catch (\Throwable $exception) {
            if ($connexion->inTransaction()) {
                $connexion->rollBack();
            }
            if ($exception instanceof \PDOException && $exception->getCode() === '23000') {
                throw new ErreurApplication('Cette adresse e-mail est déjà associée à un compte.', 409);
            }
            throw $exception;
        }

        $_SESSION['message_admin'] = 'Le compte administrateur a été créé.';
        $this->rediriger('/admin/utilisateur?id=' . $nouvelUtilisateurId);
    }

    public function modifierStatut(): void
    {
        $connexion = Database::connexion();
        $acteurId = AdminAccess::exiger($connexion, ['utilisateurs.gerer']);
        $this->verifierPost();
        $id = $this->identifiant($_POST['id'] ?? null, 'utilisateur');
        $statut = $_POST['statut'] ?? '';
        if (!is_string($statut) || !in_array($statut, ['actif', 'suspendu'], true)) {
            throw new ErreurApplication('Le statut demandé est invalide.', 422);
        }
        if ($id === $acteurId) {
            throw new ErreurApplication('Vous ne pouvez pas désactiver votre propre compte.', 409);
        }
        if ($this->estSuperAdministrateur($connexion, $id)) {
            throw new ErreurApplication('Le compte super-administrateur ne peut pas être suspendu depuis cette interface.', 409);
        }
        $avant = $this->chargerCible($connexion, $id);
        if ($avant['statut'] === 'bloque') {
            throw new ErreurApplication('Un compte bloqué doit être réactivé par le processus de sécurité dédié.', 409);
        }

        $requete = $connexion->prepare('UPDATE utilisateurs SET statut = :statut WHERE id = :id');
        $requete->execute(['statut' => $statut, 'id' => $id]);
        $this->journaliser($connexion, $acteurId, 'statut_utilisateur_modifie', 'Statut du compte #' . $id . ' modifié.', ['statut' => $avant['statut']], ['statut' => $statut]);
        $_SESSION['message_admin'] = 'Le statut du compte a été mis à jour.';
        $this->rediriger('/admin/utilisateur?id=' . $id);
    }

    public function modifierRoles(): void
    {
        $connexion = Database::connexion();
        $acteurId = AdminAccess::exiger($connexion, ['utilisateurs.gerer', 'roles.gerer']);
        $this->verifierPost();
        $id = $this->identifiant($_POST['id'] ?? null, 'utilisateur');
        if ($id === $acteurId) {
            throw new ErreurApplication('Vous ne pouvez pas modifier vos propres rôles.', 409);
        }
        if ($this->estSuperAdministrateur($connexion, $id)) {
            throw new ErreurApplication('Les rôles du compte super-administrateur sont protégés.', 409);
        }
        $rolesPostes = $_POST['roles'] ?? [];
        if (!is_array($rolesPostes) || count($rolesPostes) > 30) {
            throw new ErreurApplication('La sélection des rôles est invalide.', 422);
        }
        $roleIds = [];
        foreach ($rolesPostes as $roleId) {
            $roleIds[] = $this->identifiant($roleId, 'rôle');
        }
        $roleIds = array_values(array_unique($roleIds));
        $roles = $connexion->query(
            "SELECT id, nom FROM roles WHERE nom NOT IN ('client', 'super_administrateur')"
        )->fetchAll(PDO::FETCH_KEY_PAIR);
        foreach ($roleIds as $roleId) {
            if (!array_key_exists($roleId, $roles)) {
                throw new ErreurApplication('Un rôle sélectionné n’est pas attribuable.', 422);
            }
        }

        $permissionsActeur = $this->permissionsUtilisateur($connexion, $acteurId);
        if ($roleIds) {
            $placeholders = implode(',', array_fill(0, count($roleIds), '?'));
            $permissionsRole = $connexion->prepare(
                "SELECT DISTINCT permission.nom
                 FROM role_permissions role_permission
                 INNER JOIN permissions permission ON permission.id = role_permission.permission_id
                 WHERE role_permission.role_id IN ({$placeholders})"
            );
            $permissionsRole->execute($roleIds);
            foreach ($permissionsRole->fetchAll(PDO::FETCH_COLUMN) as $permission) {
                if (!isset($permissionsActeur[$permission])) {
                    throw new ErreurApplication('Un rôle sélectionné accorde des droits que vous ne possédez pas.', 403);
                }
            }
        }

        $this->chargerCible($connexion, $id);
        $rolesAvant = $this->rolesUtilisateur($connexion, $id);
        $connexion->beginTransaction();
        try {
            $connexion->prepare(
                "DELETE utilisateur_role FROM utilisateur_roles utilisateur_role
                 INNER JOIN roles role ON role.id = utilisateur_role.role_id
                 WHERE utilisateur_role.utilisateur_id = :id AND role.nom NOT IN ('client', 'super_administrateur')"
            )->execute(['id' => $id]);
            $ajout = $connexion->prepare('INSERT INTO utilisateur_roles (utilisateur_id, role_id) VALUES (:utilisateur, :role)');
            foreach ($roleIds as $roleId) {
                $ajout->execute(['utilisateur' => $id, 'role' => $roleId]);
            }
            $this->journaliser($connexion, $acteurId, 'roles_utilisateur_modifies', 'Rôles du compte #' . $id . ' mis à jour.', ['roles' => $rolesAvant], ['roles' => array_values(array_map(static fn($roleId) => $roles[$roleId], $roleIds))]);
            $connexion->commit();
        } catch (\Throwable $exception) {
            if ($connexion->inTransaction()) {
                $connexion->rollBack();
            }
            throw $exception;
        }

        $_SESSION['message_admin'] = 'Les rôles du compte ont été mis à jour.';
        $this->rediriger('/admin/utilisateur?id=' . $id);
    }

    private function chargerCible(PDO $connexion, int $id): array
    {
        $requete = $connexion->prepare('SELECT id, statut, email, email_verifie_le FROM utilisateurs WHERE id = :id');
        $requete->execute(['id' => $id]);
        $utilisateur = $requete->fetch();
        if (!$utilisateur) {
            throw new ErreurApplication('Utilisateur introuvable.', 404);
        }

        return $utilisateur;
    }

    private function estSuperAdministrateur(PDO $connexion, int $id): bool
    {
        $requete = $connexion->prepare(
            "SELECT COUNT(*) FROM utilisateur_roles utilisateur_role
             INNER JOIN roles role ON role.id = utilisateur_role.role_id
             WHERE utilisateur_role.utilisateur_id = :id AND role.nom = 'super_administrateur'"
        );
        $requete->execute(['id' => $id]);

        return (int) $requete->fetchColumn() > 0;
    }

    private function rolesUtilisateur(PDO $connexion, int $id): array
    {
        $requete = $connexion->prepare(
            'SELECT role.nom FROM utilisateur_roles utilisateur_role
             INNER JOIN roles role ON role.id = utilisateur_role.role_id
             WHERE utilisateur_role.utilisateur_id = :id ORDER BY role.nom'
        );
        $requete->execute(['id' => $id]);

        return $requete->fetchAll(PDO::FETCH_COLUMN);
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

    private function rolesAdministratifs(PDO $connexion): array
    {
        $requete = $connexion->query(
            "SELECT role.id, role.nom, permission.nom AS permission
             FROM roles role
             INNER JOIN role_permissions role_permission ON role_permission.role_id = role.id
             INNER JOIN permissions permission ON permission.id = role_permission.permission_id
             WHERE role.nom NOT IN ('client', 'super_administrateur')
             ORDER BY role.nom, permission.nom"
        );
        $roles = [];
        foreach ($requete->fetchAll() as $ligne) {
            $id = (int) $ligne['id'];
            if (!isset($roles[$id])) {
                $roles[$id] = ['id' => $id, 'nom' => $ligne['nom'], 'permissions' => []];
            }
            $roles[$id]['permissions'][] = $ligne['permission'];
        }

        return $roles;
    }

    private function rolesAttribuables(array $roles, array $permissionsActeur): array
    {
        return array_values(array_filter(
            $roles,
            static function (array $role) use ($permissionsActeur): bool {
                foreach ($role['permissions'] as $permission) {
                    if (!isset($permissionsActeur[$permission])) {
                        return false;
                    }
                }

                return true;
            }
        ));
    }

    private function verifierPost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
            throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 419);
        }
    }

    private function identifiant(mixed $valeur, string $champ): int
    {
        $id = filter_var($valeur, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            throw new ErreurApplication('Le champ « ' . $champ . ' » est invalide.', 422);
        }

        return $id;
    }

    private function identifiantOptionnel(mixed $valeur): ?int
    {
        if ($valeur === '' || $valeur === null) {
            return null;
        }

        return $this->identifiant($valeur, 'identifiant');
    }

    private function texteObligatoire(mixed $valeur, int $maximum, string $champ): string
    {
        $texte = $this->texteOptionnel($valeur, $maximum, $champ);
        if ($texte === null) {
            throw new ErreurApplication('Le champ « ' . $champ . ' » est obligatoire.', 422);
        }

        return $texte;
    }

    private function texteOptionnel(mixed $valeur, int $maximum, string $champ): ?string
    {
        if (!is_string($valeur)) {
            throw new ErreurApplication('Le champ « ' . $champ . ' » est invalide.', 422);
        }
        $texte = trim($valeur);
        $longueur = preg_match_all('/./us', $texte);
        if ($longueur === false || $longueur > $maximum || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $texte) === 1) {
            throw new ErreurApplication('Le champ « ' . $champ . ' » est invalide.', 422);
        }

        return $texte === '' ? null : $texte;
    }

    private function journaliser(PDO $connexion, int $acteurId, string $action, string $description, array $avant, array $apres): void
    {
        $requete = $connexion->prepare(
            'INSERT INTO journaux_activites
             (utilisateur_id, action, module, description, adresse_ip, navigateur, donnees_avant, donnees_apres)
             VALUES (:utilisateur, :action, \'administration\', :description, :ip, :navigateur, :avant, :apres)'
        );
        $requete->execute([
            'utilisateur' => $acteurId,
            'action' => $action,
            'description' => $description,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            'navigateur' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 1000),
            'avant' => json_encode($avant, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'apres' => json_encode($apres, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);
    }

    private function rediriger(string $url): never
    {
        header('Location: ' . \App\Helpers\Html::url($url), true, 303);
        exit;
    }
}
