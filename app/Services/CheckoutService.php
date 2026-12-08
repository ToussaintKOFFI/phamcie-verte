<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ErreurApplication;
use PDO;
use Throwable;

final class CheckoutService
{
    public function __construct(private readonly PDO $connexion)
    {
    }

    public function creerCommande(
        ?int $utilisateurId,
        string $identifiantInvite,
        array $adresse,
        string $cleIdempotence
    ): array {
        EtatCheckout::exigerOuvert();
        if (preg_match('/^[a-f0-9]{64}$/', $cleIdempotence) !== 1) {
            throw new ErreurApplication('La clé de commande est invalide.', 422);
        }
        $this->connexion->beginTransaction();
        try {
            $panier = $this->trouverPanier($utilisateurId, $identifiantInvite);
            if (!$panier) {
                throw new ErreurApplication('Votre panier est vide.', 409);
            }

            $commandeExistante = $this->commandeParCle($cleIdempotence);
            if ($commandeExistante !== null) {
                $this->connexion->commit();
                return $commandeExistante;
            }

            $articles = $this->connexion->prepare(
                'SELECT pa.produit_id, pa.quantite, pa.prix_unitaire,
                        p.nom, p.reference, p.type_produit
                 FROM panier_articles pa
                 INNER JOIN produits p ON p.id = pa.produit_id
                 WHERE pa.panier_id = :panier_id
                 FOR UPDATE'
            );
            $articles->execute(['panier_id' => $panier['id']]);
            $articlesData = $articles->fetchAll();
            if (!$articlesData) {
                throw new ErreurApplication('Votre panier est vide.', 409);
            }

            $nomClient = trim((string) ($adresse['nom'] ?? ''));
            $emailClient = strtolower(trim((string) ($adresse['email'] ?? '')));
            $telephoneClient = trim((string) ($adresse['telephone'] ?? ''));
            $adresseLivraison = trim((string) ($adresse['adresse'] ?? ''));
            if (strlen($nomClient) < 2 || strlen($nomClient) > 150
                || !filter_var($emailClient, FILTER_VALIDATE_EMAIL)
                || strlen($telephoneClient) > 30
                || strlen($adresseLivraison) < 5) {
                throw new ErreurApplication('Les informations de livraison sont incomplètes.', 422);
            }

            $sousTotal = 0.0;
            foreach ($articlesData as $article) {
                $quantite = (int) $article['quantite'];
                $sousTotal += (float) $article['prix_unitaire'] * $quantite;
            }

            $numero = 'CMD-' . gmdate('Ymd') . '-' . strtoupper(bin2hex(random_bytes(5)));
            $commande = $this->connexion->prepare(
                "INSERT INTO commandes
                 (utilisateur_id, numero_commande, nom_client, email_client, telephone_client,
                  adresse_livraison, sous_total, montant_reduction, frais_livraison,
                  montant_total, devise, statut, statut_paiement, cle_idempotence)
                 VALUES
                 (:utilisateur_id, :numero, :nom_client, :email_client, :telephone_client,
                  :adresse_livraison, :sous_total, 0, 0,
                  :montant_total, 'XOF', 'en_attente', 'en_attente', :cle_idempotence)"
            );
            $commande->execute([
                'utilisateur_id' => $utilisateurId,
                'numero' => $numero,
                'nom_client' => $nomClient,
                'email_client' => $emailClient,
                'telephone_client' => $telephoneClient,
                'adresse_livraison' => $adresseLivraison,
                'sous_total' => $sousTotal,
                'montant_total' => $sousTotal,
                'cle_idempotence' => $cleIdempotence,
            ]);
            $commandeId = (int) $this->connexion->lastInsertId();

            $ligne = $this->connexion->prepare(
                'INSERT INTO commande_articles
                 (commande_id, produit_id, nom_produit, reference_produit, quantite,
                  prix_unitaire, remise, total_ligne)
                 VALUES (:commande_id, :produit_id, :nom, :reference, :quantite,
                         :prix, 0, :total)'
            );
            foreach ($articlesData as $article) {
                $total = (float) $article['prix_unitaire'] * (int) $article['quantite'];
                $ligne->execute([
                    'commande_id' => $commandeId,
                    'produit_id' => $article['type_produit'] === 'numerique' ? null : (int) $article['produit_id'],
                    'nom' => $article['nom'],
                    'reference' => $article['reference'],
                    'quantite' => (int) $article['quantite'],
                    'prix' => (float) $article['prix_unitaire'],
                    'total' => $total,
                ]);
            }

            (new ReservationStockService($this->connexion))->reserverPourPanier((int) $panier['id']);

            $this->connexion->prepare(
                "UPDATE reservations_stock SET commande_id = :commande_id
                 WHERE panier_id = :panier_id AND statut = 'active'"
            )->execute([
                'commande_id' => $commandeId,
                'panier_id' => $panier['id'],
            ]);
            $this->connexion->prepare(
                "UPDATE paniers SET statut = 'converti' WHERE id = :id"
            )->execute(['id' => $panier['id']]);
            $this->connexion->prepare(
                "INSERT INTO historique_commandes
                 (commande_id, ancien_statut, nouveau_statut, commentaire, modifie_par)
                 VALUES (:commande_id, NULL, 'en_attente', 'Commande créée depuis le panier.', :utilisateur_id)"
            )->execute([
                'commande_id' => $commandeId,
                'utilisateur_id' => $utilisateurId,
            ]);

            $this->connexion->commit();
            return [
                'id' => $commandeId,
                'numero_commande' => $numero,
                'montant_total' => $sousTotal,
            ];
        } catch (Throwable $exception) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $exception;
        }
    }

    private function trouverPanier(?int $utilisateurId, string $identifiantInvite): ?array
    {
        if ($utilisateurId !== null) {
            $requete = $this->connexion->prepare(
                "SELECT id FROM paniers
                 WHERE utilisateur_id = :utilisateur_id AND statut = 'actif'
                 ORDER BY id DESC LIMIT 1 FOR UPDATE"
            );
            $requete->execute(['utilisateur_id' => $utilisateurId]);
        } else {
            $requete = $this->connexion->prepare(
                "SELECT id FROM paniers
                 WHERE identifiant_invite = :invite AND statut = 'actif'
                 ORDER BY id DESC LIMIT 1 FOR UPDATE"
            );
            $requete->execute(['invite' => $identifiantInvite]);
        }
        return $requete->fetch() ?: null;
    }

    private function commandeParCle(string $cle): ?array
    {
        $requete = $this->connexion->prepare(
            'SELECT id, numero_commande, montant_total
             FROM commandes
             WHERE cle_idempotence = :cle
             LIMIT 1'
        );
        $requete->execute(['cle' => $cle]);
        $commande = $requete->fetch();
        if (!$commande) {
            return null;
        }
        return [
            'id' => (int) $commande['id'],
            'numero_commande' => $commande['numero_commande'],
            'montant_total' => (float) $commande['montant_total'],
        ];
    }
}
