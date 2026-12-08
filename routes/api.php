<?php

declare(strict_types=1);

return [
    'POST /api/paiement/webhook' => [App\Controllers\Api\PaiementWebhookController::class, 'recevoir'],
];
