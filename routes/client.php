<?php

declare(strict_types=1);

return [
    'GET /client' => [App\Controllers\Public\ClientAuthController::class, 'index'],
    'GET /client/connexion' => [App\Controllers\Public\ClientAuthController::class, 'connexion'],
    'POST /client/connexion' => [App\Controllers\Public\ClientAuthController::class, 'connexion'],
    'GET /client/mot-de-passe-oublie' => [App\Controllers\Public\ClientAuthController::class, 'motDePasseOublie'],
    'POST /client/mot-de-passe-oublie' => [App\Controllers\Public\ClientAuthController::class, 'motDePasseOublie'],
    'POST /client/mot-de-passe-verifier-code' => [App\Controllers\Public\ClientAuthController::class, 'verifierCodeOtp'],
    'GET /client/verifier-email' => [App\Controllers\Public\ClientAuthController::class, 'verifierEmail'],
    'POST /client/verifier-email' => [App\Controllers\Public\ClientAuthController::class, 'verifierEmail'],
    'GET /communications/desabonnement' => [App\Controllers\Public\ClientAuthController::class, 'desabonnement'],
    'POST /communications/desabonnement' => [App\Controllers\Public\ClientAuthController::class, 'desabonnement'],
    'POST /client/preferences-communication' => [App\Controllers\Public\ClientAuthController::class, 'modifierPreferencesCommunication'],
    'GET /client/inscription' => [App\Controllers\Public\ClientAuthController::class, 'inscription'],
    'POST /client/inscription' => [App\Controllers\Public\ClientAuthController::class, 'inscription'],
    'POST /client/deconnexion' => [App\Controllers\Public\ClientAuthController::class, 'deconnexion'],
    'POST /client/profil' => [App\Controllers\Public\ClientAuthController::class, 'modifierProfil'],
    'POST /account/google/link' => [App\Controllers\Public\GoogleAuthController::class, 'lier'],
    'POST /account/google/unlink' => [App\Controllers\Public\GoogleAuthController::class, 'delier'],
];
