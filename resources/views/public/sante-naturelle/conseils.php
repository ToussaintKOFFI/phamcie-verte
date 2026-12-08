<?php

use App\Helpers\Html;

require dirname(__DIR__, 2) . '/partials/header-public.php';
?>
<main id="contenu" class="health-page health-catalogue">
    <section class="health-page-banner health-page-banner--advice">
        <div class="container">
            <p class="eyebrow"><span class="eyebrow-line"></span> Publication éditoriale</p>
            <h1>Conseils et dossiers</h1>
            <p>Articles pédagogiques publiés après revue éditoriale et contrôle des références documentaires.</p>
        </div>
    </section>
    <section class="health-catalogue-section section-pad">
        <div class="container">
            <form class="health-filter-form health-article-filter" method="get" action="<?= Html::echapper(Html::url('/sante-naturelle/conseils')) ?>" data-ajax-search="catalogue">
                <label>Rechercher un article<input type="search" name="q" value="<?= Html::echapper($recherche) ?>" maxlength="100"></label>
                <label>Catégorie
                    <select name="categorie">
                        <option value="">Toutes les catégories</option>
                        <?php foreach ($categories as $categorie): ?><option value="<?= Html::echapper($categorie['slug']) ?>" <?= $categorieSlug === $categorie['slug'] ? 'selected' : '' ?>><?= Html::echapper($categorie['nom']) ?></option><?php endforeach; ?>
                    </select>
                </label>
                <button class="button button-dark" type="submit">Rechercher</button>
            </form>
            <p class="visually-hidden" data-ajax-status="catalogue" role="status" aria-live="polite"></p>
            <div data-ajax-results="catalogue">
            <p class="health-result-count"><?= (int) $resultats['total'] ?> article<?= (int) $resultats['total'] === 1 ? '' : 's' ?></p>
            <?php if ($resultats['articles']): ?>
                <div class="health-article-grid">
                    <?php foreach ($resultats['articles'] as $article): ?>
                        <article class="health-article-card health-reveal">
                            <?php if (!empty($article['image'])): ?><a class="health-article-image" href="<?= Html::echapper(Html::url('/sante-naturelle/conseil/' . rawurlencode($article['slug']))) ?>"><img src="<?= Html::echapper(Html::url($article['image'])) ?>" alt="" loading="lazy"></a><?php endif; ?>
                            <div class="health-article-copy">
                                <?php if (!empty($article['categories'])): ?><p class="health-kicker"><?= Html::echapper($article['categories']) ?></p><?php endif; ?>
                                <?php if (!empty($article['date_publication'])): ?><time datetime="<?= Html::echapper($article['date_publication']) ?>"><?= Html::echapper(date('d/m/Y', strtotime($article['date_publication']))) ?></time><?php endif; ?>
                                <h2><a href="<?= Html::echapper(Html::url('/sante-naturelle/conseil/' . rawurlencode($article['slug']))) ?>"><?= Html::echapper($article['titre']) ?></a></h2>
                                <?php if (!empty($article['resume'])): ?><p><?= Html::echapper(Html::extrait($article['resume'], 190)) ?></p><?php endif; ?>
                                <?php if (!empty($article['auteur_nom'])): ?><small><?= Html::echapper(trim($article['auteur_prenom'] . ' ' . $article['auteur_nom'])) ?></small><?php endif; ?>
                                <a class="health-inline-link" href="<?= Html::echapper(Html::url('/sante-naturelle/conseil/' . rawurlencode($article['slug']))) ?>">Lire l’article et ses sources <span aria-hidden="true">↗</span></a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                <?php if ($resultats['pages'] > 1): ?>
                    <nav class="health-pagination" aria-label="Pagination des articles">
                        <?php if ($resultats['page'] > 1): ?><a href="<?= Html::echapper(Html::url('/sante-naturelle/conseils?' . http_build_query(['q' => $recherche, 'categorie' => $categorieSlug, 'page' => $resultats['page'] - 1]))) ?>">← Précédent</a><?php endif; ?>
                        <span>Page <?= (int) $resultats['page'] ?> sur <?= (int) $resultats['pages'] ?></span>
                        <?php if ($resultats['page'] < $resultats['pages']): ?><a href="<?= Html::echapper(Html::url('/sante-naturelle/conseils?' . http_build_query(['q' => $recherche, 'categorie' => $categorieSlug, 'page' => $resultats['page'] + 1]))) ?>">Suivant →</a><?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php else: ?>
                <div class="health-empty-panel"><span aria-hidden="true">✳</span><h2>Aucun article validé pour le moment</h2><p>Les contenus apparaîtront après contrôle éditorial et ajout des références vérifiées.</p></div>
            <?php endif; ?>
            </div>
        </div>
    </section>
</main>
<?php require dirname(__DIR__, 2) . '/partials/footer-public.php'; ?>
