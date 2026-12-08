<?php

use App\Helpers\Html;

$articlesPanier = $articlesPanier ?? [];
$articlesLivresPanier = $articlesLivresPanier ?? [];
$nombreArticlesPanier = (int) ($nombreArticlesPanier ?? 0);
$nombreArticles = static fn(array $articles): int => count($articles);
$typeLivreLabel = static fn(string $type): string => match ($type) {
    'physique' => 'Livre physique',
    'numerique' => 'Livre numérique',
    default => 'Format au choix',
};
$logoSource = '/assets/images/logo-pharmacie-verte.png';
?>
<a class="skip-link" href="#contenu">Aller au contenu</a>
<header class="cart-topbar">
    <div class="container cart-topbar__inner">
        <a class="cart-brand" href="<?= Html::echapper(Html::url('/')) ?>" aria-label="La Pharmacie Verte, accueil">
            <img src="<?= Html::echapper(Html::url($logoSource)) ?>" alt="La Pharmacie Verte">
        </a>
        <div class="cart-topbar__secure">
            <span class="cart-secure-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M7 10V7a5 5 0 0 1 10 0v3M5.5 10h13v10h-13zM12 14v2"/></svg>
            </span>
            <span>Votre sélection, en toute simplicité</span>
        </div>
        <a class="cart-continue-link" href="<?= Html::echapper(Html::url('/boutique')) ?>">
            <span aria-hidden="true">←</span> Continuer mes achats
        </a>
    </div>
</header>

<main class="cart-page" id="contenu">
    <div class="container cart-page__container">
        <nav class="cart-breadcrumbs" aria-label="Fil d’Ariane">
            <ol>
                <li><a href="<?= Html::echapper(Html::url('/')) ?>">Accueil</a></li>
                <li><a href="<?= Html::echapper(Html::url('/boutique')) ?>">Boutique</a></li>
                <li aria-current="page">Panier</li>
            </ol>
        </nav>

        <section class="cart-intro">
            <div class="cart-intro__copy">
                <p class="cart-eyebrow"><span aria-hidden="true"></span> Votre sélection</p>
                <h1>Mon panier</h1>
                <p class="cart-intro__subtitle">
                    Retrouvez ici les produits et les livres que vous avez choisis.
                </p>
                <p class="cart-intro__count" role="status" aria-live="polite">
                    <strong data-cart-item-count><?= $nombreArticlesPanier ?></strong>
                    <span data-cart-item-count-label><?= $nombreArticlesPanier === 1 ? 'article sélectionné' : 'articles sélectionnés' ?></span>
                </p>
            </div>
            <div class="cart-botanical-art" aria-hidden="true">
                <svg viewBox="0 0 220 170" fill="none">
                    <path d="M110 158c2-42-2-83-8-126m8 85c-27-23-50-31-79-29m81 15c23-23 45-34 74-36M101 79C81 57 70 39 66 17m40 64c18-27 31-49 37-72" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
                    <path d="M31 88c19-20 45-22 75-1-18 25-46 31-75 1Zm77 15c19-28 47-37 77-22-15 29-44 42-77 22ZM65 17c24 9 40 31 42 61C77 72 61 49 65 17Zm41 65c6-30 27-52 57-58 2 31-19 55-57 58Z" fill="currentColor" fill-opacity=".12" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                    <circle cx="181" cy="31" r="3" fill="currentColor" fill-opacity=".35"/>
                    <circle cx="43" cy="36" r="2" fill="currentColor" fill-opacity=".28"/>
                </svg>
            </div>
        </section>

        <?php if (!empty($_SESSION['message_client'])): ?>
            <div class="cart-notice" role="status">
                <span class="cart-notice__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M12 8v5m0 3h.01M10.3 3.8 2.8 17a2 2 0 0 0 1.8 3h14.8a2 2 0 0 0 1.8-3l-7.5-13.2a2 2 0 0 0-3.4 0Z"/></svg>
                </span>
                <p><?= Html::echapper($_SESSION['message_client']) ?></p>
            </div>
            <?php unset($_SESSION['message_client']); ?>
        <?php endif; ?>

        <?php if ($articlesPanier || $articlesLivresPanier): ?>
            <div class="cart-content-grid">
                <section class="cart-items" aria-labelledby="cart-items-title">
                    <div class="cart-section-heading">
                        <div>
                            <p class="cart-eyebrow">Prêts à vous accompagner</p>
                            <h2 id="cart-items-title">Vos articles</h2>
                        </div>
                        <span class="cart-section-count"><?= $nombreArticlesPanier ?> <?= $nombreArticlesPanier === 1 ? 'article' : 'articles' ?></span>
                    </div>

                    <?php if ($articlesPanier): ?>
                        <div class="cart-group-label">
                            <span class="cart-group-label__icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24"><path d="M4 8h16l-1.4 12H5.4L4 8Zm4 0a4 4 0 0 1 8 0M9 12v4m6-4v4"/></svg>
                            </span>
                            <div><h3>Produits de la boutique</h3><span><?= $nombreArticles($articlesPanier) ?> <?= $nombreArticles($articlesPanier) === 1 ? 'produit' : 'produits' ?></span></div>
                        </div>

                        <div class="cart-item-list">
                            <?php foreach ($articlesPanier as $article): ?>
                                <?php
                                $ligneId = (int) $article['ligne_id'];
                                $quantite = (int) $article['quantite'];
                                $prixUnitaire = (float) $article['prix_unitaire'];
                                $stockDisponible = max(0, (int) $article['stock_disponible']);
                                $ruptureStock = $article['type_produit'] === 'physique' && $stockDisponible === 0;
                                $quantiteMax = $article['type_produit'] === 'physique'
                                    ? min(99, max(1, $stockDisponible))
                                    : 99;
                                $referenceProduit = is_string($article['reference'] ?? null) && $article['reference'] !== ''
                                    ? $article['reference']
                                    : 'PROD-' . (int) $article['produit_id'];
                                $prixOriginal = is_numeric($article['prix_original'] ?? null)
                                    ? (float) $article['prix_original']
                                    : null;
                                ?>
                                <article class="cart-item" data-cart-item data-cart-group="boutique" data-currency="FCFA" data-unit-price="<?= Html::echapper((string) $prixUnitaire) ?>">
                                    <?php if (!empty($article['slug'])): ?>
                                        <a class="cart-item__visual" href="<?= Html::echapper(Html::url('/produit/' . rawurlencode((string) $article['slug']))) ?>" aria-label="Voir <?= Html::echapper($article['nom']) ?>">
                                    <?php else: ?>
                                        <div class="cart-item__visual">
                                    <?php endif; ?>
                                        <?php if (!empty($article['chemin_image'])): ?>
                                            <img src="<?= Html::echapper(Html::url($article['chemin_image'])) ?>" alt="<?= Html::echapper($article['texte_alternatif'] ?: $article['nom']) ?>" loading="lazy">
                                        <?php else: ?>
                                            <span class="cart-item__placeholder">
                                                <svg viewBox="0 0 72 72"><path d="M35 61c1-16-1-31-4-48m5 33C25 36 17 33 8 34m30 7c9-9 17-13 28-14M31 25c-8-7-11-13-12-19m20 19c7-10 12-18 15-27" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M8 34c8-8 17-8 27 1-7 9-17 11-27-1Zm30 7c8-10 17-13 27-8-5 11-15 15-27 8ZM19 6c9 3 14 11 15 22-11-2-17-10-15-22Zm20 19c2-11 10-19 21-21 1 11-7 20-21 21Z" fill="currentColor" fill-opacity=".16" stroke="currentColor" stroke-width="1.2" stroke-linejoin="round"/></svg>
                                            </span>
                                        <?php endif; ?>
                                    <?php if (!empty($article['slug'])): ?></a><?php else: ?></div><?php endif; ?>
                                    <div class="cart-item__details">
                                        <div class="cart-item__badges">
                                            <?php if (!empty($article['categorie_nom'])): ?><span><?= Html::echapper($article['categorie_nom']) ?></span><?php endif; ?>
                                            <span><?= $article['type_produit'] === 'numerique' ? 'Accès numérique' : 'Produit' ?></span>
                                        </div>
                                        <h3>
                                            <?php if (!empty($article['slug'])): ?>
                                                <a href="<?= Html::echapper(Html::url('/produit/' . rawurlencode((string) $article['slug']))) ?>"><?= Html::echapper($article['nom']) ?></a>
                                            <?php else: ?>
                                                <?= Html::echapper($article['nom']) ?>
                                            <?php endif; ?>
                                        </h3>
                                        <?php if (!empty($article['description'])): ?>
                                            <p class="cart-item__description"><?= Html::echapper(Html::extrait($article['description'], 125)) ?><?= strlen(strip_tags((string) $article['description'])) > 125 ? '…' : '' ?></p>
                                        <?php endif; ?>
                                        <p class="cart-item__reference">Réf. <?= Html::echapper($referenceProduit) ?></p>
                                        <?php if ($ruptureStock): ?>
                                            <p class="cart-item__stock is-unavailable">Cet article n’est plus disponible en stock. Retirez-le pour poursuivre.</p>
                                        <?php elseif ($article['type_produit'] === 'physique'): ?>
                                            <p class="cart-item__stock"><?= $stockDisponible ?> <?= $stockDisponible === 1 ? 'exemplaire disponible' : 'exemplaires disponibles' ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="cart-item__purchase">
                                        <div class="cart-item__price">
                                            <?php if ($prixOriginal !== null): ?><del><?= number_format($prixOriginal, 0, ',', ' ') ?> FCFA</del><?php endif; ?>
                                            <strong><?= number_format($prixUnitaire, 0, ',', ' ') ?> <span>FCFA</span></strong>
                                            <small>Prix unitaire</small>
                                        </div>
                                        <form class="cart-quantity-form" action="<?= Html::echapper(Html::url('/panier/modifier')) ?>" method="post" data-quantity-form>
                                            <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                                            <input type="hidden" name="ligne_id" value="<?= $ligneId ?>">
                                            <label for="quantite-<?= $ligneId ?>">Quantité</label>
                                            <div class="cart-quantity-control">
                                                <button type="button" data-quantity-step="-1" aria-label="Diminuer la quantité de <?= Html::echapper($article['nom']) ?>" <?= $quantite <= 1 || $ruptureStock ? 'disabled' : '' ?>>−</button>
                                                <input id="quantite-<?= $ligneId ?>" type="number" name="quantite" min="1" max="<?= $quantiteMax ?>" value="<?= $quantite ?>" required data-cart-quantity aria-label="Quantité de <?= Html::echapper($article['nom']) ?>">
                                                <button type="button" data-quantity-step="1" aria-label="Augmenter la quantité de <?= Html::echapper($article['nom']) ?>" <?= $quantite >= $quantiteMax || $ruptureStock ? 'disabled' : '' ?>>+</button>
                                            </div>
                                            <span class="cart-quantity-feedback" data-quantity-feedback role="status" aria-live="polite"></span>
                                        </form>
                                        <p class="cart-item__line-total">Sous-total <strong data-line-total><?= number_format((float) $article['total_ligne'], 0, ',', ' ') ?> FCFA</strong></p>
                                    </div>
                                    <form class="cart-remove-form" action="<?= Html::echapper(Html::url('/panier/retirer')) ?>" method="post">
                                        <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                                        <input type="hidden" name="ligne_id" value="<?= $ligneId ?>">
                                        <button class="cart-remove" type="submit" aria-label="Retirer <?= Html::echapper($article['nom']) ?> du panier">
                                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3m-9 0 1 13h10l1-13m-8 4v5m4-5v5"/></svg>
                                            <span>Retirer</span>
                                        </button>
                                    </form>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($articlesLivresPanier): ?>
                        <div class="cart-group-label cart-group-label--books">
                            <span class="cart-group-label__icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v17H6.5A2.5 2.5 0 0 1 4 17.5v-12ZM4 17.5A2.5 2.5 0 0 1 6.5 15H20M8 7h8m-8 4h6"/></svg>
                            </span>
                            <div><h3>Livres de la bibliothèque</h3><span><?= $nombreArticles($articlesLivresPanier) ?> <?= $nombreArticles($articlesLivresPanier) === 1 ? 'livre' : 'livres' ?></span></div>
                        </div>

                        <div class="cart-item-list">
                            <?php foreach ($articlesLivresPanier as $article): ?>
                                <?php
                                $ligneId = (int) $article['ligne_id'];
                                $livreId = (int) $article['livre_id'];
                                $quantite = (int) $article['quantite'];
                                $prixUnitaire = (float) $article['prix'];
                                $quantiteMax = $article['type_livre'] === 'numerique' ? 1 : 99;
                                $formatLivre = (string) $article['type_livre'];
                                ?>
                                <article class="cart-item cart-item--book" data-cart-item data-cart-group="books" data-currency="XOF" data-unit-price="<?= Html::echapper((string) $prixUnitaire) ?>">
                                    <a class="cart-item__visual cart-item__visual--book" href="<?= Html::echapper(Html::url('/livre/' . rawurlencode((string) $article['slug']))) ?>" aria-label="Voir <?= Html::echapper($article['titre']) ?>">
                                        <?php if (!empty($article['couverture'])): ?>
                                            <img src="<?= Html::echapper(Html::url($article['couverture'])) ?>" alt="Couverture de <?= Html::echapper($article['titre']) ?>" loading="lazy">
                                        <?php else: ?>
                                            <span class="cart-item__placeholder">
                                                <svg viewBox="0 0 72 72"><path d="M35 61c1-16-1-31-4-48m5 33C25 36 17 33 8 34m30 7c9-9 17-13 28-14M31 25c-8-7-11-13-12-19m20 19c7-10 12-18 15-27" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M8 34c8-8 17-8 27 1-7 9-17 11-27-1Zm30 7c8-10 17-13 27-8-5 11-15 15-27 8ZM19 6c9 3 14 11 15 22-11-2-17-10-15-22Zm20 19c2-11 10-19 21-21 1 11-7 20-21 21Z" fill="currentColor" fill-opacity=".16" stroke="currentColor" stroke-width="1.2" stroke-linejoin="round"/></svg>
                                            </span>
                                        <?php endif; ?>
                                    </a>
                                    <div class="cart-item__details">
                                        <div class="cart-item__badges">
                                            <?php if (!empty($article['collection'])): ?><span><?= Html::echapper($article['collection']) ?></span><?php endif; ?>
                                            <span><?= Html::echapper($typeLivreLabel($formatLivre)) ?></span>
                                        </div>
                                        <h3><a href="<?= Html::echapper(Html::url('/livre/' . rawurlencode((string) $article['slug']))) ?>"><?= Html::echapper($article['titre']) ?></a></h3>
                                        <p class="cart-item__author">Par <?= Html::echapper($article['auteur']) ?></p>
                                        <?php if (!empty($article['description'])): ?>
                                            <p class="cart-item__description"><?= Html::echapper(Html::extrait($article['description'], 125)) ?><?= strlen(strip_tags((string) $article['description'])) > 125 ? '…' : '' ?></p>
                                        <?php endif; ?>
                                        <p class="cart-item__reference">Réf. LIVRE-<?= $livreId ?></p>
                                        <?php if ($formatLivre === 'mixte'): ?><p class="cart-item__stock">Le format sera choisi à l’étape de commande.</p><?php endif; ?>
                                    </div>
                                    <div class="cart-item__purchase">
                                        <div class="cart-item__price">
                                            <strong><?= number_format($prixUnitaire, 0, ',', ' ') ?> <span>XOF</span></strong>
                                            <small>Prix unitaire</small>
                                        </div>
                                        <form class="cart-quantity-form" action="<?= Html::echapper(Html::url('/panier/livres/modifier')) ?>" method="post" data-quantity-form>
                                            <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                                            <input type="hidden" name="ligne_id" value="<?= $ligneId ?>">
                                            <label for="quantite-livre-<?= $ligneId ?>">Quantité</label>
                                            <div class="cart-quantity-control">
                                                <button type="button" data-quantity-step="-1" aria-label="Diminuer la quantité de <?= Html::echapper($article['titre']) ?>" <?= $quantite <= 1 ? 'disabled' : '' ?>>−</button>
                                                <input id="quantite-livre-<?= $ligneId ?>" type="number" name="quantite" min="1" max="<?= $quantiteMax ?>" value="<?= $quantite ?>" required data-cart-quantity aria-label="Quantité de <?= Html::echapper($article['titre']) ?>">
                                                <button type="button" data-quantity-step="1" aria-label="Augmenter la quantité de <?= Html::echapper($article['titre']) ?>" <?= $quantite >= $quantiteMax ? 'disabled' : '' ?>>+</button>
                                            </div>
                                            <span class="cart-quantity-feedback" data-quantity-feedback role="status" aria-live="polite"></span>
                                        </form>
                                        <p class="cart-item__line-total">Sous-total <strong data-line-total><?= number_format((float) $article['total_ligne'], 0, ',', ' ') ?> XOF</strong></p>
                                    </div>
                                    <form class="cart-remove-form" action="<?= Html::echapper(Html::url('/panier/livres/retirer')) ?>" method="post">
                                        <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                                        <input type="hidden" name="ligne_id" value="<?= $ligneId ?>">
                                        <button class="cart-remove" type="submit" aria-label="Retirer <?= Html::echapper($article['titre']) ?> du panier">
                                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3m-9 0 1 13h10l1-13m-8 4v5m4-5v5"/></svg>
                                            <span>Retirer</span>
                                        </button>
                                    </form>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="cart-return-row">
                        <a href="<?= Html::echapper(Html::url('/boutique')) ?>"><span aria-hidden="true">←</span> Retourner à la boutique</a>
                        <?php if ($articlesLivresPanier): ?><a href="<?= Html::echapper(Html::url('/bibliotheque')) ?>">Explorer la bibliothèque <span aria-hidden="true">↗</span></a><?php endif; ?>
                    </div>
                </section>

                <aside class="cart-summary-panel" aria-labelledby="cart-summary-title">
                    <div class="cart-summary-panel__top">
                        <p class="cart-eyebrow">Un dernier regard</p>
                        <h2 id="cart-summary-title">Récapitulatif</h2>
                    </div>
                    <?php if ($articlesPanier): ?>
                        <section class="cart-summary-block">
                            <div class="cart-summary-block__heading">
                                <h3>Produits de la boutique</h3>
                                <span><?= $nombreArticles($articlesPanier) ?> <?= $nombreArticles($articlesPanier) === 1 ? 'produit' : 'produits' ?></span>
                            </div>
                            <div class="cart-summary-total">
                                <span>Sous-total</span>
                                <strong data-cart-subtotal="boutique" data-currency="FCFA"><?= number_format((float) $sousTotal, 0, ',', ' ') ?> FCFA</strong>
                            </div>
                            <p class="cart-summary-note">Le paiement de ces produits est momentanément indisponible. Votre panier reste modifiable.</p>
                            <button class="cart-checkout-disabled" type="button" disabled aria-disabled="true">Commande indisponible</button>
                        </section>
                    <?php endif; ?>

                    <?php if ($articlesLivresPanier): ?>
                        <section class="cart-summary-block cart-summary-block--books">
                            <div class="cart-summary-block__heading">
                                <h3>Livres</h3>
                                <span><?= $nombreArticles($articlesLivresPanier) ?> <?= $nombreArticles($articlesLivresPanier) === 1 ? 'livre' : 'livres' ?></span>
                            </div>
                            <div class="cart-summary-lines">
                                <?php foreach ($articlesLivresPanier as $article): ?>
                                    <div><span><?= Html::echapper($article['titre']) ?> <small>× <?= (int) $article['quantite'] ?></small></span><strong><?= number_format((float) $article['total_ligne'], 0, ',', ' ') ?> XOF</strong></div>
                                <?php endforeach; ?>
                            </div>
                            <div class="cart-summary-total">
                                <span>Sous-total</span>
                                <strong data-cart-subtotal="books" data-currency="XOF"><?= number_format((float) $sousTotalLivres, 0, ',', ' ') ?> XOF</strong>
                            </div>
                            <p class="cart-summary-note">Les frais éventuels sont calculés selon le format choisi. Paiement en mode simulation uniquement.</p>
                            <a class="cart-checkout-button" href="<?= Html::echapper(Html::url('/commande-livre')) ?>">
                                Continuer vers la commande <span aria-hidden="true">→</span>
                            </a>
                        </section>
                    <?php endif; ?>

                    <div class="cart-summary-assurance">
                        <span aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M12 3 19 6v5c0 4.5-2.8 8-7 10-4.2-2-7-5.5-7-10V6l7-3Zm-3 9 2 2 4-4"/></svg>
                        </span>
                        <p><strong>Vous gardez le contrôle</strong><br>Modifiez ou retirez vos articles à tout moment.</p>
                    </div>
                </aside>
            </div>
        <?php else: ?>
            <section class="cart-empty">
                <div class="cart-empty__illustration" aria-hidden="true">
                    <svg viewBox="0 0 160 145" fill="none">
                        <path d="M25 42h15l11 59h68l12-43H47M65 119a7 7 0 1 0 0 14 7 7 0 0 0 0-14Zm43 0a7 7 0 1 0 0 14 7 7 0 0 0 0-14Z" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M80 74c1-17-1-32-3-47m3 32C68 49 59 47 49 49m32 4c9-9 17-13 28-13M77 37c-7-6-10-12-11-19m14 18c6-9 11-16 14-24" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        <path d="M49 49c7-7 17-8 31 2-7 9-17 11-31-2Zm32 4c8-10 17-13 28-8-5 11-15 15-28 8ZM66 18c9 3 14 10 15 19-11-2-16-9-15-19Zm14 18c2-11 10-18 21-21 1 11-7 19-21 21Z" fill="currentColor" fill-opacity=".12" stroke="currentColor" stroke-width="1.5"/>
                    </svg>
                </div>
                <p class="cart-eyebrow">Un panier prêt à fleurir</p>
                <h2>Votre panier est vide</h2>
                <p>Parcourez nos produits et nos livres, puis retrouvez votre sélection ici.</p>
                <div class="cart-empty__actions">
                    <a class="cart-checkout-button" href="<?= Html::echapper(Html::url('/boutique')) ?>">Découvrir la boutique <span aria-hidden="true">→</span></a>
                    <a class="cart-secondary-button" href="<?= Html::echapper(Html::url('/bibliotheque')) ?>">Explorer la bibliothèque</a>
                </div>
            </section>
        <?php endif; ?>
    </div>
</main>
