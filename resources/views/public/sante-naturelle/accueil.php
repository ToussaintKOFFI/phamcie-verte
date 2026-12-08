<?php

use App\Helpers\Html;

require dirname(__DIR__, 2) . '/partials/header-public.php';
$presentation = $donnees['presentation'];
?>
<main id="contenu" class="health-page">
    <section class="health-hero" data-health-scene-root>
        <div class="health-hero-glow" aria-hidden="true"></div>
        <div class="health-three-scene" data-health-scene="immersive" aria-hidden="true"></div>
        <div class="container health-hero-grid">
            <div class="health-hero-copy">
                <p class="eyebrow eyebrow-light"><span class="eyebrow-line"></span> Explorer avec discernement</p>
                <h1><?= !empty($presentation['titre']) ? Html::echapper($presentation['titre']) : 'Santé naturelle' ?></h1>
                <?php if (!empty($presentation['contenu'])): ?>
                    <div class="health-hero-lead"><?= Html::texte($presentation['contenu']) ?></div>
                <?php else: ?>
                    <p class="health-hero-lead">Un espace pédagogique consacré aux plantes, aux savoirs traditionnels et aux informations documentées. Les contenus sont publiés après contrôle éditorial et références.</p>
                <?php endif; ?>
                <div class="health-actions">
                    <a class="button button-light" href="<?= Html::echapper(Html::url('/sante-naturelle/plantes')) ?>">Explorer les plantes <span aria-hidden="true">↗</span></a>
                    <a class="health-text-link" href="<?= Html::echapper(Html::url('/sante-naturelle/conseils')) ?>">Lire les conseils documentés</a>
                </div>
            </div>
            <div class="health-hero-caption">
                <span>Botanique · Sources · Prudence</span>
                <small>Composition 3D illustrative, non spécifique à une plante médicinale.</small>
            </div>
        </div>
        <a class="health-scroll-cue" href="#explorer" aria-label="Défiler vers les contenus">↓</a>
    </section>

    <section class="health-intro section-pad" id="explorer">
        <div class="container health-intro-grid">
            <div>
                <p class="eyebrow"><span class="eyebrow-line"></span> Une approche documentée</p>
                <h2>Découvrir, <em>comprendre, vérifier.</em></h2>
            </div>
            <div class="health-intro-copy">
                <p>Les usages traditionnels, les données étudiées et les précautions ne sont pas confondus. Chaque information scientifique publiée est accompagnée de références contrôlées par l’équipe habilitée.</p>
            </div>
        </div>
    </section>

    <section class="health-categories section-pad">
        <div class="container">
            <div class="health-section-heading">
                <div><p class="eyebrow"><span class="eyebrow-line"></span> Parcourir</p><h2>Les catégories</h2></div>
                <a class="health-inline-link" href="<?= Html::echapper(Html::url('/sante-naturelle/plantes')) ?>">Voir l’encyclopédie <span aria-hidden="true">↗</span></a>
            </div>
            <?php if ($donnees['categories']): ?>
                <div class="health-category-grid">
                    <?php foreach ($donnees['categories'] as $index => $categorie): ?>
                        <a class="health-category-card health-reveal" href="<?= Html::echapper(Html::url('/sante-naturelle/plantes?categorie=' . rawurlencode($categorie['slug']))) ?>">
                            <span class="health-category-index"><?= sprintf('%02d', $index + 1) ?></span>
                            <span><strong><?= Html::echapper($categorie['nom']) ?></strong><small><?= (int) $categorie['nombre_plantes'] ?> fiche<?= (int) $categorie['nombre_plantes'] > 1 ? 's' : '' ?> publiée<?= (int) $categorie['nombre_plantes'] > 1 ? 's' : '' ?></small></span>
                            <span aria-hidden="true">↗</span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="health-plants section-pad">
        <div class="container">
            <div class="health-section-heading">
                <div><p class="eyebrow"><span class="eyebrow-line"></span> Encyclopédie botanique</p><h2>Plantes à découvrir</h2></div>
                <a class="health-inline-link" href="<?= Html::echapper(Html::url('/sante-naturelle/plantes')) ?>">Ouvrir l’explorateur <span aria-hidden="true">↗</span></a>
            </div>
            <?php if ($donnees['plantes']): ?>
                <div class="health-plant-grid">
                    <?php foreach ($donnees['plantes'] as $index => $plante): ?>
                        <article class="health-plant-card health-reveal" style="--health-delay: <?= (int) ($index % 3) * 90 ?>ms">
                            <a class="health-plant-image" href="<?= Html::echapper(Html::url('/sante-naturelle/plante/' . rawurlencode($plante['slug']))) ?>">
                                <?php if (!empty($plante['chemin_image'])): ?>
                                    <img src="<?= Html::echapper(Html::url($plante['chemin_image'])) ?>" alt="<?= Html::echapper($plante['texte_alternatif'] ?: $plante['nom_courant']) ?>" loading="lazy">
                                <?php else: ?><span aria-hidden="true">✳</span><?php endif; ?>
                                <?php if ((int) $plante['a_la_une'] === 1): ?><small>À découvrir</small><?php endif; ?>
                            </a>
                            <div class="health-plant-card-copy">
                                <h3><a href="<?= Html::echapper(Html::url('/sante-naturelle/plante/' . rawurlencode($plante['slug']))) ?>"><?= Html::echapper($plante['nom_courant']) ?></a></h3>
                                <?php if (!empty($plante['nom_scientifique'])): ?><p class="health-scientific-name"><em><?= Html::echapper($plante['nom_scientifique']) ?></em></p><?php endif; ?>
                                <?php if (!empty($plante['description']) && (int) $plante['informations_verifiees'] === 1): ?><p><?= Html::echapper(Html::extrait($plante['description'], 125)) ?></p><?php else: ?><p class="health-muted">Fiche en cours de documentation.</p><?php endif; ?>
                                <a class="health-inline-link" href="<?= Html::echapper(Html::url('/sante-naturelle/plante/' . rawurlencode($plante['slug']))) ?>">Consulter la fiche <span aria-hidden="true">↗</span></a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="health-empty">Aucune fiche botanique n’est encore publiée. Les informations apparaîtront après validation des sources.</p>
            <?php endif; ?>
        </div>
    </section>

    <section class="health-editorial section-pad">
        <div class="container">
            <div class="health-section-heading">
                <div><p class="eyebrow"><span class="eyebrow-line"></span> Articles pédagogiques</p><h2>Conseils et dossiers</h2></div>
                <a class="health-inline-link" href="<?= Html::echapper(Html::url('/sante-naturelle/conseils')) ?>">Tous les articles <span aria-hidden="true">↗</span></a>
            </div>
            <?php if ($donnees['articles']): ?>
                <div class="health-article-grid">
                    <?php foreach ($donnees['articles'] as $article): ?>
                        <article class="health-article-card health-reveal">
                            <?php if (!empty($article['image'])): ?><a class="health-article-image" href="<?= Html::echapper(Html::url('/sante-naturelle/conseil/' . rawurlencode($article['slug']))) ?>"><img src="<?= Html::echapper(Html::url($article['image'])) ?>" alt="" loading="lazy"></a><?php endif; ?>
                            <div class="health-article-copy">
                                <?php if (!empty($article['categories'])): ?><p class="health-kicker"><?= Html::echapper($article['categories']) ?></p><?php endif; ?>
                                <h3><a href="<?= Html::echapper(Html::url('/sante-naturelle/conseil/' . rawurlencode($article['slug']))) ?>"><?= Html::echapper($article['titre']) ?></a></h3>
                                <?php if (!empty($article['resume'])): ?><p><?= Html::echapper(Html::extrait($article['resume'], 150)) ?></p><?php endif; ?>
                                <a class="health-inline-link" href="<?= Html::echapper(Html::url('/sante-naturelle/conseil/' . rawurlencode($article['slug']))) ?>">Lire avec les références <span aria-hidden="true">↗</span></a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <?php if ($donnees['produits']): ?>
        <section class="health-products section-pad">
            <div class="container">
                <div class="health-section-heading">
                    <div><p class="eyebrow"><span class="eyebrow-line"></span> Boutique</p><h2>Produits associés</h2></div>
                    <a class="health-inline-link" href="<?= Html::echapper(Html::url('/boutique')) ?>">Visiter la boutique <span aria-hidden="true">↗</span></a>
                </div>
                <div class="health-product-grid">
                    <?php foreach ($donnees['produits'] as $produit): ?>
                        <?php $produitDisponible = $produit['type_produit'] === 'numerique' || (int) $produit['stock_disponible'] > 0; ?>
                        <article class="health-product-card">
                            <a class="health-product-link" href="<?= Html::echapper(Html::url('/produit/' . rawurlencode($produit['slug']))) ?>">
                                <?php if (!empty($produit['chemin_image'])): ?><img src="<?= Html::echapper(Html::url($produit['chemin_image'])) ?>" alt="" loading="lazy"><?php endif; ?>
                                <span><strong><?= Html::echapper($produit['nom']) ?></strong><small><?= number_format((float) ($produit['prix_promotionnel'] ?: $produit['prix_vente']), 0, ',', ' ') ?> FCFA</small></span>
                            </a>
                            <?php if ($produitDisponible): ?>
                                <form class="add-to-cart-form" action="<?= Html::echapper(Html::url('/panier/ajouter')) ?>" method="post">
                                    <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                                    <input type="hidden" name="produit_id" value="<?= (int) $produit['id'] ?>">
                                    <input type="hidden" name="quantite" value="1">
                                    <button class="button button-dark" type="submit" aria-label="Ajouter <?= Html::echapper($produit['nom']) ?> au panier">Ajouter au panier</button>
                                </form>
                            <?php else: ?><span class="shop-product-availability out-of-stock">Indisponible</span><?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
                <p class="health-product-note">Une association avec une fiche ne constitue pas une recommandation thérapeutique.</p>
            </div>
        </section>
    <?php endif; ?>

    <section class="health-safety section-pad">
        <div class="container health-safety-grid">
            <div><p class="eyebrow eyebrow-light"><span class="eyebrow-line"></span> Précaution essentielle</p><h2>Une information ne remplace pas un professionnel de santé.</h2></div>
            <div><p>Les usages traditionnels sont présentés comme tels. Les niveaux de preuve et les précautions ne sont affichés que lorsqu’ils sont reliés à des sources vérifiées.</p><p>En cas de doute, de traitement en cours, de grossesse ou de symptôme, demandez conseil à un professionnel de santé.</p></div>
        </div>
    </section>
</main>
<?php require dirname(__DIR__, 2) . '/partials/footer-public.php'; ?>
<div class="site-notification" data-notification role="status" aria-live="polite"></div>
