<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use RuntimeException;

final class EmailQueueService
{
    private const EVENEMENTS_TRANSACTIONNELS = [
        'bienvenue',
        'verification_compte',
        'verification_confirmee',
        'profil_modifie',
        'mot_de_passe_modifie',
        'reinitialisation_mot_de_passe',
        'contact_accuse_reception',
        'contact_notification_admin',
        'contact_reponse',
        'inscription_formation',
        'paiement_confirme',
        'paiement_simule_confirme',
        'commande_en_preparation',
        'commande_annulee',
        'google_compte_lie',
        'google_compte_delie',
    ];

    public function __construct(private readonly PDO $connexion)
    {
    }

    public function mettreEnFile(
        string $destinataire,
        string $templateKey,
        array $donnees,
        string $categorie = 'transactionnel',
        ?int $utilisateurId = null,
        ?string $cleIdempotence = null,
        ?string $sujetPersonnalise = null,
        ?string $disponibleLe = null,
        ?int $campagneId = null
    ): ?int {
        $destinataire = strtolower(trim($destinataire));
        if (filter_var($destinataire, FILTER_VALIDATE_EMAIL) === false
            || !preg_match('/^[a-z0-9_]{2,80}$/', $templateKey)
            || !preg_match('/^[a-z0-9_.-]{2,60}$/', $categorie)
            || ($utilisateurId !== null && $utilisateurId < 1)) {
            throw new RuntimeException('Les informations de l’e-mail sont invalides.');
        }

        $automatisation = $this->connexion->prepare(
            'SELECT actif, delai_minutes FROM email_automations WHERE event_key = :event LIMIT 1'
        );
        $automatisation->execute(['event' => $templateKey]);
        $parametresAutomatisation = $automatisation->fetch(PDO::FETCH_ASSOC);
        $transactionnel = $categorie === 'transactionnel';
        if ($parametresAutomatisation && !(bool) $parametresAutomatisation['actif'] && !$transactionnel) {
            return null;
        }

        if ($categorie !== 'transactionnel') {
            if ($categorie === 'newsletter') {
                $newsletter = $this->connexion->prepare(
                    "SELECT statut FROM newsletter WHERE email = :email LIMIT 1"
                );
                $newsletter->execute(['email' => $destinataire]);
                if ($newsletter->fetchColumn() === 'desinscrit') {
                    return null;
                }
            }

            $preference = $this->connexion->prepare(
                'SELECT actif FROM email_preferences WHERE email = :email AND categorie = :categorie LIMIT 1'
            );
            $preference->execute(['email' => $destinataire, 'categorie' => $categorie]);
            $valeurPreference = $preference->fetchColumn();
            $estAutorise = (bool) $valeurPreference;
            if ($valeurPreference === false && $categorie === 'newsletter') {
                $newsletter = $this->connexion->prepare("SELECT COUNT(*) FROM newsletter WHERE email = :email AND statut = 'actif'");
                $newsletter->execute(['email' => $destinataire]);
                $estAutorise = (int) $newsletter->fetchColumn() > 0;
            }
            if (!$estAutorise) {
                return null;
            }
        }

        $minutesAttente = $transactionnel ? 0 : max(0, (int) ($parametresAutomatisation['delai_minutes'] ?? 0));
        $dateDisponible = $disponibleLe ?? gmdate('Y-m-d H:i:s', time() + $minutesAttente * 60);
        $cleIdempotence ??= hash('sha256', implode('|', [
            $templateKey,
            $destinataire,
            (string) ($utilisateurId ?? 0),
            hash('sha256', json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)),
        ]));
        if (!preg_match('/^[a-f0-9]{64}$/', $cleIdempotence)) {
            $cleIdempotence = hash('sha256', $cleIdempotence);
        }
        $json = json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        $prefixeIgnorerDoublon = $this->connexion->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite'
            ? 'INSERT OR IGNORE'
            : 'INSERT IGNORE';
        $insert = $this->connexion->prepare(
            $prefixeIgnorerDoublon . ' INTO email_queue
             (utilisateur_id, campagne_id, destinataire, categorie, template_key, sujet_personnalise, donnees,
              cle_idempotence, disponible_le, statut)
             VALUES (:utilisateur, :campagne, :destinataire, :categorie, :template, :sujet, :donnees,
                     :cle, :disponible, \'pending\')'
        );
        $insert->execute([
            'utilisateur' => $utilisateurId,
            'campagne' => $campagneId,
            'destinataire' => $destinataire,
            'categorie' => $categorie,
            'template' => $templateKey,
            'sujet' => $sujetPersonnalise,
            'donnees' => $json,
            'cle' => $cleIdempotence,
            'disponible' => $dateDisponible,
        ]);

        $selection = $this->connexion->prepare('SELECT id FROM email_queue WHERE cle_idempotence = :cle LIMIT 1');
        $selection->execute(['cle' => $cleIdempotence]);
        $id = $selection->fetchColumn();
        if ($id !== false && $insert->rowCount() === 1) {
            $journal = $this->connexion->prepare(
                "INSERT INTO email_logs
                 (queue_id, destinataire, sujet, categorie, template_key, tentative, statut)
                 VALUES (:queue, :destinataire, :sujet, :categorie, :template, 0, 'queued')"
            );
            $journal->execute([
                'queue' => (int) $id,
                'destinataire' => $destinataire,
                'sujet' => substr((string) ($sujetPersonnalise ?? $templateKey), 0, 255),
                'categorie' => $categorie,
                'template' => $templateKey,
            ]);
        }

        return $id === false ? null : (int) $id;
    }

    public static function evenementTransactionnel(string $evenement): bool
    {
        return in_array($evenement, self::EVENEMENTS_TRANSACTIONNELS, true);
    }

    public function reserverSuivant(?int $id = null): ?array
    {
        if (!$this->connexion->inTransaction()) {
            $this->connexion->beginTransaction();
            $transactionLocale = true;
        } else {
            $transactionLocale = false;
        }
        try {
            $this->connexion->exec(
                "INSERT INTO email_logs
                 (queue_id, destinataire, sujet, categorie, template_key, tentative, statut, code_erreur)
                 SELECT id, destinataire, COALESCE(sujet_personnalise, template_key), categorie, template_key,
                        tentatives, 'failed', 'traitement_interrompu'
                 FROM email_queue
                 WHERE statut = 'processing' AND verrouille_le < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 20 MINUTE)"
            );
            $this->connexion->exec(
                "UPDATE email_queue
                 SET statut = IF(tentatives >= tentatives_max, 'failed', 'pending'),
                     derniere_erreur = 'traitement_interrompu', verrouille_le = NULL, jeton_verrou = NULL
                 WHERE statut = 'processing' AND verrouille_le < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 20 MINUTE)"
            );
            $sql = "SELECT * FROM email_queue
                    WHERE statut = 'pending' AND disponible_le <= UTC_TIMESTAMP() AND tentatives < tentatives_max";
            $parametres = [];
            if ($id !== null) {
                $sql .= ' AND id = :id';
                $parametres['id'] = $id;
            }
            $sql .= ' ORDER BY disponible_le, id LIMIT 1 FOR UPDATE';
            $requete = $this->connexion->prepare($sql);
            $requete->execute($parametres);
            $tache = $requete->fetch(PDO::FETCH_ASSOC);
            if (!$tache) {
                if ($transactionLocale) {
                    $this->connexion->commit();
                }

                return null;
            }

            $jeton = bin2hex(random_bytes(16));
            $miseAJour = $this->connexion->prepare(
                "UPDATE email_queue SET statut = 'processing', tentatives = tentatives + 1,
                   verrouille_le = UTC_TIMESTAMP(), jeton_verrou = :jeton WHERE id = :id AND statut = 'pending'"
            );
            $miseAJour->execute(['jeton' => $jeton, 'id' => (int) $tache['id']]);
            if ($miseAJour->rowCount() !== 1) {
                if ($transactionLocale) {
                    $this->connexion->rollBack();
                }

                return null;
            }
            if ($transactionLocale) {
                $this->connexion->commit();
            }
            $tache['jeton_verrou'] = $jeton;
            $tache['tentatives'] = (int) $tache['tentatives'] + 1;

            return $tache;
        } catch (\Throwable $exception) {
            if ($transactionLocale && $this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $exception;
        }
    }

    public function terminer(array $tache, string $statut, ?string $messageId = null, ?string $codeErreur = null): void
    {
        if (!in_array($statut, ['sent', 'pending', 'failed', 'cancelled'], true)) {
            throw new RuntimeException('Le statut de traitement est invalide.');
        }
        $maintenant = gmdate('Y-m-d H:i:s');
        $dateDisponible = $maintenant;
        if ($statut === 'pending') {
            $delais = [1 => 120, 2 => 600, 3 => 3600];
            $secondes = $delais[min(3, (int) $tache['tentatives'])] ?? 3600;
            $dateDisponible = gmdate('Y-m-d H:i:s', time() + $secondes);
        }

        $this->connexion->beginTransaction();
        try {
            $update = $this->connexion->prepare(
                'UPDATE email_queue
                 SET statut = :statut, disponible_le = :disponible,
                     message_id_smtp = :message_id, envoye_le = :envoye,
                     derniere_erreur = :erreur, verrouille_le = NULL, jeton_verrou = NULL
                 WHERE id = :id AND statut = \'processing\' AND jeton_verrou = :jeton'
            );
            $update->execute([
                'statut' => $statut,
                'disponible' => $dateDisponible,
                'message_id' => $messageId !== null && $messageId !== '' ? substr($messageId, 0, 255) : null,
                'envoye' => $statut === 'sent' ? $maintenant : null,
                'erreur' => $codeErreur !== null ? substr($codeErreur, 0, 120) : null,
                'id' => (int) $tache['id'],
                'jeton' => (string) $tache['jeton_verrou'],
            ]);
            if ($update->rowCount() !== 1) {
                $this->connexion->rollBack();
                return;
            }
            $statutJournal = match ($statut) {
                'sent' => 'smtp_accepted',
                'pending', 'failed' => 'failed',
                'cancelled' => 'cancelled',
            };
            $journal = $this->connexion->prepare(
                'INSERT INTO email_logs
                 (queue_id, destinataire, sujet, categorie, template_key, tentative, statut, code_erreur)
                 VALUES (:queue, :destinataire, :sujet, :categorie, :template, :tentative, :statut, :erreur)'
            );
            $journal->execute([
                'queue' => (int) $tache['id'],
                'destinataire' => (string) $tache['destinataire'],
                'sujet' => substr((string) ($tache['sujet_personnalise'] ?? $tache['template_key']), 0, 255),
                'categorie' => (string) $tache['categorie'],
                'template' => (string) $tache['template_key'],
                'tentative' => (int) $tache['tentatives'],
                'statut' => $statutJournal,
                'erreur' => $codeErreur,
            ]);
            if ($statut !== 'pending' && (string) $tache['template_key'] === 'reinitialisation_mot_de_passe') {
                $this->connexion->prepare(
                    "UPDATE email_queue SET donnees = '{}' WHERE id = :id"
                )->execute(['id' => (int) $tache['id']]);
            }
            if ($statut === 'sent' && (string) $tache['template_key'] === 'relance_panier') {
                $donnees = json_decode((string) ($tache['donnees'] ?? ''), true);
                $abandonId = filter_var($donnees['_panier_abandonne_id'] ?? null, FILTER_VALIDATE_INT);
                $sequence = filter_var($donnees['_relance_sequence'] ?? null, FILTER_VALIDATE_INT);
                $colonne = match ($sequence) {
                    1 => 'relance_1_envoyee_le',
                    2 => 'relance_2_envoyee_le',
                    default => null,
                };
                if ($abandonId !== false && $abandonId !== null && $colonne !== null) {
                    $this->connexion->prepare(
                        "UPDATE paniers_abandonnes SET {$colonne} = COALESCE({$colonne}, UTC_TIMESTAMP())
                         WHERE id = :id AND statut = 'a_reprendre'"
                    )->execute(['id' => $abandonId]);
                }
            }
            $campagneId = filter_var($tache['campagne_id'] ?? null, FILTER_VALIDATE_INT);
            if ($campagneId !== false && $campagneId !== null && $campagneId > 0) {
                $restants = $this->connexion->prepare(
                    "SELECT COUNT(*) FROM email_queue WHERE campagne_id = :campagne
                     AND statut IN ('pending','processing','failed')"
                );
                $restants->execute(['campagne' => $campagneId]);
                if ((int) $restants->fetchColumn() === 0) {
                    $this->connexion->prepare(
                        "UPDATE campagnes_marketing SET statut = 'envoyee', envoyee_le = UTC_TIMESTAMP()
                         WHERE id = :id AND statut = 'en_file'"
                    )->execute(['id' => $campagneId]);
                }
            }
            $this->connexion->commit();
        } catch (\Throwable $exception) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $exception;
        }
    }

    public function autorisationCommerciale(string $email, string $categorie): bool
    {
        if ($categorie === 'transactionnel') {
            return true;
        }
        if ($categorie === 'newsletter') {
            $newsletter = $this->connexion->prepare(
                "SELECT statut FROM newsletter WHERE email = :email LIMIT 1"
            );
            $newsletter->execute(['email' => strtolower($email)]);
            if ($newsletter->fetchColumn() === 'desinscrit') {
                return false;
            }
        }
        $requete = $this->connexion->prepare(
            'SELECT actif FROM email_preferences WHERE email = :email AND categorie = :categorie LIMIT 1'
        );
        $requete->execute(['email' => $email, 'categorie' => $categorie]);
        $valeurPreference = $requete->fetchColumn();
        if ((bool) $valeurPreference) {
            return true;
        }
        if ($valeurPreference === false && $categorie === 'newsletter') {
            $newsletter = $this->connexion->prepare("SELECT COUNT(*) FROM newsletter WHERE email = :email AND statut = 'actif'");
            $newsletter->execute(['email' => $email]);
            return (int) $newsletter->fetchColumn() > 0;
        }

        return false;
    }
}
