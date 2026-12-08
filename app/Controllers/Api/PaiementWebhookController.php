<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Database;
use App\Exceptions\ErreurApplication;
use App\Services\PaiementService;

final class PaiementWebhookController
{
    public function recevoir(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            throw new ErreurApplication('Méthode non autorisée.', 405);
        }
        $secret = (string) ($_ENV['PAYMENTS_WEBHOOK_SECRET'] ?? getenv('PAYMENTS_WEBHOOK_SECRET') ?? '');
        $provider = trim((string) ($_ENV['PAYMENT_PROVIDER'] ?? getenv('PAYMENT_PROVIDER') ?? ''));
        if ($secret === '' || $provider === '') {
            throw new ErreurApplication('Le webhook de paiement n’est pas configuré.', 503);
        }
        $payload = file_get_contents('php://input');
        $signature = (string) ($_SERVER['HTTP_X_PAIEMENT_SIGNATURE'] ?? '');
        if (!is_string($payload)
            || !hash_equals(hash_hmac('sha256', $payload, $secret), $signature)) {
            throw new ErreurApplication('Signature du webhook invalide.', 403);
        }
        $data = json_decode($payload, true);
        if (!is_array($data)
            || !isset($data['reference_evenement'], $data['reference_externe'], $data['montant'], $data['devise'])
            || $data['statut'] !== 'confirme') {
            throw new ErreurApplication('Événement de paiement invalide.', 422);
        }
        $montant = filter_var($data['montant'], FILTER_VALIDATE_FLOAT);
        if ($montant === false) {
            throw new ErreurApplication('Montant du webhook invalide.', 422);
        }

        (new PaiementService(Database::connexion()))->confirmerDepuisWebhook(
            $provider,
            (string) $data['reference_evenement'],
            (string) $data['reference_externe'],
            (float) $montant,
            (string) $data['devise']
        );
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['succes' => true], JSON_UNESCAPED_UNICODE);
    }
}
