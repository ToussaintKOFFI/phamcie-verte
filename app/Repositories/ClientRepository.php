<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;
use Throwable;

final class ClientRepository
{
    public function __construct(private readonly PDO $connexion)
    {
    }

    public function trouverParCourriel(string $courriel): ?array
    {
        $requete = $this->connexion->prepare(
            'SELECT id, nom, prenom, email, mot_de_passe, telephone, statut
             FROM utilisateurs
             WHERE email = :email
             LIMIT 1'
        );
        $requete->execute(['email' => $courriel]);

        return $requete->fetch() ?: null;
    }

    public function creerClient(string $nom, string $prenom, string $courriel, string $telephone, string $hashMotDePasse): int
    {
        $this->connexion->beginTransaction();
        try {
            $requete = $this->connexion->prepare(
                "INSERT INTO utilisateurs (nom, prenom, email, telephone, mot_de_passe, statut)
                 VALUES (:nom, :prenom, :email, :telephone, :mot_de_passe, 'actif')"
            );
            $requete->execute([
                'nom' => $nom,
                'prenom' => $prenom,
                'email' => $courriel,
                'telephone' => $telephone !== '' ? $telephone : null,
                'mot_de_passe' => $hashMotDePasse,
            ]);
            $utilisateurId = (int) $this->connexion->lastInsertId();
            $role = $this->connexion->prepare(
                "INSERT INTO utilisateur_roles (utilisateur_id, role_id)
                 SELECT :utilisateur_id, id FROM roles WHERE nom = 'client'"
            );
            $role->execute(['utilisateur_id' => $utilisateurId]);
            if ($role->rowCount() !== 1) {
                throw new \RuntimeException('Le rôle client n’est pas configuré.');
            }
            $this->connexion->commit();

            return $utilisateurId;
        } catch (Throwable $exception) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $exception;
        }
    }

    public function tentativesEchouees(string $courriel, string $adresseIp): int
    {
        $requete = $this->connexion->prepare(
            "SELECT COUNT(*)
             FROM tentatives_connexion
             WHERE email = :email AND adresse_ip = :adresse_ip
               AND statut = 'echouee'
               AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)"
        );
        $requete->execute(['email' => $courriel, 'adresse_ip' => $adresseIp]);

        return (int) $requete->fetchColumn();
    }

    public function enregistrerTentative(string $courriel, string $adresseIp, bool $reussie): void
    {
        $requete = $this->connexion->prepare(
            'INSERT INTO tentatives_connexion (email, adresse_ip, statut)
             VALUES (:email, :adresse_ip, :statut)'
        );
        $requete->execute([
            'email' => $courriel,
            'adresse_ip' => $adresseIp,
            'statut' => $reussie ? 'reussie' : 'echouee',
        ]);
    }

    public function enregistrerConnexion(int $utilisateurId): void
    {
        $requete = $this->connexion->prepare(
            'UPDATE utilisateurs SET derniere_connexion = NOW() WHERE id = :id AND statut = \'actif\''
        );
        $requete->execute(['id' => $utilisateurId]);
    }

    public function trouverProfil(int $utilisateurId): ?array
    {
        $requete = $this->connexion->prepare(
            'SELECT id, nom, prenom, email, telephone, photo
             FROM utilisateurs
             WHERE id = :id AND statut = \'actif\'
             LIMIT 1'
        );
        $requete->execute(['id' => $utilisateurId]);

        return $requete->fetch() ?: null;
    }

    public function chargerCommandes(int $utilisateurId): array
    {
        $requete = $this->connexion->prepare(
            'SELECT numero_commande, montant_total, devise, statut, statut_paiement, created_at
             FROM commandes
             WHERE utilisateur_id = :utilisateur_id
             ORDER BY created_at DESC, id DESC
             LIMIT 50'
        );
        $requete->execute(['utilisateur_id' => $utilisateurId]);

        return $requete->fetchAll();
    }

    public function journaliser(?int $utilisateurId, string $action, string $description): void
    {
        $requete = $this->connexion->prepare(
            "INSERT INTO journaux_activites
             (utilisateur_id, action, module, description, adresse_ip, navigateur)
             VALUES (:utilisateur_id, :action, 'authentification', :description, :adresse_ip, :navigateur)"
        );
        $requete->execute([
            'utilisateur_id' => $utilisateurId,
            'action' => $action,
            'description' => $description,
            'adresse_ip' => self::adresseIp(),
            'navigateur' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 1000),
        ]);
    }

    public static function adresseIp(): string
    {
        $adresseIp = $_SERVER['REMOTE_ADDR'] ?? '';

        return is_string($adresseIp) && filter_var($adresseIp, FILTER_VALIDATE_IP)
            ? $adresseIp
            : '0.0.0.0';
    }
}
