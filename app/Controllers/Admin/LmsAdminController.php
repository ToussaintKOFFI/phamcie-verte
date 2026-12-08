<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Exceptions\ErreurApplication;
use App\Helpers\AdminAccess;
use App\Helpers\Html;
use App\Helpers\JetonCsrf;
use App\Services\AdministrationAffichage;
use PDO;

final class LmsAdminController
{
    public function index(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['formations.gerer']);
        $formations = $connexion->query(
            'SELECT id, titre, statut FROM formations ORDER BY titre'
        )->fetchAll();
        $formationId = filter_var($_GET['formation_id'] ?? null, FILTER_VALIDATE_INT);
        $formationId = $formationId !== false ? (int) $formationId : null;
        $sessions = [];
        $modules = [];
        $evaluations = [];
        if ($formationId !== null) {
            $requete = $connexion->prepare('SELECT * FROM sessions_formation WHERE formation_id = :id ORDER BY date_debut');
            $requete->execute(['id' => $formationId]);
            $sessions = $requete->fetchAll();
            $requete = $connexion->prepare(
                'SELECT m.*, (
                    SELECT COUNT(*) FROM lecons l WHERE l.module_id = m.id
                 ) AS nombre_lecons
                 FROM formation_modules m
                 WHERE m.formation_id = :id
                 ORDER BY m.ordre, m.id'
            );
            $requete->execute(['id' => $formationId]);
            $modules = $requete->fetchAll();
            $requete = $connexion->prepare(
                'SELECT e.* FROM evaluations e
                 INNER JOIN formation_modules m ON m.id = e.module_id
                 WHERE m.formation_id = :id
                 ORDER BY e.created_at DESC'
            );
            $requete->execute(['id' => $formationId]);
            $evaluations = $requete->fetchAll();
        }
        AdministrationAffichage::rendre(
            $connexion,
            $utilisateurId,
            'lms',
            compact('formations', 'formationId', 'sessions', 'modules', 'evaluations'),
            'LMS',
            'Académie'
        );
    }

    public function enregistrerSession(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['formations.gerer']);
        $this->verifierPost();
        $formationId = $this->entier($_POST['formation_id'] ?? null);
        $nom = $this->texte($_POST['nom'] ?? null, 150);
        $dateDebut = $this->datetime($_POST['date_debut'] ?? null);
        $dateFin = $this->datetime($_POST['date_fin'] ?? null);
        $lieu = $this->texte($_POST['lieu'] ?? '', 255, true);
        $capacite = ($_POST['capacite'] ?? '') !== '' ? $this->entier($_POST['capacite']) : null;
        $prix = $this->decimal($_POST['prix'] ?? '0');
        $statut = $_POST['statut'] ?? 'planifiee';
        if (!in_array($statut, ['planifiee','ouverte','complete','terminee','annulee'], true)) {
            throw new ErreurApplication('Statut de session invalide.', 422);
        }
        if ($dateFin < $dateDebut) {
            throw new ErreurApplication('La date de fin précède la date de début.', 422);
        }
        $requete = $connexion->prepare(
            "INSERT INTO sessions_formation
             (formation_id, nom, date_debut, date_fin, lieu, capacite, prix, statut)
             VALUES (:formation_id, :nom, :date_debut, :date_fin, :lieu, :capacite, :prix, :statut)"
        );
        $requete->execute([
            'formation_id' => $formationId,
            'nom' => $nom,
            'date_debut' => $dateDebut->format('Y-m-d H:i:s'),
            'date_fin' => $dateFin->format('Y-m-d H:i:s'),
            'lieu' => $lieu,
            'capacite' => $capacite,
            'prix' => $prix,
            'statut' => $statut,
        ]);
        $this->journaliser($connexion, $utilisateurId, 'session_creation', 'Création d’une session LMS.');
        $this->rediriger('/admin/formations/lms?formation_id=' . $formationId);
    }

    public function enregistrerModule(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['formations.gerer']);
        $this->verifierPost();
        $formationId = $this->entier($_POST['formation_id'] ?? null);
        $titre = $this->texte($_POST['titre'] ?? null, 200);
        $description = $this->texte($_POST['description'] ?? '', 10000, true);
        $ordre = $this->entier($_POST['ordre'] ?? '0');
        $insert = $connexion->prepare(
            'INSERT INTO formation_modules (formation_id, titre, description, ordre)
             VALUES (:formation_id, :titre, :description, :ordre)'
        );
        $insert->execute([
            'formation_id' => $formationId,
            'titre' => $titre,
            'description' => $description,
            'ordre' => $ordre,
        ]);
        $this->journaliser($connexion, $utilisateurId, 'module_creation', 'Création d’un module LMS.');
        $this->rediriger('/admin/formations/lms?formation_id=' . $formationId);
    }

    public function enregistrerLecon(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['formations.gerer']);
        $this->verifierPost();
        $moduleId = $this->entier($_POST['module_id'] ?? null);
        $formationId = $this->entier($_POST['formation_id'] ?? null);
        $titre = $this->texte($_POST['titre'] ?? null, 200);
        $type = $_POST['type_contenu'] ?? '';
        if (!in_array($type, ['video','texte','audio','pdf','document'], true)) {
            throw new ErreurApplication('Type de contenu invalide.', 422);
        }
        $contenu = $this->texte($_POST['contenu'] ?? '', 100000, true);
        $duree = $this->entier($_POST['duree_minutes'] ?? '0');
        $ordre = $this->entier($_POST['ordre'] ?? '0');
        $insert = $connexion->prepare(
            'INSERT INTO lecons
             (module_id, titre, description, type_contenu, contenu, duree_minutes, ordre)
             VALUES (:module_id, :titre, :description, :type_contenu, :contenu, :duree, :ordre)'
        );
        $insert->execute([
            'module_id' => $moduleId,
            'titre' => $titre,
            'description' => $contenu,
            'type_contenu' => $type,
            'contenu' => $contenu,
            'duree' => $duree,
            'ordre' => $ordre,
        ]);
        $this->journaliser($connexion, $utilisateurId, 'lecon_creation', 'Création d’une leçon LMS.');
        $this->rediriger('/admin/formations/lms?formation_id=' . $formationId);
    }

    public function enregistrerEvaluation(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['formations.gerer']);
        $this->verifierPost();
        $moduleId = $this->entier($_POST['module_id'] ?? null);
        $formationId = $this->entier($_POST['formation_id'] ?? null);
        $titre = $this->texte($_POST['titre'] ?? null, 200);
        $description = $this->texte($_POST['description'] ?? '', 10000, true);
        $noteMax = $this->decimal($_POST['note_maximale'] ?? '20');
        $noteMin = $this->decimal($_POST['note_minimale'] ?? '10');
        if ((float) $noteMin > (float) $noteMax) {
            throw new ErreurApplication('La note minimale dépasse la note maximale.', 422);
        }
        $insert = $connexion->prepare(
            'INSERT INTO evaluations
             (module_id, titre, description, note_maximale, note_minimale, duree_minutes)
             VALUES (:module_id, :titre, :description, :note_max, :note_min, :duree)'
        );
        $insert->execute([
            'module_id' => $moduleId,
            'titre' => $titre,
            'description' => $description,
            'note_max' => $noteMax,
            'note_min' => $noteMin,
            'duree' => ($_POST['duree_minutes'] ?? '') !== '' ? $this->entier($_POST['duree_minutes']) : null,
        ]);
        $this->journaliser($connexion, $utilisateurId, 'evaluation_creation', 'Création d’une évaluation LMS.');
        $this->rediriger('/admin/formations/lms?formation_id=' . $formationId);
    }

    private function verifierPost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
            || !JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
            throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 419);
        }
    }

    private function entier(mixed $valeur): int
    {
        $entier = filter_var($valeur, FILTER_VALIDATE_INT);
        if ($entier === false || $entier < 0) {
            throw new ErreurApplication('Une valeur numérique est invalide.', 422);
        }
        return (int) $entier;
    }

    private function texte(mixed $valeur, int $maximum, bool $facultatif = false): string
    {
        if (!is_string($valeur)) {
            throw new ErreurApplication('Une valeur texte est invalide.', 422);
        }
        $texte = trim($valeur);
        if (!$facultatif && $texte === '') {
            throw new ErreurApplication('Ce champ est obligatoire.', 422);
        }
        if (strlen($texte) > $maximum) {
            throw new ErreurApplication('Ce champ est trop long.', 422);
        }
        return $texte;
    }

    private function decimal(mixed $valeur): string
    {
        if (!is_string($valeur) || !preg_match('/^\d+(?:\.\d{1,2})?$/', $valeur)) {
            throw new ErreurApplication('Un montant ou une note est invalide.', 422);
        }
        return $valeur;
    }

    private function datetime(mixed $valeur): \DateTimeImmutable
    {
        if (!is_string($valeur)) {
            throw new ErreurApplication('Une date est invalide.', 422);
        }
        $date = \DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $valeur);
        $erreurs = \DateTimeImmutable::getLastErrors();
        if (!$date || ($erreurs !== false && ($erreurs['warning_count'] > 0 || $erreurs['error_count'] > 0))) {
            throw new ErreurApplication('Une date est invalide.', 422);
        }
        return $date;
    }

    private function journaliser(PDO $connexion, int $utilisateurId, string $action, string $description): void
    {
        $insert = $connexion->prepare(
            "INSERT INTO journaux_activites
             (utilisateur_id, action, module, description)
             VALUES (:utilisateur_id, :action, 'academie', :description)"
        );
        $insert->execute([
            'utilisateur_id' => $utilisateurId,
            'action' => $action,
            'description' => $description,
        ]);
    }

    private function rediriger(string $chemin): never
    {
        header('Location: ' . Html::url($chemin), true, 303);
        exit;
    }
}
