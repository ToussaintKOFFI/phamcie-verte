<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Exceptions\ErreurApplication;
use App\Helpers\AdminAccess;
use App\Helpers\JetonCsrf;
use App\Services\AdministrationAffichage;
use App\Services\MediaAdministrationService;
use DateTimeImmutable;
use PDO;
use Throwable;

final class ContenuAdministrationController
{
    private const PAGES = [
        'accueil-presentation' => 'Présentation de l’accueil',
        'pharmacie-presentation' => 'Présentation de la pharmacie',
        'pharmacie-histoire' => 'Histoire de la pharmacie',
        'pharmacie-mission' => 'Mission de la pharmacie',
        'pharmacie-vision' => 'Vision de la pharmacie',
    ];

    private const TYPES_PHARMACIE = ['histoire', 'valeur', 'engagement', 'equipe', 'partenaire'];

    public function index(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['contenu.gerer']);
        $stats = [
            'pages' => $this->compter($connexion, 'SELECT COUNT(*) FROM pages WHERE slug IN (\'accueil-presentation\',\'pharmacie-presentation\',\'pharmacie-histoire\',\'pharmacie-mission\',\'pharmacie-vision\')'),
            'bannieres' => $this->compter($connexion, 'SELECT COUNT(*) FROM bannieres'),
            'elements' => $this->compter($connexion, 'SELECT COUNT(*) FROM pharmacie_elements'),
            'newsletter' => $this->compter($connexion, "SELECT COUNT(*) FROM newsletter WHERE statut = 'actif'"),
            'formations' => $this->compter($connexion, "SELECT COUNT(*) FROM formations WHERE statut = 'publie'"),
            'livres' => $this->compter($connexion, "SELECT COUNT(*) FROM livres WHERE statut = 'publie'"),
            'articles' => $this->compter($connexion, "SELECT COUNT(*) FROM articles WHERE statut = 'publie' AND (date_publication IS NULL OR date_publication <= NOW())"),
            'temoignages' => $this->compter($connexion, "SELECT COUNT(*) FROM temoignages WHERE statut = 'publie'"),
        ];
        AdministrationAffichage::rendre($connexion, $utilisateurId, 'contenus', ['stats' => $stats], 'Contenus du site', 'Gestion des contenus');
    }

    public function pages(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['contenu.gerer']);
        $requete = $connexion->query(
            "SELECT id, titre, slug, statut, updated_at
             FROM pages
             WHERE slug IN ('accueil-presentation','pharmacie-presentation','pharmacie-histoire','pharmacie-mission','pharmacie-vision')
             ORDER BY slug"
        );
        $pagesExistantes = [];
        foreach ($requete->fetchAll() as $page) {
            $pagesExistantes[$page['slug']] = $page;
        }
        $pages = [];
        foreach (self::PAGES as $slug => $titre) {
            $pages[] = $pagesExistantes[$slug] ?? [
                'id' => null,
                'titre' => $titre,
                'slug' => $slug,
                'statut' => 'absent',
                'updated_at' => null,
            ];
        }
        AdministrationAffichage::rendre($connexion, $utilisateurId, 'contenus-pages', ['pages' => $pages], 'Pages du site', 'Gestion des contenus');
    }

    public function page(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['contenu.gerer']);
        $slug = $_GET['slug'] ?? '';
        if (!is_string($slug) || !isset(self::PAGES[$slug])) {
            throw new ErreurApplication('La page sélectionnée n’est pas administrable ici.', 404);
        }
        $requete = $connexion->prepare('SELECT * FROM pages WHERE slug = :slug LIMIT 1');
        $requete->execute(['slug' => $slug]);
        $page = $requete->fetch() ?: [
            'id' => null,
            'titre' => self::PAGES[$slug],
            'slug' => $slug,
            'contenu' => '',
            'image_couverture' => null,
            'meta_titre' => '',
            'meta_description' => '',
            'statut' => 'brouillon',
        ];
        $medias = (new MediaAdministrationService($connexion))->lister();
        AdministrationAffichage::rendre(
            $connexion,
            $utilisateurId,
            'contenu-page-formulaire',
            ['page' => $page, 'medias' => $medias],
            'Modifier une page',
            'Gestion des contenus'
        );
    }

    public function enregistrerPage(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['contenu.gerer']);
        $this->verifierPost();
        $slug = $_POST['slug'] ?? '';
        if (!is_string($slug) || !isset(self::PAGES[$slug])) {
            throw new ErreurApplication('La page sélectionnée n’est pas administrable ici.', 422);
        }
        $titre = $this->texteObligatoire($_POST['titre'] ?? null, 200, 'titre');
        $contenu = $this->texteOptionnel($_POST['contenu'] ?? null, 100000, 'contenu') ?? '';
        $image = $this->imageOptionnelle($_POST['image'] ?? '');
        $metaTitre = $this->texteOptionnel($_POST['meta_titre'] ?? '', 200, 'titre SEO');
        $metaDescription = $this->texteOptionnel($_POST['meta_description'] ?? '', 500, 'description SEO');
        $statut = $_POST['statut'] ?? '';
        if (!is_string($statut) || !in_array($statut, ['brouillon', 'publie', 'archive'], true)) {
            throw new ErreurApplication('Le statut de publication est invalide.', 422);
        }
        if ($statut === 'publie' && trim($contenu) === '') {
            throw new ErreurApplication('Une page publiée doit contenir du texte.', 422);
        }
        $requete = $connexion->prepare('SELECT id, titre, statut FROM pages WHERE slug = :slug LIMIT 1');
        $requete->execute(['slug' => $slug]);
        $avant = $requete->fetch() ?: null;
        if ($avant) {
            $enregistrer = $connexion->prepare(
                'UPDATE pages SET titre = :titre, contenu = :contenu, image_couverture = :image,
                    meta_titre = :meta_titre, meta_description = :meta_description, statut = :statut, auteur_id = :auteur
                 WHERE id = :id'
            );
            $enregistrer->execute([
                'titre' => $titre, 'contenu' => $contenu, 'image' => $image, 'meta_titre' => $metaTitre,
                'meta_description' => $metaDescription, 'statut' => $statut, 'auteur' => $utilisateurId, 'id' => $avant['id'],
            ]);
            $id = (int) $avant['id'];
        } else {
            $enregistrer = $connexion->prepare(
                'INSERT INTO pages (titre, slug, contenu, image_couverture, meta_titre, meta_description, statut, auteur_id)
                 VALUES (:titre, :slug, :contenu, :image, :meta_titre, :meta_description, :statut, :auteur)'
            );
            $enregistrer->execute([
                'titre' => $titre, 'slug' => $slug, 'contenu' => $contenu, 'image' => $image, 'meta_titre' => $metaTitre,
                'meta_description' => $metaDescription, 'statut' => $statut, 'auteur' => $utilisateurId,
            ]);
            $id = (int) $connexion->lastInsertId();
        }
        $this->journaliser($connexion, $utilisateurId, 'page_modifiee', 'Page « ' . $slug . ' » enregistrée.', $avant, [
            'id' => $id, 'titre' => $titre, 'statut' => $statut,
        ]);
        $_SESSION['message_admin'] = 'La page a été enregistrée.';
        $this->rediriger('/admin/contenus/pages');
    }

    public function bannieres(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['contenu.gerer']);
        $bannieres = $connexion->query(
            'SELECT id, titre, sous_titre, image, texte_bouton, lien_bouton, position, ordre, date_debut, date_fin, statut
             FROM bannieres ORDER BY position, ordre, id DESC'
        )->fetchAll();
        AdministrationAffichage::rendre($connexion, $utilisateurId, 'contenus-bannieres', ['bannieres' => $bannieres], 'Bannières', 'Gestion des contenus');
    }

    public function banniere(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['contenu.gerer']);
        $id = $this->identifiantOptionnel($_GET['id'] ?? '');
        $position = $_GET['position'] ?? 'accueil';
        if (!is_string($position) || !in_array($position, ['accueil', 'promotion_accueil'], true)) {
            throw new ErreurApplication('La position de bannière est invalide.', 422);
        }
        $banniere = [
            'id' => null, 'titre' => '', 'sous_titre' => '', 'image' => '', 'texte_bouton' => '',
            'lien_bouton' => '', 'position' => $position, 'ordre' => 0, 'date_debut' => '', 'date_fin' => '', 'statut' => 1,
        ];
        if ($id !== null) {
            $requete = $connexion->prepare('SELECT * FROM bannieres WHERE id = :id');
            $requete->execute(['id' => $id]);
            $banniere = $requete->fetch();
            if (!$banniere) {
                throw new ErreurApplication('Bannière introuvable.', 404);
            }
        }
        $medias = (new MediaAdministrationService($connexion))->lister();
        AdministrationAffichage::rendre($connexion, $utilisateurId, 'contenu-banniere-formulaire', ['banniere' => $banniere, 'medias' => $medias], 'Modifier une bannière', 'Gestion des contenus');
    }

    public function enregistrerBanniere(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['contenu.gerer']);
        $this->verifierPost();
        $id = $this->identifiantOptionnel($_POST['id'] ?? '');
        $titre = $this->texteObligatoire($_POST['titre'] ?? null, 200, 'titre');
        $sousTitre = $this->texteOptionnel($_POST['sous_titre'] ?? '', 255, 'sous-titre');
        $image = $this->imageOptionnelle($_POST['image'] ?? '');
        if ($image === null) {
            throw new ErreurApplication('Une image est requise pour la bannière.', 422);
        }
        $texteBouton = $this->texteOptionnel($_POST['texte_bouton'] ?? '', 100, 'texte du bouton');
        $lienBouton = $this->lienOptionnel($_POST['lien_bouton'] ?? '', 255, 'lien du bouton');
        $position = $_POST['position'] ?? '';
        if (!is_string($position) || !in_array($position, ['accueil', 'promotion_accueil'], true)) {
            throw new ErreurApplication('La position de bannière est invalide.', 422);
        }
        $ordre = $this->entier($_POST['ordre'] ?? 0, 'ordre', 0, 10000);
        $dateDebut = $this->dateHeureOptionnelle($_POST['date_debut'] ?? '', 'date de début');
        $dateFin = $this->dateHeureOptionnelle($_POST['date_fin'] ?? '', 'date de fin');
        if ($dateDebut !== null && $dateFin !== null && $dateFin < $dateDebut) {
            throw new ErreurApplication('La date de fin doit être postérieure à la date de début.', 422);
        }
        $statutRecu = $_POST['statut'] ?? null;
        if (!is_string($statutRecu) || !in_array($statutRecu, ['0', '1'], true)) {
            throw new ErreurApplication('Le statut de la bannière est invalide.', 422);
        }
        $statut = (int) $statutRecu;
        $avant = null;
        if ($id !== null) {
            $requete = $connexion->prepare('SELECT id, titre, statut FROM bannieres WHERE id = :id');
            $requete->execute(['id' => $id]);
            $avant = $requete->fetch();
            if (!$avant) {
                throw new ErreurApplication('Bannière introuvable.', 404);
            }
        }
        $valeurs = [
            'titre' => $titre, 'sous_titre' => $sousTitre, 'image' => $image, 'texte_bouton' => $texteBouton,
            'lien_bouton' => $lienBouton, 'position' => $position, 'ordre' => $ordre,
            'date_debut' => $dateDebut, 'date_fin' => $dateFin, 'statut' => $statut,
        ];
        if ($id === null) {
            $requete = $connexion->prepare(
                'INSERT INTO bannieres (titre, sous_titre, image, texte_bouton, lien_bouton, position, ordre, date_debut, date_fin, statut)
                 VALUES (:titre, :sous_titre, :image, :texte_bouton, :lien_bouton, :position, :ordre, :date_debut, :date_fin, :statut)'
            );
            $requete->execute($valeurs);
            $id = (int) $connexion->lastInsertId();
        } else {
            $requete = $connexion->prepare(
                'UPDATE bannieres SET titre = :titre, sous_titre = :sous_titre, image = :image, texte_bouton = :texte_bouton,
                    lien_bouton = :lien_bouton, position = :position, ordre = :ordre, date_debut = :date_debut, date_fin = :date_fin, statut = :statut
                 WHERE id = :id'
            );
            $requete->execute($valeurs + ['id' => $id]);
        }
        $this->journaliser($connexion, $utilisateurId, 'banniere_modifiee', 'Bannière #' . $id . ' enregistrée.', $avant, ['id' => $id, 'titre' => $titre, 'statut' => $statut]);
        $_SESSION['message_admin'] = 'La bannière a été enregistrée.';
        $this->rediriger('/admin/contenus/bannieres');
    }

    public function statutBanniere(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['contenu.gerer']);
        $this->verifierPost();
        $id = $this->identifiant($_POST['id'] ?? null, 'bannière');
        $avant = $connexion->prepare('SELECT statut FROM bannieres WHERE id = :id');
        $avant->execute(['id' => $id]);
        $statutAvant = $avant->fetchColumn();
        if ($statutAvant === false) {
            throw new ErreurApplication('Bannière introuvable.', 404);
        }
        $statutApres = (int) $statutAvant === 1 ? 0 : 1;
        $requete = $connexion->prepare('UPDATE bannieres SET statut = :statut WHERE id = :id');
        $requete->execute(['statut' => $statutApres, 'id' => $id]);
        $this->journaliser($connexion, $utilisateurId, 'statut_banniere_modifie', 'Statut de la bannière #' . $id . ' modifié.', ['statut' => (int) $statutAvant], ['statut' => $statutApres]);
        $_SESSION['message_admin'] = 'Le statut de la bannière a été modifié.';
        $this->rediriger('/admin/contenus/bannieres');
    }

    public function elementsPharmacie(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['contenu.gerer']);
        $elements = $connexion->query(
            'SELECT id, type, titre, sous_titre, ordre_affichage, statut, updated_at
             FROM pharmacie_elements ORDER BY type, ordre_affichage, id'
        )->fetchAll();
        AdministrationAffichage::rendre($connexion, $utilisateurId, 'contenus-elements', ['elements' => $elements], 'Sections institutionnelles', 'Gestion des contenus');
    }

    public function elementPharmacie(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['contenu.gerer']);
        $id = $this->identifiantOptionnel($_GET['id'] ?? '');
        $element = [
            'id' => null, 'type' => 'histoire', 'titre' => '', 'sous_titre' => '', 'contenu' => '',
            'date_evenement' => '', 'image' => '', 'lien_url' => '', 'ordre_affichage' => 0, 'statut' => 'brouillon',
        ];
        if ($id !== null) {
            $requete = $connexion->prepare('SELECT * FROM pharmacie_elements WHERE id = :id');
            $requete->execute(['id' => $id]);
            $element = $requete->fetch();
            if (!$element) {
                throw new ErreurApplication('Section introuvable.', 404);
            }
        }
        $medias = (new MediaAdministrationService($connexion))->lister();
        AdministrationAffichage::rendre($connexion, $utilisateurId, 'contenu-element-formulaire', ['element' => $element, 'medias' => $medias], 'Modifier une section', 'Gestion des contenus');
    }

    public function enregistrerElementPharmacie(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['contenu.gerer']);
        $this->verifierPost();
        $id = $this->identifiantOptionnel($_POST['id'] ?? '');
        $type = $_POST['type'] ?? '';
        if (!is_string($type) || !in_array($type, self::TYPES_PHARMACIE, true)) {
            throw new ErreurApplication('Le type de section est invalide.', 422);
        }
        $titre = $this->texteObligatoire($_POST['titre'] ?? null, 200, 'titre');
        $sousTitre = $this->texteOptionnel($_POST['sous_titre'] ?? '', 200, 'sous-titre');
        $contenu = $this->texteObligatoire($_POST['contenu'] ?? null, 10000, 'contenu');
        $date = $this->dateOptionnelle($_POST['date_evenement'] ?? '', 'date');
        $image = $this->imageOptionnelle($_POST['image'] ?? '');
        $lien = $this->lienOptionnel($_POST['lien_url'] ?? '', 500, 'lien');
        $ordre = $this->entier($_POST['ordre_affichage'] ?? 0, 'ordre', 0, 10000);
        $statut = $_POST['statut'] ?? '';
        if (!is_string($statut) || !in_array($statut, ['brouillon', 'publie', 'archive'], true)) {
            throw new ErreurApplication('Le statut de publication est invalide.', 422);
        }
        $avant = null;
        if ($id !== null) {
            $requete = $connexion->prepare('SELECT id, titre, statut FROM pharmacie_elements WHERE id = :id');
            $requete->execute(['id' => $id]);
            $avant = $requete->fetch();
            if (!$avant) {
                throw new ErreurApplication('Section introuvable.', 404);
            }
        }
        $valeurs = [
            'type' => $type, 'titre' => $titre, 'sous_titre' => $sousTitre, 'contenu' => $contenu,
            'date_evenement' => $date, 'image' => $image, 'lien_url' => $lien,
            'ordre_affichage' => $ordre, 'statut' => $statut, 'auteur_id' => $utilisateurId,
        ];
        if ($id === null) {
            $requete = $connexion->prepare(
                'INSERT INTO pharmacie_elements (type, titre, sous_titre, contenu, date_evenement, image, lien_url, ordre_affichage, statut, auteur_id)
                 VALUES (:type, :titre, :sous_titre, :contenu, :date_evenement, :image, :lien_url, :ordre_affichage, :statut, :auteur_id)'
            );
            $requete->execute($valeurs);
            $id = (int) $connexion->lastInsertId();
        } else {
            $requete = $connexion->prepare(
                'UPDATE pharmacie_elements SET type = :type, titre = :titre, sous_titre = :sous_titre, contenu = :contenu,
                    date_evenement = :date_evenement, image = :image, lien_url = :lien_url, ordre_affichage = :ordre_affichage,
                    statut = :statut, auteur_id = :auteur_id WHERE id = :id'
            );
            $requete->execute($valeurs + ['id' => $id]);
        }
        $this->journaliser($connexion, $utilisateurId, 'section_pharmacie_modifiee', 'Section institutionnelle #' . $id . ' enregistrée.', $avant, [
            'id' => $id, 'type' => $type, 'titre' => $titre, 'statut' => $statut,
        ]);
        $_SESSION['message_admin'] = 'La section institutionnelle a été enregistrée.';
        $this->rediriger('/admin/contenus/elements');
    }

    public function parametres(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['contenu.gerer']);
        $requete = $connexion->query("SELECT cle, valeur FROM parametres WHERE groupe = 'site'");
        $parametres = [];
        foreach ($requete->fetchAll() as $parametre) {
            $parametres[$parametre['cle']] = $parametre['valeur'];
        }
        $navigationTexte = $this->formaterLiens($parametres['site.navigation_public'] ?? null);
        $liensPiedTexte = $this->formaterLiens($parametres['site.footer_links_public'] ?? null);
        AdministrationAffichage::rendre(
            $connexion,
            $utilisateurId,
            'contenu-parametres',
              [
                  'parametres' => $parametres,
                  'navigationTexte' => $navigationTexte,
                  'liensPiedTexte' => $liensPiedTexte,
                  'maintenanceActivee' => ($parametres['site.maintenance'] ?? '0') === '1',
              ],
            'Paramètres du site',
              'Gestion des contenus',
              ['admin-settings.css']
        );
    }

    public function enregistrerParametres(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['contenu.gerer']);
        $this->verifierPost();
        $slogan = $this->texteOptionnel($_POST['slogan'] ?? '', 180, 'slogan');
        $logo = $this->imageOptionnelle($_POST['logo'] ?? '');
        $descriptionPied = $this->texteOptionnel($_POST['description_pied'] ?? '', 500, 'description du pied de page');
        $texteLegal = $this->texteOptionnel($_POST['texte_legal'] ?? '', 1000, 'informations légales');
        $avertissementSante = $this->texteOptionnel($_POST['avertissement_sante'] ?? '', 1000, 'avertissement santé');
        $navigation = $this->liensMultiligne($_POST['navigation'] ?? '', 'navigation principale', 10);
        $liensPied = $this->liensMultiligne($_POST['liens_pied'] ?? '', 'liens du pied de page', 12);
        $valeurs = [
            'site.slogan' => $slogan ?? '',
            'site.logo_url' => $logo ?? '',
            'site.footer_description' => $descriptionPied ?? '',
            'site.footer_legal' => $texteLegal ?? '',
            'site.footer_health_notice' => $avertissementSante ?? '',
            'site.navigation_public' => json_encode($navigation, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'site.footer_links_public' => json_encode($liensPied, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ];
        if (array_key_exists('frais_livraison_livres', $_POST)) {
            $valeurs['site.frais_livraison_livres'] = (string) $this->entier(
                $_POST['frais_livraison_livres'],
                'frais de livraison des livres',
                0,
                5000000
            );
        }
        $connexion->beginTransaction();
        try {
            $enregistrer = $connexion->prepare(
                "INSERT INTO parametres (cle, valeur, groupe, modifie_par)
                 VALUES (:cle, :valeur, 'site', :utilisateur)
                 ON DUPLICATE KEY UPDATE valeur = VALUES(valeur), groupe = VALUES(groupe), modifie_par = VALUES(modifie_par)"
            );
            foreach ($valeurs as $cle => $valeur) {
                $enregistrer->execute(['cle' => $cle, 'valeur' => $valeur, 'utilisateur' => $utilisateurId]);
            }
            $this->journaliser($connexion, $utilisateurId, 'parametres_site_modifies', 'Paramètres du site mis à jour.', [], [
                'navigation' => count($navigation), 'liens_pied' => count($liensPied),
            ]);
            $connexion->commit();
        } catch (Throwable $exception) {
            if ($connexion->inTransaction()) {
                $connexion->rollBack();
            }
            throw $exception;
        }
        $_SESSION['message_admin'] = 'Les paramètres du site et les frais de livraison ont été enregistrés.';
        $this->rediriger('/admin/contenus/parametres');
    }

    public function basculerMaintenance(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['contenu.gerer']);
        $this->verifierPost();
        $active = $_POST['active'] ?? null;
        if (!is_string($active) || !in_array($active, ['0', '1'], true)) {
            throw new ErreurApplication('Le réglage de maintenance est invalide.', 422);
        }
        $ancienneValeur = $connexion->query(
            "SELECT valeur FROM parametres WHERE cle = 'site.maintenance' AND groupe = 'site' LIMIT 1"
        )->fetchColumn();
        $ancienneValeur = $ancienneValeur === '1' ? '1' : '0';
        $connexion->beginTransaction();
        try {
            $enregistrer = $connexion->prepare(
                "INSERT INTO parametres (cle, valeur, groupe, modifie_par)
                 VALUES ('site.maintenance', :valeur, 'site', :utilisateur)
                 ON DUPLICATE KEY UPDATE valeur = VALUES(valeur), groupe = VALUES(groupe), modifie_par = VALUES(modifie_par)"
            );
            $enregistrer->execute(['valeur' => $active, 'utilisateur' => $utilisateurId]);
            $journal = $connexion->prepare(
                'INSERT INTO journaux_activites
                 (utilisateur_id, action, module, description, adresse_ip, navigateur, donnees_avant, donnees_apres)
                 VALUES (:utilisateur, :action, \'site\', :description, :ip, :navigateur, :avant, :apres)'
            );
            $journal->execute([
                'utilisateur' => $utilisateurId,
                'action' => $active === '1' ? 'maintenance_activee' : 'maintenance_desactivee',
                'description' => $active === '1' ? 'Mode maintenance activé.' : 'Mode maintenance désactivé.',
                'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
                'navigateur' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 1000),
                'avant' => json_encode(['maintenance' => $ancienneValeur], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'apres' => json_encode(['maintenance' => $active], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            ]);
            $connexion->commit();
        } catch (Throwable $exception) {
            if ($connexion->inTransaction()) {
                $connexion->rollBack();
            }
            throw $exception;
        }

        $_SESSION['message_admin'] = $active === '1'
            ? 'Le mode maintenance est activé. Le site public affiche maintenant la page de maintenance.'
            : 'Le mode maintenance est désactivé. Le site public est de nouveau accessible.';
        $this->rediriger('/admin/contenus/parametres');
    }

    public function newsletter(): void
    {
        $connexion = Database::connexion();
        $utilisateurId = AdminAccess::exiger($connexion, ['contenu.gerer']);
        $recherche = $_GET['q'] ?? '';
        $statut = $_GET['statut'] ?? '';
        if (!is_string($recherche) || strlen($recherche) > 100 || !is_string($statut) || !in_array($statut, ['', 'actif', 'desinscrit'], true)) {
            throw new ErreurApplication('Les filtres de la newsletter sont invalides.', 422);
        }
        $conditions = [];
        $params = [];
        if (trim($recherche) !== '') {
            $conditions[] = 'email LIKE :recherche';
            $params['recherche'] = '%' . trim($recherche) . '%';
        }
        if ($statut !== '') {
            $conditions[] = 'statut = :statut';
            $params['statut'] = $statut;
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $compte = $connexion->prepare("SELECT COUNT(*) FROM newsletter {$where}");
        $compte->execute($params);
        $total = (int) $compte->fetchColumn();
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        if ($page === false || $page < 1 || $page > 10000) {
            throw new ErreurApplication('La page demandée est invalide.', 422);
        }
        $requete = $connexion->prepare(
            "SELECT email, nom, statut, date_inscription, date_desinscription
             FROM newsletter {$where} ORDER BY date_inscription DESC LIMIT 50 OFFSET " . (($page - 1) * 50)
        );
        $requete->execute($params);
        AdministrationAffichage::rendre(
            $connexion,
            $utilisateurId,
            'newsletter',
            ['abonnements' => $requete->fetchAll(), 'recherche' => trim($recherche), 'statutFiltre' => $statut, 'page' => $page, 'total' => $total],
            'Newsletter',
            'Gestion des contenus'
        );
    }

    private function liensMultiligne(mixed $valeur, string $champ, int $maximum): array
    {
        if (!is_string($valeur) || strlen($valeur) > 8000) {
            throw new ErreurApplication('Le champ « ' . $champ . ' » est invalide.', 422);
        }
        $liens = [];
        foreach (preg_split('/\r\n|\r|\n/', trim($valeur)) ?: [] as $ligne) {
            if (trim($ligne) === '') {
                continue;
            }
            if (count($liens) >= $maximum || !str_contains($ligne, '|')) {
                throw new ErreurApplication('Chaque lien doit respecter le format « Libellé|URL » et rester dans la limite autorisée.', 422);
            }
            [$libelle, $url] = array_map('trim', explode('|', $ligne, 2));
            $libelle = $this->texteObligatoire($libelle, 60, $champ);
            $url = $this->lienOptionnel($url, 300, $champ);
            if ($url === null) {
                throw new ErreurApplication('Chaque lien doit avoir une URL autorisée.', 422);
            }
            $liens[] = ['libelle' => $libelle, 'url' => $url];
        }

        return $liens;
    }

    private function formaterLiens(mixed $json): string
    {
        if (!is_string($json) || $json === '') {
            return '';
        }
        try {
            $liens = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return '';
        }
        if (!is_array($liens)) {
            return '';
        }
        $lignes = [];
        foreach ($liens as $lien) {
            if (is_array($lien) && is_string($lien['libelle'] ?? null) && is_string($lien['url'] ?? null)) {
                $lignes[] = $lien['libelle'] . '|' . $lien['url'];
            }
        }

        return implode("\n", $lignes);
    }

    private function imageOptionnelle(mixed $valeur): ?string
    {
        $image = $this->texteOptionnel($valeur, 500, 'image');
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

    private function lienOptionnel(mixed $valeur, int $maximum, string $champ): ?string
    {
        $lien = $this->texteOptionnel($valeur, $maximum, $champ);
        if ($lien === null) {
            return null;
        }
        if (!$this->urlAutorisee($lien)) {
            throw new ErreurApplication('Le lien du champ « ' . $champ . ' » n’est pas autorisé.', 422);
        }

        return $lien;
    }

    private function urlAutorisee(string $url): bool
    {
        if (str_starts_with($url, '/') && !str_starts_with($url, '//') && !str_contains($url, '\\')) {
            return preg_match('~^/[A-Za-z0-9/_.,?=&%#:+-]*$~', $url) === 1
                && !in_array('..', explode('/', (string) parse_url($url, PHP_URL_PATH)), true);
        }
        if (str_starts_with($url, '#')) {
            return preg_match('/^#[A-Za-z0-9_-]+$/', $url) === 1;
        }
        if (str_starts_with(strtolower($url), 'mailto:')) {
            return filter_var(substr($url, 7), FILTER_VALIDATE_EMAIL) !== false;
        }
        return filter_var($url, FILTER_VALIDATE_URL) !== false
            && strtolower((string) parse_url($url, PHP_URL_SCHEME)) === 'https'
            && parse_url($url, PHP_URL_HOST) !== null;
    }

    private function dateOptionnelle(mixed $valeur, string $champ): ?string
    {
        if ($valeur === '' || $valeur === null) {
            return null;
        }
        if (!is_string($valeur) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $valeur) !== 1) {
            throw new ErreurApplication('Le champ « ' . $champ . ' » est invalide.', 422);
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $valeur);
        $erreurs = DateTimeImmutable::getLastErrors();
        if (!$date || ($erreurs !== false && ($erreurs['warning_count'] || $erreurs['error_count'])) || $date->format('Y-m-d') !== $valeur) {
            throw new ErreurApplication('Le champ « ' . $champ . ' » est invalide.', 422);
        }

        return $date->format('Y-m-d');
    }

    private function dateHeureOptionnelle(mixed $valeur, string $champ): ?string
    {
        if ($valeur === '' || $valeur === null) {
            return null;
        }
        if (!is_string($valeur) || preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $valeur) !== 1) {
            throw new ErreurApplication('Le champ « ' . $champ . ' » est invalide.', 422);
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $valeur);
        $erreurs = DateTimeImmutable::getLastErrors();
        if (!$date || ($erreurs !== false && ($erreurs['warning_count'] || $erreurs['error_count'])) || $date->format('Y-m-d\TH:i') !== $valeur) {
            throw new ErreurApplication('Le champ « ' . $champ . ' » est invalide.', 422);
        }

        return $date->format('Y-m-d H:i:s');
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

    private function identifiant(mixed $valeur, string $champ): int
    {
        return $this->entier($valeur, $champ, 1, PHP_INT_MAX);
    }

    private function verifierPost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
            throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 419);
        }
    }

    private function compter(PDO $connexion, string $sql): int
    {
        return (int) $connexion->query($sql)->fetchColumn();
    }

    private function journaliser(PDO $connexion, int $utilisateurId, string $action, string $description, mixed $avant, array $apres): void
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
            'avant' => $avant === null ? null : json_encode($avant, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'apres' => json_encode($apres, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);
    }

    private function rediriger(string $url): never
    {
        header('Location: ' . \App\Helpers\Html::url($url), true, 303);
        exit;
    }
}
