<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;
use Throwable;

final class ContactRepository
{
    public function __construct(private readonly PDO $connexion)
    {
    }

    public function chargerCoordonnees(): array
    {
        $requete = $this->connexion->query(
            "SELECT cle, valeur FROM parametres WHERE groupe = 'contact'"
        );
        $parametres = [];
        foreach ($requete->fetchAll() as $ligne) {
            $parametres[$ligne['cle']] = $ligne['valeur'];
        }

        return $parametres;
    }

    public function chargerCategoriesDemandes(): array
    {
        return $this->connexion->query(
            'SELECT id, slug, nom FROM categories_demandes WHERE statut = 1 ORDER BY ordre, nom'
        )->fetchAll();
    }

    public function chargerCategoriesFaq(bool $admin = false): array
    {
        $sql = 'SELECT id, nom, slug, ordre, statut FROM categories_faq';
        if (!$admin) {
            $sql .= ' WHERE statut = 1';
        }

        return $this->connexion->query($sql . ' ORDER BY ordre, nom')->fetchAll();
    }

    public function rechercherFaq(string $recherche = '', ?int $categorieId = null): array
    {
        $conditions = ["faq.statut = 'publie'", 'categorie.statut = 1'];
        $parametres = [];
        if ($recherche !== '') {
            $conditions[] = '(faq.question LIKE :question OR faq.reponse LIKE :reponse)';
            $parametres['question'] = '%' . $recherche . '%';
            $parametres['reponse'] = '%' . $recherche . '%';
        }
        if ($categorieId !== null) {
            $conditions[] = 'faq.categorie_id = :categorie';
            $parametres['categorie'] = $categorieId;
        }

        $requete = $this->connexion->prepare(
            'SELECT faq.id, faq.question, faq.reponse, faq.ordre,
                    categorie.nom AS categorie_nom, categorie.slug AS categorie_slug
             FROM faq
             INNER JOIN categories_faq categorie ON categorie.id = faq.categorie_id
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY categorie.ordre, faq.ordre, faq.id'
        );
        $requete->execute($parametres);

        return $requete->fetchAll();
    }

    public function compterDemandesRecentes(string $ipHash, string $depuis): int
    {
        $requete = $this->connexion->prepare(
            'SELECT COUNT(*) FROM demandes_contact
             WHERE ip_hash = :ip_hash AND created_at >= :depuis'
        );
        $requete->execute(['ip_hash' => $ipHash, 'depuis' => $depuis]);

        return (int) $requete->fetchColumn();
    }

    public function creerDemande(array $donnees): array
    {
        $reference = 'LPV-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(5)));
        $this->connexion->beginTransaction();
        try {
            $demande = $this->connexion->prepare(
                "INSERT INTO demandes_contact
                 (reference, utilisateur_id, categorie_id, nom, prenom, email, telephone, sujet,
                  consentement, version_consentement, consentement_le, ip_hash)
                 VALUES
                 (:reference, :utilisateur, :categorie, :nom, :prenom, :email, :telephone, :sujet,
                  1, 'contact-v1', NOW(), :ip_hash)"
            );
            $demande->execute([
                'reference' => $reference,
                'utilisateur' => $donnees['utilisateur_id'],
                'categorie' => $donnees['categorie_id'],
                'nom' => $donnees['nom'],
                'prenom' => $donnees['prenom'],
                'email' => $donnees['email'],
                'telephone' => $donnees['telephone'],
                'sujet' => $donnees['sujet'],
                'ip_hash' => $donnees['ip_hash'],
            ]);
            $demandeId = (int) $this->connexion->lastInsertId();
            $message = $this->connexion->prepare(
                "INSERT INTO messages_contact (demande_id, auteur_id, auteur_type, auteur_nom, message)
                 VALUES (:demande, :auteur, 'demandeur', :nom, :message)"
            );
            $message->execute([
                'demande' => $demandeId,
                'auteur' => $donnees['utilisateur_id'],
                'nom' => trim($donnees['prenom'] . ' ' . $donnees['nom']),
                'message' => $donnees['message'],
            ]);
            $historique = $this->connexion->prepare(
                "INSERT INTO historique_demandes (demande_id, utilisateur_id, action, nouvelle_valeur)
                 VALUES (:demande, :utilisateur, 'demande_creee', 'nouveau')"
            );
            $historique->execute([
                'demande' => $demandeId,
                'utilisateur' => $donnees['utilisateur_id'],
            ]);
            $this->connexion->commit();

            return ['id' => $demandeId, 'reference' => $reference];
        } catch (Throwable $exception) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $exception;
        }
    }

    public function rechercherDemandes(string $recherche, string $statut): array
    {
        $conditions = [];
        $parametres = [];
        if ($statut !== '') {
            $conditions[] = 'demande.statut = :statut';
            $parametres['statut'] = $statut;
        }
        if ($recherche !== '') {
            $conditions[] = '(demande.reference LIKE :reference OR demande.nom LIKE :nom
                OR demande.prenom LIKE :prenom OR demande.email LIKE :email OR demande.sujet LIKE :sujet)';
            $like = '%' . $recherche . '%';
            $parametres += [
                'reference' => $like,
                'nom' => $like,
                'prenom' => $like,
                'email' => $like,
                'sujet' => $like,
            ];
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $requete = $this->connexion->prepare(
            "SELECT demande.id, demande.reference, demande.nom, demande.prenom, demande.email,
                    demande.sujet, demande.statut, demande.priorite, demande.created_at,
                    categorie.nom AS categorie_nom,
                    (SELECT COUNT(*) FROM messages_contact message WHERE message.demande_id = demande.id) AS nombre_messages
             FROM demandes_contact demande
             INNER JOIN categories_demandes categorie ON categorie.id = demande.categorie_id
             {$where}
             ORDER BY FIELD(demande.statut, 'nouveau', 'en_cours', 'en_attente', 'resolu', 'ferme'),
                      demande.created_at DESC, demande.id DESC
             LIMIT 200"
        );
        $requete->execute($parametres);

        return $requete->fetchAll();
    }

    public function trouverDemande(int $id): ?array
    {
        $requete = $this->connexion->prepare(
            'SELECT demande.*, categorie.nom AS categorie_nom,
                    responsable.nom AS responsable_nom, responsable.prenom AS responsable_prenom
             FROM demandes_contact demande
             INNER JOIN categories_demandes categorie ON categorie.id = demande.categorie_id
             LEFT JOIN utilisateurs responsable ON responsable.id = demande.responsable_id
             WHERE demande.id = :id LIMIT 1'
        );
        $requete->execute(['id' => $id]);
        $demande = $requete->fetch();
        if (!$demande) {
            return null;
        }
        $messages = $this->connexion->prepare(
            'SELECT message.id, message.auteur_id, message.auteur_type, message.auteur_nom,
                    message.message, message.created_at
             FROM messages_contact message
             WHERE message.demande_id = :id ORDER BY message.created_at, message.id'
        );
        $messages->execute(['id' => $id]);
        $demande['messages'] = $messages->fetchAll();
        $historique = $this->connexion->prepare(
            'SELECT historique.action, historique.ancienne_valeur, historique.nouvelle_valeur,
                    historique.created_at, utilisateur.prenom, utilisateur.nom
             FROM historique_demandes historique
             LEFT JOIN utilisateurs utilisateur ON utilisateur.id = historique.utilisateur_id
             WHERE historique.demande_id = :id ORDER BY historique.created_at DESC, historique.id DESC'
        );
        $historique->execute(['id' => $id]);
        $demande['historique'] = $historique->fetchAll();

        return $demande;
    }

    public function chargerAgents(): array
    {
        return $this->connexion->query(
            "SELECT DISTINCT utilisateur.id, utilisateur.nom, utilisateur.prenom
             FROM utilisateurs utilisateur
             INNER JOIN utilisateur_roles utilisateur_role ON utilisateur_role.utilisateur_id = utilisateur.id
             INNER JOIN roles role ON role.id = utilisateur_role.role_id AND role.nom <> 'client'
             WHERE utilisateur.statut = 'actif'
             ORDER BY utilisateur.nom, utilisateur.prenom"
        )->fetchAll();
    }

    public function modifierDemande(int $id, int $utilisateurId, string $statut, string $priorite, ?int $responsableId): void
    {
        $this->connexion->beginTransaction();
        try {
            $verrou = $this->connexion->prepare(
                'SELECT statut, priorite, responsable_id FROM demandes_contact WHERE id = :id FOR UPDATE'
            );
            $verrou->execute(['id' => $id]);
            $actuelle = $verrou->fetch();
            if (!$actuelle) {
                throw new \RuntimeException('Demande de contact introuvable.');
            }
            $miseAJour = $this->connexion->prepare(
                'UPDATE demandes_contact SET statut = :statut, priorite = :priorite,
                    responsable_id = :responsable WHERE id = :id'
            );
            $miseAJour->execute([
                'statut' => $statut,
                'priorite' => $priorite,
                'responsable' => $responsableId,
                'id' => $id,
            ]);
            foreach ([
                'statut_modifie' => [$actuelle['statut'], $statut],
                'priorite_modifiee' => [$actuelle['priorite'], $priorite],
                'responsable_modifie' => [
                    $actuelle['responsable_id'] === null ? null : (string) $actuelle['responsable_id'],
                    $responsableId === null ? null : (string) $responsableId,
                ],
            ] as $action => [$ancienneValeur, $nouvelleValeur]) {
                if ($ancienneValeur === $nouvelleValeur) {
                    continue;
                }
                $historique = $this->connexion->prepare(
                    'INSERT INTO historique_demandes
                     (demande_id, utilisateur_id, action, ancienne_valeur, nouvelle_valeur)
                     VALUES (:demande, :utilisateur, :action, :ancienne, :nouvelle)'
                );
                $historique->execute([
                    'demande' => $id,
                    'utilisateur' => $utilisateurId,
                    'action' => $action,
                    'ancienne' => $ancienneValeur,
                    'nouvelle' => $nouvelleValeur,
                ]);
            }
            $this->connexion->commit();
        } catch (Throwable $exception) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $exception;
        }
    }

    public function ajouterReponse(int $id, int $utilisateurId, string $nom, string $message): array
    {
        $this->connexion->beginTransaction();
        try {
            $requete = $this->connexion->prepare(
                'SELECT reference, email, prenom, nom FROM demandes_contact WHERE id = :id FOR UPDATE'
            );
            $requete->execute(['id' => $id]);
            $demande = $requete->fetch();
            if (!$demande) {
                throw new \RuntimeException('Demande de contact introuvable.');
            }
            $reponse = $this->connexion->prepare(
                "INSERT INTO messages_contact (demande_id, auteur_id, auteur_type, auteur_nom, message)
                 VALUES (:demande, :auteur, 'agent', :nom, :message)"
            );
            $reponse->execute([
                'demande' => $id,
                'auteur' => $utilisateurId,
                'nom' => $nom,
                'message' => $message,
            ]);
            $historique = $this->connexion->prepare(
                "INSERT INTO historique_demandes (demande_id, utilisateur_id, action)
                 VALUES (:demande, :utilisateur, 'reponse_envoyee')"
            );
            $historique->execute(['demande' => $id, 'utilisateur' => $utilisateurId]);
            $this->connexion->commit();

            return [
                'reference' => $demande['reference'],
                'email' => $demande['email'],
                'prenom' => $demande['prenom'],
                'nom' => $demande['nom'],
            ];
        } catch (Throwable $exception) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $exception;
        }
    }

    public function rechercherFaqAdmin(): array
    {
        return $this->connexion->query(
            'SELECT faq.*, categorie.nom AS categorie_nom
             FROM faq
             INNER JOIN categories_faq categorie ON categorie.id = faq.categorie_id
             ORDER BY categorie.ordre, faq.ordre, faq.id DESC LIMIT 500'
        )->fetchAll();
    }

    public function trouverFaqAdmin(int $id): ?array
    {
        $requete = $this->connexion->prepare('SELECT * FROM faq WHERE id = :id LIMIT 1');
        $requete->execute(['id' => $id]);
        return $requete->fetch() ?: null;
    }

    public function enregistrerFaq(
        ?int $id,
        int $categorieId,
        string $question,
        string $reponse,
        string $statut,
        int $ordre,
        int $utilisateurId
    ): int {
        if ($id === null) {
            $requete = $this->connexion->prepare(
                'INSERT INTO faq (categorie_id, question, reponse, statut, ordre, modifie_par)
                 VALUES (:categorie, :question, :reponse, :statut, :ordre, :utilisateur)'
            );
            $requete->execute([
                'categorie' => $categorieId,
                'question' => $question,
                'reponse' => $reponse,
                'statut' => $statut,
                'ordre' => $ordre,
                'utilisateur' => $utilisateurId,
            ]);
            return (int) $this->connexion->lastInsertId();
        }

        $requete = $this->connexion->prepare(
            'UPDATE faq SET categorie_id = :categorie, question = :question, reponse = :reponse,
                statut = :statut, ordre = :ordre, modifie_par = :utilisateur WHERE id = :id'
        );
        $requete->execute([
            'categorie' => $categorieId,
            'question' => $question,
            'reponse' => $reponse,
            'statut' => $statut,
            'ordre' => $ordre,
            'utilisateur' => $utilisateurId,
            'id' => $id,
        ]);
        return $id;
    }

    public function enregistrerCategorieFaq(?int $id, string $nom, string $slug, int $ordre, int $statut): void
    {
        if ($id === null) {
            $requete = $this->connexion->prepare(
                'INSERT INTO categories_faq (nom, slug, ordre, statut) VALUES (:nom, :slug, :ordre, :statut)'
            );
            $requete->execute(['nom' => $nom, 'slug' => $slug, 'ordre' => $ordre, 'statut' => $statut]);
            return;
        }

        $requete = $this->connexion->prepare(
            'UPDATE categories_faq SET nom = :nom, slug = :slug, ordre = :ordre, statut = :statut WHERE id = :id'
        );
        $requete->execute([
            'nom' => $nom,
            'slug' => $slug,
            'ordre' => $ordre,
            'statut' => $statut,
            'id' => $id,
        ]);
    }

    public function verifierSlugCategorieFaq(string $slug, ?int $id = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM categories_faq WHERE slug = :slug';
        $parametres = ['slug' => $slug];
        if ($id !== null) {
            $sql .= ' AND id <> :id';
            $parametres['id'] = $id;
        }
        $requete = $this->connexion->prepare($sql);
        $requete->execute($parametres);

        return (int) $requete->fetchColumn() === 0;
    }

    public function enregistrerCoordonnees(array $coordonnees, int $utilisateurId): void
    {
        $requete = $this->connexion->prepare(
            "INSERT INTO parametres (cle, valeur, groupe, modifie_par)
             VALUES (:cle, :valeur, 'contact', :utilisateur)
             ON DUPLICATE KEY UPDATE valeur = VALUES(valeur), groupe = 'contact', modifie_par = VALUES(modifie_par)"
        );
        $this->connexion->beginTransaction();
        try {
            foreach ($coordonnees as $cle => $valeur) {
                $requete->execute([
                    'cle' => 'contact.' . $cle,
                    'valeur' => $valeur,
                    'utilisateur' => $utilisateurId,
                ]);
            }
            $this->connexion->commit();
        } catch (Throwable $exception) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $exception;
        }
    }
}
