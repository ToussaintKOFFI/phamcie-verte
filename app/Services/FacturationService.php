<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ErreurApplication;
use PDO;

final class FacturationService
{
    public function __construct(private readonly PDO $connexion)
    {
    }

    public function creerPourCommande(int $commandeId): int
    {
        $existante = $this->connexion->prepare(
            'SELECT id FROM factures WHERE commande_id = :commande_id'
        );
        $existante->execute(['commande_id' => $commandeId]);
        $id = $existante->fetchColumn();
        if ($id !== false) {
            return (int) $id;
        }

        $commande = $this->connexion->prepare(
            "SELECT montant_total, statut_paiement
             FROM commandes
             WHERE id = :id
             LIMIT 1"
        );
        $commande->execute(['id' => $commandeId]);
        $data = $commande->fetch();
        if (!$data || $data['statut_paiement'] !== 'paye') {
            throw new ErreurApplication('Une facture ne peut être créée avant confirmation du paiement.', 409);
        }

        $montant = (float) $data['montant_total'];
        $numero = 'FAC-' . gmdate('Ymd') . '-' . strtoupper(bin2hex(random_bytes(5)));
        $insert = $this->connexion->prepare(
            'INSERT INTO factures
             (commande_id, numero_facture, montant_ht, montant_taxes, montant_ttc, statut)
             VALUES (:commande_id, :numero, :ht, 0, :ttc, "emise")'
        );
        $insert->execute([
            'commande_id' => $commandeId,
            'numero' => $numero,
            'ht' => $montant,
            'ttc' => $montant,
        ]);

        return (int) $this->connexion->lastInsertId();
    }
}
