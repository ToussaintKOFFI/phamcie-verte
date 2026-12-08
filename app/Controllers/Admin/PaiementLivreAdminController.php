<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Helpers\AdminAccess;
use App\Services\AdministrationAffichage;
use PDO;

final class PaiementLivreAdminController
{
    public function index(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['paiements.consulter']);

        $recherche = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
        $recherche = function_exists('mb_substr')
            ? mb_substr($recherche, 0, 100, 'UTF-8')
            : substr($recherche, 0, 100);
        $statutsAutorises = ['en_attente', 'partiel', 'paye', 'echoue', 'rembourse', 'simule'];
        $statutFiltre = is_string($_GET['statut'] ?? null) && in_array($_GET['statut'], $statutsAutorises, true)
            ? $_GET['statut']
            : '';
        $modesAutorises = ['simulation', 'reel'];
        $modeFiltre = is_string($_GET['mode'] ?? null) && in_array($_GET['mode'], $modesAutorises, true)
            ? $_GET['mode']
            : '';

        $statistiques = $connexion->query(
            "SELECT COUNT(*) AS total,
                    SUM(statut_paiement = 'en_attente') AS en_attente,
                    SUM(statut_paiement = 'paye') AS payees,
                    SUM(statut_paiement = 'simule') AS simulees,
                    COALESCE(SUM(CASE WHEN statut_paiement = 'paye' THEN montant_total ELSE 0 END), 0) AS chiffre_affaires
             FROM commandes
             WHERE id IN (
                 SELECT ligne.commande_id
                 FROM commande_articles ligne
                 WHERE ligne.reference_produit LIKE 'LIVRE:%'
             )"
        )->fetch(PDO::FETCH_ASSOC);

        $conditions = ['1 = 1'];
        $parametres = [];
        if ($recherche !== '') {
            $conditions[] = '(commande.numero_commande LIKE :recherche_numero
                OR commande.nom_client LIKE :recherche_nom
                OR commande.email_client LIKE :recherche_email
                OR ligne.livres LIKE :recherche_livre)';
            $motif = '%' . $recherche . '%';
            $parametres += [
                'recherche_numero' => $motif,
                'recherche_nom' => $motif,
                'recherche_email' => $motif,
                'recherche_livre' => $motif,
            ];
        }
        if ($statutFiltre !== '') {
            $conditions[] = 'commande.statut_paiement = :statut';
            $parametres['statut'] = $statutFiltre;
        }
        if ($modeFiltre === 'simulation') {
            $conditions[] = 'simulation.id IS NOT NULL';
        } elseif ($modeFiltre === 'reel') {
            $conditions[] = 'paiement.id IS NOT NULL AND simulation.id IS NULL';
        }

        $requete = $connexion->prepare(
            "SELECT commande.id, commande.numero_commande, commande.nom_client, commande.email_client,
                    commande.montant_total, commande.devise, commande.statut, commande.statut_paiement,
                    commande.created_at, ligne.livres AS nom_produit,
                    COALESCE(simulation.reference_transaction, paiement.reference_paiement) AS reference_paiement,
                    paiement.reference_externe,
                    CASE WHEN simulation.id IS NOT NULL THEN 'simulation' ELSE paiement.prestataire END AS prestataire,
                    COALESCE(simulation.methode, paiement.methode) AS methode,
                    COALESCE(simulation.montant, paiement.montant) AS montant_paiement,
                    COALESCE(simulation.statut, paiement.statut) AS statut_transaction,
                    CASE WHEN simulation.id IS NOT NULL THEN 'simulation' ELSE 'reel' END AS mode_transaction,
                    COALESCE(simulation.created_at, paiement.created_at) AS date_transaction
             FROM commandes commande
             INNER JOIN (
                 SELECT commande_id, GROUP_CONCAT(nom_produit SEPARATOR ', ') AS livres
                 FROM commande_articles
                 WHERE reference_produit LIKE 'LIVRE:%'
                 GROUP BY commande_id
             ) ligne ON ligne.commande_id = commande.id
             LEFT JOIN simulations_paiement simulation
               ON simulation.id = (
                   SELECT MAX(simulation_dernier.id)
                   FROM simulations_paiement simulation_dernier
                   WHERE simulation_dernier.commande_id = commande.id
               )
             LEFT JOIN paiements paiement
               ON paiement.id = (
                   SELECT MAX(paiement_dernier.id)
                   FROM paiements paiement_dernier
                   WHERE paiement_dernier.commande_id = commande.id
               )
             WHERE " . implode(' AND ', $conditions) . "
             ORDER BY commande.created_at DESC, commande.id DESC
             LIMIT 200"
        );
        $requete->execute($parametres);
        $achats = $requete->fetchAll(PDO::FETCH_ASSOC);

        $requeteFrais = $connexion->prepare(
            "SELECT valeur FROM parametres
             WHERE cle = 'site.frais_livraison_livres' AND groupe = 'site' LIMIT 1"
        );
        $requeteFrais->execute();
        $valeurFrais = $requeteFrais->fetchColumn();
        $fraisLivraisonConfigure = $valeurFrais !== false
            && is_numeric($valeurFrais)
            && (float) $valeurFrais >= 0
            && (float) $valeurFrais <= 5000000
                ? (float) $valeurFrais
                : null;

        AdministrationAffichage::rendre(
            $connexion,
            $utilisateurId,
            'paiements-livres',
            [
                'statistiques' => $statistiques,
                'achats' => $achats,
                'recherche' => $recherche,
                'statutFiltre' => $statutFiltre,
                'modeFiltre' => $modeFiltre,
                'fraisLivraisonConfigure' => $fraisLivraisonConfigure,
            ],
            'Achats de livres',
            'Consultation des paiements'
        );
    }
}
