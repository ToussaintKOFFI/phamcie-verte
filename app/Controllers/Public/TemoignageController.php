<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Core\Database;
use App\Exceptions\ErreurApplication;
use App\Helpers\Html;
use App\Helpers\JetonCsrf;

final class TemoignageController
{
    public function soumettre(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
            || !JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
            throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 419);
        }
        $nom = trim((string) ($_POST['nom_affiche'] ?? ''));
        $contenu = trim((string) ($_POST['contenu'] ?? ''));
        $note = filter_var($_POST['note'] ?? null, FILTER_VALIDATE_INT);
        if (strlen($nom) < 2 || strlen($nom) > 150
            || strlen($contenu) < 10 || strlen($contenu) > 5000
            || $note === false || $note < 1 || $note > 5) {
            throw new ErreurApplication('Le témoignage est incomplet ou invalide.', 422);
        }
        $utilisateurId = filter_var($_SESSION['utilisateur_id'] ?? null, FILTER_VALIDATE_INT);
        $connexion = Database::connexion();
        $insert = $connexion->prepare(
            "INSERT INTO temoignages
             (utilisateur_id, nom_affiche, contenu, note, statut)
             VALUES (:utilisateur_id, :nom, :contenu, :note, 'en_attente')"
        );
        $insert->execute([
            'utilisateur_id' => $utilisateurId !== false && $utilisateurId > 0 ? $utilisateurId : null,
            'nom' => $nom,
            'contenu' => $contenu,
            'note' => $note,
        ]);
        $_SESSION['message_public'] = 'Votre témoignage a été soumis à la modération.';
        header('Location: ' . Html::url('/'), true, 303);
    }
}
