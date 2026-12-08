<?php

use App\Helpers\Html;
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#edf1e8">
    <title>Administration · Connexion | La Pharmacie Verte</title>
    <link rel="icon" type="image/svg+xml" href="<?= Html::echapper(Html::url('/assets/images/favicon.svg')) ?>">
    <link rel="stylesheet" href="<?= Html::echapper(Html::url('/assets/css/app.css')) ?>">
    <link rel="stylesheet" href="<?= Html::echapper(Html::url('/assets/css/admin-auth.css')) ?>">
    <link rel="stylesheet" href="<?= Html::echapper(Html::url('/assets/css/refonte-admin.css')) ?>">
</head>
<body class="admin-auth-page">
    <div class="admin-auth-scene" data-admin-auth-scene aria-hidden="true">
        <canvas data-admin-auth-canvas></canvas>
        <div class="admin-auth-scene-fallback"></div>
    </div>
    <main class="admin-auth-frame">
        <section class="admin-auth-intro" aria-label="La Pharmacie Verte">
            <a class="admin-auth-brand" href="<?= Html::echapper(Html::url('/')) ?>">
                <img src="<?= Html::echapper(Html::url('/assets/images/logo-pharmacie-verte.png')) ?>" alt="">
                <span><strong>La Pharmacie Verte</strong><small>Nature, savoirs et bien-être</small></span>
            </a>
            <div class="admin-auth-intro-copy">
                <p class="admin-auth-kicker"><span></span> Espace sécurisé</p>
                <p class="admin-auth-manifesto">Cultiver le soin.<br><em>Faire grandir l’essentiel.</em></p>
                <p class="admin-auth-intro-note">Un espace dédié à l’équipe qui fait vivre la Pharmacie Verte.</p>
            </div>
            <p class="admin-auth-footnote">Administration · Accès réservé aux comptes autorisés</p>
        </section>

        <section class="admin-auth-panel" aria-labelledby="admin-auth-title">
            <div class="admin-auth-panel-heading">
                <p class="admin-auth-kicker"><span></span> Bienvenue</p>
                <h1 id="admin-auth-title">Administration</h1>
                <p>Connectez-vous avec votre compte administrateur pour continuer.</p>
            </div>
            <?php if ($erreurFormulaire !== ''): ?>
                <p class="admin-auth-error" role="alert"><?= Html::echapper($erreurFormulaire) ?></p>
            <?php endif; ?>
            <form class="admin-auth-form" action="<?= Html::echapper(Html::url('/admin/connexion')) ?>" method="post">
                <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                <label for="admin-auth-email">Adresse e-mail</label>
                <input id="admin-auth-email" type="email" name="email" maxlength="150" autocomplete="username" placeholder="nom@exemple.com" required>

                <div class="admin-auth-password-heading">
                    <label for="admin-auth-password">Mot de passe</label>
                    <a href="<?= Html::echapper(Html::url('/client/mot-de-passe-oublie')) ?>">Mot de passe oublié ?</a>
                </div>
                <div class="admin-auth-password-field">
                    <input id="admin-auth-password" type="password" name="mot_de_passe" maxlength="200" autocomplete="current-password" required>
                    <button class="admin-auth-password-toggle" type="button" data-password-toggle aria-label="Afficher le mot de passe" aria-pressed="false" hidden>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.4-6.2 9.5-6.2 9.5 6.2 9.5 6.2-3.4 6.2-9.5 6.2S2.5 12 2.5 12Z"></path><circle cx="12" cy="12" r="2.8"></circle></svg>
                    </button>
                </div>
                <button class="admin-auth-submit" type="submit">
                    <span>Se connecter</span><span class="admin-auth-submit-arrow" aria-hidden="true">→</span>
                </button>
            </form>
            <p class="admin-auth-help">Besoin d’aide ? <a href="<?= Html::echapper(Html::url('/contact')) ?>">Contacter l’assistance</a></p>
        </section>
    </main>
    <script src="<?= Html::echapper(Html::url('/assets/js/vendor/gsap.min.js')) ?>" defer></script>
    <script type="module" src="<?= Html::echapper(Html::url('/assets/js/admin-auth.js')) ?>"></script>
</body>
</html>
