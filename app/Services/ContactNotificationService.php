<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use RuntimeException;

final class ContactNotificationService
{
    public function __construct(private readonly PDO $connexion)
    {
    }

    public function notifierNouvelleDemande(string $destinataire, array $demande): bool
    {
        if (filter_var($destinataire, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }
        $id = (new EmailQueueService($this->connexion))->mettreEnFile(
            $destinataire,
            'contact_notification_admin',
            [
                'reference' => $demande['reference'] ?? '',
                'categorie' => $demande['categorie'] ?? 'Autre',
                'prenom' => $demande['prenom'] ?? '',
                'nom' => $demande['nom'] ?? '',
                'email' => $demande['email'] ?? '',
                'telephone' => $demande['telephone'] ?? 'Non fourni',
                'sujet' => $demande['sujet'] ?? '',
                'message' => $demande['message'] ?? '',
            ],
            'transactionnel',
            null,
            hash('sha256', 'contact-admin|' . (string) ($demande['reference'] ?? ''))
        );

        return $id !== null;
    }

    public function accuserReception(string $destinataire, array $demande): bool
    {
        if (filter_var($destinataire, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }
        $id = (new EmailQueueService($this->connexion))->mettreEnFile(
            $destinataire,
            'contact_accuse_reception',
            [
                'prenom' => $demande['prenom'] ?? '',
                'reference' => $demande['reference'] ?? '',
                'sujet' => $demande['sujet'] ?? '',
            ],
            'transactionnel',
            isset($demande['utilisateur_id']) ? (int) $demande['utilisateur_id'] : null,
            hash('sha256', 'contact-client|' . (string) ($demande['reference'] ?? ''))
        );

        return $id !== null;
    }

    public function notifierReponse(string $destinataire, string $reference, string $prenom, string $reponse, ?int $utilisateurId = null): bool
    {
        if (filter_var($destinataire, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }
        $id = (new EmailQueueService($this->connexion))->mettreEnFile(
            $destinataire,
            'contact_reponse',
            ['reference' => $reference, 'prenom' => $prenom, 'reponse' => $reponse],
            'transactionnel',
            $utilisateurId
        );

        return $id !== null;
    }

    /** Conservé pour les intégrations historiques; les nouveaux appels utilisent un modèle explicite. */
    public function envoyerMessage(string $destinataire, string $sujet, string $corps): bool
    {
        if (filter_var($destinataire, FILTER_VALIDATE_EMAIL) === false || trim($sujet) === '' || trim($corps) === '') {
            throw new RuntimeException('Le message de notification est invalide.');
        }

        return (new EmailQueueService($this->connexion))->mettreEnFile(
            $destinataire,
            'test_smtp',
            ['email' => $destinataire, 'administrateur' => $sujet, 'message' => $corps],
            'transactionnel'
        ) !== null;
    }
}
