<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use RuntimeException;
use Throwable;

final class EmailVerificationService
{
    public function __construct(private readonly PDO $connexion)
    {
    }

    public function programmerEmailsBienvenue(int $utilisateurId): void
    {
        $requete = $this->connexion->prepare(
            "SELECT prenom, email FROM utilisateurs WHERE id = :id AND statut = 'actif' LIMIT 1"
        );
        $requete->execute(['id' => $utilisateurId]);
        $utilisateur = $requete->fetch(PDO::FETCH_ASSOC);
        if (!$utilisateur) {
            return;
        }

        $base = $this->urlBase();
        $jeton = bin2hex(random_bytes(32));
        $maintenant = gmdate('Y-m-d H:i:s');
        $this->connexion->beginTransaction();
        try {
            $update = $this->connexion->prepare(
                'UPDATE utilisateurs SET email_verification_token_hash = :hash,
                    email_verification_expire_le = :expiration WHERE id = :id AND email_verifie_le IS NULL'
            );
            $update->execute([
                'hash' => hash('sha256', $jeton),
                'expiration' => gmdate('Y-m-d H:i:s', time() + 86400),
                'id' => $utilisateurId,
            ]);
            $file = new EmailQueueService($this->connexion);
            $file->mettreEnFile(
                (string) $utilisateur['email'],
                'bienvenue',
                ['prenom' => (string) $utilisateur['prenom'], 'lien_compte' => $base . '/client'],
                'transactionnel',
                $utilisateurId,
                hash('sha256', 'bienvenue|' . $utilisateurId)
            );
            if ($update->rowCount() === 1) {
                $file->mettreEnFile(
                    (string) $utilisateur['email'],
                    'verification_compte',
                    [
                        'prenom' => (string) $utilisateur['prenom'],
                        'lien_verification' => $base . '/client/verifier-email?jeton=' . rawurlencode($jeton),
                    ],
                    'transactionnel',
                    $utilisateurId,
                    hash('sha256', 'verification|' . $utilisateurId . '|' . $jeton)
                );
            }
            $this->connexion->commit();
        } catch (Throwable $exception) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $exception;
        }
    }

    public function verifier(string $jeton): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $jeton)) {
            return false;
        }
        $this->connexion->beginTransaction();
        try {
            $requete = $this->connexion->prepare(
                "SELECT id, prenom, email, email_verifie_le
                 FROM utilisateurs
                 WHERE email_verification_token_hash = :hash AND email_verification_expire_le > UTC_TIMESTAMP()
                   AND statut = 'actif'
                 LIMIT 1 FOR UPDATE"
            );
            $requete->execute(['hash' => hash('sha256', $jeton)]);
            $utilisateur = $requete->fetch(PDO::FETCH_ASSOC);
            if (!$utilisateur) {
                $this->connexion->rollBack();
                return false;
            }
            $update = $this->connexion->prepare(
                'UPDATE utilisateurs SET email_verifie_le = UTC_TIMESTAMP(),
                    email_verification_token_hash = NULL, email_verification_expire_le = NULL
                 WHERE id = :id AND email_verification_token_hash = :hash'
            );
            $update->execute(['id' => (int) $utilisateur['id'], 'hash' => hash('sha256', $jeton)]);
            if ($update->rowCount() !== 1) {
                $this->connexion->rollBack();
                return false;
            }
            (new EmailQueueService($this->connexion))->mettreEnFile(
                (string) $utilisateur['email'],
                'verification_confirmee',
                ['prenom' => (string) $utilisateur['prenom'], 'lien_compte' => $this->urlBase() . '/client'],
                'transactionnel',
                (int) $utilisateur['id'],
                hash('sha256', 'verification-confirmee|' . (int) $utilisateur['id'])
            );
            $this->connexion->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $exception;
        }
    }

    private function urlBase(): string
    {
        $url = rtrim(trim((string) ($_ENV['APP_URL'] ?? getenv('APP_URL') ?: '')), '/');
        $parties = parse_url($url);
        if (!is_array($parties)
            || !in_array(strtolower((string) ($parties['scheme'] ?? '')), ['http', 'https'], true)
            || empty($parties['host']) || isset($parties['user']) || isset($parties['pass'])) {
            throw new RuntimeException('APP_URL doit être une adresse HTTP(S) valide.');
        }

        return $url;
    }
}
