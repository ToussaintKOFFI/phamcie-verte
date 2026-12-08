<?php

use App\Helpers\Html;

$pageCourante = 'boutique';
require dirname(__DIR__) . '/partials/header-public.php';
$prixProduit = $produit['prix_promotionnel'] !== null
    && (float) $produit['prix_promotionnel'] > 0
    && (float) $produit['prix_promotionnel'] < (float) $produit['prix_vente']
    ? $produit['prix_promotionnel']
    : $produit['prix_vente'];
$disponibleProduit = $produit['type_produit'] === 'numerique' || (int) $produit['stock_disponible'] > 0;
?>
<main class="product-detail-page" id="contenu">
    <div class="container">
        <nav class="shop-breadcrumb" aria-label="Fil d’Ariane">
            <a href="<?= Html::echapper(Html::url('/boutique')) ?>">Boutique</a>
            <span aria-hidden="true">/</span>
            <a href="<?= Html::echapper(Html::url('/boutique/categorie/' . rawurlencode($produit['categorie_slug']))) ?>"><?= Html::echapper($produit['categorie_nom']) ?></a>
            <span aria-hidden="true">/</span>
            <span aria-current="page"><?= Html::echapper($produit['nom']) ?></span>
        </nav>
        <section class="product-detail-grid">
            <div class="product-gallery">
                <?php if ($produit['images']): ?>
                    <?php foreach ($produit['images'] as $image): ?>
                        <figure>
                            <img src="<?= Html::echapper(Html::url($image['chemin_image'])) ?>"
                                alt="<?= Html::echapper($image['texte_alternatif'] ?: $produit['nom']) ?>"
                                loading="lazy">
                        </figure>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="product-gallery-placeholder" aria-label="Aucune image publiée pour ce produit"><span aria-hidden="true">✳</span></div>
                <?php endif; ?>
            </div>
            <div class="product-detail-copy">
                <p class="eyebrow"><span class="eyebrow-line"></span> <?= Html::echapper($produit['categorie_nom']) ?></p>
                <h1><?= Html::echapper($produit['nom']) ?></h1>
                <p class="product-detail-price">
                    <strong><?= number_format((float) $prixProduit, 0, ',', ' ') ?> FCFA</strong>
                    <?php if ((float) $prixProduit < (float) $produit['prix_vente']): ?><del><?= number_format((float) $produit['prix_vente'], 0, ',', ' ') ?> FCFA</del><?php endif; ?>
                </p>
                <p class="shop-product-availability <?= $disponibleProduit ? 'in-stock' : 'out-of-stock' ?>"><?= $disponibleProduit ? 'Disponible' : 'Indisponible' ?></p>
                <div class="product-detail-description"><?= Html::texte($produit['description']) ?></div>

                <?php foreach ([
                    'Composition' => 'composition',
                    'Origine' => 'origine',
                    'Conditionnement' => 'conditionnement',
                    'Conseils d’utilisation' => 'usages_autorises',
                    'Précautions d’emploi' => 'precautions',
                    'Contre-indications' => 'contre_indications',
                    'Conservation' => 'conservation',
                    'Informations réglementaires' => 'informations_reglementaires',
                ] as $libelle => $champ): ?>
                    <?php if (!empty($produit[$champ])): ?>
                        <section class="product-fact">
                            <h2><?= Html::echapper($libelle) ?></h2>
                            <p><?= Html::texte($produit[$champ]) ?></p>
                        </section>
                    <?php endif; ?>
                <?php endforeach; ?>

                <?php if ($disponibleProduit): ?>
                    <form class="add-to-cart-form product-add-form" action="<?= Html::echapper(Html::url('/panier/ajouter')) ?>" method="post">
                        <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                        <input type="hidden" name="produit_id" value="<?= (int) $produit['id'] ?>">
                        <label for="quantite-produit">Quantité</label>
                        <input id="quantite-produit" type="number" name="quantite" min="1"
                            max="<?= $produit['type_produit'] === 'physique' ? max(1, (int) $produit['stock_disponible']) : 99 ?>"
                            value="1" required>
                        <button class="button button-dark" type="submit">Ajouter au panier <span aria-hidden="true">↗</span></button>
                    </form>
                <?php endif; ?>
                <a class="text-link text-link-green" href="<?= Html::echapper(Html::url('/boutique')) ?>">Continuer mes achats <span aria-hidden="true">↗</span></a>
            </div>
        </section>
        <?php if ($produitsAssocies): ?>
            <section class="related-products">
                <div class="section-heading">
                    <div><p class="eyebrow"><span class="eyebrow-line"></span> À découvrir</p><h2>Dans la même catégorie</h2></div>
                </div>
                <div class="product-grid">
                    <?php foreach ($produitsAssocies as $produitAssocie): ?>
                        <?php $disponibleAssocie = $produitAssocie['type_produit'] === 'numerique' || (int) $produitAssocie['stock_disponible'] > 0; ?>
                        <article class="product-card">
                            <a class="product-image" href="<?= Html::echapper(Html::url('/produit/' . rawurlencode($produitAssocie['slug']))) ?>">
                                <?php if (!empty($produitAssocie['chemin_image'])): ?>
                                    <img src="<?= Html::echapper(Html::url($produitAssocie['chemin_image'])) ?>" alt="<?= Html::echapper($produitAssocie['texte_alternatif'] ?: $produitAssocie['nom']) ?>" loading="lazy">
                                <?php else: ?><span class="product-placeholder" aria-hidden="true">✳</span><?php endif; ?>
                            </a>
                            <div class="product-info">
                                <span class="product-category"><?= Html::echapper($produitAssocie['categorie_nom']) ?></span>
                                <h3><a href="<?= Html::echapper(Html::url('/produit/' . rawurlencode($produitAssocie['slug']))) ?>"><?= Html::echapper($produitAssocie['nom']) ?></a></h3>
                                <p class="product-price"><strong><?= number_format((float) ($produitAssocie['prix_promotionnel'] ?: $produitAssocie['prix_vente']), 0, ',', ' ') ?> FCFA</strong></p>
                                <?php if ($disponibleAssocie): ?>
                                    <form class="add-to-cart-form" action="<?= Html::echapper(Html::url('/panier/ajouter')) ?>" method="post">
                                        <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                                        <input type="hidden" name="produit_id" value="<?= (int) $produitAssocie['id'] ?>">
                                        <button class="button button-dark" type="submit" aria-label="Ajouter <?= Html::echapper($produitAssocie['nom']) ?> au panier">Ajouter au panier</button>
                                    </form>
                                <?php else: ?><span class="shop-product-availability out-of-stock">Indisponible</span><?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </div>
</main>
<?php require dirname(__DIR__) . '/partials/footer-public.php'; ?>
<div class="site-notification" data-notification role="status" aria-live="polite"></div>
