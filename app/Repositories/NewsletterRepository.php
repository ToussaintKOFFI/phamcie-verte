<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class NewsletterRepository
{
    public function __construct(private readonly PDO $connexion)
    {
    }

    public function inscrire(string $email): void
    {
        $email = strtolower(trim($email));
        $this->connexion->beginTransaction();
        try {
            $estSqlite = $this->connexion->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
            $requete = $this->connexion->prepare($estSqlite
                ? "INSERT INTO newsletter (email, statut, date_inscription)
                   VALUES (:email, 'actif', CURRENT_TIMESTAMP)
                   ON CONFLICT(email) DO UPDATE SET
                     date_inscription = CASE WHEN statut = 'desinscrit' THEN CURRENT_TIMESTAMP ELSE date_inscription END,
                     statut = 'actif', date_desinscription = NULL"
                : "INSERT INTO newsletter (email, statut, date_inscription)
                   VALUES (:email, 'actif', NOW())
                   ON DUPLICATE KEY UPDATE
                     date_inscription = IF(statut = 'desinscrit', NOW(), date_inscription),
                     statut = 'actif', date_desinscription = NULL");
            $requete->execute(['email' => $email]);

            $preference = $this->connexion->prepare($estSqlite
                ? "INSERT INTO email_preferences
                   (utilisateur_id, email, categorie, actif, source, version_consentement)
                   VALUES (NULL, :email, 'newsletter', 1, 'formulaire_newsletter', 'v1')
                   ON CONFLICT(email, categorie) DO UPDATE SET actif = 1,
                     source = 'formulaire_newsletter', version_consentement = 'v1',
                     updated_at = CURRENT_TIMESTAMP"
                : "INSERT INTO email_preferences
                   (utilisateur_id, email, categorie, actif, source, version_consentement)
                   VALUES (NULL, :email, 'newsletter', 1, 'formulaire_newsletter', 'v1')
                   ON DUPLICATE KEY UPDATE actif = 1, source = 'formulaire_newsletter',
                     version_consentement = 'v1', updated_at = CURRENT_TIMESTAMP");
            $preference->execute(['email' => $email]);

            $consentement = $this->connexion->prepare(
                "INSERT INTO email_consentements
                 (utilisateur_id, email, categorie, accepte, source, version_document)
                 VALUES (NULL, :email, 'newsletter', 1, 'formulaire_newsletter', 'v1')"
            );
            $consentement->execute(['email' => $email]);
            $this->connexion->commit();
        } catch (\Throwable $exception) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $exception;
        }
    }
}
