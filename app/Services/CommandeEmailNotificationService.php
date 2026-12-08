<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

final class CommandeEmailNotificationService
{
    public function __construct(private readonly PDO $connexion)
    {
    }

    public function paiementConfirme(int $commandeId, int $paiementId): ?int
    {
        return $this->notifier($commandeId, 'paiement_confirme', 'paiement:' . $paiementId);
    }

    public function notifierStatut(int $commandeId, string $statut): ?int
    {
        $modele = match ($statut) {
            'en_preparation' => 'commande_en_preparation',
            'annulee' => 'commande_annulee',
            default => null,
        };
        if ($modele === null) {
            return null;
        }

        $commande = $this->chargerCommande($commandeId);
        $miseAJour = $this->connexion->prepare('SELECT updated_at FROM commandes WHERE id = :id');
        $miseAJour->execute(['id' => $commandeId]);
        $evenement = $commandeId . ':' . $statut . ':' . (string) $miseAJour->fetchColumn();

        return $this->mettreEnFile($commande, $modele, $evenement);
    }

    private function notifier(int $commandeId, string $modele, string $evenement): ?int
    {
        return $this->mettreEnFile($this->chargerCommande($commandeId), $modele, $evenement);
    }

    private function chargerCommande(int $commandeId): array
    {
        $requete = $this->connexion->prepare(
            'SELECT id, utilisateur_id, numero_commande, nom_client, email_client, montant_total, devise
             FROM commandes WHERE id = :id LIMIT 1'
        );
        $requete->execute(['id' => $commandeId]);
        $commande = $requete->fetch(PDO::FETCH_ASSOC);
        if (!$commande) {
            throw new \RuntimeException('La commande liée au courriel est introuvable.');
        }
        $articles = $this->connexion->prepare(
            'SELECT nom_produit, quantite, prix_unitaire FROM commande_articles
             WHERE commande_id = :id ORDER BY id'
        );
        $articles->execute(['id' => $commandeId]);
        $lignes = [];
        foreach ($articles->fetchAll(PDO::FETCH_ASSOC) as $article) {
            $lignes[] = '- ' . $article['nom_produit'] . ' × ' . (int) $article['quantite'] . ' : '
                . number_format((float) $article['prix_unitaire'], 0, ',', ' ') . ' ' . $commande['devise'];
        }
        $commande['articles'] = implode("\n", $lignes);
        $parties = preg_split('/\s+/', trim((string) $commande['nom_client']), 2) ?: [];
        $commande['prenom'] = $parties[0] ?? '';
        $commande['montant'] = number_format((float) $commande['montant_total'], 0, ',', ' ') . ' ' . $commande['devise'];
        $commande['lien_commande'] = rtrim((string) ($_ENV['APP_URL'] ?? getenv('APP_URL') ?: ''), '/') . '/client';

        return $commande;
    }

    private function mettreEnFile(array $commande, string $modele, string $evenement): ?int
    {
        return (new EmailQueueService($this->connexion))->mettreEnFile(
            (string) $commande['email_client'],
            $modele,
            [
                'prenom' => (string) $commande['prenom'],
                'numero_commande' => (string) $commande['numero_commande'],
                'montant' => (string) $commande['montant'],
                'articles' => (string) $commande['articles'],
                'lien_commande' => (string) $commande['lien_commande'],
            ],
            'transactionnel',
            $commande['utilisateur_id'] !== null ? (int) $commande['utilisateur_id'] : null,
            hash('sha256', 'commande:' . $evenement . ':' . (string) $commande['email_client'])
        );
    }
}
