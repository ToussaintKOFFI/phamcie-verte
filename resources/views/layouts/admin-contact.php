<?php

use App\Helpers\Html;

$logoAdministration = '/assets/images/logo-pharmacie-verte.png';
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Administration contact | La Pharmacie Verte</title>
    <link rel="icon" type="image/svg+xml" href="<?= Html::echapper(Html::url('/assets/images/favicon.svg')) ?>">
    <link rel="stylesheet" href="<?= Html::echapper(Html::url('/assets/css/app.css')) ?>">
    <link rel="stylesheet" href="<?= Html::echapper(Html::url('/assets/css/admin.css')) ?>">
    <link rel="stylesheet" href="<?= Html::echapper(Html::url('/assets/css/admin-contact.css')) ?>">
    <link rel="stylesheet" href="<?= Html::echapper(Html::url('/assets/css/refonte-admin.css')) ?>">
    <link rel="stylesheet" href="<?= Html::echapper(Html::url('/assets/css/admin-modules.css')) ?>">
</head>
<body class="admin-body admin-legacy-shell">
    <header class="admin-header">
        <a href="<?= Html::echapper(Html::url('/admin/contact')) ?>" class="admin-brand">
            <img src="<?= Html::echapper(Html::url($logoAdministration)) ?>" alt="Pharmacie Verte">
            <span>Administration contact</span>
        </a>
        <nav aria-label="Administration contact et assistance">
            <a href="<?= Html::echapper(Html::url('/admin/contact')) ?>">Demandes</a>
            <a href="<?= Html::echapper(Html::url('/admin/contact/faq')) ?>">FAQ</a>
            <a href="<?= Html::echapper(Html::url('/admin/contact/coordonnees')) ?>">Coordonnées publiques</a>
            <a href="<?= Html::echapper(Html::url('/contact')) ?>">Voir la page publique</a>
            <a href="<?= Html::echapper(Html::url('/admin')) ?>">Administration principale</a>
        </nav>
    </header>
    <main class="admin-main">
        <?php if (!empty($messageAdmin)): ?><p class="admin-message" role="status"><?= Html::echapper($messageAdmin) ?></p><?php endif; ?>
        <?= $contenu ?>
    </main>
</body>
</html>
