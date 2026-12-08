# E-mails automatiques

## Installation

1. Installer les dépendances avec `composer install`. PHPMailer est déclaré dans `composer.json` et verrouillé dans `composer.lock`.
2. Faire une sauvegarde de la base. Appliquer les migrations requises dans l’ordre; appliquer aussi `015_planification_notifications_publication.sql` pour ajouter les champs de programmation des annonces produit/formation et imposer l’envoi immédiat des e-mails transactionnels. La migration 013 ajoute le compteur d’essais des codes OTP. Ne pas rejouer une migration à l’aveugle sur une base existante : le projet ne possède pas encore de registre des migrations.
3. Renseigner les variables `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`, `MAIL_FROM_ADDRESS` et `MAIL_FROM_NAME` dans `.env`. Utiliser un secret SMTP ou un mot de passe d’application. Ne jamais copier le secret dans un dépôt, une capture d’écran ou un journal.
4. Définir `APP_URL` avec l’URL publique complète de l’application, y compris son éventuel chemin WAMP, par exemple `https://exemple.tld` ou `http://localhost/pharmacie-verte`.
5. Dans l’administration, ouvrir **Gestion des e-mails → Configuration SMTP**, puis envoyer un courriel de test. Le résultat confirme l’acceptation par le serveur SMTP; il ne prouve pas la livraison en boîte de réception.

Les identifiants SMTP sont lus dans l’environnement du serveur. L’interface ne les affiche pas. Le domaine expéditeur doit publier les enregistrements SPF et DKIM recommandés par le fournisseur; publier également une politique DMARC adaptée.

## Éléments de données

La migration `012_systeme_emails.sql` crée les structures utilisées par le module :

- `email_queue` conserve le destinataire, le modèle, les données, la clé d’idempotence, l’horaire, le verrou et les tentatives; elle est aussi reliée aux campagnes existantes.
- `email_logs` ajoute une entrée à la mise en file et à chaque tentative. Le statut `smtp_accepted` signifie que le serveur SMTP a accepté le message, pas qu’il l’a livré.
- `email_templates` garde les sujets et contenus personnalisés en texte simple. Les modèles de base sont dans `resources/emails/`; les variables dynamiques sont échappées avant le rendu HTML.
- `email_automations` active ou désactive les événements et règle leur délai.
- `email_preferences` garde le choix par catégorie. Les valeurs commerciales sont désactivées par défaut.
- `email_consentements` conserve l’historique horodaté du consentement ou du retrait, avec la source et la version du texte.
- `email_unsubscribe_tokens` ne conserve que le hash d’un jeton de désabonnement temporaire.
- La migration 013 ajoute `tentatives` à `jetons_reinitialisation` afin de bloquer un code après cinq essais incorrects.

Le module réutilise `newsletter`, `campagnes_marketing`, `paniers_abandonnes`, `inscriptions_formations` et `sessions_formation`. Le formulaire newsletter actuel n’utilise pas de confirmation par e-mail : une inscription enregistrée avec le statut `actif` est immédiatement éligible. La table conserve les dates d’inscription et de désabonnement; le désabonnement sécurisé s’appuie sur les jetons hashés et la préférence e-mail. Une nouvelle inscription explicite réactive la préférence et enregistre le consentement.

## Flux reliés

- À la création d’un compte, la file reçoit un message de bienvenue et un lien de vérification valable 24 heures. La vérification se confirme par POST avec CSRF; un jeton hashé à usage unique est stocké dans le compte.
- La récupération de compte met en file un code OTP à 6 chiffres, valable 10 minutes et stocké sous forme de hash, puis traite immédiatement ce message pour ne pas attendre le prochain cron. Le client saisit le code dans six cases; sa validation le connecte directement à son espace sans modifier son mot de passe. Le code est bloqué après cinq essais incorrects. Les autres e-mails restent traités par la tâche cron.
- Une modification des informations du profil déclenche un avis au titulaire du compte.
- Le formulaire de contact met en file l’accusé de réception au client et l’avis à l’équipe. Une réponse administrative est ajoutée à la même file.
- Les inscriptions gratuites aux formations reçoivent une confirmation. Les rappels s’appuient sur la date de session en base : 7 jours, 3 jours, 24 heures et le jour même.
- Un produit est annoncé une seule fois aux abonnés actifs à la newsletter lorsqu’il est publié et disponible à la vente. Les produits physiques sans stock et les brouillons ne déclenchent rien; la mise en stock d’un produit déjà publié déclenche l’annonce lorsqu’il devient disponible. Les modifications ordinaires ne relancent pas l’annonce. Les e-mails sont mis en file, puis envoyés par le worker cron configuré.
- À la publication d’un produit ou d’une formation, l’annonce marketing peut être programmée à une date/heure UTC choisie dans son formulaire d’administration. Sans date choisie, le délai de l’automatisation s’applique. Modifier la date d’un message encore en attente le reprogramme; un e-mail déjà envoyé n’est pas renvoyé.
- La photo du nouveau produit est intégrée au message par un identifiant CID et n’a donc pas besoin d’être téléchargée depuis `localhost`. `APP_URL` doit malgré tout être une adresse publique accessible pour que les liens vers le produit et la boutique fonctionnent chez les abonnés.
- Une formation nouvellement publiée peut être annoncée aux personnes qui ont activé cette catégorie.
- Une commande passe en préparation ou est annulée uniquement à travers les transitions autorisées par le code existant; ces changements sont notifiés. Le code de confirmation de paiement est relié au traitement webhook vérifié du projet, mais reste inaccessible tant que `EtatCheckout::OUVERT` est faux.
- Les campagnes ciblent uniquement les préférences actives; la catégorie `newsletter` peut aussi utiliser les abonnements actifs déjà enregistrés. Chaque campagne commerciale reçoit un lien de désabonnement avec une page de confirmation.
- Les paniers anonymes ne sont jamais relancés. Le panier doit appartenir à un compte actif, avoir au moins un article et une préférence active `promotions`. Le premier rappel part après une heure d’inactivité; les suivants sont espacés de 24 et 72 heures. La consultation ou modification du panier annule la séquence en cours.

La fermeture actuelle du checkout, l’absence de fournisseur de paiement et l’absence de transporteur réel empêchent d’activer les avis de paiement, les relances de paiement et les notifications d’expédition/livraison. Aucun e-mail ne doit déclarer un paiement confirmé à partir d’une page de retour navigateur.

## Traitement planifié

Les scripts ne sont exécutables qu’en CLI. Depuis la racine du projet, les lancer à la main pour traiter les e-mails ou les automations :

```powershell
php cron/traiter_emails.php --limit=100
php cron/traiter_notifications_nouveaux_produits.php --limit=100
php cron/relances_clients.php
```

`traiter_emails.php` réserve une tâche à la fois avec un verrou en base, fait l’envoi PHPMailer hors de la requête client, journalise le résultat et retente les erreurs avec des délais progressifs. Les tâches interrompues sont récupérées après 20 minutes. La clé d’idempotence empêche de créer deux fois le même message métier.

`traiter_notifications_nouveaux_produits.php` ne traite que les messages en attente de catégorie `newsletter` utilisant le modèle `nouveau_produit`. Utiliser ce script si l’on veut activer uniquement l’envoi des annonces de nouveaux produits sans traiter les autres e-mails en attente.

Sur un hébergement Linux/cPanel, programmer les deux commandes toutes les cinq minutes avec le chemin absolu du PHP CLI et du projet :

```cron
*/5 * * * * /usr/bin/php /chemin/du/projet/cron/traiter_emails.php --limit=100 >> /chemin/du/projet/storage/logs/cron-emails.log 2>&1
*/5 * * * * /usr/bin/php /chemin/du/projet/cron/relances_clients.php >> /chemin/du/projet/storage/logs/cron-relances.log 2>&1
```

Créer les dossiers de journaux avec des droits limités si nécessaire. En environnement WAMP, créer deux tâches du Planificateur de tâches Windows qui exécutent `php.exe` toutes les cinq minutes :

1. `cron\traiter_emails.php --limit=100` traite les messages prêts dans toutes les catégories.
2. `cron\relances_clients.php` déclenche les campagnes arrivées à leur date de programmation ainsi que les automatisations clients.

Le PHP CLI doit charger les mêmes extensions PDO/MySQL et le même `.env`. Avec une tâche configurée pour s’exécuter uniquement quand l’utilisateur est connecté, la session Windows doit rester ouverte. Garder `cron/` hors de la racine publique de production. Le garde `PHP_SAPI === 'cli'` refuse aussi l’exécution HTTP.

Dans **Gestion des e-mails → Campagnes d’information**, choisir une date et une heure UTC pour programmer une campagne; le traitement périodique la met en file à l’échéance, puis le worker l’envoie lors de son passage. Les délais des e-mails automatiques liés à un événement se règlent dans **Automatisations**.

## Administration et limites de statut

`/admin/emails` affiche les agrégats MySQL, les volumes journaliers, les statuts et catégories. `/admin/emails/historique` filtre les tentatives. `/admin/emails/modeles` permet d’éditer le sujet, le texte, l’activation et une prévisualisation HTML échappée. `/admin/emails/automatisations` règle l’état et le délai. `/admin/emails/campagnes` crée, programme ou annule une campagne. La configuration SMTP est affichée sans secret.

Les états affichés distinguent la file, le traitement, l’acceptation SMTP, l’échec et l’annulation. Aucun pixel d’ouverture ni accusé de livraison n’est activé; la livraison n’est donc jamais déduite d’une réponse SMTP.

## Vérifications disponibles

`php tests/run.php` couvre les tests ciblés du projet, notamment la récupération du mot de passe par OTP et les garde-fous du checkout. `php scripts/verifier-routes.php` vérifie la présence des gestionnaires de route. Ces contrôles ne remplacent pas une recette HTTP/MySQL, un test réel du fournisseur SMTP, un paiement sandbox ni une vérification DNS.
