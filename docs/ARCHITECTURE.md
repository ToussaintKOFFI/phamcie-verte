# Architecture observée et cible de finalisation

## 1. Socle actuel

La plateforme est une application PHP 8.2 native organisée autour d'un point d'entrée unique, de routes déclaratives, de contrôleurs, de services métier, de repositories PDO et de vues PHP. Les dépendances front-end sont servies localement depuis `public/assets`. Le dossier `public` est destiné à être la racine web; les fichiers numériques privés restent dans `storage`.

Le projet n'utilise pas encore de couches `Models`, `Middleware` ou `Validators` actives. Les contrôles d'accès, de CSRF et de validation sont réalisés dans les contrôleurs et les helpers existants. Il ne faut donc pas supposer qu'une couche middleware centrale applique automatiquement ces contrôles.

## 2. Flux d'une requête

1. `public/index.php` charge l'autoloader et démarre `App\Core\Application`.
2. `Application` charge les variables d'environnement, définit l'UTC, les en-têtes de sécurité et les paramètres de session.
3. `Routeur` charge `routes/web.php`, `routes/client.php`, `routes/admin.php` et `routes/api.php`, puis choisit un contrôleur selon la méthode et l'URL.
4. Le contrôleur vérifie les entrées, les jetons CSRF et, selon le module, l'identité et les permissions serveur.
5. Le contrôleur appelle un service métier ou un repository; certaines requêtes restent directement dans les contrôleurs.
6. Les services appliquent les transactions et règles métier; les repositories concentrent une partie des requêtes préparées.
7. Les vues PHP rendent les données échappées.

## 3. Modules et état de couverture

| Domaine | Fondations présentes | Éléments à finaliser |
|---|---|---|
| Identité | Comptes, connexion, rôles, permissions, historique, récupération et vérification d'e-mail avec jetons temporaires | MFA administrateur, gestion centralisée des sessions et recette MySQL |
| CMS et site public | Accueil, pages institutionnelles, contenus éditoriaux, paramètres, médias et newsletter | Contenus réels, validation éditoriale et couverture de toutes les pages |
| Boutique | Catégories, produits, images, filtres, panier invité/client et interfaces d'administration | Fournisseurs, avis, variantes, règles commerciales et parcours complet de vente |
| Commandes et paiements | Panier, commandes et réservations préparés; checkout, création de paiement et webhook bloqués par `EtatCheckout`; provisionnement transactionnel des livres, formations, événements et abonnements après confirmation | Connecteur de prestataire, livraison, retours/remboursements, tests de répétition et activation après validation |
| Stocks | Lots, péremption, mouvements et réservations transactionnelles | Inventaires, alertes, fournisseurs et recette concurrente |
| Académie | Catalogue, inscriptions, sessions, modules, leçons, évaluations administrées | Accès de l'apprenant, progression, passage des évaluations, attestations et espace formateur |
| Bibliothèque | Catalogue, collections, extraits et contrôle des droits de lecture; achats numériques fermés avec le checkout | Paiement réel, auteurs, tomes/coffrets, précommandes, avis et ventes physiques |
| Encyclopédie | Fiches, catégories, sources, contrôles de vérification et publication | Contenu documenté et validation par les personnes compétentes |
| CRM et assistance | Newsletter, FAQ, demandes privées, file e-mail, historique, consentements et préférences; souscriptions payantes fermées avec le checkout | Campagnes e-mail, relances de panier, fidélité, chat et intégrations externes |
| Administration | Utilisateurs, rôles, CMS, médias, boutique, santé, contact, événements et indicateurs | Permissions exhaustives, rapports complets, finance et recette transversale |

## 4. Schémas et migrations

- `pharmacie_verte.sql` fournit le schéma de base (70 tables observées par comptage des `CREATE TABLE`).
- `database/pharmacie_verte_complet.sql` ajoute au schéma de base les migrations 002 à 006 et contient 90 tables. Utiliser ce fichier comme un export d'installation combiné, pas comme un schéma à importer en plus du schéma de base.
- Les migrations 007 à 009 ajoutent l'idempotence des achats, des modules métier, ainsi que des champs d'identité et de reporting. Le schéma réellement appliqué n'a pas pu être interrogé dans l'environnement audité.
- La migration 012 ajoute la file, les journaux, les modèles, les préférences de communication et les jetons de désabonnement. Elle réutilise les tables newsletter, campagnes, paniers abandonnés, formations et inscriptions existantes.
- La migration 013 ajoute le compteur de tentatives du code OTP de récupération. Le client saisit le code sur six cases; sa validation ouvre directement une session client, sans modifier son mot de passe.
- Il n'existe pas de registre des migrations appliquées. Certaines migrations ne peuvent pas être rejouées telles quelles; ne pas les réexécuter avant d'avoir établi l'état de la base et sauvegardé les données.
- MySQL est configuré en UTC à l'ouverture de la connexion applicative. Vérifier ce comportement dans l'environnement ciblé.

## 5. Routes et interfaces externes

Les routes sont séparées entre public, client, administration et API. L'API actuellement exposée se limite au webhook de paiement, qui est lui aussi bloqué tant que `EtatCheckout::OUVERT` reste à `false`. Les appels de paiement, de livraison, SMS, WhatsApp Business et visioconférence ne possèdent pas encore d'adaptateurs fournisseur raccordés.

Les e-mails automatiques passent par PHPMailer et la file SQL. `cron/traiter_emails.php` les traite en CLI; les demandes de contact, la récupération du mot de passe, les événements de compte, les inscriptions gratuites et les rappels de formation sont raccordés à cette file. Les campagnes et relances appliquent les préférences enregistrées. Les liens nécessitent une URL publique `APP_URL` valide.

## 6. Sécurité en place et limites

Les fonctions présentes comprennent les mots de passe hachés, les requêtes PDO préparées, l'échappement HTML, les jetons CSRF, le renouvellement de session à la connexion, des contrôles de permission serveur, des vérifications d'uploads et la validation HMAC générique du webhook. La récupération du mot de passe stocke un hash de jeton à durée limitée, impose un usage unique et limite les demandes par compte.

Les réponses ajoutent les en-têtes `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy` et `Permissions-Policy`; HSTS est envoyé lorsque PHP détecte directement HTTPS. `SESSION_NAME` et `SESSION_LIFETIME` sont configurables. La terminaison TLS derrière un proxy doit être vérifiée pour que le cookie `Secure` et HSTS reflètent le protocole externe.

La vérification d'e-mail est raccordée avec un jeton hashé valable 24 heures et confirmation POST. La MFA reste à finaliser. Le webhook générique ne remplace pas la validation propre au prestataire retenu; le checkout reste fermé. Les en-têtes, les e-mails et les flux doivent encore être validés sur des serveurs MySQL, HTTP et SMTP accessibles.

## 7. Séquence de finalisation

1. Vérifier le schéma existant et les migrations réellement appliquées; corriger la procédure de migration avant tout changement de base.
2. Garder les parcours payants fermés jusqu'à la validation des règles de livraison et des intégrations réelles; réactiver ensuite le point de contrôle commun.
3. Finaliser les comptes, la MFA, les stocks, les parcours LMS et les attestations.
4. Raccorder bibliothèque, abonnements, remboursements, notifications et rapports aux paiements confirmés.
5. Recetter les permissions et les parcours MySQL, puis contrôler accessibilité, rendu responsive, sécurité et performances.
6. Préparer sauvegardes restaurables, supervision, configuration de production et retour arrière.

L'état détaillé et les dépendances externes figurent dans `docs/audit-finalisation.md`.
