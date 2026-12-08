<?php

use App\Helpers\Html;

require dirname(__DIR__) . '/partials/header-public.php';
?>
<main id="contenu" class="library-page">
    <section class="library-detail section-pad">
        <div class="container">
            <a class="library-back" href="<?= Html::echapper(Html::url('/bibliotheque')) ?>">← Retour à la bibliothèque</a>
            <article class="library-detail-card">
                <div class="library-detail-cover">
                    <?php if (!empty($commande['couverture'])): ?>
                        <img src="<?= Html::echapper(Html::url($commande['couverture'])) ?>" alt="Couverture de <?= Html::echapper($commande['titre']) ?>">
                    <?php else: ?>
                        <span><?= Html::echapper($commande['titre']) ?></span>
                    <?php endif; ?>
                </div>
                <div class="library-detail-content">
                    <p class="eyebrow"><span class="eyebrow-line"></span> Récapitulatif d’achat</p>
                    <h1><?= Html::echapper($commande['titre']) ?></h1>
                    <?php if (!empty($commande['auteur'])): ?><p class="library-author">Par <?= Html::echapper($commande['auteur']) ?></p><?php endif; ?>
                    <dl class="library-detail-meta">
                        <div><dt>Commande</dt><dd><?= Html::echapper($commande['numero_commande']) ?></dd></div>
                        <div><dt>Prix du livre</dt><dd><?= number_format((float) $commande['prix_unitaire'], 0, ',', ' ') ?> <?= Html::echapper($commande['devise']) ?></dd></div>
                        <div><dt>Frais</dt><dd>0 <?= Html::echapper($commande['devise']) ?></dd></div>
                        <div><dt>Total</dt><dd><strong><?= number_format((float) $commande['montant_total'], 0, ',', ' ') ?> <?= Html::echapper($commande['devise']) ?></strong></dd></div>
                        <div><dt>État du paiement</dt><dd><?= Html::echapper(str_replace('_', ' ', $commande['statut_paiement'])) ?></dd></div>
                    </dl>

                    <?php if ($commande['statut_paiement'] === 'paye'): ?>
                        <?php if ($aAccesLivre && !empty($commande['slug'])): ?>
                            <p class="library-access-note" role="status">Paiement confirmé par le serveur. Votre livre est disponible dans votre bibliothèque.</p>
                            <a class="button button-primary" href="<?= Html::echapper(Html::url('/livre/' . rawurlencode($commande['slug']) . '/lire')) ?>">Lire le livre</a>
                            <a class="text-link text-link-green" href="<?= Html::echapper(Html::url('/livre/' . rawurlencode($commande['slug']) . '/telecharger')) ?>">Télécharger le livre</a>
                        <?php else: ?>
                            <p class="library-order-note" role="alert">Le paiement est confirmé, mais le droit d’accès n’a pas pu être vérifié. Contactez l’assistance avec votre référence de commande.</p>
                        <?php endif; ?>
                    <?php elseif ($retourPrestataire && $commande['statut_paiement'] === 'en_attente'): ?>
                        <p class="library-order-note" role="status">
                            <?= $annulationPrestataire
                                ? 'Le retour du navigateur ne confirme ni n’annule un paiement. La commande reste en attente tant qu’une notification serveur vérifiée n’est pas reçue.'
                                : 'Nous attendons la confirmation serveur du prestataire. Le retour sur cette page ne donne pas accès au livre.' ?>
                        </p>
                    <?php elseif ($retourPrestataire): ?>
                        <p class="library-order-note" role="alert">Le paiement n’est pas confirmé. Aucun accès au fichier complet n’a été accordé.</p>
                    <?php else: ?>
                        <div class="library-order-note" role="status">
                            <strong>Paiement en ligne indisponible</strong>
                            <p><?= Html::echapper($messagePasserelle) ?></p>
                            <p>Aucun moyen de paiement n’est proposé et aucune transaction n’a été simulée.</p>
                        </div>
                    <?php endif; ?>
                    <p class="library-order-note">Les commandes en ligne sont temporairement fermées. Aucun paiement ne sera créé; un retour navigateur ne peut pas confirmer une transaction.</p>
                </div>
            </article>
        </div>
    </section>
</main>
<?php require dirname(__DIR__) . '/partials/footer-public.php'; ?>
