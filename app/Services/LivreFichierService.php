<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ErreurApplication;
use RuntimeException;

final class LivreFichierService
{
    private const TAILLE_MAXIMALE = 30 * 1024 * 1024;
    private const NOM_FICHIER_VALIDE = '/^[a-f0-9]{32}\.pdf$/';

    public function enregistrer(?array $fichier): ?string
    {
        if ($fichier === null || ($fichier['error'] ?? null) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (($fichier['error'] ?? null) !== UPLOAD_ERR_OK
            || !isset($fichier['tmp_name'], $fichier['name'])
            || !is_string($fichier['tmp_name'])
            || !is_string($fichier['name'])
            || !is_uploaded_file($fichier['tmp_name'])) {
            throw new ErreurApplication('Le fichier PDF transmis est invalide.', 422);
        }

        $taille = filesize($fichier['tmp_name']);
        if (!is_int($taille) || $taille < 8 || $taille > self::TAILLE_MAXIMALE) {
            throw new ErreurApplication('Le fichier PDF doit peser au maximum 30 Mo.', 422);
        }

        $signature = file_get_contents($fichier['tmp_name'], false, null, 0, 5);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($fichier['tmp_name']);
        if (strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION)) !== 'pdf'
            || $signature !== '%PDF-'
            || $mime !== 'application/pdf') {
            throw new ErreurApplication('Seuls les fichiers PDF valides sont acceptés.', 422);
        }

        $repertoire = $this->repertoire();
        if (!is_dir($repertoire) && !mkdir($repertoire, 0750, true) && !is_dir($repertoire)) {
            throw new RuntimeException('Impossible de préparer le stockage privé de la bibliothèque.');
        }

        $nom = bin2hex(random_bytes(16)) . '.pdf';
        if (!move_uploaded_file($fichier['tmp_name'], $repertoire . DIRECTORY_SEPARATOR . $nom)) {
            throw new RuntimeException('Impossible d’enregistrer le document de la bibliothèque.');
        }

        return $nom;
    }

    public function cheminAbsolu(?string $nom): string
    {
        if (!is_string($nom) || preg_match(self::NOM_FICHIER_VALIDE, $nom) !== 1) {
            throw new RuntimeException('La référence du document privé est invalide.');
        }

        $repertoire = realpath($this->repertoire());
        $fichier = $repertoire === false ? false : realpath($repertoire . DIRECTORY_SEPARATOR . $nom);
        if ($repertoire === false || $fichier === false || dirname($fichier) !== $repertoire || !is_file($fichier)) {
            throw new RuntimeException('Le document privé de la bibliothèque est introuvable.');
        }

        return $fichier;
    }

    public function supprimer(?string $nom): void
    {
        if ($nom === null || $nom === '') {
            return;
        }
        if (preg_match(self::NOM_FICHIER_VALIDE, $nom) !== 1) {
            return;
        }

        $repertoire = realpath($this->repertoire());
        $fichier = $repertoire === false ? false : realpath($repertoire . DIRECTORY_SEPARATOR . $nom);
        if ($fichier === false) {
            return;
        }
        if (dirname($fichier) !== $repertoire || !is_file($fichier) || !unlink($fichier)) {
            throw new RuntimeException('Impossible de supprimer l’ancien document de la bibliothèque.');
        }
    }

    private function repertoire(): string
    {
        return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage'
            . DIRECTORY_SEPARATOR . 'livres';
    }
}
