<?php

use App\Helpers\CategoriesEvenements;
use App\Helpers\Html;

$moisEvenement = [
    1 => 'janvier', 2 => 'février', 3 => 'mars', 4 => 'avril',
    5 => 'mai', 6 => 'juin', 7 => 'juillet', 8 => 'août',
    9 => 'septembre', 10 => 'octobre', 11 => 'novembre', 12 => 'décembre',
];
$lienCategorieEvenement = static function (string $categorie) use ($recherche, $dateDebutFiltre, $dateFinFiltre): string {
    $parametres = ['categorie' => $categorie];
    if ($recherche !== '') {
        $parametres['q'] = $recherche;
    }
    if ($dateDebutFiltre !== '') {
        $parametres['du'] = $dateDebutFiltre;
    }
    if ($dateFinFiltre !== '') {
        $parametres['au'] = $dateFinFiltre;
    }

    return Html::url('/evenements?' . http_build_query($parametres));
};

require dirname(__DIR__) . '/partials/header-public.php';
?>
<main id="contenu" class="learning-page learning-page-events">
    <section class="learning-hero learning-hero--events">
        <div class="container learning-hero-content">
            <p class="eyebrow eyebrow-light"><span class="eyebrow-line"></span> Rencontres et partage</p>
            <h1>Événements</h1>
            <p>Participez à nos rencontres et partagez des expériences autour des savoirs naturels et du bien-être.</p>
            <a class="button button-gold" href="#rendez-vous">Voir les prochains événements <span aria-hidden="true">→</span></a>
        </div>
    </section>

    <nav class="learning-topics" aria-label="Catégories d’événements">
        <div class="container learning-topics-list learning-filter-links">
            <a class="<?= $categorieSelectionnee === '' ? 'is-active' : '' ?>" href="<?= Html::echapper(Html::url('/evenements')) ?>"><i class="bi bi-calendar-event" aria-hidden="true"></i><span>Tous les événements</span></a>
            <?php foreach ($categoriesEvenements as $codeCategorie => $libelleCategorie): ?>
                <a class="<?= $categorieSelectionnee === $codeCategorie ? 'is-active' : '' ?>" href="<?= Html::echapper($lienCategorieEvenement($codeCategorie)) ?>">
                    <i class="bi <?= $codeCategorie === 'atelier' ? 'bi-flower1' : ($codeCategorie === 'conference' ? 'bi-people' : ($codeCategorie === 'webinaire' ? 'bi-camera-video' : ($codeCategorie === 'salon' ? 'bi-shop' : 'bi-stars'))) ?>" aria-hidden="true"></i>
                    <span><?= Html::echapper($libelleCategorie) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </nav>

    <section class="learning-catalogue section-pad" id="rendez-vous">
        <div class="container">
            <div class="learning-section-heading">
                <div><p class="eyebrow"><span class="eyebrow-line"></span> À vos agendas</p><h2>Nos prochains <em>rendez-vous</em></h2></div>
                <span class="learning-heading-note">Retrouvez les dates, lieux et modalités de chaque rencontre.</span>
            </div>
            <form class="learning-filter-form learning-filter-form--events" action="<?= Html::echapper(Html::url('/evenements')) ?>" method="get" role="search" data-ajax-search="catalogue">
                <?php if ($categorieSelectionnee !== ''): ?><input type="hidden" name="categorie" value="<?= Html::echapper($categorieSelectionnee) ?>"><?php endif; ?>
                <label class="learning-search-field"><span class="visually-hidden">Rechercher un événement</span><i class="bi bi-search" aria-hidden="true"></i><input type="search" name="q" value="<?= Html::echapper($recherche) ?>" maxlength="200" placeholder="Rechercher un événement ou un lieu…"></label>
                <label class="learning-date-field"><span>Du</span><input type="date" name="du" value="<?= Html::echapper($dateDebutFiltre) ?>" aria-label="Date de début"></label>
                <label class="learning-date-field"><span>Au</span><input type="date" name="au" value="<?= Html::echapper($dateFinFiltre) ?>" aria-label="Date de fin"></label>
                <button class="button button-dark" type="submit">Filtrer</button>
                <?php if ($recherche !== '' || $categorieSelectionnee !== '' || $dateDebutFiltre !== '' || $dateFinFiltre !== ''): ?><a class="learning-filter-reset" data-ajax-link="catalogue" href="<?= Html::echapper(Html::url('/evenements')) ?>">Effacer</a><?php endif; ?>
            </form>
            <p class="visually-hidden" data-ajax-status="catalogue" role="status" aria-live="polite"></p>

            <div data-ajax-results="catalogue">
            <?php if ($evenements): ?>
                <div class="learning-event-list">
                    <?php foreach ($evenements as $evenement): ?>
                        <?php
                        $urlEvenement = Html::url('/evenement/' . rawurlencode($evenement['slug']));
                        $dateEvenement = strtotime($evenement['date_debut']);
                        $numeroMois = (int) date('n', $dateEvenement);
                        $placesRestantes = $evenement['capacite'] === null ? null : max(0, (int) $evenement['capacite'] - (int) $evenement['places_reservees']);
                        ?>
                        <article class="learning-event-card">
                            <a class="learning-event-image" href="<?= Html::echapper($urlEvenement) ?>">
                                <?php if (!empty($evenement['image'])): ?><img src="<?= Html::echapper(Html::url($evenement['image'])) ?>" alt="" loading="lazy">
                                <?php else: ?><span class="learning-image-placeholder"><i class="bi bi-calendar-event" aria-hidden="true"></i></span><?php endif; ?>
                            </a>
                            <div class="learning-event-date"><strong><?= Html::echapper(date('d', $dateEvenement)) ?></strong><span><?= Html::echapper(ucfirst($moisEvenement[$numeroMois])) ?></span><small><?= Html::echapper(date('Y', $dateEvenement)) ?></small></div>
                            <div class="learning-event-content">
                                <p class="learning-card-kicker"><?= Html::echapper(CategoriesEvenements::libelle($evenement['categorie'] ?? null)) ?></p>
                                <h3><a href="<?= Html::echapper($urlEvenement) ?>"><?= Html::echapper($evenement['titre']) ?></a></h3>
                                <?php if (!empty($evenement['description'])): ?><p class="learning-card-description"><?= Html::echapper(Html::extrait((string) $evenement['description'], 120)) ?></p><?php endif; ?>
                                <div class="learning-event-meta">
                                    <?php if (!empty($evenement['lieu'])): ?><span><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= Html::echapper($evenement['lieu']) ?></span><?php endif; ?>
                                    <?php if (date('H:i', $dateEvenement) !== '00:00'): ?><span><i class="bi bi-clock" aria-hidden="true"></i> <?= Html::echapper(date('H\hi', $dateEvenement)) ?></span><?php endif; ?>
                                    <span><i class="bi bi-ticket-perforated" aria-hidden="true"></i> <?= (float) $evenement['prix'] > 0 ? number_format((float) $evenement['prix'], 0, ',', ' ') . ' FCFA' : 'Gratuit' ?></span>
                                    <?php if ($placesRestantes !== null): ?><span><i class="bi bi-person-check" aria-hidden="true"></i> <?= $placesRestantes ?> place<?= $placesRestantes > 1 ? 's' : '' ?> restante<?= $placesRestantes > 1 ? 's' : '' ?></span><?php endif; ?>
                                </div>
                            </div>
                            <a class="button button-dark learning-event-action" href="<?= Html::echapper($urlEvenement . '#inscription') ?>"><?= (float) $evenement['prix'] > 0 ? 'Voir les détails' : 'Découvrir' ?> <span aria-hidden="true">→</span></a>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="learning-empty">
                    <span><i class="bi bi-calendar-event" aria-hidden="true"></i></span>
                    <h2><?= $recherche !== '' || $categorieSelectionnee !== '' || $dateDebutFiltre !== '' || $dateFinFiltre !== '' ? 'Aucun événement ne correspond à ces critères' : 'Aucun événement à venir' ?></h2>
                    <p><?= $recherche !== '' || $categorieSelectionnee !== '' || $dateDebutFiltre !== '' || $dateFinFiltre !== '' ? 'Modifiez les filtres pour découvrir d’autres rendez-vous.' : 'Les prochaines rencontres seront annoncées ici.' ?></p>
                    <?php if ($recherche !== '' || $categorieSelectionnee !== '' || $dateDebutFiltre !== '' || $dateFinFiltre !== ''): ?><a class="button button-dark" href="<?= Html::echapper(Html::url('/evenements')) ?>">Voir tous les événements</a><?php endif; ?>
                </div>
            <?php endif; ?>
            </div>
        </div>
    </section>

    <section class="learning-newsletter">
        <div class="container learning-newsletter-inner">
            <div class="learning-newsletter-icon" aria-hidden="true"><i class="bi bi-calendar-heart"></i></div>
            <div class="learning-newsletter-copy">
                <p class="eyebrow eyebrow-light"><span class="eyebrow-line"></span> Restez informé·e</p>
                <h2>Ne manquez aucun événement</h2>
                <p>Recevez nos actualités et les prochains rendez-vous.</p>
            </div>
            <form class="learning-newsletter-form" action="<?= Html::echapper(Html::url('/newsletter')) ?>" method="post">
                <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                <label class="learning-newsletter-trap" aria-hidden="true">Ne pas remplir<input type="text" name="site_web" tabindex="-1" autocomplete="off"></label>
                <label class="visually-hidden" for="events-newsletter-email">Votre adresse e-mail</label>
                <input id="events-newsletter-email" name="email" type="email" autocomplete="email" placeholder="Votre adresse e-mail" required>
                <button class="button button-gold" type="submit">S’abonner <span aria-hidden="true">→</span></button>
            </form>
        </div>
    </section>
</main>
<?php require dirname(__DIR__) . '/partials/footer-public.php'; ?>
