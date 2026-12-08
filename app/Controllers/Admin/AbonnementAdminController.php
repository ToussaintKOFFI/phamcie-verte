<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Exceptions\ErreurApplication;
use App\Helpers\AdminAccess;
use App\Helpers\Html;
use App\Helpers\JetonCsrf;
use App\Services\AdministrationAffichage;

final class AbonnementAdminController
{
    public function index(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['contenu.gerer', 'paiements.consulter']);
        $formules = $connexion->query(
            'SELECT id, nom, description, prix, duree_jours, avantages, statut
             FROM formules_abonnement
             ORDER BY prix, id'
        )->fetchAll();
        $abonnements = $connexion->query(
            'SELECT abonnement.id, abonnement.date_debut, abonnement.date_fin, abonnement.statut,
                    utilisateur.nom, utilisateur.prenom, utilisateur.email,
                    formule.nom AS formule_nom
             FROM abonnements abonnement
             INNER JOIN utilisateurs utilisateur ON utilisateur.id = abonnement.utilisateur_id
             INNER JOIN formules_abonnement formule ON formule.id = abonnement.formule_id
             ORDER BY abonnement.created_at DESC
             LIMIT 200'
        )->fetchAll();
        AdministrationAffichage::rendre(
            $connexion,
            $utilisateurId,
            'abonnements',
            compact('formules', 'abonnements'),
            'Abonnements',
            'Fidélisation'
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
        $nom = trim((string) ($_POST['nom'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $prix = (string) ($_POST['prix'] ?? '0');
        $duree = filter_var($_POST['duree_jours'] ?? null, FILTER_VALIDATE_INT);
        $avantages = trim((string) ($_POST['avantages'] ?? '{}'));
        if (strlen($nom) < 2 || strlen($nom) > 100
            || !preg_match('/^\d+(?:\.\d{1,2})?$/', $prix)
            || $duree === false || $duree < 1
            || json_decode($avantages, true) === null) {
            throw new ErreurApplication('Les données de la formule sont invalides.', 422);
        }
        $insert = $connexion->prepare(
            'INSERT INTO formules_abonnement
             (nom, description, prix, duree_jours, avantages, statut)
             VALUES (:nom, :description, :prix, :duree, :avantages, 1)'
        );
        $insert->execute([
            'nom' => $nom,
            'description' => $description !== '' ? $description : null,
            'prix' => $prix,
            'duree' => $duree,
            'avantages' => $avantages,
        ]);
        $journal = $connexion->prepare(
            "INSERT INTO journaux_activites
             (utilisateur_id, action, module, description)
             VALUES (:utilisateur_id, 'formule_abonnement_creee', 'abonnements', :description)"
        );
        $journal->execute([
            'utilisateur_id' => $utilisateurId,
            'description' => 'Nouvelle formule d’abonnement créée.',
        ]);
        header('Location: ' . Html::url('/admin/abonnements'), true, 303);
        exit;
    }
}
