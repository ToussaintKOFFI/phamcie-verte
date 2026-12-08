<?php

use App\Helpers\Html;

require dirname(__DIR__) . '/partials/header-public.php';
?>
<main id="contenu" class="health-page health-article-detail">
    <article class="health-editorial-article">
        <header class="health-article-header">
            <div class="container health-article-header-grid">
                <div class="health-article-header-copy">
                    <a class="health-back-link" href="<?= Html::echapper(Html::url('/actualites')) ?>">← Toutes les actualités</a>
                    <?php if (!empty($article['categorie'])): ?><p class="health-kicker"><?= Html::echapper($article['categorie']) ?></p><?php endif; ?>
                    <h1><?= Html::echapper($article['titre']) ?></h1>
                    <?php if (!empty($article['resume'])): ?><p class="health-article-summary"><?= Html::echapper($article['resume']) ?></p><?php endif; ?>
                    <div class="health-article-byline">
                        <?php if (!empty($article['auteur'])): ?><span><?= Html::echapper($article['auteur']) ?></span><?php endif; ?>
                        <?php if (!empty($article['date_publication'])): ?><time datetime="<?= Html::echapper($article['date_publication']) ?>"><?= Html::echapper(date('d/m/Y', strtotime($article['date_publication']))) ?></time><?php endif; ?>
                    </div>
                </div>
                <figure class="health-article-header-image"><img src="<?= Html::echapper(Html::url(!empty($article['image']) ? $article['image'] : '/assets/images/pharmacie_verte_conseils_hero.jpg')) ?>" alt="<?= !empty($article['image']) ? Html::echapper($article['titre']) : '' ?>" fetchpriority="high"></figure>
            </div>
        </header>
        <div class="container health-article-body-grid health-article-body-grid--single">
            <div class="health-prose health-editorial-copy"><?= Html::texte($article['contenu']) ?></div>
        </div>
    </article>
</main>
<?php require dirname(__DIR__) . '/partials/footer-public.php'; ?>
