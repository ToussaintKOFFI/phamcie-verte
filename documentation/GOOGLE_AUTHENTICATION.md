# Connexion Google

Cette intégration utilise OAuth 2.0 et OpenID Connect pour la connexion et l’inscription des clients. La connexion locale par adresse e-mail et mot de passe ainsi que la connexion par code OTP restent disponibles.

## 1. Installer les dépendances

Depuis le dossier du projet, lancer Composer une fois :

```powershell
cd C:\wamp64\www\phamacie-verte
C:\composer\composer.bat install
```

La bibliothèque `google/apiclient` doit apparaître dans `composer.json` et `composer.lock`.

## 2. Appliquer la migration

Dans la console MySQL, sélectionner la base puis exécuter la migration :

```sql
USE pharmacie_verte;
SOURCE C:/wamp64/www/phamacie-verte/database/migrations/014_authentification_google.sql;
```

La migration ajoute les marqueurs de méthode de connexion et la table `oauth_accounts`. Elle doit être exécutée une seule fois, après les migrations 012 et 013. Vérifier ensuite dans PowerShell :

```powershell
php scripts/diagnostic-db.php
```

Le résultat doit inclure `MIGRATION_014_GOOGLE OK`.

## 3. Créer les identifiants Google

Dans Google Cloud Console :

1. Choisir ou créer un projet et configurer l’écran de consentement OAuth.
2. En mode test, ajouter les adresses Google qui vont essayer la connexion.
3. Créer un identifiant OAuth de type **Application Web**.
4. Pour WAMP avec le chemin du projet `/phamacie-verte`, ajouter l’origine autorisée `http://localhost` et l’URI de redirection autorisée exacte :

   ```text
   http://localhost/phamacie-verte/auth/google/callback
   ```

Si le site utilise un autre nom d’hôte, un port ou un chemin, remplacer cette URI par l’adresse de callback réelle. Le schéma (`http`/`https`), le port et le chemin doivent correspondre exactement à `GOOGLE_REDIRECT_URI`.

5. Copier le client ID et le client secret dans le fichier `.env` local du projet :

   ```dotenv
   APP_URL=http://localhost/phamacie-verte
   GOOGLE_CLIENT_ID=client-id-fourni-par-google.apps.googleusercontent.com
   GOOGLE_CLIENT_SECRET=secret-fourni-par-google
   GOOGLE_REDIRECT_URI=http://localhost/phamacie-verte/auth/google/callback
   ```

Ne pas publier le secret et ne pas le placer dans `.env.example`. `.env` est ignoré par Git. En production, utiliser HTTPS et déclarer l’URI HTTPS correspondante dans Google Cloud.

Le client Google utilise le bundle d’autorités de certification fourni dans `config/google-ca-bundle.pem` lorsque PHP ne définit ni `curl.cainfo` ni `openssl.cafile`. La vérification TLS reste activée. Une installation peut choisir un autre bundle en définissant `GOOGLE_CA_BUNDLE` dans `.env`.

## 4. Parcours utilisateur

- Les boutons Google sont visibles sur les pages de connexion et d’inscription lorsque la bibliothèque et les deux identifiants sont configurés.
- Un nouveau compte n’est créé que si Google a confirmé une adresse e-mail vérifiée. Il reçoit le rôle `client`, l’adresse locale est marquée vérifiée et seul l’e-mail de bienvenue est mis en file.
- Une connexion Google existante est retrouvée par son identifiant stable `sub`, jamais par le nom ou la photo.
- Si l’adresse Google correspond à un compte local qui n’a pas encore de liaison Google, aucun compte n’est fusionné automatiquement. Le client doit se connecter normalement puis choisir **Mes connexions → Associer Google**.
- Dans **Mes connexions**, le client voit l’adresse Google liée et la date d’association. Une dissociation exige une autre méthode de connexion active, ici un mot de passe local déjà configuré. Un compte créé uniquement avec Google conserve Google comme méthode de connexion tant qu’il n’en configure pas une autre.
- La connexion Google ne donne jamais de rôle administrateur.

Le serveur ne conserve pas les jetons Google. Il valide la signature, l’émetteur, l’audience, l’expiration, le nonce et l’adresse e-mail avant d’utiliser les informations du profil. La photo vient du jeton OpenID ou du point d’accès `userinfo` et n’est affichée que depuis `googleusercontent.com` en HTTPS. La connexion demande uniquement les autorisations de base `openid`, `email` et `profile`. Le numéro de téléphone n’est pas demandé à Google ; le client peut le saisir ou le modifier dans son profil.

Google ne communique jamais le mot de passe du compte. Un client se connecte avec le bouton Google ; un mot de passe propre au site doit être défini séparément et ne peut pas être importé depuis Google.

## 5. Vérification

Après la configuration Google et la migration, ouvrir `/client/connexion` et `/client/inscription`, puis tester :

1. la création d’un nouveau compte avec Google ;
2. la connexion suivante avec ce même compte Google ;
3. une adresse Google égale à celle d’un compte local non lié (aucune fusion automatique) ;
4. la liaison depuis un compte local connecté ;
5. le refus de dissocier Google si c’est la seule méthode de connexion ;
6. la dissociation d’un compte qui a un mot de passe local.

Les tests locaux valident aussi le rejet des claims d’identité mal adressés, expirés, avec un nonce incorrect ou une adresse non vérifiée. Ils ne remplacent pas un essai réel avec le client ID, le secret, l’écran de consentement et un compte Google autorisé.
