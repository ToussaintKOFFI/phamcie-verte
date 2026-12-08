<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ErreurApplication;
use RuntimeException;
use Throwable;

final class ImageSanteNaturelleService
{
    private const TYPES_AUTORISES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function enregistrerPlusieurs(array $fichiers): array
    {
        if (!isset($fichiers['error'])) {
            return [];
        }
        $liste = is_array($fichiers['error'])
            ? array_map(
                static fn(int|string $index): array => [
                    'error' => $fichiers['error'][$index] ?? null,
                    'tmp_name' => $fichiers['tmp_name'][$index] ?? null,
                    'size' => $fichiers['size'][$index] ?? null,
                ],
                array_keys($fichiers['error'])
            )
            : [$fichiers];
        $liste = array_values(array_filter(
            $liste,
            static fn(array $fichier): bool => $fichier['error'] !== UPLOAD_ERR_NO_FILE
        ));
        if (count($liste) > 8) {
            throw new ErreurApplication('Vous pouvez ajouter jusqu’à 8 images à la fois.', 422);
        }

        $chemins = [];
        try {
            foreach ($liste as $fichier) {
                $chemins[] = $this->enregistrerUne($fichier);
            }

            return $chemins;
        } catch (Throwable $exception) {
            foreach ($chemins as $chemin) {
                $this->supprimer($chemin);
            }
            throw $exception;
        }
    }

    public function supprimer(string $chemin): void
    {
        if (!preg_match('#^/uploads/sante-naturelle/[a-f0-9]{32}\.(?:jpg|png|webp)$#', $chemin)) {
            return;
        }
        $fichier = dirname(__DIR__, 2) . '/public' . $chemin;
        if (is_file($fichier) && !unlink($fichier)) {
            throw new RuntimeException('Impossible de supprimer une image de santé naturelle.');
        }
    }

    private function enregistrerUne(array $fichier): string
    {
        if (($fichier['error'] ?? null) !== UPLOAD_ERR_OK
            || !isset($fichier['tmp_name'], $fichier['size'])
            || !is_string($fichier['tmp_name'])
            || !is_uploaded_file($fichier['tmp_name'])) {
            throw new ErreurApplication('Le fichier image téléversé est invalide.', 422);
        }
        if (!class_exists(\finfo::class) || !function_exists('getimagesize')) {
            throw new RuntimeException('Les extensions PHP fileinfo et gd sont nécessaires pour valider les images.');
        }
        $taille = filesize($fichier['tmp_name']);
        if ($taille === false || $taille < 1 || $taille > 5 * 1024 * 1024) {
            throw new ErreurApplication('Chaque image doit peser au maximum 5 Mo.', 422);
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $typeMime = $finfo->file($fichier['tmp_name']);
        if (!is_string($typeMime) || !isset(self::TYPES_AUTORISES[$typeMime])) {
            throw new ErreurApplication('Seules les images JPEG, PNG et WebP sont acceptées.', 422);
        }
        $dimensions = getimagesize($fichier['tmp_name']);
        if ($dimensions === false
            || $dimensions[0] < 1
            || $dimensions[1] < 1
            || $dimensions[0] > 8000
            || $dimensions[1] > 8000
            || $dimensions[0] * $dimensions[1] > 40000000) {
            throw new ErreurApplication('Les dimensions de l’image ne sont pas valides.', 422);
        }

        $nom = bin2hex(random_bytes(16)) . '.' . self::TYPES_AUTORISES[$typeMime];
        $repertoire = dirname(__DIR__, 2) . '/public/uploads/sante-naturelle';
        if (!is_dir($repertoire) && !mkdir($repertoire, 0755, true) && !is_dir($repertoire)) {
            throw new RuntimeException('Impossible de préparer le dossier des images de santé naturelle.');
        }
        if (!move_uploaded_file($fichier['tmp_name'], $repertoire . '/' . $nom)) {
            throw new RuntimeException('Impossible d’enregistrer l’image de santé naturelle.');
        }

        return '/uploads/sante-naturelle/' . $nom;
    }
}
