<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$racine = dirname(__DIR__);
date_default_timezone_set('UTC');
$fichierEnv = $racine . DIRECTORY_SEPARATOR . '.env';
if (is_file($fichierEnv)) {
    foreach (file($fichierEnv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $ligne) {
        $ligne = trim($ligne);
        if ($ligne === '' || str_starts_with($ligne, '#') || !str_contains($ligne, '=')) {
            continue;
        }
        [$cle, $valeur] = array_map('trim', explode('=', $ligne, 2));
        $valeur = trim($valeur, "\"'");
        if (!array_key_exists($cle, $_ENV)) {
            $_ENV[$cle] = $valeur;
            putenv($cle . '=' . $valeur);
        }
    }
}

require $racine . '/vendor/autoload.php';
