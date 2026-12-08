<?php

use App\Helpers\Html;

require dirname(__DIR__) . '/partials/header-public.php';
?>
<main id="contenu" class="health-page health-catalogue">
    <section class="health-page-banner health-page-banner--news">
        <div class="container">
            <p class="eyebrow"><span class="eyebrow-line"></span> Le journal</p>
            <h1>Actualités et articles</h1>
            <p>Les dernières publications de La Pharmacie Verte.</p>
        </div>
    </section>
    <section class="health-catalogue-section section-pad">
        <div class="container">
            <?php if ($actualites): ?>
                <div class="health-article-grid">
                    <?php foreach ($actualites as $item): ?>
                        <?php $url = Html::url('/actualite/' . rawurlencode($item['slug'])); ?>
                        <article class="health-article-card">
                            <?php if (!empty($item['image'])): ?>
                                <a class="health-article-image" href="<?= Html::echapper($url) ?>">
                                    <img src="<?= Html::echapper(Html::url($item['image'])) ?>" alt="" loading="lazy">
                                </a>
                            <?php endif; ?>
                            <div class="health-article-copy">
                                <?php if (!empty($item['categorie'])): ?><p class="health-kicker"><?= Html::echapper($item['categorie']) ?></p><?php endif; ?>
                                <?php if (!empty($item['date_publication'])): ?><time datetime="<?= Html::echapper($item['date_publication']) ?>"><?= Html::echapper(date('d/m/Y', strtotime($item['date_publication']))) ?></time><?php endif; ?>
                                <h2><a href="<?= Html::echapper($url) ?>"><?= Html::echapper($item['titre']) ?></a></h2>
                                <?php if (!empty($item['resume'])): ?><p><?= Html::echapper(Html::extrait($item['resume'], 190)) ?></p><?php endif; ?>
                                <?php if (!empty($item['auteur'])): ?><small><?= Html::echapper($item['auteur']) ?></small><?php endif; ?>
                                <a class="health-inline-link" href="<?= Html::echapper($url) ?>">Lire l’article <span aria-hidden="true">↗</span></a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                <?php if ($pages > 1): ?>
                    <nav class="health-pagination" aria-label="Pagination des actualités">
                        <?php if ($page > 1): ?><a href="<?= Html::echapper(Html::url('/actualites?page=' . ($page - 1))) ?>">← Précédent</a><?php endif; ?>
                        <span>Page <?= (int) $page ?> sur <?= (int) $pages ?></span>
                        <?php if ($page < $pages): ?><a href="<?= Html::echapper(Html::url('/actualites?page=' . ($page + 1))) ?>">Suivant →</a><?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php else: ?>
                <div class="health-empty-panel"><span aria-hidden="true">✳</span><h2>Aucun article publié</h2><p>Les articles apparaîtront ici après leur publication dans l’administration.</p></div>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php require dirname(__DIR__) . '/partials/footer-public.php'; ?>
