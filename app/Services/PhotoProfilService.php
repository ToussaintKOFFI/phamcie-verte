<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ErreurApplication;
use RuntimeException;

final class PhotoProfilService
{
    private const TYPES_AUTORISES = [
        'image/jpeg' => ['extension' => 'jpg', 'extensions' => ['jpg', 'jpeg']],
        'image/png' => ['extension' => 'png', 'extensions' => ['png']],
        'image/webp' => ['extension' => 'webp', 'extensions' => ['webp']],
    ];

    public function televerser(mixed $fichier): ?string
    {
        if ($fichier === null) {
            return null;
        }
        if (!is_array($fichier)) {
            throw new ErreurApplication('Le fichier de photo de profil est invalide.', 422);
        }
        if (($fichier['error'] ?? null) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (($fichier['error'] ?? null) !== UPLOAD_ERR_OK
            || !isset($fichier['tmp_name'], $fichier['name'])
            || !is_string($fichier['tmp_name'])
            || !is_string($fichier['name'])
            || !is_uploaded_file($fichier['tmp_name'])) {
            throw new ErreurApplication('Le fichier de photo de profil n’a pas pu être reçu.', 422);
        }
        if (!class_exists(\finfo::class) || !function_exists('getimagesize')) {
            throw new RuntimeException('Les extensions PHP fileinfo et GD sont nécessaires pour valider les photos.');
        }

        $taille = filesize($fichier['tmp_name']);
        if ($taille === false || $taille < 1 || $taille > 5 * 1024 * 1024) {
            throw new ErreurApplication('La photo de profil doit peser au maximum 5 Mo.', 422);
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($fichier['tmp_name']);
        if (!is_string($mime) || !isset(self::TYPES_AUTORISES[$mime])) {
            throw new ErreurApplication('Choisissez une image JPEG, PNG ou WebP.', 422);
        }
        $extension = strtolower(pathinfo(str_replace('\\', '/', $fichier['name']), PATHINFO_EXTENSION));
        if (!in_array($extension, self::TYPES_AUTORISES[$mime]['extensions'], true)) {
            throw new ErreurApplication('L’extension de la photo ne correspond pas à son format.', 422);
        }
        $dimensions = getimagesize($fichier['tmp_name']);
        if ($dimensions === false || $dimensions[0] < 1 || $dimensions[1] < 1
            || $dimensions[0] > 8000 || $dimensions[1] > 8000
            || $dimensions[0] * $dimensions[1] > 40000000) {
            throw new ErreurApplication('Les dimensions de la photo de profil ne sont pas valides.', 422);
        }

        $nom = bin2hex(random_bytes(16)) . '.' . self::TYPES_AUTORISES[$mime]['extension'];
        $repertoire = dirname(__DIR__, 2) . '/public/uploads/profils';
        if (!is_dir($repertoire) && !mkdir($repertoire, 0755, true) && !is_dir($repertoire)) {
            throw new RuntimeException('Impossible de préparer le dossier des photos de profil.');
        }
        if (!move_uploaded_file($fichier['tmp_name'], $repertoire . DIRECTORY_SEPARATOR . $nom)) {
            throw new RuntimeException('Impossible d’enregistrer la photo de profil.');
        }

        return '/uploads/profils/' . $nom;
    }

    public static function estCheminValide(mixed $chemin): bool
    {
        return is_string($chemin)
            && preg_match('#^/uploads/profils/[a-f0-9]{32}\.(?:jpg|png|webp)$#', $chemin) === 1;
    }

    public static function estUrlGoogleValide(mixed $url): bool
    {
        if (!is_string($url) || strlen($url) > 255) {
            return false;
        }
        $parties = parse_url($url);

        return is_array($parties)
            && ($parties['scheme'] ?? null) === 'https'
            && preg_match('/^lh[0-9]+\.googleusercontent\.com$/D', (string) ($parties['host'] ?? '')) === 1
            && isset($parties['path'])
            && !isset($parties['user'], $parties['pass'], $parties['port']);
    }
}
