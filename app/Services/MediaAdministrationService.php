<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ErreurApplication;
use PDO;
use RuntimeException;
use Throwable;

final class MediaAdministrationService
{
    private const TYPES_AUTORISES = [
        'image/jpeg' => ['extension' => 'jpg', 'extensions' => ['jpg', 'jpeg']],
        'image/png' => ['extension' => 'png', 'extensions' => ['png']],
        'image/webp' => ['extension' => 'webp', 'extensions' => ['webp']],
    ];

    public function __construct(private readonly PDO $connexion)
    {
    }

    public function lister(?string $recherche = null): array
    {
        $conditions = '';
        $parametres = [];
        if ($recherche !== null && $recherche !== '') {
            $conditions = 'WHERE media.nom_original LIKE :recherche';
            $parametres['recherche'] = '%' . $recherche . '%';
        }
        $requete = $this->connexion->prepare(
            'SELECT media.id, media.nom_original, media.chemin, media.type_mime,
                    media.taille_octets, media.largeur, media.hauteur, media.created_at,
                    (SELECT COUNT(*) FROM pages WHERE image_couverture = media.chemin)
                    + (SELECT COUNT(*) FROM bannieres WHERE image = media.chemin)
                    + (SELECT COUNT(*) FROM pharmacie_elements WHERE image = media.chemin)
                    + (SELECT COUNT(*) FROM produit_images WHERE chemin_image = media.chemin)
                    + (SELECT COUNT(*) FROM plante_images WHERE chemin_image = media.chemin)
                    + (SELECT COUNT(*) FROM articles WHERE image = media.chemin)
                    + (SELECT COUNT(*) FROM livres WHERE couverture = media.chemin)
                    + (SELECT COUNT(*) FROM formations WHERE image = media.chemin)
                    + (SELECT COUNT(*) FROM evenements WHERE image = media.chemin)
                    + (SELECT COUNT(*) FROM categories WHERE image = media.chemin)
                    + (SELECT COUNT(*) FROM parametres WHERE valeur = media.chemin) AS references_count
             FROM medias media ' . $conditions . '
             ORDER BY media.created_at DESC, media.id DESC LIMIT 100'
        );
        $requete->execute($parametres);

        return $requete->fetchAll();
    }

    public function televerser(array $fichier, int $utilisateurId): string
    {
        if (($fichier['error'] ?? null) !== UPLOAD_ERR_OK
            || !isset($fichier['tmp_name'], $fichier['size'], $fichier['name'])
            || !is_string($fichier['tmp_name'])
            || !is_string($fichier['name'])
            || !is_uploaded_file($fichier['tmp_name'])) {
            throw new ErreurApplication('Le fichier image téléversé est invalide.', 422);
        }
        if (!class_exists(\finfo::class) || !function_exists('getimagesize')) {
            throw new RuntimeException('Les extensions PHP fileinfo et gd sont nécessaires pour valider les images.');
        }
        $taille = filesize($fichier['tmp_name']);
        if ($taille === false || $taille < 1 || $taille > 5 * 1024 * 1024) {
            throw new ErreurApplication('L’image doit peser au maximum 5 Mo.', 422);
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($fichier['tmp_name']);
        if (!is_string($mime) || !isset(self::TYPES_AUTORISES[$mime])) {
            throw new ErreurApplication('Seules les images JPEG, PNG et WebP sont acceptées.', 422);
        }
        $extensionSaisie = strtolower(pathinfo(str_replace('\\', '/', $fichier['name']), PATHINFO_EXTENSION));
        if (!in_array($extensionSaisie, self::TYPES_AUTORISES[$mime]['extensions'], true)) {
            throw new ErreurApplication('L’extension du fichier ne correspond pas à son type réel.', 422);
        }
        $dimensions = getimagesize($fichier['tmp_name']);
        if ($dimensions === false
            || $dimensions[0] < 1 || $dimensions[1] < 1
            || $dimensions[0] > 8000 || $dimensions[1] > 8000
            || $dimensions[0] * $dimensions[1] > 40000000) {
            throw new ErreurApplication('Les dimensions de l’image ne sont pas valides.', 422);
        }

        $original = basename(str_replace('\\', '/', $fichier['name']));
        $original = preg_replace('/[\x00-\x1F\x7F]/', '', $original);
        if (!is_string($original) || $original === '') {
            throw new ErreurApplication('Le nom du fichier image est invalide.', 422);
        }
        $original = function_exists('mb_substr') ? mb_substr($original, 0, 255, 'UTF-8') : substr($original, 0, 255);
        $nomAleatoire = bin2hex(random_bytes(16)) . '.' . self::TYPES_AUTORISES[$mime]['extension'];
        $repertoire = dirname(__DIR__, 2) . '/public/uploads/medias';
        if (!is_dir($repertoire) && !mkdir($repertoire, 0755, true) && !is_dir($repertoire)) {
            throw new RuntimeException('Impossible de préparer le dossier des médias.');
        }
        $cheminFichier = $repertoire . DIRECTORY_SEPARATOR . $nomAleatoire;
        if (!move_uploaded_file($fichier['tmp_name'], $cheminFichier)) {
            throw new RuntimeException('Impossible d’enregistrer le média.');
        }
        $cheminPublic = '/uploads/medias/' . $nomAleatoire;

        try {
            $requete = $this->connexion->prepare(
                'INSERT INTO medias (nom_original, chemin, type_mime, taille_octets, largeur, hauteur, televerse_par)
                 VALUES (:nom, :chemin, :mime, :taille, :largeur, :hauteur, :utilisateur)'
            );
            $requete->execute([
                'nom' => $original,
                'chemin' => $cheminPublic,
                'mime' => $mime,
                'taille' => $taille,
                'largeur' => $dimensions[0],
                'hauteur' => $dimensions[1],
                'utilisateur' => $utilisateurId,
            ]);
        } catch (Throwable $exception) {
            if (is_file($cheminFichier) && !unlink($cheminFichier)) {
                throw new RuntimeException('Le média n’a pas été enregistré et son fichier temporaire n’a pas pu être supprimé.', 0, $exception);
            }
            throw $exception;
        }

        return $cheminPublic;
    }

    public function supprimerParChemin(string $chemin): void
    {
        $requete = $this->connexion->prepare('SELECT id FROM medias WHERE chemin = :chemin LIMIT 1');
        $requete->execute(['chemin' => $chemin]);
        $id = $requete->fetchColumn();
        if ($id !== false) {
            $this->supprimer((int) $id);
        }
    }

    public function supprimer(int $id): void
    {
        $this->connexion->beginTransaction();
        try {
            $requete = $this->connexion->prepare(
                'SELECT media.id, media.chemin,
                        (SELECT COUNT(*) FROM pages WHERE image_couverture = media.chemin)
                        + (SELECT COUNT(*) FROM bannieres WHERE image = media.chemin)
                        + (SELECT COUNT(*) FROM pharmacie_elements WHERE image = media.chemin)
                        + (SELECT COUNT(*) FROM produit_images WHERE chemin_image = media.chemin)
                        + (SELECT COUNT(*) FROM plante_images WHERE chemin_image = media.chemin)
                        + (SELECT COUNT(*) FROM articles WHERE image = media.chemin)
                        + (SELECT COUNT(*) FROM livres WHERE couverture = media.chemin)
                        + (SELECT COUNT(*) FROM formations WHERE image = media.chemin)
                        + (SELECT COUNT(*) FROM evenements WHERE image = media.chemin)
                        + (SELECT COUNT(*) FROM categories WHERE image = media.chemin)
                        + (SELECT COUNT(*) FROM parametres WHERE valeur = media.chemin) AS references_count
                 FROM medias media WHERE media.id = :id FOR UPDATE'
            );
            $requete->execute(['id' => $id]);
            $media = $requete->fetch();
            if (!$media) {
                throw new ErreurApplication('Média introuvable.', 404);
            }
            if ((int) $media['references_count'] > 0) {
                throw new ErreurApplication('Ce média est utilisé par un contenu et ne peut pas être supprimé.', 409);
            }
            if (preg_match('#^/uploads/medias/[a-f0-9]{32}\.(?:jpg|png|webp)$#', $media['chemin']) !== 1) {
                throw new RuntimeException('Le chemin du média enregistré est invalide.');
            }

            $suppression = $this->connexion->prepare('DELETE FROM medias WHERE id = :id');
            $suppression->execute(['id' => $id]);
            if ($suppression->rowCount() !== 1) {
                throw new RuntimeException('Le média n’a pas pu être retiré de la bibliothèque.');
            }

            $cheminFichier = dirname(__DIR__, 2) . '/public' . $media['chemin'];
            if (is_file($cheminFichier) && !unlink($cheminFichier)) {
                throw new RuntimeException('Impossible de supprimer le fichier média.');
            }
            $this->connexion->commit();
        } catch (Throwable $exception) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $exception;
        }
    }
}
