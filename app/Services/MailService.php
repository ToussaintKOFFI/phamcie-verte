<?php

declare(strict_types=1);

namespace App\Services;

use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;
use Throwable;

final class MailService
{
    public function envoyer(
        string $destinataire,
        string $sujet,
        string $html,
        string $texte,
        array $piecesJointes = [],
        array $imagesIntegrees = []
    ): string
    {
        if (filter_var($destinataire, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('L’adresse du destinataire est invalide.');
        }
        $configuration = $this->configuration();
        $mailer = new PHPMailer(true);
        $mailer->isSMTP();
        $mailer->Host = $configuration['host'];
        $mailer->Port = $configuration['port'];
        $mailer->Timeout = 12;
        $mailer->SMTPDebug = 0;
        $mailer->SMTPAuth = $configuration['username'] !== '';
        if ($mailer->SMTPAuth) {
            $mailer->Username = $configuration['username'];
            $mailer->Password = $configuration['password'];
        }
        $mailer->SMTPSecure = match ($configuration['encryption']) {
            'tls' => PHPMailer::ENCRYPTION_STARTTLS,
            'ssl' => PHPMailer::ENCRYPTION_SMTPS,
            default => '',
        };
        $mailer->SMTPOptions = [
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false,
                'peer_name' => $configuration['host'],
            ],
        ];
        $mailer->CharSet = PHPMailer::CHARSET_UTF8;
        $mailer->setFrom($configuration['from'], $configuration['name']);
        $mailer->addAddress($destinataire);
        $mailer->Subject = preg_replace('/[\r\n\x00-\x1F\x7F]+/', ' ', $sujet) ?: 'La Pharmacie Verte';
        $mailer->isHTML(true);
        $mailer->Body = $html;
        $mailer->AltBody = $texte;
        foreach ($piecesJointes as $piece) {
            if (!is_array($piece) || !isset($piece['path'])) {
                continue;
            }
            $chemin = realpath((string) $piece['path']);
            $racinePrivee = realpath(dirname(__DIR__, 2) . '/storage');
            if ($chemin === false || $racinePrivee === false
                || !str_starts_with($chemin, $racinePrivee . DIRECTORY_SEPARATOR)
                || !is_file($chemin) || !is_readable($chemin)) {
                throw new RuntimeException('Une pièce jointe privée est introuvable.');
            }
            $nom = isset($piece['name']) && is_string($piece['name'])
                ? basename(str_replace(["\r", "\n"], '', $piece['name']))
                : basename($chemin);
            $mailer->addAttachment($chemin, $nom);
        }
        foreach ($imagesIntegrees as $image) {
            if (!is_array($image) || !isset($image['path'], $image['cid'])
                || !is_string($image['cid'])
                || !preg_match('/^[a-z0-9][a-z0-9._-]{0,79}$/', $image['cid'])) {
                throw new RuntimeException('Une image intégrée au courriel est invalide.');
            }
            $chemin = realpath((string) $image['path']);
            $racineImages = realpath(dirname(__DIR__, 2) . '/public/uploads/produits');
            if ($chemin === false || $racineImages === false
                || !str_starts_with($chemin, $racineImages . DIRECTORY_SEPARATOR)
                || !is_file($chemin) || !is_readable($chemin)) {
                throw new RuntimeException('Une image intégrée au courriel est introuvable.');
            }
            $typesAutorises = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
            $extension = strtolower(pathinfo($chemin, PATHINFO_EXTENSION));
            $typeMime = (new \finfo(FILEINFO_MIME_TYPE))->file($chemin);
            if (!isset($typesAutorises[$extension]) || $typeMime !== $typesAutorises[$extension]) {
                throw new RuntimeException('Le type de l’image intégrée au courriel est invalide.');
            }
            $mailer->addEmbeddedImage(
                $chemin,
                $image['cid'],
                basename($chemin),
                PHPMailer::ENCODING_BASE64,
                $typeMime
            );
        }

        try {
            $mailer->send();
        } catch (Throwable $exception) {
            $code = preg_match('/\b5\d{2}\b/', $mailer->ErrorInfo) === 1 ? 'SMTP_PERMANENT' : 'SMTP_TEMPORARY';
            error_log('E-mail SMTP non accepté par le serveur (' . $code . ').');
            throw new RuntimeException($code, 0, $exception);
        }

        return trim($mailer->getLastMessageID());
    }

    /** Aucun identifiant SMTP n’est retourné par cette méthode. */
    public function etatConfiguration(): array
    {
        try {
            $configuration = $this->configuration();

            return [
                'configuree' => true,
                'hote' => $configuration['host'],
                'port' => $configuration['port'],
                'chiffrement' => $configuration['encryption'] !== '' ? strtoupper($configuration['encryption']) : 'Aucun',
                'expediteur' => $configuration['from'],
                'nom' => $configuration['name'],
                'erreur' => '',
            ];
        } catch (RuntimeException $exception) {
            return [
                'configuree' => false,
                'hote' => '', 'port' => 0, 'chiffrement' => '', 'expediteur' => '', 'nom' => '',
                'erreur' => $exception->getMessage(),
            ];
        }
    }

    private function configuration(): array
    {
        $hote = trim($this->variable('MAIL_HOST') ?? '');
        $port = filter_var($this->variable('MAIL_PORT') ?? '587', FILTER_VALIDATE_INT);
        $utilisateur = trim($this->variable('MAIL_USERNAME') ?? '');
        $motDePasse = $this->variable('MAIL_PASSWORD') ?? '';
        $chiffrement = strtolower(trim($this->variable('MAIL_ENCRYPTION') ?? 'tls'));
        $expediteur = trim($this->variable('MAIL_FROM_ADDRESS') ?? '');
        $nom = trim($this->variable('MAIL_FROM_NAME') ?? 'La Pharmacie Verte');

        if ($hote === '' || !preg_match('/^[A-Za-z0-9.-]+$/', $hote)
            || $port === false || $port < 1 || $port > 65535
            || filter_var($expediteur, FILTER_VALIDATE_EMAIL) === false
            || ($utilisateur === '') !== ($motDePasse === '')
            || !in_array($chiffrement, ['tls', 'ssl', ''], true)) {
            throw new RuntimeException('La configuration SMTP est incomplète ou invalide.');
        }

        return [
            'host' => $hote,
            'port' => (int) $port,
            'username' => $utilisateur,
            'password' => $motDePasse,
            'encryption' => $chiffrement,
            'from' => $expediteur,
            'name' => preg_replace('/[\r\n\x00-\x1F\x7F]+/', ' ', $nom) ?: 'La Pharmacie Verte',
        ];
    }

    private function variable(string $nom): ?string
    {
        $valeur = $_ENV[$nom] ?? getenv($nom);

        return is_string($valeur) ? $valeur : null;
    }
}
