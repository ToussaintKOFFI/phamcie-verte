<?php

use App\Helpers\Html;

$banniere = $donnees['banniere'];
$parametres = $donnees['parametres'];
$evenementsAccueil = $donnees['evenements'] ?? [];
$statistiquesAccueil = array_merge([
    'produits' => 0,
    'formations' => 0,
    'livres' => 0,
    'plantes' => 0,
    'conseils' => 0,
], $donnees['statistiques'] ?? []);
$universAccueil = [
    [
        'titre' => 'Boutique',
        'description' => 'Produits naturels',
        'url' => Html::url('/boutique'),
        'icone' => 'bag-heart',
        'image' => !empty($donnees['categories'][0]['image'])
            ? $donnees['categories'][0]['image']
            : ($donnees['produits'][0]['chemin_image'] ?? null),
    ],
    [
        'titre' => 'Formations',
        'description' => 'Apprendre autrement',
        'url' => Html::url('/formations'),
        'icone' => 'mortarboard',
        'image' => $donnees['formations'][0]['image'] ?? null,
    ],
    [
        'titre' => 'Bibliothèque',
        'description' => 'Nos livres et ressources',
        'url' => Html::url('/bibliotheque'),
        'icone' => 'book-half',
        'image' => $donnees['livres'][0]['couverture'] ?? null,
    ],
    [
        'titre' => 'Encyclopédie',
        'description' => 'Découvrir les plantes',
        'url' => Html::url('/sante-naturelle'),
        'icone' => 'flower1',
        'image' => $donnees['plantes'][0]['image'] ?? null,
    ],
    [
        'titre' => 'Conseils & astuces',
        'description' => 'Vivre mieux au naturel',
        'url' => Html::url('/actualites'),
        'icone' => 'lightbulb',
        'image' => $donnees['articles'][0]['image'] ?? null,
    ],
    [
        'titre' => 'Événements',
        'description' => 'Nos prochains rendez-vous',
        'url' => Html::url('/evenements'),
        'icone' => 'calendar-event',
        'image' => $evenementsAccueil[0]['image'] ?? null,
    ],
];
$pageCourante = 'accueil';
require dirname(__DIR__) . '/partials/header-public.php';
?>
<main id="contenu" class="homepage-reference">
    <section class="hero hero-immersive homepage-hero" aria-labelledby="home-hero-title">
        <img class="homepage-hero-image" src="<?= Html::echapper(Html::url('/assets/images/hero-pharmacie-verte.jpg')) ?>" alt="" fetchpriority="high" decoding="async">
        <div class="homepage-hero-overlay" aria-hidden="true"></div>
        <div class="container hero-grid">
            <div class="hero-copy">
                <p class="eyebrow"><span class="eyebrow-line"></span> La Pharmacie Verte · Naturellement vôtre</p>
                <h1 id="home-hero-title"><?= $banniere ? Html::echapper($banniere['titre']) : 'La nature au service de votre bien-être' ?></h1>
                <p class="hero-lead"><?= $banniere
                    ? Html::echapper($banniere['sous_titre'])
                    : 'Produits naturels, formations de qualité et ressources fiables pour une vie plus saine et équilibrée.' ?></p>
                <div class="hero-actions">
                    <a class="button button-dark" href="<?= Html::echapper(Html::url($lienBanniere)) ?>">
                        <i class="bi bi-bag" aria-hidden="true"></i>
                        <?= $banniere && $banniere['texte_bouton'] ? Html::echapper($banniere['texte_bouton']) : 'Découvrir la boutique' ?>
                        <span aria-hidden="true">→</span>
                    </a>
                    <a class="button button-light" href="<?= Html::echapper(Html::url('/formations')) ?>">
                        <i class="bi bi-play-circle" aria-hidden="true"></i> Explorer nos formations
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="home-statistics" aria-label="Les ressources publiées">
        <div class="container home-statistics-inner">
            <?php foreach ([
                ['produits', 'Produits au catalogue', 'flower1'],
                ['formations', 'Formations publiées', 'mortarboard'],
                ['livres', 'Livres et ressources', 'book-half'],
                ['plantes', 'Fiches de plantes', 'people'],
                ['conseils', 'Conseils disponibles', 'shield-check'],
            ] as [$cleStatistique, $libelleStatistique, $iconeStatistique]): ?>
                <div class="home-statistic">
                    <i class="bi bi-<?= Html::echapper($iconeStatistique) ?>" aria-hidden="true"></i>
                    <span><strong><?= number_format((int) $statistiquesAccueil[$cleStatistique], 0, ',', ' ') ?></strong><small><?= Html::echapper($libelleStatistique) ?></small></span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="home-univers" id="boutique" aria-labelledby="home-univers-title">
        <div class="container home-univers-panel">
            <div class="home-section-heading">
                <div><p class="eyebrow"><span class="eyebrow-line"></span> Nos espaces</p><h2 id="home-univers-title">Explorez nos univers</h2></div>
                <div class="home-carousel-controls" aria-label="Faire défiler les univers">
                    <button type="button" data-univers-prev aria-label="Univers précédents"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
                    <button type="button" data-univers-next aria-label="Univers suivants"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
                </div>
            </div>
            <div class="home-univers-grid" data-univers-grid>
                <?php foreach ($universAccueil as $univers): ?>
                    <a class="home-univers-card" href="<?= Html::echapper($univers['url']) ?>">
                        <span class="home-univers-image<?= !empty($univers['image']) ? ' has-image' : '' ?>">
                            <?php if (!empty($univers['image'])): ?>
                                <img src="<?= Html::echapper(Html::url($univers['image'])) ?>" alt="" loading="lazy" decoding="async">
                            <?php else: ?>
                                <i class="bi bi-<?= Html::echapper($univers['icone']) ?>" aria-hidden="true"></i>
                                <span class="home-univers-orbit" aria-hidden="true"></span>
                            <?php endif; ?>
                        </span>
                        <span class="home-univers-copy"><strong><?= Html::echapper($univers['titre']) ?></strong><small><?= Html::echapper($univers['description']) ?></small></span>
                        <i class="bi bi-arrow-right home-univers-arrow" aria-hidden="true"></i>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php if (empty($donnees['categories'])): ?><p class="home-catalog-empty-note">Les catégories de la boutique seront affichées ici dès leur publication.</p><?php endif; ?>
        </div>
    </section>

    <section class="home-feature-showcase" aria-label="Nos sélections et actualités">
        <div class="container home-feature-grid">
            <?php $formationVedette = $donnees['formations'][0] ?? null; ?>
            <article class="home-learning-feature">
                <?php if ($formationVedette && !empty($formationVedette['image'])): ?>
                    <img class="home-learning-image" src="<?= Html::echapper(Html::url($formationVedette['image'])) ?>" alt="" loading="lazy" decoding="async">
                <?php else: ?>
                    <span class="home-learning-illustration" aria-hidden="true"><i class="bi bi-mortarboard"></i></span>
                <?php endif; ?>
                <div class="home-learning-overlay" aria-hidden="true"></div>
                <div class="home-learning-content">
                    <p class="home-feature-kicker">L’Académie</p>
                    <h2>Nos formations<br>en vedette</h2>
                    <?php if ($formationVedette): ?><p class="home-feature-title"><?= Html::echapper($formationVedette['titre']) ?></p><?php endif; ?>
                    <a class="home-gold-button" href="<?= Html::echapper(Html::url('/formations')) ?>">Voir les formations <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </div>
            </article>

            <section class="home-popular-products" id="produits-populaires" aria-labelledby="home-products-title">
                <div class="home-feature-title-row">
                    <div><p class="eyebrow"><span class="eyebrow-line"></span> La boutique</p><h2 id="home-products-title">Produits populaires</h2></div>
                    <a href="<?= Html::echapper(Html::url('/boutique')) ?>">Voir tout <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </div>
                <?php if (!empty($donnees['produits'])): ?>
                    <div class="home-popular-grid">
                        <?php foreach (array_slice($donnees['produits'], 0, 3) as $produit): ?>
                            <?php $urlProduitAccueil = Html::url('/produit/' . rawurlencode($produit['slug'])); ?>
                            <article class="home-popular-card">
                                <a class="home-popular-image" href="<?= Html::echapper($urlProduitAccueil) ?>">
                                    <?php if (!empty($produit['chemin_image'])): ?>
                                        <img src="<?= Html::echapper(Html::url($produit['chemin_image'])) ?>" alt="<?= Html::echapper($produit['texte_alternatif'] ?: $produit['nom']) ?>" loading="lazy" decoding="async">
                                    <?php else: ?><i class="bi bi-flower1" aria-hidden="true"></i><?php endif; ?>
                                    <?php if (!empty($produit['prix_promotionnel']) && (float) $produit['prix_promotionnel'] < (float) $produit['prix_vente']): ?><span class="home-product-badge">Promotion</span>
                                    <?php elseif (strtotime($produit['created_at']) >= strtotime('-30 days')): ?><span class="home-product-badge is-new">Nouveau</span><?php endif; ?>
                                </a>
                                <div class="home-popular-copy">
                                    <small><?= Html::echapper($produit['categorie_nom']) ?></small>
                                    <h3><a href="<?= Html::echapper($urlProduitAccueil) ?>"><?= Html::echapper($produit['nom']) ?></a></h3>
                                    <p class="home-product-price">
                                        <?php if (!empty($produit['prix_promotionnel']) && (float) $produit['prix_promotionnel'] < (float) $produit['prix_vente']): ?>
                                            <strong><?= number_format((float) $produit['prix_promotionnel'], 0, ',', ' ') ?> FCFA</strong>
                                            <del><?= number_format((float) $produit['prix_vente'], 0, ',', ' ') ?> FCFA</del>
                                        <?php else: ?><strong><?= number_format((float) $produit['prix_vente'], 0, ',', ' ') ?> FCFA</strong><?php endif; ?>
                                    </p>
                                    <form class="add-to-cart-form" action="<?= Html::echapper(Html::url('/panier/ajouter')) ?>" method="post">
                                        <input type="hidden" name="produit_id" value="<?= (int) $produit['id'] ?>">
                                        <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                                        <button type="submit" aria-label="Ajouter <?= Html::echapper($produit['nom']) ?> au panier" <?= (int) $produit['stock_disponible'] < 1 && $produit['type_produit'] === 'physique' ? 'disabled' : '' ?>>
                                            <i class="bi bi-cart-plus" aria-hidden="true"></i>
                                            <span class="visually-hidden">Ajouter au panier</span>
                                        </button>
                                    </form>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="home-products-empty"><i class="bi bi-basket2" aria-hidden="true"></i><p>Les produits sélectionnés par l’équipe apparaîtront ici.</p><a href="<?= Html::echapper(Html::url('/boutique')) ?>">Découvrir la boutique <span aria-hidden="true">→</span></a></div>
                <?php endif; ?>
            </section>

            <section class="home-newsletter" id="newsletter" aria-labelledby="home-newsletter-title">
                <i class="bi bi-send home-newsletter-mark" aria-hidden="true"></i>
                <p class="home-feature-kicker">La lettre verte</p>
                <h2 id="home-newsletter-title">Restons connectés à la nature</h2>
                <p>Recevez nos conseils, nos nouveautés et nos actualités directement dans votre boîte mail.</p>
                <form class="newsletter-form" action="<?= Html::echapper(Html::url('/newsletter')) ?>" method="post">
                    <label class="visually-hidden" for="newsletter-email">Votre adresse courriel</label>
                    <div class="newsletter-input-row">
                        <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                        <label class="newsletter-trap" aria-hidden="true">Ne pas remplir<input type="text" name="site_web" tabindex="-1" autocomplete="off"></label>
                        <input id="newsletter-email" name="email" type="email" autocomplete="email" placeholder="Votre adresse e-mail" required>
                        <button type="submit" aria-label="S'inscrire à la newsletter"><span class="newsletter-button-label">S’abonner</span><i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                    </div>
                    <?php if ($messageNewsletter): ?>
                        <p class="form-message form-message-<?= Html::echapper($messageNewsletter['type']) ?>" role="<?= $messageNewsletter['type'] === 'erreur' ? 'alert' : 'status' ?>"><?= Html::echapper($messageNewsletter['texte']) ?></p>
                    <?php endif; ?>
                    <p class="form-privacy">Vous pourrez vous désinscrire à tout moment.</p>
                </form>
            </section>
        </div>
    </section>

    <?php if ($termeRecherche !== ''): ?>
        <section class="search-results-section section-pad" id="recherche" data-global-search-results>
            <div class="container">
                <p class="eyebrow"><span class="eyebrow-line"></span> Recherche</p>
                <h2>Résultats pour <em>« <?= Html::echapper($termeRecherche) ?> »</em></h2>
                <?php
                $tousLesResultats = array_merge(...array_values($resultatsRecherche));
                ?>
                <?php if ($tousLesResultats): ?>
                    <div class="search-results-grid">
                        <?php foreach ($tousLesResultats as $resultat): ?>
                            <article class="search-result-card">
                                <span><?= Html::echapper($resultat['type']) ?></span>
                                <h3><?= Html::echapper($resultat['titre']) ?></h3>
                                <?php if (!empty($resultat['detail'])): ?><p><?= Html::echapper($resultat['detail']) ?></p><?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="empty-note">Aucun contenu publié ne correspond à cette recherche.</p>
                <?php endif; ?>
            </div>
        </section>
    <?php else: ?>
        <section class="search-results-section section-pad" id="recherche" data-global-search-results hidden></section>
    <?php endif; ?>

    <section class="intro-section section-pad" id="pharmacie">
        <div class="container intro-grid">
            <div class="intro-visual">
                <?php if (!empty($donnees['presentation']['image_couverture'])): ?>
                    <img src="<?= Html::echapper(Html::url($donnees['presentation']['image_couverture'])) ?>" alt="" loading="lazy">
                <?php else: ?>
                    <div class="intro-visual-placeholder" aria-hidden="true">✳</div>
                <?php endif; ?>
            </div>
            <div>
                <p class="eyebrow"><span class="eyebrow-line"></span> Une approche qui vous ressemble</p>
                <h2><?= !empty($donnees['presentation']['titre']) ? Html::echapper($donnees['presentation']['titre']) : 'Votre partenaire pour un bien-être au naturel' ?></h2>
                <div class="intro-text">
                    <?php if (!empty($donnees['presentation']['contenu'])): ?>
                        <p><?= Html::texte($donnees['presentation']['contenu']) ?></p>
                    <?php else: ?>
                        <p>La Pharmacie Verte réunit des produits naturels, des ressources sur les plantes et des formations dédiées à la transmission des savoirs.</p>
                    <?php endif; ?>
                    <a class="text-link text-link-green" href="#contact">Nous contacter <span aria-hidden="true">↗</span></a>
                </div>
            </div>
        </div>
        <div class="container values-row">
            <article class="value-item">
                <span class="value-number">01</span>
                <div><h3>Choix éclairés</h3><p>Des informations claires pour mieux explorer les produits et les plantes.</p></div>
            </article>
            <article class="value-item">
                <span class="value-number">02</span>
                <div><h3>Savoirs partagés</h3><p>Des articles et des formations pour apprendre à son rythme.</p></div>
            </article>
            <article class="value-item">
                <span class="value-number">03</span>
                <div><h3>Une expérience simple</h3><p>Retrouvez boutique, contenus et apprentissage dans un même espace.</p></div>
            </article>
        </div>
    </section>

    <?php if ($donnees['banniere_promo']): ?>
        <section class="promotion-banner">
            <img src="<?= Html::echapper(Html::url($donnees['banniere_promo']['image'])) ?>" alt="" loading="lazy">
            <div class="promotion-overlay"></div>
            <div class="container promotion-content">
                <p class="eyebrow eyebrow-light"><span class="eyebrow-line"></span> La Pharmacie Verte</p>
                <h2><?= Html::echapper($donnees['banniere_promo']['titre']) ?></h2>
                <?php if (!empty($donnees['banniere_promo']['sous_titre'])): ?>
                    <p><?= Html::echapper($donnees['banniere_promo']['sous_titre']) ?></p>
                <?php endif; ?>
                <?php if (!empty($donnees['banniere_promo']['texte_bouton'])): ?>
                    <a class="button button-light" href="<?= Html::echapper(Html::url($lienPromotion)) ?>"><?= Html::echapper($donnees['banniere_promo']['texte_bouton']) ?> <span aria-hidden="true">↗</span></a>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <section class="botanical-section section-pad" id="sante-naturelle" data-three-root>
        <div class="three-scene three-scene-botanical" data-three-scene="home-botanical" aria-hidden="true"></div>
        <div class="container botanical-grid">
            <div class="botanical-copy">
                <p class="eyebrow eyebrow-light"><span class="eyebrow-line"></span> Santé naturelle</p>
                <h2>Les plantes ont<br>tant à <em>nous apprendre.</em></h2>
                <p>Explorez notre encyclopédie et découvrez les usages traditionnels, les précautions et les connaissances disponibles autour des plantes.</p>
                <a class="button button-light" href="#plantes">Explorer les plantes <span aria-hidden="true">↗</span></a>
                <div class="botanical-ornament" aria-hidden="true">❧</div>
            </div>
            <div class="plant-list" id="plantes">
                <?php if ($donnees['plantes']): ?>
                    <?php foreach ($donnees['plantes'] as $index => $plante): ?>
                        <article class="plant-row">
                            <?php if (!empty($plante['image'])): ?>
                                <img class="plant-image" src="<?= Html::echapper(Html::url($plante['image'])) ?>" alt="<?= Html::echapper($plante['nom_courant']) ?>" loading="lazy">
                            <?php else: ?>
                                <span class="plant-index">0<?= $index + 1 ?></span>
                            <?php endif; ?>
                            <div><h3><?= Html::echapper($plante['nom_courant']) ?></h3>
                                <?php if (!empty($plante['nom_scientifique'])): ?><p class="plant-latin"><?= Html::echapper($plante['nom_scientifique']) ?></p><?php endif; ?>
                                <p><?= Html::echapper(Html::extrait($plante['description'], 115)) ?><?= strlen(strip_tags((string) $plante['description'])) > 115 ? '…' : '' ?></p>
                                <?php if (!empty($plante['precautions']) || !empty($plante['contre_indications'])): ?>
                                    <details class="plant-safety">
                                        <summary>Précautions d'utilisation</summary>
                                        <?php if (!empty($plante['precautions'])): ?><p><?= Html::texte($plante['precautions']) ?></p><?php endif; ?>
                                        <?php if (!empty($plante['contre_indications'])): ?><p><?= Html::texte($plante['contre_indications']) ?></p><?php endif; ?>
                                    </details>
                                <?php endif; ?>
                            </div>
                            <span class="plant-arrow" aria-hidden="true">↗</span>
                        </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="empty-note empty-note-light">Les fiches de plantes publiées apparaîtront dans cet espace.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section class="academy-section section-pad" id="academie" data-three-root>
        <div class="three-scene three-scene-academy" data-three-scene="home-academy" aria-hidden="true"></div>
        <div class="container">
            <div class="section-heading">
                <div><p class="eyebrow"><span class="eyebrow-line"></span> L'Académie</p><h2>Apprendre et <em>transmettre</em></h2></div>
                <a class="text-link text-link-green" href="#formations">Toutes les formations <span aria-hidden="true">↗</span></a>
            </div>
            <div class="academy-intro">
                <p>Des parcours pour approfondir vos connaissances et développer de nouvelles compétences autour de la santé naturelle.</p>
                <span class="academy-mark" aria-hidden="true">PV<span>ACADEMIE</span></span>
            </div>
            <?php if ($donnees['formations']): ?>
                <div class="course-grid" id="formations">
                    <?php foreach ($donnees['formations'] as $formation): ?>
                        <article class="course-card">
                            <?php if (!empty($formation['image'])): ?>
                                <img src="<?= Html::echapper(Html::url($formation['image'])) ?>" alt="" loading="lazy">
                            <?php else: ?><div class="course-placeholder" aria-hidden="true">✳</div><?php endif; ?>
                            <div class="course-details">
                                <span class="course-type"><?= Html::echapper(str_replace('_', ' ', $formation['type_formation'])) ?></span>
                                <h3><?= Html::echapper($formation['titre']) ?></h3>
                                <p><?= Html::echapper(Html::extrait($formation['description'], 125)) ?></p>
                                <div class="course-meta">
                                    <span><?= (int) $formation['duree_heures'] ?> h</span>
                                    <?php if (!empty($formation['niveau'])): ?><span><?= Html::echapper($formation['niveau']) ?></span><?php endif; ?>
                                    <strong><?= (float) $formation['prix'] > 0 ? number_format((float) $formation['prix'], 0, ',', ' ') . ' FCFA' : 'Gratuit' ?></strong>
                                </div>
                                <?php if (!empty($formation['prochaine_session'])): ?>
                                    <p class="course-session">Prochaine session : <?= Html::echapper(date('d.m.Y', strtotime($formation['prochaine_session']))) ?></p>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="empty-note" id="formations">Les prochaines formations seront présentées ici dès leur publication.</p>
            <?php endif; ?>
        </div>
    </section>

    <section class="library-section section-pad" id="bibliotheque" data-three-root>
        <div class="three-scene three-scene-library" data-three-scene="home-library" aria-hidden="true"></div>
        <div class="container">
            <div class="section-heading">
                <div><p class="eyebrow"><span class="eyebrow-line"></span> La bibliothèque</p><h2>Enrichissez vos <em>connaissances</em></h2></div>
                <a class="text-link text-link-green" href="<?= Html::echapper(Html::url('/bibliotheque')) ?>">Tous les livres <span aria-hidden="true">↗</span></a>
            </div>
            <?php if ($donnees['livres']): ?>
                <div class="book-grid">
                    <?php foreach ($donnees['livres'] as $livre): ?>
                        <article class="book-card reveal">
                            <?php if (!empty($livre['couverture'])): ?>
                                <a href="<?= Html::echapper(Html::url('/livre/' . rawurlencode($livre['slug']))) ?>"><img src="<?= Html::echapper(Html::url($livre['couverture'])) ?>" alt="Couverture de <?= Html::echapper($livre['titre']) ?>" loading="lazy"></a>
                            <?php else: ?>
                                <a href="<?= Html::echapper(Html::url('/livre/' . rawurlencode($livre['slug']))) ?>" class="book-cover-placeholder" aria-label="Découvrir <?= Html::echapper($livre['titre']) ?>"><span>LA PHARMACIE VERTE</span><strong><?= Html::echapper($livre['titre']) ?></strong></a>
                            <?php endif; ?>
                            <div class="book-info">
                                <?php if (!empty($livre['collection'])): ?><span class="book-collection"><?= Html::echapper($livre['collection']) ?></span><?php endif; ?>
                                <h3><a href="<?= Html::echapper(Html::url('/livre/' . rawurlencode($livre['slug']))) ?>"><?= Html::echapper($livre['titre']) ?></a></h3>
                                <p class="book-author"><?= Html::echapper($livre['auteur']) ?></p>
                                <p><?= Html::echapper(Html::extrait($livre['description'], 115)) ?></p>
                                <div class="book-bottom">
                                    <span><?= Html::echapper(ucfirst($livre['type_livre'])) ?></span>
                                    <strong><?= (float) $livre['prix'] > 0 ? number_format((float) $livre['prix'], 0, ',', ' ') . ' FCFA' : 'Gratuit' ?></strong>
                                </div>
                                <a class="text-link text-link-green" href="<?= Html::echapper(Html::url('/livre/' . rawurlencode($livre['slug']))) ?>">Voir le livre <span aria-hidden="true">↗</span></a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="empty-note">Les ouvrages et collections publiés apparaîtront ici.</p>
            <?php endif; ?>
        </div>
    </section>

    <section class="news-section section-pad" id="actualites" data-three-root>
        <div class="three-scene three-scene-editorial" data-three-scene="home-news" aria-hidden="true"></div>
        <div class="container">
            <div class="section-heading">
                <div><p class="eyebrow"><span class="eyebrow-line"></span> Le journal</p><h2>Conseils et <em>actualités</em></h2></div>
                <a class="text-link text-link-green" href="<?= Html::echapper(Html::url('/actualites')) ?>">Toutes les actualités <span aria-hidden="true">↗</span></a>
            </div>
            <?php if ($donnees['articles']): ?>
                <div class="news-grid">
                    <?php foreach ($donnees['articles'] as $article): ?>
                        <article class="news-card">
                            <?php $urlArticle = (int) ($article['est_sante'] ?? 0) === 1
                                ? '/sante-naturelle/conseil/' . rawurlencode($article['slug'])
                                : '/actualite/' . rawurlencode($article['slug']); ?>
                            <a class="news-image" href="<?= Html::echapper(Html::url($urlArticle)) ?>">
                                <?php if (!empty($article['image'])): ?><img src="<?= Html::echapper(Html::url($article['image'])) ?>" alt="" loading="lazy">
                                <?php else: ?><span aria-hidden="true">Le journal<br>du naturel</span><?php endif; ?>
                            </a>
                            <div class="news-copy">
                                <time><?= !empty($article['date_publication']) ? Html::echapper(date('d.m.Y', strtotime($article['date_publication']))) : 'Actualité' ?></time>
                                <?php if (!empty($article['categorie'])): ?><span class="news-category"><?= Html::echapper($article['categorie']) ?></span><?php endif; ?>
                                <h3><a href="<?= Html::echapper(Html::url($urlArticle)) ?>"><?= Html::echapper($article['titre']) ?></a></h3>
                                <p><?= Html::echapper(Html::extrait($article['resume'], 130)) ?></p>
                                <?php if (!empty($article['auteur'])): ?><small class="news-author">Par <?= Html::echapper($article['auteur']) ?></small><?php endif; ?>
                                <a class="text-link text-link-green" href="<?= Html::echapper(Html::url($urlArticle)) ?>">Lire l’article <span aria-hidden="true">↗</span></a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="empty-note">Les articles et conseils seront publiés dans cet espace.</p>
            <?php endif; ?>
        </div>
    </section>

    <section class="home-events section-pad" id="evenements">
        <div class="container">
            <div class="section-heading">
                <div><p class="eyebrow"><span class="eyebrow-line"></span> Rencontres et ateliers</p><h2>Les prochains <em>rendez-vous</em></h2></div>
                <a class="text-link text-link-green" href="<?= Html::echapper(Html::url('/evenements')) ?>">Tous les événements <span aria-hidden="true">↗</span></a>
            </div>
            <?php if ($evenementsAccueil): ?>
                <div class="home-event-grid">
                    <?php foreach ($evenementsAccueil as $evenementAccueil): ?>
                        <?php $urlEvenementAccueil = Html::url('/evenement/' . rawurlencode($evenementAccueil['slug'])); ?>
                        <?php $moisAccueil = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'][(int) date('n', strtotime($evenementAccueil['date_debut'])) - 1]; ?>
                        <article class="home-event-card">
                            <a class="home-event-visual" href="<?= Html::echapper($urlEvenementAccueil) ?>" aria-label="Découvrir <?= Html::echapper($evenementAccueil['titre']) ?>">
                                <?php if (!empty($evenementAccueil['image'])): ?>
                                    <img src="<?= Html::echapper(Html::url($evenementAccueil['image'])) ?>" alt="" loading="lazy">
                                <?php else: ?>
                                    <span class="home-event-art" aria-hidden="true"><i></i><b></b><small>La Pharmacie Verte</small></span>
                                <?php endif; ?>
                                <time datetime="<?= Html::echapper($evenementAccueil['date_debut']) ?>">
                                    <strong><?= Html::echapper(date('d', strtotime($evenementAccueil['date_debut']))) ?></strong>
                                    <span><?= Html::echapper($moisAccueil) ?></span>
                                </time>
                            </a>
                            <div class="home-event-copy">
                                <p class="home-event-meta">
                                    <?= Html::echapper(date('d/m/Y · H:i', strtotime($evenementAccueil['date_debut']))) ?>
                                    <?php if (!empty($evenementAccueil['lieu'])): ?><span>·</span><?= Html::echapper($evenementAccueil['lieu']) ?><?php endif; ?>
                                    <strong><?= (float) $evenementAccueil['prix'] > 0 ? number_format((float) $evenementAccueil['prix'], 0, ',', ' ') . ' FCFA' : 'Gratuit' ?></strong>
                                </p>
                                <h3><a href="<?= Html::echapper($urlEvenementAccueil) ?>"><?= Html::echapper($evenementAccueil['titre']) ?></a></h3>
                                <p><?= Html::echapper(Html::extrait((string) $evenementAccueil['description'], 120)) ?></p>
                                <a class="text-link text-link-green" href="<?= Html::echapper($urlEvenementAccueil) ?>">Découvrir <span aria-hidden="true">↗</span></a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="home-events-empty">
                    <span class="home-event-art" aria-hidden="true"><i></i><b></b><small>La Pharmacie Verte</small></span>
                    <div><p class="eyebrow"><span class="eyebrow-line"></span> À venir</p><h3>Des moments pour apprendre et partager.</h3><p>Les rendez-vous publiés par l’équipe seront présentés ici.</p></div>
                    <a class="button button-outline" href="<?= Html::echapper(Html::url('/evenements')) ?>">Découvrir les événements <span aria-hidden="true">↗</span></a>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <?php if ($donnees['temoignages']): ?>
        <section class="testimonials-section section-pad" id="temoignages">
            <div class="container">
                <div class="section-heading">
                    <div><p class="eyebrow"><span class="eyebrow-line"></span> Ils nous font confiance</p><h2>Vos mots nous <em>inspirent</em></h2></div>
                </div>
                <div class="testimonial-controls">
                    <button type="button" class="carousel-control" data-carousel-prev aria-label="Témoignage précédent">←</button>
                    <button type="button" class="carousel-control" data-carousel-next aria-label="Témoignage suivant">→</button>
                </div>
                <div class="testimonial-grid" data-testimonial-carousel>
                    <?php foreach ($donnees['temoignages'] as $temoignage): ?>
                        <figure class="testimonial-card">
                            <?php if (!empty($temoignage['note'])): ?><div class="rating" aria-label="Note : <?= (int) $temoignage['note'] ?> sur 5"><?= str_repeat('★', (int) $temoignage['note']) ?><?= str_repeat('☆', 5 - (int) $temoignage['note']) ?></div><?php endif; ?>
                            <blockquote>“<?= Html::echapper($temoignage['contenu']) ?>”</blockquote>
                            <figcaption>
                                <?php if (!empty($temoignage['photo'])): ?><img src="<?= Html::echapper(Html::url($temoignage['photo'])) ?>" alt="" loading="lazy"><?php endif; ?>
                                <?= Html::echapper($temoignage['nom_affiche']) ?>
                            </figcaption>
                        </figure>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <section class="contact-section section-pad" id="contact">
        <div class="container contact-grid">
            <div class="contact-copy">
                <p class="eyebrow"><span class="eyebrow-line"></span> Nous trouver</p>
                <h2>Restons en <em>contact.</em></h2>
                <p>Une question sur nos produits ou nos services ? Retrouvez nos coordonnées et nos horaires ci-dessous.</p>
                <a class="button button-dark" href="<?= $emailContact !== '' ? 'mailto:' . Html::echapper($emailContact) : ($lienWhatsApp !== '' ? Html::echapper($lienWhatsApp) : '#newsletter') ?>">
                    Nous contacter <span aria-hidden="true">↗</span>
                </a>
            </div>
            <div class="contact-details">
                <?php if (!empty($parametres['contact.adresse'])): ?>
                    <div><span>Adresse</span><p><?= Html::echapper($parametres['contact.adresse']) ?><?= !empty($parametres['contact.ville']) ? ', ' . Html::echapper($parametres['contact.ville']) : '' ?></p></div>
                <?php endif; ?>
                <?php if ($telephone !== ''): ?><div><span>Téléphone</span><p><a href="tel:<?= Html::echapper($telephoneLien) ?>"><?= Html::echapper($telephone) ?></a></p></div><?php endif; ?>
                <?php if ($emailContact !== ''): ?><div><span>Courriel</span><p><a href="mailto:<?= Html::echapper($emailContact) ?>"><?= Html::echapper($emailContact) ?></a></p></div><?php endif; ?>
                <?php if (!empty($parametres['contact.horaires'])): ?><div><span>Horaires d'ouverture</span><p><?= Html::texte($parametres['contact.horaires']) ?></p></div><?php endif; ?>
                <?php if ($lienWhatsApp !== ''): ?><a class="whatsapp-link" href="<?= Html::echapper($lienWhatsApp) ?>" target="_blank" rel="noopener noreferrer">Écrire sur WhatsApp <span aria-hidden="true">↗</span></a><?php endif; ?>
            </div>
            <?php if ($lienCarte !== ''): ?>
                <div class="contact-map">
                    <iframe src="<?= Html::echapper($lienCarte) ?>" title="Localisation de La Pharmacie Verte" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="home-reassurance" aria-label="Les services de La Pharmacie Verte">
        <div class="container home-reassurance-grid">
            <a href="<?= Html::echapper(Html::url('/boutique')) ?>"><i class="bi bi-bag-heart" aria-hidden="true"></i><span><strong>Produits naturels</strong><small>Découvrez notre boutique</small></span></a>
            <a href="<?= Html::echapper(Html::url('/formations')) ?>"><i class="bi bi-mortarboard" aria-hidden="true"></i><span><strong>Apprendre autrement</strong><small>Explorez nos formations</small></span></a>
            <a href="<?= Html::echapper(Html::url('/sante-naturelle')) ?>"><i class="bi bi-flower1" aria-hidden="true"></i><span><strong>Connaître les plantes</strong><small>Consultez notre encyclopédie</small></span></a>
            <a href="<?= Html::echapper(Html::url('/contact')) ?>"><i class="bi bi-headset" aria-hidden="true"></i><span><strong>Service client</strong><small>À votre écoute</small></span></a>
        </div>
    </section>
</main>

<?php require dirname(__DIR__) . '/partials/footer-public.php'; ?>
<div class="site-notification" data-notification role="status" aria-live="polite"></div>
