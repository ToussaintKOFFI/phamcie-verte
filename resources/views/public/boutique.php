<?php

use App\Helpers\Html;

$pageCourante = 'boutique';
require dirname(__DIR__) . '/partials/header-public.php';
$urlBase = $categorie ? '/boutique/categorie/' . rawurlencode($categorie['slug']) : '/boutique';
?>
<main id="contenu">
    <section class="shop-hero hero-immersive" data-three-root>
        <div class="three-scene three-scene-shop" data-three-scene="shop-catalogue" aria-hidden="true"></div>
        <div class="container shop-hero-content">
            <p class="eyebrow eyebrow-light"><span class="eyebrow-line"></span> La Pharmacie Verte</p>
            <h1><?= $categorie ? Html::echapper($categorie['nom']) : 'Notre boutique' ?></h1>
            <p><?= $categorie && !empty($categorie['description'])
                ? Html::echapper(Html::extrait($categorie['description'], 240))
                : 'Retrouvez les produits réellement publiés par la pharmacie.' ?></p>
            <a class="button button-light" href="#catalogue">Parcourir les produits <span aria-hidden="true">↓</span></a>
        </div>
    </section>

    <section class="shop-section section-pad" id="catalogue">
        <div class="container">
            <div class="section-heading shop-section-heading">
                <div>
                    <p class="eyebrow"><span class="eyebrow-line"></span> Catalogue</p>
                    <h2><?= $categorie ? 'Produits de ' . Html::echapper($categorie['nom']) : 'Tous les produits' ?></h2>
                </div>
                <span class="shop-result-count" data-ajax-count="catalogue"><?= number_format($nombreProduits, 0, ',', ' ') ?> produit<?= $nombreProduits > 1 ? 's' : '' ?></span>
            </div>

            <?php if ($categories): ?>
                <nav class="shop-categories" aria-label="Catégories de produits">
                    <a class="<?= $categorie ? '' : 'is-active' ?>" href="<?= Html::echapper(Html::url('/boutique')) ?>">Toutes les catégories</a>
                    <?php foreach ($categories as $itemCategorie): ?>
                        <a class="<?= $categorie && $categorie['slug'] === $itemCategorie['slug'] ? 'is-active' : '' ?>"
                            href="<?= Html::echapper(Html::url('/boutique/categorie/' . rawurlencode($itemCategorie['slug']))) ?>">
                            <?= Html::echapper($itemCategorie['nom']) ?>
                        </a>
                    <?php endforeach; ?>
                </nav>
            <?php else: ?>
                <p class="empty-note">Aucune catégorie n’est encore publiée.</p>
            <?php endif; ?>

            <form class="shop-filters" action="<?= Html::echapper(Html::url($urlBase)) ?>" method="get" data-ajax-search="catalogue">
                <label class="shop-search">
                    <span>Rechercher un produit</span>
                    <input type="search" name="q" value="<?= Html::echapper($filtres['recherche']) ?>" maxlength="100" placeholder="Nom ou description">
                </label>
                <label>
                    <span>Prix minimum (FCFA)</span>
                    <input type="number" name="prix_min" min="0" step="1" value="<?= Html::echapper($filtres['prix_min'] ?? '') ?>">
                </label>
                <label>
                    <span>Prix maximum (FCFA)</span>
                    <input type="number" name="prix_max" min="0" step="1" value="<?= Html::echapper($filtres['prix_max'] ?? '') ?>">
                </label>
                <label>
                    <span>Trier par</span>
                    <select name="tri">
                        <option value="nouveautes" <?= $filtres['tri'] === 'nouveautes' ? 'selected' : '' ?>>Nouveautés</option>
                        <option value="prix_croissant" <?= $filtres['tri'] === 'prix_croissant' ? 'selected' : '' ?>>Prix croissant</option>
                        <option value="prix_decroissant" <?= $filtres['tri'] === 'prix_decroissant' ? 'selected' : '' ?>>Prix décroissant</option>
                        <option value="popularite" <?= $filtres['tri'] === 'popularite' ? 'selected' : '' ?>>Meilleures ventes</option>
                    </select>
                </label>
                <label class="shop-check">
                    <input type="checkbox" name="promotion" value="1" <?= $filtres['promotion'] ? 'checked' : '' ?>>
                    <span>En promotion</span>
                </label>
                <label class="shop-check">
                    <input type="checkbox" name="disponible" value="1" <?= $filtres['disponible'] ? 'checked' : '' ?>>
                    <span>En stock</span>
                </label>
                <label class="shop-check">
                    <input type="checkbox" name="nouveau" value="1" <?= $filtres['nouveau'] ? 'checked' : '' ?>>
                    <span>Nouveautés (30 jours)</span>
                </label>
                <button class="button button-dark" type="submit">Appliquer les filtres</button>
                <?php if ($filtres['recherche'] !== '' || $filtres['prix_min'] !== null || $filtres['prix_max'] !== null || $filtres['promotion'] || $filtres['disponible'] || $filtres['nouveau'] || $filtres['tri'] !== 'nouveautes'): ?>
                    <a class="shop-reset" data-ajax-link="catalogue" href="<?= Html::echapper(Html::url($urlBase)) ?>">Effacer les filtres</a>
                <?php endif; ?>
            </form>
            <p class="visually-hidden" data-ajax-status="catalogue" role="status" aria-live="polite"></p>

            <div data-ajax-results="catalogue">
            <?php if ($produits): ?>
                <div class="product-grid shop-product-grid">
                    <?php foreach ($produits as $produit): ?>
                        <?php
                        $prixProduit = $produit['prix_promotionnel'] !== null
                            && (float) $produit['prix_promotionnel'] > 0
                            && (float) $produit['prix_promotionnel'] < (float) $produit['prix_vente']
                            ? $produit['prix_promotionnel']
                            : $produit['prix_vente'];
                        $disponibleProduit = $produit['type_produit'] === 'numerique' || (int) $produit['stock_disponible'] > 0;
                        ?>
                        <article class="product-card shop-product-card reveal">
                            <a class="product-image" href="<?= Html::echapper(Html::url('/produit/' . rawurlencode($produit['slug']))) ?>">
                                <?php if (!empty($produit['chemin_image'])): ?>
                                    <img src="<?= Html::echapper(Html::url($produit['chemin_image'])) ?>" alt="<?= Html::echapper($produit['texte_alternatif'] ?: $produit['nom']) ?>" loading="lazy">
                                <?php else: ?>
                                    <span class="product-placeholder" aria-hidden="true">✳</span>
                                <?php endif; ?>
                                <?php if ((float) $prixProduit < (float) $produit['prix_vente']): ?><span class="product-badge">Promotion</span><?php endif; ?>
                            </a>
                            <div class="product-info">
                                <a class="product-category" href="<?= Html::echapper(Html::url('/boutique/categorie/' . rawurlencode($produit['categorie_slug']))) ?>"><?= Html::echapper($produit['categorie_nom']) ?></a>
                                <h3><a href="<?= Html::echapper(Html::url('/produit/' . rawurlencode($produit['slug']))) ?>"><?= Html::echapper($produit['nom']) ?></a></h3>
                                <p class="shop-product-availability <?= $disponibleProduit ? 'in-stock' : 'out-of-stock' ?>"><?= $disponibleProduit ? 'Disponible' : 'Indisponible' ?></p>
                                <p class="product-price">
                                    <strong><?= number_format((float) $prixProduit, 0, ',', ' ') ?> FCFA</strong>
                                    <?php if ((float) $prixProduit < (float) $produit['prix_vente']): ?><del><?= number_format((float) $produit['prix_vente'], 0, ',', ' ') ?> FCFA</del><?php endif; ?>
                                </p>
                                <div class="shop-product-actions">
                                    <a class="button button-outline" href="<?= Html::echapper(Html::url('/produit/' . rawurlencode($produit['slug']))) ?>">Voir le produit</a>
                                    <?php if ($disponibleProduit): ?>
                                        <form class="add-to-cart-form" action="<?= Html::echapper(Html::url('/panier/ajouter')) ?>" method="post">
                                            <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                                            <input type="hidden" name="produit_id" value="<?= (int) $produit['id'] ?>">
                                            <button class="button button-dark" type="submit" aria-label="Ajouter <?= Html::echapper($produit['nom']) ?> au panier">Ajouter</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                <?php if ($nombrePages > 1): ?>
                    <nav class="shop-pagination" aria-label="Pagination">
                        <?php for ($numeroPage = 1; $numeroPage <= $nombrePages; $numeroPage++): ?>
                            <?php $parametresPage = $_GET; $parametresPage['page'] = $numeroPage; ?>
                            <a class="<?= $numeroPage === $page ? 'is-active' : '' ?>"
                                href="<?= Html::echapper(Html::url($urlBase . '?' . http_build_query($parametresPage))) ?>"
                                <?= $numeroPage === $page ? 'aria-current="page"' : '' ?>><?= $numeroPage ?></a>
                        <?php endfor; ?>
                    </nav>
                <?php endif; ?>
            <?php else: ?>
                <div class="shop-empty-state">
                    <span aria-hidden="true">✳</span>
                    <h2><?= $nombreProduits === 0 && !$filtres['recherche'] && $filtres['prix_min'] === null && $filtres['prix_max'] === null && !$filtres['promotion'] && !$filtres['disponible'] && !$filtres['nouveau'] ? 'Aucun produit publié pour le moment' : 'Aucun produit ne correspond à ces critères' ?></h2>
                    <p>Les produits s’afficheront ici après leur publication par la pharmacie.</p>
                    <?php if ($filtres['recherche'] !== '' || $filtres['prix_min'] !== null || $filtres['prix_max'] !== null || $filtres['promotion'] || $filtres['disponible'] || $filtres['nouveau']): ?>
                        <a class="text-link text-link-green" data-ajax-link="catalogue" href="<?= Html::echapper(Html::url($urlBase)) ?>">Effacer les filtres</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            </div>
        </div>
    </section>
</main>
<?php require dirname(__DIR__) . '/partials/footer-public.php'; ?>
<div class="site-notification" data-notification role="status" aria-live="polite"></div>
