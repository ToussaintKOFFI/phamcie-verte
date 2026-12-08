<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ErreurApplication;

final class ImageProduitService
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
        $liste = array_values(array_filter($liste, static fn(array $fichier): bool => $fichier['error'] !== UPLOAD_ERR_NO_FILE));
        if (count($liste) > 10) {
            throw new ErreurApplication('Vous pouvez ajouter jusqu’à 10 images à la fois.', 422);
        }

        $chemins = [];
        try {
            foreach ($liste as $fichier) {
                $chemins[] = $this->enregistrerUn($fichier);
            }

            return $chemins;
        } catch (\Throwable $exception) {
            foreach ($chemins as $chemin) {
                $fichierImage = dirname(__DIR__, 2) . '/public' . $chemin;
                if (is_file($fichierImage)) {
                    unlink($fichierImage);
                }
            }
            throw $exception;
        }
    }

    private function enregistrerUn(array $fichier): string
    {
        if (($fichier['error'] ?? null) !== UPLOAD_ERR_OK
            || !isset($fichier['tmp_name'], $fichier['size'])
            || !is_string($fichier['tmp_name'])
            || !is_uploaded_file($fichier['tmp_name'])
            || (int) $fichier['size'] < 1
            || (int) $fichier['size'] > 5 * 1024 * 1024) {
            throw new ErreurApplication('L’image doit être valide et ne pas dépasser 5 Mo.', 422);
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
        $repertoire = dirname(__DIR__, 2) . '/public/uploads/produits';
        if (!is_dir($repertoire) && !mkdir($repertoire, 0755, true) && !is_dir($repertoire)) {
            throw new \RuntimeException('Impossible de préparer le dossier des images de produits.');
        }
        if (!move_uploaded_file($fichier['tmp_name'], $repertoire . '/' . $nom)) {
            throw new \RuntimeException('Impossible d’enregistrer l’image du produit.');
        }

        return '/uploads/produits/' . $nom;
    }
}
