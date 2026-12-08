<?php

use App\Helpers\Html;

require dirname(__DIR__) . '/partials/header-public.php';
?>
<main id="contenu" class="programme-detail">
    <section class="programme-detail-hero">
        <div class="container programme-detail-grid">
            <div class="programme-detail-copy">
                <a class="programme-back" href="<?= Html::echapper(Html::url('/formations')) ?>">← Toutes les formations</a>
                <p class="eyebrow"><span class="eyebrow-line"></span> <?= Html::echapper(str_replace('_', ' ', ucfirst($formation['type_formation']))) ?></p>
                <h1><?= Html::echapper($formation['titre']) ?></h1>
                <p><?= Html::echapper(Html::extrait((string) $formation['description'], 220)) ?></p>
                <div class="programme-detail-meta">
                    <?php if (!empty($formation['niveau'])): ?><span>Niveau <strong><?= Html::echapper($formation['niveau']) ?></strong></span><?php endif; ?>
                    <span>Durée <strong><?= (int) $formation['duree_heures'] ?> h</strong></span>
                    <span>Tarif <strong><?= (float) $formation['prix'] > 0 ? number_format((float) $formation['prix'], 0, ',', ' ') . ' FCFA' : 'Gratuit' ?></strong></span>
                </div>
            </div>
            <div class="programme-detail-visual">
                <?php if (!empty($formation['image'])): ?>
                    <img src="<?= Html::echapper(Html::url((string) $formation['image'])) ?>" alt="">
                <?php else: ?>
                    <span aria-hidden="true">✳</span>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <section class="programme-detail-content section-pad">
        <div class="container programme-detail-layout">
            <div class="programme-prose">
                <h2>Présentation</h2>
                <p><?= nl2br(Html::echapper((string) $formation['description'])) ?></p>
                <?php if (!empty($formation['objectifs'])): ?>
                    <h2>Objectifs</h2>
                    <p><?= nl2br(Html::echapper((string) $formation['objectifs'])) ?></p>
                <?php endif; ?>
                <h2>Programme</h2>
                <?php if (!$modules): ?>
                    <p class="programme-empty-inline">Le programme n’a pas encore été publié.</p>
                <?php else: ?>
                    <ol class="programme-module-list">
                        <?php foreach ($modules as $module): ?>
                            <li><strong><?= Html::echapper($module['titre']) ?></strong><span><?= (int) $module['nombre_lecons'] ?> leçon(s)</span></li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </div>
            <aside class="programme-registration" id="inscription">
                <h2>S’inscrire</h2>
                <?php if ((float) $formation['prix'] > 0 && !$checkoutOuvert): ?>
                    <p class="programme-empty-inline" role="status">Les inscriptions payantes sont temporairement fermées. Aucune commande ni aucun paiement ne sera créé.</p>
                <?php else: ?>
                <form method="post" action="<?= Html::echapper(Html::url('/formation/' . $formation['slug'] . '/inscrire')) ?>">
                    <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                    <?php if ($sessions): ?>
                        <label for="session-id">Session
                            <select id="session-id" name="session_id" required>
                                <?php foreach ($sessions as $session): ?>
                                    <?php $placesRestantes = $session['capacite'] === null ? null : max(0, (int) $session['capacite'] - (int) $session['places_reservees']); ?>
                                    <option value="<?= (int) $session['id'] ?>" <?= $placesRestantes === 0 ? 'disabled' : '' ?>>
                                        <?= Html::echapper($session['nom']) ?> — <?= Html::echapper($session['date_debut']) ?>
                                        <?= $placesRestantes !== null ? ' — ' . $placesRestantes . ' place(s)' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    <?php endif; ?>
                    <button class="button button-dark" type="submit">S’inscrire</button>
                </form>
                <?php endif; ?>
            </aside>
        </div>
    </section>
</main>
<?php require dirname(__DIR__) . '/partials/footer-public.php'; ?>
