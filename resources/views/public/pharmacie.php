<?php

use App\Helpers\Html;

$parametres = $parametres ?? [];
require dirname(__DIR__) . '/partials/header-public.php';
?>
<main id="contenu" class="page-pharmacie">
    <section class="pharmacy-hero section-pad" data-three-root data-three-pin>
        <div class="pharmacy-hero-glow" aria-hidden="true"></div>
        <div class="three-scene three-scene-pharmacy-hero" data-three-scene="pharmacy-hero" aria-hidden="true"></div>
        <div class="container pharmacy-hero-grid">
            <div class="pharmacy-hero-copy">
                <p class="eyebrow eyebrow-light"><span class="eyebrow-line"></span> La Pharmacie Verte</p>
                <h1>La Pharmacie Verte</h1>
                <?php if (!empty($donnees['presentation']['contenu'])): ?>
                    <p class="pharmacy-hero-lead"><?= Html::texte($donnees['presentation']['contenu']) ?></p>
                <?php else: ?>
                    <p class="pharmacy-hero-lead">Découvrez l’identité, l’histoire, la mission, l’équipe et les engagements de la pharmacie.</p>
                <?php endif; ?>
                <div class="hero-actions">
                    <a class="button button-light" href="<?= Html::echapper(Html::url('/#boutique')) ?>">Découvrir nos produits <span aria-hidden="true">↗</span></a>
                    <a class="text-link" href="<?= Html::echapper(Html::url('/#contact')) ?>">Nous contacter <span aria-hidden="true">↓</span></a>
                </div>
            </div>
            <?php if (!empty($donnees['presentation']['image_couverture'])): ?>
                <figure class="pharmacy-hero-image">
                    <img src="<?= Html::echapper(Html::url($donnees['presentation']['image_couverture'])) ?>" alt="" fetchpriority="high">
                </figure>
            <?php else: ?>
                <figure class="pharmacy-hero-image">
                    <img src="<?= Html::echapper(Html::url('/assets/images/pharmacie_verte_formation_hero.jpg')) ?>" alt="Une formatrice partage des connaissances autour des plantes médicinales" fetchpriority="high">
                </figure>
            <?php endif; ?>
            <div class="pharmacy-hero-index" aria-hidden="true"><span>01</span><i></i><span>Identité &amp; engagement</span></div>
        </div>
    </section>

    <section class="pharmacy-story section-pad" id="histoire" data-three-root>
        <div class="three-scene three-scene-pharmacy-story" data-three-scene="pharmacy-story" aria-hidden="true"></div>
        <div class="container">
            <div class="pharmacy-section-heading">
                <p class="eyebrow"><span class="eyebrow-line"></span> Notre histoire</p>
                <h2><?= !empty($donnees['histoire']['titre']) ? Html::echapper($donnees['histoire']['titre']) : 'Une histoire à raconter.' ?></h2>
                <?php if (!empty($donnees['histoire']['contenu'])): ?>
                    <div class="institutional-copy"><?= Html::texte($donnees['histoire']['contenu']) ?></div>
                <?php else: ?>
                    <p class="institutional-empty">L’histoire de la Pharmacie Verte sera présentée ici lorsque son contenu officiel sera publié.</p>
                <?php endif; ?>
            </div>
            <?php if ($donnees['etapes']): ?>
                <ol class="story-timeline">
                    <?php foreach ($donnees['etapes'] as $index => $etape): ?>
                        <li class="story-moment reveal">
                            <span class="story-moment-index"><?= sprintf('%02d', $index + 1) ?></span>
                            <div class="story-moment-content">
                                <?php if (!empty($etape['date_evenement'])): ?><time datetime="<?= Html::echapper($etape['date_evenement']) ?>"><?= Html::echapper(date('Y', strtotime($etape['date_evenement']))) ?></time><?php endif; ?>
                                <h3><?= Html::echapper($etape['titre']) ?></h3>
                                <?php if (!empty($etape['contenu'])): ?><p><?= Html::texte($etape['contenu']) ?></p><?php endif; ?>
                                <?php if (!empty($etape['image'])): ?><img src="<?= Html::echapper(Html::url($etape['image'])) ?>" alt="" loading="lazy"><?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </div>
    </section>

    <section class="pharmacy-purpose section-pad" id="notre-mission">
        <div class="container purpose-grid">
            <div class="purpose-visual reveal">
                <?php if (!empty($donnees['mission']['image_couverture'])): ?>
                    <img src="<?= Html::echapper(Html::url($donnees['mission']['image_couverture'])) ?>" alt="" loading="lazy">
                <?php else: ?>
                    <div class="purpose-visual-art" aria-hidden="true"><span>PV</span><i></i><b></b></div>
                <?php endif; ?>
                <span class="purpose-caption">Notre mission</span>
            </div>
            <div class="purpose-copy">
                <p class="eyebrow"><span class="eyebrow-line"></span> Ce qui nous guide</p>
                <h2><?= !empty($donnees['mission']['titre']) ? Html::echapper($donnees['mission']['titre']) : 'Notre mission' ?></h2>
                <?php if (!empty($donnees['mission']['contenu'])): ?>
                    <div class="institutional-copy"><?= Html::texte($donnees['mission']['contenu']) ?></div>
                <?php else: ?>
                    <p class="institutional-empty">La mission officielle sera publiée ici dès que son contenu aura été renseigné.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section class="pharmacy-vision section-pad" id="notre-vision" data-three-root>
        <div class="three-scene three-scene-pharmacy-vision" data-three-scene="pharmacy-vision" aria-hidden="true"></div>
        <div class="container vision-content">
            <p class="eyebrow eyebrow-light"><span class="eyebrow-line"></span> Notre vision</p>
            <h2><?= !empty($donnees['vision']['titre']) ? Html::echapper($donnees['vision']['titre']) : 'Notre vision' ?></h2>
            <?php if (!empty($donnees['vision']['contenu'])): ?>
                <div class="institutional-copy"><?= Html::texte($donnees['vision']['contenu']) ?></div>
            <?php else: ?>
                <p class="institutional-empty">La vision officielle sera publiée ici dès que son contenu aura été renseigné.</p>
            <?php endif; ?>
        </div>
    </section>

    <section class="pharmacy-values section-pad" id="nos-valeurs" data-three-root>
        <div class="three-scene three-scene-pharmacy-values" data-three-scene="pharmacy-values" aria-hidden="true"></div>
        <div class="container">
            <div class="pharmacy-section-heading">
                <p class="eyebrow"><span class="eyebrow-line"></span> Nos valeurs</p>
                <h2>Des principes <em>qui nous rassemblent.</em></h2>
            </div>
            <?php if ($donnees['valeurs']): ?>
                <div class="institutional-grid values-grid">
                    <?php foreach ($donnees['valeurs'] as $valeur): ?>
                        <article class="institutional-card value-card reveal">
                            <span class="institutional-card-mark" aria-hidden="true">✳</span>
                            <h3><?= Html::echapper($valeur['titre']) ?></h3>
                            <?php if (!empty($valeur['contenu'])): ?><p><?= Html::texte($valeur['contenu']) ?></p><?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="institutional-empty">Les valeurs officielles seront présentées ici lorsqu’elles auront été publiées.</p>
            <?php endif; ?>
        </div>
    </section>

    <section class="pharmacy-team section-pad" id="notre-equipe">
        <div class="container">
            <div class="pharmacy-section-heading">
                <p class="eyebrow"><span class="eyebrow-line"></span> Notre équipe</p>
                <h2>Les personnes derrière <em>la Pharmacie Verte.</em></h2>
            </div>
            <?php if ($donnees['equipe']): ?>
                <div class="team-grid">
                    <?php foreach ($donnees['equipe'] as $membre): ?>
                        <article class="team-card reveal">
                            <div class="team-portrait">
                                <?php if (!empty($membre['image'])): ?><img src="<?= Html::echapper(Html::url($membre['image'])) ?>" alt="" loading="lazy"><?php else: ?><span aria-hidden="true">PV</span><?php endif; ?>
                            </div>
                            <div class="team-card-copy">
                                <?php if (!empty($membre['sous_titre'])): ?><p class="team-role"><?= Html::echapper($membre['sous_titre']) ?></p><?php endif; ?>
                                <h3><?= Html::echapper($membre['titre']) ?></h3>
                                <?php if (!empty($membre['contenu'])): ?><p><?= Html::texte($membre['contenu']) ?></p><?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="institutional-empty">Les membres de l’équipe seront présentés ici lorsque leurs profils officiels seront disponibles.</p>
            <?php endif; ?>
        </div>
    </section>

    <section class="pharmacy-commitments section-pad" id="nos-engagements">
        <div class="container">
            <div class="pharmacy-section-heading">
                <p class="eyebrow"><span class="eyebrow-line"></span> Nos engagements</p>
                <h2>Nos engagements <em>qualité.</em></h2>
            </div>
            <?php if ($donnees['engagements']): ?>
                <div class="commitment-list">
                    <?php foreach ($donnees['engagements'] as $index => $engagement): ?>
                        <article class="commitment-row reveal">
                            <span><?= sprintf('%02d', $index + 1) ?></span>
                            <h3><?= Html::echapper($engagement['titre']) ?></h3>
                            <?php if (!empty($engagement['contenu'])): ?><p><?= Html::texte($engagement['contenu']) ?></p><?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="institutional-empty">Les engagements qualité seront détaillés ici lorsqu’ils auront été validés et publiés.</p>
            <?php endif; ?>
        </div>
    </section>

    <section class="pharmacy-partners section-pad" id="nos-partenaires">
        <div class="container">
            <div class="pharmacy-section-heading">
                <p class="eyebrow"><span class="eyebrow-line"></span> Nos partenaires</p>
                <h2>Des collaborations <em>officielles.</em></h2>
            </div>
            <?php if ($donnees['partenaires']): ?>
                <div class="partner-list">
                    <?php foreach ($donnees['partenaires'] as $partenaire): ?>
                        <article class="partner-card reveal">
                            <?php if (!empty($partenaire['image'])): ?><img src="<?= Html::echapper(Html::url($partenaire['image'])) ?>" alt="" loading="lazy"><?php else: ?><span aria-hidden="true">✳</span><?php endif; ?>
                            <div>
                                <h3><?= Html::echapper($partenaire['titre']) ?></h3>
                                <?php if (!empty($partenaire['contenu'])): ?><p><?= Html::texte($partenaire['contenu']) ?></p><?php endif; ?>
                            </div>
                            <?php if (!empty($partenaire['lien_url'])): ?>
                                <a href="<?= Html::echapper(Html::url($partenaire['lien_url'])) ?>" <?= str_starts_with($partenaire['lien_url'], 'http') ? 'target="_blank" rel="noopener noreferrer"' : '' ?>>
                                    <span class="visually-hidden">Visiter le site de <?= Html::echapper($partenaire['titre']) ?></span>↗
                                </a>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="institutional-empty">Les partenaires officiels seront présentés ici lorsque leurs informations seront disponibles.</p>
            <?php endif; ?>
        </div>
    </section>

    <section class="pharmacy-conversion section-pad" id="pharmacie-contact" data-three-root>
        <div class="three-scene three-scene-pharmacy-conversion" data-three-scene="footer" aria-hidden="true"></div>
        <div class="container conversion-content">
            <p class="eyebrow eyebrow-light"><span class="eyebrow-line"></span> La Pharmacie Verte</p>
            <h2>Découvrez un univers dédié au bien-être naturel.</h2>
            <div class="hero-actions">
                <a class="button button-light" href="<?= Html::echapper(Html::url('/#boutique')) ?>">Découvrir nos produits <span aria-hidden="true">↗</span></a>
                <a class="text-link" href="<?= Html::echapper(Html::url('/#contact')) ?>">Nous contacter <span aria-hidden="true">↗</span></a>
            </div>
        </div>
    </section>
</main>
<?php require dirname(__DIR__) . '/partials/footer-public.php'; ?>
<div class="site-notification" data-notification role="status" aria-live="polite"></div>
