<?php

use App\Helpers\Html;

$moisSession = [1 => 'janv.', 2 => 'févr.', 3 => 'mars', 4 => 'avr.', 5 => 'mai', 6 => 'juin', 7 => 'juil.', 8 => 'août', 9 => 'sept.', 10 => 'oct.', 11 => 'nov.', 12 => 'déc.'];

require dirname(__DIR__) . '/partials/header-public.php';
?>
<main id="contenu" class="learning-page learning-page-courses">
    <section class="learning-hero learning-hero--courses">
        <div class="container learning-hero-content">
            <p class="eyebrow eyebrow-light"><span class="eyebrow-line"></span> Apprendre et pratiquer</p>
            <h1>Nos formations</h1>
            <p>Apprenez, développez vos compétences et prenez soin de vous naturellement.</p>
            <a class="button button-gold" href="#catalogue">Découvrir nos formations <span aria-hidden="true">→</span></a>
        </div>
    </section>

    <nav class="learning-topics" aria-label="Les atouts de nos formations">
        <div class="container learning-topics-list learning-filter-links">
            <span><i class="bi bi-arrow-left-right" aria-hidden="true"></i><span>En ligne, présentiel ou hybride</span></span>
            <span><i class="bi bi-journals" aria-hidden="true"></i><span>Programmes et modules</span></span>
            <span><i class="bi bi-calendar-check" aria-hidden="true"></i><span>Sessions planifiées</span></span>
            <a href="<?= Html::echapper(Html::url('/client')) ?>"><i class="bi bi-person-workspace" aria-hidden="true"></i><span>Espace apprenant</span></a>
        </div>
    </nav>

    <section class="learning-catalogue section-pad" id="catalogue">
        <div class="container">
            <div class="learning-section-heading">
                <div>
                    <p class="eyebrow"><span class="eyebrow-line"></span> Apprendre à votre rythme</p>
                    <h2>Nos formations <em>à la une</em></h2>
                </div>
                <span class="learning-heading-note">Choisissez un format et découvrez le programme.</span>
            </div>
            <form class="learning-filter-form learning-filter-form--multi" action="<?= Html::echapper(Html::url('/formations')) ?>" method="get" role="search" data-ajax-search="catalogue">
                <label class="learning-search-field">
                    <span class="visually-hidden">Rechercher une formation</span><i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" name="q" value="<?= Html::echapper($recherche) ?>" maxlength="200" placeholder="Rechercher une formation…">
                </label>
                <label class="learning-select-field"><span class="visually-hidden">Format de formation</span>
                    <select name="format"><option value="">Tous les formats</option><?php foreach ($formatsFormation as $codeFormat => $libelleFormat): ?><option value="<?= Html::echapper($codeFormat) ?>" <?= $formatSelectionne === $codeFormat ? 'selected' : '' ?>><?= Html::echapper($libelleFormat) ?></option><?php endforeach; ?></select>
                </label>
                <label class="learning-select-field"><span class="visually-hidden">Niveau</span>
                    <select name="niveau"><option value="">Tous les niveaux</option><?php foreach ($niveauxFormation as $niveauFormation): ?><option value="<?= Html::echapper($niveauFormation) ?>" <?= $niveauSelectionne === $niveauFormation ? 'selected' : '' ?>><?= Html::echapper($niveauFormation) ?></option><?php endforeach; ?></select>
                </label>
                <button class="button button-dark" type="submit">Filtrer</button>
                <?php if ($recherche !== '' || $formatSelectionne !== '' || $niveauSelectionne !== ''): ?><a class="learning-filter-reset" data-ajax-link="catalogue" href="<?= Html::echapper(Html::url('/formations')) ?>">Effacer</a><?php endif; ?>
            </form>
            <p class="visually-hidden" data-ajax-status="catalogue" role="status" aria-live="polite"></p>

            <div data-ajax-results="catalogue">
            <?php if ($formations): ?>
                <div class="learning-course-grid">
                    <?php foreach ($formations as $formation): ?>
                        <?php $urlFormation = Html::url('/formation/' . rawurlencode($formation['slug'])); ?>
                        <article class="learning-course-card">
                            <a class="learning-course-image" href="<?= Html::echapper($urlFormation) ?>">
                                <?php if (!empty($formation['image'])): ?><img src="<?= Html::echapper(Html::url((string) $formation['image'])) ?>" alt="" loading="lazy">
                                <?php else: ?><span class="learning-image-placeholder"><i class="bi bi-mortarboard" aria-hidden="true"></i></span><?php endif; ?>
                                <span class="learning-course-format"><?= Html::echapper($formatsFormation[$formation['type_formation']] ?? $formation['type_formation']) ?></span>
                            </a>
                            <div class="learning-course-content">
                                <?php if (!empty($formation['niveau'])): ?><p class="learning-card-kicker"><?= Html::echapper($formation['niveau']) ?></p><?php endif; ?>
                                <h3><a href="<?= Html::echapper($urlFormation) ?>"><?= Html::echapper($formation['titre']) ?></a></h3>
                                <p class="learning-card-description"><?= Html::echapper(Html::extrait((string) $formation['description'], 135)) ?></p>
                                <div class="learning-card-meta learning-course-meta">
                                    <?php if ((int) $formation['duree_heures'] > 0): ?><span><i class="bi bi-clock" aria-hidden="true"></i> <?= (int) $formation['duree_heures'] ?> h</span><?php endif; ?>
                                    <?php if (!empty($formation['prochaine_session'])): ?><span><i class="bi bi-calendar3" aria-hidden="true"></i> Prochaine session · <?= Html::echapper(date('d/m/Y', strtotime($formation['prochaine_session']))) ?></span><?php endif; ?>
                                    <strong><?= (float) $formation['prix'] > 0 ? number_format((float) $formation['prix'], 0, ',', ' ') . ' FCFA' : 'Gratuit' ?></strong>
                                </div>
                                <a class="learning-card-action" href="<?= Html::echapper($urlFormation) ?>">Voir le programme <span aria-hidden="true">→</span></a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="learning-empty">
                    <span><i class="bi bi-mortarboard" aria-hidden="true"></i></span>
                    <h2><?= $recherche !== '' || $formatSelectionne !== '' || $niveauSelectionne !== '' ? 'Aucune formation ne correspond à ces critères' : 'Aucune formation publiée pour le moment' ?></h2>
                    <p><?= $recherche !== '' || $formatSelectionne !== '' || $niveauSelectionne !== '' ? 'Modifiez les filtres pour élargir votre recherche.' : 'Les formations seront présentées ici dès leur publication.' ?></p>
                    <?php if ($recherche !== '' || $formatSelectionne !== '' || $niveauSelectionne !== ''): ?><a class="button button-dark" href="<?= Html::echapper(Html::url('/formations')) ?>">Voir toutes les formations</a><?php endif; ?>
                </div>
            <?php endif; ?>
            </div>
        </div>
    </section>

    <section class="learning-promo learning-promo--courses">
        <div class="container learning-promo-inner">
            <div>
                <p class="eyebrow eyebrow-light"><span class="eyebrow-line"></span> Votre parcours d’apprentissage</p>
                <h2>Retrouvez vos contenus et poursuivez votre apprentissage.</h2>
            </div>
            <a class="button button-gold" href="<?= Html::echapper(Html::url('/client')) ?>">Accéder à mon espace <span aria-hidden="true">→</span></a>
        </div>
    </section>

    <section class="learning-sessions section-pad" id="prochaines-sessions">
        <div class="container">
            <div class="learning-section-heading">
                <div><p class="eyebrow"><span class="eyebrow-line"></span> Dates à venir</p><h2>Prochaines <em>sessions</em></h2></div>
                <a class="learning-heading-link" href="<?= Html::echapper(Html::url('/evenements')) ?>">Voir les événements <span aria-hidden="true">→</span></a>
            </div>
            <?php if ($sessionsAVenir): ?>
                <div class="learning-session-list">
                    <?php foreach ($sessionsAVenir as $session): ?>
                        <?php
                        $dateSession = strtotime($session['date_debut']);
                        $placesSession = $session['capacite'] === null ? null : max(0, (int) $session['capacite'] - (int) $session['places_reservees']);
                        $urlSession = Html::url('/formation/' . rawurlencode($session['formation_slug']) . '#inscription');
                        ?>
                        <article class="learning-session-card">
                            <div class="learning-session-date"><strong><?= Html::echapper(date('d', $dateSession)) ?></strong><span><?= Html::echapper($moisSession[(int) date('n', $dateSession)]) ?></span></div>
                            <?php if (!empty($session['formation_image'])): ?><img class="learning-session-image" src="<?= Html::echapper(Html::url($session['formation_image'])) ?>" alt="" loading="lazy"><?php endif; ?>
                            <div class="learning-session-copy">
                                <p class="learning-card-kicker"><?= Html::echapper($session['formation_titre']) ?></p>
                                <h3><?= Html::echapper($session['nom']) ?></h3>
                                <p><?php if (!empty($session['lieu'])): ?><span><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= Html::echapper($session['lieu']) ?></span><?php endif; ?><span><i class="bi bi-clock" aria-hidden="true"></i> <?= Html::echapper(date('d/m/Y · H:i', $dateSession)) ?></span></p>
                            </div>
                            <div class="learning-session-seats"><?php if ($placesSession !== null): ?><?= $placesSession ?> place<?= $placesSession > 1 ? 's' : '' ?> disponible<?= $placesSession > 1 ? 's' : '' ?><?php else: ?>Places non limitées<?php endif; ?></div>
                            <a class="button button-dark" href="<?= Html::echapper($urlSession) ?>">Détails <span aria-hidden="true">→</span></a>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="learning-empty learning-empty--compact"><p>Aucune session à venir n’est publiée pour le moment.</p></div>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php require dirname(__DIR__) . '/partials/footer-public.php'; ?>
