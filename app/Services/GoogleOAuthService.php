<?php

declare(strict_types=1);

namespace App\Services;

use Google\Client;
use RuntimeException;
use UnexpectedValueException;

/** OAuth 2.0 / OpenID Connect helpers for the Google sign-in flow. */
final class GoogleOAuthService
{
    private const SESSION_KEY = 'google_oauth';

    public static function estConfigure(): bool
    {
        return self::valeurEnvironnement('GOOGLE_CLIENT_ID') !== ''
            && self::valeurEnvironnement('GOOGLE_CLIENT_SECRET') !== ''
            && class_exists(Client::class);
    }

    /**
     * Store an anti-CSRF state and OIDC nonce, then return Google's authorization URL.
     */
    public function demarrer(string $mode, ?int $utilisateurId = null): string
    {
        if (!in_array($mode, ['connexion', 'liaison'], true)
            || ($mode === 'liaison' && ($utilisateurId === null || $utilisateurId < 1))) {
            throw new RuntimeException('Le contexte de connexion Google est invalide.');
        }

        $configuration = $this->configuration();
        $etat = bin2hex(random_bytes(32));
        $nonce = bin2hex(random_bytes(32));
        $_SESSION[self::SESSION_KEY] = [
            'state' => $etat,
            'nonce' => $nonce,
            'mode' => $mode,
            'user_id' => $utilisateurId,
            'started_at' => time(),
        ];

        $client = $this->creerClient($configuration);
        $client->setState($etat);
        $client->setScopes(['openid', 'email', 'profile']);
        $client->setAccessType('online');
        $client->setPrompt('select_account');

        // The PHP client does not expose an OIDC nonce setter, so add the standard
        // nonce parameter to its generated URL before sending the browser to Google.
        $url = $client->createAuthUrl();
        $parties = parse_url($url);
        if (!is_array($parties) || empty($parties['scheme']) || empty($parties['host'])) {
            throw new RuntimeException('Google n’a pas fourni une URL de connexion valide.');
        }
        $parametres = [];
        parse_str((string) ($parties['query'] ?? ''), $parametres);
        $parametres['nonce'] = $nonce;

        return $parties['scheme'] . '://' . $parties['host']
            . (isset($parties['port']) ? ':' . $parties['port'] : '')
            . ($parties['path'] ?? '')
            . '?' . http_build_query($parametres, '', '&', PHP_QUERY_RFC3986);
    }

    /** Exchange the authorization code and validate the signed ID token. */
    public function echangerEtVerifier(string $code, string $nonce): array
    {
        if ($code === '' || strlen($code) > 4096) {
            throw new UnexpectedValueException('Le code de retour Google est invalide.');
        }
        $configuration = $this->configuration();
        $client = $this->creerClient($configuration);
        $jetons = $client->fetchAccessTokenWithAuthCode($code);
        if (!is_array($jetons) || !empty($jetons['error']) || !is_string($jetons['id_token'] ?? null)) {
            throw new UnexpectedValueException('Google n’a pas renvoyé de jeton d’identité valide.');
        }

        $claims = $client->verifyIdToken($jetons['id_token']);
        if (!is_array($claims)) {
            throw new UnexpectedValueException('La signature du jeton d’identité Google est invalide.');
        }

        $identite = self::validerClaims($claims, $nonce, $configuration['client_id']);
        $accessToken = $jetons['access_token'] ?? null;
        if (!is_string($accessToken) || $accessToken === '' || strlen($accessToken) > 8192) {
            return $identite;
        }

        $options = [
            'headers' => [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer ' . $accessToken,
            ],
            'connect_timeout' => 3,
            'timeout' => 8,
            'http_errors' => false,
        ];
        $http = $client->getHttpClient();

        try {
            $reponseProfil = $http->get('https://openidconnect.googleapis.com/v1/userinfo', $options);
            $profil = self::lireReponseJson($reponseProfil);
            if (($profil['sub'] ?? null) === $identite['sub']) {
                $photo = $profil['picture'] ?? null;
                if (($identite['picture'] ?? null) === null && PhotoProfilService::estUrlGoogleValide($photo)) {
                    $identite['picture'] = $photo;
                }
            }
        } catch (\Throwable) {
            // Profile enrichment is optional; it must never block sign-in.
        }

        return $identite;
    }

    /**
     * Validate the claims after the Google client has verified the token signature.
     * Public to allow deterministic tests without contacting Google.
     */
    public static function validerClaims(array $claims, string $nonceAttendu, string $clientId, ?int $maintenant = null): array
    {
        $maintenant ??= time();
        $issuer = $claims['iss'] ?? null;
        if (!in_array($issuer, ['https://accounts.google.com', 'accounts.google.com'], true)) {
            throw new UnexpectedValueException('L’émetteur du jeton Google est invalide.');
        }

        $audience = $claims['aud'] ?? null;
        $audiences = is_array($audience) ? $audience : [$audience];
        if ($clientId === '' || !in_array($clientId, $audiences, true)
            || (count($audiences) > 1 && ($claims['azp'] ?? null) !== $clientId)
            || (isset($claims['azp']) && $claims['azp'] !== $clientId)) {
            throw new UnexpectedValueException('Le jeton Google n’est pas destiné à cette application.');
        }

        $expiration = filter_var($claims['exp'] ?? null, FILTER_VALIDATE_INT);
        $emission = filter_var($claims['iat'] ?? null, FILTER_VALIDATE_INT);
        if ($expiration === false || $expiration <= $maintenant
            || $emission === false || $emission > $maintenant + 60) {
            throw new UnexpectedValueException('Le jeton Google a expiré ou sa date est invalide.');
        }

        $nonce = $claims['nonce'] ?? null;
        if ($nonceAttendu === '' || !is_string($nonce) || !hash_equals($nonceAttendu, $nonce)) {
            throw new UnexpectedValueException('La vérification de sécurité Google a échoué.');
        }

        $sub = $claims['sub'] ?? null;
        $email = $claims['email'] ?? null;
        if (!is_string($sub) || trim($sub) === '' || strlen($sub) > 255
            || !is_string($email) || strlen($email) > 254
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || ($claims['email_verified'] ?? false) !== true) {
            throw new UnexpectedValueException('Google doit fournir une adresse e-mail vérifiée.');
        }

        $picture = $claims['picture'] ?? null;
        $picture = is_string($picture) && PhotoProfilService::estUrlGoogleValide($picture)
            ? $picture
            : null;

        return [
            'sub' => $sub,
            'email' => strtolower(trim($email)),
            'email_verified' => true,
            'name' => self::texteProfil($claims['name'] ?? null),
            'given_name' => self::texteProfil($claims['given_name'] ?? null),
            'family_name' => self::texteProfil($claims['family_name'] ?? null),
            'picture' => $picture,
        ];
    }

    /** Return and consume the pending flow for this session after validating state. */
    public static function consommerContexte(mixed $etatRecu): ?array
    {
        $contexte = $_SESSION[self::SESSION_KEY] ?? null;
        unset($_SESSION[self::SESSION_KEY]);
        if (!is_array($contexte) || !is_string($etatRecu)
            || !is_string($contexte['state'] ?? null)
            || !hash_equals($contexte['state'], $etatRecu)
            || !is_string($contexte['nonce'] ?? null)
            || !is_int($contexte['started_at'] ?? null)
            || time() - $contexte['started_at'] > 600
            || time() < $contexte['started_at'] - 60
            || !in_array($contexte['mode'] ?? null, ['connexion', 'liaison'], true)) {
            return null;
        }

        return $contexte;
    }

    private function configuration(): array
    {
        $clientId = self::valeurEnvironnement('GOOGLE_CLIENT_ID');
        $clientSecret = self::valeurEnvironnement('GOOGLE_CLIENT_SECRET');
        $urlBase = self::urlBaseApplication();
        $redirectUri = self::valeurEnvironnement('GOOGLE_REDIRECT_URI');
        if ($redirectUri === '' && $urlBase !== '') {
            $redirectUri = $urlBase . '/auth/google/callback';
        }

        $parties = parse_url($redirectUri);
        if ($clientId === '' || $clientSecret === '' || !class_exists(Client::class)
            || !is_array($parties) || !in_array($parties['scheme'] ?? '', ['http', 'https'], true)
            || empty($parties['host']) || isset($parties['fragment'])) {
            throw new RuntimeException('La connexion Google n’est pas encore configurée.');
        }

        return ['client_id' => $clientId, 'client_secret' => $clientSecret, 'redirect_uri' => $redirectUri];
    }

    private function creerClient(array $configuration): Client
    {
        $client = new Client();
        $client->setHttpClient(new \GuzzleHttp\Client([
            'verify' => $this->cheminBundleCertificats(),
        ]));
        $client->setClientId($configuration['client_id']);
        $client->setClientSecret($configuration['client_secret']);
        $client->setRedirectUri($configuration['redirect_uri']);

        return $client;
    }

    private function cheminBundleCertificats(): string
    {
        $cheminConfigure = self::valeurEnvironnement('GOOGLE_CA_BUNDLE');
        if ($cheminConfigure !== '') {
            if (!is_file($cheminConfigure) || !is_readable($cheminConfigure)) {
                throw new RuntimeException('Le fichier de certificats GOOGLE_CA_BUNDLE est introuvable ou illisible.');
            }

            return $cheminConfigure;
        }

        foreach ([ini_get('curl.cainfo'), ini_get('openssl.cafile')] as $cheminSysteme) {
            if (is_string($cheminSysteme) && trim($cheminSysteme) !== ''
                && is_file($cheminSysteme) && is_readable($cheminSysteme)) {
                return $cheminSysteme;
            }
        }

        $bundleProjet = dirname(__DIR__, 2) . '/config/google-ca-bundle.pem';
        if (!is_file($bundleProjet) || !is_readable($bundleProjet)) {
            throw new RuntimeException('Aucun fichier d’autorités de certification lisible n’est configuré pour la connexion Google.');
        }

        return $bundleProjet;
    }

    private static function valeurEnvironnement(string $cle): string
    {
        $valeur = $_ENV[$cle] ?? getenv($cle);

        return is_string($valeur) ? trim($valeur) : '';
    }

    private static function urlBaseApplication(): string
    {
        $url = rtrim(self::valeurEnvironnement('APP_URL'), '/');
        $parties = parse_url($url);
        if ($url !== '' && is_array($parties) && ($parties['path'] ?? '') !== '') {
            return $url;
        }
        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $suffixe = '/public/index.php';
        if ($url !== '' && is_array($parties) && !empty($parties['host'])
            && str_ends_with($scriptName, $suffixe)) {
            $cheminBase = substr($scriptName, 0, -strlen($suffixe));
            if ($cheminBase !== '' && $cheminBase !== '/') {
                return $url . '/' . trim($cheminBase, '/');
            }
        }

        return $url;
    }

    private static function texteProfil(mixed $valeur): string
    {
        if (!is_string($valeur)) {
            return '';
        }
        $texte = trim(preg_replace('/[\x00-\x1F\x7F]/u', '', $valeur) ?? '');
        if (function_exists('mb_substr')) {
            return mb_substr($texte, 0, 100, 'UTF-8');
        }
        preg_match_all('/./us', $texte, $caracteres);

        return implode('', array_slice($caracteres[0] ?? [], 0, 100));
    }

    private static function lireReponseJson(\Psr\Http\Message\ResponseInterface $reponse): array
    {
        if ($reponse->getStatusCode() !== 200) {
            return [];
        }

        $contenu = (string) $reponse->getBody();
        if (strlen($contenu) > 65536) {
            return [];
        }

        $donnees = json_decode($contenu, true);
        return is_array($donnees) ? $donnees : [];
    }

}
