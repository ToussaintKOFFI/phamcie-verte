<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Core\Database;
use App\Exceptions\ErreurApplication;
use App\Helpers\Html;
use App\Helpers\JetonCsrf;
use App\Repositories\ClientRepository;
use App\Repositories\GoogleOAuthRepository;
use App\Services\EmailQueueService;
use App\Services\GoogleOAuthService;
use PDOException;
use Throwable;

final class GoogleAuthController
{
    public function connexion(): void
    {
        try {
            $url = (new GoogleOAuthService())->demarrer('connexion');
            header('Location: ' . $url, true, 302);
        } catch (Throwable $exception) {
            error_log('Démarrage Google OAuth impossible (' . get_class($exception) . ').');
            $_SESSION['message_client'] = 'La connexion avec Google n’est pas disponible pour le moment.';
            $this->rediriger('/client/connexion');
        }
    }

    public function lier(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
            || !JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
            throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 419);
        }

        $utilisateurId = $this->utilisateurConnecteId();
        $connexion = Database::connexion();
        $depot = new GoogleOAuthRepository($connexion);
        if ($utilisateurId === null || ($_SESSION['type_connexion'] ?? '') !== 'client'
            || !$depot->estClientActif($utilisateurId)) {
            $_SESSION['message_client'] = 'Connectez-vous à votre compte client avant d’associer Google.';
            $this->rediriger('/client/connexion');
            return;
        }
        if ($depot->trouverAssociation($utilisateurId) !== null) {
            $_SESSION['message_client'] = 'Un compte Google est déjà associé à votre compte.';
            $this->rediriger('/client#mes-connexions');
            return;
        }

        try {
            $url = (new GoogleOAuthService())->demarrer('liaison', $utilisateurId);
            header('Location: ' . $url, true, 302);
        } catch (Throwable $exception) {
            error_log('Démarrage de la liaison Google impossible (' . get_class($exception) . ').');
            $_SESSION['message_client'] = 'La liaison avec Google n’est pas disponible pour le moment.';
            $this->rediriger('/client#mes-connexions');
        }
    }

    public function callback(): void
    {
        header('Cache-Control: no-store, private');
        header('Referrer-Policy: no-referrer');
        header('X-Robots-Tag: noindex, nofollow');

        $contexte = GoogleOAuthService::consommerContexte($_GET['state'] ?? null);
        if ($contexte === null) {
            $_SESSION['message_client'] = 'La demande Google a expiré ou n’est plus valide. Réessayez.';
            $this->rediriger($this->utilisateurConnecteId() === null ? '/client/connexion' : '/client#mes-connexions');
            return;
        }
        if (isset($_GET['error'])) {
            $_SESSION['message_client'] = 'La connexion Google a été annulée. Vous pouvez réessayer.';
            $this->rediriger($contexte['mode'] === 'liaison' ? '/client#mes-connexions' : '/client/connexion');
            return;
        }

        try {
            $code = $_GET['code'] ?? null;
            if (!is_string($code)) {
                throw new ErreurApplication('Google n’a pas renvoyé de code de connexion.', 422);
            }
            $identite = (new GoogleOAuthService())->echangerEtVerifier($code, $contexte['nonce']);
            if ($contexte['mode'] === 'liaison') {
                $this->traiterLiaison($contexte, $identite);
                return;
            }
            $this->traiterConnexionGoogle($identite);
        } catch (ErreurApplication $exception) {
            $_SESSION['message_client'] = $exception->getMessage();
            $this->rediriger($contexte['mode'] === 'liaison' ? '/client#mes-connexions' : '/client/connexion');
        } catch (Throwable $exception) {
            error_log('Retour Google OAuth invalide (' . get_class($exception) . ').');
            $_SESSION['message_client'] = 'Google n’a pas pu confirmer cette connexion. Réessayez.';
            $this->rediriger($contexte['mode'] === 'liaison' ? '/client#mes-connexions' : '/client/connexion');
        }
    }

    public function delier(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
            || !JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
            throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 419);
        }
        $utilisateurId = $this->utilisateurConnecteId();
        if ($utilisateurId === null || ($_SESSION['type_connexion'] ?? '') !== 'client') {
            $_SESSION['message_client'] = 'Connectez-vous pour gérer les connexions de votre compte.';
            $this->rediriger('/client/connexion');
            return;
        }

        $connexion = Database::connexion();
        try {
            $depot = new GoogleOAuthRepository($connexion);
            $profil = $depot->delierCompte($utilisateurId);
            if ($profil === null) {
                $_SESSION['message_client'] = 'Aucun compte Google n’est associé à ce compte.';
                $this->rediriger('/client#mes-connexions');
                return;
            }
            (new ClientRepository($connexion))->journaliser(
                $utilisateurId,
                'compte_google_delie',
                'Dissociation du compte Google ' . $profil['provider_email'] . '.'
            );
            $this->mettreEnFileNotification($connexion, $utilisateurId, $profil, 'google_compte_delie');
            $_SESSION['message_client'] = 'Votre compte Google a été dissocié. Vous pouvez toujours vous connecter avec votre mot de passe.';
        } catch (ErreurApplication $exception) {
            $_SESSION['message_client'] = $exception->getMessage();
        }
        $this->rediriger('/client#mes-connexions');
    }

    private function traiterLiaison(array $contexte, array $identite): void
    {
        $utilisateurId = $this->utilisateurConnecteId();
        $idInitie = filter_var($contexte['user_id'] ?? null, FILTER_VALIDATE_INT);
        if ($utilisateurId === null || $idInitie === false || $idInitie !== $utilisateurId
            || ($_SESSION['type_connexion'] ?? '') !== 'client') {
            throw new ErreurApplication('Reconnectez-vous à votre compte client puis recommencez la liaison Google.', 403);
        }

        $connexion = Database::connexion();
        $depot = new GoogleOAuthRepository($connexion);
        $compteParEmail = (new ClientRepository($connexion))->trouverParCourriel((string) $identite['email']);
        if ($compteParEmail !== null && (int) $compteParEmail['id'] !== $utilisateurId) {
            throw new ErreurApplication(
                'Cette adresse Google appartient à un autre compte client. Connectez-vous à ce compte puis associez Google depuis son espace client.',
                409
            );
        }
        $nouvelleLiaison = $depot->lierCompte($utilisateurId, $identite);
        if ($nouvelleLiaison) {
            $depotClient = new ClientRepository($connexion);
            $depotClient->journaliser(
                $utilisateurId,
                'compte_google_lie',
                'Association d’un compte Google vérifié à un compte client.'
            );
            $emailLocal = $connexion->prepare('SELECT prenom, email FROM utilisateurs WHERE id = :id LIMIT 1');
            $emailLocal->execute(['id' => $utilisateurId]);
            $profilLocal = $emailLocal->fetch(\PDO::FETCH_ASSOC) ?: [];
            $profil = [
                'prenom' => (string) ($profilLocal['prenom'] ?? 'Client'),
                'email' => (string) ($profilLocal['email'] ?? ''),
                'provider_email' => (string) $identite['email'],
            ];
            $this->mettreEnFileNotification($connexion, $utilisateurId, $profil, 'google_compte_lie');
        }

        $_SESSION['message_client'] = $nouvelleLiaison
            ? 'Votre compte Google est maintenant associé à votre compte client.'
            : 'Ce compte Google était déjà associé à votre compte client.';
        $this->rediriger('/client#mes-connexions');
    }

    private function traiterConnexionGoogle(array $identite): void
    {
        $connexion = Database::connexion();
        $google = new GoogleOAuthRepository($connexion);
        $compte = $google->trouverParSubject((string) $identite['sub']);
        $nouveauCompte = false;

        if ($compte !== null) {
            if ($compte['statut'] !== 'actif' || !$google->estClientActif((int) $compte['id'])) {
                throw new ErreurApplication('Ce compte client est actuellement indisponible.', 403);
            }
            $utilisateurId = (int) $compte['id'];
            $courriel = (string) $compte['email'];
            $google->actualiserAdresseGoogle($utilisateurId, $identite);
        } else {
            $local = (new ClientRepository($connexion))->trouverParCourriel((string) $identite['email']);
            if ($local !== null) {
                (new ClientRepository($connexion))->journaliser(
                    (int) $local['id'],
                    'connexion_google_non_liee',
                    'Connexion Google refusée car l’adresse appartient déjà à un compte non associé.'
                );
                throw new ErreurApplication(
                    'Cette adresse est déjà utilisée. Connectez-vous avec votre mot de passe, puis associez Google dans « Mes connexions ».',
                    409
                );
            }

            try {
                $utilisateurId = $google->creerCompte($identite);
                $nouveauCompte = true;
                $courriel = (string) $identite['email'];
                $this->mettreEnFileBienvenue($connexion, $utilisateurId, $identite);
            } catch (PDOException $exception) {
                if ($exception->getCode() !== '23000') {
                    throw $exception;
                }
                $compte = $google->trouverParSubject((string) $identite['sub']);
                if ($compte !== null && $compte['statut'] === 'actif') {
                    $utilisateurId = (int) $compte['id'];
                    $courriel = (string) $compte['email'];
                } else {
                    throw new ErreurApplication(
                        'Un compte existe déjà avec cette adresse. Connectez-vous puis associez Google depuis votre espace client.',
                        409
                    );
                }
            }
        }

        $google->actualiserProfilGoogle($utilisateurId, $identite);
        $depotClient = new ClientRepository($connexion);
        $depotClient->enregistrerTentative($courriel, ClientRepository::adresseIp(), true);
        $depotClient->enregistrerConnexion($utilisateurId);
        $depotClient->journaliser(
            $utilisateurId,
            $nouveauCompte ? 'compte_google_cree' : 'connexion_google_reussie',
            $nouveauCompte ? 'Création d’un compte client via Google.' : 'Connexion client avec un compte Google associé.'
        );
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['utilisateur_id'] = $utilisateurId;
        $_SESSION['type_connexion'] = 'client';
        $_SESSION['_jeton_csrf'] = bin2hex(random_bytes(32));
        $identifiantInvite = $_SESSION['identifiant_invite'] ?? '';
        if (is_string($identifiantInvite) && $identifiantInvite !== '') {
            (new \App\Services\PanierService($connexion))->associerInviteAuClient($utilisateurId, $identifiantInvite);
        }
        $this->rediriger($this->destinationApresConnexion());
    }

    private function mettreEnFileBienvenue(\PDO $connexion, int $utilisateurId, array $identite): void
    {
        try {
            (new EmailQueueService($connexion))->mettreEnFile(
                (string) $identite['email'],
                'bienvenue',
                [
                    'prenom' => (string) ($identite['given_name'] ?: 'Client'),
                    'lien_compte' => rtrim((string) ($_ENV['APP_URL'] ?? getenv('APP_URL') ?: ''), '/') . '/client',
                ],
                'transactionnel',
                $utilisateurId,
                hash('sha256', 'bienvenue|' . $utilisateurId)
            );
        } catch (Throwable $exception) {
            error_log('L’e-mail de bienvenue Google n’a pas été mis en file (' . get_class($exception) . ').');
        }
    }

    private function mettreEnFileNotification(\PDO $connexion, int $utilisateurId, array $profil, string $modele): void
    {
        try {
            (new EmailQueueService($connexion))->mettreEnFile(
                (string) $profil['email'],
                $modele,
                [
                    'prenom' => (string) $profil['prenom'],
                    'adresse_google' => (string) $profil['provider_email'],
                    'lien_compte' => rtrim((string) ($_ENV['APP_URL'] ?? getenv('APP_URL') ?: ''), '/') . '/client#mes-connexions',
                ],
                'transactionnel',
                $utilisateurId,
                hash('sha256', $modele . '|' . $utilisateurId . '|' . bin2hex(random_bytes(12)))
            );
        } catch (Throwable $exception) {
            error_log('La notification de sécurité Google n’a pas été mise en file (' . get_class($exception) . ').');
        }
    }

    private function utilisateurConnecteId(): ?int
    {
        $id = filter_var($_SESSION['utilisateur_id'] ?? null, FILTER_VALIDATE_INT);

        return $id !== false && $id !== null && $id > 0 ? $id : null;
    }

    private function destinationApresConnexion(): string
    {
        $destination = $_SESSION['retour_apres_auth'] ?? null;
        unset($_SESSION['retour_apres_auth']);
        if (!is_string($destination)) {
            return '/client';
        }
        if (preg_match('#^/livre/[A-Za-z0-9-]+$#', $destination) === 1
            || preg_match('#^/paiement/LIV-[A-Za-z0-9-]+$#', $destination) === 1
            || $destination === '/panier') {
            return $destination;
        }

        return '/client';
    }

    private function rediriger(string $destination): void
    {
        header('Location: ' . Html::url($destination), true, 303);
    }
}
