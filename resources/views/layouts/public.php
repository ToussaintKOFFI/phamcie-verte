<?php

use App\Helpers\Html;

$versionnerAsset = static fn(string $url, string $chemin): string =>
    Html::url($url) . '?v=' . filemtime(dirname(__DIR__, 3) . '/public/' . $chemin);
$logoEcranChargement = is_string($logo ?? null) && $logo !== ''
    ? $logo
    : '/assets/images/logo-pharmacie-verte.png';
$moduleSceneChargement = $versionnerAsset(
    '/assets/js/three/loading-scene.js',
    'assets/js/three/loading-scene.js'
);
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($titre ?? 'La Pharmacie Verte', ENT_QUOTES, 'UTF-8') ?></title>
    <meta name="description" content="<?= htmlspecialchars($description ?? '', ENT_QUOTES, 'UTF-8') ?>">
    <meta name="theme-color" content="#174B35">
    <link rel="icon" type="image/svg+xml" href="<?= Html::echapper(Html::url('/assets/images/favicon.svg')) ?>">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= htmlspecialchars($titre ?? 'La Pharmacie Verte', ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:description" content="<?= htmlspecialchars($description ?? '', ENT_QUOTES, 'UTF-8') ?>">
    <?php if (!empty($_ENV['APP_URL'])): ?><meta property="og:url" content="<?= htmlspecialchars(rtrim($_ENV['APP_URL'], '/') . '/', ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
    <?php if (!empty($donnees['banniere']['image'])): ?><meta property="og:image" content="<?= Html::echapper(Html::url($donnees['banniere']['image'])) ?>"><?php endif; ?>
    <?php if (!empty($schemaOrg)): ?><script type="application/ld+json"><?= $schemaOrg ?></script><?php endif; ?>
    <link rel="preload" href="<?= Html::echapper(Html::url('/assets/fonts/poppins/poppins-latin-500-normal.woff2')) ?>" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="<?= Html::echapper(Html::url('/assets/fonts/inter/inter-latin-400-normal.woff2')) ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= Html::echapper(Html::url('/assets/vendor/bootstrap/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= Html::echapper(Html::url('/assets/vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>">
    <link rel="stylesheet" href="<?= Html::echapper($versionnerAsset('/assets/css/app.css', 'assets/css/app.css')) ?>">
    <link rel="stylesheet" href="<?= Html::echapper($versionnerAsset('/assets/css/loading-screen.css', 'assets/css/loading-screen.css')) ?>">
    <?php foreach ($feuillesStyle ?? [] as $feuilleStyle): ?>
        <link rel="stylesheet" href="<?= Html::echapper($versionnerAsset('/assets/css/' . $feuilleStyle, 'assets/css/' . $feuilleStyle)) ?>">
    <?php endforeach; ?>
    <link rel="stylesheet" href="<?= Html::echapper($versionnerAsset('/assets/css/refonte-site.css', 'assets/css/refonte-site.css')) ?>">
    <link rel="stylesheet" href="<?= Html::echapper($versionnerAsset('/assets/css/accueil-reference.css', 'assets/css/accueil-reference.css')) ?>">
    <link rel="stylesheet" href="<?= Html::echapper($versionnerAsset('/assets/css/navigation-unified.css', 'assets/css/navigation-unified.css')) ?>">
</head>
<body class="site-public">
    <div class="site-loading-screen" data-site-loading-screen data-scene-module="<?= Html::echapper($moduleSceneChargement) ?>"
         role="region" aria-label="Chargement du site" hidden>
        <div class="site-loading-screen__ambient" aria-hidden="true"></div>
        <div class="site-loading-screen__content">
            <img class="site-loading-screen__logo"
                 src="<?= Html::echapper(Html::url($logoEcranChargement)) ?>"
                 alt="La Pharmacie Verte">
            <div class="site-loading-screen__scene" data-loading-scene aria-hidden="true">
                <svg class="site-loading-screen__fallback" viewBox="0 0 220 230" role="presentation">
                    <path d="M109 208c-4-40 1-81 4-124m-2 79c-22-19-43-25-69-27m71 11c22-20 42-29 66-32m-63-4c-18-17-31-34-39-55m40 47c18-21 29-40 34-62"
                          fill="none" stroke="#567b46" stroke-linecap="round" stroke-width="4"/>
                    <path d="M42 129c17-17 42-18 69-2-15 24-42 30-69 2Zm72 11c17-25 43-32 69-18-13 25-39 36-69 18ZM73 57c20 8 34 27 38 55-25-5-42-25-38-55Zm41 54c5-26 24-46 50-52 2 28-17 48-50 52Z"
                          fill="#91aa71" fill-opacity=".72" stroke="#567b46" stroke-linejoin="round" stroke-width="2"/>
                    <path d="M48 128c22 0 42 1 62 0m-34-68c15 16 26 33 35 52m48-49c-17 17-32 30-48 45m62 24c-22 8-42 15-61 24"
                          fill="none" stroke="#d7e5d6" stroke-linecap="round" stroke-width="2"/>
                </svg>
            </div>
            <p class="site-loading-screen__eyebrow">LA PHARMACIE VERTE</p>
            <p class="site-loading-screen__message" data-loading-message role="status" aria-live="polite">
                Préparation de votre espace naturel…
            </p>
            <div class="site-loading-screen__progress-row">
                <div class="site-loading-screen__progress" data-loading-progress role="progressbar"
                     aria-label="Chargement des ressources" aria-valuemin="0" aria-valuemax="100"
                     aria-valuetext="Chargement des ressources">
                    <span data-loading-bar></span>
                </div>
                <span class="site-loading-screen__percentage" data-loading-percent aria-live="off">—</span>
            </div>
            <button class="site-loading-screen__skip" type="button" data-loading-skip>
                Accéder au site
            </button>
        </div>
    </div>
    <?= $contenu ?? '' ?>
    <script src="<?= Html::echapper(Html::url('/assets/js/vendor/gsap.min.js')) ?>" defer></script>
    <script src="<?= Html::echapper(Html::url('/assets/js/vendor/ScrollTrigger.min.js')) ?>" defer></script>
    <script src="<?= Html::echapper($versionnerAsset('/assets/js/header.js', 'assets/js/header.js')) ?>" defer></script>
    <script src="<?= Html::echapper($versionnerAsset('/assets/js/recherche-partielle.js', 'assets/js/recherche-partielle.js')) ?>" defer></script>
    <script src="<?= Html::echapper($versionnerAsset('/assets/js/loading-screen.js', 'assets/js/loading-screen.js')) ?>" defer></script>
    <?php if (!empty($inclureAccueilJs)): ?><script src="<?= Html::echapper($versionnerAsset('/assets/js/accueil.js', 'assets/js/accueil.js')) ?>" defer></script><?php endif; ?>
    <?php if (!empty($inclurePanierJs)): ?><script src="<?= Html::echapper($versionnerAsset('/assets/js/panier.js', 'assets/js/panier.js')) ?>" defer></script><?php endif; ?>
    <?php if (!empty($inclureCheckoutLivreJs)): ?><script src="<?= Html::echapper($versionnerAsset('/assets/js/checkout-livre.js', 'assets/js/checkout-livre.js')) ?>" defer></script><?php endif; ?>
    <?php if (!empty($inclureOtpJs)): ?><script src="<?= Html::echapper($versionnerAsset('/assets/js/client-otp.js', 'assets/js/client-otp.js')) ?>" defer></script><?php endif; ?>
    <?php if (!empty($inclureLearningPagesJs)): ?><script src="<?= Html::echapper($versionnerAsset('/assets/js/learning-pages.js', 'assets/js/learning-pages.js')) ?>" defer></script><?php endif; ?>
    <?php if (!empty($inclureScenesThree)): ?><script type="module" src="<?= Html::echapper($versionnerAsset('/assets/js/three/scenes.js', 'assets/js/three/scenes.js')) ?>"></script><?php endif; ?>
    <?php if (!empty($inclureSanteNaturelleJs)): ?><script type="module" src="<?= Html::echapper($versionnerAsset('/assets/js/three/sante-naturelle.js', 'assets/js/three/sante-naturelle.js')) ?>"></script><?php endif; ?>
    <?php if (!empty($inclureContactJs)): ?><script type="module" src="<?= Html::echapper($versionnerAsset('/assets/js/three/contact.js', 'assets/js/three/contact.js')) ?>"></script><?php endif; ?>
</body>
</html>
