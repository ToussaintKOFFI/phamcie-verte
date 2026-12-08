<?php

use App\Helpers\Html;

?>
<main class="page-shell" id="main-content">
    <section class="section">
        <p class="eyebrow">Club des abonnés</p>
        <h1>Nos formules</h1>
        <?php if (!empty($_SESSION['message_client'])): ?>
            <p class="admin-success"><?= Html::echapper($_SESSION['message_client']) ?></p>
            <?php unset($_SESSION['message_client']); ?>
        <?php endif; ?>
        <?php if (!$formules): ?>
            <p class="empty-state">Aucune formule d’abonnement n’est actuellement publiée.</p>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($formules as $formule): ?>
                    <article class="card">
                        <h2><?= Html::echapper($formule['nom']) ?></h2>
                        <p><?= Html::echapper($formule['description'] ?? '') ?></p>
                        <p><strong><?= number_format((float) $formule['prix'], 0, ',', ' ') ?> FCFA</strong> / <?= (int) $formule['duree_jours'] ?> jours</p>
                        <?php if ($checkoutOuvert || (float) $formule['prix'] <= 0): ?>
                        <form method="post" action="<?= Html::echapper(Html::url('/abonnements/souscrire')) ?>">
                            <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                            <input type="hidden" name="formule_id" value="<?= (int) $formule['id'] ?>">
                            <button class="button button-dark" type="submit">Souscrire</button>
                        </form>
                        <?php else: ?>
                            <p class="empty-state" role="status">Les souscriptions sont temporairement fermées. Aucun paiement ne sera créé.</p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if ($abonnements): ?>
            <h2>Mes abonnements</h2>
            <ul>
                <?php foreach ($abonnements as $abonnement): ?>
                    <li><?= Html::echapper($abonnement['formule_nom']) ?> — <?= Html::echapper($abonnement['statut']) ?> — <?= Html::echapper($abonnement['date_fin']) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</main>
