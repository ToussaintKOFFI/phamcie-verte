<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Core\Database;
use App\Exceptions\ErreurApplication;
use App\Helpers\ContextePublic;
use App\Helpers\Html;
use App\Helpers\JetonCsrf;
use App\Services\CommandeLivreService;
use App\Services\LivreFichierService;
use App\Services\ModePaiementService;
use App\Services\PanierLivreService;
use App\Services\SimulationPaiementLivreService;
use PDO;
use RuntimeException;

final class CommandeLivreController
{
    public function identification(): void
    {
        ModePaiementService::exigerSimulation();
        $connexion = Database::connexion();
        $utilisateurId = $this->utilisateurConnecteId();
        $identifiantInvite = $this->identifiantInvite();
        if ($utilisateurId !== null) {
            (new PanierLivreService($connexion))->associerInviteAuClient($utilisateurId, $identifiantInvite);
        }
        $articles = $this->chargerPanier($connexion, $utilisateurId, $identifiantInvite);
        $client = $_SESSION['commande_livre']['client'] ?? [];
        if ($utilisateurId !== null) {
            $requete = $connexion->prepare(
                "SELECT nom, prenom, email, telephone FROM utilisateurs
                 WHERE id = :id AND statut = 'actif' LIMIT 1"
            );
            $requete->execute(['id' => $utilisateurId]);
            $clientCompte = $requete->fetch(PDO::FETCH_ASSOC);
            if (!$clientCompte) {
                throw new ErreurApplication('Le compte client est introuvable ou inactif.', 403);
            }
            $client = $clientCompte;
        }

        $this->afficher('commande-livre', [
            'etape' => 2,
            'articlesLivres' => $articles,
            'clientCommande' => $client,
            'compteClientConnecte' => $utilisateurId !== null,
            'livraisonCommande' => $_SESSION['commande_livre']['livraison'] ?? [],
            'formatsCommande' => $_SESSION['commande_livre']['formats'] ?? [],
            'fraisLivraisonConfigure' => $this->fraisLivraisonConfigure($connexion),
            'jetonCsrf' => JetonCsrf::obtenir(),
        ], 'Identification de la commande');
    }

    public function enregistrerIdentification(): void
    {
        $this->verifierPost();
        $connexion = Database::connexion();
        $utilisateurId = $this->utilisateurConnecteId();
        $identifiantInvite = $this->identifiantInvite();
        if ($utilisateurId !== null) {
            (new PanierLivreService($connexion))->associerInviteAuClient($utilisateurId, $identifiantInvite);
            $requete = $connexion->prepare(
                "SELECT nom, prenom, email, telephone FROM utilisateurs
                 WHERE id = :id AND statut = 'actif' LIMIT 1"
            );
            $requete->execute(['id' => $utilisateurId]);
            $client = $requete->fetch(PDO::FETCH_ASSOC);
            if (!$client) {
                throw new ErreurApplication('Le compte client est introuvable ou inactif.', 403);
            }
            $telephone = is_string($_POST['telephone'] ?? null) ? trim($_POST['telephone']) : '';
            if (preg_match('/^[0-9+(). -]{7,30}$/', $telephone) !== 1) {
                throw new ErreurApplication('Renseignez un numéro de téléphone valide pour la commande.', 422);
            }
            $client['telephone'] = $telephone;
        } else {
            $client = [
                'nom' => $this->texte($_POST['nom'] ?? null, 100),
                'prenom' => $this->texte($_POST['prenom'] ?? null, 100),
                'email' => is_string($_POST['email'] ?? null) ? strtolower(trim($_POST['email'])) : '',
                'telephone' => is_string($_POST['telephone'] ?? null) ? trim($_POST['telephone']) : '',
            ];
            if ($client['nom'] === null || $client['prenom'] === null
                || filter_var($client['email'], FILTER_VALIDATE_EMAIL) === false
                || strlen($client['email']) > 150
                || preg_match('/^[0-9+(). -]{7,30}$/', $client['telephone']) !== 1) {
                throw new ErreurApplication('Vérifiez le nom, le prénom, l’e-mail et le téléphone.', 422);
            }
        }
        $_SESSION['commande_livre'] = [
            'client' => $client,
            'livraison' => $_SESSION['commande_livre']['livraison'] ?? [],
            'formats' => $_SESSION['commande_livre']['formats'] ?? [],
        ];
        header('Location: ' . Html::url('/commande-livre/livraison'), true, 303);
        exit;
    }

    public function livraison(): void
    {
        ModePaiementService::exigerSimulation();
        $this->exigerIdentification();
        $connexion = Database::connexion();
        $utilisateurId = $this->utilisateurConnecteId();
        $articles = $this->chargerPanier($connexion, $utilisateurId, $this->identifiantInvite());
        $formats = $_SESSION['commande_livre']['formats'] ?? [];
        foreach ($articles as $article) {
            $id = (string) $article['livre_id'];
            if (!isset($formats[$id])) {
                $formats[$id] = $this->formatParDefaut($article);
            }
        }
        $physique = $this->contientPhysique($articles, $formats);
        $this->afficher('commande-livre', [
            'etape' => 3,
            'articlesLivres' => $articles,
            'clientCommande' => $_SESSION['commande_livre']['client'],
            'livraisonCommande' => $_SESSION['commande_livre']['livraison'] ?? [],
            'formatsCommande' => $formats,
            'contientPhysique' => $physique,
            'fraisLivraisonConfigure' => $this->fraisLivraisonConfigure($connexion),
            'jetonCsrf' => JetonCsrf::obtenir(),
        ], 'Livraison ou accès numérique');
    }

    public function enregistrerLivraison(): void
    {
        $this->verifierPost();
        $this->exigerIdentification();
        $connexion = Database::connexion();
        $articles = $this->chargerPanier(
            $connexion,
            $this->utilisateurConnecteId(),
            $this->identifiantInvite()
        );
        $formatsPostes = $_POST['formats'] ?? null;
        if (!is_array($formatsPostes)) {
            throw new ErreurApplication('Sélectionnez un format pour chaque livre.', 422);
        }
        $formats = [];
        foreach ($articles as $article) {
            $id = (int) $article['livre_id'];
            $format = $formatsPostes[(string) $id] ?? null;
            if (!is_string($format) || !in_array($format, ['physique', 'numerique'], true)) {
                throw new ErreurApplication('Le format sélectionné est invalide.', 422);
            }
            if (($article['type_livre'] === 'physique' && $format !== 'physique')
                || ($article['type_livre'] === 'numerique' && $format !== 'numerique')) {
                throw new ErreurApplication('Le format sélectionné n’est pas disponible pour ce livre.', 422);
            }
            if ($format === 'numerique') {
                try {
                    (new LivreFichierService())->cheminAbsolu($article['fichier_numerique']);
                } catch (RuntimeException $exception) {
                    throw new ErreurApplication('Le fichier numérique est indisponible.', 409, $exception);
                }
                if ((int) $article['quantite'] !== 1) {
                    throw new ErreurApplication('Un livre numérique ne peut être acheté qu’en un seul exemplaire.', 422);
                }
            }
            $formats[(string) $id] = $format;
        }

        $contientPhysique = $this->contientPhysique($articles, $formats);
        $livraison = [];
        if ($contientPhysique) {
            $livraison = [
                'ville' => $this->texte($_POST['ville'] ?? null, 120),
                'commune' => $this->texte($_POST['commune'] ?? null, 120),
                'quartier' => $this->texte($_POST['quartier'] ?? null, 120),
                'adresse' => $this->texte($_POST['adresse'] ?? null, 1000),
                'mode' => $_POST['mode_livraison'] ?? null,
            ];
            if (in_array(null, [$livraison['ville'], $livraison['commune'], $livraison['quartier'], $livraison['adresse']], true)
                || $livraison['mode'] !== 'standard') {
                throw new ErreurApplication('Renseignez l’adresse complète et le mode de livraison.', 422);
            }
            if ($this->fraisLivraisonConfigure($connexion) === null) {
                throw new ErreurApplication('Configurez les frais de livraison des livres dans les paramètres du site.', 409);
            }
        }

        $_SESSION['commande_livre']['formats'] = $formats;
        $_SESSION['commande_livre']['livraison'] = $livraison;
        header('Location: ' . Html::url('/commande-livre/confirmation'), true, 303);
        exit;
    }

    public function confirmation(): void
    {
        ModePaiementService::exigerSimulation();
        $this->exigerIdentification();
        if (!is_array($_SESSION['commande_livre']['formats'] ?? null)) {
            header('Location: ' . Html::url('/commande-livre/livraison'), true, 303);
            return;
        }
        $connexion = Database::connexion();
        $articles = $this->chargerPanier(
            $connexion,
            $this->utilisateurConnecteId(),
            $this->identifiantInvite()
        );
        $formats = $_SESSION['commande_livre']['formats'];
        $sousTotal = array_sum(array_column($articles, 'total_ligne'));
        $contientPhysique = $this->contientPhysique($articles, $formats);
        $fraisLivraison = $contientPhysique ? $this->fraisLivraisonConfigure($connexion) : 0;
        if ($contientPhysique && $fraisLivraison === null) {
            throw new ErreurApplication('Configurez les frais de livraison des livres dans les paramètres du site.', 409);
        }
        $livraison = $_SESSION['commande_livre']['livraison'] ?? [];
        if ($contientPhysique && empty($livraison['adresse'])) {
            header('Location: ' . Html::url('/commande-livre/livraison'), true, 303);
            return;
        }
        if (!isset($_SESSION['commande_livre_cle_idempotence'])) {
            $_SESSION['commande_livre_cle_idempotence'] = bin2hex(random_bytes(32));
        }
        if ($this->utilisateurConnecteId() === null && !isset($_SESSION['jeton_commande_invite'])) {
            $_SESSION['jeton_commande_invite'] = bin2hex(random_bytes(32));
        }

        $this->afficher('commande-livre', [
            'etape' => 4,
            'articlesLivres' => $articles,
            'clientCommande' => $_SESSION['commande_livre']['client'],
            'livraisonCommande' => $livraison,
            'formatsCommande' => $formats,
            'contientPhysique' => $contientPhysique,
            'sousTotalCommande' => $sousTotal,
            'fraisLivraisonCommande' => (float) $fraisLivraison,
            'montantTotalCommande' => $sousTotal + (float) $fraisLivraison,
            'jetonCsrf' => JetonCsrf::obtenir(),
        ], 'Confirmation de la commande');
    }

    public function creer(): void
    {
        $this->verifierPost();
        $this->exigerIdentification();
        $utilisateurId = $this->utilisateurConnecteId();
        $jetonInvite = $utilisateurId === null
            ? ($_SESSION['jeton_commande_invite'] ?? null)
            : null;
        $commande = (new CommandeLivreService(Database::connexion()))->creerDepuisPanier(
            $utilisateurId,
            $this->identifiantInvite(),
            $_SESSION['commande_livre']['client'],
            $_SESSION['commande_livre']['livraison'] ?? [],
            $_SESSION['commande_livre']['formats'] ?? [],
            (string) ($_SESSION['commande_livre_cle_idempotence'] ?? ''),
            is_string($jetonInvite) ? $jetonInvite : null
        );
        if ($utilisateurId === null) {
            $_SESSION['jeton_commande_invite'] = $jetonInvite;
        }
        unset($_SESSION['commande_livre'], $_SESSION['commande_livre_cle_idempotence']);
        header('Location: ' . Html::url('/paiement-livre/' . rawurlencode($commande['numero_commande'])), true, 303);
        exit;
    }

    public function paiement(string $numeroCommande): void
    {
        $service = new SimulationPaiementLivreService(Database::connexion());
        $commande = $service->commande(
            $numeroCommande,
            $this->utilisateurConnecteId(),
            $this->jetonInviteCourant()
        );
        if (!isset($_SESSION['cle_simulation_paiement'])) {
            $_SESSION['cle_simulation_paiement'] = bin2hex(random_bytes(32));
        }
        $this->afficher('paiement-livre-simulation', [
            'commande' => $commande,
            'methodesPaiement' => SimulationPaiementLivreService::methodes(),
            'simulationActive' => ModePaiementService::estSimulation(),
            'simulationPossible' => in_array($commande['statut_paiement'], ['en_attente', 'echoue'], true)
                && (float) $commande['montant_total'] > 0,
            'utilisateurConnecte' => $this->utilisateurConnecteId() !== null,
            'cleSimulation' => $_SESSION['cle_simulation_paiement'],
            'jetonInvite' => $this->jetonInviteCourant(),
            'jetonCsrf' => JetonCsrf::obtenir(),
        ], 'Paiement simulé');
    }

    public function simulerPaiement(string $numeroCommande): void
    {
        $this->verifierPost();
        $methode = $_POST['methode'] ?? null;
        $scenario = $_POST['scenario'] ?? null;
        $cle = $_POST['cle_idempotence'] ?? null;
        if (!is_string($methode) || !is_string($scenario) || !is_string($cle)) {
            throw new ErreurApplication('Les paramètres de paiement sont invalides.', 422);
        }
        (new SimulationPaiementLivreService(Database::connexion()))->simuler(
            $numeroCommande,
            $this->utilisateurConnecteId(),
            $this->jetonInviteCourant(),
            $methode,
            $scenario,
            $cle
        );
        $_SESSION['cle_simulation_paiement'] = bin2hex(random_bytes(32));
        header('Location: ' . Html::url('/paiement-livre/' . rawurlencode($numeroCommande)), true, 303);
        exit;
    }

    public function commandeInvite(string $jeton): void
    {
        header('Referrer-Policy: no-referrer');
        $commande = (new SimulationPaiementLivreService(Database::connexion()))->commandeInvite($jeton);
        $_SESSION['jeton_commande_invite'] = $jeton;
        header('Location: ' . Html::url('/paiement-livre/' . rawurlencode($commande['numero_commande'])), true, 303);
        exit;
    }

    public function telechargerInvite(string $jeton, string $livreId): never
    {
        header('Referrer-Policy: no-referrer');
        $id = filter_var($livreId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            throw new ErreurApplication('Le livre demandé est invalide.', 404);
        }
        $livre = (new SimulationPaiementLivreService(Database::connexion()))
            ->fichierNumeriqueInvite($jeton, (int) $id);
        if ($livre === null) {
            throw new ErreurApplication('Ce livre ne fait pas partie de cette commande.', 404);
        }
        $chemin = (new LivreFichierService())->cheminAbsolu($livre['fichier_numerique']);
        $taille = filesize($chemin);
        if (!is_int($taille)) {
            throw new RuntimeException('Impossible de déterminer la taille du document.');
        }
        header('Content-Type: application/pdf');
        header('Content-Length: ' . $taille);
        header('Content-Disposition: attachment; filename="livre-' . (int) $livre['id'] . '.pdf"');
        header('X-Content-Type-Options: nosniff');
        readfile($chemin);
        exit;
    }

    private function chargerPanier(PDO $connexion, ?int $utilisateurId, string $identifiantInvite): array
    {
        $articles = (new PanierLivreService($connexion))->charger($utilisateurId, $identifiantInvite);
        if ($articles === []) {
            throw new ErreurApplication('Votre panier ne contient aucun livre.', 409);
        }
        foreach ($articles as &$article) {
            if ((int) $article['prix'] <= 0 || !in_array($article['type_livre'], ['physique', 'numerique', 'mixte'], true)) {
                throw new ErreurApplication('Un livre du panier n’est plus disponible à la vente.', 409);
            }
            $article['total_ligne'] = (float) $article['prix'] * (int) $article['quantite'];
        }
        unset($article);

        return $articles;
    }

    private function fraisLivraisonConfigure(PDO $connexion): ?float
    {
        $requete = $connexion->prepare(
            "SELECT valeur FROM parametres WHERE cle = 'site.frais_livraison_livres' AND groupe = 'site' LIMIT 1"
        );
        $requete->execute();
        $valeur = $requete->fetchColumn();

        return $valeur !== false && is_numeric($valeur) && (float) $valeur >= 0 && (float) $valeur <= 5000000
            ? (float) $valeur
            : null;
    }

    private function formatParDefaut(array $article): string
    {
        if ($article['type_livre'] === 'physique') {
            return 'physique';
        }
        if ($article['type_livre'] === 'mixte' && (int) $article['a_fichier_numerique'] !== 1) {
            return 'physique';
        }

        return 'numerique';
    }

    private function contientPhysique(array $articles, array $formats): bool
    {
        foreach ($articles as $article) {
            if (($formats[(string) $article['livre_id']] ?? null) === 'physique') {
                return true;
            }
        }

        return false;
    }

    private function exigerIdentification(): void
    {
        if (!is_array($_SESSION['commande_livre']['client'] ?? null)) {
            header('Location: ' . Html::url('/commande-livre'), true, 303);
            exit;
        }
    }

    private function identifiantInvite(): string
    {
        if (!isset($_SESSION['identifiant_invite']) || !is_string($_SESSION['identifiant_invite'])) {
            $_SESSION['identifiant_invite'] = bin2hex(random_bytes(24));
        }

        return $_SESSION['identifiant_invite'];
    }

    private function utilisateurConnecteId(): ?int
    {
        if (($_SESSION['type_connexion'] ?? 'client') !== 'client') {
            return null;
        }
        $id = filter_var($_SESSION['utilisateur_id'] ?? null, FILTER_VALIDATE_INT);

        return $id !== false && $id !== null && $id > 0 ? $id : null;
    }

    private function jetonInviteCourant(): ?string
    {
        $jeton = $_SESSION['jeton_commande_invite'] ?? null;

        return is_string($jeton) ? $jeton : null;
    }

    private function texte(mixed $valeur, int $maximum): ?string
    {
        if (!is_string($valeur)) {
            return null;
        }
        $texte = trim($valeur);
        $longueur = preg_match_all('/./us', $texte);

        return $texte !== '' && $longueur !== false && $longueur <= $maximum
            && preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $texte) !== 1
            ? $texte
            : null;
    }

    private function verifierPost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
            throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 419);
        }
    }

    private function afficher(string $vue, array $donneesPage, string $titre): void
    {
        $connexion = Database::connexion();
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
        $description = 'Commandez un livre avec un parcours de paiement explicitement simulé.';
        $pageCourante = 'bibliotheque';
        $feuillesStyle = ['bibliotheque.css', 'boutique.css'];
        $inclureCheckoutLivreJs = true;
        $inclureAccueilJs = false;
        $inclureScenesThree = false;
        $schemaOrg = null;
        $donnees = ['banniere' => null];
        extract($donneesPage, EXTR_SKIP);

        ob_start();
        require dirname(__DIR__, 3) . '/resources/views/public/' . $vue . '.php';
        $contenu = (string) ob_get_clean();
        require dirname(__DIR__, 3) . '/resources/views/layouts/public.php';
    }
}
