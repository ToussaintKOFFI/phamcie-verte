<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use RuntimeException;

final class EmailTrackingService
{
    public function __construct(private readonly PDO $connexion)
    {
    }

    public function lienDesabonnement(string $email, string $categorie, ?int $utilisateurId = null): string
    {
        $jeton = bin2hex(random_bytes(32));
        $requete = $this->connexion->prepare(
            'INSERT INTO email_unsubscribe_tokens (utilisateur_id, email, categorie, jeton_hash, expire_le)
             VALUES (:utilisateur, :email, :categorie, :hash, :expiration)'
        );
        $requete->execute([
            'utilisateur' => $utilisateurId,
            'email' => strtolower($email),
            'categorie' => $categorie,
            'hash' => hash('sha256', $jeton),
            'expiration' => gmdate('Y-m-d H:i:s', time() + 31536000),
        ]);
        $base = rtrim((string) ($_ENV['APP_URL'] ?? getenv('APP_URL') ?: ''), '/');
        if ($base === '') {
            throw new RuntimeException('APP_URL doit être configuré pour produire le lien de désabonnement.');
        }

        return $base . '/communications/desabonnement?jeton=' . rawurlencode($jeton);
    }

    public function validerJetonDesabonnement(string $jeton): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $jeton)) {
            return null;
        }
        $requete = $this->connexion->prepare(
            'SELECT email, categorie, expire_le, utilise_le FROM email_unsubscribe_tokens
             WHERE jeton_hash = :hash LIMIT 1'
        );
        $requete->execute(['hash' => hash('sha256', $jeton)]);
        $donnees = $requete->fetch(PDO::FETCH_ASSOC);
        if (!$donnees || $donnees['utilise_le'] !== null || $donnees['expire_le'] <= gmdate('Y-m-d H:i:s')) {
            return null;
        }

        return $donnees;
    }

    public function desabonner(string $jeton): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $jeton)) {
            return false;
        }
        $this->connexion->beginTransaction();
        try {
            $requete = $this->connexion->prepare(
                'SELECT id, utilisateur_id, email, categorie FROM email_unsubscribe_tokens
                 WHERE jeton_hash = :hash AND utilise_le IS NULL AND expire_le > UTC_TIMESTAMP()
                 LIMIT 1 FOR UPDATE'
            );
            $requete->execute(['hash' => hash('sha256', $jeton)]);
            $donnees = $requete->fetch(PDO::FETCH_ASSOC);
            if (!$donnees) {
                $this->connexion->rollBack();
                return false;
            }
            $maintenant = gmdate('Y-m-d H:i:s');
            $consommer = $this->connexion->prepare(
                'UPDATE email_unsubscribe_tokens SET utilise_le = :date WHERE id = :id AND utilise_le IS NULL'
            );
            $consommer->execute(['date' => $maintenant, 'id' => (int) $donnees['id']]);
            if ($consommer->rowCount() !== 1) {
                $this->connexion->rollBack();
                return false;
            }
            $preference = $this->connexion->prepare(
                'INSERT INTO email_preferences (utilisateur_id, email, categorie, actif, source, version_consentement)
                 VALUES (:utilisateur, :email, :categorie, 0, \'lien_desabonnement\', \'v1\')
                 ON DUPLICATE KEY UPDATE actif = 0, utilisateur_id = VALUES(utilisateur_id),
                   source = \'lien_desabonnement\', version_consentement = \'v1\', updated_at = CURRENT_TIMESTAMP'
            );
            $preference->execute([
                'utilisateur' => $donnees['utilisateur_id'],
                'email' => $donnees['email'],
                'categorie' => $donnees['categorie'],
            ]);
            $consentement = $this->connexion->prepare(
                'INSERT INTO email_consentements (utilisateur_id, email, categorie, accepte, source, version_document)
                 VALUES (:utilisateur, :email, :categorie, 0, \'lien_desabonnement\', \'v1\')'
            );
            $consentement->execute([
                'utilisateur' => $donnees['utilisateur_id'],
                'email' => $donnees['email'],
                'categorie' => $donnees['categorie'],
            ]);
            if ((string) $donnees['categorie'] === 'newsletter') {
                $this->connexion->prepare(
                    "UPDATE newsletter SET statut = 'desinscrit', date_desinscription = UTC_TIMESTAMP()
                     WHERE email = :email"
                )->execute(['email' => $donnees['email']]);
            }
            $this->connexion->commit();

            return true;
        } catch (\Throwable $exception) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $exception;
        }
    }

    public function statistiques(): array
    {
        $stats = array_fill_keys(['pending', 'processing', 'sent', 'failed', 'cancelled'], 0);
        foreach ($this->connexion->query('SELECT statut, COUNT(*) AS total FROM email_queue GROUP BY statut')->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
            $stats[(string) $ligne['statut']] = (int) $ligne['total'];
        }
        $stats['smtp_acceptes'] = (int) $this->connexion->query("SELECT COUNT(*) FROM email_logs WHERE statut = 'smtp_accepted'")->fetchColumn();
        $stats['programmés'] = (int) $this->connexion->query(
            "SELECT COUNT(*) FROM email_queue WHERE statut = 'pending' AND disponible_le > UTC_TIMESTAMP()"
        )->fetchColumn();
        $stats['relances_paniers'] = (int) $this->connexion->query(
            "SELECT COUNT(*) FROM email_queue WHERE template_key = 'relance_panier' AND statut IN ('pending','processing','sent')"
        )->fetchColumn();
        $stats['rappels_formations'] = (int) $this->connexion->query(
            "SELECT COUNT(*) FROM email_queue WHERE template_key = 'rappel_formation' AND statut IN ('pending','processing','sent')"
        )->fetchColumn();
        $stats['total'] = (int) $this->connexion->query('SELECT COUNT(*) FROM email_queue')->fetchColumn();
        $stats['taux_echec'] = $stats['total'] > 0
            ? round(100 * $stats['failed'] / $stats['total'], 1)
            : 0.0;

        return $stats;
    }

    public function envoisParJour(int $jours = 14): array
    {
        $jours = max(1, min(90, $jours));
        $requete = $this->connexion->prepare(
            "SELECT DATE(created_at) AS jour, COUNT(*) AS total
             FROM email_logs WHERE statut = 'smtp_accepted' AND created_at >= DATE_SUB(UTC_DATE(), INTERVAL :jours DAY)
             GROUP BY DATE(created_at) ORDER BY jour"
        );
        $requete->bindValue(':jours', $jours, PDO::PARAM_INT);
        $requete->execute();

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }
}
