<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\Database;

$fichierEnv = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
if (is_file($fichierEnv)) {
    foreach (file($fichierEnv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $ligne) {
        $ligne = trim($ligne);
        if ($ligne === '' || str_starts_with($ligne, '#') || !str_contains($ligne, '=')) {
            continue;
        }
        [$cle, $valeur] = array_map('trim', explode('=', $ligne, 2));
        $valeur = trim($valeur, "\"'");
        $_ENV[$cle] = $valeur;
    }
}

try {
    $connexion = Database::connexion();
    echo 'DB_OK ' . (string) $connexion->query('SELECT DATABASE()')->fetchColumn() . PHP_EOL;
    $table007 = $connexion->query(
        "SHOW TABLES LIKE 'evenements_webhooks_paiement'"
    )->fetchColumn();
    $index007 = $connexion->query(
        "SHOW INDEX FROM commandes WHERE Key_name = 'uq_commandes_cle_idempotence'"
    )->fetchColumn();
    echo 'MIGRATION_007 ' . ($table007 !== false && $index007 !== false ? 'OK' : 'INCOMPLETE') . PHP_EOL;
    $tables = $connexion->query(
        "SHOW TABLES LIKE 'reservations_stock'"
    )->fetchColumn();
    echo 'MIGRATION_008 ' . ($tables !== false ? 'OK' : 'ABSENTE') . PHP_EOL;
    $colonne = $connexion->query(
        "SHOW COLUMNS FROM utilisateurs LIKE 'mfa_actif'"
    )->fetchColumn();
    echo 'MIGRATION_009 ' . ($colonne !== false ? 'OK' : 'ABSENTE') . PHP_EOL;
    $tablesEmail = $connexion->query(
        "SELECT COUNT(DISTINCT table_name)
         FROM information_schema.tables
         WHERE table_schema = DATABASE()
           AND table_name IN (
             'email_queue', 'email_logs', 'email_templates', 'email_automations',
             'email_preferences', 'email_consentements', 'email_unsubscribe_tokens'
           )"
    )->fetchColumn();
    echo 'MIGRATION_012 ' . ((int) $tablesEmail === 7 ? 'OK' : 'INCOMPLETE') . PHP_EOL;
    $colonneOtp = $connexion->query(
        "SHOW COLUMNS FROM jetons_reinitialisation LIKE 'tentatives'"
    )->fetchColumn();
    echo 'MIGRATION_013_OTP ' . ($colonneOtp !== false ? 'OK' : 'ABSENTE') . PHP_EOL;
    $tableOAuth = $connexion->query("SHOW TABLES LIKE 'oauth_accounts'")->fetchColumn();
    $colonneMotDePasse = $connexion->query(
        "SHOW COLUMNS FROM utilisateurs LIKE 'mot_de_passe_configure'"
    )->fetchColumn();
    echo 'MIGRATION_014_GOOGLE ' . ($tableOAuth !== false && $colonneMotDePasse !== false ? 'OK' : 'ABSENTE') . PHP_EOL;
} catch (Throwable $exception) {
    echo 'DB_ERROR ' . $exception->getMessage() . PHP_EOL;
}
