<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ErreurApplication;
use PDO;
use Throwable;

final class PaiementService
{
    public function __construct(private readonly PDO $connexion)
    {
    }

    public function creerTransaction(int $commandeId, string $methode): array
    {
        EtatCheckout::exigerOuvert();
        $provider = (string) ($_ENV['PAYMENT_PROVIDER'] ?? getenv('PAYMENT_PROVIDER') ?? '');
        $provider = trim($provider);
        if ($provider === '') {
            throw new ErreurApplication('Aucune passerelle de paiement n’est configurée.', 503);
        }

        $commande = $this->connexion->prepare(
            'SELECT montant_total, devise, statut_paiement
             FROM commandes
             WHERE id = :id
             FOR UPDATE'
        );
        $commande->execute(['id' => $commandeId]);
        $data = $commande->fetch();
        if (!$data) {
            throw new ErreurApplication('Commande introuvable.', 404);
        }

        $reference = 'PAY-' . strtoupper(bin2hex(random_bytes(10)));
        $insert = $this->connexion->prepare(
            "INSERT INTO paiements
             (commande_id, reference_paiement, prestataire, methode, montant, devise, statut)
             VALUES (:commande_id, :reference, :prestataire, :methode, :montant, :devise, 'en_attente')"
        );
        $insert->execute([
            'commande_id' => $commandeId,
            'reference' => $reference,
            'prestataire' => $provider,
            'methode' => $methode,
            'montant' => (float) $data['montant_total'],
            'devise' => $data['devise'],
        ]);

        return [
            'id' => (int) $this->connexion->lastInsertId(),
            'reference' => $reference,
            'montant' => (float) $data['montant_total'],
            'devise' => $data['devise'],
        ];
    }

    public function confirmerDepuisWebhook(
        string $prestataire,
        string $referenceEvenement,
        string $referenceExterne,
        float $montant,
        string $devise
    ): bool {
        EtatCheckout::exigerOuvert();
        $this->connexion->beginTransaction();
        try {
            $paiement = $this->connexion->prepare(
                "SELECT id, commande_id, montant, devise, statut
                 FROM paiements
                 WHERE prestataire = :prestataire
                   AND reference_externe = :reference_externe
                 LIMIT 1
                 FOR UPDATE"
            );
            $paiement->execute([
                'prestataire' => $prestataire,
                'reference_externe' => $referenceExterne,
            ]);
            $data = $paiement->fetch();
            if (!$data) {
                $paiement = $this->connexion->prepare(
                    "SELECT id, commande_id, montant, devise, statut
                     FROM paiements
                     WHERE prestataire = :prestataire
                       AND reference_paiement = :reference_externe
                     LIMIT 1
                     FOR UPDATE"
                );
                $paiement->execute([
                    'prestataire' => $prestataire,
                    'reference_externe' => $referenceExterne,
                ]);
                $data = $paiement->fetch();
            }
            if (!$data) {
                throw new ErreurApplication('Paiement inconnu.', 404);
            }

            $evenementExiste = $this->connexion->prepare(
                "SELECT id FROM evenements_webhooks_paiement
                 WHERE prestataire = :prestataire AND reference_evenement = :reference_evenement"
            );
            $evenementExiste->execute([
                'prestataire' => $prestataire,
                'reference_evenement' => $referenceEvenement,
            ]);
            if ($evenementExiste->fetchColumn() !== false) {
                $this->connexion->commit();
                return true;
            }

            if (abs((float) $data['montant'] - $montant) > 0.001
                || strtoupper($devise) !== strtoupper((string) $data['devise'])) {
                throw new ErreurApplication('Montant ou devise du paiement incohérents.', 409);
            }
            if ($data['statut'] !== 'confirme') {
                $this->connexion->prepare(
                    "UPDATE paiements
                     SET statut = 'confirme', reference_externe = :reference_externe,
                         date_paiement = NOW(), reponse_prestataire = :reponse
                     WHERE id = :id"
                )->execute([
                    'reference_externe' => $referenceExterne,
                    'reponse' => json_encode(['reference_evenement' => $referenceEvenement], JSON_UNESCAPED_UNICODE),
                    'id' => $data['id'],
                ]);
                $this->connexion->prepare(
                    "UPDATE commandes
                     SET statut = 'payee', statut_paiement = 'paye', updated_at = NOW()
                     WHERE id = :id"
                )->execute(['id' => $data['commande_id']]);
                (new ProvisionnementPaiementService($this->connexion))->confirmerCommande(
                    (int) $data['commande_id'],
                    (int) $data['id']
                );
                (new FacturationService($this->connexion))->creerPourCommande((int) $data['commande_id']);
                (new ReservationStockService($this->connexion))->confirmerPourCommande((int) $data['commande_id']);
                (new CommandeEmailNotificationService($this->connexion))->paiementConfirme(
                    (int) $data['commande_id'],
                    (int) $data['id']
                );
            }

            $empreinte = hash('sha256', $prestataire . ':' . $referenceEvenement . ':' . $referenceExterne);
            $this->connexion->prepare(
                "INSERT INTO evenements_webhooks_paiement
                 (prestataire, reference_evenement, paiement_id, empreinte_charge, statut)
                 VALUES (:prestataire, :evenement, :paiement_id, :empreinte, 'traite')"
            )->execute([
                'prestataire' => $prestataire,
                'evenement' => $referenceEvenement,
                'paiement_id' => $data['id'],
                'empreinte' => $empreinte,
            ]);
            $this->connexion->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $exception;
        }
    }
}
