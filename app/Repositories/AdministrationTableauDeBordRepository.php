<?php

declare(strict_types=1);

namespace App\Repositories;

use DateTimeImmutable;
use PDO;

final class AdministrationTableauDeBordRepository
{
    public function __construct(private readonly PDO $connexion)
    {
    }

    public function charger(DateTimeImmutable $debut, DateTimeImmutable $fin, bool $parMois): array
    {
        $debutPeriodePrecedente = $debut->sub($debut->diff($fin));
        $statistiques = [
            'clients' => $this->compter(
                "SELECT COUNT(DISTINCT utilisateur_role.utilisateur_id)
                 FROM utilisateur_roles utilisateur_role
                 INNER JOIN roles role ON role.id = utilisateur_role.role_id
                 INNER JOIN utilisateurs utilisateur ON utilisateur.id = utilisateur_role.utilisateur_id
                 WHERE role.nom = 'client'"
            ),
            'clients_periode' => $this->clientsInscrits($debut, $fin),
            'clients_periode_precedente' => $this->clientsInscrits($debutPeriodePrecedente, $debut),
            'produits_disponibles' => $this->compter(
                "SELECT COUNT(*) FROM produits produit
                 WHERE produit.statut = 'publie'
                   AND (produit.type_produit = 'numerique' OR EXISTS (
                       SELECT 1 FROM lots_produits lot
                       WHERE lot.produit_id = produit.id AND lot.statut = 'disponible'
                         AND lot.quantite_restante > 0
                         AND (lot.date_peremption IS NULL OR lot.date_peremption >= CURRENT_DATE)
                   ))"
            ),
            'produits_rupture' => $this->compter(
                "SELECT COUNT(*) FROM produits produit
                 WHERE produit.statut = 'publie' AND produit.type_produit = 'physique'
                   AND NOT EXISTS (
                       SELECT 1 FROM lots_produits lot
                       WHERE lot.produit_id = produit.id AND lot.statut = 'disponible'
                         AND lot.quantite_restante > 0
                         AND (lot.date_peremption IS NULL OR lot.date_peremption >= CURRENT_DATE)
                   )"
            ),
            'formations' => $this->compter("SELECT COUNT(*) FROM formations WHERE statut = 'publie'"),
            'commandes' => $this->compter('SELECT COUNT(*) FROM commandes'),
            'commandes_periode' => $this->commandesCreees($debut, $fin),
            'commandes_periode_precedente' => $this->commandesCreees($debutPeriodePrecedente, $debut),
            'commandes_en_attente' => $this->compter("SELECT COUNT(*) FROM commandes WHERE statut = 'en_attente'"),
            'commandes_confirmees' => $this->compter(
                "SELECT COUNT(*) FROM commandes WHERE statut IN ('payee','en_preparation','expediee','livree')"
            ),
            'inscriptions' => $this->compter('SELECT COUNT(*) FROM inscriptions_formations'),
            'inscriptions_periode' => $this->inscriptionsCreees($debut, $fin),
            'inscriptions_periode_precedente' => $this->inscriptionsCreees($debutPeriodePrecedente, $debut),
            'paiements_en_attente' => $this->compter("SELECT COUNT(*) FROM paiements WHERE statut = 'en_attente'"),
            'paiements_en_attente_periode' => $this->paiementsEnAttenteCrees($debut, $fin),
            'paiements_en_attente_periode_precedente' => $this->paiementsEnAttenteCrees($debutPeriodePrecedente, $debut),
            'documents' => $this->compter("SELECT COUNT(*) FROM livres WHERE statut = 'publie'"),
            'articles' => $this->compter("SELECT COUNT(*) FROM articles WHERE statut = 'publie'"),
            'demandes_assistance' => $this->compter('SELECT COUNT(*) FROM demandes_contact'),
            'demandes_nouvelles' => $this->compter("SELECT COUNT(*) FROM demandes_contact WHERE statut = 'nouveau'"),
            'revenu_periode' => $this->revenuConfirme($debut, $fin),
            'revenu_precedent' => $this->revenuConfirme($debutPeriodePrecedente, $debut),
        ];

        return [
            'statistiques' => $statistiques,
            'ventes' => $this->seriePaiements($debut, $fin, $parMois),
            'clients_et_inscriptions' => $this->seriesCroissance($debut, $fin, $parMois),
            'commandes_statuts' => $this->commandesParStatut(),
            'produits_vendus' => $this->produitsLesPlusVendus($debut, $fin),
            'paiements_statuts' => $this->paiementsParStatut(),
            'produits_categories' => $this->produitsParCategorie(),
            'utilisateurs_profils' => $this->utilisateursParProfil(),
            'formations_populaires' => $this->formationsPopulaires($debut, $fin),
            'activites_recentes' => $this->activitesRecentes(),
        ];
    }

    private function compter(string $sql): int
    {
        return (int) $this->connexion->query($sql)->fetchColumn();
    }

    private function clientsInscrits(DateTimeImmutable $debut, DateTimeImmutable $fin): int
    {
        $requete = $this->connexion->prepare(
            "SELECT COUNT(DISTINCT utilisateur.id)
             FROM utilisateurs utilisateur
             INNER JOIN utilisateur_roles utilisateur_role ON utilisateur_role.utilisateur_id = utilisateur.id
             INNER JOIN roles role ON role.id = utilisateur_role.role_id AND role.nom = 'client'
             WHERE utilisateur.created_at >= :debut AND utilisateur.created_at < :fin"
        );
        $requete->execute(['debut' => $debut->format('Y-m-d H:i:s'), 'fin' => $fin->format('Y-m-d H:i:s')]);

        return (int) $requete->fetchColumn();
    }

    private function commandesCreees(DateTimeImmutable $debut, DateTimeImmutable $fin): int
    {
        $requete = $this->connexion->prepare(
            'SELECT COUNT(*) FROM commandes WHERE created_at >= :debut AND created_at < :fin'
        );
        $requete->execute(['debut' => $debut->format('Y-m-d H:i:s'), 'fin' => $fin->format('Y-m-d H:i:s')]);

        return (int) $requete->fetchColumn();
    }

    private function inscriptionsCreees(DateTimeImmutable $debut, DateTimeImmutable $fin): int
    {
        $requete = $this->connexion->prepare(
            'SELECT COUNT(*) FROM inscriptions_formations WHERE date_inscription >= :debut AND date_inscription < :fin'
        );
        $requete->execute(['debut' => $debut->format('Y-m-d H:i:s'), 'fin' => $fin->format('Y-m-d H:i:s')]);

        return (int) $requete->fetchColumn();
    }

    private function paiementsEnAttenteCrees(DateTimeImmutable $debut, DateTimeImmutable $fin): int
    {
        $requete = $this->connexion->prepare(
            "SELECT COUNT(*) FROM paiements
             WHERE statut = 'en_attente' AND created_at >= :debut AND created_at < :fin"
        );
        $requete->execute(['debut' => $debut->format('Y-m-d H:i:s'), 'fin' => $fin->format('Y-m-d H:i:s')]);

        return (int) $requete->fetchColumn();
    }

    private function revenuConfirme(DateTimeImmutable $debut, DateTimeImmutable $fin): float
    {
        $requete = $this->connexion->prepare(
            "SELECT COALESCE(SUM(montant), 0)
             FROM paiements
             WHERE statut = 'confirme' AND devise = 'XOF'
               AND date_paiement >= :debut AND date_paiement < :fin"
        );
        $requete->execute(['debut' => $debut->format('Y-m-d H:i:s'), 'fin' => $fin->format('Y-m-d H:i:s')]);

        return (float) $requete->fetchColumn();
    }

    private function seriePaiements(DateTimeImmutable $debut, DateTimeImmutable $fin, bool $parMois): array
    {
        $formatSql = $parMois ? '%Y-%m' : '%Y-%m-%d';
        $requete = $this->connexion->prepare(
            "SELECT DATE_FORMAT(date_paiement, '{$formatSql}') AS periode,
                    COUNT(DISTINCT CASE WHEN devise = 'XOF' THEN commande_id END) AS commandes,
                    COALESCE(SUM(CASE WHEN devise = 'XOF' THEN montant ELSE 0 END), 0) AS revenu
             FROM paiements
             WHERE statut = 'confirme' AND date_paiement >= :debut AND date_paiement < :fin
             GROUP BY periode ORDER BY periode"
        );
        $requete->execute(['debut' => $debut->format('Y-m-d H:i:s'), 'fin' => $fin->format('Y-m-d H:i:s')]);

        return $this->completerSeries($requete->fetchAll(), $debut, $fin, $parMois, ['commandes', 'revenu']);
    }

    private function seriesCroissance(DateTimeImmutable $debut, DateTimeImmutable $fin, bool $parMois): array
    {
        $formatSql = $parMois ? '%Y-%m' : '%Y-%m-%d';
        $format = $parMois ? '%Y-%m' : '%Y-%m-%d';
        $clients = $this->connexion->prepare(
            "SELECT DATE_FORMAT(utilisateur.created_at, '{$formatSql}') AS periode, COUNT(*) AS total
             FROM utilisateurs utilisateur
             INNER JOIN utilisateur_roles utilisateur_role ON utilisateur_role.utilisateur_id = utilisateur.id
             INNER JOIN roles role ON role.id = utilisateur_role.role_id AND role.nom = 'client'
             WHERE utilisateur.created_at >= :debut AND utilisateur.created_at < :fin
             GROUP BY periode ORDER BY periode"
        );
        $clients->execute(['debut' => $debut->format('Y-m-d H:i:s'), 'fin' => $fin->format('Y-m-d H:i:s')]);
        $inscriptions = $this->connexion->prepare(
            "SELECT DATE_FORMAT(date_inscription, '{$formatSql}') AS periode, COUNT(*) AS total
             FROM inscriptions_formations
             WHERE date_inscription >= :debut AND date_inscription < :fin
             GROUP BY periode ORDER BY periode"
        );
        $inscriptions->execute(['debut' => $debut->format('Y-m-d H:i:s'), 'fin' => $fin->format('Y-m-d H:i:s')]);

        return [
            'clients' => $this->completerSeries($clients->fetchAll(), $debut, $fin, $parMois, ['total']),
            'inscriptions' => $this->completerSeries($inscriptions->fetchAll(), $debut, $fin, $parMois, ['total']),
            'format' => $format,
        ];
    }

    private function completerSeries(
        array $lignes,
        DateTimeImmutable $debut,
        DateTimeImmutable $fin,
        bool $parMois,
        array $colonnes
    ): array {
        $valeurs = [];
        foreach ($lignes as $ligne) {
            $valeurs[$ligne['periode']] = $ligne;
        }

        $pas = $parMois ? 'first day of next month' : '+1 day';
        $curseur = $parMois ? $debut->modify('first day of this month')->setTime(0, 0) : $debut->setTime(0, 0);
        $limite = $fin->setTime(0, 0);
        if ($parMois && $limite->format('d') !== '01') {
            $limite = $limite->modify('first day of next month');
        }
        $format = $parMois ? 'Y-m' : 'Y-m-d';
        $sortie = [];

        while ($curseur < $limite) {
            $cle = $curseur->format($format);
            $ligne = $valeurs[$cle] ?? [];
            $element = ['periode' => $cle, 'libelle' => $parMois ? $curseur->format('m/Y') : $curseur->format('d/m')];
            foreach ($colonnes as $colonne) {
                $element[$colonne] = (float) ($ligne[$colonne] ?? 0);
            }
            $sortie[] = $element;
            $curseur = $curseur->modify($pas);
        }

        return $sortie;
    }

    private function commandesParStatut(): array
    {
        $requete = $this->connexion->query(
            'SELECT statut, COUNT(*) AS total FROM commandes GROUP BY statut ORDER BY statut'
        );
        $labels = [
            'en_attente' => 'En attente',
            'payee' => 'Payée',
            'en_preparation' => 'En préparation',
            'expediee' => 'Expédiée',
            'livree' => 'Livrée',
            'annulee' => 'Annulée',
            'remboursee' => 'Remboursée',
        ];
        $sortie = [];
        foreach ($requete->fetchAll() as $ligne) {
            $sortie[] = ['libelle' => $labels[$ligne['statut']] ?? $ligne['statut'], 'total' => (int) $ligne['total']];
        }

        return $sortie;
    }

    private function paiementsParStatut(): array
    {
        $requete = $this->connexion->query(
            'SELECT statut, COUNT(*) AS total FROM paiements GROUP BY statut ORDER BY statut'
        );
        $labels = [
            'en_attente' => 'En attente',
            'confirme' => 'Confirmé',
            'echoue' => 'Échoué',
            'rembourse' => 'Remboursé',
            'annule' => 'Annulé',
        ];
        $sortie = [];
        foreach ($requete->fetchAll() as $ligne) {
            $sortie[] = [
                'libelle' => $labels[$ligne['statut']] ?? $ligne['statut'],
                'total' => (int) $ligne['total'],
            ];
        }

        return $sortie;
    }

    private function produitsParCategorie(): array
    {
        $requete = $this->connexion->query(
            "SELECT categorie.nom AS libelle, COUNT(produit.id) AS total
             FROM categories categorie
             INNER JOIN produits produit ON produit.categorie_id = categorie.id
             WHERE produit.statut = 'publie'
             GROUP BY categorie.id, categorie.nom
             HAVING COUNT(produit.id) > 0
             ORDER BY total DESC, categorie.nom ASC
             LIMIT 8"
        );

        return $requete->fetchAll();
    }

    private function utilisateursParProfil(): array
    {
        $requete = $this->connexion->query(
            "SELECT role.nom AS libelle, COUNT(DISTINCT utilisateur.id) AS total
             FROM roles role
             INNER JOIN utilisateur_roles utilisateur_role ON utilisateur_role.role_id = role.id
             INNER JOIN utilisateurs utilisateur
                 ON utilisateur.id = utilisateur_role.utilisateur_id AND utilisateur.statut = 'actif'
             GROUP BY role.id, role.nom
             HAVING COUNT(DISTINCT utilisateur.id) > 0
             ORDER BY total DESC, role.nom ASC
             LIMIT 8"
        );

        return $requete->fetchAll();
    }

    private function formationsPopulaires(DateTimeImmutable $debut, DateTimeImmutable $fin): array
    {
        $requete = $this->connexion->prepare(
            "SELECT formation.titre AS libelle, COUNT(inscription.id) AS total
             FROM formations formation
             INNER JOIN inscriptions_formations inscription ON inscription.formation_id = formation.id
             WHERE formation.statut = 'publie'
               AND inscription.date_inscription >= :debut AND inscription.date_inscription < :fin
             GROUP BY formation.id, formation.titre
             HAVING COUNT(inscription.id) > 0
             ORDER BY total DESC, formation.titre ASC
             LIMIT 5"
        );
        $requete->execute(['debut' => $debut->format('Y-m-d H:i:s'), 'fin' => $fin->format('Y-m-d H:i:s')]);

        return $requete->fetchAll();
    }

    private function activitesRecentes(): array
    {
        return $this->connexion->query(
            'SELECT action, module, created_at
             FROM journaux_activites
             ORDER BY created_at DESC, id DESC
             LIMIT 8'
        )->fetchAll();
    }

    private function produitsLesPlusVendus(DateTimeImmutable $debut, DateTimeImmutable $fin): array
    {
        $requete = $this->connexion->prepare(
            "SELECT article.nom_produit, SUM(article.quantite) AS quantite
             FROM commande_articles article
             INNER JOIN (
                 SELECT DISTINCT commande_id FROM paiements
                 WHERE statut = 'confirme' AND devise = 'XOF'
                   AND date_paiement >= :debut AND date_paiement < :fin
             ) paiement_confirme ON paiement_confirme.commande_id = article.commande_id
             INNER JOIN commandes commande ON commande.id = article.commande_id
                 AND commande.statut_paiement = 'paye' AND commande.statut NOT IN ('annulee', 'remboursee')
             GROUP BY article.nom_produit
             ORDER BY quantite DESC, article.nom_produit ASC
             LIMIT 5"
        );
        $requete->execute(['debut' => $debut->format('Y-m-d H:i:s'), 'fin' => $fin->format('Y-m-d H:i:s')]);

        return $requete->fetchAll();
    }
}
