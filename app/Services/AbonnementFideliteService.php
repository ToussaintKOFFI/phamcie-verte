<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ErreurApplication;
use PDO;

final class AbonnementFideliteService
{
    public function __construct(private readonly PDO $connexion)
    {
    }

    public function souscrire(int $utilisateurId, int $formuleId): int
    {
        $this->connexion->beginTransaction();
        try {
            $formule = $this->connexion->prepare(
                'SELECT id, duree_jours, prix, statut
                 FROM formules_abonnement
                 WHERE id = :id
                 FOR UPDATE'
            );
            $formule->execute(['id' => $formuleId]);
            $data = $formule->fetch();
            if (!$data || (int) $data['statut'] !== 1) {
                throw new ErreurApplication('Cette formule d’abonnement n’est pas disponible.', 404);
            }
            if ((float) $data['prix'] > 0) {
                EtatCheckout::exigerOuvert();
            }

            $existante = $this->connexion->prepare(
                "SELECT id FROM abonnements
                 WHERE utilisateur_id = :utilisateur_id
                   AND formule_id = :formule_id
                   AND statut = 'actif'
                   AND date_fin >= CURDATE()
                 LIMIT 1
                 FOR UPDATE"
            );
            $existante->execute([
                'utilisateur_id' => $utilisateurId,
                'formule_id' => $formuleId,
            ]);
            $abonnementId = $existante->fetchColumn();
            if ($abonnementId !== false) {
                $this->connexion->commit();
                return (int) $abonnementId;
            }

            $statutInitial = (float) $data['prix'] <= 0 ? 'actif' : 'en_attente';
            $insert = $this->connexion->prepare(
                "INSERT INTO abonnements
                 (utilisateur_id, formule_id, date_debut, date_fin, statut)
                 VALUES (:utilisateur_id, :formule_id, CURDATE(),
                         DATE_ADD(CURDATE(), INTERVAL :duree_jours DAY), :statut)"
            );
            $insert->execute([
                'utilisateur_id' => $utilisateurId,
                'formule_id' => $formuleId,
                'duree_jours' => (int) $data['duree_jours'],
                'statut' => $statutInitial,
            ]);
            $abonnementId = (int) $this->connexion->lastInsertId();
            $this->connexion->commit();
            return $abonnementId;
        } catch (\Throwable $exception) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $exception;
        }
    }

    public function activerApresPaiement(int $abonnementId, int $paiementId): void
    {
        $update = $this->connexion->prepare(
            "UPDATE abonnements
             SET statut = 'actif', paiement_id = :paiement_id
             WHERE id = :id AND statut = 'en_attente'"
        );
        $update->execute(['paiement_id' => $paiementId, 'id' => $abonnementId]);
    }

    public function appliquerCoupon(int $commandeId, int $utilisateurId, string $code): float
    {
        $requete = $this->connexion->prepare(
            "SELECT id, type_reduction, valeur, montant_minimum,
                    utilisation_max, utilisation_actuelle
             FROM coupons
             WHERE code = :code
               AND statut = 1
               AND date_debut <= NOW()
               AND date_fin >= NOW()
             FOR UPDATE"
        );
        $requete->execute(['code' => strtoupper(trim($code))]);
        $coupon = $requete->fetch();
        if (!$coupon) {
            throw new ErreurApplication('Ce code promotionnel est invalide ou expiré.', 409);
        }
        if ($coupon['utilisation_max'] !== null
            && (int) $coupon['utilisation_actuelle'] >= (int) $coupon['utilisation_max']) {
            throw new ErreurApplication('Ce code promotionnel a atteint sa limite.', 409);
        }

        $commande = $this->connexion->prepare(
            'SELECT montant_total FROM commandes WHERE id = :id'
        );
        $commande->execute(['id' => $commandeId]);
        $total = (float) $commande->fetchColumn();
        if ($total < (float) $coupon['montant_minimum']) {
            throw new ErreurApplication('Le montant minimum pour ce code n’est pas atteint.', 409);
        }
        $reduction = $coupon['type_reduction'] === 'pourcentage'
            ? $total * (float) $coupon['valeur'] / 100
            : (float) $coupon['valeur'];
        $reduction = min($reduction, $total);

        $this->connexion->prepare(
            "UPDATE commandes
             SET montant_reduction = :reduction,
                 montant_total = sous_total - :reduction
             WHERE id = :commande_id"
        )->execute(['reduction' => $reduction, 'commande_id' => $commandeId]);
        $this->connexion->prepare(
            'INSERT INTO coupon_utilisations
             (coupon_id, utilisateur_id, commande_id, montant_reduction)
             VALUES (:coupon_id, :utilisateur_id, :commande_id, :montant_reduction)'
        )->execute([
            'coupon_id' => $coupon['id'],
            'utilisateur_id' => $utilisateurId,
            'commande_id' => $commandeId,
            'montant_reduction' => $reduction,
        ]);
        $this->connexion->prepare(
            'UPDATE coupons SET utilisation_actuelle = utilisation_actuelle + 1 WHERE id = :id'
        )->execute(['id' => $coupon['id']]);
        return $reduction;
    }
}
