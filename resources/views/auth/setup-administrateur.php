<?php

use App\Helpers\Html;
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Créer le premier administrateur | La Pharmacie Verte</title>
    <link rel="icon" type="image/svg+xml" href="<?= Html::echapper(Html::url('/assets/images/favicon.svg')) ?>">
    <link rel="stylesheet" href="<?= Html::echapper(Html::url('/assets/css/app.css')) ?>">
    <link rel="stylesheet" href="<?= Html::echapper(Html::url('/assets/css/boutique.css')) ?>">
    <link rel="stylesheet" href="<?= Html::echapper(Html::url('/assets/css/refonte-site.css')) ?>">
</head>
<body class="site-public">
    <main class="client-page section-pad" id="contenu">
        <div class="container">
            <section class="client-auth-card">
                <p class="eyebrow"><span class="eyebrow-line"></span> Configuration initiale sécurisée</p>
                <h1>Créer le premier administrateur</h1>
                <p>Cette page ne fonctionne qu’une seule fois, avant la création du premier compte super-administrateur.</p>
                <?php if ($erreur !== ''): ?><p class="client-form-error" role="alert"><?= Html::echapper($erreur) ?></p><?php endif; ?>
                <form action="<?= Html::echapper(Html::url('/configuration-admin')) ?>" method="post">
                    <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                    <label>Code de configuration
                        <input type="password" name="cle_configuration" autocomplete="off" required>
                    </label>
                    <label>Prénom
                        <input type="text" name="prenom" maxlength="100" autocomplete="given-name" required>
                    </label>
                    <label>Nom
                        <input type="text" name="nom" maxlength="100" autocomplete="family-name" required>
                    </label>
                    <label>Adresse e-mail
                        <input type="email" name="email" maxlength="150" autocomplete="email" required>
                    </label>
                    <label>Mot de passe (8 caractères minimum)
                        <input type="password" name="mot_de_passe" minlength="8" maxlength="200" autocomplete="new-password" required>
                    </label>
                    <label>Confirmer le mot de passe
                        <input type="password" name="confirmation_mot_de_passe" minlength="8" maxlength="200" autocomplete="new-password" required>
                    </label>
                    <button class="button button-dark" type="submit">Créer le compte administrateur</button>
                </form>
                <p class="client-auth-switch"><a href="<?= Html::echapper(Html::url('/')) ?>">Retour au site</a></p>
            </section>
        </div>
    </main>
</body>
</html>
