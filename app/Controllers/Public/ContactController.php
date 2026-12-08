<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Core\Database;
use App\Exceptions\ErreurApplication;
use App\Helpers\ContextePublic;
use App\Helpers\JetonCsrf;
use App\Repositories\ContactRepository;
use App\Services\ContactNotificationService;
use PDO;
use RuntimeException;

final class ContactController
{
    public function index(): void
    {
        $recherche = $this->parametreTexte('q', 120);
        $categorie = $this->parametreCategorie();
        $this->afficher($this->chargerPage($recherche, $categorie, [], []));
    }

    public function envoyer(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
            throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 403);
        }
        $nonce = $_POST['_contact_nonce'] ?? null;
        $nonceSession = $_SESSION['contact_nonce'] ?? null;
        $debutFormulaire = filter_var($_SESSION['contact_started_at'] ?? null, FILTER_VALIDATE_INT);
        if (!is_string($nonce)
            || !is_string($nonceSession)
            || !hash_equals($nonceSession, $nonce)
            || $debutFormulaire === false
            || time() - $debutFormulaire < 2
            || time() - $debutFormulaire > 86400) {
            throw new ErreurApplication('Le formulaire a expiré. Rechargez la page avant de réessayer.', 403);
        }
        $siteWeb = $_POST['site_web'] ?? '';
        if (!is_string($siteWeb) || trim($siteWeb) !== '') {
            throw new ErreurApplication('Le formulaire n’a pas pu être traité. Veuillez réessayer.', 422);
        }

        [$donnees, $erreurs] = $this->validerDonnees($_POST);
        if ($erreurs) {
            http_response_code(422);
            $this->afficher($this->chargerPage('', null, $donnees, $erreurs));
            return;
        }

        $connexion = Database::connexion();
        $depot = new ContactRepository($connexion);
        $adresseIp = filter_var($_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP);
        $adresseIp = is_string($adresseIp) ? $adresseIp : 'inconnue';
        $cleAntiSpam = trim((string) ($_ENV['CONTACT_RATE_LIMIT_KEY'] ?? ''));
        if ($cleAntiSpam === '') {
            $cleAntiSpam = session_id();
        }
        $ipHash = hash_hmac('sha256', $adresseIp, $cleAntiSpam);
        $debutLimite = date('Y-m-d H:i:s', time() - 900);
        $soumissionsRecentes = $_SESSION['contact_soumissions'] ?? [];
        if (!is_array($soumissionsRecentes)) {
            $soumissionsRecentes = [];
        }
        $soumissionsRecentes = array_values(array_filter(
            $soumissionsRecentes,
            static fn(mixed $date): bool => is_int($date) && $date >= time() - 900
        ));
        if (count($soumissionsRecentes) >= 3 || $depot->compterDemandesRecentes($ipHash, $debutLimite) >= 3) {
            http_response_code(429);
            $erreurs['_form'] = 'Trop de demandes ont été envoyées récemment. Veuillez réessayer dans quelques minutes.';
            $this->afficher($this->chargerPage('', null, $donnees, $erreurs));
            return;
        }

        $donnees['utilisateur_id'] = filter_var($_SESSION['utilisateur_id'] ?? null, FILTER_VALIDATE_INT) ?: null;
        $donnees['ip_hash'] = $ipHash;
        $demande = $depot->creerDemande($donnees);
        $_SESSION['contact_soumissions'] = array_merge($soumissionsRecentes, [time()]);
        $categorieNom = 'Autre';
        foreach ($depot->chargerCategoriesDemandes() as $categorie) {
            if ((int) $categorie['id'] === $donnees['categorie_id']) {
                $categorieNom = $categorie['nom'];
                break;
            }
        }
        $flash = [
            'type' => 'success',
            'message' => 'Votre demande a bien été enregistrée.',
            'reference' => $demande['reference'],
        ];
        try {
            $notifications = new ContactNotificationService($connexion);
            $notificationEnvoyee = $notifications->notifierNouvelleDemande(
                (string) ($depot->chargerCoordonnees()['contact.email'] ?? ''),
                $donnees + ['reference' => $demande['reference'], 'categorie' => $categorieNom]
            );
            if (!$notificationEnvoyee) {
                error_log('Contact email notification could not be queued for ticket ' . $demande['reference']);
            }
            $notifications->accuserReception(
                $donnees['email'],
                $donnees + ['reference' => $demande['reference'], 'utilisateur_id' => $donnees['utilisateur_id']]
            );
        } catch (RuntimeException) {
            error_log('Contact email notification failed for ticket ' . $demande['reference']);
        }
        $_SESSION['contact_flash'] = $flash;
        unset($_SESSION['contact_nonce'], $_SESSION['contact_started_at']);
        header('Location: ' . \App\Helpers\Html::url('/contact'), true, 303);
    }

    private function validerDonnees(array $entree): array
    {
        $champs = ['nom', 'prenom', 'email', 'telephone', 'sujet', 'message'];
        $donnees = [];
        $erreurs = [];
        foreach ($champs as $champ) {
            $valeur = $entree[$champ] ?? '';
            if (!is_string($valeur)) {
                $erreurs[$champ] = 'Ce champ est invalide.';
                $donnees[$champ] = '';
                continue;
            }
            $donnees[$champ] = trim(str_replace(["\r\n", "\r"], "\n", $valeur));
        }

        foreach (['nom' => 100, 'prenom' => 100] as $champ => $maximum) {
            if (!$this->longueurValide($donnees[$champ], 1, $maximum) || $this->contientControle($donnees[$champ])) {
                $erreurs[$champ] = 'Saisissez un nom valide de 1 à 100 caractères.';
            }
        }
        if (!$this->longueurValide($donnees['email'], 5, 254)
            || filter_var($donnees['email'], FILTER_VALIDATE_EMAIL) === false) {
            $erreurs['email'] = 'Saisissez une adresse e-mail valide.';
        }
        if ($donnees['telephone'] !== ''
            && (!preg_match('/^\+?[0-9\s().-]{7,30}$/', $donnees['telephone'])
                || $this->contientControle($donnees['telephone']))) {
            $erreurs['telephone'] = 'Saisissez un numéro de téléphone valide ou laissez ce champ vide.';
        }
        if (!$this->longueurValide($donnees['sujet'], 3, 200) || $this->contientControle($donnees['sujet'])) {
            $erreurs['sujet'] = 'Le sujet doit contenir de 3 à 200 caractères.';
        }
        if (!$this->longueurValide($donnees['message'], 10, 5000) || $this->contientControle($donnees['message'], true)) {
            $erreurs['message'] = 'Le message doit contenir de 10 à 5 000 caractères.';
        }
        $categorieId = filter_var($entree['categorie_id'] ?? null, FILTER_VALIDATE_INT);
        $donnees['categorie_id'] = $categorieId === false ? 0 : $categorieId;
        if ($categorieId === false || $categorieId < 1) {
            $erreurs['categorie_id'] = 'Choisissez une catégorie de demande.';
        } else {
            $categories = (new ContactRepository(Database::connexion()))->chargerCategoriesDemandes();
            if (!array_filter($categories, static fn(array $categorie): bool => (int) $categorie['id'] === $categorieId)) {
                $erreurs['categorie_id'] = 'La catégorie choisie n’est pas disponible.';
            }
        }
        if (($entree['consentement'] ?? null) !== '1') {
            $erreurs['consentement'] = 'Votre accord est nécessaire pour traiter votre demande.';
        }
        $donnees['consentement'] = ($entree['consentement'] ?? null) === '1' ? '1' : '';

        return [$donnees, $erreurs];
    }

    private function chargerPage(string $recherche, ?int $categorieId, array $valeurs, array $erreurs): array
    {
        $depot = new ContactRepository(Database::connexion());
        if (!isset($_SESSION['contact_nonce']) || !is_string($_SESSION['contact_nonce'])) {
            $_SESSION['contact_nonce'] = bin2hex(random_bytes(32));
            $_SESSION['contact_started_at'] = time();
        }
        $flash = $_SESSION['contact_flash'] ?? null;
        unset($_SESSION['contact_flash']);
        $donneesPage = [
            'coordonnees' => $depot->chargerCoordonnees(),
            'categoriesDemandes' => $depot->chargerCategoriesDemandes(),
            'categoriesFaq' => $depot->chargerCategoriesFaq(),
            'faq' => $depot->rechercherFaq($recherche, $categorieId),
            'rechercheFaq' => $recherche,
            'categorieFaqId' => $categorieId,
            'valeurs' => $valeurs,
            'erreurs' => $erreurs,
            'flashContact' => $flash,
            'jetonCsrf' => JetonCsrf::obtenir(),
            'nonceContact' => $_SESSION['contact_nonce'],
            'titre' => 'Contact et assistance | La Pharmacie Verte',
            'description' => 'Coordonnées officielles, foire aux questions et formulaire de contact de La Pharmacie Verte.',
        ];
        if (isset($_SESSION['contact_started_at']) && !is_int($_SESSION['contact_started_at'])) {
            $_SESSION['contact_started_at'] = time();
        }
        return $donneesPage;
    }

    private function afficher(array $donneesPage): void
    {
        $connexion = Database::connexion();
        $contexte = ContextePublic::charger($connexion, (string) ($donneesPage['rechercheFaq'] ?? ''));
        extract($contexte, EXTR_SKIP);
        extract($donneesPage, EXTR_SKIP);
        $pageCourante = 'contact';
        $feuillesStyle = ['contact.css', 'pages-editoriales.css'];
        $inclureAccueilJs = false;
        $inclureScenesThree = false;
        $inclureSanteNaturelleJs = false;
        $inclureContactJs = false;
        $schemaOrg = null;
        $latitude = $this->coordonneesCarte($coordonnees['contact.latitude'] ?? '', 90);
        $longitude = $this->coordonneesCarte($coordonnees['contact.longitude'] ?? '', 180);
        $mapEmbedUrl = $latitude !== null && $longitude !== null
            ? 'https://www.google.com/maps?q=' . rawurlencode($latitude . ',' . $longitude) . '&output=embed'
            : null;
        $reseaux = $this->reseauxSociaux($coordonnees);

        ob_start();
        require dirname(__DIR__, 3) . '/resources/views/public/contact.php';
        $contenu = (string) ob_get_clean();
        require dirname(__DIR__, 3) . '/resources/views/layouts/public.php';
    }

    private function parametreTexte(string $nom, int $maximum): string
    {
        $valeur = $_GET[$nom] ?? '';
        if (!is_string($valeur)) {
            throw new ErreurApplication('Un filtre demandé est invalide.', 422);
        }
        $valeur = trim($valeur);
        if (!$this->longueurValide($valeur, 0, $maximum)) {
            throw new ErreurApplication('Un filtre demandé est invalide.', 422);
        }
        return $valeur;
    }

    private function parametreCategorie(): ?int
    {
        if (!isset($_GET['categorie']) || $_GET['categorie'] === '') {
            return null;
        }
        $id = filter_var($_GET['categorie'], FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            throw new ErreurApplication('La catégorie de FAQ demandée est invalide.', 422);
        }
        return $id;
    }

    private function coordonneesCarte(mixed $valeur, float $limite): ?string
    {
        if (!is_string($valeur) || trim($valeur) === '' || !is_numeric($valeur)) {
            return null;
        }
        $nombre = (float) $valeur;
        if (!is_finite($nombre) || abs($nombre) > $limite) {
            return null;
        }
        return rtrim(rtrim(number_format($nombre, 7, '.', ''), '0'), '.');
    }

    private function reseauxSociaux(array $coordonnees): array
    {
        $hotesAutorises = [
            'facebook' => ['facebook.com', 'www.facebook.com'],
            'instagram' => ['instagram.com', 'www.instagram.com'],
            'tiktok' => ['tiktok.com', 'www.tiktok.com'],
            'youtube' => ['youtube.com', 'www.youtube.com', 'youtu.be'],
            'linkedin' => ['linkedin.com', 'www.linkedin.com'],
        ];
        $reseaux = [];
        foreach ($hotesAutorises as $reseau => $hotes) {
            $url = $coordonnees['contact.' . $reseau] ?? '';
            if (!is_string($url) || filter_var($url, FILTER_VALIDATE_URL) === false
                || strtolower((string) parse_url($url, PHP_URL_SCHEME)) !== 'https'
                || !in_array(strtolower((string) parse_url($url, PHP_URL_HOST)), $hotes, true)) {
                continue;
            }
            $reseaux[] = ['nom' => ucfirst($reseau), 'url' => $url];
        }
        return $reseaux;
    }

    private function longueurValide(string $texte, int $minimum, int $maximum): bool
    {
        $longueur = preg_match_all('/./us', $texte);
        return $longueur !== false && $longueur >= $minimum && $longueur <= $maximum;
    }

    private function contientControle(string $texte, bool $multiligne = false): bool
    {
        return preg_match($multiligne ? '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/' : '/[\x00-\x1F\x7F]/', $texte) === 1;
    }
}
