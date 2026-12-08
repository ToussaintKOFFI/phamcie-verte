<?php

declare(strict_types=1);

namespace App\Services;

use Closure;
use PDO;
use Throwable;

final class ReinitialisationMotDePasseService
{
    private readonly ?Closure $envoyerCourriel;

    /**
     * @param callable(string, string, string): bool|null $envoyerCourriel
     */
    public function __construct(private readonly PDO $connexion, ?callable $envoyerCourriel = null)
    {
        $this->envoyerCourriel = $envoyerCourriel !== null
            ? Closure::fromCallable($envoyerCourriel)
            : null;
    }

    /**
     * La valeur de retour ne doit pas être présentée à l'utilisateur : elle
     * permet seulement aux tests et à l'appelant de savoir si un courriel est parti.
     */
    public function demander(string $courriel): bool
    {
        $courriel = strtolower(trim($courriel));
        $urlBase = $this->urlBase();
        if (!filter_var($courriel, FILTER_VALIDATE_EMAIL) || $urlBase === null) {
            return false;
        }

        $this->connexion->beginTransaction();
        try {
            $verrou = $this->connexion->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
                ? ' FOR UPDATE'
                : '';
            $requete = $this->connexion->prepare(
                "SELECT id, prenom
                 FROM utilisateurs
                 WHERE email = :email AND statut = 'actif'
                 LIMIT 1" . $verrou
            );
            $requete->execute(['email' => $courriel]);
            $utilisateur = $requete->fetch(PDO::FETCH_ASSOC);
            if (!$utilisateur) {
                $this->connexion->commit();
                return false;
            }

            $utilisateurId = (int) $utilisateur['id'];
            $maintenant = gmdate('Y-m-d H:i:s');
            $limite = gmdate('Y-m-d H:i:s', time() - 900);
            $recent = $this->connexion->prepare(
                'SELECT COUNT(*) FROM jetons_reinitialisation
                 WHERE utilisateur_id = :utilisateur_id AND created_at >= :limite'
            );
            $recent->execute(['utilisateur_id' => $utilisateurId, 'limite' => $limite]);
            if ((int) $recent->fetchColumn() > 0) {
                if ($this->envoyerCourriel !== null) {
                    $this->connexion->commit();
                    return false;
                }
                $jetonRecentId = null;
                $fileOtpExistante = null;
                $statutFileOtp = null;
                $jetonRecent = $this->connexion->prepare(
                    'SELECT id FROM jetons_reinitialisation
                     WHERE utilisateur_id = :utilisateur_id AND utilise_le IS NULL
                       AND expire_le > :maintenant AND tentatives < 5
                     ORDER BY created_at DESC, id DESC LIMIT 1'
                );
                $jetonRecent->execute([
                    'utilisateur_id' => $utilisateurId,
                    'maintenant' => $maintenant,
                ]);
                $jetonRecentId = $jetonRecent->fetchColumn();
                if ($jetonRecentId !== false) {
                    $fileExistante = $this->connexion->prepare(
                        'SELECT id, statut FROM email_queue
                         WHERE cle_idempotence = :cle AND template_key = :template LIMIT 1'
                    );
                    $fileExistante->execute([
                        'cle' => hash('sha256', 'reset|' . (int) $jetonRecentId),
                        'template' => 'reinitialisation_mot_de_passe',
                    ]);
                    $donneesFileOtp = $fileExistante->fetch(PDO::FETCH_ASSOC);
                    if ($donneesFileOtp) {
                        $fileOtpExistante = (int) $donneesFileOtp['id'];
                        $statutFileOtp = (string) $donneesFileOtp['statut'];
                    }
                }
                if ($fileOtpExistante !== null && $statutFileOtp === 'pending') {
                    $this->connexion->commit();
                    try {
                        return $this->traiterCodeOtpEnFile($fileOtpExistante, (int) $jetonRecentId);
                    } catch (Throwable) {
                        return false;
                    }
                }
                if (in_array($statutFileOtp, ['sent', 'processing'], true)) {
                    $this->connexion->commit();
                    return true;
                }
                // Si le code précédent a expiré ou si son e-mail a échoué,
                // autoriser une nouvelle demande même dans les 15 minutes.
            }

            $invalidation = $this->connexion->prepare(
                'UPDATE jetons_reinitialisation
                 SET utilise_le = :maintenant
                 WHERE utilisateur_id = :utilisateur_id AND utilise_le IS NULL'
            );
            $invalidation->execute(['maintenant' => $maintenant, 'utilisateur_id' => $utilisateurId]);

            $codeOtp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $expireLe = gmdate('Y-m-d H:i:s', time() + 600);
            $insertion = $this->connexion->prepare(
                'INSERT INTO jetons_reinitialisation (utilisateur_id, jeton_hash, expire_le, tentatives)
                 VALUES (:utilisateur_id, :jeton_hash, :expire_le, 0)'
            );
            $insertion->execute([
                'utilisateur_id' => $utilisateurId,
                'jeton_hash' => hash('sha256', 'reset-otp|' . $utilisateurId . '|' . $codeOtp),
                'expire_le' => $expireLe,
            ]);
            $identifiantJeton = (int) $this->connexion->lastInsertId();
            $this->connexion->commit();
        } catch (Throwable $exception) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $exception;
        }

        $lien = $urlBase . '/client/mot-de-passe-oublie?verifier=1';
        $corps = implode("\n", [
            'Bonjour ' . (string) $utilisateur['prenom'] . ',',
            '',
            'Une demande de réinitialisation du mot de passe de votre compte a été reçue.',
            'Votre code de vérification à 6 chiffres est : ' . $codeOtp,
            'Ce code expire dans 10 minutes et ne peut être utilisé qu’une seule fois.',
            'Saisissez le code sur cette page pour choisir un nouveau mot de passe :',
            $lien,
            '',
            'Si vous n’êtes pas à l’origine de cette demande, ignorez ce message.',
        ]);

        try {
            if ($this->envoyerCourriel !== null) {
                $envoye = ($this->envoyerCourriel)(
                    $courriel,
                    '[La Pharmacie Verte] Réinitialisation du mot de passe',
                    $corps
                );
            } else {
                $identifiantFile = (new EmailQueueService($this->connexion))->mettreEnFile(
                    $courriel,
                    'reinitialisation_mot_de_passe',
                    [
                        'prenom' => (string) $utilisateur['prenom'],
                        'code_otp' => $codeOtp,
                        'lien_reinitialisation' => $lien,
                        '_otp_expire_le' => $expireLe,
                    ],
                    'transactionnel',
                    $utilisateurId,
                    hash('sha256', 'reset|' . $identifiantJeton)
                );
                if ($identifiantFile !== null) {
                    // Le code OTP doit partir sans attendre le prochain lancement du cron.
                    $envoye = $this->traiterCodeOtpEnFile($identifiantFile, $identifiantJeton);
                } else {
                    $envoye = false;
                }
            }
        } catch (Throwable) {
            $envoye = false;
        }

        if (!$envoye) {
            $this->connexion->prepare(
                'UPDATE jetons_reinitialisation
                 SET utilise_le = :maintenant
                 WHERE id = :id AND utilise_le IS NULL'
            )->execute(['maintenant' => $maintenant, 'id' => $identifiantJeton]);
        }

        return $envoye;
    }

    private function traiterCodeOtpEnFile(int $identifiantFile, int $identifiantJeton): bool
    {
        (new EmailWorkerService($this->connexion))->traiterIdentifiant($identifiantFile);
        $statut = $this->connexion->prepare('SELECT statut FROM email_queue WHERE id = :id');
        $statut->execute(['id' => $identifiantFile]);
        $statutFinal = $statut->fetchColumn();
        $envoyeOuAReessayer = in_array($statutFinal, ['sent', 'pending', 'processing'], true);
        if (!$envoyeOuAReessayer) {
            $this->connexion->prepare(
                'UPDATE jetons_reinitialisation SET utilise_le = :maintenant
                 WHERE id = :id AND utilise_le IS NULL'
            )->execute([
                'maintenant' => gmdate('Y-m-d H:i:s'),
                'id' => $identifiantJeton,
            ]);
        }

        return $envoyeOuAReessayer;
    }

    public function verifierCode(string $courriel, string $codeOtp): ?int
    {
        $courriel = strtolower(trim($courriel));
        if (!filter_var($courriel, FILTER_VALIDATE_EMAIL)
            || !preg_match('/^[0-9]{6}$/D', $codeOtp)) {
            return null;
        }

        $maintenant = gmdate('Y-m-d H:i:s');
        $this->connexion->beginTransaction();
        try {
            $verrou = $this->connexion->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
                ? ' FOR UPDATE'
                : '';
            $requete = $this->connexion->prepare(
                "SELECT jeton.id, jeton.utilisateur_id, jeton.jeton_hash, jeton.tentatives
                 FROM jetons_reinitialisation jeton
                 INNER JOIN utilisateurs utilisateur ON utilisateur.id = jeton.utilisateur_id
                 WHERE utilisateur.email = :email
                   AND jeton.tentatives < 5
                   AND jeton.utilise_le IS NULL
                   AND jeton.expire_le > :maintenant
                   AND utilisateur.statut = 'actif'
                 ORDER BY jeton.created_at DESC, jeton.id DESC
                 LIMIT 1" . $verrou
            );
            $requete->execute([
                'email' => $courriel,
                'maintenant' => $maintenant,
            ]);
            $donneesJeton = $requete->fetch(PDO::FETCH_ASSOC);
            if (!$donneesJeton) {
                $this->connexion->commit();
                return null;
            }

            $hashCodeAttendu = hash(
                'sha256',
                'reset-otp|' . (int) $donneesJeton['utilisateur_id'] . '|' . $codeOtp
            );
            if (!hash_equals((string) $donneesJeton['jeton_hash'], $hashCodeAttendu)) {
                $tentatives = (int) $donneesJeton['tentatives'] + 1;
                $miseAJourTentatives = $this->connexion->prepare(
                    'UPDATE jetons_reinitialisation
                     SET tentatives = :tentatives, utilise_le = :utilise_le
                     WHERE id = :id AND utilise_le IS NULL AND expire_le > :maintenant'
                );
                $miseAJourTentatives->execute([
                    'tentatives' => $tentatives,
                    'utilise_le' => $tentatives >= 5 ? $maintenant : null,
                    'id' => (int) $donneesJeton['id'],
                    'maintenant' => $maintenant,
                ]);
                $this->connexion->commit();
                return null;
            }

            $consommation = $this->connexion->prepare(
                'UPDATE jetons_reinitialisation
                 SET utilise_le = :utilise_le, tentatives = tentatives + 1
                 WHERE id = :id AND utilise_le IS NULL AND expire_le > :expire_avant AND tentatives < 5'
            );
            $consommation->execute([
                'utilise_le' => $maintenant,
                'expire_avant' => $maintenant,
                'id' => (int) $donneesJeton['id'],
            ]);
            if ($consommation->rowCount() !== 1) {
                $this->connexion->rollBack();
                return null;
            }

            $this->connexion->commit();

            return (int) $donneesJeton['utilisateur_id'];
        } catch (Throwable $exception) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $exception;
        }
    }

    private function urlBase(): ?string
    {
        $url = rtrim(trim((string) ($_ENV['APP_URL'] ?? getenv('APP_URL') ?: '')), '/');
        $parties = is_string($url) ? parse_url($url) : false;
        if (!is_array($parties)
            || !in_array(strtolower((string) ($parties['scheme'] ?? '')), ['http', 'https'], true)
            || empty($parties['host'])
            || isset($parties['user'])
            || isset($parties['pass'])) {
            return null;
        }

        return $url;
    }
}
