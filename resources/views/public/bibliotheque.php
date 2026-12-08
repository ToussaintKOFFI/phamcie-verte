<?php

use App\Helpers\Html;

$lienPageBibliotheque = static function (int $numero) use ($recherche, $collectionSelectionnee): string {
    $parametres = ['page' => $numero];
    if ($recherche !== '') {
        $parametres['q'] = $recherche;
    }
    if ($collectionSelectionnee !== null) {
        $parametres['collection'] = (int) $collectionSelectionnee['id'];
    }

    return Html::url('/bibliotheque?' . http_build_query($parametres));
};

require dirname(__DIR__) . '/partials/header-public.php';
?>
<main id="contenu" class="learning-page learning-page-library">
    <section class="learning-hero learning-hero--library">
        <div class="container learning-hero-content">
            <p class="eyebrow eyebrow-light"><span class="eyebrow-line"></span> Lire, comprendre, transmettre</p>
            <h1>Bibliothèque</h1>
            <p>Découvrez notre collection de livres pour approfondir vos connaissances et apprendre au naturel.</p>
            <a class="button button-gold" href="#catalogue">Explorer la bibliothèque <span aria-hidden="true">→</span></a>
        </div>
    </section>

    <nav class="learning-topics" aria-label="Collections de la bibliothèque">
        <div class="container learning-topics-list learning-filter-links">
            <a class="<?= $collectionSelectionnee === null ? 'is-active' : '' ?>" href="<?= Html::echapper(Html::url('/bibliotheque')) ?>">
                <i class="bi bi-book" aria-hidden="true"></i><span>Tous les livres</span>
            </a>
            <?php foreach ($collections as $collection): ?>
                <a class="<?= $collectionSelectionnee !== null && (int) $collectionSelectionnee['id'] === (int) $collection['id'] ? 'is-active' : '' ?>"
                   href="<?= Html::echapper(Html::url('/bibliotheque?' . http_build_query(['collection' => (int) $collection['id']]))) ?>">
                    <i class="bi bi-journal-bookmark" aria-hidden="true"></i><span>Collection <?= Html::echapper($collection['nom']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </nav>

    <section class="learning-catalogue section-pad" id="catalogue">
        <div class="container">
            <div class="learning-section-heading">
                <div>
                    <p class="eyebrow"><span class="eyebrow-line"></span> À lire et à découvrir</p>
                    <h2>Nos livres <em>à la une</em></h2>
                </div>
                <span class="learning-heading-note">Des ressources pour cultiver vos connaissances.</span>
            </div>

            <form class="learning-filter-form" action="<?= Html::echapper(Html::url('/bibliotheque')) ?>" method="get" role="search" data-ajax-search="catalogue">
                <?php if ($collectionSelectionnee !== null): ?><input type="hidden" name="collection" value="<?= (int) $collectionSelectionnee['id'] ?>"><?php endif; ?>
                <label class="learning-search-field">
                    <span class="visually-hidden">Rechercher un livre ou un auteur</span>
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" name="q" value="<?= Html::echapper($recherche) ?>" maxlength="200" placeholder="Rechercher un livre, un auteur…">
                </label>
                <button class="button button-dark" type="submit">Rechercher</button>
                <?php if ($recherche !== '' || $collectionSelectionnee !== null): ?>
                    <a class="learning-filter-reset" data-ajax-link="catalogue" href="<?= Html::echapper(Html::url('/bibliotheque')) ?>">Effacer les filtres</a>
                <?php endif; ?>
            </form>
            <p class="visually-hidden" data-ajax-status="catalogue" role="status" aria-live="polite"></p>

            <div data-ajax-results="catalogue">
            <?php if ($livres): ?>
                <div class="learning-book-grid">
                    <?php foreach ($livres as $livre): ?>
                        <?php $urlLivre = Html::url('/livre/' . rawurlencode($livre['slug'])); ?>
                        <article class="learning-book-card">
                            <a class="learning-book-cover" href="<?= Html::echapper($urlLivre) ?>" aria-label="Découvrir <?= Html::echapper($livre['titre']) ?>">
                                <?php if (!empty($livre['couverture'])): ?>
                                    <img src="<?= Html::echapper(Html::url($livre['couverture'])) ?>" alt="Couverture de <?= Html::echapper($livre['titre']) ?>" loading="lazy">
                                <?php else: ?>
                                    <span class="learning-book-cover-placeholder"><i class="bi bi-book-half" aria-hidden="true"></i><strong><?= Html::echapper($livre['titre']) ?></strong></span>
                                <?php endif; ?>
                            </a>
                            <button class="learning-favorite" type="button" data-book-favorite="<?= Html::echapper($livre['slug']) ?>" aria-pressed="false" aria-label="Ajouter <?= Html::echapper($livre['titre']) ?> aux favoris sur cet appareil">
                                <i class="bi bi-heart" aria-hidden="true"></i>
                            </button>
                            <div class="learning-book-content">
                                <?php if (!empty($livre['collection'])): ?><p class="learning-card-kicker">Collection <?= Html::echapper($livre['collection']) ?></p><?php endif; ?>
                                <h3><a href="<?= Html::echapper($urlLivre) ?>"><?= Html::echapper($livre['titre']) ?></a></h3>
                                <?php if (!empty($livre['auteur'])): ?><p class="learning-card-byline"><?= Html::echapper($livre['auteur']) ?></p><?php endif; ?>
                                <?php if (!empty($livre['description'])): ?><p class="learning-card-description"><?= Html::echapper(Html::extrait($livre['description'], 110)) ?></p><?php endif; ?>
                                <div class="learning-card-meta">
                                    <span><?= Html::echapper(ucfirst($livre['type_livre'])) ?></span>
                                    <strong><?= (float) $livre['prix'] > 0 ? number_format((float) $livre['prix'], 0, ',', ' ') . ' FCFA' : 'Gratuit' ?></strong>
                                </div>
                                <a class="learning-card-action" href="<?= Html::echapper($urlLivre) ?>">Voir le livre <span aria-hidden="true">→</span></a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                <?php if ($pages > 1): ?>
                    <nav class="health-pagination learning-pagination" aria-label="Pagination de la bibliothèque">
                        <?php if ($page > 1): ?><a href="<?= Html::echapper($lienPageBibliotheque($page - 1)) ?>">← Précédent</a><?php endif; ?>
                        <span>Page <?= (int) $page ?> sur <?= (int) $pages ?></span>
                        <?php if ($page < $pages): ?><a href="<?= Html::echapper($lienPageBibliotheque($page + 1)) ?>">Suivant →</a><?php endif; ?>
                    </nav>
                <?php endif; ?>
                <p class="learning-favorites-note" data-favorites-note aria-live="polite">Les favoris sont enregistrés uniquement sur cet appareil.</p>
            <?php else: ?>
                <div class="learning-empty">
                    <span><i class="bi bi-book" aria-hidden="true"></i></span>
                    <h2><?= $recherche !== '' || $collectionSelectionnee !== null ? 'Aucun livre trouvé' : 'La bibliothèque se prépare' ?></h2>
                    <p><?= $recherche !== '' || $collectionSelectionnee !== null ? 'Essayez un autre mot-clé ou une autre collection.' : 'Les livres apparaîtront ici dès leur publication dans l’administration.' ?></p>
                    <?php if ($recherche !== '' || $collectionSelectionnee !== null): ?><a class="button button-dark" href="<?= Html::echapper(Html::url('/bibliotheque')) ?>">Voir tous les livres</a><?php endif; ?>
                </div>
            <?php endif; ?>
            </div>
        </div>
    </section>

    <?php if ($collectionMumy !== null): ?>
        <section class="learning-promo learning-promo--library">
            <div class="container learning-promo-inner">
                <div>
                    <p class="eyebrow eyebrow-light"><span class="eyebrow-line"></span> Collection</p>
                    <h2>Découvrez « <?= Html::echapper($collectionMumy['nom']) ?> »</h2>
                </div>
                <a class="button button-gold" href="<?= Html::echapper(Html::url('/bibliotheque?' . http_build_query(['collection' => (int) $collectionMumy['id']]))) ?>">Explorer la collection <span aria-hidden="true">→</span></a>
            </div>
        </section>
    <?php endif; ?>
    <section class="learning-newsletter learning-newsletter--library">
        <div class="container learning-newsletter-inner">
            <div class="learning-newsletter-icon" aria-hidden="true"><i class="bi bi-envelope-heart"></i></div>
            <div class="learning-newsletter-copy">
                <p class="eyebrow eyebrow-light"><span class="eyebrow-line"></span> Restez informé·e</p>
                <h2>Recevez nos nouvelles ressources</h2>
                <p>Une lettre pour suivre les actualités de La Pharmacie Verte.</p>
            </div>
            <form class="learning-newsletter-form" action="<?= Html::echapper(Html::url('/newsletter')) ?>" method="post">
                <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                <label class="learning-newsletter-trap" aria-hidden="true">Ne pas remplir<input type="text" name="site_web" tabindex="-1" autocomplete="off"></label>
                <label class="visually-hidden" for="library-newsletter-email">Votre adresse e-mail</label>
                <input id="library-newsletter-email" name="email" type="email" autocomplete="email" placeholder="Votre adresse e-mail" required>
                <button class="button button-gold" type="submit">S’abonner <span aria-hidden="true">→</span></button>
            </form>
        </div>
    </section>
</main>
<?php require dirname(__DIR__) . '/partials/footer-public.php'; ?>
