<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Html;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use Throwable;

final class RelanceService
{
    public function __construct(private readonly PDO $connexion)
    {
    }

    public function traiterAutomatisations(): array
    {
        return [
            'paniers' => $this->traiterRelancesPaniers(),
            'formations' => $this->traiterRappelsFormations(),
        ];
    }

    public function traiterRelancesPaniers(): int
    {
        $this->connexion->exec(
            "UPDATE paniers_abandonnes SET statut = 'expire'
             WHERE statut = 'a_reprendre' AND created_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 7 DAY)"
        );
        $candidats = $this->connexion->query(
            "SELECT panier.id, panier.utilisateur_id
             FROM paniers panier
             INNER JOIN utilisateurs utilisateur ON utilisateur.id = panier.utilisateur_id AND utilisateur.statut = 'actif'
             INNER JOIN email_preferences preference ON preference.email = utilisateur.email
               AND preference.categorie = 'promotions' AND preference.actif = 1
             WHERE panier.statut = 'actif'
               AND panier.updated_at <= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 HOUR)
               AND EXISTS (SELECT 1 FROM panier_articles article WHERE article.panier_id = panier.id)
               AND NOT EXISTS (
                 SELECT 1 FROM paniers_abandonnes abandon
                 WHERE abandon.panier_id = panier.id AND abandon.statut = 'a_reprendre'
               )
             ORDER BY panier.updated_at LIMIT 200"
        )->fetchAll(PDO::FETCH_ASSOC);

        $nouveaux = [];
        foreach ($candidats as $candidat) {
            $this->connexion->beginTransaction();
            try {
                $verrou = $this->connexion->prepare(
                    "SELECT panier.id
                     FROM paniers panier
                     INNER JOIN email_preferences preference ON preference.email = (
                       SELECT email FROM utilisateurs WHERE id = panier.utilisateur_id
                     ) AND preference.categorie = 'promotions' AND preference.actif = 1
                     WHERE panier.id = :id AND panier.statut = 'actif'
                       AND panier.updated_at <= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 HOUR)
                       AND NOT EXISTS (SELECT 1 FROM paniers_abandonnes abandon
                         WHERE abandon.panier_id = panier.id AND abandon.statut = 'a_reprendre')
                     LIMIT 1 FOR UPDATE"
                );
                $verrou->execute(['id' => (int) $candidat['id']]);
                if ($verrou->fetchColumn() === false) {
                    $this->connexion->commit();
                    continue;
                }
                $insert = $this->connexion->prepare(
                    "INSERT INTO paniers_abandonnes (panier_id, utilisateur_id, statut)
                     VALUES (:panier, :utilisateur, 'a_reprendre')"
                );
                $insert->execute([
                    'panier' => (int) $candidat['id'],
                    'utilisateur' => (int) $candidat['utilisateur_id'],
                ]);
                $nouveaux[] = (int) $this->connexion->lastInsertId();
                $this->connexion->commit();
            } catch (Throwable $exception) {
                if ($this->connexion->inTransaction()) {
                    $this->connexion->rollBack();
                }
                throw $exception;
            }
        }

        $filees = 0;
        foreach ($nouveaux as $abandonId) {
            $filees += $this->mettreEnFileRelancePanier($abandonId, 1) ? 1 : 0;
        }

        $aReprendre = $this->connexion->query(
            "SELECT id, created_at, relance_1_envoyee_le, relance_2_envoyee_le
             FROM paniers_abandonnes WHERE statut = 'a_reprendre' ORDER BY id LIMIT 500"
        )->fetchAll(PDO::FETCH_ASSOC);
        $maintenant = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        foreach ($aReprendre as $abandon) {
            $created = new DateTimeImmutable((string) $abandon['created_at'], new DateTimeZone('UTC'));
            if ($abandon['relance_1_envoyee_le'] !== null && $abandon['relance_2_envoyee_le'] === null
                && $maintenant >= $created->modify('+24 hours')) {
                $filees += $this->mettreEnFileRelancePanier((int) $abandon['id'], 2) ? 1 : 0;
            } elseif ($abandon['relance_2_envoyee_le'] !== null && $maintenant >= $created->modify('+72 hours')) {
                $filees += $this->mettreEnFileRelancePanier((int) $abandon['id'], 3) ? 1 : 0;
            }
        }

        return $filees;
    }

    public function traiterRappelsFormations(): int
    {
        $inscriptions = $this->connexion->query(
            "SELECT inscription.id AS inscription_id, inscription.utilisateur_id,
                    utilisateur.email, utilisateur.prenom, formation.titre AS formation,
                    formation.duree_heures, session.id AS session_id, session.date_debut,
                    session.lieu, session.lien_visioconference
             FROM inscriptions_formations inscription
             INNER JOIN utilisateurs utilisateur ON utilisateur.id = inscription.utilisateur_id AND utilisateur.statut = 'actif'
             INNER JOIN formations formation ON formation.id = inscription.formation_id
             INNER JOIN sessions_formation session ON session.id = inscription.session_id
             WHERE inscription.statut = 'confirmee'
               AND session.statut IN ('ouverte','planifiee')
               AND session.date_debut >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 6 HOUR)
             ORDER BY session.date_debut LIMIT 1000"
        )->fetchAll(PDO::FETCH_ASSOC);
        $maintenant = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $delais = ['7j' => 7 * 86400, '3j' => 3 * 86400, '24h' => 86400, 'jour' => 0];
        $filees = 0;
        foreach ($inscriptions as $inscription) {
            $debut = new DateTimeImmutable((string) $inscription['date_debut'], new DateTimeZone('UTC'));
            foreach ($delais as $etiquette => $secondes) {
                $echeance = $debut->modify('-' . $secondes . ' seconds');
                if ($maintenant < $echeance || $maintenant > $echeance->modify('+6 hours')) {
                    continue;
                }
                $lieu = trim((string) ($inscription['lieu'] ?? ''));
                if (!empty($inscription['lien_visioconference'])) {
                    $lieu = trim($lieu . ' · ' . $inscription['lien_visioconference'], ' ·');
                }
                $queueId = (new EmailQueueService($this->connexion))->mettreEnFile(
                    (string) $inscription['email'],
                    'rappel_formation',
                    [
                        'prenom' => (string) $inscription['prenom'],
                        'formation' => (string) $inscription['formation'],
                        'date_debut' => $debut->format('d/m/Y'),
                        'heure_debut' => $debut->format('H:i') . ' UTC',
                        'lieu' => $lieu !== '' ? $lieu : 'Les informations pratiques seront communiquées par l’équipe.',
                        'duree' => (int) $inscription['duree_heures'] . ' h',
                        'lien_compte' => $this->urlBase() . '/client',
                    ],
                    'transactionnel',
                    (int) $inscription['utilisateur_id'],
                    hash('sha256', 'formation:' . (int) $inscription['inscription_id'] . ':' . (int) $inscription['session_id'] . ':' . $etiquette)
                );
                $filees += $queueId !== null ? 1 : 0;
            }
        }

        return $filees;
    }

    private function mettreEnFileRelancePanier(int $abandonId, int $sequence): bool
    {
        $this->connexion->beginTransaction();
        try {
            $requete = $this->connexion->prepare(
                "SELECT abandon.id, abandon.panier_id, abandon.utilisateur_id,
                        utilisateur.email, utilisateur.prenom
                 FROM paniers_abandonnes abandon
                 INNER JOIN paniers panier ON panier.id = abandon.panier_id AND panier.statut = 'actif'
                 INNER JOIN utilisateurs utilisateur ON utilisateur.id = abandon.utilisateur_id AND utilisateur.statut = 'actif'
                 INNER JOIN email_preferences preference ON preference.email = utilisateur.email
                   AND preference.categorie = 'promotions' AND preference.actif = 1
                 WHERE abandon.id = :id AND abandon.statut = 'a_reprendre'
                 LIMIT 1 FOR UPDATE"
            );
            $requete->execute(['id' => $abandonId]);
            $abandon = $requete->fetch(PDO::FETCH_ASSOC);
            if (!$abandon) {
                $this->connexion->commit();
                return false;
            }
            $items = $this->connexion->prepare(
                'SELECT article.quantite, article.prix_unitaire, produit.nom,
                        (SELECT image.chemin_image FROM produit_images image
                         WHERE image.produit_id = produit.id ORDER BY image.est_principale DESC, image.ordre, image.id LIMIT 1) AS image
                 FROM panier_articles article
                 INNER JOIN produits produit ON produit.id = article.produit_id AND produit.statut = \'publie\'
                 WHERE article.panier_id = :panier ORDER BY article.id'
            );
            $items->execute(['panier' => (int) $abandon['panier_id']]);
            $articles = $items->fetchAll(PDO::FETCH_ASSOC);
            if (!$articles) {
                $this->connexion->prepare("UPDATE paniers_abandonnes SET statut = 'expire' WHERE id = :id")
                    ->execute(['id' => $abandonId]);
                $this->connexion->commit();
                return false;
            }
            $total = 0.0;
            $lignes = [];
            foreach ($articles as &$article) {
                $article['quantite'] = (int) $article['quantite'];
                $article['prix_unitaire'] = (float) $article['prix_unitaire'];
                $total += $article['prix_unitaire'] * $article['quantite'];
                $lignes[] = '- ' . $article['nom'] . ' × ' . $article['quantite'] . ' : '
                    . number_format($article['prix_unitaire'], 0, ',', ' ') . ' XOF';
            }
            unset($article);
            $urlPanier = $this->urlBase() . '/client/connexion?retour=panier';
            $queueId = (new EmailQueueService($this->connexion))->mettreEnFile(
                (string) $abandon['email'],
                'relance_panier',
                [
                    'prenom' => (string) $abandon['prenom'],
                    'articles' => implode("\n", $lignes),
                    'articles_detail' => $articles,
                    'total' => number_format($total, 0, ',', ' ') . ' XOF',
                    'lien_panier' => $urlPanier,
                    '_panier_abandonne_id' => $abandonId,
                    '_relance_sequence' => $sequence,
                ],
                'promotions',
                (int) $abandon['utilisateur_id'],
                hash('sha256', 'panier-abandon:' . $abandonId . ':relance:' . $sequence)
            );
            $this->connexion->commit();

            return $queueId !== null;
        } catch (Throwable $exception) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $exception;
        }
    }

    private function urlBase(): string
    {
        return rtrim((string) ($_ENV['APP_URL'] ?? getenv('APP_URL') ?: ''), '/');
    }
}
