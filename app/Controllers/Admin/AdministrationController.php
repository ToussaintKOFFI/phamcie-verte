<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Exceptions\ErreurApplication;
use App\Helpers\AdminAccess;
use App\Helpers\JetonCsrf;
use App\Repositories\AdministrationTableauDeBordRepository;
use App\Services\AdministrationAffichage;
use DateTimeImmutable;

final class AdministrationController
{
    public function index(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [
            'tableau_bord.consulter',
            'produits.gerer',
            'commandes.consulter',
        ]);
        if (!AdminAccess::aUnePermission($connexion, $utilisateurId, ['tableau_bord.consulter'])) {
            (new BoutiqueAdminController())->index();
            return;
        }

        $this->afficherTableauDeBord($connexion, $utilisateurId);
    }

    public function tableauDeBord(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['tableau_bord.consulter']);
        $this->afficherTableauDeBord($connexion, $utilisateurId);
    }

    public function audit(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['audit.consulter']);
        $recherche = $_GET['q'] ?? '';
        $module = $_GET['module'] ?? '';
        $debut = $_GET['date_debut'] ?? '';
        $fin = $_GET['date_fin'] ?? '';
        if (!is_string($recherche) || strlen($recherche) > 120
            || !is_string($module) || strlen($module) > 100
            || !is_string($debut) || !is_string($fin)) {
            throw new ErreurApplication('Les filtres de l’audit sont invalides.', 422);
        }
        foreach (['début' => $debut, 'fin' => $fin] as $libelle => $valeur) {
            if ($valeur !== '') {
                $date = DateTimeImmutable::createFromFormat('!Y-m-d', $valeur);
                $erreurs = DateTimeImmutable::getLastErrors();
                if (!$date || ($erreurs !== false && ($erreurs['warning_count'] > 0 || $erreurs['error_count'] > 0))
                    || $date->format('Y-m-d') !== $valeur) {
                    throw new ErreurApplication('La date de ' . $libelle . ' est invalide.', 422);
                }
            }
        }
        if ($debut !== '' && $fin !== '' && $fin < $debut) {
            throw new ErreurApplication('La date de fin doit être égale ou postérieure à la date de début.', 422);
        }

        $conditions = [];
        $parametres = [];
        if (trim($recherche) !== '') {
            $conditions[] = '(journal.action LIKE :q_action OR journal.module LIKE :q_module
                OR journal.description LIKE :q_description OR utilisateur.prenom LIKE :q_prenom
                OR utilisateur.nom LIKE :q_nom OR utilisateur.email LIKE :q_email)';
            $rechercheSql = '%' . trim($recherche) . '%';
            foreach (['q_action', 'q_module', 'q_description', 'q_prenom', 'q_nom', 'q_email'] as $cle) {
                $parametres[$cle] = $rechercheSql;
            }
        }
        if ($module !== '') {
            $conditions[] = 'journal.module = :filtre_module';
            $parametres['filtre_module'] = $module;
        }
        if ($debut !== '') {
            $conditions[] = 'journal.created_at >= :date_debut';
            $parametres['date_debut'] = $debut . ' 00:00:00';
        }
        if ($fin !== '') {
            $conditions[] = 'journal.created_at < :date_fin';
            $parametres['date_fin'] = (new DateTimeImmutable($fin))->modify('+1 day')->format('Y-m-d 00:00:00');
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $jointure = ' FROM journaux_activites journal LEFT JOIN utilisateurs utilisateur ON utilisateur.id = journal.utilisateur_id ';
        $compte = $connexion->prepare('SELECT COUNT(*)' . $jointure . $where);
        $compte->execute($parametres);
        $total = (int) $compte->fetchColumn();

        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        if ($page === false || $page < 1 || $page > 10000) {
            throw new ErreurApplication('La page demandée est invalide.', 422);
        }
        $page = min($page, max(1, (int) ceil($total / 50)));
        $requete = $connexion->prepare(
            'SELECT journal.id, journal.created_at, journal.action, journal.module, journal.description,
                    journal.adresse_ip, utilisateur.prenom, utilisateur.nom, utilisateur.email'
            . $jointure . $where . ' ORDER BY journal.created_at DESC, journal.id DESC LIMIT 50 OFFSET ' . (($page - 1) * 50)
        );
        $requete->execute($parametres);
        $modules = $connexion->query('SELECT DISTINCT module FROM journaux_activites ORDER BY module')->fetchAll(\PDO::FETCH_COLUMN);

        AdministrationAffichage::rendre(
            $connexion,
            $utilisateurId,
            'audit',
            [
                'entreesAudit' => $requete->fetchAll(),
                'rechercheAudit' => trim($recherche),
                'moduleAudit' => $module,
                'debutAudit' => $debut,
                'finAudit' => $fin,
                'pageAudit' => $page,
                'totalAudit' => $total,
                'pagesAudit' => max(1, (int) ceil($total / 50)),
                'modulesAudit' => $modules,
            ],
            'Audit',
            'Pilotage et sécurité',
            ['admin-audit.css']
        );
    }

    public function exporterCsv(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['rapports.consulter', 'tableau_bord.consulter']);
        $periode = is_string($_GET['periode'] ?? null) ? $_GET['periode'] : 'mois';
        if (!in_array($periode, ['jour', 'semaine', 'mois', 'annee', 'personnalise'], true)) {
            throw new ErreurApplication('La période demandée est invalide.', 422);
        }
        [$debut, $fin] = $this->intervalle($periode);
        $parMois = $periode === 'annee' || $fin->diff($debut)->days > 62;
        $donnees = (new AdministrationTableauDeBordRepository($connexion))->charger($debut, $fin, $parMois);
        $statistiques = $donnees['statistiques'];

        $nomFichier = 'rapport-la-pharmacie-verte-' . gmdate('Ymd-His') . '.csv';
        $dossier = dirname(__DIR__, 3) . '/storage/exports';
        if (!is_dir($dossier)) {
            mkdir($dossier, 0755, true);
        }
        $cheminAbsolu = $dossier . DIRECTORY_SEPARATOR . $nomFichier;
        $sortie = fopen($cheminAbsolu, 'w');
        if ($sortie === false) {
            throw new ErreurApplication('Impossible de générer le rapport CSV.', 500);
        }
        fwrite($sortie, "\xEF\xBB\xBF");
        fputcsv($sortie, ['Indicateur', 'Valeur'], ';');
        $indicateurs = [
            'Chiffre d’affaires confirmé' => $statistiques['revenu_periode'],
            'Nombre de commandes' => $statistiques['commandes_periode'],
            'Nouveaux clients' => $statistiques['clients_periode'],
            'Inscriptions' => $statistiques['inscriptions_periode'],
            'Produits disponibles' => $statistiques['produits_disponibles'],
            'Produits en rupture' => $statistiques['produits_rupture'],
            'Paiements en attente' => $statistiques['paiements_en_attente'],
        ];
        foreach ($indicateurs as $libelle => $valeur) {
            fputcsv($sortie, [$libelle, $valeur], ';');
        }
        fputcsv($sortie, ['Produit', 'Quantité vendue'], ';');
        foreach ($donnees['produits_vendus'] as $ligne) {
            fputcsv($sortie, [$ligne['nom_produit'], $ligne['quantite']], ';');
        }
        fclose($sortie);

        $chemin = 'storage/exports/' . $nomFichier;
        $export = $connexion->prepare(
            'INSERT INTO exports_reporting
             (utilisateur_id, type_rapport, periode_debut, periode_fin, format_export, chemin_fichier)
             VALUES (:utilisateur_id, "tableau_bord", :debut, :fin, "csv", :chemin)'
        );
        $export->execute([
            'utilisateur_id' => $utilisateurId,
            'debut' => $debut->format('Y-m-d'),
            'fin' => $fin->modify('-1 day')->format('Y-m-d'),
            'chemin' => $chemin,
        ]);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $nomFichier . '"');
        header('Content-Length: ' . filesize($cheminAbsolu));
        readfile($cheminAbsolu);
        exit;
    }

    public function marquerNotificationLue(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [
            'tableau_bord.consulter',
            'utilisateurs.consulter',
            'utilisateurs.gerer',
            'produits.gerer',
            'commandes.consulter',
            'commandes.gerer',
            'sante_naturelle.gerer',
            'sante_naturelle.verifier',
            'sante_naturelle.publier',
            'contact.demandes.consulter',
            'contact.demandes.gerer',
            'contact.faq.gerer',
            'contact.coordonnees.gerer',
            'contenu.gerer',
        ]);
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
            throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 419);
        }

        if (($_POST['tout'] ?? '') === '1') {
            $requete = $connexion->prepare(
                "UPDATE notifications SET est_lue = 1, date_lecture = CURRENT_TIMESTAMP
                 WHERE utilisateur_id = :utilisateur_id AND est_lue = 0 AND canal = 'interne'"
            );
            $requete->execute(['utilisateur_id' => $utilisateurId]);
        } else {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            if ($id === false || $id < 1) {
                throw new ErreurApplication('La notification demandée est invalide.', 422);
            }
            $requete = $connexion->prepare(
                "UPDATE notifications SET est_lue = 1, date_lecture = CURRENT_TIMESTAMP
                 WHERE id = :id AND utilisateur_id = :utilisateur_id AND est_lue = 0 AND canal = 'interne'"
            );
            $requete->execute(['id' => $id, 'utilisateur_id' => $utilisateurId]);
        }

        $_SESSION['message_admin'] = 'Les notifications sélectionnées ont été mises à jour.';
        header('Location: ' . \App\Helpers\Html::url('/admin'), true, 303);
        exit;
    }

    private function afficherTableauDeBord(\PDO $connexion, int $utilisateurId): void
    {
        $periode = $_GET['periode'] ?? 'mois';
        if (!is_string($periode) || !in_array($periode, ['jour', 'semaine', 'mois', 'annee', 'personnalise'], true)) {
            throw new ErreurApplication('La période demandée est invalide.', 422);
        }
        [$debut, $fin, $libelle, $debutFormulaire, $finFormulaire] = $this->intervalle($periode);
        $parMois = $periode === 'annee' || $fin->diff($debut)->days > 62;
        $donnees = (new AdministrationTableauDeBordRepository($connexion))->charger($debut, $fin, $parMois);

        AdministrationAffichage::rendre(
            $connexion,
            $utilisateurId,
            'tableau-de-bord-general',
            $donnees + [
                'periode' => $periode,
                'libellePeriode' => $libelle,
                'debutFormulaire' => $debutFormulaire,
                'finFormulaire' => $finFormulaire,
                'transitionConnexionAdmin' => !empty($_SESSION['transition_connexion_admin']),
            ],
            'Tableau de bord',
            'Pilotage général',
            ['admin-overview.css']
        );
        unset($_SESSION['transition_connexion_admin']);
    }

    private function intervalle(string $periode): array
    {
        $aujourdhui = new DateTimeImmutable('today');
        if ($periode === 'personnalise') {
            $debutSaisi = $_GET['date_debut'] ?? '';
            $finSaisie = $_GET['date_fin'] ?? '';
            $debut = $this->dateSaisie($debutSaisi, 'date de début');
            $finIncluse = $this->dateSaisie($finSaisie, 'date de fin');
            if ($finIncluse < $debut) {
                throw new ErreurApplication('La date de fin doit être égale ou postérieure à la date de début.', 422);
            }
            if ($finIncluse->diff($debut)->days > 1825) {
                throw new ErreurApplication('La période personnalisée ne peut pas dépasser cinq ans.', 422);
            }

            return [
                $debut,
                $finIncluse->modify('+1 day'),
                $debut->format('d/m/Y') . ' – ' . $finIncluse->format('d/m/Y'),
                $debut->format('Y-m-d'),
                $finIncluse->format('Y-m-d'),
            ];
        }

        if ($periode === 'jour') {
            $debut = $aujourdhui;
            $finIncluse = $aujourdhui;
        } elseif ($periode === 'semaine') {
            $debut = $aujourdhui->modify('monday this week');
            $finIncluse = $aujourdhui;
        } elseif ($periode === 'annee') {
            $debut = $aujourdhui->setDate((int) $aujourdhui->format('Y'), 1, 1);
            $finIncluse = $aujourdhui;
        } else {
            $debut = $aujourdhui->modify('first day of this month');
            $finIncluse = $aujourdhui;
        }

        return [
            $debut,
            $finIncluse->modify('+1 day'),
            $debut->format('d/m/Y') . ' – ' . $finIncluse->format('d/m/Y'),
            $debut->format('Y-m-d'),
            $finIncluse->format('Y-m-d'),
        ];
    }

    private function dateSaisie(mixed $valeur, string $champ): DateTimeImmutable
    {
        if (!is_string($valeur) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $valeur) !== 1) {
            throw new ErreurApplication('La ' . $champ . ' est invalide.', 422);
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $valeur);
        $erreurs = DateTimeImmutable::getLastErrors();
        if (!$date || ($erreurs !== false && ($erreurs['warning_count'] > 0 || $erreurs['error_count'] > 0)) || $date->format('Y-m-d') !== $valeur) {
            throw new ErreurApplication('La ' . $champ . ' est invalide.', 422);
        }

        return $date;
    }
}
