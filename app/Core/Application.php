<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\ErreurApplication;
use Throwable;

final class Application
{
    public function __construct(private readonly string $racine)
    {
    }

    public function demarrer(): void
    {
        $this->chargerVariablesEnvironnement();
        $this->configurerEnvironnement();
        $this->configurerEntetesSecurite();
        $this->configurerSessions();

        $routeur = new Routeur();
        foreach (['web', 'client', 'admin', 'api'] as $nomRoute) {
            $routeur->charger(__DIR__ . '/../../routes/' . $nomRoute . '.php');
        }

        try {
            $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
            $basePath = parse_url($_ENV['APP_URL'] ?? '', PHP_URL_PATH);
            if (!is_string($basePath) || $basePath === '' || $basePath === '/') {
                $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
                $suffix = '/public/index.php';
                $basePath = str_ends_with($scriptName, $suffix)
                    ? substr($scriptName, 0, -strlen($suffix))
                    : '';
            }
            if (is_string($basePath) && $basePath !== '' && $basePath !== '/') {
                $basePath = rtrim($basePath, '/');
                if ($uri === $basePath || str_starts_with($uri, $basePath . '/')) {
                    $uri = substr($uri, strlen($basePath)) ?: '/';
                }
            }

            $cheminAutoriseEnMaintenance = $uri === '/admin' || str_starts_with($uri, '/admin/')
                || $uri === '/api' || str_starts_with($uri, '/api/')
                || $uri === '/client/deconnexion';
            if (!$cheminAutoriseEnMaintenance && $this->siteEnMaintenance()) {
                http_response_code(503);
                header('Retry-After: 1800');
                header('Content-Type: text/html; charset=utf-8');
                require $this->racine . '/resources/views/public/maintenance.php';
                return;
            }

            $routeur->resoudre(
                $_SERVER['REQUEST_METHOD'] ?? 'GET',
                $uri
            );
        } catch (Throwable $exception) {
            $this->gererErreur($exception);
        }
    }

    private function siteEnMaintenance(): bool
    {
        $requete = Database::connexion()->query(
            "SELECT valeur FROM parametres WHERE cle = 'site.maintenance' AND groupe = 'site' LIMIT 1"
        );

        return $requete->fetchColumn() === '1';
    }

    private function chargerVariablesEnvironnement(): void
    {
        $fichier = $this->racine . DIRECTORY_SEPARATOR . '.env';
        if (!is_file($fichier)) {
            return;
        }

        foreach (file($fichier, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $ligne) {
            $ligne = trim($ligne);
            if ($ligne === '' || str_starts_with($ligne, '#') || !str_contains($ligne, '=')) {
                continue;
            }
            [$cle, $valeur] = array_map('trim', explode('=', $ligne, 2));
            $valeur = trim($valeur, "\"'");
            if (!array_key_exists($cle, $_ENV)) {
                $_ENV[$cle] = $valeur;
                putenv($cle . '=' . $valeur);
            }
        }
    }

    private function configurerEnvironnement(): void
    {
        if (function_exists('date_default_timezone_set')) {
            date_default_timezone_set('UTC');
        }
    }

    private function configurerSessions(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            $estHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
            $nomSession = trim((string) ($_ENV['SESSION_NAME'] ?? 'pharmacie_verte_session'));
            if (!preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,63}$/', $nomSession)) {
                $nomSession = 'pharmacie_verte_session';
            }
            $dureeSession = filter_var($_ENV['SESSION_LIFETIME'] ?? 7200, FILTER_VALIDATE_INT);
            if ($dureeSession === false || $dureeSession < 300 || $dureeSession > 86400) {
                $dureeSession = 7200;
            }
            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');
            ini_set('session.gc_maxlifetime', (string) $dureeSession);
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'secure' => $estHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_name($nomSession);
            session_start();

            $derniereActivite = filter_var($_SESSION['derniere_activite'] ?? null, FILTER_VALIDATE_INT);
            if ($derniereActivite !== false && $derniereActivite !== null && time() - $derniereActivite > $dureeSession) {
                $_SESSION = [];
                session_regenerate_id(true);
            }
            $_SESSION['derniere_activite'] = time();
        }
    }

    private function configurerEntetesSecurite(): void
    {
        if (headers_sent()) {
            return;
        }

        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            header('Strict-Transport-Security: max-age=31536000');
        }
    }

    private function gererErreur(Throwable $exception): void
    {
        $code = $exception instanceof ErreurApplication ? $exception->getCode() : 500;
        if ($code < 400 || $code > 599) {
            $code = 500;
        }
        http_response_code($code === 419 ? 403 : $code);

        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
            header('Content-Type: application/json; charset=utf-8');
            $message = $exception instanceof ErreurApplication && $code < 500
                ? $exception->getMessage()
                : 'Une erreur est survenue pendant le traitement de la demande.';
            echo json_encode(['erreur' => $message], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            return;
        }

        $debug = filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOL);

        if ($debug && !($exception instanceof ErreurApplication)) {
            echo '<pre>' . htmlspecialchars((string) $exception, ENT_QUOTES, 'UTF-8') . '</pre>';
            return;
        }

        [$titreErreur, $messageErreur] = match ($code) {
            400 => ['Demande invalide', 'Certaines informations de la demande sont incorrectes. Vérifiez-les puis réessayez.'],
            403 => ['Accès restreint', 'Vous ne disposez pas des autorisations nécessaires pour consulter cette page.'],
            404 => ['Page introuvable', 'Cette page semble s’être éloignée de son chemin. Le lien a peut-être changé ou n’existe plus.'],
            405 => ['Action non disponible', 'Cette action ne peut pas être effectuée depuis cette page.'],
            409 => [
                'Action impossible',
                $exception instanceof ErreurApplication ? $exception->getMessage() : 'Cette action entre en conflit avec l’état actuel des informations.',
            ],
            419 => ['Session expirée', 'Votre session a expiré. Revenez en arrière, actualisez la page puis réessayez.'],
            422 => [
                'Demande à vérifier',
                $exception instanceof ErreurApplication ? $exception->getMessage() : 'Les informations transmises n’ont pas pu être traitées.',
            ],
            default => ['Un imprévu est survenu', 'Notre équipe ne peut pas afficher cette page pour le moment. Veuillez réessayer plus tard.'],
        };
        $codeErreur = (string) $code;

        require __DIR__ . '/../../resources/views/errors/page.php';
    }
}
