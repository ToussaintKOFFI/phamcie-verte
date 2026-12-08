<?php

use App\Helpers\Html;

require dirname(__DIR__) . '/partials/header-public.php';
$urlLivre = Html::url('/livre/' . rawurlencode($livre['slug']));
?>
<main id="contenu" class="library-page">
    <section class="library-detail section-pad">
        <div class="container">
            <a class="library-back" href="<?= Html::echapper(Html::url('/bibliotheque')) ?>">← Retour à la bibliothèque</a>
            <article class="library-detail-card">
                <div class="library-detail-cover">
                    <?php if (!empty($livre['couverture'])): ?>
                        <img src="<?= Html::echapper(Html::url($livre['couverture'])) ?>" alt="Couverture de <?= Html::echapper($livre['titre']) ?>">
                    <?php else: ?>
                        <span><?= Html::echapper($livre['titre']) ?></span>
                    <?php endif; ?>
                </div>
                <div class="library-detail-content">
                    <?php if (!empty($livre['collection'])): ?><p class="library-kicker"><?= Html::echapper($livre['collection']) ?></p><?php endif; ?>
                    <p class="eyebrow"><span class="eyebrow-line"></span> <?= Html::echapper(ucfirst($livre['type_livre'])) ?></p>
                    <h1><?= Html::echapper($livre['titre']) ?></h1>
                    <p class="library-author">Par <?= Html::echapper($livre['auteur']) ?></p>
                    <div class="library-detail-meta">
                        <strong><?= (float) $livre['prix'] > 0 ? number_format((float) $livre['prix'], 0, ',', ' ') . ' FCFA' : 'Gratuit' ?></strong>
                        <?php if (!empty($livre['nombre_pages'])): ?><span><?= (int) $livre['nombre_pages'] ?> pages</span><?php endif; ?>
                    </div>
                    <?php if (!empty($livre['description'])): ?><div class="library-description"><?= Html::texte($livre['description']) ?></div><?php endif; ?>
                    <div class="library-actions">
                        <?php if ((int) $livre['a_extrait'] === 1): ?>
                            <a class="button button-outline" href="<?= Html::echapper(Html::url('/livre/' . rawurlencode($livre['slug']) . '/extrait')) ?>">Lire l’extrait gratuit</a>
                        <?php endif; ?>
                        <?php if ($aAccesLivre && (int) $livre['a_fichier_numerique'] === 1 && $livre['type_livre'] !== 'physique'): ?>
                            <a class="button button-primary" href="<?= Html::echapper(Html::url('/livre/' . rawurlencode($livre['slug']) . '/lire')) ?>">Lire en ligne</a>
                            <a class="text-link text-link-green" href="<?= Html::echapper(Html::url('/livre/' . rawurlencode($livre['slug']) . '/telecharger')) ?>">Télécharger mon livre</a>
                        <?php elseif ($peutAcheter && $checkoutOuvert): ?>
                            <?php if ($reprendreAchat): ?>
                                <p class="library-access-note" role="status">Vous êtes connecté. Votre achat peut maintenant reprendre.</p>
                            <?php endif; ?>
                            <form action="<?= Html::echapper(Html::url('/livre/' . rawurlencode($livre['slug']) . '/acheter')) ?>" method="post">
                                <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                                <button class="button button-primary" type="submit">Acheter ce livre</button>
                            </form>
                        <?php elseif ($peutAcheter && !$checkoutOuvert): ?>
                            <p class="library-order-note" role="status">Les achats de livres sont momentanément indisponibles. Aucun paiement réel n’est activé.</p>
                        <?php elseif ($livre['type_livre'] !== 'physique'): ?>
                            <p class="library-access-note">
                                <?= $fichierIndisponible
                                    ? 'Le fichier numérique est momentanément indisponible à la vente. Contactez l’équipe pour plus d’informations.'
                                    : 'L’accès au livre numérique est réservé aux comptes disposant d’un droit actif.' ?>
                            </p>
                        <?php endif; ?>
                        <?php if (!$peutAcheter): ?>
                            <a class="text-link text-link-green" href="<?= Html::echapper(Html::url('/contact')) ?>">Contacter l’équipe pour commander <span aria-hidden="true">↗</span></a>
                        <?php endif; ?>
                    </div>
                    <?php if ($peutAcheter && $checkoutOuvert): ?>
                        <p class="library-order-note">Le prix est relu depuis le catalogue au moment de la commande. Le paiement est simulé : aucun montant réel ne sera débité.</p>
                    <?php endif; ?>
                </div>
            </article>
        </div>
    </section>
</main>
<?php require dirname(__DIR__) . '/partials/footer-public.php'; ?>
