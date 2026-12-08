<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use Throwable;

final class EmailWorkerService
{
    private readonly EmailQueueService $file;
    private readonly EmailTemplateService $modeles;
    private readonly EmailTrackingService $suivi;
    private readonly MailService $mail;

    public function __construct(private readonly PDO $connexion)
    {
        $this->file = new EmailQueueService($connexion);
        $this->modeles = new EmailTemplateService($connexion);
        $this->suivi = new EmailTrackingService($connexion);
        $this->mail = new MailService();
    }

    public function traiterSuivant(?int $id = null): bool
    {
        $tache = $this->file->reserverSuivant($id);
        if ($tache === null) {
            return false;
        }
        $tache['sujet_personnalise'] = (string) ($tache['sujet_personnalise'] ?? $tache['template_key']);
        try {
            if (!$this->file->autorisationCommerciale((string) $tache['destinataire'], (string) $tache['categorie'])) {
                $this->file->terminer($tache, 'cancelled', null, 'consentement_absent');
                return true;
            }
            $donnees = json_decode((string) $tache['donnees'], true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($donnees)) {
                $donnees = [];
            }
            $imagesIntegrees = $this->imagesNouveauProduit((string) $tache['template_key'], $donnees);
            if ((string) $tache['template_key'] === 'reinitialisation_mot_de_passe') {
                $expirationOtp = is_string($donnees['_otp_expire_le'] ?? null)
                    ? strtotime($donnees['_otp_expire_le'] . ' UTC')
                    : false;
                if ($expirationOtp === false || $expirationOtp <= time()
                    || !preg_match('/^[0-9]{6}$/D', (string) ($donnees['code_otp'] ?? ''))) {
                    $this->file->terminer($tache, 'cancelled', null, 'code_otp_expire');
                    return true;
                }
            }
            if ((string) $tache['categorie'] !== 'transactionnel') {
                $donnees['lien_desabonnement'] = $this->suivi->lienDesabonnement(
                    (string) $tache['destinataire'],
                    (string) $tache['categorie'],
                    $tache['utilisateur_id'] !== null ? (int) $tache['utilisateur_id'] : null
                );
            }
            $message = $this->modeles->rendre(
                (string) $tache['template_key'],
                $donnees,
                $tache['sujet_personnalise'] !== (string) $tache['template_key'] ? $tache['sujet_personnalise'] : null
            );
            $tache['sujet_personnalise'] = $message['subject'];
            $messageId = $this->mail->envoyer(
                (string) $tache['destinataire'],
                $message['subject'],
                $message['html'],
                $message['text'],
                is_array($donnees['pieces_jointes'] ?? null) ? $donnees['pieces_jointes'] : [],
                $imagesIntegrees
            );
            $this->file->terminer($tache, 'sent', $messageId !== '' ? $messageId : null);
        } catch (Throwable $exception) {
            $echecPermanent = in_array($exception->getMessage(), ['SMTP_PERMANENT', 'SMTP_INVALID_RECIPIENT'], true)
                || str_contains($exception->getMessage(), 'modèle')
                || str_contains($exception->getMessage(), 'configuration SMTP');
            $terminale = $echecPermanent || (int) $tache['tentatives'] >= (int) $tache['tentatives_max'];
            $code = match (true) {
                $exception->getMessage() === 'SMTP_PERMANENT' => 'smtp_refus_permanent',
                $exception->getMessage() === 'SMTP_INVALID_RECIPIENT' => 'destinataire_invalide',
                str_contains($exception->getMessage(), 'modèle') => 'modele_indisponible',
                str_contains($exception->getMessage(), 'configuration SMTP') => 'configuration_smtp_invalide',
                default => 'echec_smtp',
            };
            error_log('Traitement d’un e-mail en échec (' . $code . ').');
            $this->file->terminer($tache, $terminale ? 'failed' : 'pending', null, $code);
        }

        return true;
    }

    public function traiterIdentifiant(int $id): bool
    {
        return $id > 0 && $this->traiterSuivant($id);
    }

    public function traiterLot(int $limite = 25): int
    {
        $limite = max(1, min(500, $limite));
        $traites = 0;
        while ($traites < $limite && $this->traiterSuivant()) {
            $traites++;
        }

        return $traites;
    }

    private function imagesNouveauProduit(string $template, array &$donnees): array
    {
        if ($template !== 'nouveau_produit') {
            return [];
        }
        $chemin = $donnees['image_produit'] ?? '';
        if (!is_string($chemin) || $chemin === '') {
            return [];
        }
        if (!preg_match('#^/uploads/produits/[a-f0-9]{32}\.(jpg|png|webp)$#D', $chemin, $correspondance)) {
            $donnees['image_produit'] = '';
            error_log('Image d’un nouveau produit ignorée (chemin invalide).');
            return [];
        }

        $racine = realpath(dirname(__DIR__, 2) . '/public/uploads/produits');
        $image = $racine !== false ? realpath($racine . DIRECTORY_SEPARATOR . basename($chemin)) : false;
        $typesAutorises = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        $typeMime = $image !== false ? (new \finfo(FILEINFO_MIME_TYPE))->file($image) : false;
        if ($image === false || $racine === false
            || !str_starts_with($image, $racine . DIRECTORY_SEPARATOR)
            || !is_file($image) || !is_readable($image)
            || $typeMime !== $typesAutorises[$correspondance[1]]) {
            $donnees['image_produit'] = '';
            error_log('Image d’un nouveau produit ignorée (fichier absent ou type invalide).');
            return [];
        }

        return [['path' => $image, 'cid' => 'nouveau-produit-image']];
    }
}
