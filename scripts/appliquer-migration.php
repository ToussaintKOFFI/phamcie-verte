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
        $_ENV[$cle] = trim($valeur, "\"'");
    }
}

$argumentMigration = trim((string) ($_SERVER['argv'][1] ?? ''));
if ($argumentMigration === '') {
    fwrite(STDERR, "Indiquez le nom d'une migration, par exemple 008_finalisation_metiers.sql.\n");
    exit(2);
}

$nomMigration = basename($argumentMigration);
if (!preg_match('/^\d{3}_[A-Za-z0-9_-]+\.sql$/', $nomMigration)) {
    fwrite(STDERR, "Nom de migration invalide.\n");
    exit(2);
}

$migration = dirname(__DIR__) . '/database/migrations/' . $nomMigration;
if (!is_file($migration)) {
    fwrite(STDERR, 'Migration introuvable : ' . $nomMigration . PHP_EOL);
    exit(2);
}
$sql = file_get_contents($migration);
if (!is_string($sql) || trim($sql) === '') {
    fwrite(STDERR, 'Migration vide ou illisible : ' . $nomMigration . PHP_EOL);
    exit(2);
}

$connexion = Database::connexion();
try {
    foreach (preg_split('/;\\s*(?:\\R|$)/', $sql) ?: [] as $instruction) {
        $instruction = trim(preg_replace('/^--.*$/m', '', $instruction) ?? '');
        if ($instruction !== '') {
            $connexion->exec($instruction);
        }
    }
    echo 'Migration ' . $nomMigration . " appliquée avec succès.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, 'Échec migration ' . $nomMigration . ' : ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
