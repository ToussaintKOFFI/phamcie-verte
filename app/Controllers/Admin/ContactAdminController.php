<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Exceptions\ErreurApplication;
use App\Helpers\AdminAccess;
use App\Helpers\Html;
use App\Helpers\JetonCsrf;
use App\Services\AdministrationAffichage;
use App\Repositories\ClientRepository;
use App\Repositories\ContactRepository;
use App\Services\ContactNotificationService;
use PDO;
use RuntimeException;

final class ContactAdminController
{
    private const STATUTS = ['nouveau', 'en_cours', 'en_attente', 'resolu', 'ferme'];
    private const PRIORITES = ['basse', 'normale', 'haute', 'urgente'];
    private const PERMISSION_CONSULTER = 'contact.demandes.consulter';
    private const PERMISSION_GERER = 'contact.demandes.gerer';
    private const PERMISSION_FAQ = 'contact.faq.gerer';
    private const PERMISSION_COORDONNEES = 'contact.coordonnees.gerer';

    public function index(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION_CONSULTER, self::PERMISSION_GERER]);
        $recherche = $this->parametreTexte($_GET['q'] ?? '', 100, 'recherche');
        $statut = $this->parametreTexte($_GET['statut'] ?? '', 20, 'statut');
        if ($statut !== '' && !in_array($statut, self::STATUTS, true)) {
            throw new ErreurApplication('Le statut de recherche est invalide.', 422);
        }
        $depot = new ContactRepository($connexion);
        $demandes = $depot->rechercherDemandes($recherche, $statut);
        $statistiques = $connexion->query(
            'SELECT statut, COUNT(*) AS nombre FROM demandes_contact GROUP BY statut'
        )->fetchAll();
        $peutGerer = $this->aPermission($connexion, $utilisateurId, self::PERMISSION_GERER);
        $this->afficher('demandes', compact(
            'utilisateurId',
            'demandes',
            'recherche',
            'statut',
            'statistiques',
            'peutGerer'
        ));
    }

    public function demande(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION_CONSULTER, self::PERMISSION_GERER]);
        $id = $this->entier($_GET['id'] ?? null, 'demande');
        $depot = new ContactRepository($connexion);
        $demande = $depot->trouverDemande($id);
        if ($demande === null) {
            throw new ErreurApplication('Demande de contact introuvable.', 404);
        }
        $peutGerer = $this->aPermission($connexion, $utilisateurId, self::PERMISSION_GERER);
        $agents = $peutGerer ? $depot->chargerAgents() : [];
        $this->afficher('demande', compact('utilisateurId', 'demande', 'peutGerer', 'agents'));
    }

    public function traiterDemande(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION_GERER]);
        $this->verifierPost();
        $id = $this->entier($_POST['id'] ?? null, 'demande');
        $depot = new ContactRepository($connexion);
        if ($depot->trouverDemande($id) === null) {
            throw new ErreurApplication('Demande de contact introuvable.', 404);
        }
        $statut = $_POST['statut'] ?? '';
        $priorite = $_POST['priorite'] ?? '';
        if (!is_string($statut) || !in_array($statut, self::STATUTS, true)) {
            throw new ErreurApplication('Le statut demandé est invalide.', 422);
        }
        if (!is_string($priorite) || !in_array($priorite, self::PRIORITES, true)) {
            throw new ErreurApplication('La priorité demandée est invalide.', 422);
        }
        $responsableId = $this->identifiantOptionnel($_POST['responsable_id'] ?? '');
        if ($responsableId !== null) {
            $agents = array_column($depot->chargerAgents(), null, 'id');
            if (!isset($agents[$responsableId])) {
                throw new ErreurApplication('Le responsable sélectionné n’est pas un agent actif.', 422);
            }
        }
        $depot->modifierDemande($id, $utilisateurId, $statut, $priorite, $responsableId);
        $this->journaliser($connexion, $utilisateurId, 'demande_contact_modifiee', 'Paramètres de demande modifiés.');
        $_SESSION['message_contact_admin'] = 'La demande a été mise à jour.';
        $this->rediriger('/admin/contact/demande?id=' . $id);
    }

    public function repondreDemande(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION_GERER]);
        $this->verifierPost();
        $id = $this->entier($_POST['id'] ?? null, 'demande');
        $message = $this->texteMultiligneObligatoire($_POST['message'] ?? null, 5000, 'réponse');
        $depot = new ContactRepository($connexion);
        $agent = $this->nomUtilisateur($connexion, $utilisateurId);
        $destinataire = $depot->ajouterReponse($id, $utilisateurId, $agent, $message);
        $this->journaliser($connexion, $utilisateurId, 'reponse_contact_enregistree', 'Réponse enregistrée pour ' . $destinataire['reference'] . '.');
        try {
            $envoyee = (new ContactNotificationService($connexion))->notifierReponse(
                $destinataire['email'],
                $destinataire['reference'],
                $destinataire['prenom'],
                $message
            );
            $_SESSION['message_contact_admin'] = $envoyee
                ? 'La réponse a été enregistrée et mise en file pour envoi par courriel.'
                : 'La réponse est enregistrée, mais le courriel n’a pas pu être mis en file.';
        } catch (RuntimeException) {
            error_log('Contact reply email could not be queued for ticket ' . $destinataire['reference']);
            $_SESSION['message_contact_admin'] = 'La réponse est enregistrée, mais sa notification par courriel a échoué.';
        }
        $this->rediriger('/admin/contact/demande?id=' . $id);
    }

    public function faq(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION_FAQ]);
        $depot = new ContactRepository($connexion);
        $categoriesFaq = $depot->chargerCategoriesFaq(true);
        $questions = $depot->rechercherFaqAdmin();
        $faqModification = null;
        $categorieModification = null;
        $faqId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if ($faqId !== false && $faqId !== null) {
            $faqModification = $depot->trouverFaqAdmin($faqId);
            if ($faqModification === null) {
                throw new ErreurApplication('Question fréquente introuvable.', 404);
            }
        }
        $categorieId = filter_var($_GET['categorie_id'] ?? null, FILTER_VALIDATE_INT);
        if ($categorieId !== false && $categorieId !== null) {
            foreach ($categoriesFaq as $categorie) {
                if ((int) $categorie['id'] === $categorieId) {
                    $categorieModification = $categorie;
                    break;
                }
            }
            if ($categorieModification === null) {
                throw new ErreurApplication('Catégorie de FAQ introuvable.', 404);
            }
        }
        $this->afficher('faq', compact(
            'utilisateurId',
            'categoriesFaq',
            'questions',
            'faqModification',
            'categorieModification'
        ));
    }

    public function enregistrerFaq(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION_FAQ]);
        $this->verifierPost();
        $depot = new ContactRepository($connexion);
        $id = $this->identifiantOptionnel($_POST['id'] ?? '');
        if ($id !== null && $depot->trouverFaqAdmin($id) === null) {
            throw new ErreurApplication('Question fréquente introuvable.', 404);
        }
        $categorieId = $this->entier($_POST['categorie_id'] ?? null, 'catégorie');
        $categorie = $connexion->prepare('SELECT statut FROM categories_faq WHERE id = :id');
        $categorie->execute(['id' => $categorieId]);
        $categorieStatut = $categorie->fetchColumn();
        if ($categorieStatut === false) {
            throw new ErreurApplication('Catégorie de FAQ introuvable.', 404);
        }
        $question = $this->texteObligatoire($_POST['question'] ?? null, 500, 'question');
        $reponse = $this->texteMultiligneObligatoire($_POST['reponse'] ?? null, 10000, 'réponse');
        $statut = $_POST['statut'] ?? 'brouillon';
        if (!is_string($statut) || !in_array($statut, ['brouillon', 'publie'], true)) {
            throw new ErreurApplication('Le statut éditorial est invalide.', 422);
        }
        if ($statut === 'publie' && (int) $categorieStatut !== 1) {
            throw new ErreurApplication('Activez la catégorie avant de publier cette réponse.', 409);
        }
        $ordre = $this->entier($_POST['ordre'] ?? '0', 'ordre', 0, 100000);
        $faqId = $depot->enregistrerFaq($id, $categorieId, $question, $reponse, $statut, $ordre, $utilisateurId);
        $this->journaliser($connexion, $utilisateurId, 'faq_enregistree', 'Contenu de FAQ modifié.');
        $_SESSION['message_contact_admin'] = 'La question fréquente a été enregistrée.';
        $this->rediriger('/admin/contact/faq?id=' . $faqId);
    }

    public function enregistrerCategorieFaq(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION_FAQ]);
        $this->verifierPost();
        $depot = new ContactRepository($connexion);
        $id = $this->identifiantOptionnel($_POST['id'] ?? '');
        $nom = $this->texteObligatoire($_POST['nom'] ?? null, 120, 'catégorie');
        $slug = $this->slugifier($nom, 140);
        if (!$depot->verifierSlugCategorieFaq($slug, $id)) {
            throw new ErreurApplication('Une catégorie FAQ utilise déjà ce nom.', 409);
        }
        $ordre = $this->entier($_POST['ordre'] ?? '0', 'ordre', 0, 100000);
        $statutSaisi = $_POST['statut'] ?? '0';
        if (!in_array($statutSaisi, ['0', '1'], true)) {
            throw new ErreurApplication('Le statut de catégorie est invalide.', 422);
        }
        $depot->enregistrerCategorieFaq($id, $nom, $slug, $ordre, (int) $statutSaisi);
        $this->journaliser($connexion, $utilisateurId, 'categorie_faq_enregistree', 'Catégorie de FAQ modifiée.');
        $_SESSION['message_contact_admin'] = 'La catégorie de FAQ a été enregistrée.';
        $this->rediriger('/admin/contact/faq');
    }

    public function coordonnees(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION_COORDONNEES]);
        $coordonnees = (new ContactRepository($connexion))->chargerCoordonnees();
        $this->afficher('coordonnees', compact('utilisateurId', 'coordonnees'));
    }

    public function enregistrerCoordonnees(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION_COORDONNEES]);
        $this->verifierPost();
        $champsTexte = [
            'adresse' => ['Adresse physique', 400],
            'ville' => ['Ville', 120],
            'telephone' => ['Téléphone principal', 30],
            'telephone_secondaire' => ['Téléphone secondaire', 30],
            'email' => ['Adresse e-mail', 254],
            'whatsapp' => ['WhatsApp', 30],
            'horaires' => ['Horaires', 1000],
        ];
        $donnees = [];
        foreach ($champsTexte as $cle => [$libelle, $maximum]) {
            $donnees[$cle] = $cle === 'horaires'
                ? ($this->texteMultiligneOptionnel($_POST[$cle] ?? '', $maximum, $libelle) ?? '')
                : ($this->texteOptionnel($_POST[$cle] ?? '', $maximum, $libelle) ?? '');
        }
        if ($donnees['email'] !== '' && filter_var($donnees['email'], FILTER_VALIDATE_EMAIL) === false) {
            throw new ErreurApplication('L’adresse e-mail publique est invalide.', 422);
        }
        foreach (['telephone', 'telephone_secondaire', 'whatsapp'] as $champ) {
            if ($donnees[$champ] !== '' && !preg_match('/^\+?[0-9\s().-]{7,30}$/', $donnees[$champ])) {
                throw new ErreurApplication('Le numéro « ' . $champ . ' » est invalide.', 422);
            }
        }
        $latitude = $this->texteOptionnel($_POST['latitude'] ?? '', 20, 'latitude') ?? '';
        $longitude = $this->texteOptionnel($_POST['longitude'] ?? '', 20, 'longitude') ?? '';
        if (($latitude === '') !== ($longitude === '')) {
            throw new ErreurApplication('Renseignez les deux coordonnées géographiques ou laissez-les vides.', 422);
        }
        if ($latitude !== '' && (!is_numeric($latitude) || !is_numeric($longitude)
            || abs((float) $latitude) > 90 || abs((float) $longitude) > 180)) {
            throw new ErreurApplication('Les coordonnées géographiques sont invalides.', 422);
        }
        $donnees['latitude'] = $latitude === '' ? '' : (string) (float) $latitude;
        $donnees['longitude'] = $longitude === '' ? '' : (string) (float) $longitude;
        foreach (['facebook', 'instagram', 'tiktok', 'youtube', 'linkedin'] as $reseau) {
            $url = $this->texteOptionnel($_POST[$reseau] ?? '', 500, $reseau) ?? '';
            if ($url !== '' && !$this->urlReseauValide($reseau, $url)) {
                throw new ErreurApplication('Le lien du réseau « ' . $reseau . ' » doit être une URL HTTPS officielle.', 422);
            }
            $donnees[$reseau] = $url;
        }
        (new ContactRepository($connexion))->enregistrerCoordonnees($donnees, $utilisateurId);
        $this->journaliser($connexion, $utilisateurId, 'coordonnees_contact_modifiees', 'Coordonnées publiques mises à jour.');
        $_SESSION['message_contact_admin'] = 'Les coordonnées publiques ont été enregistrées.';
        $this->rediriger('/admin/contact/coordonnees');
    }

    private function afficher(string $vue, array $variables): void
    {
        $variables['messageAdmin'] = $_SESSION['message_contact_admin'] ?? '';
        unset($_SESSION['message_contact_admin']);
        AdministrationAffichage::rendre(
            Database::connexion(),
            (int) ($variables['utilisateurId'] ?? 0),
            'contact/' . $vue,
            $variables,
            'Contact et assistance',
            'Service client',
            ['admin-contact.css']
        );
    }

    private function verifierPost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
            throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 403);
        }
    }

    private function entier(mixed $valeur, string $champ, int $minimum = 1, int $maximum = PHP_INT_MAX): int
    {
        $entier = filter_var($valeur, FILTER_VALIDATE_INT);
        if ($entier === false || $entier < $minimum || $entier > $maximum) {
            throw new ErreurApplication('Le champ « ' . $champ . ' » est invalide.', 422);
        }
        return $entier;
    }

    private function identifiantOptionnel(mixed $valeur): ?int
    {
        if ($valeur === '' || $valeur === null) {
            return null;
        }
        return $this->entier($valeur, 'identifiant');
    }

    private function texteObligatoire(mixed $valeur, int $maximum, string $champ): string
    {
        $texte = $this->texteOptionnel($valeur, $maximum, $champ);
        if ($texte === null) {
            throw new ErreurApplication('Le champ « ' . $champ . ' » est obligatoire.', 422);
        }
        return $texte;
    }

    private function texteMultiligneObligatoire(mixed $valeur, int $maximum, string $champ): string
    {
        $texte = $this->texteMultiligneOptionnel($valeur, $maximum, $champ);
        if ($texte === null) {
            throw new ErreurApplication('Le champ « ' . $champ . ' » est obligatoire.', 422);
        }
        return $texte;
    }

    private function texteMultiligneOptionnel(mixed $valeur, int $maximum, string $champ): ?string
    {
        if (!is_string($valeur)) {
            throw new ErreurApplication('Le champ « ' . $champ . ' » est invalide.', 422);
        }
        $texte = trim(str_replace(["\r\n", "\r"], "\n", $valeur));
        $longueur = preg_match_all('/./us', $texte);
        if ($longueur === false || $longueur > $maximum || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $texte) === 1) {
            throw new ErreurApplication('Le champ « ' . $champ . ' » est invalide.', 422);
        }
        return $texte === '' ? null : $texte;
    }

    private function texteOptionnel(mixed $valeur, int $maximum, string $champ): ?string
    {
        if (!is_string($valeur)) {
            throw new ErreurApplication('Le champ « ' . $champ . ' » est invalide.', 422);
        }
        $texte = trim($valeur);
        $longueur = preg_match_all('/./us', $texte);
        if ($longueur === false || $longueur > $maximum || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $texte) === 1) {
            throw new ErreurApplication('Le champ « ' . $champ . ' » est invalide.', 422);
        }
        return $texte === '' ? null : $texte;
    }

    private function parametreTexte(mixed $valeur, int $maximum, string $champ): string
    {
        if (!is_string($valeur)) {
            throw new ErreurApplication('Le champ « ' . $champ . ' » est invalide.', 422);
        }
        $texte = trim($valeur);
        $longueur = preg_match_all('/./us', $texte);
        if ($longueur === false || $longueur > $maximum) {
            throw new ErreurApplication('Le champ « ' . $champ . ' » est invalide.', 422);
        }
        return $texte;
    }

    private function slugifier(string $texte, int $maximum): string
    {
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texte);
        $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $ascii === false ? $texte : $ascii), '-'));
        if ($slug === '') {
            throw new ErreurApplication('Le nom ne permet pas de créer une adresse valide.', 422);
        }
        return substr($slug, 0, $maximum);
    }

    private function urlReseauValide(string $reseau, string $url): bool
    {
        $hotes = [
            'facebook' => ['facebook.com', 'www.facebook.com'],
            'instagram' => ['instagram.com', 'www.instagram.com'],
            'tiktok' => ['tiktok.com', 'www.tiktok.com'],
            'youtube' => ['youtube.com', 'www.youtube.com', 'youtu.be'],
            'linkedin' => ['linkedin.com', 'www.linkedin.com'],
        ];
        return filter_var($url, FILTER_VALIDATE_URL) !== false
            && strtolower((string) parse_url($url, PHP_URL_SCHEME)) === 'https'
            && in_array(strtolower((string) parse_url($url, PHP_URL_HOST)), $hotes[$reseau] ?? [], true);
    }

    private function nomUtilisateur(PDO $connexion, int $utilisateurId): string
    {
        $requete = $connexion->prepare('SELECT prenom, nom FROM utilisateurs WHERE id = :id AND statut = \'actif\'');
        $requete->execute(['id' => $utilisateurId]);
        $utilisateur = $requete->fetch();
        if (!$utilisateur) {
            throw new ErreurApplication('Compte administrateur introuvable.', 403);
        }
        return trim($utilisateur['prenom'] . ' ' . $utilisateur['nom']);
    }

    private function aPermission(PDO $connexion, int $utilisateurId, string $permission): bool
    {
        $requete = $connexion->prepare(
            'SELECT COUNT(*) FROM utilisateur_roles ur
             INNER JOIN role_permissions rp ON rp.role_id = ur.role_id
             INNER JOIN permissions p ON p.id = rp.permission_id
             WHERE ur.utilisateur_id = :utilisateur AND p.nom = :permission'
        );
        $requete->execute(['utilisateur' => $utilisateurId, 'permission' => $permission]);
        return (int) $requete->fetchColumn() > 0;
    }

    private function journaliser(PDO $connexion, int $utilisateurId, string $action, string $description): void
    {
        $requete = $connexion->prepare(
            "INSERT INTO journaux_activites
             (utilisateur_id, action, module, description, adresse_ip, navigateur)
             VALUES (:utilisateur, :action, 'contact_assistance', :description, :ip, :navigateur)"
        );
        $requete->execute([
            'utilisateur' => $utilisateurId,
            'action' => $action,
            'description' => $description,
            'ip' => ClientRepository::adresseIp(),
            'navigateur' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 1000),
        ]);
    }

    private function rediriger(string $chemin): never
    {
        header('Location: ' . Html::url($chemin), true, 303);
        exit;
    }
}
