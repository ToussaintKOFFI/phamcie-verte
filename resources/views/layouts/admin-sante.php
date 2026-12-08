<?php

use App\Helpers\Html;

$logoAdministration = '/assets/images/logo-pharmacie-verte.png';
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Administration santé naturelle | La Pharmacie Verte</title>
    <link rel="icon" type="image/svg+xml" href="<?= Html::echapper(Html::url('/assets/images/favicon.svg')) ?>">
    <link rel="stylesheet" href="<?= Html::echapper(Html::url('/assets/css/app.css')) ?>">
    <link rel="stylesheet" href="<?= Html::echapper(Html::url('/assets/css/admin.css')) ?>">
    <link rel="stylesheet" href="<?= Html::echapper(Html::url('/assets/css/admin-sante.css')) ?>">
    <link rel="stylesheet" href="<?= Html::echapper(Html::url('/assets/css/refonte-admin.css')) ?>">
    <link rel="stylesheet" href="<?= Html::echapper(Html::url('/assets/css/admin-modules.css')) ?>">
</head>
<body class="admin-body admin-legacy-shell">
    <header class="admin-header">
        <a href="<?= Html::echapper(Html::url('/admin/sante')) ?>" class="admin-brand">
            <img src="<?= Html::echapper(Html::url($logoAdministration)) ?>" alt="Pharmacie Verte">
            <span>Administration santé naturelle</span>
        </a>
        <nav aria-label="Administration santé naturelle">
            <a href="<?= Html::echapper(Html::url('/admin/sante')) ?>">Tableau de bord</a>
            <a href="<?= Html::echapper(Html::url('/admin/sante/presentation')) ?>">Présentation</a>
            <a href="<?= Html::echapper(Html::url('/admin/sante/plantes')) ?>">Plantes</a>
            <a href="<?= Html::echapper(Html::url('/admin/sante/categories')) ?>">Catégories</a>
            <a href="<?= Html::echapper(Html::url('/admin/sante/sources')) ?>">Sources</a>
            <a href="<?= Html::echapper(Html::url('/admin/sante/articles')) ?>">Articles</a>
            <a href="<?= Html::echapper(Html::url('/admin')) ?>">Retour au back-office</a>
            <a href="<?= Html::echapper(Html::url('/sante-naturelle')) ?>">Voir le site</a>
        </nav>
    </header>
    <main class="admin-main">
        <?php if (!empty($messageAdmin)): ?><p class="admin-message" role="status"><?= Html::echapper($messageAdmin) ?></p><?php endif; ?>
        <?= $contenu ?>
    </main>
</body>
</html>
