<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ErreurApplication;
use PDO;
use Throwable;

final class ReservationStockService
{
    public function __construct(private readonly PDO $connexion)
    {
    }

    public function reserverPourPanier(int $panierId, int $dureeMinutes = 15): void
    {
        if ($panierId < 1) {
            throw new ErreurApplication('Panier invalide.', 422);
        }

        $transactionLocale = !$this->connexion->inTransaction();
        if ($transactionLocale) {
            $this->connexion->beginTransaction();
        }
        try {
            $articles = $this->connexion->prepare(
                'SELECT article.produit_id, article.quantite, produit.type_produit
                 FROM panier_articles article
                 INNER JOIN produits produit ON produit.id = article.produit_id
                 WHERE article.panier_id = :panier_id
                 FOR UPDATE'
            );
            $articles->execute(['panier_id' => $panierId]);

            foreach ($articles->fetchAll() as $article) {
                if ($article['type_produit'] !== 'physique') {
                    continue;
                }
                $reservee = $this->connexion->prepare(
                    "SELECT COALESCE(SUM(quantite), 0)
                     FROM reservations_stock
                     WHERE panier_id = :panier_id
                       AND produit_id = :produit_id
                       AND statut = 'active'"
                );
                $reservee->execute([
                    'panier_id' => $panierId,
                    'produit_id' => $article['produit_id'],
                ]);
                $quantiteDejaReservee = (int) $reservee->fetchColumn();
                $quantiteAReserver = (int) $article['quantite'] - $quantiteDejaReservee;
                if ($quantiteAReserver <= 0) {
                    continue;
                }
                $this->reserverProduit(
                    (int) $article['produit_id'],
                    $quantiteAReserver,
                    $panierId,
                    null,
                    $dureeMinutes
                );
            }

            if ($transactionLocale) {
                $this->connexion->commit();
            }
        } catch (Throwable $exception) {
            if ($transactionLocale && $this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $exception;
        }
    }

    public function libererPanier(int $panierId): void
    {
        $transactionLocale = !$this->connexion->inTransaction();
        if ($transactionLocale) {
            $this->connexion->beginTransaction();
        }
        try {
            $reservations = $this->connexion->prepare(
                "SELECT id, produit_id, lot_id, quantite
                 FROM reservations_stock
                 WHERE panier_id = :panier_id AND statut = 'active'
                 FOR UPDATE"
            );
            $reservations->execute(['panier_id' => $panierId]);
            foreach ($reservations->fetchAll() as $reservation) {
                $this->libererLigne($reservation);
            }
            if ($transactionLocale) {
                $this->connexion->commit();
            }
        } catch (Throwable $exception) {
            if ($transactionLocale && $this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $exception;
        }
    }

    public function confirmerPourCommande(int $commandeId): void
    {
        $transactionLocale = !$this->connexion->inTransaction();
        if ($transactionLocale) {
            $this->connexion->beginTransaction();
        }
        try {
            $reservations = $this->connexion->prepare(
                "SELECT r.id, r.produit_id, r.lot_id, r.quantite
                 FROM reservations_stock r
                 WHERE r.commande_id = :commande_id AND r.statut = 'active'
                 FOR UPDATE"
            );
            $reservations->execute(['commande_id' => $commandeId]);
            foreach ($reservations->fetchAll() as $reservation) {
                $miseAJour = $this->connexion->prepare(
                    "UPDATE reservations_stock SET statut = 'confirme'
                     WHERE id = :id"
                );
                $miseAJour->execute(['id' => $reservation['id']]);

                $mouvement = $this->connexion->prepare(
                    "INSERT INTO mouvements_stock
                     (produit_id, lot_id, type_mouvement, quantite, reference, motif)
                     VALUES (:produit_id, :lot_id, 'vente', :quantite, :reference, 'Stock confirmé après paiement')"
                );
                $mouvement->execute([
                    'produit_id' => $reservation['produit_id'],
                    'lot_id' => $reservation['lot_id'],
                    'quantite' => $reservation['quantite'],
                    'reference' => 'COM-' . $commandeId,
                ]);
            }
            if ($transactionLocale) {
                $this->connexion->commit();
            }
        } catch (Throwable $exception) {
            if ($transactionLocale && $this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $exception;
        }
    }

    public function libererReservationsExpirees(): int
    {
        $reservations = $this->connexion->prepare(
            "SELECT id, produit_id, lot_id, quantite
             FROM reservations_stock
             WHERE statut = 'active' AND expire_le < NOW()
             FOR UPDATE"
        );
        $reservations->execute();
        $nombre = 0;
        foreach ($reservations->fetchAll() as $reservation) {
            $this->connexion->beginTransaction();
            try {
                $this->libererLigne($reservation);
                $this->connexion->prepare(
                    "UPDATE reservations_stock SET statut = 'expiree'
                     WHERE id = :id"
                )->execute(['id' => $reservation['id']]);
                $this->connexion->commit();
                $nombre++;
            } catch (Throwable $exception) {
                if ($this->connexion->inTransaction()) {
                    $this->connexion->rollBack();
                }
                throw $exception;
            }
        }

        return $nombre;
    }

    private function reserverProduit(
        int $produitId,
        int $quantite,
        ?int $panierId,
        ?int $commandeId,
        int $dureeMinutes
    ): void {
        $lots = $this->connexion->prepare(
            "SELECT id, quantite_restante
             FROM lots_produits
             WHERE produit_id = :produit_id
               AND statut = 'disponible'
               AND quantite_restante > 0
               AND (date_peremption IS NULL OR date_peremption >= CURDATE())
             ORDER BY COALESCE(date_peremption, '9999-12-31') ASC, id ASC
             FOR UPDATE"
        );
        $lots->execute(['produit_id' => $produitId]);
        $restant = $quantite;

        foreach ($lots->fetchAll() as $lot) {
            if ($restant <= 0) {
                break;
            }
            $reserve = min($restant, (int) $lot['quantite_restante']);
            $miseAJour = $this->connexion->prepare(
                'UPDATE lots_produits
                 SET quantite_restante = quantite_restante - :reserve
                 WHERE id = :id AND quantite_restante >= :reserve'
            );
            $miseAJour->execute(['reserve' => $reserve, 'id' => $lot['id']]);
            if ($miseAJour->rowCount() !== 1) {
                throw new ErreurApplication('Le stock a changé pendant la réservation.', 409);
            }

            $expireLe = (new \DateTimeImmutable('+'.$dureeMinutes.' minutes'))->format('Y-m-d H:i:s');
            $reservation = $this->connexion->prepare(
                "INSERT INTO reservations_stock
                 (panier_id, commande_id, produit_id, lot_id, quantite, statut, expire_le)
                 VALUES (:panier_id, :commande_id, :produit_id, :lot_id, :quantite, 'active', :expire_le)"
            );
            $reservation->execute([
                'panier_id' => $panierId,
                'commande_id' => $commandeId,
                'produit_id' => $produitId,
                'lot_id' => $lot['id'],
                'quantite' => $reserve,
                'expire_le' => $expireLe,
            ]);
            $restant -= $reserve;
        }

        if ($restant > 0) {
            throw new ErreurApplication('Le stock disponible est insuffisant.', 409);
        }
    }

    private function libererLigne(array $reservation): void
    {
        if ((int) ($reservation['lot_id'] ?? 0) > 0) {
            $this->connexion->prepare(
                'UPDATE lots_produits
                 SET quantite_restante = quantite_restante + :quantite
                 WHERE id = :lot_id'
            )->execute([
                'quantite' => $reservation['quantite'],
                'lot_id' => $reservation['lot_id'],
            ]);
        }

        $this->connexion->prepare(
            "UPDATE reservations_stock SET statut = 'liberee' WHERE id = :id"
        )->execute(['id' => $reservation['id']]);
    }
}
