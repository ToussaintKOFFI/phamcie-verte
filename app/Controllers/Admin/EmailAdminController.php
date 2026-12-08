<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Exceptions\ErreurApplication;
use App\Helpers\AdminAccess;
use App\Helpers\JetonCsrf;
use App\Services\AdministrationAffichage;
use App\Services\EmailQueueService;
use App\Services\EmailCampaignService;
use App\Services\EmailTemplateService;
use App\Services\EmailTrackingService;
use App\Services\EmailWorkerService;
use App\Services\MailService;
use PDO;
use RuntimeException;
use Throwable;

final class EmailAdminController
{
    private const PERMISSION = 'emails.gerer';

    public function tableauBord(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION]);
        $tracking = new EmailTrackingService($connexion);
        $statsEmail = $tracking->statistiques();
        $envoisQuotidiens = $tracking->envoisParJour(14);
        $repartitionEmail = $connexion->query(
            'SELECT categorie, COUNT(*) AS total FROM email_queue GROUP BY categorie ORDER BY total DESC LIMIT 12'
        )->fetchAll(PDO::FETCH_ASSOC);
        $campagnes = (int) $connexion->query("SELECT COUNT(*) FROM campagnes_marketing WHERE canal = 'email'")->fetchColumn();
        $smtp = (new MailService())->etatConfiguration();
        $this->rendre($connexion, $utilisateurId, 'emails/tableau-bord', compact(
            'statsEmail', 'envoisQuotidiens', 'repartitionEmail', 'campagnes', 'smtp'
        ), 'Gestion des e-mails', 'Communication');
    }

    public function historique(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION]);
        $destinataire = $this->filtre('destinataire', 254);
        $categorie = $this->filtre('categorie', 60);
        $statut = $this->filtre('statut', 30);
        $dateDebut = $this->filtre('date_debut', 10);
        $dateFin = $this->filtre('date_fin', 10);
        if (!in_array($statut, ['', 'queued', 'smtp_accepted', 'failed', 'cancelled'], true)
            || ($dateDebut !== '' && !$this->dateValide($dateDebut))
            || ($dateFin !== '' && !$this->dateValide($dateFin))
            || ($dateDebut !== '' && $dateFin !== '' && $dateFin < $dateDebut)) {
            throw new ErreurApplication('Les filtres de l’historique sont invalides.', 422);
        }
        $conditions = [];
        $parametres = [];
        if ($destinataire !== '') {
            $conditions[] = 'destinataire LIKE :destinataire';
            $parametres['destinataire'] = '%' . $destinataire . '%';
        }
        if ($categorie !== '') {
            $conditions[] = 'categorie = :categorie';
            $parametres['categorie'] = $categorie;
        }
        if ($statut !== '') {
            $conditions[] = 'statut = :statut';
            $parametres['statut'] = $statut;
        }
        if ($dateDebut !== '') {
            $conditions[] = 'created_at >= :date_debut';
            $parametres['date_debut'] = $dateDebut . ' 00:00:00';
        }
        if ($dateFin !== '') {
            $conditions[] = 'created_at < :date_fin';
            $parametres['date_fin'] = gmdate('Y-m-d 00:00:00', strtotime($dateFin . ' +1 day'));
        }
        $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
        $compte = $connexion->prepare('SELECT COUNT(*) FROM email_logs' . $where);
        $compte->execute($parametres);
        $totalHistoriqueEmail = (int) $compte->fetchColumn();
        $pageEmail = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        if ($pageEmail === false || $pageEmail < 1 || $pageEmail > 10000) {
            throw new ErreurApplication('La page demandée est invalide.', 422);
        }
        $pageEmail = min($pageEmail, max(1, (int) ceil($totalHistoriqueEmail / 50)));
        $requete = $connexion->prepare(
            'SELECT destinataire, sujet, categorie, template_key, tentative, statut, code_erreur, created_at
             FROM email_logs' . $where . ' ORDER BY created_at DESC, id DESC LIMIT 50 OFFSET ' . (($pageEmail - 1) * 50)
        );
        $requete->execute($parametres);
        $historiqueEmail = $requete->fetchAll(PDO::FETCH_ASSOC);
        $this->rendre($connexion, $utilisateurId, 'emails/historique', compact(
            'historiqueEmail', 'destinataire', 'categorie', 'statut', 'dateDebut', 'dateFin', 'pageEmail', 'totalHistoriqueEmail'
        ), 'Historique des e-mails', 'Communication');
    }

    public function modeles(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION]);
        $service = new EmailTemplateService($connexion);
        $modelesEmail = $service->catalogue();
        $cleSelectionnee = $this->filtre('key', 80);
        $modeleEmail = null;
        foreach ($modelesEmail as $modele) {
            if ($modele['key'] === $cleSelectionnee) {
                $modeleEmail = $modele;
                break;
            }
        }
        $modeleEmail ??= $modelesEmail[0] ?? null;
        $modeleEmailApercu = null;
        if ($modeleEmail !== null && $modeleEmail['actif']) {
            $exemples = array_fill_keys($modeleEmail['variables'], 'Exemple');
            foreach ($exemples as $cle => $_valeur) {
                if (str_starts_with($cle, 'lien_')) {
                    $exemples[$cle] = 'https://example.invalid/aperçu';
                }
            }
            if ($modeleEmail['key'] === 'relance_panier') {
                $exemples['articles'] = 'Exemple de produit × 1 : 2 500 XOF';
                $exemples['articles_detail'] = [['nom' => 'Exemple de produit', 'quantite' => 1, 'prix_unitaire' => 2500]];
            }
            $modeleEmailApercu = (new EmailTemplateService($connexion))->rendre($modeleEmail['key'], $exemples);
        }
        $this->rendre($connexion, $utilisateurId, 'emails/modeles', compact('modelesEmail', 'modeleEmail', 'modeleEmailApercu'), 'Modèles d’e-mails', 'Communication');
    }

    public function enregistrerModele(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION]);
        $this->verifierPost();
        try {
            (new EmailTemplateService($connexion))->enregistrer(
                $this->postTexte('key', 80),
                $this->postTexte('sujet', 255),
                $this->postTexte('contenu', 20000),
                $utilisateurId
            );
            $_SESSION['message_admin'] = 'Le modèle d’e-mail a été enregistré.';
        } catch (RuntimeException $exception) {
            throw new ErreurApplication($exception->getMessage(), 422);
        }
        $this->rediriger('/admin/emails/modeles?key=' . rawurlencode($this->postTexte('key', 80)));
    }

    public function statutModele(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION]);
        $this->verifierPost();
        $key = $this->postTexte('key', 80);
        $actif = ($_POST['actif'] ?? '') === '1';
        try {
            (new EmailTemplateService($connexion))->definirActif($key, $actif, $utilisateurId);
        } catch (RuntimeException $exception) {
            throw new ErreurApplication($exception->getMessage(), 422);
        }
        $_SESSION['message_admin'] = $actif ? 'Le modèle est actif.' : 'Le modèle est désactivé.';
        $this->rediriger('/admin/emails/modeles?key=' . rawurlencode($key));
    }

    public function automatisations(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION]);
        $automatisationsEmail = $connexion->query(
            'SELECT event_key, libelle, actif, delai_minutes FROM email_automations ORDER BY libelle'
        )->fetchAll(PDO::FETCH_ASSOC);
        foreach ($automatisationsEmail as &$automatisation) {
            $automatisation['transactionnel'] = EmailQueueService::evenementTransactionnel(
                (string) $automatisation['event_key']
            );
        }
        unset($automatisation);
        $this->rendre($connexion, $utilisateurId, 'emails/automatisations', compact('automatisationsEmail'), 'Automatisations e-mail', 'Communication');
    }

    public function modifierAutomatisation(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION]);
        $this->verifierPost();
        $key = $this->postTexte('key', 80);
        $delai = filter_var($_POST['delai_minutes'] ?? 0, FILTER_VALIDATE_INT);
        if (!preg_match('/^[a-z0-9_]{2,80}$/', $key) || $delai === false || $delai < 0 || $delai > 43200) {
            throw new ErreurApplication('Les paramètres de l’automatisation sont invalides.', 422);
        }
        $actif = ($_POST['actif'] ?? '') === '1' ? 1 : 0;
        if (EmailQueueService::evenementTransactionnel($key)) {
            $delai = 0;
            $actif = 1;
        }
        $update = $connexion->prepare(
            'UPDATE email_automations SET actif = :actif, delai_minutes = :delai WHERE event_key = :event'
        );
        $update->execute(['actif' => $actif, 'delai' => $delai, 'event' => $key]);
        if ($update->rowCount() < 1) {
            $check = $connexion->prepare('SELECT COUNT(*) FROM email_automations WHERE event_key = :event');
            $check->execute(['event' => $key]);
            if ((int) $check->fetchColumn() === 0) {
                throw new ErreurApplication('Automatisation introuvable.', 404);
            }
        }
        $_SESSION['message_admin'] = 'L’automatisation a été mise à jour.';
        $this->rediriger('/admin/emails/automatisations');
    }

    public function configurationSmtp(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION]);
        $smtp = (new MailService())->etatConfiguration();
        $this->rendre($connexion, $utilisateurId, 'emails/configuration', compact('smtp'), 'Configuration SMTP', 'Communication');
    }

    public function campagnes(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION]);
        $campagnesEmail = $connexion->query(
            "SELECT campagne.id, campagne.nom, campagne.contenu, campagne.segment, campagne.statut,
                    campagne.date_programmee, campagne.envoyee_le, campagne.created_at,
                    COUNT(queue.id) AS total_destinataires,
                    SUM(queue.statut = 'sent') AS acceptes_smtp,
                    SUM(queue.statut = 'failed') AS echecs,
                    SUM(queue.statut IN ('pending','processing')) AS en_attente
             FROM campagnes_marketing campagne
             LEFT JOIN email_queue queue ON queue.campagne_id = campagne.id
             WHERE campagne.canal = 'email'
             GROUP BY campagne.id ORDER BY campagne.created_at DESC LIMIT 100"
        )->fetchAll(PDO::FETCH_ASSOC);
        foreach ($campagnesEmail as &$campagne) {
            $campagne['segment'] = is_array(json_decode((string) $campagne['segment'], true))
                ? json_decode((string) $campagne['segment'], true)
                : [];
        }
        unset($campagne);
        $this->rendre($connexion, $utilisateurId, 'emails/campagnes', compact('campagnesEmail'), 'Campagnes commerciales', 'Communication');
    }

    public function creerCampagne(): void
    {
        $connexion = Database::connexion();
        AdminAccess::exiger($connexion, [self::PERMISSION]);
        $this->verifierPost();
        try {
            (new EmailCampaignService($connexion))->creer(
                $this->postTexte('nom', 200),
                $this->postTexte('sujet', 255),
                $this->postTexte('contenu', 20000),
                $this->postTexte('categorie', 60),
                $this->postTexte('date_programmee', 16) ?: null
            );
            $_SESSION['message_admin'] = 'La campagne a été enregistrée. Les destinataires seront pris en compte uniquement avec un consentement actif.';
        } catch (RuntimeException $exception) {
            throw new ErreurApplication($exception->getMessage(), 422);
        }
        $this->rediriger('/admin/emails/campagnes');
    }

    public function annulerCampagne(): void
    {
        $connexion = Database::connexion();
        AdminAccess::exiger($connexion, [self::PERMISSION]);
        $this->verifierPost();
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            throw new ErreurApplication('La campagne est invalide.', 422);
        }
        if (!(new EmailCampaignService($connexion))->annuler((int) $id)) {
            throw new ErreurApplication('Cette campagne ne peut plus être annulée.', 409);
        }
        $_SESSION['message_admin'] = 'La campagne et ses e-mails en attente ont été annulés.';
        $this->rediriger('/admin/emails/campagnes');
    }

    public function testerSmtp(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION]);
        $this->verifierPost();
        $email = $this->postTexte('email', 254);
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new ErreurApplication('Saisissez une adresse de test valide.', 422);
        }
        $profil = $connexion->prepare('SELECT prenom, nom FROM utilisateurs WHERE id = :id LIMIT 1');
        $profil->execute(['id' => $utilisateurId]);
        $administrateur = $profil->fetch(PDO::FETCH_ASSOC) ?: ['prenom' => 'Administration', 'nom' => ''];
        try {
            $queueId = (new EmailQueueService($connexion))->mettreEnFile(
                $email,
                'test_smtp',
                ['email' => $email, 'administrateur' => trim($administrateur['prenom'] . ' ' . $administrateur['nom'])],
                'transactionnel',
                $utilisateurId,
                hash('sha256', 'smtp-test|' . $utilisateurId . '|' . bin2hex(random_bytes(16)))
            );
            if ($queueId === null) {
                throw new RuntimeException('Le message de test n’a pas été mis en file.');
            }
            (new EmailWorkerService($connexion))->traiterIdentifiant($queueId);
            $status = $connexion->prepare('SELECT statut FROM email_queue WHERE id = :id');
            $status->execute(['id' => $queueId]);
            $_SESSION['message_admin'] = $status->fetchColumn() === 'sent'
                ? 'Le serveur SMTP a accepté le courriel de test.'
                : 'Le courriel de test a échoué. Consultez l’historique pour vérifier le statut.';
        } catch (Throwable $exception) {
            throw new ErreurApplication('Le test SMTP a échoué : la configuration doit être vérifiée.', 422);
        }
        $this->rediriger('/admin/emails/configuration');
    }

    private function rendre(PDO $connexion, int $utilisateurId, string $vue, array $variables, string $titre, string $espace): void
    {
        AdministrationAffichage::rendre($connexion, $utilisateurId, $vue, $variables, $titre, $espace, ['admin-modules.css']);
    }

    private function verifierPost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
            throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 419);
        }
    }

    private function postTexte(string $cle, int $maximum): string
    {
        $valeur = $_POST[$cle] ?? '';
        if (!is_string($valeur) || strlen($valeur) > $maximum) {
            throw new ErreurApplication('Un champ du formulaire est invalide.', 422);
        }

        return trim($valeur);
    }

    private function filtre(string $cle, int $maximum): string
    {
        $valeur = $_GET[$cle] ?? '';
        if (!is_string($valeur) || strlen($valeur) > $maximum) {
            throw new ErreurApplication('Un filtre est invalide.', 422);
        }

        return trim($valeur);
    }

    private function dateValide(string $date): bool
    {
        $objet = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $erreurs = \DateTimeImmutable::getLastErrors();

        return $objet !== false && $objet->format('Y-m-d') === $date
            && ($erreurs === false || ($erreurs['warning_count'] === 0 && $erreurs['error_count'] === 0));
    }

    private function rediriger(string $url): never
    {
        header('Location: ' . \App\Helpers\Html::url($url), true, 303);
        exit;
    }
}
