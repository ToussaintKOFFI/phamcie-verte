<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ErreurApplication;
use PDO;

final class ProvisionnementPaiementService
{
    public function __construct(private readonly PDO $connexion)
    {
    }

    public function confirmerCommande(int $commandeId, int $paiementId): void
    {
        $commande = $this->connexion->prepare(
            'SELECT utilisateur_id FROM commandes WHERE id = :id FOR UPDATE'
        );
        $commande->execute(['id' => $commandeId]);
        $utilisateurId = $commande->fetchColumn();
        if ($utilisateurId === false) {
            throw new ErreurApplication('Commande introuvable pour le provisionnement.', 404);
        }

        if ($utilisateurId !== null) {
            $lignes = $this->connexion->prepare(
                'SELECT reference_produit FROM commande_articles WHERE commande_id = :commande'
            );
            $lignes->execute(['commande' => $commandeId]);
            foreach ($lignes->fetchAll(PDO::FETCH_COLUMN) as $reference) {
                if (!is_string($reference)
                    || preg_match('/^LIVRE:([1-9][0-9]*)$/', $reference, $match) !== 1) {
                    continue;
                }
                $livreId = filter_var($match[1], FILTER_VALIDATE_INT);
                if ($livreId === false) {
                    continue;
                }
                $droit = $this->connexion->prepare(
                    "INSERT INTO droits_acces_livres (utilisateur_id, livre_id, commande_id, statut)
                     VALUES (:utilisateur, :livre, :commande, 'actif')
                     ON DUPLICATE KEY UPDATE id = id"
                );
                $droit->execute([
                    'utilisateur' => (int) $utilisateurId,
                    'livre' => $livreId,
                    'commande' => $commandeId,
                ]);
            }
        }

        $formation = $this->connexion->prepare(
            "UPDATE inscriptions_formations inscription
             INNER JOIN commande_articles ligne
               ON ligne.commande_id = inscription.commande_id
              AND ligne.reference_produit = CONCAT('FORMATION:', inscription.formation_id)
             SET inscription.statut = 'confirmee',
                 inscription.montant_paye = ligne.total_ligne,
                 inscription.date_validation = NOW()
             WHERE inscription.commande_id = :commande
               AND inscription.statut = 'en_attente'"
        );
        $formation->execute(['commande' => $commandeId]);

        $evenement = $this->connexion->prepare(
            "UPDATE inscriptions_evenements
             SET statut = 'confirme'
             WHERE commande_id = :commande AND statut = 'en_attente'"
        );
        $evenement->execute(['commande' => $commandeId]);

        $abonnements = $this->connexion->prepare(
            "SELECT id FROM abonnements
             WHERE paiement_id = :paiement AND statut = 'en_attente'
             FOR UPDATE"
        );
        $abonnements->execute(['paiement' => $paiementId]);
        $serviceAbonnement = new AbonnementFideliteService($this->connexion);
        foreach ($abonnements->fetchAll(PDO::FETCH_COLUMN) as $abonnementId) {
            $serviceAbonnement->activerApresPaiement((int) $abonnementId, $paiementId);
        }
    }
}
