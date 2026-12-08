<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Html;
use PDO;
use RuntimeException;

final class NotificationNouveauProduitService
{
    public function __construct(private readonly PDO $connexion)
    {
    }

    public function notifierSiDisponible(int $produitId): int
    {
        $requete = $this->connexion->prepare(
            "SELECT produit.id, produit.nom, produit.slug, produit.description,
                    produit.prix_vente, produit.prix_promotionnel, produit.type_produit, produit.statut,
                    produit.notification_programmee_le,
                    (SELECT image.chemin_image
                     FROM produit_images image
                     WHERE image.produit_id = produit.id
                     ORDER BY image.est_principale DESC, image.ordre, image.id
                     LIMIT 1) AS image
             FROM produits produit
             WHERE produit.id = :id
             LIMIT 1"
        );
        $requete->execute(['id' => $produitId]);
        $produit = $requete->fetch(PDO::FETCH_ASSOC);
        if (!$produit || $produit['statut'] !== 'publie') {
            return 0;
        }

        if ($produit['type_produit'] === 'physique') {
            $dateCourante = $this->connexion->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite'
                ? "date('now')"
                : 'CURDATE()';
            $stock = $this->connexion->prepare(
                "SELECT COALESCE(SUM(quantite_restante), 0)
                 FROM lots_produits
                 WHERE produit_id = :produit_id
                   AND statut = 'disponible'
                   AND quantite_restante > 0
                   AND (date_peremption IS NULL OR date_peremption >= {$dateCourante})"
            );
            $stock->execute(['produit_id' => $produitId]);
            if ((int) $stock->fetchColumn() < 1) {
                return 0;
            }
        } elseif ($produit['type_produit'] !== 'numerique') {
            return 0;
        }

        $base = rtrim((string) ($_ENV['APP_URL'] ?? getenv('APP_URL') ?: ''), '/');
        $partiesBase = parse_url($base);
        if (filter_var($base, FILTER_VALIDATE_URL) === false
            || !is_array($partiesBase)
            || !in_array(strtolower((string) ($partiesBase['scheme'] ?? '')), ['http', 'https'], true)
            || empty($partiesBase['host'])
            || isset($partiesBase['user'])
            || isset($partiesBase['pass'])) {
            throw new RuntimeException('APP_URL doit être configuré pour notifier les abonnés de la newsletter.');
        }

        $prixVente = (float) $produit['prix_vente'];
        $prixPromotionnel = $produit['prix_promotionnel'] !== null
            && (float) $produit['prix_promotionnel'] > 0
            && (float) $produit['prix_promotionnel'] < $prixVente
            ? (float) $produit['prix_promotionnel']
            : null;
        $prixActuel = $prixPromotionnel ?? $prixVente;

        return (new EmailCampaignService($this->connexion))->notifierPublication(
            'nouveau_produit',
            'newsletter',
            [
                'produit' => (string) $produit['nom'],
                'description' => Html::extrait((string) $produit['description'], 280),
                'image_produit' => (string) ($produit['image'] ?? ''),
                'prix_actuel' => number_format($prixActuel, 0, ',', ' ') . ' FCFA',
                'ligne_promotion' => $prixPromotionnel !== null
                    ? 'Prix promotionnel : ' . number_format($prixPromotionnel, 0, ',', ' ')
                        . ' FCFA (au lieu de ' . number_format($prixVente, 0, ',', ' ') . ' FCFA).'
                    : '',
                'lien_produit' => $base . '/produit/' . rawurlencode((string) $produit['slug']),
                'lien_boutique' => $base . '/boutique',
            ],
            'produit:' . $produitId,
            $produit['notification_programmee_le'] !== null
                ? (string) $produit['notification_programmee_le']
                : null
        );
    }
}
