<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Core\Database;
use App\Exceptions\ErreurApplication;
use App\Helpers\Html;
use App\Helpers\JetonCsrf;
use App\Services\InitialAdminBootstrapService;
use PDOException;

final class InitialAdminController
{
    public function index(): void
    {
        $connexion = Database::connexion();
        $service = new InitialAdminBootstrapService();
        $cleConfiguration = $this->cleConfiguration();
        if ($cleConfiguration === null || !$service->estDisponible($connexion)) {
            throw new ErreurApplication('Page introuvable.', 404);
        }

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            $this->verifierPost();
            $clePostee = $_POST['cle_configuration'] ?? null;
            if (!is_string($clePostee) || !hash_equals($cleConfiguration, $clePostee)) {
                throw new ErreurApplication('Le code de configuration est invalide.', 403);
            }

            $nom = $this->texte($_POST['nom'] ?? null, 100);
            $prenom = $this->texte($_POST['prenom'] ?? null, 100);
            $email = $_POST['email'] ?? null;
            $email = is_string($email) ? strtolower(trim($email)) : '';
            $motDePasse = $_POST['mot_de_passe'] ?? null;
            $confirmation = $_POST['confirmation_mot_de_passe'] ?? null;
            $longueurMotDePasse = is_string($motDePasse) ? preg_match_all('/./us', $motDePasse) : false;
            if ($nom === null || $prenom === null || strlen($email) > 150
                || filter_var($email, FILTER_VALIDATE_EMAIL) === false
                || $longueurMotDePasse === false || $longueurMotDePasse < 8 || strlen($motDePasse) > 200
                || !is_string($confirmation) || !hash_equals($motDePasse, $confirmation)) {
                http_response_code(422);
                $this->rendre('Vérifiez les informations. Utilisez un mot de passe d’au moins 8 caractères et confirmez-le correctement.');
                return;
            }

            try {
                $utilisateurId = $service->creer(
                    $connexion,
                    $nom,
                    $prenom,
                    $email,
                    password_hash($motDePasse, PASSWORD_DEFAULT)
                );
            } catch (PDOException $exception) {
                if ($exception->getCode() !== '23000') {
                    throw $exception;
                }
                http_response_code(409);
                $this->rendre('Cette adresse e-mail est déjà associée à un compte.');
                return;
            }

            session_regenerate_id(true);
            $_SESSION['utilisateur_id'] = $utilisateurId;
            $_SESSION['_jeton_csrf'] = bin2hex(random_bytes(32));
            header('Location: ' . Html::url('/admin'), true, 303);
            exit;
        }

        $this->rendre('');
    }

    private function cleConfiguration(): ?string
    {
        $cle = $_ENV['ADMIN_SETUP_KEY'] ?? getenv('ADMIN_SETUP_KEY');

        return is_string($cle) && strlen($cle) >= 32 ? $cle : null;
    }

    private function verifierPost(): void
    {
        if (!JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
            throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 419);
        }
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

    private function rendre(string $erreur): void
    {
        header('Cache-Control: no-store, private');
        $jetonCsrf = JetonCsrf::obtenir();
        ob_start();
        require dirname(__DIR__, 3) . '/resources/views/auth/setup-administrateur.php';
        echo (string) ob_get_clean();
    }
}
