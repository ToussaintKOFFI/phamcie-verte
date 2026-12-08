<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Core\Database;
use App\Exceptions\ErreurApplication;
use App\Helpers\ContextePublic;
use App\Helpers\Html;
use App\Helpers\JetonCsrf;
use App\Services\AbonnementFideliteService;
use App\Services\EtatCheckout;

final class AbonnementController
{
    public function index(): void
    {
        $connexion = Database::connexion();
        $formules = $connexion->query(
            'SELECT id, nom, description, prix, duree_jours, avantages
             FROM formules_abonnement
             WHERE statut = 1
             ORDER BY prix, id'
        )->fetchAll();
        $utilisateurId = filter_var($_SESSION['utilisateur_id'] ?? null, FILTER_VALIDATE_INT);
        $abonnements = [];
        if ($utilisateurId !== false && $utilisateurId > 0) {
            $requete = $connexion->prepare(
                'SELECT abonnement.id, abonnement.date_debut, abonnement.date_fin, abonnement.statut,
                        formule.nom AS formule_nom
                 FROM abonnements abonnement
                 INNER JOIN formules_abonnement formule ON formule.id = abonnement.formule_id
                 WHERE abonnement.utilisateur_id = :id
                 ORDER BY abonnement.created_at DESC'
            );
            $requete->execute(['id' => $utilisateurId]);
            $abonnements = $requete->fetchAll();
        }
        $this->rendre($formules, $abonnements);
    }

    public function souscrire(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
            || !JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
            throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 419);
        }
        $utilisateurId = filter_var($_SESSION['utilisateur_id'] ?? null, FILTER_VALIDATE_INT);
        if ($utilisateurId === false || $utilisateurId < 1) {
            $_SESSION['retour_apres_auth'] = '/abonnements';
            header('Location: ' . Html::url('/client/connexion'), true, 303);
            return;
        }
        $formuleId = filter_var($_POST['formule_id'] ?? null, FILTER_VALIDATE_INT);
        if ($formuleId === false || $formuleId < 1) {
            throw new ErreurApplication('Formule d’abonnement invalide.', 422);
        }
        $abonnementId = (new AbonnementFideliteService(Database::connexion()))
            ->souscrire((int) $utilisateurId, (int) $formuleId);
        $_SESSION['message_client'] = 'Votre demande d’abonnement #' . $abonnementId . ' est enregistrée.';
        header('Location: ' . Html::url('/abonnements'), true, 303);
    }

    private function rendre(array $formules, array $abonnements): void
    {
        $connexion = Database::connexion();
        extract(ContextePublic::charger($connexion), EXTR_SKIP);
        $titre = 'Abonnements | La Pharmacie Verte';
        $description = 'Découvrez les avantages des formules Standard, Premium et VIP.';
        $pageCourante = 'client';
        $donnees = ['banniere' => null];
        $feuillesStyle = ['boutique.css'];
        $inclureAccueilJs = true;
        $inclureScenesThree = false;
        $schemaOrg = null;
        $jetonCsrf = JetonCsrf::obtenir();
        $checkoutOuvert = EtatCheckout::OUVERT;
        ob_start();
        require dirname(__DIR__, 3) . '/resources/views/public/abonnements.php';
        $contenu = (string) ob_get_clean();
        require dirname(__DIR__, 3) . '/resources/views/layouts/public.php';
    }
}
