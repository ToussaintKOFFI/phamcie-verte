<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use RuntimeException;
use Throwable;

final class EmailPreferenceService
{
    public const CATEGORIES = [
        'produits' => 'Nouveaux produits et retours en stock',
        'livres' => 'Livres et bibliothèque',
        'formations' => 'Actualités et nouvelles formations',
        'actualites' => 'Conseils et actualités',
        'promotions' => 'Promotions et offres commerciales',
        'evenements' => 'Événements',
        'conseils' => 'Conseils de santé naturelle',
        'newsletter' => 'Newsletter',
    ];

    public function __construct(private readonly PDO $connexion)
    {
    }

    public function charger(int $utilisateurId, string $email): array
    {
        $requete = $this->connexion->prepare(
            'SELECT categorie, actif FROM email_preferences WHERE email = :email'
        );
        $requete->execute(['email' => strtolower($email)]);
        $etat = [];
        foreach ($requete->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
            $etat[(string) $ligne['categorie']] = (bool) $ligne['actif'];
        }
        $resultat = [];
        foreach (self::CATEGORIES as $cle => $libelle) {
            $resultat[$cle] = ['libelle' => $libelle, 'actif' => $etat[$cle] ?? false];
        }

        return $resultat;
    }

    public function enregistrer(int $utilisateurId, string $email, array $choix): void
    {
        $email = strtolower(trim($email));
        if ($utilisateurId < 1 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('Le profil de communication est invalide.');
        }
        $this->connexion->beginTransaction();
        try {
            foreach (self::CATEGORIES as $categorie => $_libelle) {
                $actif = isset($choix[$categorie]) && in_array($choix[$categorie], [true, 1, '1', 'on', 'oui'], true);
                $ancien = $this->connexion->prepare(
                    'SELECT actif FROM email_preferences WHERE email = :email AND categorie = :categorie LIMIT 1 FOR UPDATE'
                );
                $ancien->execute(['email' => $email, 'categorie' => $categorie]);
                $valeurExistante = $ancien->fetchColumn();
                $requete = $this->connexion->prepare(
                    'INSERT INTO email_preferences (utilisateur_id, email, categorie, actif, source, version_consentement)
                     VALUES (:utilisateur, :email, :categorie, :actif, \'espace_client\', \'v1\')
                     ON DUPLICATE KEY UPDATE utilisateur_id = VALUES(utilisateur_id), actif = VALUES(actif),
                       source = \'espace_client\', version_consentement = \'v1\', updated_at = CURRENT_TIMESTAMP'
                );
                $requete->execute([
                    'utilisateur' => $utilisateurId,
                    'email' => $email,
                    'categorie' => $categorie,
                    'actif' => $actif ? 1 : 0,
                ]);
                if ($valeurExistante === false || (bool) $valeurExistante !== $actif) {
                    $preuve = $this->connexion->prepare(
                        'INSERT INTO email_consentements (utilisateur_id, email, categorie, accepte, source, version_document)
                         VALUES (:utilisateur, :email, :categorie, :accepte, \'espace_client\', \'v1\')'
                    );
                    $preuve->execute([
                        'utilisateur' => $utilisateurId,
                        'email' => $email,
                        'categorie' => $categorie,
                        'accepte' => $actif ? 1 : 0,
                    ]);
                }
                if ($categorie === 'newsletter') {
                    if ($actif) {
                        $newsletter = $this->connexion->prepare(
                            "INSERT INTO newsletter (email, nom, statut, date_inscription)
                             SELECT :email, CONCAT(prenom, ' ', nom), 'actif', UTC_TIMESTAMP()
                             FROM utilisateurs WHERE id = :utilisateur
                             ON DUPLICATE KEY UPDATE statut = 'actif', date_desinscription = NULL"
                        );
                        $newsletter->execute(['email' => $email, 'utilisateur' => $utilisateurId]);
                    } else {
                        $this->connexion->prepare(
                            "UPDATE newsletter SET statut = 'desinscrit', date_desinscription = UTC_TIMESTAMP() WHERE email = :email"
                        )->execute(['email' => $email]);
                    }
                }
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
