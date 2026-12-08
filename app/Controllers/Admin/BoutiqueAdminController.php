<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Exceptions\ErreurApplication;
use App\Helpers\AdminAccess;
use App\Helpers\Html;
use App\Helpers\JetonCsrf;
use App\Services\EmailCampaignService;
use App\Services\EmailDatePlanificationService;
use App\Services\ImageProduitService;
use App\Services\MediaAdministrationService;
use App\Services\AdministrationAffichage;
use App\Services\NotificationNouveauProduitService;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

final class BoutiqueAdminController
{
    public function index(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['produits.gerer', 'commandes.consulter']);
        $stats = [
            'categories' => (int) $connexion->query('SELECT COUNT(*) FROM categories WHERE statut = 1')->fetchColumn(),
            'produits' => (int) $connexion->query("SELECT COUNT(*) FROM produits WHERE statut = 'publie'")->fetchColumn(),
            'commandes' => (int) $connexion->query("SELECT COUNT(*) FROM commandes WHERE statut = 'en_attente'")->fetchColumn(),
        ];
        $this->afficher('tableau-bord', ['utilisateurId' => $utilisateurId, 'stats' => $stats]);
    }

    public function categories(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['produits.gerer']);
        $medias = (new MediaAdministrationService($connexion))->lister();
        $categories = $connexion->query(
            'SELECT id, parent_id, nom, slug, description, image, statut, ordre_affichage
             FROM categories ORDER BY ordre_affichage ASC, nom ASC'
        )->fetchAll();
        $categorieModification = null;
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id !== false && $id !== null) {
            $requete = $connexion->prepare('SELECT * FROM categories WHERE id = :id LIMIT 1');
            $requete->execute(['id' => $id]);
            $categorieModification = $requete->fetch() ?: null;
            if ($categorieModification === null) {
                throw new ErreurApplication('Catégorie introuvable.', 404);
            }
        }
        $this->afficher('categories', compact('utilisateurId', 'categories', 'categorieModification', 'medias'));
    }

    public function produits(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['produits.gerer']);
        $categories = $connexion->query('SELECT id, nom FROM categories WHERE statut = 1 ORDER BY ordre_affichage, nom')->fetchAll();
        $produits = $connexion->query(
            "SELECT p.id, p.reference, p.nom, p.slug, p.prix_vente, p.prix_promotionnel,
                    p.type_produit, p.statut, p.est_mis_en_avant, c.nom AS categorie_nom,
                    COALESCE(stock.quantite, 0) AS stock_disponible
             FROM produits p
             INNER JOIN categories c ON c.id = p.categorie_id
             LEFT JOIN (
               SELECT produit_id, SUM(quantite_restante) AS quantite
               FROM lots_produits
               WHERE statut = 'disponible' AND quantite_restante > 0
                 AND (date_peremption IS NULL OR date_peremption >= CURDATE())
               GROUP BY produit_id
             ) stock ON stock.produit_id = p.id
             ORDER BY p.updated_at DESC, p.id DESC
             LIMIT 200"
        )->fetchAll();
        $produitModification = null;
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id !== false && $id !== null) {
            $requete = $connexion->prepare('SELECT * FROM produits WHERE id = :id LIMIT 1');
            $requete->execute(['id' => $id]);
            $produitModification = $requete->fetch() ?: null;
            if ($produitModification === null) {
                throw new ErreurApplication('Produit introuvable.', 404);
            }
            $images = $connexion->prepare(
                'SELECT chemin_image, texte_alternatif, est_principale
                 FROM produit_images WHERE produit_id = :id ORDER BY est_principale DESC, ordre, id'
            );
            $images->execute(['id' => $id]);
            $produitModification['images'] = $images->fetchAll();
        }
        $this->afficher('produits', compact('utilisateurId', 'categories', 'produits', 'produitModification'));
    }

    public function commandes(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['commandes.consulter']);
        $commandes = $connexion->query(
            'SELECT id, numero_commande, nom_client, montant_total, devise, statut,
                    statut_paiement, created_at
             FROM commandes ORDER BY created_at DESC, id DESC LIMIT 100'
        )->fetchAll();
        $this->afficher('commandes', compact('utilisateurId', 'commandes'));
    }

    public function modifierStatutCommande(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['commandes.gerer']);
        $this->verifierPost();
        $commandeId = $this->entier($_POST['commande_id'] ?? null, 1, PHP_INT_MAX, 'commande');
        $nouveauStatut = $_POST['statut'] ?? '';
        if (!in_array($nouveauStatut, ['en_preparation', 'annulee'], true)) {
            throw new ErreurApplication('Le statut demandé n’est pas autorisé.', 422);
        }

        $connexion->beginTransaction();
        try {
            $requete = $connexion->prepare(
                'SELECT statut, statut_paiement
                 FROM commandes WHERE id = :id FOR UPDATE'
            );
            $requete->execute(['id' => $commandeId]);
            $commande = $requete->fetch();
            if (!$commande) {
                throw new ErreurApplication('Commande introuvable.', 404);
            }
            $annulationPermise = $nouveauStatut === 'annulee'
                && $commande['statut'] === 'en_attente'
                && in_array($commande['statut_paiement'], ['en_attente', 'echoue'], true);
            $preparationPermise = $nouveauStatut === 'en_preparation'
                && $commande['statut'] === 'payee'
                && $commande['statut_paiement'] === 'paye';
            if (!$annulationPermise && !$preparationPermise) {
                throw new ErreurApplication('Cette transition est invalide ou nécessite une vérification de paiement.', 409);
            }

            $miseAJour = $connexion->prepare('UPDATE commandes SET statut = :statut WHERE id = :id');
            $miseAJour->execute(['statut' => $nouveauStatut, 'id' => $commandeId]);
            $historique = $connexion->prepare(
                'INSERT INTO historique_commandes
                 (commande_id, ancien_statut, nouveau_statut, commentaire, modifie_par)
                 VALUES (:commande_id, :ancien, :nouveau, :commentaire, :utilisateur_id)'
            );
            $historique->execute([
                'commande_id' => $commandeId,
                'ancien' => $commande['statut'],
                'nouveau' => $nouveauStatut,
                'commentaire' => 'Statut modifié depuis l’administration boutique.',
                'utilisateur_id' => $utilisateurId,
            ]);
            $this->journaliser($connexion, $utilisateurId, 'commande_statut_modifie', 'Gestion boutique');
            (new \App\Services\CommandeEmailNotificationService($connexion))->notifierStatut($commandeId, $nouveauStatut);
            $connexion->commit();
        } catch (Throwable $exception) {
            if ($connexion->inTransaction()) {
                $connexion->rollBack();
            }
            throw $exception;
        }

        $_SESSION['message_admin'] = 'Le statut de la commande a été mis à jour.';
        $this->rediriger('/admin/commandes');
    }

    public function enregistrerCategorie(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['produits.gerer']);
        $this->verifierPost();
        $id = $this->identifiantOptionnel($_POST['id'] ?? '');
        if ($id !== null) {
            $existence = $connexion->prepare('SELECT id FROM categories WHERE id = :id');
            $existence->execute(['id' => $id]);
            if ($existence->fetchColumn() === false) {
                throw new ErreurApplication('Catégorie introuvable.', 404);
            }
        }
        $nom = $this->texteObligatoire($_POST['nom'] ?? null, 150, 'nom');
        $description = $this->texteOptionnel($_POST['description'] ?? '', 10000, 'description');
        $image = $this->cheminImage($_POST['image'] ?? '');
        $ordre = $this->entier($_POST['ordre_affichage'] ?? '0', 0, 100000, 'ordre');
        $statutSaisi = $_POST['statut'] ?? '1';
        if (!in_array($statutSaisi, ['0', '1'], true)) {
            throw new ErreurApplication('Le statut de la catégorie est invalide.', 422);
        }
        $statut = $statutSaisi === '1' ? 1 : 0;
        $slug = $this->slugifier($nom, 180);
        $this->verifierUnicite($connexion, 'categories', 'slug', $slug, $id, 'Ce nom de catégorie existe déjà.');

        if ($id === null) {
            $requete = $connexion->prepare(
                'INSERT INTO categories (nom, slug, description, image, statut, ordre_affichage)
                 VALUES (:nom, :slug, :description, :image, :statut, :ordre)'
            );
        } else {
            $requete = $connexion->prepare(
                'UPDATE categories
                 SET nom = :nom, slug = :slug, description = :description, image = :image,
                     statut = :statut, ordre_affichage = :ordre
                 WHERE id = :id'
            );
            $requete->bindValue(':id', $id, PDO::PARAM_INT);
        }
        $requete->bindValue(':nom', $nom);
        $requete->bindValue(':slug', $slug);
        $requete->bindValue(':description', $description);
        $requete->bindValue(':image', $image);
        $requete->bindValue(':statut', $statut, PDO::PARAM_INT);
        $requete->bindValue(':ordre', $ordre, PDO::PARAM_INT);
        $requete->execute();
        $this->journaliser($connexion, $utilisateurId, $id === null ? 'categorie_creee' : 'categorie_modifiee', 'Gestion boutique');
        $_SESSION['message_admin'] = 'La catégorie a été enregistrée.';
        $this->rediriger('/admin/categories');
    }

    public function desactiverCategorie(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['produits.gerer']);
        $this->verifierPost();
        $id = $this->entier($_POST['id'] ?? null, 1, PHP_INT_MAX, 'catégorie');
        $existence = $connexion->prepare('SELECT id FROM categories WHERE id = :id');
        $existence->execute(['id' => $id]);
        if ($existence->fetchColumn() === false) {
            throw new ErreurApplication('Catégorie introuvable.', 404);
        }
        $requete = $connexion->prepare('UPDATE categories SET statut = 0 WHERE id = :id');
        $requete->execute(['id' => $id]);
        $this->journaliser($connexion, $utilisateurId, 'categorie_desactivee', 'Gestion boutique');
        $_SESSION['message_admin'] = 'La catégorie a été désactivée.';
        $this->rediriger('/admin/categories');
    }

    public function enregistrerProduit(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['produits.gerer']);
        $this->verifierPost();
        $id = $this->identifiantOptionnel($_POST['id'] ?? '');
        $statutAvant = null;
        $dateNotificationAvant = null;
        if ($id !== null) {
            $existence = $connexion->prepare('SELECT id, statut, notification_programmee_le FROM produits WHERE id = :id');
            $existence->execute(['id' => $id]);
            $produitExistant = $existence->fetch(PDO::FETCH_ASSOC);
            if (!$produitExistant) {
                throw new ErreurApplication('Produit introuvable.', 404);
            }
            $statutAvant = (string) $produitExistant['statut'];
            $dateNotificationAvant = $produitExistant['notification_programmee_le'] !== null
                ? (string) $produitExistant['notification_programmee_le']
                : null;
        }
        $categorieId = $this->entier($_POST['categorie_id'] ?? null, 1, PHP_INT_MAX, 'catégorie');
        $categorie = $connexion->prepare('SELECT id FROM categories WHERE id = :id AND statut = 1');
        $categorie->execute(['id' => $categorieId]);
        if (!$categorie->fetchColumn()) {
            throw new ErreurApplication('La catégorie sélectionnée n’est pas active.', 422);
        }

        $reference = $this->texteObligatoire($_POST['reference'] ?? null, 100, 'référence');
        $nom = $this->texteObligatoire($_POST['nom'] ?? null, 200, 'nom');
        $description = $this->texteObligatoire($_POST['description'] ?? null, 50000, 'description');
        $prix = $this->prix($_POST['prix_vente'] ?? null, false);
        $prixPromotionnel = $this->prix($_POST['prix_promotionnel'] ?? '', true);
        if ($prixPromotionnel !== null && (float) $prixPromotionnel >= (float) $prix) {
            throw new ErreurApplication('Le prix promotionnel doit être inférieur au prix de vente.', 422);
        }
        $type = $_POST['type_produit'] ?? '';
        $statut = $_POST['statut'] ?? '';
        if (!in_array($type, ['physique', 'numerique'], true)
            || !in_array($statut, ['brouillon', 'publie', 'archive'], true)) {
            throw new ErreurApplication('Le type ou le statut du produit est invalide.', 422);
        }
        try {
            $dateNotification = EmailDatePlanificationService::normaliser(
                $_POST['notification_programmee_le'] ?? '',
                $dateNotificationAvant
            );
        } catch (RuntimeException $exception) {
            throw new ErreurApplication($exception->getMessage(), 422, $exception);
        }
        $misEnAvantSaisi = $_POST['est_mis_en_avant'] ?? '0';
        if (!is_string($misEnAvantSaisi) || !in_array($misEnAvantSaisi, ['0', '1'], true)) {
            throw new ErreurApplication('Le choix d’affichage sur l’accueil est invalide.', 422);
        }
        $champsTexte = [];
        foreach (['composition', 'origine', 'conditionnement', 'usages_autorises', 'precautions', 'contre_indications', 'conservation', 'informations_reglementaires'] as $champ) {
            $champsTexte[$champ] = $this->texteOptionnel($_POST[$champ] ?? '', 10000, $champ);
        }
        $slug = $this->slugifier($nom, 220);
        $this->verifierUnicite($connexion, 'produits', 'slug', $slug, $id, 'Un produit utilise déjà ce nom.');
        $this->verifierUnicite($connexion, 'produits', 'reference', $reference, $id, 'Cette référence produit existe déjà.');
        $cheminsImages = (new ImageProduitService())->enregistrerPlusieurs($_FILES['images'] ?? []);

        $connexion->beginTransaction();
        try {
            $valeurs = [
                'categorie_id' => $categorieId,
                'reference' => $reference,
                'nom' => $nom,
                'slug' => $slug,
                'description' => $description,
                'prix_vente' => $prix,
                'prix_promotionnel' => $prixPromotionnel,
                'type_produit' => $type,
                'statut' => $statut,
                'notification_programmee_le' => $dateNotification,
                'est_mis_en_avant' => $misEnAvantSaisi === '1' ? 1 : 0,
            ] + $champsTexte;
            if ($id === null) {
                $colonnes = implode(', ', array_keys($valeurs));
                $marqueurs = implode(', ', array_map(static fn(string $champ): string => ':' . $champ, array_keys($valeurs)));
                $requete = $connexion->prepare('INSERT INTO produits (' . $colonnes . ') VALUES (' . $marqueurs . ')');
            } else {
                $affectations = implode(', ', array_map(static fn(string $champ): string => $champ . ' = :' . $champ, array_keys($valeurs)));
                $requete = $connexion->prepare('UPDATE produits SET ' . $affectations . ' WHERE id = :id');
                $valeurs['id'] = $id;
            }
            $requete->execute($valeurs);
            $produitId = $id ?? (int) $connexion->lastInsertId();
            if ($cheminsImages) {
                $connexion->prepare('UPDATE produit_images SET est_principale = 0 WHERE produit_id = :id')
                    ->execute(['id' => $produitId]);
                $image = $connexion->prepare(
                    'INSERT INTO produit_images (produit_id, chemin_image, texte_alternatif, est_principale)
                     VALUES (:produit_id, :chemin, :alt, :est_principale)'
                );
                foreach ($cheminsImages as $index => $cheminImage) {
                    $image->execute([
                        'produit_id' => $produitId,
                        'chemin' => $cheminImage,
                        'alt' => $nom,
                        'est_principale' => $index === 0 ? 1 : 0,
                    ]);
                }
            }
            $this->journaliser($connexion, $utilisateurId, $id === null ? 'produit_cree' : 'produit_modifie', 'Gestion boutique');
            $connexion->commit();
        } catch (Throwable $exception) {
            if ($connexion->inTransaction()) {
                $connexion->rollBack();
            }
            foreach ($cheminsImages as $cheminImage) {
                $fichierImage = dirname(__DIR__, 3) . '/public' . $cheminImage;
                if (is_file($fichierImage)) {
                    unlink($fichierImage);
                }
            }
            throw $exception;
        }

        $erreurNotification = false;
        if ($statut === 'publie' && $statutAvant !== 'publie') {
            $erreurNotification = !$this->mettreEnFileNotificationProduit($connexion, $produitId);
        } elseif ($statut === 'publie' && $dateNotification !== $dateNotificationAvant) {
            $erreurNotification = !$this->reprogrammerNotificationProduit($connexion, $produitId, $dateNotification);
        }

        $_SESSION['message_admin'] = $erreurNotification
            ? 'Le produit a été enregistré, mais la notification newsletter n’a pas pu être programmée. Consultez le journal PHP.'
            : 'Le produit a été enregistré.';
        $this->rediriger('/admin/produits');
    }

    public function archiverProduit(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['produits.gerer']);
        $this->verifierPost();
        $id = $this->entier($_POST['id'] ?? null, 1, PHP_INT_MAX, 'produit');
        $existence = $connexion->prepare('SELECT id FROM produits WHERE id = :id');
        $existence->execute(['id' => $id]);
        if ($existence->fetchColumn() === false) {
            throw new ErreurApplication('Produit introuvable.', 404);
        }
        $requete = $connexion->prepare("UPDATE produits SET statut = 'archive' WHERE id = :id");
        $requete->execute(['id' => $id]);
        $this->journaliser($connexion, $utilisateurId, 'produit_archive', 'Gestion boutique');
        $_SESSION['message_admin'] = 'Le produit a été archivé.';
        $this->rediriger('/admin/produits');
    }

    public function ajouterStock(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['stocks.gerer']);
        $this->verifierPost();
        $produitId = $this->entier($_POST['produit_id'] ?? null, 1, PHP_INT_MAX, 'produit');
        $quantite = $this->entier($_POST['quantite'] ?? null, 1, 1000000, 'quantité');
        $numeroLot = $this->texteObligatoire($_POST['numero_lot'] ?? null, 100, 'numéro de lot');
        $peremption = $_POST['date_peremption'] ?? '';
        if ($peremption !== '' && (!is_string($peremption)
            || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $peremption)
            || $peremption < date('Y-m-d')
            || \DateTimeImmutable::createFromFormat('!Y-m-d', $peremption)?->format('Y-m-d') !== $peremption)) {
            throw new ErreurApplication('La date de péremption n’est pas valide.', 422);
        }

        $connexion->beginTransaction();
        try {
            $produit = $connexion->prepare('SELECT type_produit, statut FROM produits WHERE id = :id FOR UPDATE');
            $produit->execute(['id' => $produitId]);
            $produitVerrouille = $produit->fetch(PDO::FETCH_ASSOC);
            if (!$produitVerrouille) {
                throw new ErreurApplication('Produit introuvable.', 404);
            }
            $typeProduit = (string) $produitVerrouille['type_produit'];
            if ($typeProduit !== 'physique') {
                throw new ErreurApplication('Le stock par lot concerne uniquement les produits physiques.', 422);
            }
            $stockAvant = $connexion->prepare(
                "SELECT COALESCE(SUM(quantite_restante), 0)
                 FROM lots_produits
                 WHERE produit_id = :produit_id
                   AND statut = 'disponible'
                   AND quantite_restante > 0
                   AND (date_peremption IS NULL OR date_peremption >= CURDATE())"
            );
            $stockAvant->execute(['produit_id' => $produitId]);
            $produitDevientDisponible = $produitVerrouille['statut'] === 'publie'
                && (int) $stockAvant->fetchColumn() < 1;
            $lotExistant = $connexion->prepare(
                'SELECT id FROM lots_produits
                 WHERE produit_id = :produit_id AND numero_lot = :numero_lot
                 LIMIT 1'
            );
            $lotExistant->execute([
                'produit_id' => $produitId,
                'numero_lot' => $numeroLot,
            ]);
            if ($lotExistant->fetchColumn() !== false) {
                throw new ErreurApplication(
                    'Ce numéro de lot existe déjà pour ce produit. Saisissez un numéro différent.',
                    409
                );
            }

            $lot = $connexion->prepare(
                "INSERT INTO lots_produits
                 (produit_id, numero_lot, quantite_initiale, quantite_restante, date_entree, date_peremption, statut)
                 VALUES (:produit_id, :numero_lot, :quantite_initiale, :quantite_restante, CURDATE(), :date_peremption, 'disponible')"
            );
            try {
                $lot->execute([
                    'produit_id' => $produitId,
                    'numero_lot' => $numeroLot,
                    'quantite_initiale' => $quantite,
                    'quantite_restante' => $quantite,
                    'date_peremption' => $peremption !== '' ? $peremption : null,
                ]);
            } catch (PDOException $exception) {
                if ($exception->getCode() === '23000' && (int) ($exception->errorInfo[1] ?? 0) === 1062) {
                    throw new ErreurApplication(
                        'Ce numéro de lot existe déjà pour ce produit. Saisissez un numéro différent.',
                        409,
                        $exception
                    );
                }
                throw $exception;
            }
            $lotId = (int) $connexion->lastInsertId();
            $mouvement = $connexion->prepare(
                "INSERT INTO mouvements_stock (produit_id, lot_id, utilisateur_id, type_mouvement, quantite, reference, motif)
                 VALUES (:produit_id, :lot_id, :utilisateur_id, 'entree', :quantite, :reference, 'Entrée de stock depuis l’administration boutique')"
            );
            $mouvement->execute([
                'produit_id' => $produitId,
                'lot_id' => $lotId,
                'utilisateur_id' => $utilisateurId,
                'quantite' => $quantite,
                'reference' => 'LOT-' . $lotId,
            ]);
            $this->journaliser($connexion, $utilisateurId, 'stock_ajoute', 'Gestion boutique');
            $connexion->commit();
        } catch (Throwable $exception) {
            if ($connexion->inTransaction()) {
                $connexion->rollBack();
            }
            throw $exception;
        }

        $erreurNotification = $produitDevientDisponible
            && !$this->mettreEnFileNotificationProduit($connexion, $produitId);
        $_SESSION['message_admin'] = $erreurNotification
            ? 'Le stock a été enregistré, mais la notification newsletter n’a pas pu être mise en file. Consultez le journal PHP.'
            : 'L’entrée de stock a été enregistrée.';
        $this->rediriger('/admin/produits');
    }

    private function mettreEnFileNotificationProduit(PDO $connexion, int $produitId): bool
    {
        try {
            (new NotificationNouveauProduitService($connexion))->notifierSiDisponible($produitId);

            return true;
        } catch (Throwable $exception) {
            error_log(
                'La notification newsletter du produit #' . $produitId . ' a échoué ('
                . get_class($exception) . '): ' . $exception->getMessage()
            );

            return false;
        }
    }

    private function reprogrammerNotificationProduit(PDO $connexion, int $produitId, ?string $date): bool
    {
        try {
            (new EmailCampaignService($connexion))->reprogrammerPublication(
                'nouveau_produit',
                'newsletter',
                'produit:' . $produitId,
                $date
            );

            return true;
        } catch (Throwable $exception) {
            error_log(
                'La programmation newsletter du produit #' . $produitId . ' a échoué ('
                . get_class($exception) . '): ' . $exception->getMessage()
            );

            return false;
        }
    }

    private function afficher(string $vue, array $variables): void
    {
        AdministrationAffichage::rendre(
            Database::connexion(),
            (int) ($variables['utilisateurId'] ?? 0),
            $vue,
            $variables,
            'Boutique',
            'Gestion commerciale'
        );
    }

    private function verifierPost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
            throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 419);
        }
    }

    private function texteObligatoire(mixed $valeur, int $maximum, string $champ): string
    {
        if (!is_string($valeur)) {
            throw new ErreurApplication('Le champ « ' . $champ . ' » est invalide.', 422);
        }
        $texte = trim($valeur);
        $longueur = preg_match_all('/./us', $texte);
        if ($texte === '' || $longueur === false || $longueur > $maximum) {
            throw new ErreurApplication('Le champ « ' . $champ . ' » est invalide.', 422);
        }

        return $texte;
    }

    private function texteOptionnel(mixed $valeur, int $maximum, string $champ): ?string
    {
        if (!is_string($valeur)) {
            throw new ErreurApplication('Le champ « ' . $champ . ' » est invalide.', 422);
        }

        $texte = trim($valeur);
        $longueur = preg_match_all('/./us', $texte);
        if ($longueur === false || $longueur > $maximum) {
            throw new ErreurApplication('Le champ « ' . $champ . ' » est invalide.', 422);
        }

        return $texte === '' ? null : $texte;
    }

    private function entier(mixed $valeur, int $minimum, int $maximum, string $champ): int
    {
        $entier = filter_var($valeur, FILTER_VALIDATE_INT);
        if ($entier === false || $entier < $minimum || $entier > $maximum) {
            throw new ErreurApplication('Le champ « ' . $champ . ' » est invalide.', 422);
        }

        return $entier;
    }

    private function identifiantOptionnel(mixed $valeur): ?int
    {
        if ($valeur === '' || $valeur === null) {
            return null;
        }

        return $this->entier($valeur, 1, PHP_INT_MAX, 'identifiant');
    }

    private function prix(mixed $valeur, bool $facultatif): ?string
    {
        if ($facultatif && ($valeur === '' || $valeur === null)) {
            return null;
        }
        if (!is_string($valeur) || !preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $valeur) || (float) $valeur <= 0) {
            throw new ErreurApplication('Un prix doit être un montant positif valide.', 422);
        }

        return $valeur;
    }

    private function slugifier(string $texte, int $maximum): string
    {
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texte);
        $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $ascii === false ? $texte : $ascii), '-'));
        if ($slug === '') {
            throw new ErreurApplication('Impossible de créer une adresse produit à partir de ce nom.', 422);
        }

        return substr($slug, 0, $maximum);
    }

    private function cheminImage(mixed $valeur): ?string
    {
        if ($valeur === '' || $valeur === null) {
            return null;
        }
        if (!is_string($valeur) || strlen($valeur) > 255 || str_contains($valeur, '\\')) {
            throw new ErreurApplication('Le chemin d’image est invalide.', 422);
        }
        if (str_starts_with($valeur, '/') && !str_starts_with($valeur, '//')) {
            return $valeur;
        }
        $schema = parse_url($valeur, PHP_URL_SCHEME);

        return filter_var($valeur, FILTER_VALIDATE_URL) && in_array(strtolower((string) $schema), ['http', 'https'], true)
            ? $valeur
            : throw new ErreurApplication('Le chemin d’image doit être une URL HTTP(S) ou un chemin local.', 422);
    }

    private function verifierUnicite(PDO $connexion, string $table, string $colonne, string $valeur, ?int $id, string $message): void
    {
        if (!in_array($table, ['categories', 'produits'], true)
            || !in_array($colonne, ['slug', 'reference'], true)) {
            throw new \LogicException('La vérification d’unicité utilise une colonne non autorisée.');
        }
        $sql = 'SELECT id FROM `' . $table . '` WHERE `' . $colonne . '` = :valeur';
        if ($id !== null) {
            $sql .= ' AND id <> :id';
        }
        $requete = $connexion->prepare($sql . ' LIMIT 1');
        $requete->bindValue(':valeur', $valeur);
        if ($id !== null) {
            $requete->bindValue(':id', $id, PDO::PARAM_INT);
        }
        $requete->execute();
        if ($requete->fetchColumn() !== false) {
            throw new ErreurApplication($message, 409);
        }
    }

    private function journaliser(PDO $connexion, int $utilisateurId, string $action, string $description): void
    {
        $requete = $connexion->prepare(
            "INSERT INTO journaux_activites
             (utilisateur_id, action, module, description, adresse_ip, navigateur)
             VALUES (:utilisateur_id, :action, 'boutique', :description, :adresse_ip, :navigateur)"
        );
        $requete->execute([
            'utilisateur_id' => $utilisateurId,
            'action' => $action,
            'description' => $description,
            'adresse_ip' => \App\Repositories\ClientRepository::adresseIp(),
            'navigateur' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 1000),
        ]);
    }

    private function rediriger(string $chemin): never
    {
        header('Location: ' . Html::url($chemin), true, 303);
        exit;
    }
}
