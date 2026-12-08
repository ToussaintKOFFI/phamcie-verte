<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Exceptions\ErreurApplication;
use App\Helpers\AdminAccess;
use App\Helpers\Html;
use App\Helpers\JetonCsrf;
use App\Services\AdministrationAffichage;
use App\Services\EmailCampaignService;
use App\Services\EmailDatePlanificationService;
use App\Services\LivreFichierService;
use App\Services\MediaAdministrationService;
use DateTimeImmutable;
use PDO;
use RuntimeException;
use Throwable;

final class ContenuAccueilAdminController
{
    public function formations(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['contenu.gerer']);
        $formations = $connexion->query(
            'SELECT id, titre, slug, type_formation, duree_heures, prix, image, statut
             FROM formations ORDER BY updated_at DESC, id DESC LIMIT 200'
        )->fetchAll();
        $formation = null;
        $id = $this->identifiantOptionnel($_GET['id'] ?? '');
        if ($id !== null) {
            $requete = $connexion->prepare('SELECT * FROM formations WHERE id = :id');
            $requete->execute(['id' => $id]);
            $formation = $requete->fetch() ?: throw new ErreurApplication('Formation introuvable.', 404);
        }
        $medias = (new MediaAdministrationService($connexion))->lister();
        $this->rendre($connexion, $utilisateurId, 'accueil-formations', compact('formations', 'formation', 'medias'), 'Formations', 'Page d’accueil');
    }

    public function enregistrerFormation(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['contenu.gerer']);
        $this->verifierPost();
        $id = $this->identifiantOptionnel($_POST['id'] ?? '');
        $avant = $id === null ? null : $this->enregistrementExistant($connexion, 'formations', $id, 'Formation introuvable.');
        $dateNotificationAvant = isset($avant['notification_programmee_le'])
            ? (string) $avant['notification_programmee_le']
            : null;
        $titre = $this->texteObligatoire($_POST['titre'] ?? null, 200, 'titre');
        $description = $this->texteObligatoire($_POST['description'] ?? null, 100000, 'description');
        $objectifs = $this->texteOptionnel($_POST['objectifs'] ?? '', 100000, 'objectifs');
        $programme = $this->texteOptionnel($_POST['programme'] ?? '', 150000, 'programme');
        $image = $this->imageOptionnelle($_POST['image'] ?? '');
        $type = $_POST['type_formation'] ?? '';
        $statut = $_POST['statut'] ?? '';
        if (!is_string($type) || !in_array($type, ['en_ligne', 'presentiel', 'hybride'], true)
            || !is_string($statut) || !in_array($statut, ['brouillon', 'publie', 'archive'], true)) {
            throw new ErreurApplication('Le type ou le statut de la formation est invalide.', 422);
        }
        try {
            $dateNotification = EmailDatePlanificationService::normaliser(
                $_POST['notification_programmee_le'] ?? '',
                $dateNotificationAvant
            );
        } catch (RuntimeException $exception) {
            throw new ErreurApplication($exception->getMessage(), 422, $exception);
        }
        $niveau = $this->texteOptionnel($_POST['niveau'] ?? '', 80, 'niveau');
        $duree = $this->entier($_POST['duree_heures'] ?? '0', 'durée', 0, 100000);
        $prix = $this->prix($_POST['prix'] ?? '0');
        $slug = $this->slugUnique($connexion, 'formations', $titre, $id, 220);

        $connexion->beginTransaction();
        try {
            $valeurs = [
                'titre' => $titre,
                'slug' => $slug,
                'description' => $description,
                'objectifs' => $objectifs,
                'programme' => $programme,
                'image' => $image,
                'type' => $type,
                'niveau' => $niveau,
                'duree' => $duree,
                'prix' => $prix,
                'statut' => $statut,
                'notification_programmee_le' => $dateNotification,
            ];
            if ($id === null) {
                $requete = $connexion->prepare(
                    'INSERT INTO formations
                     (titre, slug, description, objectifs, programme, image, type_formation, niveau, duree_heures, prix, statut, notification_programmee_le)
                     VALUES (:titre, :slug, :description, :objectifs, :programme, :image, :type, :niveau, :duree, :prix, :statut, :notification_programmee_le)'
                );
            } else {
                $requete = $connexion->prepare(
                    'UPDATE formations SET titre = :titre, slug = :slug, description = :description,
                     objectifs = :objectifs, programme = :programme, image = :image, type_formation = :type,
                     niveau = :niveau, duree_heures = :duree, prix = :prix, statut = :statut,
                     notification_programmee_le = :notification_programmee_le WHERE id = :id'
                );
                $valeurs['id'] = $id;
            }
            $requete->execute($valeurs);
            $formationId = $id ?? (int) $connexion->lastInsertId();
            $this->journaliser($connexion, $utilisateurId, $id === null ? 'formation_creee' : 'formation_modifiee', 'Formation #' . $formationId . ' enregistrée.', $avant, [
                'id' => $formationId, 'titre' => $titre, 'statut' => $statut,
            ]);
            $connexion->commit();
        } catch (Throwable $exception) {
            if ($connexion->inTransaction()) {
                $connexion->rollBack();
            }
            throw $exception;
        }

        $erreurNotification = false;
        $evenement = 'formation:' . $formationId;
        if ($statut === 'publie' && ($avant === null || ($avant['statut'] ?? '') !== 'publie')) {
            try {
                $base = rtrim((string) ($_ENV['APP_URL'] ?? getenv('APP_URL') ?: ''), '/');
                (new EmailCampaignService($connexion))->notifierPublication(
                    'nouvelle_formation',
                    'formations',
                    [
                        'formation' => $titre,
                        'description' => $description,
                        'lien_formation' => $base . '/formation/' . rawurlencode($slug),
                    ],
                    $evenement,
                    $dateNotification
                );
            } catch (Throwable $exception) {
                error_log('La notification de publication formation n’a pas été mise en file.');
                $erreurNotification = true;
            }
        } elseif ($statut === 'publie' && $dateNotification !== $dateNotificationAvant) {
            try {
                (new EmailCampaignService($connexion))->reprogrammerPublication(
                    'nouvelle_formation',
                    'formations',
                    $evenement,
                    $dateNotification
                );
            } catch (Throwable $exception) {
                error_log('La programmation de la notification formation a échoué.');
                $erreurNotification = true;
            }
        }

        $_SESSION['message_admin'] = $erreurNotification
            ? 'La formation a été enregistrée, mais la notification n’a pas pu être programmée. Consultez le journal PHP.'
            : 'La formation a été enregistrée.';
        $this->rediriger('/admin/contenus/formations');
    }

    public function livres(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['contenu.gerer']);
        $livres = $connexion->query(
            'SELECT livre.id, livre.titre, livre.slug, livre.auteur, livre.couverture, livre.type_livre,
                    livre.prix, livre.statut,
                    livre.fichier_numerique IS NOT NULL AS a_fichier_numerique,
                    livre.extrait_gratuit IS NOT NULL AS a_extrait,
                    (SELECT collection.nom FROM collection_livres lien
                     INNER JOIN collections_livres collection ON collection.id = lien.collection_id
                     WHERE lien.livre_id = livre.id AND collection.statut = 1
                     ORDER BY lien.ordre, lien.id LIMIT 1) AS collection
             FROM livres livre ORDER BY livre.created_at DESC, livre.id DESC LIMIT 200'
        )->fetchAll();
        $livre = null;
        $id = $this->identifiantOptionnel($_GET['id'] ?? '');
        if ($id !== null) {
            $requete = $connexion->prepare(
                'SELECT livre.*,
                        (SELECT collection.nom FROM collection_livres lien
                         INNER JOIN collections_livres collection ON collection.id = lien.collection_id
                         WHERE lien.livre_id = livre.id AND collection.statut = 1
                         ORDER BY lien.ordre, lien.id LIMIT 1) AS collection
                 FROM livres livre WHERE livre.id = :id'
            );
            $requete->execute(['id' => $id]);
            $livre = $requete->fetch() ?: throw new ErreurApplication('Livre introuvable.', 404);
        }
        $this->rendre($connexion, $utilisateurId, 'accueil-livres', compact('livres', 'livre'), 'Livres', 'Page d’accueil');
    }

    public function enregistrerLivre(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['contenu.gerer']);
        $this->verifierPost();
        $id = $this->identifiantOptionnel($_POST['id'] ?? '');
        $avant = $id === null ? null : $this->enregistrementExistant($connexion, 'livres', $id, 'Livre introuvable.');
        $titre = $this->texteObligatoire($_POST['titre'] ?? null, 200, 'titre');
        $auteur = $this->texteObligatoire($_POST['auteur'] ?? null, 150, 'auteur');
        $description = $this->texteOptionnel($_POST['description'] ?? '', 100000, 'description');
        $ancienneCouverture = $avant['couverture'] ?? null;
        $couverture = is_string($ancienneCouverture) ? $ancienneCouverture : null;
        $type = $_POST['type_livre'] ?? '';
        $statut = $_POST['statut'] ?? '';
        if (!is_string($type) || !in_array($type, ['physique', 'numerique', 'mixte'], true)
            || !is_string($statut) || !in_array($statut, ['brouillon', 'publie', 'archive'], true)) {
            throw new ErreurApplication('Le type ou le statut du livre est invalide.', 422);
        }
        $prix = $this->prix($_POST['prix'] ?? '0');
        $collectionNom = $this->texteOptionnel($_POST['collection'] ?? '', 180, 'collection');
        $slug = $this->slugUnique($connexion, 'livres', $titre, $id, 220);
        $fichiers = new LivreFichierService();
        $ancienFichier = $avant['fichier_numerique'] ?? null;
        $ancienExtrait = $avant['extrait_gratuit'] ?? null;
        $nouveauxFichiers = [];
        $nouvelleCouverture = null;

        try {
            $uploadCouverture = $_FILES['couverture'] ?? null;
            $uploadPrincipal = $_FILES['fichier_numerique'] ?? null;
            $uploadExtrait = $_FILES['extrait_gratuit'] ?? null;
            if (($uploadCouverture !== null && !is_array($uploadCouverture))
                || ($uploadPrincipal !== null && !is_array($uploadPrincipal))
                || ($uploadExtrait !== null && !is_array($uploadExtrait))) {
                throw new ErreurApplication('Les fichiers transmis pour le livre sont invalides.', 422);
            }
            if ($uploadCouverture !== null && ($uploadCouverture['error'] ?? null) !== UPLOAD_ERR_NO_FILE) {
                $nouvelleCouverture = (new MediaAdministrationService($connexion))->televerser(
                    $uploadCouverture,
                    $utilisateurId
                );
                $couverture = $nouvelleCouverture;
            }
            $fichierNumerique = $fichiers->enregistrer($uploadPrincipal);
            if ($fichierNumerique !== null) {
                $nouveauxFichiers[] = $fichierNumerique;
            } else {
                $fichierNumerique = is_string($ancienFichier) ? $ancienFichier : null;
            }
            $extraitGratuit = $fichiers->enregistrer($uploadExtrait);
            if ($extraitGratuit !== null) {
                $nouveauxFichiers[] = $extraitGratuit;
            } else {
                $extraitGratuit = is_string($ancienExtrait) ? $ancienExtrait : null;
            }
            if ($statut === 'publie' && in_array($type, ['numerique', 'mixte'], true) && $fichierNumerique === null) {
                throw new ErreurApplication('Un livre numérique publié doit avoir un fichier PDF.', 422);
            }

            $connexion->beginTransaction();
            $valeurs = [
                'titre' => $titre,
                'slug' => $slug,
                'auteur' => $auteur,
                'description' => $description,
                'couverture' => $couverture,
                'type' => $type,
                'prix' => $prix,
                'fichier_numerique' => $fichierNumerique,
                'extrait_gratuit' => $extraitGratuit,
                'statut' => $statut,
            ];
            if ($id === null) {
                $requete = $connexion->prepare(
                    'INSERT INTO livres
                     (titre, slug, auteur, description, couverture, type_livre, prix, fichier_numerique, extrait_gratuit, statut)
                     VALUES (:titre, :slug, :auteur, :description, :couverture, :type, :prix, :fichier_numerique, :extrait_gratuit, :statut)'
                );
            } else {
                $requete = $connexion->prepare(
                    'UPDATE livres SET titre = :titre, slug = :slug, auteur = :auteur,
                     description = :description, couverture = :couverture, type_livre = :type,
                     prix = :prix, fichier_numerique = :fichier_numerique,
                     extrait_gratuit = :extrait_gratuit, statut = :statut WHERE id = :id'
                );
                $valeurs['id'] = $id;
            }
            $requete->execute($valeurs);
            $livreId = $id ?? (int) $connexion->lastInsertId();
            $connexion->prepare('DELETE FROM collection_livres WHERE livre_id = :id')->execute(['id' => $livreId]);
            if ($collectionNom !== null) {
                $collection = $connexion->prepare(
                    'SELECT id FROM collections_livres WHERE nom = :nom AND statut = 1 ORDER BY id LIMIT 1'
                );
                $collection->execute(['nom' => $collectionNom]);
                $collectionId = $collection->fetchColumn();
                if ($collectionId === false) {
                    $creationCollection = $connexion->prepare(
                        'INSERT INTO collections_livres (nom, statut) VALUES (:nom, 1)'
                    );
                    $creationCollection->execute(['nom' => $collectionNom]);
                    $collectionId = (int) $connexion->lastInsertId();
                }
                $connexion->prepare(
                    'INSERT INTO collection_livres (collection_id, livre_id, ordre)
                     VALUES (:collection, :livre, 0)'
                )->execute(['collection' => $collectionId, 'livre' => $livreId]);
            }
            $this->journaliser($connexion, $utilisateurId, $id === null ? 'livre_cree' : 'livre_modifie', 'Livre #' . $livreId . ' enregistré.', $avant, [
                'id' => $livreId, 'titre' => $titre, 'statut' => $statut,
            ]);
            $connexion->commit();
        } catch (Throwable $exception) {
            if ($connexion->inTransaction()) {
                $connexion->rollBack();
            }
            foreach ($nouveauxFichiers as $nouveauFichier) {
                try {
                    $fichiers->supprimer($nouveauFichier);
                } catch (Throwable $erreurNettoyage) {
                    error_log('Échec du nettoyage d’un fichier de bibliothèque : ' . $erreurNettoyage->getMessage());
                }
            }
            if ($nouvelleCouverture !== null) {
                try {
                    (new MediaAdministrationService($connexion))->supprimerParChemin($nouvelleCouverture);
                } catch (Throwable $erreurNettoyage) {
                    error_log('Échec du nettoyage d’une couverture de livre : ' . $erreurNettoyage->getMessage());
                }
            }
            throw $exception;
        }

        if ($ancienFichier !== $fichierNumerique) {
            $fichiers->supprimer(is_string($ancienFichier) ? $ancienFichier : null);
        }
        if ($ancienExtrait !== $extraitGratuit) {
            $fichiers->supprimer(is_string($ancienExtrait) ? $ancienExtrait : null);
        }
        $_SESSION['message_admin'] = 'Le livre a été enregistré.';
        $this->rediriger('/admin/contenus/livres');
    }

    public function actualites(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['contenu.gerer']);
        $actualites = $connexion->query(
            "SELECT article.id, article.titre, article.slug, article.image, article.statut, article.date_publication,
                    (SELECT categorie.nom FROM article_categories lien
                     INNER JOIN categories_articles categorie ON categorie.id = lien.categorie_id
                     WHERE lien.article_id = article.id ORDER BY categorie.nom LIMIT 1) AS categorie
             FROM articles article
             WHERE NOT EXISTS (SELECT 1 FROM articles_sante sante WHERE sante.article_id = article.id)
             ORDER BY article.updated_at DESC, article.id DESC LIMIT 200"
        )->fetchAll();
        $article = null;
        $id = $this->identifiantOptionnel($_GET['id'] ?? '');
        if ($id !== null) {
            $requete = $connexion->prepare(
                'SELECT article.* FROM articles article
                 WHERE article.id = :id
                   AND NOT EXISTS (SELECT 1 FROM articles_sante sante WHERE sante.article_id = article.id)'
            );
            $requete->execute(['id' => $id]);
            $article = $requete->fetch() ?: throw new ErreurApplication('Article introuvable.', 404);
            $categorie = $connexion->prepare(
                'SELECT categorie_id FROM article_categories WHERE article_id = :id ORDER BY categorie_id LIMIT 1'
            );
            $categorie->execute(['id' => $id]);
            $article['categorie_id'] = $categorie->fetchColumn() ?: null;
        }
        $categories = $connexion->query('SELECT id, nom FROM categories_articles ORDER BY nom')->fetchAll();
        $medias = (new MediaAdministrationService($connexion))->lister();
        $this->rendre($connexion, $utilisateurId, 'accueil-actualites', compact('actualites', 'article', 'categories', 'medias'), 'Actualités et articles', 'Page d’accueil');
    }

    public function enregistrerActualite(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['contenu.gerer']);
        $this->verifierPost();
        $id = $this->identifiantOptionnel($_POST['id'] ?? '');
        $avant = $id === null ? null : $this->enregistrementExistant(
            $connexion,
            'articles',
            $id,
            'Article introuvable.',
            "NOT EXISTS (SELECT 1 FROM articles_sante sante WHERE sante.article_id = articles.id)"
        );
        $titre = $this->texteObligatoire($_POST['titre'] ?? null, 200, 'titre');
        $resume = $this->texteOptionnel($_POST['resume'] ?? '', 20000, 'résumé');
        $contenu = $this->texteObligatoire($_POST['contenu'] ?? null, 150000, 'contenu');
        $image = $this->imageOptionnelle($_POST['image'] ?? '');
        $statut = $_POST['statut'] ?? '';
        if (!is_string($statut) || !in_array($statut, ['brouillon', 'publie', 'archive'], true)) {
            throw new ErreurApplication('Le statut de l’article est invalide.', 422);
        }
        $datePublication = $this->dateHeureOptionnelle($_POST['date_publication'] ?? '');
        if ($statut === 'publie' && $datePublication === null) {
            $datePublication = date('Y-m-d H:i:s');
        }
        $metaTitre = $this->texteOptionnel($_POST['meta_titre'] ?? '', 200, 'titre SEO');
        $metaDescription = $this->texteOptionnel($_POST['meta_description'] ?? '', 500, 'description SEO');
        $categorieId = $this->identifiantOptionnel($_POST['categorie_id'] ?? '');
        $nouvelleCategorie = $this->texteOptionnel($_POST['nouvelle_categorie'] ?? '', 150, 'nouvelle catégorie');
        if ($categorieId !== null && $nouvelleCategorie !== null) {
            throw new ErreurApplication('Choisissez une catégorie existante ou créez-en une, pas les deux.', 422);
        }
        if ($categorieId !== null) {
            $this->enregistrementExistant($connexion, 'categories_articles', $categorieId, 'Catégorie d’article introuvable.');
        }
        $slug = $this->slugUnique($connexion, 'articles', $titre, $id, 220);

        $connexion->beginTransaction();
        try {
            if ($nouvelleCategorie !== null) {
                $rechercheCategorie = $connexion->prepare('SELECT id FROM categories_articles WHERE nom = :nom LIMIT 1');
                $rechercheCategorie->execute(['nom' => $nouvelleCategorie]);
                $categorieTrouvee = $rechercheCategorie->fetchColumn();
                if ($categorieTrouvee === false) {
                    $slugCategorie = $this->slugUnique($connexion, 'categories_articles', $nouvelleCategorie, null, 180);
                    $creationCategorie = $connexion->prepare(
                        'INSERT INTO categories_articles (nom, slug) VALUES (:nom, :slug)'
                    );
                    $creationCategorie->execute(['nom' => $nouvelleCategorie, 'slug' => $slugCategorie]);
                    $categorieId = (int) $connexion->lastInsertId();
                } else {
                    $categorieId = (int) $categorieTrouvee;
                }
            }

            $valeurs = [
                'auteur' => $utilisateurId,
                'titre' => $titre,
                'slug' => $slug,
                'resume' => $resume,
                'contenu' => $contenu,
                'image' => $image,
                'statut' => $statut,
                'date_publication' => $datePublication,
                'meta_titre' => $metaTitre,
                'meta_description' => $metaDescription,
            ];
            if ($id === null) {
                $requete = $connexion->prepare(
                    'INSERT INTO articles
                     (auteur_id, titre, slug, resume, contenu, image, statut, date_publication, meta_titre, meta_description)
                     VALUES (:auteur, :titre, :slug, :resume, :contenu, :image, :statut, :date_publication, :meta_titre, :meta_description)'
                );
            } else {
                $requete = $connexion->prepare(
                    'UPDATE articles SET auteur_id = :auteur, titre = :titre, slug = :slug, resume = :resume,
                     contenu = :contenu, image = :image, statut = :statut, date_publication = :date_publication,
                     meta_titre = :meta_titre, meta_description = :meta_description WHERE id = :id'
                );
                $valeurs['id'] = $id;
            }
            $requete->execute($valeurs);
            $articleId = $id ?? (int) $connexion->lastInsertId();
            $connexion->prepare('DELETE FROM article_categories WHERE article_id = :id')->execute(['id' => $articleId]);
            if ($categorieId !== null) {
                $connexion->prepare(
                    'INSERT INTO article_categories (article_id, categorie_id) VALUES (:article, :categorie)'
                )->execute(['article' => $articleId, 'categorie' => $categorieId]);
            }
            $this->journaliser($connexion, $utilisateurId, $id === null ? 'actualite_creee' : 'actualite_modifiee', 'Article #' . $articleId . ' enregistré.', $avant, [
                'id' => $articleId, 'titre' => $titre, 'statut' => $statut,
            ]);
            $connexion->commit();
        } catch (Throwable $exception) {
            if ($connexion->inTransaction()) {
                $connexion->rollBack();
            }
            throw $exception;
        }

        $_SESSION['message_admin'] = 'L’article a été enregistré.';
        $this->rediriger('/admin/contenus/actualites');
    }

    public function temoignages(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['contenu.gerer']);
        $temoignages = $connexion->query(
            'SELECT id, nom_affiche, contenu, note, statut, created_at
             FROM temoignages ORDER BY created_at DESC, id DESC LIMIT 200'
        )->fetchAll();
        $temoignage = null;
        $id = $this->identifiantOptionnel($_GET['id'] ?? '');
        if ($id !== null) {
            $requete = $connexion->prepare('SELECT * FROM temoignages WHERE id = :id');
            $requete->execute(['id' => $id]);
            $temoignage = $requete->fetch() ?: throw new ErreurApplication('Témoignage introuvable.', 404);
        }
        $this->rendre($connexion, $utilisateurId, 'accueil-temoignages', compact('temoignages', 'temoignage'), 'Témoignages', 'Page d’accueil');
    }

    public function enregistrerTemoignage(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['contenu.gerer']);
        $this->verifierPost();
        $id = $this->identifiantOptionnel($_POST['id'] ?? '');
        $avant = $id === null ? null : $this->enregistrementExistant($connexion, 'temoignages', $id, 'Témoignage introuvable.');
        $nom = $this->texteObligatoire($_POST['nom_affiche'] ?? null, 150, 'nom affiché');
        $contenu = $this->texteObligatoire($_POST['contenu'] ?? null, 5000, 'témoignage');
        $noteSaisie = $_POST['note'] ?? '';
        if (!is_string($noteSaisie) || !in_array($noteSaisie, ['', '1', '2', '3', '4', '5'], true)) {
            throw new ErreurApplication('La note du témoignage est invalide.', 422);
        }
        $statut = $_POST['statut'] ?? '';
        if (!is_string($statut) || !in_array($statut, ['en_attente', 'publie', 'rejete'], true)) {
            throw new ErreurApplication('Le statut du témoignage est invalide.', 422);
        }
        $note = $noteSaisie === '' ? null : (int) $noteSaisie;

        $connexion->beginTransaction();
        try {
            $valeurs = ['nom' => $nom, 'contenu' => $contenu, 'note' => $note, 'statut' => $statut];
            if ($id === null) {
                $requete = $connexion->prepare(
                    'INSERT INTO temoignages (nom_affiche, contenu, note, statut)
                     VALUES (:nom, :contenu, :note, :statut)'
                );
            } else {
                $requete = $connexion->prepare(
                    'UPDATE temoignages SET nom_affiche = :nom, contenu = :contenu, note = :note, statut = :statut
                     WHERE id = :id'
                );
                $valeurs['id'] = $id;
            }
            $requete->execute($valeurs);
            $temoignageId = $id ?? (int) $connexion->lastInsertId();
            $this->journaliser($connexion, $utilisateurId, $id === null ? 'temoignage_cree' : 'temoignage_modifie', 'Témoignage #' . $temoignageId . ' enregistré.', $avant, [
                'id' => $temoignageId, 'nom_affiche' => $nom, 'statut' => $statut,
            ]);
            $connexion->commit();
        } catch (Throwable $exception) {
            if ($connexion->inTransaction()) {
                $connexion->rollBack();
            }
            throw $exception;
        }

        $_SESSION['message_admin'] = 'Le témoignage a été enregistré.';
        $this->rediriger('/admin/contenus/temoignages');
    }

    private function rendre(PDO $connexion, int $utilisateurId, string $vue, array $variables, string $titre, string $espace): void
    {
        AdministrationAffichage::rendre($connexion, $utilisateurId, $vue, $variables, $titre, $espace);
    }

    private function enregistrementExistant(PDO $connexion, string $table, int $id, string $message, ?string $condition = null): array
    {
        if (!in_array($table, ['formations', 'livres', 'articles', 'categories_articles', 'temoignages'], true)) {
            throw new \LogicException('Table de contenu non autorisée.');
        }
        $sql = 'SELECT * FROM `' . $table . '` WHERE id = :id';
        if ($condition !== null && $table === 'articles') {
            $sql .= ' AND ' . $condition;
        }
        $requete = $connexion->prepare($sql . ' LIMIT 1');
        $requete->execute(['id' => $id]);
        $enregistrement = $requete->fetch();
        if (!$enregistrement) {
            throw new ErreurApplication($message, 404);
        }

        return $enregistrement;
    }

    private function slugUnique(PDO $connexion, string $table, string $texte, ?int $id, int $maximum): string
    {
        if (!in_array($table, ['formations', 'livres', 'articles', 'categories_articles'], true)) {
            throw new \LogicException('Table de slug non autorisée.');
        }
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texte);
        $base = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $ascii === false ? $texte : $ascii), '-'));
        if ($base === '') {
            throw new ErreurApplication('Impossible de créer une adresse publique à partir de ce titre.', 422);
        }

        for ($suffix = 1; $suffix <= 1000; $suffix++) {
            $fin = $suffix === 1 ? '' : '-' . $suffix;
            $slug = substr($base, 0, $maximum - strlen($fin)) . $fin;
            $sql = 'SELECT id FROM `' . $table . '` WHERE slug = :slug';
            if ($id !== null) {
                $sql .= ' AND id <> :id';
            }
            $requete = $connexion->prepare($sql . ' LIMIT 1');
            $requete->bindValue(':slug', $slug);
            if ($id !== null) {
                $requete->bindValue(':id', $id, PDO::PARAM_INT);
            }
            $requete->execute();
            if ($requete->fetchColumn() === false) {
                return $slug;
            }
        }

        throw new ErreurApplication('Impossible de créer une adresse publique unique pour ce titre.', 409);
    }

    private function imageOptionnelle(mixed $valeur): ?string
    {
        $image = $this->texteOptionnel($valeur, 255, 'image');
        if ($image === null) {
            return null;
        }
        $cheminLocalValide = preg_match('#^/(?:uploads/[a-zA-Z0-9._/-]+|assets/images/[a-zA-Z0-9._/-]+)\.(?:jpg|jpeg|png|webp|svg)$#i', $image) === 1
            && !in_array('..', explode('/', (string) parse_url($image, PHP_URL_PATH)), true);
        $urlDistanteValide = filter_var($image, FILTER_VALIDATE_URL) !== false
            && strtolower((string) parse_url($image, PHP_URL_SCHEME)) === 'https'
            && parse_url($image, PHP_URL_HOST) !== null;
        if ($cheminLocalValide || $urlDistanteValide) {
            return $image;
        }

        throw new ErreurApplication('Le chemin ou l’URL de l’image n’est pas autorisé.', 422);
    }

    private function texteObligatoire(mixed $valeur, int $maximum, string $champ): string
    {
        $texte = $this->texteOptionnel($valeur, $maximum, $champ);
        if ($texte === null) {
            throw new ErreurApplication('Le champ « ' . $champ . ' » est obligatoire.', 422);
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
        if ($longueur === false || $longueur > $maximum || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $texte) === 1) {
            throw new ErreurApplication('Le champ « ' . $champ . ' » est invalide.', 422);
        }

        return $texte === '' ? null : $texte;
    }

    private function prix(mixed $valeur): string
    {
        if (!is_string($valeur) || !preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $valeur)) {
            throw new ErreurApplication('Le prix doit être un montant valide.', 422);
        }

        return $valeur;
    }

    private function entier(mixed $valeur, string $champ, int $minimum, int $maximum): int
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

        return $this->entier($valeur, 'identifiant', 1, PHP_INT_MAX);
    }

    private function dateHeureOptionnelle(mixed $valeur): ?string
    {
        if ($valeur === '' || $valeur === null) {
            return null;
        }
        if (!is_string($valeur) || preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $valeur) !== 1) {
            throw new ErreurApplication('La date de publication est invalide.', 422);
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $valeur);
        $erreurs = DateTimeImmutable::getLastErrors();
        if (!$date || ($erreurs !== false && ($erreurs['warning_count'] || $erreurs['error_count']))
            || $date->format('Y-m-d\TH:i') !== $valeur) {
            throw new ErreurApplication('La date de publication est invalide.', 422);
        }

        return $date->format('Y-m-d H:i:s');
    }

    private function verifierPost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
            throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 419);
        }
    }

    private function journaliser(PDO $connexion, int $utilisateurId, string $action, string $description, ?array $avant, array $apres): void
    {
        $requete = $connexion->prepare(
            'INSERT INTO journaux_activites
             (utilisateur_id, action, module, description, adresse_ip, navigateur, donnees_avant, donnees_apres)
             VALUES (:utilisateur, :action, \'contenu\', :description, :ip, :navigateur, :avant, :apres)'
        );
        $requete->execute([
            'utilisateur' => $utilisateurId,
            'action' => $action,
            'description' => $description,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            'navigateur' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 1000),
            'avant' => $avant === null ? null : json_encode(
                array_intersect_key($avant, array_flip(['id', 'titre', 'slug', 'statut', 'nom_affiche', 'type_formation'])),
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            ),
            'apres' => json_encode($apres, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);
    }

    private function rediriger(string $url): never
    {
        header('Location: ' . Html::url($url), true, 303);
        exit;
    }
}
