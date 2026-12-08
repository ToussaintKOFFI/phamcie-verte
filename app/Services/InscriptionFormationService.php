<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ErreurApplication;
use PDO;
use Throwable;

final class InscriptionFormationService
{
    public function __construct(private readonly PDO $connexion)
    {
    }

    public function inscrire(int $utilisateurId, int $formationId, ?int $sessionId = null): int
    {
        if ($utilisateurId < 1 || $formationId < 1) {
            throw new ErreurApplication('Inscription invalide.', 422);
        }

        $transactionLocale = !$this->connexion->inTransaction();
        if ($transactionLocale) {
            $this->connexion->beginTransaction();
        }
        try {
            $formation = $this->connexion->prepare(
                "SELECT id, prix, statut
                 FROM formations
                 WHERE id = :id
                 FOR UPDATE"
            );
            $formation->execute(['id' => $formationId]);
            $formationData = $formation->fetch();
            if (!$formationData || $formationData['statut'] !== 'publie') {
                throw new ErreurApplication('Cette formation n’est pas disponible.', 404);
            }
            if ((float) $formationData['prix'] > 0) {
                EtatCheckout::exigerOuvert();
            }

            if ($sessionId === null) {
                $existe = $this->connexion->prepare(
                    'SELECT id
                     FROM inscriptions_formations
                     WHERE utilisateur_id = :utilisateur_id
                       AND formation_id = :formation_id
                       AND session_id IS NULL
                     LIMIT 1
                     FOR UPDATE'
                );
                $existe->execute([
                    'utilisateur_id' => $utilisateurId,
                    'formation_id' => $formationId,
                ]);
            } else {
                $existe = $this->connexion->prepare(
                    'SELECT id
                     FROM inscriptions_formations
                     WHERE utilisateur_id = :utilisateur_id
                       AND formation_id = :formation_id
                       AND session_id = :session_id
                     LIMIT 1
                     FOR UPDATE'
                );
                $existe->execute([
                    'utilisateur_id' => $utilisateurId,
                    'formation_id' => $formationId,
                    'session_id' => $sessionId,
                ]);
            }
            $existante = $existe->fetchColumn();
            if ($existante !== false) {
                if ($transactionLocale) {
                    $this->connexion->commit();
                }
                return (int) $existante;
            }

            if ($sessionId !== null) {
                $session = $this->connexion->prepare(
                    "SELECT id, capacite, statut
                     FROM sessions_formation
                     WHERE id = :id AND formation_id = :formation_id
                     FOR UPDATE"
                );
                $session->execute(['id' => $sessionId, 'formation_id' => $formationId]);
                $sessionData = $session->fetch();
                if (!$sessionData) {
                    throw new ErreurApplication('Cette session est introuvable.', 404);
                }
                if (!in_array($sessionData['statut'], ['ouverte', 'planifiee'], true)) {
                    throw new ErreurApplication('Cette session n’accepte plus d’inscriptions.', 409);
                }
                if ($sessionData['capacite'] !== null) {
                    $places = $this->connexion->prepare(
                        "SELECT COUNT(*)
                         FROM inscriptions_formations
                         WHERE session_id = :session_id
                           AND statut IN ('en_attente','confirmee','terminee')"
                    );
                    $places->execute(['session_id' => $sessionId]);
                    if ((int) $places->fetchColumn() >= (int) $sessionData['capacite']) {
                        throw new ErreurApplication('Toutes les places de cette session sont réservées.', 409);
                    }
                }
            }

            $commandeId = null;
            if ((float) $formationData['prix'] > 0) {
                $commandeId = $this->creerCommandeFormation(
                    $utilisateurId,
                    $formationId,
                    $sessionId,
                    (float) $formationData['prix']
                );
            }

            $insert = $this->connexion->prepare(
                "INSERT INTO inscriptions_formations
                 (utilisateur_id, formation_id, session_id, commande_id, montant_paye, statut)
                 VALUES (:utilisateur_id, :formation_id, :session_id, :commande_id, 0,
                         :statut)"
            );
            $statut = $commandeId === null ? 'confirmee' : 'en_attente';
            $insert->execute([
                'utilisateur_id' => $utilisateurId,
                'formation_id' => $formationId,
                'session_id' => $sessionId,
                'commande_id' => $commandeId,
                'statut' => $statut,
            ]);
            $inscriptionId = (int) $this->connexion->lastInsertId();

            if ($commandeId === null) {
                $this->programmerConfirmationCourriel($utilisateurId, $formationId, $sessionId, $inscriptionId);
            }

            if ($transactionLocale) {
                $this->connexion->commit();
            }
            return $inscriptionId;
        } catch (Throwable $exception) {
            if ($transactionLocale && $this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $exception;
        }
    }

    private function programmerConfirmationCourriel(
        int $utilisateurId,
        int $formationId,
        ?int $sessionId,
        int $inscriptionId
    ): void {
        $requete = $this->connexion->prepare(
            'SELECT utilisateur.email, utilisateur.prenom, formation.titre,
                    formation.duree_heures, session.date_debut, session.lieu, session.lien_visioconference
             FROM utilisateurs utilisateur
             INNER JOIN formations formation ON formation.id = :formation_id
             LEFT JOIN sessions_formation session ON session.id = :session_id
             WHERE utilisateur.id = :utilisateur_id AND utilisateur.statut = \'actif\'
             LIMIT 1'
        );
        $requete->execute([
            'formation_id' => $formationId,
            'session_id' => $sessionId,
            'utilisateur_id' => $utilisateurId,
        ]);
        $donnees = $requete->fetch(PDO::FETCH_ASSOC);
        if (!$donnees) {
            return;
        }
        $dateDebut = $donnees['date_debut'] !== null
            ? (new \DateTimeImmutable((string) $donnees['date_debut']))->format('d/m/Y')
            : 'À confirmer';
        $heureDebut = $donnees['date_debut'] !== null
            ? (new \DateTimeImmutable((string) $donnees['date_debut']))->format('H:i') . ' UTC'
            : 'À confirmer';
        $lieu = trim((string) ($donnees['lieu'] ?? ''));
        if (!empty($donnees['lien_visioconference'])) {
            $lieu = trim($lieu . ' · ' . $donnees['lien_visioconference'], ' ·');
        }
        (new EmailQueueService($this->connexion))->mettreEnFile(
            (string) $donnees['email'],
            'inscription_formation',
            [
                'prenom' => (string) $donnees['prenom'],
                'formation' => (string) $donnees['titre'],
                'date_debut' => $dateDebut,
                'heure_debut' => $heureDebut,
                'lieu' => $lieu !== '' ? $lieu : 'Les informations pratiques seront communiquées par l’équipe.',
                'duree' => (int) $donnees['duree_heures'] . ' h',
                'lien_compte' => rtrim((string) ($_ENV['APP_URL'] ?? getenv('APP_URL') ?: ''), '/') . '/client',
            ],
            'transactionnel',
            $utilisateurId,
            hash('sha256', 'formation-inscription:' . $inscriptionId)
        );
    }

    private function creerCommandeFormation(
        int $utilisateurId,
        int $formationId,
        ?int $sessionId,
        float $prix
    ): int {
        $utilisateur = $this->connexion->prepare(
            'SELECT nom, prenom, email, telephone
             FROM utilisateurs
             WHERE id = :id AND statut = "actif"
             LIMIT 1'
        );
        $utilisateur->execute(['id' => $utilisateurId]);
        $profil = $utilisateur->fetch();
        if (!$profil) {
            throw new ErreurApplication('Compte apprenant actif requis.', 403);
        }

        $formation = $this->connexion->prepare(
            'SELECT titre FROM formations WHERE id = :id'
        );
        $formation->execute(['id' => $formationId]);
        $titre = (string) $formation->fetchColumn();

        $numero = 'FOR-' . gmdate('Ymd') . '-' . strtoupper(bin2hex(random_bytes(5)));
        $insert = $this->connexion->prepare(
            "INSERT INTO commandes
             (utilisateur_id, numero_commande, nom_client, email_client, telephone_client,
              sous_total, montant_reduction, frais_livraison, montant_total, devise,
              statut, statut_paiement, notes)
             VALUES
             (:utilisateur_id, :numero, :nom_client, :email, :telephone,
              :prix, 0, 0, :prix, 'XOF', 'en_attente', 'en_attente', :notes)"
        );
        $insert->execute([
            'utilisateur_id' => $utilisateurId,
            'numero' => $numero,
            'nom_client' => trim($profil['prenom'] . ' ' . $profil['nom']),
            'email' => $profil['email'],
            'telephone' => $profil['telephone'] ?? '',
            'prix' => $prix,
            'notes' => 'Inscription formation #' . $formationId . ($sessionId !== null ? ' / session #' . $sessionId : ''),
        ]);
        $commandeId = (int) $this->connexion->lastInsertId();

        $ligne = $this->connexion->prepare(
            'INSERT INTO commande_articles
             (commande_id, produit_id, nom_produit, reference_produit, quantite,
              prix_unitaire, remise, total_ligne)
             VALUES (:commande_id, NULL, :titre, :reference, 1, :prix, 0, :prix)'
        );
        $ligne->execute([
            'commande_id' => $commandeId,
            'titre' => $titre,
            'reference' => 'FORMATION:' . $formationId,
            'prix' => $prix,
        ]);

        return $commandeId;
    }
}
