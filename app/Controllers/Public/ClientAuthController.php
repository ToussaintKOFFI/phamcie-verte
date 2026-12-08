<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Core\Database;
use App\Exceptions\ErreurApplication;
use App\Helpers\ContextePublic;
use App\Helpers\Html;
use App\Helpers\JetonCsrf;
use App\Helpers\AdminAccess;
use App\Repositories\BibliothequeRepository;
use App\Repositories\ClientRepository;
use App\Repositories\GoogleOAuthRepository;
use App\Services\AuthentificationService;
use App\Services\EmailPreferenceService;
use App\Services\EmailQueueService;
use App\Services\EmailTrackingService;
use App\Services\EmailVerificationService;
use App\Services\PhotoProfilService;
use App\Services\ReinitialisationMotDePasseService;

final class ClientAuthController
{
    public function index(): void
    {
        $utilisateurId = $this->utilisateurConnecteId();
        if ($utilisateurId === null) {
            header('Location: ' . Html::url('/client/connexion'), true, 303);
            return;
        }

        $connexion = Database::connexion();
        $depot = new ClientRepository($connexion);
        $profil = $depot->trouverProfil($utilisateurId);
        if ($profil === null) {
            $this->deconnecterSession();
            header('Location: ' . Html::url('/client/connexion'), true, 303);
            return;
        }
        $preferencesEmail = (new EmailPreferenceService($connexion))->charger($utilisateurId, (string) $profil['email']);
        $depotGoogle = new GoogleOAuthRepository($connexion);
        $googleAssociation = $depotGoogle->trouverAssociation($utilisateurId);
        $motDePasseConfigure = $depotGoogle->motDePasseConfigure($utilisateurId);
        $commandes = $depot->chargerCommandes($utilisateurId);
        $livres = (new BibliothequeRepository($connexion))->livresAccessibles($utilisateurId);
        $rendezVous = $connexion->prepare(
            'SELECT evenement.titre, evenement.slug, evenement.lieu, evenement.date_debut,
                    inscription.statut AS statut_inscription, inscription.created_at
             FROM inscriptions_evenements inscription
             INNER JOIN evenements evenement ON evenement.id = inscription.evenement_id
             WHERE inscription.utilisateur_id = :id
             ORDER BY evenement.date_debut ASC
             LIMIT 50'
        );
        $rendezVous->execute(['id' => $utilisateurId]);
        $avis = $connexion->prepare(
            'SELECT produit.nom AS produit_nom, avis.note, avis.commentaire, avis.statut, avis.created_at
             FROM avis_produits avis
             INNER JOIN produits produit ON produit.id = avis.produit_id
             WHERE avis.utilisateur_id = :id
             ORDER BY avis.created_at DESC
             LIMIT 50'
        );
        $avis->execute(['id' => $utilisateurId]);
        $formationsInscrites = $connexion->prepare(
            'SELECT formation.titre, inscription.statut, inscription.date_inscription,
                    formation.slug, session.date_debut
             FROM inscriptions_formations inscription
             INNER JOIN formations formation ON formation.id = inscription.formation_id
             LEFT JOIN sessions_formation session ON session.id = inscription.session_id
             WHERE inscription.utilisateur_id = :id
             ORDER BY inscription.date_inscription DESC'
        );
        $formationsInscrites->execute(['id' => $utilisateurId]);
        $abonnements = $connexion->prepare(
            'SELECT formule.nom AS formule_nom, abonnement.date_debut, abonnement.date_fin, abonnement.statut
             FROM abonnements abonnement
             INNER JOIN formules_abonnement formule ON formule.id = abonnement.formule_id
             WHERE abonnement.utilisateur_id = :id
             ORDER BY abonnement.created_at DESC'
        );
        $abonnements->execute(['id' => $utilisateurId]);
        $attestations = $connexion->prepare(
            'SELECT attestation.numero_attestation, attestation.date_delivrance, attestation.statut,
                    formation.titre AS formation_titre
             FROM attestations attestation
             INNER JOIN inscriptions_formations inscription ON inscription.id = attestation.inscription_id
             INNER JOIN formations formation ON formation.id = inscription.formation_id
             WHERE inscription.utilisateur_id = :id
             ORDER BY attestation.date_delivrance DESC'
        );
        $attestations->execute(['id' => $utilisateurId]);
        $reclamations = $connexion->prepare(
            'SELECT sujet, statut, created_at
             FROM reclamations
             WHERE utilisateur_id = :id
             ORDER BY created_at DESC
             LIMIT 50'
        );
        $reclamations->execute(['id' => $utilisateurId]);
        $fidelite = $connexion->prepare(
            'SELECT solde_points FROM comptes_fidelite WHERE utilisateur_id = :id'
        );
        $fidelite->execute(['id' => $utilisateurId]);
        $this->afficher('tableau-de-bord', $connexion, [
            'profil' => $profil,
            'commandes' => $commandes,
            'livres' => $livres,
            'rendezVous' => $rendezVous->fetchAll(),
            'avisClient' => $avis->fetchAll(),
            'formationsInscrites' => $formationsInscrites->fetchAll(),
            'attestations' => $attestations->fetchAll(),
            'abonnementsClient' => $abonnements->fetchAll(),
            'reclamations' => $reclamations->fetchAll(),
            'pointsFidelite' => (int) ($fidelite->fetchColumn() ?: 0),
            'preferencesEmail' => $preferencesEmail,
            'googleAssociation' => $googleAssociation,
            'motDePasseConfigure' => $motDePasseConfigure,
            'jetonCsrf' => JetonCsrf::obtenir(),
            'erreurFormulaire' => '',
            'messageFormulaire' => '',
        ]);
    }

    public function connexion(): void
    {
        $this->traiterConnexion(false);
    }

    public function connexionAdministrateur(): void
    {
        $this->traiterConnexion(true);
    }

    public function motDePasseOublie(): void
    {
        header('Cache-Control: no-store, private');
        header('Referrer-Policy: no-referrer');
        $connexion = Database::connexion();
        $messageFormulaire = '';
        $erreurFormulaire = '';
        $courrielReinitialisation = '';
        $afficherCodeOtp = ($_GET['verifier'] ?? '') === '1';

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            if (!JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
                throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 419);
            }

            $courriel = $this->courriel($_POST['email'] ?? null);
            $courrielReinitialisation = $courriel ?? '';
            if ($courriel !== null) {
                (new ReinitialisationMotDePasseService($connexion))->demander($courriel);
                $afficherCodeOtp = true;
                $messageFormulaire = 'Si un compte actif correspond à cette adresse, un code à 6 chiffres sera envoyé. Il expire après 10 minutes.';
            } else {
                $erreurFormulaire = 'Saisissez une adresse courriel valide.';
            }
        }

        $this->afficher('mot-de-passe-oublie', $connexion, [
            'profil' => null,
            'commandes' => [],
            'jetonCsrf' => JetonCsrf::obtenir(),
            'erreurFormulaire' => $erreurFormulaire,
            'messageFormulaire' => $messageFormulaire,
            'afficherCodeOtp' => $afficherCodeOtp,
            'emailReinitialisation' => $courrielReinitialisation,
        ]);
    }

    public function verifierCodeOtp(): void
    {
        header('Cache-Control: no-store, private');
        header('Referrer-Policy: no-referrer');
        $connexion = Database::connexion();
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
            || !JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
            throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 419);
        }

        $emailPoste = $_POST['email'] ?? null;
        $emailReinitialisation = is_string($emailPoste) ? strtolower(trim($emailPoste)) : '';
        $courriel = $this->courriel($emailPoste);
        $codes = $_POST['code_otp'] ?? null;
        if (is_array($codes)) {
            $codeOtp = implode('', array_map(static fn ($chiffre): string => is_string($chiffre) ? $chiffre : '', $codes));
        } else {
            $codeOtp = is_string($codes) ? $codes : '';
        }

        $erreurFormulaire = '';
        if ($courriel === null || !preg_match('/^[0-9]{6}$/D', $codeOtp)) {
            $erreurFormulaire = 'Saisissez l’adresse courriel et les 6 chiffres du code reçu.';
        } else {
            $utilisateurId = (new ReinitialisationMotDePasseService($connexion))->verifierCode($courriel, $codeOtp);
            if ($utilisateurId !== null) {
                $depot = new ClientRepository($connexion);
                if ($depot->trouverProfil($utilisateurId) !== null) {
                    $this->associerPanierInvite($connexion, $utilisateurId);
                    $depot->enregistrerTentative($courriel, ClientRepository::adresseIp(), true);
                    $depot->enregistrerConnexion($utilisateurId);
                    $depot->journaliser(
                        $utilisateurId,
                        'connexion_reussie',
                        'Connexion client après vérification d’un code OTP.'
                    );
                    if (session_status() === PHP_SESSION_ACTIVE) {
                        session_regenerate_id(true);
                    }
                    unset($_SESSION['otp_reinitialisation_client']);
                    $_SESSION['utilisateur_id'] = $utilisateurId;
                    $_SESSION['type_connexion'] = 'client';
                    $_SESSION['_jeton_csrf'] = bin2hex(random_bytes(32));
                    $destination = $this->destinationApresConnexion('/client');
                    header('Location: ' . Html::url($destination), true, 303);
                    return;
                }
            }
            $erreurFormulaire = 'Le code est invalide, expiré ou bloqué. Demandez un nouveau code.';
        }

        $this->afficher('mot-de-passe-oublie', $connexion, [
            'profil' => null,
            'commandes' => [],
            'jetonCsrf' => JetonCsrf::obtenir(),
            'erreurFormulaire' => $erreurFormulaire,
            'messageFormulaire' => '',
            'afficherCodeOtp' => true,
            'emailReinitialisation' => $emailReinitialisation,
        ]);
    }

    public function verifierEmail(): void
    {
        header('Cache-Control: no-store, private');
        header('Referrer-Policy: no-referrer');
        $jeton = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
            ? ($_POST['jeton'] ?? '')
            : ($_GET['jeton'] ?? '');
        $jeton = is_string($jeton) ? $jeton : '';
        $erreurFormulaire = '';
        $messageFormulaire = '';
        if (!preg_match('/^[a-f0-9]{64}$/', $jeton)) {
            $erreurFormulaire = 'Ce lien de vérification est invalide ou a expiré.';
            $jeton = '';
        } elseif (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
                throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 419);
            }
            if ((new EmailVerificationService(Database::connexion()))->verifier($jeton)) {
                $messageFormulaire = 'Votre adresse e-mail est maintenant vérifiée.';
                $jeton = '';
            } else {
                $erreurFormulaire = 'Ce lien de vérification est invalide ou a expiré.';
                $jeton = '';
            }
        }

        $this->afficher('verification-email', Database::connexion(), [
            'profil' => null,
            'commandes' => [],
            'jetonCsrf' => JetonCsrf::obtenir(),
            'erreurFormulaire' => $erreurFormulaire,
            'messageFormulaire' => $messageFormulaire,
            'jetonVerification' => $jeton,
        ]);
    }

    public function modifierPreferencesCommunication(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
            throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 419);
        }
        $utilisateurId = $this->utilisateurConnecteId();
        if ($utilisateurId === null) {
            throw new ErreurApplication('Veuillez vous connecter.', 403);
        }
        $connexion = Database::connexion();
        $profil = (new ClientRepository($connexion))->trouverProfil($utilisateurId);
        if ($profil === null) {
            throw new ErreurApplication('Compte client introuvable.', 404);
        }
        (new EmailPreferenceService($connexion))->enregistrer(
            $utilisateurId,
            (string) $profil['email'],
            is_array($_POST['preferences'] ?? null) ? $_POST['preferences'] : []
        );
        $_SESSION['message_client'] = 'Vos préférences de communication ont été enregistrées.';
        header('Location: ' . Html::url('/client#preferences-communication'), true, 303);
    }

    public function desabonnement(): void
    {
        header('Cache-Control: no-store, private');
        header('Referrer-Policy: no-referrer');
        $connexion = Database::connexion();
        $jeton = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
            ? ($_POST['jeton'] ?? '')
            : ($_GET['jeton'] ?? '');
        $jeton = is_string($jeton) ? $jeton : '';
        $suivi = new EmailTrackingService($connexion);
        $erreurFormulaire = '';
        $messageFormulaire = '';
        $preference = null;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
                throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 419);
            }
            if ($suivi->desabonner($jeton)) {
                $messageFormulaire = 'Votre désabonnement a été enregistré.';
                $jeton = '';
            } else {
                $erreurFormulaire = 'Ce lien de désabonnement est invalide ou a déjà été utilisé.';
                $jeton = '';
            }
        } else {
            $preference = $suivi->validerJetonDesabonnement($jeton);
            if ($preference === null) {
                $erreurFormulaire = 'Ce lien de désabonnement est invalide ou a expiré.';
                $jeton = '';
            }
        }
        $this->afficher('desabonnement-email', $connexion, [
            'profil' => null,
            'commandes' => [],
            'jetonCsrf' => JetonCsrf::obtenir(),
            'erreurFormulaire' => $erreurFormulaire,
            'messageFormulaire' => $messageFormulaire,
            'jetonDesabonnement' => $jeton,
            'preferenceDesabonnement' => $preference,
        ]);
    }

    private function traiterConnexion(bool $administrateur): void
    {
        $connexion = Database::connexion();
        $depot = new ClientRepository($connexion);
        if (!$administrateur && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET'
            && ($_GET['retour'] ?? '') === 'panier') {
            $_SESSION['retour_apres_auth'] = '/panier';
        }
        if (!$administrateur && ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
            $utilisateurId = $this->utilisateurConnecteId();
            if ($utilisateurId !== null) {
                if ($depot->trouverProfil($utilisateurId) === null) {
                    $this->deconnecterSession();
                } else {
                    header('Location: ' . Html::url($this->destinationApresConnexion('/client')), true, 303);
                    return;
                }
            }
        }
        if ($administrateur && ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
            $utilisateurId = $this->utilisateurConnecteId();
            if ($utilisateurId !== null) {
                if ($depot->trouverProfil($utilisateurId) === null) {
                    $this->deconnecterSession();
                } elseif (AdminAccess::estAdministrateur($connexion, $utilisateurId)) {
                    header('Location: ' . Html::url('/admin'), true, 303);
                    return;
                } else {
                    $destination = $this->destinationApresConnexion('/client');
                    header('Location: ' . Html::url($destination), true, 303);
                    return;
                }
            }
        }

        $erreurFormulaire = '';
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            if (!JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
                throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 419);
            }
            $courriel = $this->courriel($_POST['email'] ?? null);
            $motDePasse = $_POST['mot_de_passe'] ?? null;
            if ($courriel === null || !is_string($motDePasse) || $motDePasse === ''
                || ($administrateur && strlen($motDePasse) > 200)) {
                $erreurFormulaire = 'Adresse courriel ou mot de passe invalide.';
            } else {
                $adresseIp = ClientRepository::adresseIp();
                if ($depot->tentativesEchouees($courriel, $adresseIp) >= 8) {
                    $erreurFormulaire = 'Trop de tentatives. Réessayez dans quelques minutes.';
                    http_response_code(429);
                } else {
                    $resultat = (new AuthentificationService($connexion))->verifier(
                        $courriel,
                        $motDePasse,
                        $administrateur
                    );
                    $utilisateur = $resultat['utilisateur'];
                    $authentifie = $resultat['authentifie'];
                    $depot->enregistrerTentative($courriel, $adresseIp, $authentifie);
                    if ($authentifie) {
                        $utilisateurId = (int) $utilisateur['id'];
                        if (!$administrateur) {
                            $this->associerPanierInvite($connexion, $utilisateurId);
                        }
                        $depot->enregistrerConnexion($utilisateurId);
                        $depot->journaliser(
                            $utilisateurId,
                            $administrateur ? 'connexion_admin_reussie' : 'connexion_reussie',
                            $administrateur ? 'Connexion administrateur réussie.' : 'Connexion client réussie.'
                        );
                        session_regenerate_id(true);
                        $_SESSION['utilisateur_id'] = $utilisateurId;
                        $_SESSION['type_connexion'] = $administrateur ? 'administrateur' : 'client';
                        $_SESSION['_jeton_csrf'] = bin2hex(random_bytes(32));
                        if ($administrateur) {
                            $_SESSION['transition_connexion_admin'] = true;
                        }
                        $destination = $administrateur
                            ? '/admin'
                            : $this->destinationApresConnexion('/client');
                        header('Location: ' . Html::url($destination), true, 303);
                        return;
                    }
                    $depot->journaliser(
                        $utilisateur !== null ? (int) $utilisateur['id'] : null,
                        $administrateur ? 'connexion_admin_echouee' : 'connexion_echouee',
                        $administrateur
                            ? 'Une tentative de connexion administrateur a échoué.'
                            : 'Une tentative de connexion a échoué.'
                    );
                    $erreurFormulaire = 'Adresse courriel ou mot de passe invalide.';
                }
            }
        }

        if ($administrateur) {
            $this->afficherConnexionAdministrateur($erreurFormulaire);
            return;
        }

        $this->afficher('connexion', $connexion, [
            'profil' => null,
            'commandes' => [],
            'jetonCsrf' => JetonCsrf::obtenir(),
            'erreurFormulaire' => $erreurFormulaire,
            'messageFormulaire' => '',
        ]);
    }

    public function inscription(): void
    {
        $connexion = Database::connexion();
        $erreurFormulaire = '';
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            if (!JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
                throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 419);
            }
            $nom = $this->texte($_POST['nom'] ?? null, 100);
            $prenom = $this->texte($_POST['prenom'] ?? null, 100);
            $courriel = $this->courriel($_POST['email'] ?? null);
            $telephone = $this->texte($_POST['telephone'] ?? '', 30, true);
            $motDePasse = $_POST['mot_de_passe'] ?? null;
            $longueurMotDePasse = is_string($motDePasse) ? preg_match_all('/./us', $motDePasse) : false;
            if ($nom === null || $prenom === null || $courriel === null || $telephone === null
                || $longueurMotDePasse === false || $longueurMotDePasse < 8 || strlen($motDePasse) > 200
                || ($telephone !== '' && !preg_match('/^\+?[0-9\s().-]{6,30}$/', $telephone))) {
                $erreurFormulaire = 'Vérifiez les informations saisies. Le mot de passe doit comporter au moins 8 caractères.';
            } elseif ((new ClientRepository($connexion))->trouverParCourriel($courriel) !== null) {
                $erreurFormulaire = 'Cette adresse courriel est déjà associée à un compte.';
            } else {
                $depot = new ClientRepository($connexion);
                try {
                    $utilisateurId = $depot->creerClient(
                        $nom,
                        $prenom,
                        $courriel,
                        $telephone,
                        password_hash($motDePasse, PASSWORD_DEFAULT)
                    );
                } catch (\PDOException $exception) {
                    if ($exception->getCode() !== '23000') {
                        throw $exception;
                    }
                    $erreurFormulaire = 'Cette adresse courriel est déjà associée à un compte.';
                    $utilisateurId = null;
                }
                if ($utilisateurId !== null) {
                    $this->associerPanierInvite($connexion, $utilisateurId);
                    $depot->journaliser($utilisateurId, 'compte_cree', 'Création d’un compte client.');
                    try {
                        (new EmailVerificationService($connexion))->programmerEmailsBienvenue($utilisateurId);
                    } catch (\Throwable $exception) {
                        error_log('Les e-mails de bienvenue et de vérification n’ont pas été mis en file.');
                    }
                    session_regenerate_id(true);
                    $_SESSION['utilisateur_id'] = $utilisateurId;
                    $_SESSION['type_connexion'] = 'client';
                    $_SESSION['_jeton_csrf'] = bin2hex(random_bytes(32));
                    header('Location: ' . Html::url($this->destinationApresConnexion('/client')), true, 303);
                    return;
                }
            }
        }

        $this->afficher('inscription', $connexion, [
            'profil' => null,
            'commandes' => [],
            'jetonCsrf' => JetonCsrf::obtenir(),
            'erreurFormulaire' => $erreurFormulaire,
            'messageFormulaire' => '',
        ]);
    }

    public function modifierProfil(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
            || !JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
            throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 419);
        }
        $utilisateurId = $this->utilisateurConnecteId();
        if ($utilisateurId === null) {
            throw new ErreurApplication('Veuillez vous connecter.', 403);
        }
        $nom = $this->texte($_POST['nom'] ?? null, 100);
        $prenom = $this->texte($_POST['prenom'] ?? null, 100);
        $telephone = $this->texte($_POST['telephone'] ?? '', 30, true);
        if ($nom === null || $prenom === null || $telephone === null) {
            throw new ErreurApplication('Les informations du profil sont invalides.', 422);
        }
        $photo = (new PhotoProfilService())->televerser($_FILES['photo'] ?? null);
        $connexion = Database::connexion();
        $profilAvantRequete = $connexion->prepare(
            'SELECT nom, prenom, telephone, photo, email FROM utilisateurs WHERE id = :id AND statut = \'actif\' LIMIT 1'
        );
        $profilAvantRequete->execute(['id' => $utilisateurId]);
        $profilAvant = $profilAvantRequete->fetch(\PDO::FETCH_ASSOC);
        if (!$profilAvant) {
            throw new ErreurApplication('Compte client introuvable.', 404);
        }
        $update = $connexion->prepare(
            'UPDATE utilisateurs
             SET nom = :nom, prenom = :prenom, telephone = :telephone, photo = COALESCE(:photo, photo)
             WHERE id = :id AND statut = "actif"'
        );
        $update->execute([
            'nom' => $nom,
            'prenom' => $prenom,
            'telephone' => $telephone !== '' ? $telephone : null,
            'photo' => $photo,
            'id' => $utilisateurId,
        ]);
        if ($profilAvant['nom'] !== $nom || $profilAvant['prenom'] !== $prenom
            || (string) ($profilAvant['telephone'] ?? '') !== $telephone
            || ($photo !== null && $profilAvant['photo'] !== $photo)) {
            try {
                (new EmailQueueService($connexion))->mettreEnFile(
                    (string) $profilAvant['email'],
                    'profil_modifie',
                    [
                        'prenom' => $prenom,
                        'lien_compte' => rtrim((string) ($_ENV['APP_URL'] ?? getenv('APP_URL') ?: ''), '/') . '/client',
                    ],
                    'transactionnel',
                    $utilisateurId,
                    hash('sha256', 'profil:' . $utilisateurId . ':' . bin2hex(random_bytes(12)))
                );
            } catch (\Throwable $exception) {
                error_log('La confirmation de modification du profil n’a pas été mise en file.');
            }
        }
        (new ClientRepository($connexion))->journaliser(
            $utilisateurId,
            'profil_modifie',
            $photo !== null ? 'Modification du profil client et de sa photo.' : 'Modification du profil client.'
        );
        $_SESSION['message_client'] = $photo !== null
            ? 'Votre profil et votre photo ont été mis à jour.'
            : 'Votre profil a été mis à jour.';
        header('Location: ' . Html::url('/client'), true, 303);
    }

    public function deconnexion(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
            throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 419);
        }
        $utilisateurId = $this->utilisateurConnecteId();
        $connexion = Database::connexion();
        $estAdministrateur = ($_SESSION['type_connexion'] ?? '') === 'administrateur'
            || ($utilisateurId !== null && AdminAccess::estAdministrateur($connexion, $utilisateurId));
        if ($utilisateurId !== null) {
            (new ClientRepository($connexion))->journaliser(
                $utilisateurId,
                'deconnexion',
                'Déconnexion.'
            );
        }
        $this->deconnecterSession();
        header('Location: ' . Html::url($estAdministrateur ? '/admin/connexion' : '/client/connexion'), true, 303);
    }

    private function afficherConnexionAdministrateur(string $erreurFormulaire): void
    {
        $jetonCsrf = JetonCsrf::obtenir();
        ob_start();
        require dirname(__DIR__, 3) . '/resources/views/auth/connexion-administrateur.php';
        echo (string) ob_get_clean();
    }

    private function afficher(string $mode, \PDO $connexion, array $donneesPage): void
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
        $donnees = ['banniere' => null];
        $titre = match ($mode) {
            'inscription' => 'Créer un compte | La Pharmacie Verte',
            'tableau-de-bord' => 'Mon espace client | La Pharmacie Verte',
            'mot-de-passe-oublie' => 'Récupérer mon compte | La Pharmacie Verte',
            'verification-email' => 'Vérifier mon adresse | La Pharmacie Verte',
            'desabonnement-email' => 'Préférences e-mail | La Pharmacie Verte',
            default => 'Connexion | La Pharmacie Verte',
        };
        $description = 'Accédez à votre espace client La Pharmacie Verte.';
        $pageCourante = 'client';
        $feuillesStyle = $mode === 'tableau-de-bord'
            ? ['immersive.css', 'boutique.css', 'client-dashboard.css']
            : ['boutique.css'];
        $inclureAccueilJs = true;
        $inclureOtpJs = $mode === 'mot-de-passe-oublie' && !empty($donneesPage['afficherCodeOtp']);
        $inclureScenesThree = $mode === 'tableau-de-bord';
        if (isset($_SESSION['message_client'])) {
            $donneesPage['messageFormulaire'] = (string) $_SESSION['message_client'];
            unset($_SESSION['message_client']);
        }
        extract($donneesPage, EXTR_SKIP);

        ob_start();
        require dirname(__DIR__, 3) . '/resources/views/public/client.php';
        $contenu = (string) ob_get_clean();
        require dirname(__DIR__, 3) . '/resources/views/layouts/public.php';
    }

    private function courriel(mixed $valeur): ?string
    {
        if (!is_string($valeur) || strlen($valeur) > 150) {
            return null;
        }
        $courriel = strtolower(trim($valeur));

        return filter_var($courriel, FILTER_VALIDATE_EMAIL) ? $courriel : null;
    }

    private function texte(mixed $valeur, int $longueurMax, bool $facultatif = false): ?string
    {
        if (!is_string($valeur)) {
            return null;
        }
        $texte = trim($valeur);
        if ($texte === '' && $facultatif) {
            return '';
        }
        $longueur = preg_match_all('/./us', $texte);

        return $texte !== '' && $longueur !== false && $longueur <= $longueurMax ? $texte : null;
    }

    private function utilisateurConnecteId(): ?int
    {
        $identifiant = filter_var($_SESSION['utilisateur_id'] ?? null, FILTER_VALIDATE_INT);

        return $identifiant !== false && $identifiant > 0 ? $identifiant : null;
    }

    private function destinationApresConnexion(string $destinationParDefaut): string
    {
        $destination = $_SESSION['retour_apres_auth'] ?? null;
        unset($_SESSION['retour_apres_auth']);
        $destinationValide = is_string($destination)
            && (
                preg_match('#^/livre/[A-Za-z0-9-]+$#', $destination) === 1
                || preg_match('#^/paiement/LIV-[A-Za-z0-9-]+$#', $destination) === 1
                || $destination === '/panier'
            );
        if (!$destinationValide) {
            return $destinationParDefaut;
        }

        return (string) $destination;
    }

    private function associerPanierInvite(\PDO $connexion, int $utilisateurId): void
    {
        $identifiantInvite = $_SESSION['identifiant_invite'] ?? '';
        if (is_string($identifiantInvite) && $identifiantInvite !== '') {
            (new \App\Services\PanierService($connexion))->associerInviteAuClient($utilisateurId, $identifiantInvite);
        }
    }

    private function deconnecterSession(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $parametres = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $parametres['path'], $parametres['domain'], $parametres['secure'], $parametres['httponly']);
        }
        session_destroy();
    }
}
