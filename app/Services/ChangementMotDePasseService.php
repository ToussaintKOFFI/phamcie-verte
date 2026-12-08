<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ErreurApplication;
use PDO;
use Throwable;

final class ChangementMotDePasseService
{
    public function __construct(private readonly PDO $connexion)
    {
    }

    public function changer(int $utilisateurId, mixed $actuel, mixed $nouveau, mixed $confirmation): void
    {
        if (!is_string($actuel) || $actuel === '' || strlen($actuel) > 200
            || !is_string($nouveau) || !is_string($confirmation)
            || !hash_equals($nouveau, $confirmation)) {
            throw new ErreurApplication('Les informations de mot de passe sont invalides.', 422);
        }

        $longueur = preg_match_all('/./us', $nouveau);
        if ($longueur === false || $longueur < 8 || strlen($nouveau) > 72) {
            throw new ErreurApplication('Le nouveau mot de passe doit comporter au moins 8 caractères et au plus 72 octets.', 422);
        }

        $requete = $this->connexion->prepare(
            "SELECT mot_de_passe FROM utilisateurs WHERE id = :id AND statut = 'actif'"
        );
        $requete->execute(['id' => $utilisateurId]);
        $hashActuel = $requete->fetchColumn();
        if (!is_string($hashActuel) || !password_verify($actuel, $hashActuel)) {
            throw new ErreurApplication('Le mot de passe actuel est incorrect.', 422);
        }
        if (password_verify($nouveau, $hashActuel)) {
            throw new ErreurApplication('Choisissez un mot de passe différent de l’actuel.', 422);
        }

        $miseAJour = $this->connexion->prepare(
            "UPDATE utilisateurs SET mot_de_passe = :mot_de_passe
             WHERE id = :id AND statut = 'actif'"
        );
        $miseAJour->execute([
            'mot_de_passe' => password_hash($nouveau, PASSWORD_DEFAULT),
            'id' => $utilisateurId,
        ]);
        if ($miseAJour->rowCount() !== 1) {
            throw new ErreurApplication('Le mot de passe n’a pas pu être modifié.', 409);
        }
        try {
            $profil = $this->connexion->prepare(
                "SELECT prenom, email FROM utilisateurs WHERE id = :id AND statut = 'actif' LIMIT 1"
            );
            $profil->execute(['id' => $utilisateurId]);
            $donnees = $profil->fetch(PDO::FETCH_ASSOC);
            if ($donnees) {
                (new EmailQueueService($this->connexion))->mettreEnFile(
                    (string) $donnees['email'],
                    'mot_de_passe_modifie',
                    ['prenom' => (string) $donnees['prenom'], 'lien_compte' => rtrim((string) ($_ENV['APP_URL'] ?? getenv('APP_URL') ?: ''), '/') . '/client'],
                    'transactionnel',
                    $utilisateurId,
                    hash('sha256', 'password-change:' . $utilisateurId . ':' . gmdate('YmdHis'))
                );
            }
        } catch (Throwable $exception) {
            error_log('La confirmation du changement de mot de passe n’a pas été mise en file.');
        }
    }
}
