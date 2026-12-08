# La Pharmacie Verte

Socle PHP MVC natif pour la plateforme commerciale, éducative et administrative de La Pharmacie Verte.

## Prérequis

- PHP 8.2 ou supérieur
- Composer
- MySQL 8
- Serveur Apache ou équivalent avec rewrite activé

Le point d'entrée public est `public/`. Le `.htaccess` à la racine permet aussi d'accéder au site depuis l'URL du dossier du projet sous WAMP ; en production, configurez directement la racine web vers `public/`.

## Installation locale

1. Copier `.env.example` vers `.env`.
2. Adapter les paramètres de base de données.
3. Exécuter `composer install`.
4. Importer `pharmacie_verte.sql` dans MySQL (schéma complet et rôles/permissions initiaux).
5. Appliquer `database/migrations/002_parametres.sql` pour les coordonnées administrables du site.
6. Appliquer `database/migrations/003_contenus_pharmacie.sql` pour les contenus institutionnels.
7. Appliquer `database/migrations/004_sante_naturelle.sql` pour le catalogue botanique, les sources et les permissions du module.
8. Appliquer `database/migrations/005_contact_assistance.sql` pour les demandes privées, la FAQ et les permissions du module.
9. Appliquer `database/migrations/006_administration_generale.sql` pour la médiathèque et l'accès au tableau de bord général.
10. Appliquer `database/migrations/007_achats_livres.sql` pour l’idempotence des commandes de livres et la traçabilité future des notifications de paiement.
11. Appliquer `database/migrations/008_finalisation_metiers.sql` pour les réservations de stock, événements et structures marketing.
12. Appliquer `database/migrations/009_identite_reporting_metiers.sql` pour les champs de vérification d'e-mail/MFA et le suivi des exports.
13. Appliquer `database/migrations/010_categories_evenements.sql`.
14. Appliquer `database/migrations/011_audit_site.sql`.
15. Appliquer `database/migrations/012_systeme_emails.sql` pour la file d’e-mails, les journaux, les modèles, les préférences, les consentements et la permission `emails.gerer`.
16. Appliquer `database/migrations/013_otp_reinitialisation.sql` pour les tentatives des codes OTP de réinitialisation.
17. Appliquer `database/migrations/014_simulation_achats_livres.sql` pour le panier de livres, le parcours de commande et l’historique des paiements simulés.
18. Vérifier la connexion à la base avec les paramètres de `.env`.
19. Lancer `npm install` puis `npm run assets:copy` pour installer/copier Bootstrap, Bootstrap Icons, les polices, GSAP et Three.js localement.
20. Lancer `composer serve`.

Appliquer les migrations dans l'ordre avec `php scripts/appliquer-migration.php <nom_du_fichier.sql>` ou avec un outil MySQL. Le script exige maintenant un nom explicite. Avant une mise à niveau d'une base existante, vérifier son état et réaliser une sauvegarde : le dépôt ne contient pas encore de registre permettant de détecter automatiquement les migrations déjà appliquées.

Le module d’e-mails utilise PHPMailer, une file SQL et des scripts CLI planifiés. Configurer les secrets SMTP dans `.env`, appliquer les migrations 012 et 013, puis programmer les traitements décrits dans [docs/emails-automatiques.md](docs/emails-automatiques.md). Les réponses HTTP des clients ne se connectent pas au serveur SMTP.

## Module Accueil

La page d'accueil lit ses catégories, produits mis en avant, promotions, plantes, formations, actualités et témoignages depuis le schéma MySQL. Les éléments non publiés ou absents ne sont pas simulés. Le formulaire de newsletter valide l'adresse, vérifie un jeton CSRF et enregistre la souscription dans `newsletter`.

Lancer les tests ciblés avec `php tests/run.php`.

## Page La pharmacie

La page `/pharmacie` affiche la présentation, l'histoire, la mission, la vision, les valeurs, l'équipe, les engagements et les partenaires. Les textes institutionnels proviennent des pages publiées `pharmacie-presentation`, `pharmacie-histoire`, `pharmacie-mission` et `pharmacie-vision`. Les éléments répétés sont chargés depuis `pharmacie_elements` après application de la migration `003_contenus_pharmacie.sql`. Les sections sans contenu publié affichent un état vide plutôt que des informations inventées.

Les scènes botaniques Three.js sont servies localement depuis `public/assets/vendor/three/`; exécuter `npm run assets:copy` après l'installation des dépendances front-end.

### Paramètres du site

Après l'application de `002_parametres.sql`, les coordonnées de l'accueil sont lues dans `parametres` avec les clés suivantes :

| Clé | Groupe | Usage |
| --- | --- | --- |
| `site.logo_url` | `site` | Logo du site |
| `contact.telephone` | `contact` | Téléphone affiché et lien d'appel |
| `contact.email` | `contact` | Adresse de contact |
| `contact.whatsapp` | `contact` | Numéro WhatsApp au format international |
| `contact.adresse` | `contact` | Adresse postale |
| `contact.ville` | `contact` | Ville |
| `contact.horaires` | `contact` | Horaires d'ouverture |
| `contact.maps_url` | `contact` | Lien vers la carte |

Le logo officiel fourni est `public/assets/images/logo-pharmacie-verte.png`. Il est utilisé par défaut; `site.logo_url` le remplace lorsqu'un logo personnalisé est configuré. Les coordonnées et paramètres du site peuvent être modifiés depuis `/admin/contenus/parametres`.

## Module Santé naturelle

- `/sante-naturelle` présente l’espace, ses catégories validées, les fiches publiées, les articles documentés et les produits associés. `/sante-naturelle/plantes` permet de rechercher par nom, catégorie ou propriété sourcée; les fiches sont accessibles par `/sante-naturelle/plante/{slug}`.
- `/sante-naturelle/conseils` et `/sante-naturelle/conseil/{slug}` affichent uniquement les articles validés, publiés et liés à une source vérifiée.
- `/admin/sante` regroupe la présentation, les catégories, les plantes, les propriétés étudiées, les références et les articles. Les permissions `sante_naturelle.gerer`, `sante_naturelle.verifier` et `sante_naturelle.publier` séparent la gestion, la vérification des sources et la publication; la migration les accorde au rôle `super_administrateur`.
- Les catégories restent à créer et valider par la pharmacie. Aucune plante, propriété médicale, référence, catégorie ou recommandation n'est préremplie. Les contenus non vérifiés ne sont pas publiés; les fiches rappellent les précautions et limites informatives.
- Les images acceptées sont JPEG, PNG ou WebP, jusqu'à 5 Mo et 40 mégapixels, stockées sous `public/uploads/sante-naturelle/` avec des noms aléatoires. Le dossier interdit l'exécution de scripts.
- La scène Three.js génère des feuilles, tiges, fleurs et particules; elle est initialisée à proximité de l'écran, suspendue hors écran et libère ses ressources à la fermeture de page. La fiche offre rotation et zoom à la souris, au clavier et par boutons. GSAP/ScrollTrigger anime les révélations et le mouvement de la scène, sans animation si `prefers-reduced-motion` est actif. Un fond CSS reste visible si WebGL est indisponible.
- Three.js, GSAP et ScrollTrigger sont servis depuis les dépendances locales déjà installées; aucun modèle distant ni contenu scientifique externe n'est chargé.

## Module Boutique

- `/boutique` affiche les catégories et produits publiés depuis `categories`, `produits`, `produit_images` et `lots_produits`. Recherche, filtres de prix, disponibilité, promotions, tri et pagination interrogent MySQL. `/boutique/categorie/{slug}` et `/produit/{slug}` sont les pages de catégorie et de détail.
- Le panier invité est stocké dans `paniers` et `panier_articles`. Les quantités et prix sont recalculés côté serveur et les quantités physiques sont contrôlées par lots non expirés.
- `/client/inscription`, `/client/connexion` et `/client` offrent l’inscription, l’authentification et l’historique propre au compte connecté.
- `/admin` et les pages `/admin/categories`, `/admin/produits`, `/admin/commandes` sont protégées par les permissions existantes. L’administration permet de gérer les catégories, produits, images et entrées de stock; les événements sont journalisés.
- Aucun produit ou catégorie n’est prérempli. Créer et publier les données réelles depuis l’administration.
- La commande et le paiement en ligne restent désactivés : aucun mode de livraison n’est confirmé et aucun prestataire n’est configuré ou contracté. Ne pas considérer une commande comme payée sans intégration et confirmation serveur.

## Module Bibliothèque

- `/bibliotheque` présente les livres publiés avec pagination; `/livre/{slug}` affiche leur fiche et leur extrait gratuit lorsqu’il existe.
- L’administration des livres est disponible dans `/admin/contenus/livres`. La couverture se téléverse directement (JPEG, PNG ou WebP, 5 Mo maximum) et est enregistrée dans la médiathèque; aucun lien d’image n’est demandé. Les documents numériques et extraits acceptent uniquement des PDF vérifiés de 30 Mo maximum.
- Les fichiers complets sont enregistrés sous `storage/livres/`, hors de la racine publique, avec un nom aléatoire; seul le chemin interne est stocké dans MySQL. Un extrait n’est servi que pour un livre publié. La lecture et le téléchargement d’un livre complet vérifient un droit actif, ses dates de validité et, lorsqu’il est lié à une commande, le paiement confirmé.
- Le checkout générique de la boutique reste fermé, de même que les inscriptions payantes aux formations et événements et les souscriptions payantes. Le panier de boutique reste modifiable; les inscriptions gratuites restent disponibles.
- Les services de commande et de paiement refusent également les créations directes; le webhook ne peut pas confirmer de paiement pendant cette fermeture. Quand un prestataire sera retenu et le checkout rouvert, la confirmation serveur provisionnera les accès aux livres, les inscriptions de formation et d’événement, ainsi que les abonnements liés au paiement, dans la transaction.
- Les commandes déjà présentes restent consultables, mais la page de récapitulatif ne propose aucun moyen de paiement et n’accorde aucun accès nouveau.
- Une intégration réelle exige le choix d’un prestataire compatible avec le marché ivoirien, un compte marchand actif, ses paramètres secrets et son connecteur serveur (création de transaction, vérification de signature webhook, concordance de la référence, du montant et de la devise, et idempotence). `PAYMENT_PROVIDER` reste vide tant que ce choix et ce connecteur ne sont pas opérationnels; renseigner une valeur seule n’active pas le paiement.
- `/admin/bibliotheque/achats` est en consultation seule et requiert `paiements.consulter`. Les statuts affichés proviennent de la base; aucun administrateur ne peut marquer manuellement un paiement comme confirmé depuis cette page.
- Les tests de paiements réels (succès, refus, annulation et notifications répétées) nécessitent le compte sandbox/production et les signatures du prestataire retenu; ils ne sont pas simulés en production.
- Après application de `014_simulation_achats_livres.sql`, les achats de livres suivent leur propre panier et un checkout exclusivement simulé (`PAYMENT_MODE=simulation`). La simulation propose un résultat de réussite, refus ou annulation; elle ne collecte aucun numéro de carte et ne contacte aucun opérateur. Un accès numérique n’est accordé qu’après une simulation réussie. Le statut `simule` est séparé du statut `paye` et n’entre pas dans le chiffre d’affaires réel.
- Le forfait de livraison physique se configure dans `/admin/contenus/parametres` (`site.frais_livraison_livres`). Il est calculé une seule fois par commande physique; les commandes numériques n’ont aucun frais de livraison. Avant d’ouvrir l’achat physique, configurer et vérifier ce forfait.
- `/admin/bibliotheque/achats` permet de rechercher et filtrer les commandes et tentatives. Les transactions simulées y sont explicitement marquées et restent exclues des revenus réels.

## Récupération de compte

- `/client/mot-de-passe-oublie` renvoie la même confirmation quel que soit l'état du compte afin de ne pas révéler les adresses enregistrées. Un courriel de réinitialisation n'est envoyé que si le compte est actif, `APP_URL` est valide et le transport SMTP est configuré.
- Le code OTP à 6 chiffres est conservé sous forme de hash, valable 10 minutes et bloqué après 5 essais. Son e-mail est traité immédiatement après la demande; le client saisit le code dans six cases et, s’il est valide, se connecte directement à son espace. Son mot de passe reste inchangé.
- Les liens de connexion client et administrateur utilisent le même parcours. L'envoi effectif doit être vérifié après configuration SMTP.

## Module Contact et assistance

- `/contact` affiche les coordonnées officielles stockées dans `parametres`, la FAQ publiée et un formulaire accessible. L’adresse, les horaires, le téléphone, les réseaux et la carte ne s’affichent que lorsqu’ils sont renseignés; les coordonnées géographiques doivent être valides.
- Les demandes publiques sont privées et enregistrées dans `demandes_contact`, leurs messages dans `messages_contact` et leurs changements dans `historique_demandes`. Aucun accès public ne permet de lire une demande par référence. Le back-office est disponible à `/admin/contact`; les permissions `contact.demandes.consulter`, `contact.demandes.gerer`, `contact.faq.gerer` et `contact.coordonnees.gerer` sont attribuées au rôle `super_administrateur` par la migration.
- La FAQ est vide par défaut. Les catégories et réponses doivent être rédigées et validées par la pharmacie avant publication; la migration ne fournit pas de réponse de service inventée.
- Le formulaire utilise validation serveur, CSRF, honeypot, délai minimal et limitation à trois demandes par fenêtre de 15 minutes. Définir `CONTACT_RATE_LIMIT_KEY` dans `.env` avec une clé aléatoire forte pour garder une empreinte IP pseudonymisée stable entre les sessions.
- Les notifications utilisent le transport SMTP texte brut et restent désactivées tant que `MAIL_HOST`, `MAIL_PORT`, `MAIL_ENCRYPTION`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` et `MAIL_FROM_NAME` ne sont pas configurés. `MAIL_ENCRYPTION` accepte `tls` (STARTTLS) ou `ssl` (TLS implicite). Les erreurs d’envoi ne suppriment pas les demandes enregistrées.
- La scène Three.js est chargée à proximité du hero, avec animations GSAP/ScrollTrigger, animation réduite respectée et fond CSS alternatif. Elle ne bloque pas l’accès au formulaire et n’utilise aucun modèle distant.

Pour créer le premier compte administrateur, définir `ADMIN_SETUP_KEY` dans `.env` avec une valeur aléatoire d’au moins 32 caractères (par exemple avec `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"`), puis ouvrir `/configuration-admin`. La page exige ce code, crée le compte avec un mot de passe haché et n’est plus disponible après l’attribution du premier rôle `super_administrateur`. Retirer ensuite `ADMIN_SETUP_KEY` de `.env`.

Les administrateurs suivants se créent depuis `/admin/utilisateurs` avec un compte qui possède la permission de gestion des utilisateurs. Ne pas attribuer le rôle `super_administrateur` à un compte non autorisé.

```sql
INSERT IGNORE INTO utilisateur_roles (utilisateur_id, role_id)
SELECT u.id, r.id
FROM utilisateurs u
JOIN roles r ON r.nom = 'super_administrateur'
WHERE u.email = 'ADRESSE_DU_COMPTE_ADMIN';
```

Remplacer `ADRESSE_DU_COMPTE_ADMIN` par l’adresse exacte du compte de confiance. Ne pas attribuer ce rôle à un compte non autorisé.

## Administration générale

- La connexion dédiée est disponible sur `/admin/connexion`. Elle réutilise la vérification des comptes et la limitation des tentatives existantes, puis exige un compte actif doté d’au moins une permission d’administration. Les clients restent sur `/client/connexion`; les sessions d’administration sont renouvelées après connexion et vérifiées sur chaque route. Le lien de mot de passe oublié mène à l’assistance du site, car aucun flux automatisé de réinitialisation n’est configuré.
- `/admin` affiche un tableau de bord connecté aux tables existantes, avec filtres de période, commandes, revenus confirmés, nouveaux clients, inscriptions et produits vendus. Les données non suivies par le schéma (comme les vues par catégorie et les messages lus/non lus) sont signalées comme indisponibles, jamais simulées.
- Le tableau de bord utilise Three.js pour une scène botanique générée localement et GSAP/ScrollTrigger pour les animations. Les scènes utilisent les bibliothèques locales du projet; elles respectent `prefers-reduced-motion` et restent décoratives, sans bloquer les fonctions d'administration.
- Le menu est filtré selon les permissions serveur existantes. L'administration utilisateurs, rôles, contenus, médiathèque et newsletter réutilise les comptes, rôles, paramètres, pages, bannières, éléments institutionnels et abonnés déjà présents. Les écrans Boutique, Santé naturelle et Assistance conservent leurs contrôleurs et leurs règles d'accès.
- `/admin/utilisateurs` permet de rechercher et filtrer les comptes, consulter leur activité et modifier les informations autorisées. `/admin/roles` protège le rôle super-administrateur et interdit d'accorder des permissions que l'administrateur courant ne détient pas.
- `/admin/contenus` regroupe l'édition des pages institutionnelles existantes, bannières, éléments de présentation, navigation, pied de page et paramètres publics. `/admin/medias` gère les images JPEG, PNG et WebP (5 Mo maximum, noms aléatoires, MIME vérifié et exécution désactivée); les fichiers encore référencés ne peuvent pas être supprimés.
- Les écrans `/admin/contenus/formations`, `/admin/contenus/livres`, `/admin/contenus/actualites` et `/admin/contenus/temoignages` permettent de gérer ces contenus. `/actualites` et `/actualite/{slug}` exposent les articles éditoriaux; les articles de santé conservent leurs contrôles et pages dédiés.
- La Bibliothèque dispose d’un catalogue, de fiches publiques, d’extraits et d’un contrôle privé des PDF numériques. Les achats de livres utilisent un parcours dédié, exclusivement simulé après application de `014_simulation_achats_livres.sql`; les autres paiements restent fermés. Les droits numériques sont contrôlés après chaque simulation.
- `/bibliotheque`, `/formations` et `/evenements` partagent des catalogues responsives avec leurs visuels dédiés (`pharmacie_verte_bibliotheque_hero.jpg`, `pharmacie_verte_formation_hero.jpg` et `pharmacie_verte_evenements_hero.jpg` dans `public/assets/images/`); les livres, formations et événements affichés restent ceux publiés en base. `/formation/{slug}` expose le détail d'une formation; l'inscription gratuite reste disponible, tandis que les inscriptions payantes sont fermées avec le checkout. `/admin/formations/lms` permet de créer sessions, modules, leçons et évaluations. La progression, l'accès protégé aux leçons, le passage des évaluations, les résultats, les attestations PDF/QR et les espaces formateurs restent à développer. Les inscriptions payantes aux événements et les souscriptions sont également fermées.
- Après installation des dépendances, lancer `php tests/run.php` pour les tests ciblés.

## Pages d’erreur

Les erreurs HTTP utilisent une page responsive aux couleurs du site, avec animation botanique CSS renforcée par GSAP local. Les réponses 400, 403, 404, 405, 409, 419, 422 et 500 reçoivent un message adapté; les erreurs inattendues conservent leur trace uniquement lorsque `APP_DEBUG=true`. `prefers-reduced-motion` désactive les animations et les réponses JSON restent au format JSON.

## Icône du site

Le favicon SVG est `public/assets/images/favicon.svg` et est déclaré dans les layouts publics, administratifs et d’erreur.

## Conventions

- noms PHP français sans accents;
- PSR-4 via Composer;
- aucune requête SQL dans les vues;
- aucun secret dans le dépôt;
- migrations par phases fonctionnelles.
