<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Exceptions\ErreurApplication;
use App\Helpers\AdminAccess;
use PDO;
use Throwable;

final class GoogleOAuthRepository
{
    public function __construct(private readonly PDO $connexion)
    {
    }

    public function trouverParSubject(string $subject): ?array
    {
        $requete = $this->connexion->prepare(
            "SELECT u.id, u.nom, u.prenom, u.email, u.statut, a.provider_email, a.created_at AS google_lie_le
             FROM oauth_accounts a
             INNER JOIN utilisateurs u ON u.id = a.user_id
             WHERE a.provider = 'google' AND a.provider_user_id = :subject
               AND EXISTS (
                 SELECT 1 FROM utilisateur_roles ur INNER JOIN roles r ON r.id = ur.role_id
                 WHERE ur.utilisateur_id = u.id AND r.nom = 'client'
               )
             LIMIT 1"
        );
        $requete->execute(['subject' => $subject]);

        return $requete->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function trouverAssociation(int $utilisateurId): ?array
    {
        $requete = $this->connexion->prepare(
            "SELECT provider, provider_email, created_at
             FROM oauth_accounts WHERE user_id = :user AND provider = 'google' LIMIT 1"
        );
        $requete->execute(['user' => $utilisateurId]);

        return $requete->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function actualiserAdresseGoogle(int $utilisateurId, array $identite): void
    {
        $requete = $this->connexion->prepare(
            "UPDATE oauth_accounts SET provider_email = :email, updated_at = UTC_TIMESTAMP()
             WHERE user_id = :user AND provider = 'google' AND provider_user_id = :subject"
        );
        $requete->execute([
            'email' => (string) $identite['email'],
            'user' => $utilisateurId,
            'subject' => (string) $identite['sub'],
        ]);
    }

    /** Fill missing profile details from Google while preserving client-entered values. */
    public function actualiserProfilGoogle(int $utilisateurId, array $identite): void
    {
        $photo = is_string($identite['picture'] ?? null)
            && \App\Services\PhotoProfilService::estUrlGoogleValide($identite['picture'])
                ? $identite['picture']
                : null;
        $requete = $this->connexion->prepare(
            "UPDATE utilisateurs SET photo = COALESCE(NULLIF(photo, ''), :photo) WHERE id = :user"
        );
        $requete->execute([
            'photo' => $photo,
            'user' => $utilisateurId,
        ]);
    }

    public function estClientActif(int $utilisateurId): bool
    {
        if (AdminAccess::estAdministrateur($this->connexion, $utilisateurId)) {
            return false;
        }
        $requete = $this->connexion->prepare(
            "SELECT COUNT(*) FROM utilisateurs u
             INNER JOIN utilisateur_roles ur ON ur.utilisateur_id = u.id
             INNER JOIN roles r ON r.id = ur.role_id
             WHERE u.id = :id AND u.statut = 'actif' AND r.nom = 'client'"
        );
        $requete->execute(['id' => $utilisateurId]);

        return (int) $requete->fetchColumn() > 0;
    }

    public function motDePasseConfigure(int $utilisateurId): bool
    {
        $requete = $this->connexion->prepare(
            "SELECT mot_de_passe_configure FROM utilisateurs WHERE id = :id AND statut = 'actif' LIMIT 1"
        );
        $requete->execute(['id' => $utilisateurId]);

        return (bool) $requete->fetchColumn();
    }

    public function creerCompte(array $identite): int
    {
        $email = (string) $identite['email'];
        if (strlen($email) > 150) {
            throw new ErreurApplication('Cette adresse Google est trop longue pour un compte client.', 422);
        }
        [$prenom, $nom] = $this->nomCompte($identite);
        $motDePasseInutilisable = password_hash(bin2hex(random_bytes(48)), PASSWORD_DEFAULT);
        $photo = is_string($identite['picture'] ?? null)
            && \App\Services\PhotoProfilService::estUrlGoogleValide($identite['picture'])
                ? $identite['picture']
                : null;
        $this->connexion->beginTransaction();
        try {
            $insert = $this->connexion->prepare(
                "INSERT INTO utilisateurs
                    (nom, prenom, email, telephone, mot_de_passe, photo, statut, email_verifie_le,
                     methode_inscription, mot_de_passe_configure)
                 VALUES (:nom, :prenom, :email, NULL, :password, :photo, 'actif', UTC_TIMESTAMP(),
                         'google', 0)"
            );
            $insert->execute([
                'nom' => $nom,
                'prenom' => $prenom,
                'email' => $email,
                'password' => $motDePasseInutilisable,
                'photo' => $photo,
            ]);
            $utilisateurId = (int) $this->connexion->lastInsertId();
            $role = $this->connexion->prepare(
                "INSERT INTO utilisateur_roles (utilisateur_id, role_id)
                 SELECT :utilisateur_id, id FROM roles WHERE nom = 'client'"
            );
            $role->execute(['utilisateur_id' => $utilisateurId]);
            if ($role->rowCount() !== 1) {
                throw new \RuntimeException('Le rôle client n’est pas configuré.');
            }
            $this->ajouterAssociation($utilisateurId, $identite);
            $this->connexion->commit();

            return $utilisateurId;
        } catch (Throwable $exception) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $exception;
        }
    }

    /** Returns true when a new link was created, false when it already existed. */
    public function lierCompte(int $utilisateurId, array $identite): bool
    {
        $this->connexion->beginTransaction();
        try {
            $compte = $this->connexion->prepare(
                "SELECT id FROM utilisateurs WHERE id = :id AND statut = 'actif' LIMIT 1 FOR UPDATE"
            );
            $compte->execute(['id' => $utilisateurId]);
            if (!$compte->fetchColumn() || !$this->estClientActif($utilisateurId)) {
                throw new ErreurApplication('Seul un compte client actif peut associer Google.', 403);
            }

            $actuelle = $this->connexion->prepare(
                "SELECT provider_user_id FROM oauth_accounts
                 WHERE user_id = :user AND provider = 'google' LIMIT 1 FOR UPDATE"
            );
            $actuelle->execute(['user' => $utilisateurId]);
            $subjectExistant = $actuelle->fetchColumn();
            if (is_string($subjectExistant)) {
                if (hash_equals($subjectExistant, (string) $identite['sub'])) {
                    $this->actualiserProfilGoogle($utilisateurId, $identite);
                    $this->connexion->commit();
                    return false;
                }
                throw new ErreurApplication('Un autre compte Google est déjà associé à ce compte client.', 409);
            }

            $this->ajouterAssociation($utilisateurId, $identite);
            $this->actualiserProfilGoogle($utilisateurId, $identite);
            $this->connexion->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            if ($exception instanceof \PDOException && $exception->getCode() === '23000') {
                throw new ErreurApplication('Ce compte Google est déjà associé à un autre compte client.', 409);
            }
            throw $exception;
        }
    }

    /** Return the account details needed for the security notification, or null. */
    public function delierCompte(int $utilisateurId): ?array
    {
        $this->connexion->beginTransaction();
        try {
            $compte = $this->connexion->prepare(
                "SELECT prenom, email, mot_de_passe_configure
                 FROM utilisateurs WHERE id = :id AND statut = 'actif' LIMIT 1 FOR UPDATE"
            );
            $compte->execute(['id' => $utilisateurId]);
            $profil = $compte->fetch(PDO::FETCH_ASSOC);
            if (!$profil || !$this->estClientActif($utilisateurId)) {
                throw new ErreurApplication('Compte client introuvable.', 404);
            }

            $association = $this->connexion->prepare(
                "SELECT id, provider_email FROM oauth_accounts
                 WHERE user_id = :user AND provider = 'google' LIMIT 1 FOR UPDATE"
            );
            $association->execute(['user' => $utilisateurId]);
            $google = $association->fetch(PDO::FETCH_ASSOC);
            if (!$google) {
                $this->connexion->commit();
                return null;
            }

            $autresMethodes = $this->connexion->prepare(
                "SELECT COUNT(*) FROM oauth_accounts WHERE user_id = :user AND provider <> 'google'"
            );
            $autresMethodes->execute(['user' => $utilisateurId]);
            if (!(bool) $profil['mot_de_passe_configure'] && (int) $autresMethodes->fetchColumn() === 0) {
                throw new ErreurApplication(
                    'Ajoutez d’abord un mot de passe ou une autre méthode de connexion avant de dissocier Google.',
                    409
                );
            }

            $supprimer = $this->connexion->prepare('DELETE FROM oauth_accounts WHERE id = :id');
            $supprimer->execute(['id' => (int) $google['id']]);
            $this->connexion->commit();

            return [
                'prenom' => (string) $profil['prenom'],
                'email' => (string) $profil['email'],
                'provider_email' => (string) $google['provider_email'],
            ];
        } catch (Throwable $exception) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $exception;
        }
    }

    private function ajouterAssociation(int $utilisateurId, array $identite): void
    {
        $insert = $this->connexion->prepare(
            "INSERT INTO oauth_accounts (user_id, provider, provider_user_id, provider_email)
             VALUES (:user, 'google', :subject, :email)"
        );
        $insert->execute([
            'user' => $utilisateurId,
            'subject' => (string) $identite['sub'],
            'email' => (string) $identite['email'],
        ]);
    }

    private function nomCompte(array $identite): array
    {
        $prenom = trim((string) ($identite['given_name'] ?? ''));
        $nom = trim((string) ($identite['family_name'] ?? ''));
        $nomComplet = trim((string) ($identite['name'] ?? ''));
        if ($prenom === '' && $nomComplet !== '') {
            $morceaux = preg_split('/\s+/u', $nomComplet, 2) ?: [];
            $prenom = (string) ($morceaux[0] ?? '');
            $nom = $nom !== '' ? $nom : (string) ($morceaux[1] ?? '');
        }
        if ($prenom === '') {
            $prenom = 'Client';
        }
        if ($nom === '') {
            $nom = 'Google';
        }
        if (function_exists('mb_substr')) {
            return [mb_substr($prenom, 0, 100, 'UTF-8'), mb_substr($nom, 0, 100, 'UTF-8')];
        }
        $tronquer = static function (string $texte): string {
            preg_match_all('/./us', $texte, $caracteres);
            return implode('', array_slice($caracteres[0] ?? [], 0, 100));
        };

        return [$tronquer($prenom), $tronquer($nom)];
    }

}
