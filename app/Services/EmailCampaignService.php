<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use RuntimeException;
use Throwable;

final class EmailCampaignService
{
    private const CATEGORIES = ['produits', 'livres', 'formations', 'actualites', 'promotions', 'evenements', 'conseils', 'newsletter'];

    public function __construct(private readonly PDO $connexion)
    {
    }

    public function creer(string $nom, string $sujet, string $contenu, string $categorie, ?string $dateProgrammee = null): int
    {
        $nom = trim($nom);
        $sujet = trim($sujet);
        $contenu = trim($contenu);
        if ($nom === '' || strlen($nom) > 200 || $sujet === '' || strlen($sujet) > 255
            || $contenu === '' || strlen($contenu) > 20000 || !in_array($categorie, self::CATEGORIES, true)) {
            throw new RuntimeException('Les champs de la campagne sont invalides.');
        }
        $date = EmailDatePlanificationService::normaliser($dateProgrammee) ?? gmdate('Y-m-d H:i:s');
        $segment = json_encode(['categorie' => $categorie, 'sujet' => $sujet], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $insert = $this->connexion->prepare(
            "INSERT INTO campagnes_marketing (nom, canal, contenu, segment, statut, date_programmee)
             VALUES (:nom, 'email', :contenu, :segment, 'programme', :date)"
        );
        $insert->execute(['nom' => $nom, 'contenu' => $contenu, 'segment' => $segment, 'date' => $date]);
        $id = (int) $this->connexion->lastInsertId();
        if ($date <= gmdate('Y-m-d H:i:s')) {
            $this->traiterIdentifiant($id);
        }

        return $id;
    }

    public function traiterProgrammee(int $limite = 20): int
    {
        $limite = max(1, min(100, $limite));
        $requete = $this->connexion->query(
            "SELECT id FROM campagnes_marketing
             WHERE canal = 'email' AND statut = 'programme' AND date_programmee <= UTC_TIMESTAMP()
             ORDER BY date_programmee, id LIMIT " . $limite
        );
        $traites = 0;
        foreach ($requete->fetchAll(PDO::FETCH_COLUMN) as $id) {
            if ($this->traiterIdentifiant((int) $id)) {
                $traites++;
            }
        }

        return $traites;
    }

    public function notifierPublication(
        string $template,
        string $categorie,
        array $donnees,
        string $evenement,
        ?string $dateProgrammee = null
    ): int {
        if (!in_array($template, ['nouveau_produit', 'nouvelle_formation'], true)
            || !in_array($categorie, self::CATEGORIES, true)
            || $evenement === '') {
            throw new RuntimeException('L’événement de publication est invalide.');
        }
        $file = new EmailQueueService($this->connexion);
        $nombre = 0;
        foreach ($this->destinataires($categorie) as $destinataire) {
            $queueId = $file->mettreEnFile(
                $destinataire['email'],
                $template,
                array_merge($donnees, ['prenom' => $destinataire['prenom'], '_evenement' => $evenement]),
                $categorie,
                $destinataire['utilisateur_id'],
                hash('sha256', 'publication:' . $evenement . ':' . $template . ':' . $destinataire['email']),
                null,
                $dateProgrammee
            );
            $nombre += $queueId !== null ? 1 : 0;
        }

        return $nombre;
    }

    public function reprogrammerPublication(string $template, string $categorie, string $evenement, ?string $dateProgrammee): int
    {
        if (!in_array($template, ['nouveau_produit', 'nouvelle_formation'], true)
            || !in_array($categorie, self::CATEGORIES, true)
            || $evenement === '') {
            throw new RuntimeException('L’événement de publication est invalide.');
        }
        $expressionEvenement = $this->connexion->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite'
            ? "json_extract(donnees, '$._evenement')"
            : "JSON_UNQUOTE(JSON_EXTRACT(donnees, '$._evenement'))";
        $requete = $this->connexion->prepare(
            "UPDATE email_queue
             SET disponible_le = :disponible
             WHERE categorie = :categorie AND template_key = :template AND statut = 'pending'
               AND {$expressionEvenement} = :evenement"
        );
        $requete->execute([
            'disponible' => $dateProgrammee ?? gmdate('Y-m-d H:i:s'),
            'categorie' => $categorie,
            'template' => $template,
            'evenement' => $evenement,
        ]);

        return $requete->rowCount();
    }

    public function traiterIdentifiant(int $id): bool
    {
        $this->connexion->beginTransaction();
        try {
            $campagne = $this->connexion->prepare(
                "SELECT id, nom, contenu, segment FROM campagnes_marketing
                 WHERE id = :id AND canal = 'email' AND statut = 'programme'
                   AND date_programmee <= UTC_TIMESTAMP() LIMIT 1 FOR UPDATE"
            );
            $campagne->execute(['id' => $id]);
            $ligne = $campagne->fetch(PDO::FETCH_ASSOC);
            if (!$ligne) {
                $this->connexion->commit();
                return false;
            }
            $segment = json_decode((string) $ligne['segment'], true);
            $categorie = is_array($segment) ? (string) ($segment['categorie'] ?? '') : '';
            $sujet = is_array($segment) ? (string) ($segment['sujet'] ?? $ligne['nom']) : (string) $ligne['nom'];
            if (!in_array($categorie, self::CATEGORIES, true)) {
                throw new RuntimeException('La catégorie de la campagne est invalide.');
            }
            $destinataires = $this->destinataires($categorie);
            if (!$destinataires) {
                $segment['traitement'] = 'Aucun destinataire avec un consentement actif.';
                $this->connexion->prepare(
                    "UPDATE campagnes_marketing SET statut = 'brouillon', segment = :segment WHERE id = :id"
                )->execute([
                    'segment' => json_encode($segment, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'id' => $id,
                ]);
                $this->connexion->commit();
                return true;
            }
            $file = new EmailQueueService($this->connexion);
            $ajoutes = 0;
            foreach ($destinataires as $destinataire) {
                $queueId = $file->mettreEnFile(
                    $destinataire['email'],
                    'campagne_information',
                    [
                        'prenom' => $destinataire['prenom'],
                        'sujet' => $sujet,
                        'contenu' => (string) $ligne['contenu'],
                        'lien_desabonnement' => '',
                    ],
                    $categorie,
                    $destinataire['utilisateur_id'],
                    hash('sha256', 'campagne:' . $id . ':' . $destinataire['email']),
                    $sujet,
                    null,
                    $id
                );
                $ajoutes += $queueId !== null ? 1 : 0;
            }
            if ($ajoutes === 0) {
                $segment['traitement'] = 'Aucun destinataire avec un consentement actif.';
                $this->connexion->prepare(
                    "UPDATE campagnes_marketing SET statut = 'brouillon', segment = :segment WHERE id = :id"
                )->execute([
                    'segment' => json_encode($segment, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'id' => $id,
                ]);
            } else {
                $this->connexion->prepare(
                    "UPDATE campagnes_marketing SET statut = 'en_file' WHERE id = :id"
                )->execute(['id' => $id]);
            }
            $this->connexion->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $exception;
        }
    }

    public function annuler(int $id): bool
    {
        $this->connexion->beginTransaction();
        try {
            $verrou = $this->connexion->prepare(
                "SELECT id FROM campagnes_marketing WHERE id = :id AND canal = 'email'
                 AND statut IN ('programme','en_file') LIMIT 1 FOR UPDATE"
            );
            $verrou->execute(['id' => $id]);
            if ($verrou->fetchColumn() === false) {
                $this->connexion->rollBack();
                return false;
            }
            $this->connexion->exec(
                "INSERT INTO email_logs (queue_id, destinataire, sujet, categorie, template_key, tentative, statut, code_erreur)
                 SELECT id, destinataire, COALESCE(sujet_personnalise, template_key), categorie, template_key,
                        tentatives, 'cancelled', 'campagne_annulee'
                 FROM email_queue WHERE campagne_id = " . (int) $id . " AND statut = 'pending'"
            );
            $this->connexion->prepare(
                "UPDATE email_queue SET statut = 'cancelled', derniere_erreur = 'campagne_annulee'
                 WHERE campagne_id = :id AND statut = 'pending'"
            )->execute(['id' => $id]);
            $this->connexion->prepare(
                "UPDATE campagnes_marketing SET statut = 'annulee' WHERE id = :id"
            )->execute(['id' => $id]);
            $this->connexion->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $exception;
        }
    }

    private function destinataires(string $categorie): array
    {
        if ($categorie === 'newsletter') {
            $sql = "SELECT newsletter.email, COALESCE(utilisateur.id, preference.utilisateur_id) AS utilisateur_id,
                           COALESCE(utilisateur.prenom, newsletter.nom, '') AS prenom
                    FROM newsletter
                    LEFT JOIN utilisateurs utilisateur ON utilisateur.email = newsletter.email AND utilisateur.statut = 'actif'
                    LEFT JOIN email_preferences preference ON preference.email = newsletter.email
                      AND preference.categorie = 'newsletter' AND preference.actif = 1
                    WHERE newsletter.statut = 'actif'
                      AND NOT EXISTS (SELECT 1 FROM email_preferences retrait
                        WHERE retrait.email = newsletter.email AND retrait.categorie = 'newsletter' AND retrait.actif = 0)
                    UNION
                    SELECT preference.email, preference.utilisateur_id, COALESCE(utilisateur.prenom, '')
                    FROM email_preferences preference
                    LEFT JOIN utilisateurs utilisateur ON utilisateur.id = preference.utilisateur_id
                    WHERE preference.categorie = 'newsletter' AND preference.actif = 1
                      AND NOT EXISTS (SELECT 1 FROM newsletter retiree
                        WHERE retiree.email = preference.email AND retiree.statut = 'desinscrit')
                      AND (preference.utilisateur_id IS NULL OR utilisateur.statut = 'actif')";
            $requete = $this->connexion->query($sql);
        } else {
            $requete = $this->connexion->prepare(
                "SELECT preference.email, preference.utilisateur_id, COALESCE(utilisateur.prenom, '') AS prenom
                 FROM email_preferences preference
                 LEFT JOIN utilisateurs utilisateur ON utilisateur.id = preference.utilisateur_id
                 WHERE preference.categorie = :categorie AND preference.actif = 1
                   AND (preference.utilisateur_id IS NULL OR utilisateur.statut = 'actif')"
            );
            $requete->execute(['categorie' => $categorie]);
        }
        $destinataires = [];
        foreach ($requete->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
            $email = strtolower((string) $ligne['email']);
            if (filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
                $destinataires[$email] = [
                    'email' => $email,
                    'utilisateur_id' => $ligne['utilisateur_id'] !== null ? (int) $ligne['utilisateur_id'] : null,
                    'prenom' => (string) ($ligne['prenom'] ?? ''),
                ];
            }
            if (count($destinataires) >= 5000) {
                break;
            }
        }

        return array_values($destinataires);
    }
}
