<?php

use App\Helpers\Html;

require dirname(__DIR__, 2) . '/partials/header-public.php';
$imagePrincipale = $plante['images'][0] ?? null;
?>
<main id="contenu" class="health-page health-detail">
    <section class="health-detail-hero section-pad">
        <div class="container">
            <a class="health-back-link" href="<?= Html::echapper(Html::url('/sante-naturelle/plantes')) ?>">← Retour aux plantes</a>
            <div class="health-detail-grid">
                <div class="health-detail-copy">
                    <p class="eyebrow"><span class="eyebrow-line"></span> Fiche botanique documentée</p>
                    <h1><?= Html::echapper($plante['nom_courant']) ?></h1>
                    <p class="health-scientific-name"><em><?= Html::echapper($plante['nom_scientifique']) ?></em><?= !empty($plante['famille']) ? ' · ' . Html::echapper($plante['famille']) : '' ?></p>
                    <?php if (!empty($plante['nom_local'])): ?><p><strong>Noms locaux :</strong> <?= Html::echapper($plante['nom_local']) ?></p><?php endif; ?>
                    <?php if ($plante['categories']): ?><div class="health-tag-list"><?php foreach ($plante['categories'] as $categorie): ?><span><?= Html::echapper($categorie['nom']) ?></span><?php endforeach; ?></div><?php endif; ?>
                    <?php if (!$plante['informations_verifiees']): ?>
                        <p class="health-verification-alert" role="status">Informations insuffisantes ou non vérifiées. Les usages et propriétés ne sont pas affichés sans sources validées.</p>
                    <?php else: ?>
                        <p class="health-verified-badge">Références documentaires vérifiées</p>
                        <?php if (!empty($plante['description'])): ?><div class="health-prose"><?= Html::texte($plante['description']) ?></div><?php endif; ?>
                    <?php endif; ?>
                </div>
                <div class="health-detail-visual">
                    <?php if ($imagePrincipale): ?>
                        <img src="<?= Html::echapper(Html::url($imagePrincipale['chemin_image'])) ?>" alt="<?= Html::echapper($imagePrincipale['texte_alternatif'] ?: $plante['nom_courant']) ?>" fetchpriority="high">
                    <?php else: ?>
                        <div class="health-detail-visual-placeholder" aria-hidden="true"><span>✳</span></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <?php if ($plante['informations_verifiees']): ?>
        <section class="health-facts section-pad">
            <div class="container health-facts-grid">
                <article class="health-fact-card"><p class="eyebrow"><span class="eyebrow-line"></span> Botanique</p><h2>Origine et parties utilisées</h2>
                    <?php if (!empty($plante['origine'])): ?><h3>Origine</h3><p><?= Html::texte($plante['origine']) ?></p><?php endif; ?>
                    <?php if (!empty($plante['parties_utilisees'])): ?><h3>Parties utilisées</h3><p><?= Html::texte($plante['parties_utilisees']) ?></p><?php endif; ?>
                    <?php if (empty($plante['origine']) && empty($plante['parties_utilisees'])): ?><p class="health-muted">Ces données n’ont pas été renseignées ou vérifiées.</p><?php endif; ?>
                </article>
                <article class="health-fact-card"><p class="eyebrow"><span class="eyebrow-line"></span> Usages traditionnels</p><h2>À distinguer des preuves scientifiques</h2>
                    <?php if (!empty($plante['usages_traditionnels'])): ?><p><?= Html::texte($plante['usages_traditionnels']) ?></p><?php else: ?><p class="health-muted">Aucun usage traditionnel documenté n’est publié pour cette fiche.</p><?php endif; ?>
                </article>
            </div>
        </section>

        <section class="health-evidence section-pad">
            <div class="container">
                <div class="health-section-heading"><div><p class="eyebrow"><span class="eyebrow-line"></span> Données publiées</p><h2>Propriétés étudiées</h2></div></div>
                <?php if ($plante['informations']): ?>
                    <div class="health-evidence-list">
                        <?php foreach ($plante['informations'] as $information): ?>
                            <article class="health-evidence-card">
                                <div><h3><?= Html::echapper($information['propriete']) ?></h3><p><?= Html::texte($information['resume']) ?></p></div>
                                <div class="health-evidence-meta"><strong>Type / niveau indiqué par les sources</strong><span><?= Html::echapper($information['niveau_preuve']) ?></span>
                                    <ul><?php foreach ($information['sources'] as $source): ?>
                                        <li><?= Html::echapper(trim(($source['auteur'] ?? '') . ' ' . ($source['publication'] ?? '') . ' ' . ($source['annee'] ?? '') . ' — ' . $source['titre'])) ?>
                                            <?php $lienSource = $source['url'] ?? ''; if ($lienSource === '' && !empty($source['doi'])): $lienSource = 'https://doi.org/' . $source['doi']; endif; if (filter_var($lienSource, FILTER_VALIDATE_URL) && in_array(strtolower((string) parse_url($lienSource, PHP_URL_SCHEME)), ['http', 'https'], true)): ?>
                                                <a href="<?= Html::echapper($lienSource) ?>" target="_blank" rel="noopener noreferrer">Consulter</a>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?></ul>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?><p class="health-empty">Aucune propriété étudiée n’a été publiée avec ses références.</p><?php endif; ?>
            </div>
        </section>

        <section class="health-precautions section-pad">
            <div class="container health-precaution-grid">
                <div><p class="eyebrow"><span class="eyebrow-line"></span> Précautions</p><h2>À lire avant toute utilisation</h2></div>
                <div>
                    <?php foreach ([
                        'Usages traditionnels' => $plante['usages_traditionnels'],
                        'Précautions' => $plante['precautions'],
                        'Contre-indications' => $plante['contre_indications'],
                        'Interactions documentées' => $plante['interactions'],
                    ] as $titrePrecaution => $textePrecaution): ?>
                        <?php if (!empty($textePrecaution)): ?><div class="health-precaution-item"><h3><?= Html::echapper($titrePrecaution) ?></h3><p><?= Html::texte($textePrecaution) ?></p></div><?php endif; ?>
                    <?php endforeach; ?>
                    <?php if (empty($plante['precautions']) && empty($plante['contre_indications']) && empty($plante['interactions'])): ?><p class="health-verification-alert">Aucune précision vérifiée sur les précautions, contre-indications ou interactions n’est disponible. Cela ne signifie pas qu’il n’en existe pas.</p><?php endif; ?>
                    <p class="health-caution">Ne modifiez pas un traitement et ne remplacez pas un conseil professionnel sur la base de cette fiche.</p>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($plante['sources']): ?>
        <section class="health-references section-pad">
            <div class="container"><p class="eyebrow"><span class="eyebrow-line"></span> Références</p><h2>Sources documentaires</h2>
                <ol><?php foreach ($plante['sources'] as $source): ?>
                    <li><?= Html::echapper(trim(($source['auteur'] ?? '') . ' ' . ($source['publication'] ?? '') . ' ' . ($source['annee'] ?? '') . ' — ' . $source['titre'])) ?>
                        <?php $lienSource = $source['url'] ?? ''; if ($lienSource === '' && !empty($source['doi'])): $lienSource = 'https://doi.org/' . $source['doi']; endif; if (filter_var($lienSource, FILTER_VALIDATE_URL) && in_array(strtolower((string) parse_url($lienSource, PHP_URL_SCHEME)), ['http', 'https'], true)): ?>
                            <a href="<?= Html::echapper($lienSource) ?>" target="_blank" rel="noopener noreferrer">Consulter</a>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?></ol>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($plante['produits']): ?>
        <section class="health-products section-pad">
            <div class="container"><p class="eyebrow"><span class="eyebrow-line"></span> Boutique</p><h2>Produits associés</h2>
                <div class="health-product-grid">
                    <?php foreach ($plante['produits'] as $produit): ?>
                        <article class="health-product-card">
                            <a href="<?= Html::echapper(Html::url('/produit/' . rawurlencode($produit['slug']))) ?>">
                                <?php if (!empty($produit['chemin_image'])): ?><img src="<?= Html::echapper(Html::url($produit['chemin_image'])) ?>" alt="" loading="lazy"><?php endif; ?>
                                <span><strong><?= Html::echapper($produit['nom']) ?></strong><small><?= number_format((float) ($produit['prix_promotionnel'] ?: $produit['prix_vente']), 0, ',', ' ') ?> FCFA</small></span>
                            </a>
                            <form class="add-to-cart-form" action="<?= Html::echapper(Html::url('/panier/ajouter')) ?>" method="post">
                                <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                                <input type="hidden" name="produit_id" value="<?= (int) $produit['id'] ?>">
                                <input type="hidden" name="quantite" value="1">
                                <button class="button button-dark" type="submit">Ajouter au panier</button>
                            </form>
                        </article>
                    <?php endforeach; ?>
                </div>
                <p class="health-product-note">Ces produits sont associés éditorialement et ne constituent pas une indication de traitement.</p>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($plante['articles']): ?>
        <section class="health-related section-pad"><div class="container"><h2>Articles associés</h2>
            <div class="health-related-links"><?php foreach ($plante['articles'] as $article): ?><a href="<?= Html::echapper(Html::url('/sante-naturelle/conseil/' . rawurlencode($article['slug']))) ?>"><?= Html::echapper($article['titre']) ?> <span aria-hidden="true">↗</span></a><?php endforeach; ?></div>
        </div></section>
    <?php endif; ?>

    <section class="health-3d-detail section-pad" data-health-scene-root>
        <div class="container health-3d-detail-grid">
            <div><p class="eyebrow"><span class="eyebrow-line"></span> Visualisation interactive</p><h2>Explorer la composition botanique</h2><p>Illustration générique en 3D; elle ne représente pas nécessairement cette espèce.</p>
                <div class="health-scene-controls" aria-label="Commandes de la scène botanique">
                    <button type="button" data-health-zoom="out" aria-label="Dézoomer">−</button>
                    <button type="button" data-health-reset aria-label="Réinitialiser la vue">Réinitialiser</button>
                    <button type="button" data-health-zoom="in" aria-label="Zoomer">+</button>
                </div>
                <p class="health-scene-help">Faites glisser pour faire pivoter; molette ou commandes pour zoomer.</p>
            </div>
            <div class="health-three-detail-scene" data-health-scene="interactive" role="img" aria-label="Illustration botanique tridimensionnelle générique"></div>
        </div>
    </section>
</main>
<?php require dirname(__DIR__, 2) . '/partials/footer-public.php'; ?>
<div class="site-notification" data-notification role="status" aria-live="polite"></div>
