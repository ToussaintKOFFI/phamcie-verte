<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Exceptions\ErreurApplication;
use App\Helpers\AdminAccess;
use App\Helpers\Html;
use App\Helpers\JetonCsrf;
use App\Services\AdministrationAffichage;
use App\Repositories\ClientRepository;
use App\Services\ImageSanteNaturelleService;
use PDO;
use Throwable;

final class SanteNaturelleAdminController
{
    private const PERMISSION_GERER = 'sante_naturelle.gerer';
    private const PERMISSION_VERIFIER = 'sante_naturelle.verifier';
    private const PERMISSION_PUBLIER = 'sante_naturelle.publier';

    public function index(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION_GERER]);
        $stats = [
            'plantes' => (int) $connexion->query("SELECT COUNT(*) FROM plantes WHERE statut = 'publie'")->fetchColumn(),
            'a_valider' => (int) $connexion->query("SELECT COUNT(*) FROM plantes WHERE statut = 'a_valider'")->fetchColumn(),
            'articles' => (int) $connexion->query(
                "SELECT COUNT(*) FROM articles_sante s
                 INNER JOIN articles a ON a.id = s.article_id
                 WHERE a.statut = 'publie' AND s.statut_revision = 'valide'"
            )->fetchColumn(),
            'sources' => (int) $connexion->query('SELECT COUNT(*) FROM sources_documentaires WHERE est_verifiee = 1')->fetchColumn(),
        ];
        $this->afficher('tableau-bord', compact('utilisateurId', 'stats'));
    }

    public function presentation(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION_GERER]);
        $requete = $connexion->prepare("SELECT * FROM pages WHERE slug = 'sante-naturelle' LIMIT 1");
        $requete->execute();
        $presentation = $requete->fetch() ?: [];
        $peutPublier = $this->aPermission($connexion, $utilisateurId, self::PERMISSION_PUBLIER);
        $this->afficher('presentation', compact('utilisateurId', 'presentation', 'peutPublier'));
    }

    public function enregistrerPresentation(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION_GERER]);
        $this->verifierPost();
        $titre = $this->texteObligatoire($_POST['titre'] ?? null, 200, 'titre');
        $contenu = $this->texteObligatoire($_POST['contenu'] ?? null, 20000, 'contenu');
        $image = $this->cheminImage($_POST['image'] ?? '');
        $statut = $_POST['statut'] ?? 'brouillon';
        if (!in_array($statut, ['brouillon', 'publie'], true)) {
            throw new ErreurApplication('Le statut de la présentation est invalide.', 422);
        }
        if ($statut === 'publie') {
            AdminAccess::exiger($connexion, [self::PERMISSION_PUBLIER]);
        }

        $requete = $connexion->prepare("SELECT id FROM pages WHERE slug = 'sante-naturelle' LIMIT 1");
        $requete->execute();
        $pageId = $requete->fetchColumn();
        if ($pageId === false) {
            $requete = $connexion->prepare(
                'INSERT INTO pages (titre, slug, contenu, image_couverture, statut, auteur_id)
                 VALUES (:titre, \'sante-naturelle\', :contenu, :image, :statut, :auteur_id)'
            );
            $requete->execute([
                'titre' => $titre,
                'contenu' => $contenu,
                'image' => $image,
                'statut' => $statut,
                'auteur_id' => $utilisateurId,
            ]);
        } else {
            $requete = $connexion->prepare(
                'UPDATE pages SET titre = :titre, contenu = :contenu, image_couverture = :image,
                    statut = :statut, auteur_id = :auteur_id WHERE id = :id'
            );
            $requete->execute([
                'titre' => $titre,
                'contenu' => $contenu,
                'image' => $image,
                'statut' => $statut,
                'auteur_id' => $utilisateurId,
                'id' => $pageId,
            ]);
        }
        $this->journaliser($connexion, $utilisateurId, 'presentation_enregistree', 'Présentation éditoriale de la santé naturelle modifiée.');
        $this->rediriger('/admin/sante/presentation');
    }

    public function categories(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION_GERER]);
        $categoriesPlantes = $connexion->query(
            'SELECT * FROM categories_plantes ORDER BY ordre_affichage, nom'
        )->fetchAll();
        $categoriesArticles = $connexion->query(
            'SELECT * FROM categories_sante ORDER BY ordre_affichage, nom'
        )->fetchAll();
        $categorieModification = null;
        $type = $_GET['type'] ?? 'plante';
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if (!in_array($type, ['plante', 'article'], true)) {
            throw new ErreurApplication('Le type de catégorie est invalide.', 422);
        }
        if ($id !== false && $id !== null) {
            $table = $type === 'plante' ? 'categories_plantes' : 'categories_sante';
            $requete = $connexion->prepare('SELECT * FROM ' . $table . ' WHERE id = :id');
            $requete->execute(['id' => $id]);
            $categorieModification = $requete->fetch() ?: null;
            if ($categorieModification === null) {
                throw new ErreurApplication('Catégorie introuvable.', 404);
            }
        }
        $peutPublier = $this->aPermission($connexion, $utilisateurId, self::PERMISSION_PUBLIER);
        $this->afficher('categories', compact(
            'utilisateurId',
            'categoriesPlantes',
            'categoriesArticles',
            'categorieModification',
            'type',
            'peutPublier'
        ));
    }

    public function enregistrerCategorie(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION_GERER]);
        $this->verifierPost();
        $type = $_POST['type'] ?? '';
        if (!in_array($type, ['plante', 'article'], true)) {
            throw new ErreurApplication('Le type de catégorie est invalide.', 422);
        }
        $table = $type === 'plante' ? 'categories_plantes' : 'categories_sante';
        $id = $this->identifiantOptionnel($_POST['id'] ?? '');
        if ($id !== null) {
            $existe = $connexion->prepare('SELECT id FROM ' . $table . ' WHERE id = :id');
            $existe->execute(['id' => $id]);
            if ($existe->fetchColumn() === false) {
                throw new ErreurApplication('Catégorie introuvable.', 404);
            }
        }
        $nom = $this->texteObligatoire($_POST['nom'] ?? null, 150, 'nom');
        $description = $this->texteOptionnel($_POST['description'] ?? '', 10000, 'description');
        $ordre = $this->entier($_POST['ordre_affichage'] ?? '0', 0, 100000, 'ordre');
        $statutSaisi = $_POST['statut'] ?? '0';
        if (!in_array($statutSaisi, ['0', '1'], true)) {
            throw new ErreurApplication('Le statut de la catégorie est invalide.', 422);
        }
        $active = $statutSaisi === '1';
        if ($active) {
            AdminAccess::exiger($connexion, [self::PERMISSION_PUBLIER]);
        }
        $slug = $this->slugUnique($connexion, $table, $nom, $id);

        if ($id === null) {
            $requete = $connexion->prepare(
                'INSERT INTO ' . $table . ' (nom, slug, description, statut, ordre_affichage)
                 VALUES (:nom, :slug, :description, :statut, :ordre)'
            );
        } else {
            $requete = $connexion->prepare(
                'UPDATE ' . $table . '
                 SET nom = :nom, slug = :slug, description = :description, statut = :statut,
                     ordre_affichage = :ordre WHERE id = :id'
            );
            $requete->bindValue(':id', $id, PDO::PARAM_INT);
        }
        $requete->bindValue(':nom', $nom);
        $requete->bindValue(':slug', $slug);
        $requete->bindValue(':description', $description);
        $requete->bindValue(':statut', $active ? 1 : 0, PDO::PARAM_INT);
        $requete->bindValue(':ordre', $ordre, PDO::PARAM_INT);
        $requete->execute();
        $this->journaliser($connexion, $utilisateurId, 'categorie_sante_enregistree', 'Catégorie du module santé naturelle modifiée.');
        $this->rediriger('/admin/sante/categories');
    }

    public function plantes(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION_GERER]);
        $plantes = $connexion->query(
            "SELECT p.id, p.nom_courant, p.nom_scientifique, p.slug, p.statut, p.a_la_une,
                    (SELECT COUNT(*) FROM plante_sources ps
                     INNER JOIN sources_documentaires s ON s.id = ps.source_id AND s.est_verifiee = 1
                     WHERE ps.plante_id = p.id) AS sources_verifiees
             FROM plantes p ORDER BY p.updated_at DESC, p.id DESC LIMIT 200"
        )->fetchAll();
        $planteModification = null;
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id !== false && $id !== null) {
            $requete = $connexion->prepare('SELECT * FROM plantes WHERE id = :id');
            $requete->execute(['id' => $id]);
            $planteModification = $requete->fetch() ?: null;
            if ($planteModification === null) {
                throw new ErreurApplication('Fiche plante introuvable.', 404);
            }
            $planteModification['images'] = $this->chargerImagesAdmin($connexion, (int) $id);
            $planteModification['categories'] = $this->idsLies($connexion, 'plante_categories', 'categorie_id', 'plante_id', (int) $id);
            $planteModification['sources'] = $this->idsLies($connexion, 'plante_sources', 'source_id', 'plante_id', (int) $id);
            $planteModification['produits'] = $this->idsLies($connexion, 'plante_produits', 'produit_id', 'plante_id', (int) $id);
            $planteModification['informations'] = $this->chargerInformationsAdmin($connexion, (int) $id);
        }
        $categories = $connexion->query('SELECT id, nom FROM categories_plantes WHERE statut = 1 ORDER BY ordre_affichage, nom')->fetchAll();
        $sources = $connexion->query('SELECT id, titre, est_verifiee FROM sources_documentaires ORDER BY titre LIMIT 500')->fetchAll();
        $produits = $connexion->query("SELECT id, nom, statut FROM produits WHERE statut = 'publie' ORDER BY nom LIMIT 500")->fetchAll();
        $peutVerifier = $this->aPermission($connexion, $utilisateurId, self::PERMISSION_VERIFIER);
        $peutPublier = $this->aPermission($connexion, $utilisateurId, self::PERMISSION_PUBLIER);
        $this->afficher('plantes', compact(
            'utilisateurId',
            'plantes',
            'planteModification',
            'categories',
            'sources',
            'produits',
            'peutVerifier',
            'peutPublier'
        ));
    }

    public function enregistrerPlante(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION_GERER]);
        AdminAccess::exiger($connexion, [self::PERMISSION_VERIFIER]);
        $this->verifierPost();
        $id = $this->identifiantOptionnel($_POST['id'] ?? '');
        $this->verifierExisteSiId($connexion, 'plantes', $id, 'Fiche plante introuvable.');
        $nom = $this->texteObligatoire($_POST['nom_courant'] ?? null, 180, 'nom courant');
        $scientifique = $this->texteObligatoire($_POST['nom_scientifique'] ?? null, 200, 'nom scientifique');
        $nomLocal = $this->texteOptionnel($_POST['nom_local'] ?? '', 180, 'nom local');
        $famille = $this->texteOptionnel($_POST['famille'] ?? '', 150, 'famille');
        $origine = $this->texteOptionnel($_POST['origine'] ?? '', 10000, 'origine');
        $description = $this->texteObligatoire($_POST['description'] ?? null, 100000, 'description botanique');
        $parties = $this->texteOptionnel($_POST['parties_utilisees'] ?? '', 10000, 'parties utilisées');
        $usages = $this->texteOptionnel($_POST['usages_traditionnels'] ?? '', 50000, 'usages traditionnels');
        $niveau = $this->texteOptionnel($_POST['niveau_preuve_scientifique'] ?? '', 20000, 'niveau de preuve');
        $precautions = $this->texteOptionnel($_POST['precautions'] ?? '', 50000, 'précautions');
        $interactions = $this->texteOptionnel($_POST['interactions'] ?? '', 30000, 'interactions');
        $contreIndications = $this->texteOptionnel($_POST['contre_indications'] ?? '', 30000, 'contre-indications');
        $references = $this->texteOptionnel($_POST['references_scientifiques'] ?? '', 30000, 'références');
        $selection = $_POST['a_la_une'] ?? '0';
        if (!in_array($selection, ['0', '1'], true)) {
            throw new ErreurApplication('La sélection de mise en avant est invalide.', 422);
        }
        $aLaUne = $selection === '1';
        $categoriesIds = $this->listeIdentifiants($_POST['categories'] ?? []);
        $sourcesIds = $this->listeIdentifiants($_POST['sources'] ?? []);
        $produitsIds = $this->listeIdentifiants($_POST['produits'] ?? []);
        $this->verifierIdentifiants($connexion, 'categories_plantes', $categoriesIds, true);
        $this->verifierIdentifiants($connexion, 'sources_documentaires', $sourcesIds);
        $this->verifierIdentifiants($connexion, 'produits', $produitsIds, true, "statut = 'publie'");
        $slug = $this->slugUnique($connexion, 'plantes', $nom, $id);
        $cheminsImages = (new ImageSanteNaturelleService())->enregistrerPlusieurs($_FILES['images'] ?? []);
        $imagesASupprimer = [];
        $connexion->beginTransaction();
        try {
            if ($id === null) {
                $requete = $connexion->prepare(
                    "INSERT INTO plantes
                     (nom_courant, nom_scientifique, slug, nom_local, famille, origine, description,
                      parties_utilisees, usages_traditionnels, niveau_preuve_scientifique, precautions,
                      interactions, contre_indications, references_scientifiques, statut, a_la_une)
                     VALUES
                     (:nom, :scientifique, :slug, :local, :famille, :origine, :description,
                      :parties, :usages, :niveau, :precautions, :interactions, :contre_indications,
                      :references, 'brouillon', :a_la_une)"
                );
            } else {
                $requete = $connexion->prepare(
                    "UPDATE plantes SET nom_courant = :nom, nom_scientifique = :scientifique, slug = :slug,
                        nom_local = :local, famille = :famille, origine = :origine, description = :description,
                        parties_utilisees = :parties, usages_traditionnels = :usages,
                        niveau_preuve_scientifique = :niveau, precautions = :precautions,
                        interactions = :interactions, contre_indications = :contre_indications,
                        references_scientifiques = :references, statut = 'a_valider', a_la_une = :a_la_une
                     WHERE id = :id"
                );
                $requete->bindValue(':id', $id, PDO::PARAM_INT);
            }
            foreach ([
                'nom' => $nom,
                'scientifique' => $scientifique,
                'slug' => $slug,
                'local' => $nomLocal,
                'famille' => $famille,
                'origine' => $origine,
                'description' => $description,
                'parties' => $parties,
                'usages' => $usages,
                'niveau' => $niveau,
                'precautions' => $precautions,
                'interactions' => $interactions,
                'contre_indications' => $contreIndications,
                'references' => $references,
            ] as $nomParametre => $valeur) {
                $requete->bindValue(':' . $nomParametre, $valeur);
            }
            $requete->bindValue(':a_la_une', $aLaUne ? 1 : 0, PDO::PARAM_INT);
            $requete->execute();
            $planteId = $id ?? (int) $connexion->lastInsertId();

            $this->remplacerRelations($connexion, 'plante_categories', 'categorie_id', 'plante_id', $planteId, $categoriesIds);
            $this->remplacerRelations($connexion, 'plante_sources', 'source_id', 'plante_id', $planteId, $sourcesIds);
            $this->remplacerRelations($connexion, 'plante_produits', 'produit_id', 'plante_id', $planteId, $produitsIds);
            $imagesASupprimer = $this->supprimerImagesDemandees($connexion, $planteId, $_POST['supprimer_images'] ?? []);

            $alt = $this->texteOptionnel($_POST['texte_alternatif_images'] ?? '', 200, 'texte alternatif');
            $image = $connexion->prepare(
                'INSERT INTO plante_images (plante_id, chemin_image, description, texte_alternatif, ordre)
                 VALUES (:plante_id, :chemin, :description, :alt, :ordre)'
            );
            foreach ($cheminsImages as $index => $chemin) {
                $image->execute([
                    'plante_id' => $planteId,
                    'chemin' => $chemin,
                    'description' => $alt ?? $nom,
                    'alt' => $alt ?? $nom,
                    'ordre' => $index,
                ]);
            }
            $principalId = $this->identifiantOptionnel($_POST['image_principale'] ?? '');
            if ($principalId !== null) {
                $controle = $connexion->prepare('SELECT id FROM plante_images WHERE id = :image AND plante_id = :plante');
                $controle->execute(['image' => $principalId, 'plante' => $planteId]);
                if ($controle->fetchColumn() === false) {
                    throw new ErreurApplication('L’image principale sélectionnée est invalide.', 422);
                }
                $connexion->prepare('UPDATE plante_images SET est_principale = 0 WHERE plante_id = :id')
                    ->execute(['id' => $planteId]);
                $connexion->prepare('UPDATE plante_images SET est_principale = 1 WHERE id = :id')
                    ->execute(['id' => $principalId]);
            } elseif ($cheminsImages) {
                $aDejaImagePrincipale = $connexion->prepare(
                    'SELECT id FROM plante_images WHERE plante_id = :id AND est_principale = 1 LIMIT 1'
                );
                $aDejaImagePrincipale->execute(['id' => $planteId]);
                if ($aDejaImagePrincipale->fetchColumn() === false) {
                    $connexion->prepare(
                        'UPDATE plante_images SET est_principale = 1 WHERE plante_id = :id ORDER BY ordre, id LIMIT 1'
                    )->execute(['id' => $planteId]);
                }
            }
            $this->journaliser($connexion, $utilisateurId, $id === null ? 'plante_creee' : 'plante_modifiee', 'Fiche plante enregistrée, en attente de validation.');
            $connexion->commit();
        } catch (Throwable $exception) {
            if ($connexion->inTransaction()) {
                $connexion->rollBack();
            }
            foreach ($cheminsImages as $chemin) {
                (new ImageSanteNaturelleService())->supprimer($chemin);
            }
            throw $exception;
        }
        foreach ($imagesASupprimer as $chemin) {
            (new ImageSanteNaturelleService())->supprimer($chemin);
        }
        $this->afficherMessage('La fiche est enregistrée et doit être validée avant publication.');
        $this->rediriger('/admin/sante/plantes?id=' . $planteId);
    }

    public function enregistrerInformation(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION_VERIFIER]);
        $this->verifierPost();
        $id = $this->identifiantOptionnel($_POST['id'] ?? '');
        $planteId = $this->entier($_POST['plante_id'] ?? null, 1, PHP_INT_MAX, 'plante');
        $propriete = $this->texteObligatoire($_POST['propriete'] ?? null, 220, 'propriété documentée');
        $resume = $this->texteObligatoire($_POST['resume'] ?? null, 20000, 'résumé des données');
        $niveau = $this->texteObligatoire($_POST['niveau_preuve'] ?? null, 150, 'niveau de preuve');
        $ordre = $this->entier($_POST['ordre'] ?? '0', 0, 100000, 'ordre');
        $this->verifierExiste($connexion, 'plantes', $planteId, 'Fiche plante introuvable.');
        $sourceIds = $this->listeIdentifiants($_POST['sources'] ?? []);
        $statutVerification = $_POST['statut_verification'] ?? 'a_verifier';
        if (!in_array($statutVerification, ['a_verifier', 'verifiee'], true)) {
            throw new ErreurApplication('Le statut de vérification est invalide.', 422);
        }
        $verifiee = $statutVerification === 'verifiee';
        $this->verifierIdentifiants($connexion, 'sources_documentaires', $sourceIds, $verifiee, $verifiee ? 'est_verifiee = 1' : null);
        if ($verifiee && !$sourceIds) {
            throw new ErreurApplication('Une information ne peut être vérifiée sans source documentaire.', 422);
        }
        if ($id !== null) {
            $controle = $connexion->prepare('SELECT id FROM informations_plantes WHERE id = :id AND plante_id = :plante');
            $controle->execute(['id' => $id, 'plante' => $planteId]);
            if ($controle->fetchColumn() === false) {
                throw new ErreurApplication('Information botanique introuvable.', 404);
            }
        }

        $connexion->beginTransaction();
        try {
            $statut = $verifiee ? 'verifiee' : 'a_verifier';
            if ($id === null) {
                $requete = $connexion->prepare(
                    'INSERT INTO informations_plantes
                     (plante_id, propriete, resume, niveau_preuve, statut_verification, verifiee_par, verifiee_le, ordre)
                     VALUES (:plante, :propriete, :resume, :niveau, :statut, :verificateur, :verifiee_le, :ordre)'
                );
                $requete->bindValue(':plante', $planteId, PDO::PARAM_INT);
            } else {
                $requete = $connexion->prepare(
                    'UPDATE informations_plantes
                     SET propriete = :propriete, resume = :resume, niveau_preuve = :niveau,
                         statut_verification = :statut, verifiee_par = :verificateur, verifiee_le = :verifiee_le,
                         ordre = :ordre WHERE id = :id AND plante_id = :plante'
                );
                $requete->bindValue(':id', $id, PDO::PARAM_INT);
                $requete->bindValue(':plante', $planteId, PDO::PARAM_INT);
            }
            $requete->bindValue(':propriete', $propriete);
            $requete->bindValue(':resume', $resume);
            $requete->bindValue(':niveau', $niveau);
            $requete->bindValue(':statut', $statut);
            $requete->bindValue(':verificateur', $verifiee ? $utilisateurId : null, $verifiee ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $requete->bindValue(':verifiee_le', $verifiee ? date('Y-m-d H:i:s') : null);
            $requete->bindValue(':ordre', $ordre, PDO::PARAM_INT);
            $requete->execute();
            $informationId = $id ?? (int) $connexion->lastInsertId();
            $this->remplacerRelations($connexion, 'information_sources', 'source_id', 'information_id', $informationId, $sourceIds);
            $this->journaliser($connexion, $utilisateurId, 'information_plante_verifiee', 'Information botanique enregistrée et statut de vérification mis à jour.');
            $connexion->commit();
        } catch (Throwable $exception) {
            if ($connexion->inTransaction()) {
                $connexion->rollBack();
            }
            throw $exception;
        }
        $this->afficherMessage($verifiee
            ? 'L’information et ses références vérifiées ont été enregistrées.'
            : 'L’information est enregistrée en attente de vérification.');
        $this->rediriger('/admin/sante/plantes?id=' . $planteId);
    }

    public function supprimerInformation(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION_VERIFIER]);
        $this->verifierPost();
        $id = $this->entier($_POST['id'] ?? null, 1, PHP_INT_MAX, 'information');
        $planteId = $this->entier($_POST['plante_id'] ?? null, 1, PHP_INT_MAX, 'plante');
        $requete = $connexion->prepare('DELETE FROM informations_plantes WHERE id = :id AND plante_id = :plante');
        $requete->execute(['id' => $id, 'plante' => $planteId]);
        if ($requete->rowCount() === 0) {
            throw new ErreurApplication('Information botanique introuvable.', 404);
        }
        $this->journaliser($connexion, $utilisateurId, 'information_plante_supprimee', 'Information botanique supprimée.');
        $this->afficherMessage('L’information documentée a été supprimée.');
        $this->rediriger('/admin/sante/plantes?id=' . $planteId);
    }

    public function publierPlante(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION_PUBLIER]);
        $this->verifierPost();
        $id = $this->entier($_POST['id'] ?? null, 1, PHP_INT_MAX, 'plante');
        $this->verifierExiste($connexion, 'plantes', $id, 'Fiche plante introuvable.');
        $sources = $connexion->prepare(
            'SELECT COUNT(*) FROM plante_sources lien
             INNER JOIN sources_documentaires source ON source.id = lien.source_id AND source.est_verifiee = 1
             WHERE lien.plante_id = :id'
        );
        $sources->execute(['id' => $id]);
        if ((int) $sources->fetchColumn() < 1) {
            throw new ErreurApplication('Ajoutez au moins une source vérifiée à cette fiche avant publication.', 409);
        }
        $informations = $connexion->prepare(
            "SELECT COUNT(*) FROM informations_plantes information
             WHERE information.plante_id = :id
               AND (information.statut_verification <> 'verifiee' OR NOT EXISTS (
                 SELECT 1 FROM information_sources lien
                 INNER JOIN sources_documentaires source ON source.id = lien.source_id AND source.est_verifiee = 1
                 WHERE lien.information_id = information.id
               ))"
        );
        $informations->execute(['id' => $id]);
        if ((int) $informations->fetchColumn() > 0) {
            throw new ErreurApplication('Vérifiez chaque propriété documentée et ses sources avant publication.', 409);
        }
        $requete = $connexion->prepare("UPDATE plantes SET statut = 'publie' WHERE id = :id");
        $requete->execute(['id' => $id]);
        if ($requete->rowCount() === 0) {
            $this->verifierExiste($connexion, 'plantes', $id, 'Fiche plante introuvable.');
        }
        $this->journaliser($connexion, $utilisateurId, 'plante_publiee', 'Fiche botanique publiée après contrôle des sources.');
        $this->afficherMessage('La fiche plante est publiée.');
        $this->rediriger('/admin/sante/plantes?id=' . $id);
    }

    public function archiverPlante(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION_GERER]);
        $this->verifierPost();
        $id = $this->entier($_POST['id'] ?? null, 1, PHP_INT_MAX, 'plante');
        $this->verifierExiste($connexion, 'plantes', $id, 'Fiche plante introuvable.');
        $connexion->prepare("UPDATE plantes SET statut = 'archive', a_la_une = 0 WHERE id = :id")
            ->execute(['id' => $id]);
        $this->journaliser($connexion, $utilisateurId, 'plante_archivee', 'Fiche botanique dépubliée et archivée.');
        $this->afficherMessage('La fiche plante est archivée.');
        $this->rediriger('/admin/sante/plantes');
    }

    public function sources(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION_GERER]);
        $sources = $connexion->query(
            'SELECT source.*, utilisateur.nom AS verificateur_nom, utilisateur.prenom AS verificateur_prenom
             FROM sources_documentaires source
             LEFT JOIN utilisateurs utilisateur ON utilisateur.id = source.verifiee_par
             ORDER BY source.est_verifiee, source.created_at DESC LIMIT 500'
        )->fetchAll();
        $sourceModification = null;
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id !== false && $id !== null) {
            $requete = $connexion->prepare('SELECT * FROM sources_documentaires WHERE id = :id');
            $requete->execute(['id' => $id]);
            $sourceModification = $requete->fetch() ?: null;
            if ($sourceModification === null) {
                throw new ErreurApplication('Source documentaire introuvable.', 404);
            }
        }
        $peutVerifier = $this->aPermission($connexion, $utilisateurId, self::PERMISSION_VERIFIER);
        $this->afficher('sources', compact('utilisateurId', 'sources', 'sourceModification', 'peutVerifier'));
    }

    public function enregistrerSource(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION_VERIFIER]);
        $this->verifierPost();
        $id = $this->identifiantOptionnel($_POST['id'] ?? '');
        $titre = $this->texteObligatoire($_POST['titre'] ?? null, 500, 'titre de la source');
        $auteur = $this->texteOptionnel($_POST['auteur'] ?? '', 500, 'auteur');
        $publication = $this->texteOptionnel($_POST['publication'] ?? '', 300, 'publication');
        $annee = $_POST['annee'] ?? '';
        if ($annee !== '' && (!is_string($annee) || !preg_match('/^\d{4}$/', $annee) || (int) $annee < 1000 || (int) $annee > (int) date('Y') + 1)) {
            throw new ErreurApplication('L’année de publication de la source est invalide.', 422);
        }
        $doi = $this->texteOptionnel($_POST['doi'] ?? '', 255, 'DOI');
        $url = $this->urlOptionnelle($_POST['url'] ?? '');
        $type = $this->texteOptionnel($_POST['type_source'] ?? '', 100, 'type de source');
        $note = $this->texteOptionnel($_POST['note'] ?? '', 10000, 'note éditoriale');
        $this->verifierExisteSiId($connexion, 'sources_documentaires', $id, 'Source documentaire introuvable.');

        if ($id === null) {
            $requete = $connexion->prepare(
                'INSERT INTO sources_documentaires (titre, auteur, publication, annee, doi, url, type_source, note)
                 VALUES (:titre, :auteur, :publication, :annee, :doi, :url, :type, :note)'
            );
        } else {
            $requete = $connexion->prepare(
                'UPDATE sources_documentaires
                 SET titre = :titre, auteur = :auteur, publication = :publication, annee = :annee,
                     doi = :doi, url = :url, type_source = :type, note = :note,
                     est_verifiee = 0, verifiee_par = NULL, verifiee_le = NULL
                 WHERE id = :id'
            );
            $requete->bindValue(':id', $id, PDO::PARAM_INT);
        }
        $requete->bindValue(':titre', $titre);
        $requete->bindValue(':auteur', $auteur);
        $requete->bindValue(':publication', $publication);
        $requete->bindValue(':annee', $annee === '' ? null : (int) $annee, $annee === '' ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $requete->bindValue(':doi', $doi);
        $requete->bindValue(':url', $url);
        $requete->bindValue(':type', $type);
        $requete->bindValue(':note', $note);
        $requete->execute();
        $this->journaliser($connexion, $utilisateurId, $id === null ? 'source_creee' : 'source_modifiee', 'Référence documentaire enregistrée en attente de vérification.');
        $this->afficherMessage('La source est enregistrée en attente de vérification.');
        $this->rediriger('/admin/sante/sources');
    }

    public function verifierSource(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION_VERIFIER]);
        $this->verifierPost();
        $id = $this->entier($_POST['id'] ?? null, 1, PHP_INT_MAX, 'source');
        $statutVerification = $_POST['verifiee'] ?? '';
        if (!in_array($statutVerification, ['0', '1'], true)) {
            throw new ErreurApplication('Le statut de vérification est invalide.', 422);
        }
        $verifiee = $statutVerification === '1';
        $this->verifierExiste($connexion, 'sources_documentaires', $id, 'Source documentaire introuvable.');
        $requete = $connexion->prepare(
            'UPDATE sources_documentaires
             SET est_verifiee = :statut, verifiee_par = :utilisateur_id, verifiee_le = :date_verification
             WHERE id = :id'
        );
        $requete->execute([
            'statut' => $verifiee ? 1 : 0,
            'utilisateur_id' => $verifiee ? $utilisateurId : null,
            'date_verification' => $verifiee ? date('Y-m-d H:i:s') : null,
            'id' => $id,
        ]);
        $this->journaliser($connexion, $utilisateurId, $verifiee ? 'source_verifiee' : 'source_deverifiee', 'Statut de vérification documentaire modifié.');
        $this->afficherMessage($verifiee ? 'La source est vérifiée.' : 'La source est retirée des références vérifiées.');
        $this->rediriger('/admin/sante/sources');
    }

    public function articles(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION_GERER]);
        $articles = $connexion->query(
            "SELECT article.id, article.titre, article.slug, article.statut, article.date_publication,
                    sante.statut_revision, auteur.nom AS auteur_nom, auteur.prenom AS auteur_prenom
             FROM articles_sante sante
             INNER JOIN articles article ON article.id = sante.article_id
             LEFT JOIN utilisateurs auteur ON auteur.id = article.auteur_id
             ORDER BY article.updated_at DESC LIMIT 200"
        )->fetchAll();
        $articleModification = null;
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id !== false && $id !== null) {
            $requete = $connexion->prepare(
                'SELECT article.*, sante.statut_revision
                 FROM articles article INNER JOIN articles_sante sante ON sante.article_id = article.id
                 WHERE article.id = :id'
            );
            $requete->execute(['id' => $id]);
            $articleModification = $requete->fetch() ?: null;
            if ($articleModification === null) {
                throw new ErreurApplication('Article santé introuvable.', 404);
            }
            $articleModification['categories'] = $this->idsLies($connexion, 'article_sante_categories', 'categorie_id', 'article_id', (int) $id);
            $articleModification['sources'] = $this->idsLies($connexion, 'articles_sources', 'source_id', 'article_id', (int) $id);
            $articleModification['plantes'] = $this->idsLies($connexion, 'articles_plantes', 'plante_id', 'article_id', (int) $id);
        }
        $categories = $connexion->query('SELECT id, nom FROM categories_sante WHERE statut = 1 ORDER BY ordre_affichage, nom')->fetchAll();
        $sources = $connexion->query('SELECT id, titre, est_verifiee FROM sources_documentaires ORDER BY titre LIMIT 500')->fetchAll();
        $plantes = $connexion->query("SELECT id, nom_courant, statut FROM plantes WHERE statut <> 'archive' ORDER BY nom_courant")->fetchAll();
        $auteurs = $connexion->query("SELECT id, nom, prenom FROM utilisateurs WHERE statut = 'actif' ORDER BY nom, prenom")->fetchAll();
        $peutVerifier = $this->aPermission($connexion, $utilisateurId, self::PERMISSION_VERIFIER);
        $peutPublier = $this->aPermission($connexion, $utilisateurId, self::PERMISSION_PUBLIER);
        $this->afficher('articles', compact(
            'utilisateurId',
            'articles',
            'articleModification',
            'categories',
            'sources',
            'plantes',
            'auteurs',
            'peutVerifier',
            'peutPublier'
        ));
    }

    public function enregistrerArticle(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION_GERER]);
        AdminAccess::exiger($connexion, [self::PERMISSION_VERIFIER]);
        $this->verifierPost();
        $id = $this->identifiantOptionnel($_POST['id'] ?? '');
        $this->verifierExisteSiId($connexion, 'articles_sante', $id, 'Article santé introuvable.', 'article_id');
        $titre = $this->texteObligatoire($_POST['titre'] ?? null, 200, 'titre');
        $resume = $this->texteOptionnel($_POST['resume'] ?? '', 20000, 'résumé');
        $contenu = $this->texteObligatoire($_POST['contenu'] ?? null, 150000, 'contenu');
        $metaTitre = $this->texteOptionnel($_POST['meta_titre'] ?? '', 200, 'titre SEO');
        $metaDescription = $this->texteOptionnel($_POST['meta_description'] ?? '', 500, 'description SEO');
        $auteurId = $this->identifiantOptionnel($_POST['auteur_id'] ?? '');
        if ($auteurId !== null) {
            $auteur = $connexion->prepare("SELECT id FROM utilisateurs WHERE id = :id AND statut = 'actif'");
            $auteur->execute(['id' => $auteurId]);
            if ($auteur->fetchColumn() === false) {
                throw new ErreurApplication('L’auteur sélectionné n’est pas actif.', 422);
            }
        }
        $categoriesIds = $this->listeIdentifiants($_POST['categories'] ?? []);
        $sourcesIds = $this->listeIdentifiants($_POST['sources'] ?? []);
        $plantesIds = $this->listeIdentifiants($_POST['plantes'] ?? []);
        $this->verifierIdentifiants($connexion, 'categories_sante', $categoriesIds, true);
        $this->verifierIdentifiants($connexion, 'sources_documentaires', $sourcesIds);
        $this->verifierIdentifiants($connexion, 'plantes', $plantesIds);
        $slug = $this->slugUnique($connexion, 'articles', $titre, null, $id);
        $images = (new ImageSanteNaturelleService())->enregistrerPlusieurs($_FILES['image'] ?? []);
        if (count($images) > 1) {
            foreach ($images as $image) {
                (new ImageSanteNaturelleService())->supprimer($image);
            }
            throw new ErreurApplication('Un seul visuel est accepté pour un article.', 422);
        }
        $nouvelleImage = $images[0] ?? null;
        $imagePrecedente = null;
        $connexion->beginTransaction();
        try {
            if ($id !== null) {
                $controle = $connexion->prepare('SELECT image FROM articles WHERE id = :id');
                $controle->execute(['id' => $id]);
                $imagePrecedente = $controle->fetchColumn();
                if ($imagePrecedente === false) {
                    throw new ErreurApplication('Article introuvable.', 404);
                }
            }
            if ($id === null) {
                $requete = $connexion->prepare(
                    "INSERT INTO articles
                     (auteur_id, titre, slug, resume, contenu, image, statut, date_publication, meta_titre, meta_description)
                     VALUES (:auteur, :titre, :slug, :resume, :contenu, :image, 'brouillon', NULL, :meta_titre, :meta_description)"
                );
            } else {
                $requete = $connexion->prepare(
                    "UPDATE articles
                     SET auteur_id = :auteur, titre = :titre, slug = :slug, resume = :resume, contenu = :contenu,
                         image = :image, statut = 'brouillon', date_publication = NULL,
                         meta_titre = :meta_titre, meta_description = :meta_description WHERE id = :id"
                );
                $requete->bindValue(':id', $id, PDO::PARAM_INT);
            }
            $requete->bindValue(':auteur', $auteurId, $auteurId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $requete->bindValue(':titre', $titre);
            $requete->bindValue(':slug', $slug);
            $requete->bindValue(':resume', $resume);
            $requete->bindValue(':contenu', $contenu);
            $requete->bindValue(':image', $nouvelleImage ?? $imagePrecedente, ($nouvelleImage ?? $imagePrecedente) === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $requete->bindValue(':meta_titre', $metaTitre);
            $requete->bindValue(':meta_description', $metaDescription);
            $requete->execute();
            $articleId = $id ?? (int) $connexion->lastInsertId();

            $extension = $connexion->prepare(
                "INSERT INTO articles_sante (article_id, statut_revision)
                 VALUES (:id, 'a_valider')
                 ON DUPLICATE KEY UPDATE statut_revision = 'a_valider', verifie_par = NULL, verifie_le = NULL"
            );
            $extension->execute(['id' => $articleId]);
            $this->remplacerRelations($connexion, 'article_sante_categories', 'categorie_id', 'article_id', $articleId, $categoriesIds);
            $this->remplacerRelations($connexion, 'articles_sources', 'source_id', 'article_id', $articleId, $sourcesIds);
            $this->remplacerRelations($connexion, 'articles_plantes', 'plante_id', 'article_id', $articleId, $plantesIds);
            $this->journaliser($connexion, $utilisateurId, $id === null ? 'article_sante_cree' : 'article_sante_modifie', 'Article enregistré en attente de validation.');
            $connexion->commit();
        } catch (Throwable $exception) {
            if ($connexion->inTransaction()) {
                $connexion->rollBack();
            }
            if ($nouvelleImage !== null) {
                (new ImageSanteNaturelleService())->supprimer($nouvelleImage);
            }
            throw $exception;
        }
        if ($nouvelleImage !== null && is_string($imagePrecedente) && $imagePrecedente !== $nouvelleImage) {
            (new ImageSanteNaturelleService())->supprimer($imagePrecedente);
        }
        $this->afficherMessage('L’article est enregistré en brouillon et doit être validé avant publication.');
        $this->rediriger('/admin/sante/articles?id=' . $articleId);
    }

    public function statutArticle(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, [self::PERMISSION_PUBLIER]);
        $this->verifierPost();
        $id = $this->entier($_POST['id'] ?? null, 1, PHP_INT_MAX, 'article');
        $statut = $_POST['statut'] ?? '';
        if (!in_array($statut, ['publie', 'brouillon'], true)) {
            throw new ErreurApplication('Le statut éditorial demandé est invalide.', 422);
        }
        $publier = $statut === 'publie';
        $this->verifierExiste($connexion, 'articles_sante', $id, 'Article santé introuvable.', 'article_id');
        if ($publier) {
            $sources = $connexion->prepare(
                'SELECT COUNT(*) FROM articles_sources lien
                 INNER JOIN sources_documentaires source ON source.id = lien.source_id AND source.est_verifiee = 1
                 WHERE lien.article_id = :id'
            );
            $sources->execute(['id' => $id]);
            if ((int) $sources->fetchColumn() < 1) {
                throw new ErreurApplication('Ajoutez au moins une source vérifiée à cet article avant publication.', 409);
            }
        }
        $connexion->beginTransaction();
        try {
            if ($publier) {
                $connexion->prepare(
                    "UPDATE articles SET statut = 'publie', date_publication = NOW() WHERE id = :id"
                )->execute(['id' => $id]);
                $connexion->prepare(
                    "UPDATE articles_sante SET statut_revision = 'valide', verifie_par = :utilisateur, verifie_le = NOW()
                     WHERE article_id = :id"
                )->execute(['utilisateur' => $utilisateurId, 'id' => $id]);
            } else {
                $connexion->prepare(
                    "UPDATE articles SET statut = 'brouillon', date_publication = NULL WHERE id = :id"
                )->execute(['id' => $id]);
                $connexion->prepare(
                    "UPDATE articles_sante SET statut_revision = 'brouillon', verifie_par = NULL, verifie_le = NULL
                     WHERE article_id = :id"
                )->execute(['id' => $id]);
            }
            $this->journaliser($connexion, $utilisateurId, $publier ? 'article_sante_publie' : 'article_sante_depublie', 'Statut éditorial de l’article santé modifié.');
            $connexion->commit();
        } catch (Throwable $exception) {
            if ($connexion->inTransaction()) {
                $connexion->rollBack();
            }
            throw $exception;
        }
        $this->afficherMessage($publier ? 'L’article est publié.' : 'L’article est dépublié.');
        $this->rediriger('/admin/sante/articles');
    }

    private function afficher(string $vue, array $variables): void
    {
        $variables['messageAdmin'] = $_SESSION['message_sante_admin'] ?? '';
        unset($_SESSION['message_sante_admin']);
        AdministrationAffichage::rendre(
            Database::connexion(),
            (int) ($variables['utilisateurId'] ?? 0),
            'sante/' . $vue,
            $variables,
            'Santé naturelle',
            'Contenus documentés',
            ['admin-sante.css']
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

    private function listeIdentifiants(mixed $valeurs): array
    {
        if (!is_array($valeurs)) {
            throw new ErreurApplication('Une liste d’identifiants est invalide.', 422);
        }
        $identifiants = [];
        foreach ($valeurs as $valeur) {
            $identifiants[] = $this->entier($valeur, 1, PHP_INT_MAX, 'identifiant');
            if (count($identifiants) > 100) {
                throw new ErreurApplication('La sélection dépasse le nombre autorisé.', 422);
            }
        }

        return array_values(array_unique($identifiants));
    }

    private function verifierIdentifiants(
        PDO $connexion,
        string $table,
        array $identifiants,
        bool $actifsSeulement = false,
        ?string $condition = null
    ): void {
        if (!$identifiants) {
            return;
        }
        $tablesPermises = ['categories_plantes', 'categories_sante', 'sources_documentaires', 'produits', 'plantes'];
        if (!in_array($table, $tablesPermises, true)) {
            throw new \LogicException('Table de validation d’identifiants non autorisée.');
        }
        $conditions = [];
        if ($actifsSeulement) {
            $conditions[] = 'statut = 1';
        }
        if ($condition !== null && in_array($condition, ["statut = 'publie'", 'est_verifiee = 1'], true)) {
            $conditions[] = $condition;
        }
        $placeholders = implode(', ', array_fill(0, count($identifiants), '?'));
        $sql = 'SELECT COUNT(*) FROM ' . $table . ' WHERE id IN (' . $placeholders . ')';
        if ($conditions) {
            $sql .= ' AND ' . implode(' AND ', $conditions);
        }
        $requete = $connexion->prepare($sql);
        $requete->execute($identifiants);
        if ((int) $requete->fetchColumn() !== count($identifiants)) {
            throw new ErreurApplication('Une catégorie, une source, une plante ou un produit sélectionné est invalide.', 422);
        }
    }

    private function remplacerRelations(
        PDO $connexion,
        string $table,
        string $colonneLiee,
        string $colonneParent,
        int $parentId,
        array $identifiants
    ): void {
        $tablesPermises = [
            'plante_categories' => ['categorie_id', 'plante_id'],
            'plante_sources' => ['source_id', 'plante_id'],
            'plante_produits' => ['produit_id', 'plante_id'],
            'information_sources' => ['source_id', 'information_id'],
            'article_sante_categories' => ['categorie_id', 'article_id'],
            'articles_sources' => ['source_id', 'article_id'],
            'articles_plantes' => ['plante_id', 'article_id'],
        ];
        if (($tablesPermises[$table] ?? null) !== [$colonneLiee, $colonneParent]) {
            throw new \LogicException('Relation de santé naturelle non autorisée.');
        }
        $connexion->prepare('DELETE FROM ' . $table . ' WHERE ' . $colonneParent . ' = :parent')
            ->execute(['parent' => $parentId]);
        if (!$identifiants) {
            return;
        }
        $requete = $connexion->prepare(
            'INSERT INTO ' . $table . ' (' . $colonneParent . ', ' . $colonneLiee . ') VALUES (:parent, :lie)'
        );
        foreach ($identifiants as $identifiant) {
            $requete->execute(['parent' => $parentId, 'lie' => $identifiant]);
        }
    }

    private function idsLies(PDO $connexion, string $table, string $colonneLiee, string $colonneParent, int $parentId): array
    {
        $tablesPermises = [
            'plante_categories' => ['categorie_id', 'plante_id'],
            'plante_sources' => ['source_id', 'plante_id'],
            'plante_produits' => ['produit_id', 'plante_id'],
            'information_sources' => ['source_id', 'information_id'],
            'article_sante_categories' => ['categorie_id', 'article_id'],
            'articles_sources' => ['source_id', 'article_id'],
            'articles_plantes' => ['plante_id', 'article_id'],
        ];
        if (($tablesPermises[$table] ?? null) !== [$colonneLiee, $colonneParent]) {
            throw new \LogicException('Relation de santé naturelle non autorisée.');
        }
        $requete = $connexion->prepare('SELECT ' . $colonneLiee . ' FROM ' . $table . ' WHERE ' . $colonneParent . ' = :id');
        $requete->execute(['id' => $parentId]);

        return array_map('intval', $requete->fetchAll(PDO::FETCH_COLUMN));
    }

    private function chargerImagesAdmin(PDO $connexion, int $planteId): array
    {
        $requete = $connexion->prepare(
            'SELECT id, chemin_image, texte_alternatif, description, est_principale
             FROM plante_images WHERE plante_id = :id ORDER BY est_principale DESC, ordre, id'
        );
        $requete->execute(['id' => $planteId]);

        return $requete->fetchAll();
    }

    private function chargerInformationsAdmin(PDO $connexion, int $planteId): array
    {
        $requete = $connexion->prepare(
            'SELECT * FROM informations_plantes WHERE plante_id = :id ORDER BY ordre, id'
        );
        $requete->execute(['id' => $planteId]);
        $informations = $requete->fetchAll();
        foreach ($informations as &$information) {
            $information['sources'] = $this->idsLies(
                $connexion,
                'information_sources',
                'source_id',
                'information_id',
                (int) $information['id']
            );
        }
        unset($information);

        return $informations;
    }

    private function supprimerImagesDemandees(PDO $connexion, int $planteId, mixed $ids): array
    {
        $identifiants = $this->listeIdentifiants($ids);
        if (!$identifiants) {
            return [];
        }
        $placeholders = implode(', ', array_fill(0, count($identifiants), '?'));
        $requete = $connexion->prepare(
            'SELECT id, chemin_image FROM plante_images
             WHERE plante_id = ? AND id IN (' . $placeholders . ')'
        );
        $requete->execute(array_merge([$planteId], $identifiants));
        $images = $requete->fetchAll();
        if (count($images) !== count($identifiants)) {
            throw new ErreurApplication('Une image à supprimer ne correspond pas à cette fiche.', 422);
        }
        $suppression = $connexion->prepare('DELETE FROM plante_images WHERE id = :id AND plante_id = :plante');
        foreach ($images as $image) {
            $suppression->execute(['id' => $image['id'], 'plante' => $planteId]);
        }

        return array_column($images, 'chemin_image');
    }

    private function slugUnique(PDO $connexion, string $table, string $texte, ?int $id = null, ?int $idArticle = null): string
    {
        if (!in_array($table, ['categories_plantes', 'categories_sante', 'plantes', 'articles'], true)) {
            throw new \LogicException('Table de slug non autorisée.');
        }
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texte);
        $base = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $ascii === false ? $texte : $ascii), '-'));
        if ($base === '') {
            throw new ErreurApplication('Impossible de créer une adresse à partir de ce titre.', 422);
        }
        $maximum = $table === 'categories_plantes' || $table === 'categories_sante' ? 180 : ($table === 'plantes' ? 220 : 220);
        $base = substr($base, 0, $maximum);
        $slug = $base;
        $suffixe = 2;
        do {
            $sql = 'SELECT id FROM ' . $table . ' WHERE slug = :slug';
            $parametres = ['slug' => $slug];
            if ($id !== null) {
                $sql .= ' AND id <> :id';
                $parametres['id'] = $id;
            }
            if ($idArticle !== null) {
                $sql .= ' AND id <> :id';
                $parametres['id'] = $idArticle;
            }
            $requete = $connexion->prepare($sql . ' LIMIT 1');
            $requete->execute($parametres);
            if ($requete->fetchColumn() === false) {
                return $slug;
            }
            $suffix = '-' . $suffixe++;
            $slug = substr($base, 0, $maximum - strlen($suffix)) . $suffix;
        } while ($suffixe < 10000);

        throw new ErreurApplication('Impossible de générer une adresse unique pour ce contenu.', 409);
    }

    private function verifierExiste(PDO $connexion, string $table, int $id, string $message, string $colonne = 'id'): void
    {
        $tablesPermises = ['plantes', 'articles_sante', 'sources_documentaires', 'utilisateurs'];
        if (!in_array($table, $tablesPermises, true)
            || !in_array($colonne, ['id', 'article_id'], true)) {
            throw new \LogicException('Table de validation non autorisée.');
        }
        $requete = $connexion->prepare('SELECT ' . $colonne . ' FROM ' . $table . ' WHERE ' . $colonne . ' = :id');
        $requete->execute(['id' => $id]);
        if ($requete->fetchColumn() === false) {
            throw new ErreurApplication($message, 404);
        }
    }

    private function verifierExisteSiId(
        PDO $connexion,
        string $table,
        ?int $id,
        string $message,
        string $colonne = 'id'
    ): void
    {
        if ($id === null) {
            return;
        }
        $this->verifierExiste($connexion, $table, $id, $message, $colonne);
    }

    private function cheminImage(mixed $valeur): ?string
    {
        if ($valeur === '' || $valeur === null) {
            return null;
        }
        if (!is_string($valeur) || strlen($valeur) > 1000 || str_contains($valeur, '\\')) {
            throw new ErreurApplication('Le chemin d’image est invalide.', 422);
        }
        if (preg_match('#^/uploads/sante-naturelle/[a-f0-9]{32}\.(?:jpg|png|webp)$#', $valeur)) {
            return $valeur;
        }
        return $this->urlOptionnelle($valeur)
            ?? throw new ErreurApplication('Le chemin d’image doit être une image du module ou une URL HTTP(S).', 422);
    }

    private function urlOptionnelle(mixed $valeur): ?string
    {
        $url = $this->texteOptionnel($valeur, 1000, 'URL');
        if ($url === null) {
            return null;
        }
        $schema = parse_url($url, PHP_URL_SCHEME);
        if (!filter_var($url, FILTER_VALIDATE_URL) || !in_array(strtolower((string) $schema), ['http', 'https'], true)) {
            throw new ErreurApplication('Seules les URL HTTP(S) sont acceptées.', 422);
        }

        return $url;
    }

    private function aPermission(PDO $connexion, int $utilisateurId, string $permission): bool
    {
        $requete = $connexion->prepare(
            'SELECT COUNT(*) FROM utilisateur_roles ur
             INNER JOIN role_permissions rp ON rp.role_id = ur.role_id
             INNER JOIN permissions p ON p.id = rp.permission_id
             WHERE ur.utilisateur_id = :utilisateur AND p.nom = :permission'
        );
        $requete->execute(['utilisateur' => $utilisateurId, 'permission' => $permission]);

        return (int) $requete->fetchColumn() > 0;
    }

    private function journaliser(PDO $connexion, int $utilisateurId, string $action, string $description): void
    {
        $requete = $connexion->prepare(
            "INSERT INTO journaux_activites
             (utilisateur_id, action, module, description, adresse_ip, navigateur)
             VALUES (:utilisateur, :action, 'sante_naturelle', :description, :ip, :navigateur)"
        );
        $requete->execute([
            'utilisateur' => $utilisateurId,
            'action' => $action,
            'description' => $description,
            'ip' => ClientRepository::adresseIp(),
            'navigateur' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 1000),
        ]);
    }

    private function afficherMessage(string $message): void
    {
        $_SESSION['message_sante_admin'] = $message;
    }

    private function rediriger(string $chemin): never
    {
        header('Location: ' . Html::url($chemin), true, 303);
        exit;
    }
}
