<?php

use App\Helpers\Html;

require dirname(__DIR__) . '/partials/header-public.php';
?>
<main id="contenu" class="programme-detail">
    <section class="programme-detail-hero">
        <div class="container programme-detail-grid">
            <div class="programme-detail-copy">
                <a class="programme-back" href="<?= Html::echapper(Html::url('/evenements')) ?>">← Tous les événements</a>
                <p class="eyebrow"><span class="eyebrow-line"></span> Événement</p>
                <h1><?= Html::echapper($evenement['titre']) ?></h1>
                <p><?= Html::echapper(Html::extrait((string) $evenement['description'], 220)) ?></p>
                <div class="programme-detail-meta">
                    <span>Date <strong><?= Html::echapper(date('d/m/Y à H:i', strtotime($evenement['date_debut']))) ?></strong></span>
                    <?php if (!empty($evenement['lieu'])): ?><span>Lieu <strong><?= Html::echapper($evenement['lieu']) ?></strong></span><?php endif; ?>
                    <span>Tarif <strong><?= (float) $evenement['prix'] > 0 ? number_format((float) $evenement['prix'], 0, ',', ' ') . ' FCFA' : 'Gratuit' ?></strong></span>
                </div>
            </div>
            <div class="programme-detail-visual">
                <?php if (!empty($evenement['image'])): ?>
                    <img src="<?= Html::echapper(Html::url($evenement['image'])) ?>" alt="">
                <?php else: ?>
                    <span aria-hidden="true">✳</span>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <section class="programme-detail-content section-pad">
        <div class="container programme-detail-layout">
            <div class="programme-prose">
                <h2>Description</h2>
                <p><?= nl2br(Html::echapper((string) $evenement['description'])) ?></p>
                <?php if ($evenement['capacite'] !== null): ?>
                    <p class="programme-places"><?= max(0, (int) $evenement['capacite'] - $placesReservees) ?> place(s) disponible(s)</p>
                <?php endif; ?>
            </div>
            <aside class="programme-registration" id="inscription">
                <h2>S’inscrire</h2>
                <?php if (!empty($_SESSION['message_public'])): ?>
                    <p class="programme-success"><?= Html::echapper($_SESSION['message_public']) ?></p>
                    <?php unset($_SESSION['message_public']); ?>
                <?php endif; ?>
                <?php $inscriptionsCompletes = $evenement['capacite'] !== null && $placesReservees >= (int) $evenement['capacite']; ?>
                <?php if ((float) $evenement['prix'] > 0): ?>
                    <p class="programme-empty-inline" role="status">Les inscriptions payantes sont temporairement fermées. Aucune réservation ni aucun paiement ne sera créé.</p>
                <?php elseif ($inscriptionsCompletes): ?>
                    <p class="programme-empty-inline" role="status">Toutes les places disponibles sont réservées.</p>
                <?php else: ?>
                    <form method="post" action="<?= Html::echapper(Html::url('/evenement/' . $evenement['slug'] . '/inscrire')) ?>">
                        <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                        <label>Nom complet <input name="nom" required maxlength="150"></label>
                        <label>E-mail <input name="email" type="email" required maxlength="150"></label>
                        <label>Téléphone <input name="telephone" maxlength="30"></label>
                        <button class="button button-dark" type="submit">S’inscrire</button>
                    </form>
                <?php endif; ?>
            </aside>
        </div>
    </section>
</main>
<?php require dirname(__DIR__) . '/partials/footer-public.php'; ?>
