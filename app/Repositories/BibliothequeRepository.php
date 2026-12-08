<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class BibliothequeRepository
{
    public function __construct(private readonly PDO $connexion)
    {
    }

    public function compterLivresPublies(string $recherche = '', ?int $collectionId = null): int
    {
        [$conditions, $parametres] = $this->conditionsCatalogue($recherche, $collectionId);
        $requete = $this->connexion->prepare(
            'SELECT COUNT(*) FROM livres livre WHERE ' . implode(' AND ', $conditions)
        );
        $requete->execute($parametres);

        return (int) $requete->fetchColumn();
    }

    public function listerLivresPublies(
        int $limite,
        int $debut,
        string $recherche = '',
        ?int $collectionId = null
    ): array
    {
        [$conditions, $parametres] = $this->conditionsCatalogue($recherche, $collectionId);
        $requete = $this->connexion->prepare(
            "SELECT livre.id, livre.titre, livre.slug, livre.auteur, livre.description,
                    livre.couverture, livre.type_livre, livre.prix, livre.nombre_pages,
                    (livre.extrait_gratuit IS NOT NULL) AS a_extrait,
                    (livre.fichier_numerique IS NOT NULL) AS a_fichier_numerique,
                    (SELECT collection.nom
                     FROM collection_livres lien
                     INNER JOIN collections_livres collection
                       ON collection.id = lien.collection_id AND collection.statut = 1
                     WHERE lien.livre_id = livre.id
                     ORDER BY lien.ordre, lien.id LIMIT 1) AS collection
             FROM livres livre
             WHERE " . implode(' AND ', $conditions) . "
             ORDER BY livre.created_at DESC, livre.id DESC
             LIMIT :limite OFFSET :debut"
        );
        foreach ($parametres as $nom => $valeur) {
            $type = $nom === 'collection_id' ? PDO::PARAM_INT : PDO::PARAM_STR;
            $requete->bindValue(':' . $nom, $valeur, $type);
        }
        $requete->bindValue(':limite', max(1, min($limite, 48)), PDO::PARAM_INT);
        $requete->bindValue(':debut', max(0, $debut), PDO::PARAM_INT);
        $requete->execute();

        return $requete->fetchAll();
    }

    public function listerCollectionsPubliees(): array
    {
        return $this->connexion->query(
            "SELECT DISTINCT collection.id, collection.nom
             FROM collections_livres collection
             INNER JOIN collection_livres lien ON lien.collection_id = collection.id
             INNER JOIN livres livre ON livre.id = lien.livre_id AND livre.statut = 'publie'
             WHERE collection.statut = 1
             ORDER BY collection.nom"
        )->fetchAll();
    }

    public function trouverLivrePublie(string $slug): ?array
    {
        $requete = $this->connexion->prepare(
            "SELECT livre.id, livre.titre, livre.slug, livre.auteur, livre.description,
                    livre.couverture, livre.type_livre, livre.prix, livre.nombre_pages,
                    (livre.extrait_gratuit IS NOT NULL) AS a_extrait,
                    (livre.fichier_numerique IS NOT NULL) AS a_fichier_numerique,
                    (SELECT collection.nom
                     FROM collection_livres lien
                     INNER JOIN collections_livres collection
                       ON collection.id = lien.collection_id AND collection.statut = 1
                     WHERE lien.livre_id = livre.id
                     ORDER BY lien.ordre, lien.id LIMIT 1) AS collection
             FROM livres livre
             WHERE livre.slug = :slug AND livre.statut = 'publie'
             LIMIT 1"
        );
        $requete->execute(['slug' => $slug]);
        $livre = $requete->fetch();

        return $livre ?: null;
    }

    public function trouverExtraitPublie(string $slug): ?array
    {
        $requete = $this->connexion->prepare(
            "SELECT id, titre, extrait_gratuit
             FROM livres WHERE slug = :slug AND statut = 'publie' LIMIT 1"
        );
        $requete->execute(['slug' => $slug]);
        $livre = $requete->fetch();

        return $livre ?: null;
    }

    public function trouverFichierPublie(string $slug): ?array
    {
        $requete = $this->connexion->prepare(
            "SELECT id, titre, type_livre, fichier_numerique
             FROM livres WHERE slug = :slug AND statut = 'publie' LIMIT 1"
        );
        $requete->execute(['slug' => $slug]);
        $livre = $requete->fetch();

        return $livre ?: null;
    }

    public function aDroitActif(int $utilisateurId, int $livreId): bool
    {
        $requete = $this->connexion->prepare(
            "SELECT 1
             FROM droits_acces_livres droit
             INNER JOIN utilisateurs utilisateur
               ON utilisateur.id = droit.utilisateur_id AND utilisateur.statut = 'actif'
             LEFT JOIN commandes commande ON commande.id = droit.commande_id
             WHERE droit.utilisateur_id = :utilisateur
               AND droit.livre_id = :livre
               AND droit.statut = 'actif'
               AND droit.date_debut <= CURRENT_TIMESTAMP
               AND (droit.date_fin IS NULL OR droit.date_fin >= CURRENT_TIMESTAMP)
               AND (
                    droit.commande_id IS NULL
                    OR (
                        commande.utilisateur_id = droit.utilisateur_id
                        AND (
                            commande.statut_paiement = 'paye'
                            OR (
                                commande.statut_paiement = 'simule'
                                AND EXISTS (
                                    SELECT 1 FROM simulations_paiement simulation
                                    WHERE simulation.commande_id = commande.id
                                      AND simulation.statut = 'simulated_success'
                                )
                            )
                        )
                    )
               )
             LIMIT 1"
        );
        $requete->execute(['utilisateur' => $utilisateurId, 'livre' => $livreId]);

        return $requete->fetchColumn() !== false;
    }

    public function livresAccessibles(int $utilisateurId): array
    {
        $requete = $this->connexion->prepare(
            "SELECT DISTINCT livre.id, livre.titre, livre.slug, livre.auteur, livre.couverture,
                    livre.type_livre, livre.fichier_numerique IS NOT NULL AS a_fichier_numerique
             FROM droits_acces_livres droit
             INNER JOIN utilisateurs utilisateur
               ON utilisateur.id = droit.utilisateur_id AND utilisateur.statut = 'actif'
             INNER JOIN livres livre
               ON livre.id = droit.livre_id AND livre.statut = 'publie'
             LEFT JOIN commandes commande ON commande.id = droit.commande_id
             WHERE droit.utilisateur_id = :utilisateur
               AND droit.statut = 'actif'
               AND droit.date_debut <= CURRENT_TIMESTAMP
               AND (droit.date_fin IS NULL OR droit.date_fin >= CURRENT_TIMESTAMP)
               AND (
                    droit.commande_id IS NULL
                    OR (
                        commande.utilisateur_id = droit.utilisateur_id
                        AND (
                            commande.statut_paiement = 'paye'
                            OR (
                                commande.statut_paiement = 'simule'
                                AND EXISTS (
                                    SELECT 1 FROM simulations_paiement simulation
                                    WHERE simulation.commande_id = commande.id
                                      AND simulation.statut = 'simulated_success'
                                )
                            )
                        )
                    )
               )
             ORDER BY livre.titre"
        );
        $requete->execute(['utilisateur' => $utilisateurId]);

        return $requete->fetchAll();
    }

    private function conditionsCatalogue(string $recherche, ?int $collectionId): array
    {
        $conditions = ["livre.statut = 'publie'"];
        $parametres = [];
        if ($recherche !== '') {
            $conditions[] = '(livre.titre LIKE :recherche_titre
                OR livre.auteur LIKE :recherche_auteur
                OR livre.description LIKE :recherche_description)';
            $motif = '%' . $recherche . '%';
            $parametres += [
                'recherche_titre' => $motif,
                'recherche_auteur' => $motif,
                'recherche_description' => $motif,
            ];
        }
        if ($collectionId !== null) {
            $conditions[] = 'EXISTS (
                SELECT 1 FROM collection_livres filtre_lien
                WHERE filtre_lien.livre_id = livre.id AND filtre_lien.collection_id = :collection_id
            )';
            $parametres['collection_id'] = $collectionId;
        }

        return [$conditions, $parametres];
    }
}
