<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Core\Database;
use App\Helpers\ContextePublic;
use App\Helpers\Html;
use App\Helpers\JetonCsrf;
use App\Repositories\AccueilRepository;
use App\Repositories\NewsletterRepository;

final class AccueilController
{
    public function index(): void
    {
        $connexion = Database::connexion();
        $depotAccueil = new AccueilRepository($connexion);
        $donnees = $depotAccueil->chargerContenu();
        $termeRecherche = $this->termeRecherche();
        $resultatsRecherche = $termeRecherche === '' ? [] : $depotAccueil->rechercher($termeRecherche);
        $titre = $termeRecherche === ''
            ? 'La Pharmacie Verte | Santé naturelle et bien-être'
            : 'Recherche : ' . $termeRecherche . ' | La Pharmacie Verte';
        $description = 'Découvrez nos produits naturels, nos formations et les ressources de La Pharmacie Verte.';
        $jetonCsrf = JetonCsrf::obtenir();
        $lienBanniere = $this->lienBanniere($donnees['banniere']['lien_bouton'] ?? null);
        $lienPromotion = $this->lienBanniere($donnees['banniere_promo']['lien_bouton'] ?? null);
        $parametres = $donnees['parametres'];
        $lienCarte = !empty($parametres['contact.maps_url'])
            ? $this->lienBanniere($parametres['contact.maps_url'])
            : '';
        $logo = !empty($parametres['site.logo_url'])
            ? $this->lienBanniere($parametres['site.logo_url'])
            : '';
        $telephone = $parametres['contact.telephone'] ?? '';
        $telephoneLien = preg_replace('/[^0-9+]/', '', $telephone);
        $emailContact = filter_var($parametres['contact.email'] ?? '', FILTER_VALIDATE_EMAIL) ?: '';
        $whatsappNumero = preg_replace('/\D+/', '', $parametres['contact.whatsapp'] ?? '');
        $lienWhatsApp = strlen($whatsappNumero) >= 8
            ? 'https://wa.me/' . $whatsappNumero
            : '';
        $utilisateurId = $this->utilisateurConnecteId();
        $identifiantInvite = $this->identifiantInvite();
        $nombreArticlesPanier = ContextePublic::compterArticlesPanier(
            $connexion,
            $utilisateurId,
            $identifiantInvite
        );
        $adresseSite = rtrim((string) ($_ENV['APP_URL'] ?? ''), '/');
        $donneesStructurees = [
            '@context' => 'https://schema.org',
            '@type' => 'Pharmacy',
            'name' => 'La Pharmacie Verte',
        ];
        if ($adresseSite !== '') {
            $donneesStructurees['url'] = $adresseSite;
        }
        if ($telephone !== '') {
            $donneesStructurees['telephone'] = $telephone;
        }
        if (!empty($parametres['contact.adresse'])) {
            $donneesStructurees['address'] = [
                '@type' => 'PostalAddress',
                'streetAddress' => $parametres['contact.adresse'],
                'addressLocality' => $parametres['contact.ville'] ?? '',
            ];
        }
        $schemaOrg = json_encode($donneesStructurees, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        $messageNewsletter = $_SESSION['message_newsletter'] ?? null;
        unset($_SESSION['message_newsletter']);
        $inclureAccueilJs = true;
        $inclureScenesThree = true;
        $feuillesStyle = ['immersive.css'];

        ob_start();
        require dirname(__DIR__, 3) . '/resources/views/public/accueil.php';
        $contenu = (string) ob_get_clean();
        require dirname(__DIR__, 3) . '/resources/views/layouts/public.php';
    }

    public function inscrireNewsletter(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
            $_SESSION['message_newsletter'] = [
                'type' => 'erreur',
                'texte' => 'Le formulaire a expiré. Veuillez réessayer.',
            ];
            $this->redirigerAccueil();
        }

        if (!empty($_POST['site_web'])) {
            $_SESSION['message_newsletter'] = [
                'type' => 'succes',
                'texte' => 'Votre inscription à la newsletter est prise en compte.',
            ];
            $this->redirigerAccueil();
        }

        $derniereSoumission = (int) ($_SESSION['newsletter_derniere_soumission'] ?? 0);
        if ($derniereSoumission > 0 && time() - $derniereSoumission < 8) {
            $_SESSION['message_newsletter'] = [
                'type' => 'erreur',
                'texte' => 'Veuillez patienter avant de réessayer.',
            ];
            $this->redirigerAccueil();
        }

        $emailSaisi = $_POST['email'] ?? null;
        $email = is_string($emailSaisi)
            ? filter_var(trim($emailSaisi), FILTER_VALIDATE_EMAIL)
            : false;
        if ($email === false) {
            $_SESSION['message_newsletter'] = [
                'type' => 'erreur',
                'texte' => 'Veuillez saisir une adresse courriel valide.',
            ];
            $this->redirigerAccueil();
        }

        $_SESSION['newsletter_derniere_soumission'] = time();
        (new NewsletterRepository(Database::connexion()))->inscrire($email);
        $_SESSION['message_newsletter'] = [
            'type' => 'succes',
            'texte' => 'Votre inscription à la newsletter est prise en compte.',
        ];
        $this->redirigerAccueil();
    }

    private function termeRecherche(): string
    {
        $terme = $_GET['q'] ?? '';
        if (!is_string($terme)) {
            return '';
        }

        $terme = trim($terme);

        return function_exists('mb_substr')
            ? mb_substr($terme, 0, 100, 'UTF-8')
            : substr($terme, 0, 100);
    }

    private function utilisateurConnecteId(): ?int
    {
        $identifiant = filter_var($_SESSION['utilisateur_id'] ?? null, FILTER_VALIDATE_INT);

        return $identifiant !== false && $identifiant > 0 ? $identifiant : null;
    }

    private function identifiantInvite(): string
    {
        if (!isset($_SESSION['identifiant_invite']) || !is_string($_SESSION['identifiant_invite'])) {
            $_SESSION['identifiant_invite'] = bin2hex(random_bytes(24));
        }

        return $_SESSION['identifiant_invite'];
    }

    private function redirigerAccueil(): never
    {
        header('Location: ' . Html::url('/#newsletter'), true, 303);
        exit;
    }

    private function lienBanniere(mixed $lien): string
    {
        if (!is_string($lien) || $lien === '' || str_contains($lien, '\\')) {
            return '#boutique';
        }

        if (str_starts_with($lien, '/') && !str_starts_with($lien, '//')) {
            return $lien;
        }

        $schema = parse_url($lien, PHP_URL_SCHEME);
        $hote = parse_url($lien, PHP_URL_HOST);
        if (filter_var($lien, FILTER_VALIDATE_URL) && in_array(strtolower((string) $schema), ['http', 'https'], true) && $hote !== null) {
            return $lien;
        }

        return '#boutique';
    }
}
