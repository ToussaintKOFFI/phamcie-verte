<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Core\Database;
use App\Exceptions\ErreurApplication;
use App\Helpers\ContextePublic;
use App\Helpers\Html;
use App\Repositories\BibliothequeRepository;

final class PaiementLivreController
{
    public function afficher(string $numeroCommande): void
    {
        $utilisateurId = $this->utilisateurConnecteId();
        if ($utilisateurId === null || ($_SESSION['type_connexion'] ?? 'client') !== 'client') {
            $_SESSION['retour_apres_auth'] = '/paiement/' . $numeroCommande;
            header('Location: ' . Html::url('/client/connexion'), true, 303);
            return;
        }

        $connexion = Database::connexion();
        $requete = $connexion->prepare(
            "SELECT commande.id, commande.numero_commande, commande.montant_total, commande.devise,
                    commande.statut, commande.statut_paiement, commande.created_at,
                    ligne.nom_produit AS titre, ligne.prix_unitaire,
                    livre.id AS livre_id, livre.slug, livre.auteur, livre.couverture
             FROM commandes commande
             INNER JOIN commande_articles ligne ON ligne.commande_id = commande.id
             INNER JOIN utilisateurs utilisateur
               ON utilisateur.id = commande.utilisateur_id AND utilisateur.statut = 'actif'
             LEFT JOIN livres livre ON ligne.reference_produit = CONCAT('LIVRE:', livre.id)
             WHERE commande.numero_commande = :numero
               AND commande.utilisateur_id = :utilisateur
               AND ligne.reference_produit LIKE 'LIVRE:%'
             LIMIT 1"
        );
        $requete->execute(['numero' => $numeroCommande, 'utilisateur' => $utilisateurId]);
        $commande = $requete->fetch();
        if (!$commande) {
            throw new ErreurApplication('Commande introuvable.', 404);
        }

        $aAccesLivre = $commande['livre_id'] !== null
            && (new BibliothequeRepository($connexion))->aDroitActif(
                $utilisateurId,
                (int) $commande['livre_id']
            );
        $prestataire = trim((string) ($_ENV['PAYMENT_PROVIDER'] ?? ''));
        $messagePasserelle = $prestataire === ''
            ? 'Aucun prestataire de paiement n’est configuré. Votre commande reste en attente; aucun paiement n’a été tenté.'
            : 'Le prestataire « ' . $prestataire . ' » est indiqué dans la configuration, mais son connecteur sécurisé n’est pas encore intégré.';

        $this->afficherPage($connexion, [
            'commande' => $commande,
            'aAccesLivre' => $aAccesLivre,
            'retourPrestataire' => false,
            'annulationPrestataire' => false,
            'messagePasserelle' => $messagePasserelle,
        ]);
    }

    public function retour(string $numeroCommande): void
    {
        $this->afficherRetourPrestataire($numeroCommande, false);
    }

    public function annulation(string $numeroCommande): void
    {
        $this->afficherRetourPrestataire($numeroCommande, true);
    }

    private function afficherRetourPrestataire(string $numeroCommande, bool $annulation): void
    {
        $utilisateurId = $this->utilisateurConnecteId();
        if ($utilisateurId === null || ($_SESSION['type_connexion'] ?? 'client') !== 'client') {
            $_SESSION['retour_apres_auth'] = '/paiement/' . $numeroCommande;
            header('Location: ' . Html::url('/client/connexion'), true, 303);
            return;
        }

        $connexion = Database::connexion();
        $requete = $connexion->prepare(
            "SELECT commande.id, commande.numero_commande, commande.montant_total, commande.devise,
                    commande.statut, commande.statut_paiement, commande.created_at,
                    ligne.nom_produit AS titre, ligne.prix_unitaire,
                    livre.id AS livre_id, livre.slug, livre.auteur, livre.couverture
             FROM commandes commande
             INNER JOIN commande_articles ligne ON ligne.commande_id = commande.id
             INNER JOIN utilisateurs utilisateur
               ON utilisateur.id = commande.utilisateur_id AND utilisateur.statut = 'actif'
             LEFT JOIN livres livre ON ligne.reference_produit = CONCAT('LIVRE:', livre.id)
             WHERE commande.numero_commande = :numero
               AND commande.utilisateur_id = :utilisateur
               AND ligne.reference_produit LIKE 'LIVRE:%'
             LIMIT 1"
        );
        $requete->execute(['numero' => $numeroCommande, 'utilisateur' => $utilisateurId]);
        $commande = $requete->fetch();
        if (!$commande) {
            throw new ErreurApplication('Commande introuvable.', 404);
        }
        $aAccesLivre = $commande['livre_id'] !== null
            && (new BibliothequeRepository($connexion))->aDroitActif(
                $utilisateurId,
                (int) $commande['livre_id']
            );
        $this->afficherPage($connexion, [
            'commande' => $commande,
            'aAccesLivre' => $aAccesLivre,
            'retourPrestataire' => true,
            'annulationPrestataire' => $annulation,
            'messagePasserelle' => '',
        ]);
    }

    private function afficherPage(\PDO $connexion, array $donneesPage): void
    {
        [
            'parametres' => $parametres,
            'logo' => $logo,
            'telephone' => $telephone,
            'telephoneLien' => $telephoneLien,
            'emailContact' => $emailContact,
            'lienWhatsApp' => $lienWhatsApp,
            'nombreArticlesPanier' => $nombreArticlesPanier,
            'termeRecherche' => $termeRecherche,
        ] = ContextePublic::charger($connexion);
        $titre = 'Paiement du livre | La Pharmacie Verte';
        $description = 'Récapitulatif sécurisé de votre commande de livre numérique.';
        $pageCourante = 'bibliotheque';
        $feuillesStyle = ['bibliotheque.css', 'boutique.css'];
        $inclureAccueilJs = false;
        $inclureScenesThree = false;
        $schemaOrg = null;
        extract($donneesPage, EXTR_SKIP);

        ob_start();
        require dirname(__DIR__, 3) . '/resources/views/public/paiement-livre.php';
        $contenu = (string) ob_get_clean();
        require dirname(__DIR__, 3) . '/resources/views/layouts/public.php';
    }

    private function utilisateurConnecteId(): ?int
    {
        $id = filter_var($_SESSION['utilisateur_id'] ?? null, FILTER_VALIDATE_INT);

        return $id !== false && $id !== null && $id > 0 ? $id : null;
    }
}
