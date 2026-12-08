# Audit de conformité et plan de finalisation

## Mise à jour du 8 décembre 2026 — système d’e-mails

Depuis l’audit initial ci-dessous, PHPMailer a été ajouté avec Composer et le code d’une file d’e-mails, de ses journaux, modèles, préférences, consentements, campagnes et scripts CLI a été intégré. Les événements de compte, contact, formation gratuite, panier consenti, publication produit/formation et quelques transitions de commande alimentent cette file. L’interface d’administration expose les statistiques calculées depuis MySQL, l’historique, les modèles, les automatisations, les campagnes et l’état SMTP sans secret.

L’utilisateur a confirmé depuis WAMP `DB_OK pharmacie_verte` ainsi que la présence de `email_queue`, `email_logs`, `email_preferences` et `email_automations`. La migration 013 est ajoutée pour la réinitialisation par code OTP à 6 chiffres et doit encore être appliquée. La configuration SMTP Gmail est présente dans l’administration, mais l’envoi réel, les tâches planifiées, les DNS et les paiements doivent encore être recettés sur leurs environnements.

**Projet :** La Pharmacie Verte  
**Référence fonctionnelle :** `Cahier_des_charges_La_Pharmacie_Verte_Architecture.docx` et mission fournie dans `Pasted text.txt`  
**État observé le :** 6 décembre 2026  
**Conclusion :** le dépôt contient un socle applicatif conséquent, mais la plateforme n'est pas complète et ne peut pas être déclarée prête pour une mise en production commerciale.

## Portée et méthode

Les exigences des deux documents ont été traitées comme le périmètre fonctionnel du projet. Les formulations impératives qu'ils contiennent décrivent le travail attendu sur la plateforme; elles ne modifient pas les règles de sécurité, d'accès ou de protection des données de l'environnement de travail.

L'audit porte sur les routes, contrôleurs, services, dépôts, vues, scripts, dépendances, fichiers SQL et migrations présents dans le dépôt. Les déclarations README ont été comparées au code actuel. Les statuts ci-dessous distinguent une présence de code d'un parcours réellement validé avec une base de données et des intégrations.

La base MySQL locale n'a pas pu être jointe (`scripts/diagnostic-db.php` retourne `DB_ERROR`). Son schéma appliqué, ses données et l'état réel des migrations restent inconnus. Aucun secret du fichier `.env` n'est reproduit dans ce rapport.

## Résultats des vérifications locales

- `php tests/run.php` : réussi (« Tests ciblés réussis »), y compris les cas de demande, limitation, hachage, expiration, usage unique, journalisation de la réinitialisation, refus des créations de commandes/paiements et fermeture du checkout.
- Contrôle de syntaxe PHP : 144 fichiers contrôlés, aucune erreur.
- Contrôle des gestionnaires de routes : 144 routes déclarées; aucune classe ou méthode cible manquante détectée.
- `php scripts/verifier-routes.php` : les fichiers de routes se chargent. Ce script ne teste pas les réponses HTTP ni les traitements métier.
- `scripts/appliquer-migration.php` exige maintenant le nom de la migration et affiche ce nom dans son résultat; il ne suit toujours pas les migrations déjà appliquées.
- `php scripts/diagnostic-db.php` : échec de connexion; aucune recette MySQL ni HTTP de bout en bout n'est possible dans l'état actuel. Une fois connecté, il indique séparément la présence des éléments clés des migrations 007, 008 et 009.
- Syntaxe JavaScript : 13 fichiers applicatifs locaux contrôlés, aucune erreur.
- Le contrôle HTTP local des en-têtes a été bloqué par les permissions réseau du bac à sable; ils sont donc présents dans le code mais pas validés sur une réponse réelle.
- Aucune validation complète du rendu, de l'accessibilité, de la charge ou des navigateurs n'a été réalisée pendant cette passe.

Le jeu de tests existant est ciblé et ne constitue pas la recette demandée dans le cahier des charges. Il ne prouve pas les parcours complets d'inscription, de commande, de paiement, de stock, de LMS, de bibliothèque ou d'administration sur MySQL.

## Corrections réalisées pendant cette passe

- Le parcours de récupération envoie un code OTP à 6 chiffres, stocké sous forme de hash et valable 10 minutes. Après vérification, le client est connecté directement; son mot de passe n’est pas modifié. La connexion est journalisée et les pages OTP interdisent la mise en cache et l'envoi du référent. Le courriel dépend de `APP_URL` et du SMTP configuré.
- Lecture effective de `SESSION_NAME` et `SESSION_LIFETIME`, réponse avec des en-têtes de sécurité de base et connexion MySQL réglée en UTC pour garder cohérents les horodatages.
- Fermeture effective des parcours payants à la demande du responsable : checkout du panier fermé, achats de livres, inscriptions payantes aux formations/événements, souscriptions payantes, création de transaction et traitement des webhooks bloqués par le point de contrôle commun `EtatCheckout`. Les parcours gratuits restent ouverts.
- Préparation du provisionnement après paiement authentifié : droits de livres, inscriptions de formations et d'événements et abonnements liés sont mis à jour dans la transaction; ce code reste inatteignable tant que le checkout demeure fermé.
- Le lanceur de migration ne choisit plus 008 implicitement et affiche le fichier demandé. Il reste à ajouter un registre vérifiable après inspection d'une vraie base.
- Le README et la documentation d'architecture décrivent maintenant les modules observés et leurs limites au lieu de présenter plusieurs couches ou fonctions futures comme déjà livrées.

## Architecture et données

- Le projet est une application PHP 8.2 MVC utilisant PDO/MySQL. Les routes sont réparties entre site public, client, administration et webhook. Les fonctions métier se trouvent principalement dans les contrôleurs, services et repositories.
- Les répertoires `app/Models`, `app/Middleware` et `app/Validators` ne contiennent pas de fichiers dans l'état inspecté. `docs/ARCHITECTURE.md` décrit pourtant ces couches comme déjà présentes et attribue au système des fonctions telles que la MFA obligatoire et la vérification d'adresse e-mail; cette description dépasse l'implémentation.
- Le schéma de base `pharmacie_verte.sql` contient 70 tables. `database/pharmacie_verte_complet.sql` reprend ces tables et ajoute 20 tables des migrations 002 à 006. Les migrations 007 à 009 ajoutent ensuite des contraintes et des tables métier. Les deux exports SQL sont donc des points d'installation différents, pas des fichiers identiques.
- Aucun registre de migrations appliquées n'est fourni. Le script `scripts/appliquer-migration.php` choisit 008 par défaut et affiche toujours « Migration 008 », même lorsqu'un autre nom est transmis. La migration 009 utilise `ALTER TABLE ... ADD COLUMN` sans garde d'idempotence; la relancer après succès échouera.
- Aucun `composer.lock` n'est présent; `package-lock.json` est présent. Le README omet les migrations 008 et 009 dans sa procédure d'installation et décrit encore plusieurs fonctions LMS comme absentes alors que des routes et des écrans ont été ajoutés.
- Aucun environnement de production, pipeline de déploiement, procédure testée de sauvegarde/restauration, supervision ou plan de retour arrière n'est fourni dans le dépôt.

## Tableau de conformité fonctionnelle

| Module | Fonctionnalité | État actuel | Travail nécessaire | Priorité |
|---|---|---|---|---|
| Site public et CMS | Accueil, présentation, navigation, pied de page et contenus administrables | Partiel : routes, vues et administration présentes; le contenu métier publié dépend de la pharmacie | Charger et valider les contenus réels; vérifier tous les parcours et écrans mobiles | P2 |
| Identité et comptes | Inscription, connexion, déconnexion, profil et sessions | Partiel : code présent; pas de recette MySQL locale | Tester les comptes et permissions sur une base représentative; ajouter les flux de compte manquants | P1 |
| Identité et comptes | Vérification d'e-mail, récupération/réinitialisation de mot de passe, MFA administrateur | Vérification d'e-mail et récupération avec jetons temporaires et hashés; MFA non raccordée | Recetter l’envoi et les jetons sur MySQL/SMTP; ajouter la MFA administrateur | P1 |
| Boutique | Catégories, catalogue, recherche, filtres, détail, administration et images | Partiel : fonctions de catalogue et CRUD présentes; fournisseurs, avis, variantes, recommandations et données réelles non validés | Compléter les attributs et règles métier demandés; tester les cas réels | P2 |
| Panier | Panier invité et connecté, ajout, modification et suppression | Présent dans le code; non validé sur MySQL | Tester concurrence, fusion du panier invité, quantités et stock | P1 |
| Commandes et livraison | Création de commande, adresses, livraison, suivi, annulation et retours | Checkout fermé à la fois dans la route et les services; aucun nouvel ordre n'est créé. Tarifs, transporteur, cycle d'expédition, retours et remboursements ne sont pas intégrés | Garder fermé jusqu'à validation des règles et intégrations; ensuite tester le cycle complet | P0 |
| Paiements | Webhook signé, contrôle de montant/devise et idempotence | Fondations génériques présentes, mais création de transaction et traitement webhook refusés tant que `EtatCheckout` reste fermé; une confirmation future provisionnera droits de livres, inscriptions de cours/événement et abonnements dans la même transaction; aucun prestataire ni compte marchand | Choisir un prestataire, intégrer son API et sa signature officielle, puis tester succès, refus, annulation et répétition sur MySQL | P0 |
| Stocks et logistique | Lots, péremption, mouvements, réservations et vérification de disponibilité | Partiel : lots et réservations existent; inventaires opérationnels, alertes, fournisseurs et expéditions restent incomplets | Compléter l'administration et les alertes; tester les réservations concurrentes et la péremption | P1 |
| Académie/LMS | Catalogue public, inscriptions, sessions, modules, leçons et évaluations administrées | Partiel : code de gestion et d'inscription présent; aucun parcours d'apprenant pour suivre les leçons ou passer les évaluations | Construire l'accès pédagogique, les prérequis, les résultats, la progression et l'espace formateur | P1 |
| Académie/LMS | Attestations PDF, QR et vérification publique | Absent côté génération et vérification; une table et une lecture de données existent | Définir les critères de réussite, émettre un document vérifiable et respecter les habilitations réelles | P1 |
| Bibliothèque | Catalogue, fiches, collections et extraits | Partiel : catalogue, fiches, extraits et association éditoriale à une collection présents | Compléter auteurs, tomes/coffrets, précommandes, packs, livres physiques et avis | P2 |
| Bibliothèque | Achat, paiement et droits de lecture/téléchargement | Catalogue et accès privé contrôlé présents; achats nouveaux fermés dans l'interface et le service; aucun paiement réel n'est disponible | Raccorder le paiement et attribuer les droits uniquement après confirmation serveur; tester expiration et téléchargement | P0 |
| Encyclopédie des plantes | Fiches, catégories, références, vérification et publication | Partiel : structures, interface publique et administration dédiées présentes; aucun contenu réel validé | Faire valider les informations, sources, précautions et produits associés par les personnes compétentes | P1 |
| Blog et conseils | Actualités et articles de santé administrables et consultables | Partiel : actualités publiques et articles de santé séparés existent; favoris, médias audio/vidéo, abonnements et partage avancé ne sont pas établis | Compléter les formats éditoriaux et les options de lecture prévues | P2 |
| Espace client | Commandes, livres, formations, attestations, abonnement, réclamations et fidélité | Historique présent et préférences e-mail par catégorie ajoutées; adresses, factures téléchargeables, favoris et recette des droits restent incomplets | Unifier le compte et valider les droits propres à chaque utilisateur | P1 |
| Abonnements et fidélité | Formules administrables, demande d'abonnement en attente, coupons partiels | Souscriptions payantes fermées dans l'interface et le service; les abonnements existants ne sont pas activés par un paiement simulé | Relier l'activation au paiement confirmé; définir l'attribution et l'utilisation des points, avantages et coupons | P1 |
| CRM et marketing | Newsletter, campagnes, segmentation, relances, parrainage, consentements | Newsletter existante; file de campagnes e-mail, préférences et désabonnement reliés; segmentation avancée, parrainage et canaux externes absents | Recetter le consentement et le Cron; compléter les segments et autres canaux si nécessaires | P2 |
| Communauté et assistance | Contact, FAQ et traitement administratif des demandes | Partiel : formulaire et back-office présents; pas d'espace communautaire ni d'assistant conversationnel | Ajouter les fonctions retenues et le transfert humain; toute assistance automatisée doit exclure le diagnostic médical | P2 |
| Événements et témoignages | Pages, inscriptions et gestion éditoriale | Pages et gestion éditoriale disponibles; inscriptions payantes fermées au serveur, inscriptions gratuites disponibles; recette et présence non vérifiées | Compléter le suivi des places, paiements, présence, annulations et associations aux contenus | P2 |
| Administration | Utilisateurs, rôles, contenus, médias, boutique, santé, support et LMS | Partiel à avancé : nombreuses interfaces et contrôles serveur; couverture incomplète et non recette sur MySQL | Vérifier les permissions de chaque action; finaliser les écrans restants et états d'erreur | P1 |
| Tableau de bord et rapports | Indicateurs dynamiques, filtres et export CSV | Partiel : tableau de bord et export présents; marges, trésorerie, rapprochement, rapports complets et exports PDF/XLSX absents ou incomplets | Couvrir les indicateurs avec des données fiables et documenter les limites de mesure | P2 |
| Finance et comptabilité | Facture après paiement, remises, avoirs, remboursements, taxes et commissions | Partiel : une création de facture existe; émission PDF, taxes, avoirs, remboursements et rapprochements ne sont pas intégrés au cycle complet | Définir les règles comptables ivoiriennes avec le responsable compétent et les implémenter après validation | P1 |
| API et intégrations | Webhook de paiement et e-mails automatisés | File PHPMailer et script CLI ajoutés; aucun fournisseur de paiement, SMS, WhatsApp, livraison ou visioconférence n'est configuré | Recetter SMTP et les tâches CLI; documenter les contrats et intégrer les fournisseurs retenus | P0 |
| Interface et animations | Styles responsive, Bootstrap, GSAP, Three.js et réduction du mouvement | Présent en partie : dépendances et scènes locales repérées; inspection visuelle de toutes les pages non réalisée | Vérifier chaque gabarit aux tailles mobiles et desktop; retirer ou simplifier les animations qui gênent l'usage | P2 |
| Accessibilité et performance | Clavier, contrastes, alternatives, chargement, LCP et WCAG 2.2 AA | Non validé : le code contient des éléments accessibles, mais aucun audit complet ni mesure de performance n'a été réalisé | Effectuer un audit clavier/lecteur d'écran et mesurer les parcours sur appareils réels | P2 |
| Sécurité | CSRF, requêtes préparées, échappement, hachage, permissions et uploads | Fondations présentes; le nom/délai de session utilisent maintenant la configuration, et des en-têtes de sécurité sont ajoutés; MFA, durcissement de production, limitation globale et validation HTTP restent incomplets | Auditer toutes les mutations et tous les accès; vérifier les en-têtes sur un serveur accessible et appliquer une configuration de production testée | P0 |
| Juridique et confidentialité | Mentions, CGV/CGU, confidentialité, livraison, remboursements et consentement | Partiel : routes et gabarit légal existent, mais les textes peuvent être non publiés et aucune validation juridique n'est fournie | Faire approuver les textes, la conservation des données, les consentements et les autorisations de vente | P0 |
| Base de données et migrations | Modèle couvrant les modules et migrations incrémentales | Partiel : schémas et migrations fournis; état réellement appliqué inconnu, aucun registre, installation incomplète dans le README | Corriger le lanceur, tracer les versions et définir un chemin d'installation/reprise vérifiable sans écraser les données | P0 |
| Déploiement et maintenance | Développement, recette, production, sauvegardes, supervision et restauration | Absent ou non documenté dans le dépôt | Préparer les environnements, sauvegardes chiffrées, restauration testée, alertes, journalisation et retour arrière | P0 |

## Plan d'intervention

### Phase 1 — Audit et documentation

1. Garder ce tableau comme référence de statut et remplacer les anciennes affirmations du README et du dossier d'architecture qui ne correspondent plus au code.
2. Confirmer le schéma appliqué dès qu'une base de développement accessible est fournie; ne pas appliquer de migration à l'aveugle.
3. Compléter les parcours manquants et les critères d'acceptation avant de déclarer un module conforme.

### Phase 2 — Fondations et risques P0

1. Rendre l'installation des migrations explicite, traçable et sûre face aux exécutions répétées; documenter les prérequis pour les installations neuves et existantes.
2. Garder les paiements, commandes payables, inscriptions et souscriptions commerciales fermés tant que prestataire, livraison et confirmation serveur ne sont pas opérationnels.
3. Mettre en place la configuration de production, HTTPS, journaux, sauvegardes/restauration et supervision.
4. Publier les textes juridiques et obtenir les validations réglementaires avant toute vente ou allégation de santé.

### Phase 3 — Comptes, commerce et stock

1. La réinitialisation du mot de passe est raccordée dans le code; vérifier son envoi SMTP en recette, puis construire la vérification d'e-mail et la MFA administrateur avec des jetons temporaires et à usage unique.
2. Compléter le cycle commande, paiement, facture, livraison, retour et remboursement; tester répétition de webhooks et concurrence sur le stock.
3. Ajouter inventaire, alertes de péremption et réconciliation des mouvements.

### Phase 4 — LMS, bibliothèque et relation client

1. Développer les parcours apprenant et formateur, progression, évaluations, attestations et vérification publique.
2. Compléter les produits éditoriaux de la bibliothèque et accorder les droits numériques uniquement après confirmation vérifiée.
3. Finir les abonnements, fidélité, préférences, campagnes et rapports à partir d'événements métier persistés.

### Phase 5 — Qualité de livraison

1. Ajouter des tests de service et d'intégration avec une base jetable, puis des tests de parcours sur MySQL avec données fictives isolées.
2. Recetter les actions, permissions, erreurs, responsive, clavier, réduction du mouvement, formulaires et téléversements.
3. Mesurer les performances, vérifier les en-têtes et produire le tableau final « développée / connectée / testée / statut » demandé.

## Dépendances de mise en œuvre

Les décisions et accès suivants sont externes au dépôt. Ils ne doivent pas être simulés ni codés comme s'ils étaient déjà disponibles :

- prestataire de paiement choisi, compte marchand/sandbox, secrets et contrat de webhook;
- zones, tarifs, délais, transporteur et règles d'annulation/remboursement;
- configuration SMTP et expéditeur officiel;
- catalogue, prix, stocks et coordonnées réellement validés;
- contenus botaniques, références scientifiques, textes juridiques et autorisations réglementaires;
- règles de taxes, commissions, coûts produits, marges, fidélité et remboursements;
- signature autorisée et critères de réussite des attestations;
- paramètres de production, compte MySQL à privilèges minimaux, hébergement, sauvegardes et supervision.

## Critère de statut

Une route ou un écran ne suffit pas à marquer une fonction comme terminée. Le statut « terminée » exige un traitement serveur, des contrôles d'accès, une persistance correcte, les interactions métier prévues et une recette adaptée. Les fonctions dépendant d'un fournisseur ou de contenus non fournis restent explicitement bloquées tant que ces éléments ne sont pas disponibles.

## Tableau de recette à date

| Fonctionnalité | Développée | Connectée | Testée | Statut |
|---|---|---|---|---|
| Récupération de mot de passe | Oui | Oui, au compte et au transport SMTP existant | Tests SQLite ciblés réussis; SMTP/MySQL non vérifiés | Partielle, attente de configuration et recette SMTP |
| Sessions et en-têtes de sécurité | Oui | Oui, au démarrage HTTP | Syntaxe vérifiée; requête HTTP bloquée par le bac à sable | Partielle, attente de recette sur serveur |
| Catalogue, panier et stock | Partiellement | Les services et tables sont raccordés dans le code | Tests ciblés seulement; MySQL indisponible | Non validé de bout en bout |
| Commande, paiement et livraison | Fondations seulement; parcours payants fermés comme demandé | Pas de connecteur de paiement/livraison opérationnel | Tests vérifient le CTA inactif et le refus des services commande/paiement; aucune recette MySQL ni paiement réel | Bloquée par choix des prestataires et intégrations externes |
| LMS et attestations | Gestion éditoriale et inscriptions présentes; progression et attestations incomplètes | Partielle | Pas de recette apprenant sur MySQL | Incomplète |
| Bibliothèque numérique | Catalogue, fichiers privés et contrôle de droits présents | Les nouveaux achats sont bloqués jusqu'à l'ouverture validée du checkout | Pas de paiement réel ni de recette MySQL | Incomplète |
| Encyclopédie et contenus santé | Administration et validation éditoriale présentes | Les pages lisent les contenus publiés | Pas de jeu de contenu validé fourni | Incomplète, attente de validation éditoriale |
| Déploiement et continuité | Non | Non | Sauvegarde/restauration non testées | À réaliser avant la production |
