<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Exceptions\ErreurApplication;
use App\Helpers\AdminAccess;
use App\Helpers\CategoriesEvenements;
use App\Helpers\Html;
use App\Helpers\JetonCsrf;
use App\Services\AdministrationAffichage;
use PDO;

final class EvenementAdminController
{
    public function index(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['contenu.gerer']);
        $evenements = $connexion->query(
            'SELECT id, titre, slug, lieu, categorie, date_debut, date_fin, prix, capacite, statut
             FROM evenements
             ORDER BY date_debut DESC'
        )->fetchAll();
        AdministrationAffichage::rendre(
            $connexion,
            $utilisateurId,
            'evenements',
            compact('evenements'),
            'Événements',
            'Contenus'
        );
    }

    public function enregistrer(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['contenu.gerer']);
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
            || !JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
            throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 419);
        }
        $titre = trim((string) ($_POST['titre'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $lieu = trim((string) ($_POST['lieu'] ?? ''));
        $categorie = (string) ($_POST['categorie'] ?? '');
        $prix = (string) ($_POST['prix'] ?? '0');
        $capacite = ($_POST['capacite'] ?? '') !== ''
            ? filter_var($_POST['capacite'], FILTER_VALIDATE_INT)
            : null;
        if ($capacite !== null && ($capacite === false || $capacite < 1 || $capacite > 1000000)) {
            throw new ErreurApplication('La capacité de l’événement est invalide.', 422);
        }
        $statut = (string) ($_POST['statut'] ?? 'brouillon');
        if (strlen($titre) < 2 || strlen($titre) > 200 || strlen($description) > 100000
            || !preg_match('/^\d+(?:\.\d{1,2})?$/', $prix)
            || !array_key_exists($categorie, CategoriesEvenements::options())
            || !in_array($statut, ['brouillon','publie','termine','annule'], true)) {
            throw new ErreurApplication('Les données de l’événement sont invalides.', 422);
        }
        $dateDebut = \DateTimeImmutable::createFromFormat('Y-m-d\TH:i', (string) ($_POST['date_debut'] ?? ''));
        $dateFinValeur = (string) ($_POST['date_fin'] ?? '');
        $dateFin = $dateFinValeur !== ''
            ? \DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $dateFinValeur)
            : null;
        if (!$dateDebut) {
            throw new ErreurApplication('La date de début est invalide.', 422);
        }
        if ($dateFin !== null && $dateFin < $dateDebut) {
            throw new ErreurApplication('La date de fin précède la date de début.', 422);
        }
        $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $titre)), '-'));
        $slug = substr($slug, 0, 220);
        $insert = $connexion->prepare(
            'INSERT INTO evenements
             (titre, slug, description, lieu, categorie, date_debut, date_fin, prix, capacite, statut)
             VALUES (:titre, :slug, :description, :lieu, :categorie, :date_debut, :date_fin, :prix, :capacite, :statut)
             ON DUPLICATE KEY UPDATE titre = VALUES(titre), description = VALUES(description),
             lieu = VALUES(lieu), categorie = VALUES(categorie), date_debut = VALUES(date_debut), date_fin = VALUES(date_fin),
             prix = VALUES(prix), capacite = VALUES(capacite), statut = VALUES(statut)'
        );
        $insert->execute([
            'titre' => $titre,
            'slug' => $slug,
            'description' => $description,
            'lieu' => $lieu !== '' ? $lieu : null,
            'categorie' => $categorie,
            'date_debut' => $dateDebut->format('Y-m-d H:i:s'),
            'date_fin' => $dateFin?->format('Y-m-d H:i:s'),
            'prix' => $prix,
            'capacite' => $capacite,
            'statut' => $statut,
        ]);
        $insertId = (int) $connexion->lastInsertId();
        $journal = $connexion->prepare(
            "INSERT INTO journaux_activites
             (utilisateur_id, action, module, description)
             VALUES (:utilisateur_id, 'evenement_enregistre', 'evenements', :description)"
        );
        $journal->execute([
            'utilisateur_id' => $utilisateurId,
            'description' => 'Événement #' . ($insertId ?: $slug) . ' enregistré.',
        ]);
        header('Location: ' . Html::url('/admin/evenements'), true, 303);
        exit;
    }
}
