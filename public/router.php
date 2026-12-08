<?php

declare(strict_types=1);

$fichierEnv = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
$urlApplication = $_ENV['APP_URL'] ?? getenv('APP_URL');
if ((!is_string($urlApplication) || $urlApplication === '') && is_file($fichierEnv)) {
    foreach (file($fichierEnv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $ligne) {
        $ligne = trim($ligne);
        if ($ligne === '' || str_starts_with($ligne, '#') || !str_contains($ligne, '=')) {
            continue;
        }

        [$cle, $valeur] = array_map('trim', explode('=', $ligne, 2));
        if ($cle === 'APP_URL') {
            $urlApplication = trim($valeur, "\"'");
            break;
        }
    }
}

$basePath = is_string($urlApplication) ? parse_url($urlApplication, PHP_URL_PATH) : null;
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$cheminPublic = is_string($requestPath) ? $requestPath : '/';
$sousCheminApplication = is_string($basePath) && $basePath !== '' && $basePath !== '/'
    && ($cheminPublic === rtrim($basePath, '/') || str_starts_with($cheminPublic, rtrim($basePath, '/') . '/'));

if ($sousCheminApplication) {
    $cheminPublic = substr($cheminPublic, strlen(rtrim($basePath, '/'))) ?: '/';
    $fichierPublic = realpath(__DIR__ . DIRECTORY_SEPARATOR . ltrim($cheminPublic, '/\\'));
    $racinePublique = realpath(__DIR__);

    if ($fichierPublic !== false && $racinePublique !== false
        && str_starts_with($fichierPublic, $racinePublique . DIRECTORY_SEPARATOR)
        && is_file($fichierPublic)) {
        $typesMime = [
            'css' => 'text/css; charset=UTF-8',
            'js' => 'text/javascript; charset=UTF-8',
            'mjs' => 'text/javascript; charset=UTF-8',
            'json' => 'application/json; charset=UTF-8',
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'ico' => 'image/x-icon',
            'woff' => 'font/woff',
            'woff2' => 'font/woff2',
            'ttf' => 'font/ttf',
            'pdf' => 'application/pdf',
        ];
        $extension = strtolower(pathinfo($fichierPublic, PATHINFO_EXTENSION));
        $typeMime = $typesMime[$extension] ?? mime_content_type($fichierPublic) ?: 'application/octet-stream';

        header('Content-Type: ' . $typeMime);
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') {
            readfile($fichierPublic);
        }
        return true;
    }
}

if (!$sousCheminApplication && is_file(__DIR__ . DIRECTORY_SEPARATOR . ltrim($cheminPublic, '/\\'))) {
    return false;
}

require __DIR__ . '/index.php';
