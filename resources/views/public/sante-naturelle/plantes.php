<?php

use App\Helpers\Html;

require dirname(__DIR__, 2) . '/partials/header-public.php';
$plantes = $resultats['plantes'];
$nombrePages = $resultats['pages'];
?>
<main id="contenu" class="health-page health-catalogue">
    <section class="health-page-banner health-page-banner--plants">
        <div class="container">
            <p class="eyebrow"><span class="eyebrow-line"></span> Encyclopédie botanique</p>
            <h1>Explorer les plantes</h1>
            <p>Recherche par nom, catégorie ou propriété documentée. Les informations affichées sont accompagnées de sources vérifiées.</p>
        </div>
    </section>
    <section class="health-catalogue-section section-pad">
        <div class="container">
            <form class="health-filter-form" method="get" action="<?= Html::echapper(Html::url('/sante-naturelle/plantes')) ?>" data-ajax-search="catalogue">
                <label>Nom courant, scientifique ou local
                    <input type="search" name="q" value="<?= Html::echapper($recherche) ?>" maxlength="100">
                </label>
                <label>Catégorie
                    <select name="categorie">
                        <option value="">Toutes les catégories</option>
                        <?php foreach ($categories as $categorie): ?>
                            <option value="<?= Html::echapper($categorie['slug']) ?>" <?= $categorieSlug === $categorie['slug'] ? 'selected' : '' ?>><?= Html::echapper($categorie['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Propriété documentée
                    <input type="search" name="propriete" value="<?= Html::echapper($propriete) ?>" maxlength="120" placeholder="Filtrer les propriétés publiées">
                </label>
                <button class="button button-dark" type="submit">Rechercher</button>
                <?php if ($recherche !== '' || $categorieSlug !== '' || $propriete !== ''): ?><a class="health-clear-filter" data-ajax-link="catalogue" href="<?= Html::echapper(Html::url('/sante-naturelle/plantes')) ?>">Effacer les filtres</a><?php endif; ?>
            </form>
            <p class="visually-hidden" data-ajax-status="catalogue" role="status" aria-live="polite"></p>
            <div data-ajax-results="catalogue">
            <p class="health-result-count"><?= (int) $resultats['total'] ?> fiche<?= (int) $resultats['total'] === 1 ? '' : 's' ?> publiée<?= (int) $resultats['total'] === 1 ? '' : 's' ?></p>
            <?php if ($plantes): ?>
                <div class="health-plant-grid">
                    <?php foreach ($plantes as $index => $plante): ?>
                        <article class="health-plant-card health-reveal" style="--health-delay: <?= (int) ($index % 3) * 70 ?>ms">
                            <a class="health-plant-image" href="<?= Html::echapper(Html::url('/sante-naturelle/plante/' . rawurlencode($plante['slug']))) ?>">
                                <?php if (!empty($plante['chemin_image'])): ?><img src="<?= Html::echapper(Html::url($plante['chemin_image'])) ?>" alt="<?= Html::echapper($plante['texte_alternatif'] ?: $plante['nom_courant']) ?>" loading="lazy"><?php else: ?><span aria-hidden="true">✳</span><?php endif; ?>
                                <?php if ((int) $plante['informations_verifiees'] !== 1): ?><small>Fiche en documentation</small><?php endif; ?>
                            </a>
                            <div class="health-plant-card-copy">
                                <h2><a href="<?= Html::echapper(Html::url('/sante-naturelle/plante/' . rawurlencode($plante['slug']))) ?>"><?= Html::echapper($plante['nom_courant']) ?></a></h2>
                                <p class="health-scientific-name"><em><?= Html::echapper($plante['nom_scientifique']) ?></em></p>
                                <?php if (!empty($plante['nom_local'])): ?><p><?= Html::echapper($plante['nom_local']) ?></p><?php endif; ?>
                                <?php if (!empty($plante['description']) && (int) $plante['informations_verifiees'] === 1): ?><p><?= Html::echapper(Html::extrait($plante['description'], 135)) ?></p><?php else: ?><p class="health-muted">Les informations de cette fiche sont insuffisantes ou en attente de vérification.</p><?php endif; ?>
                                <a class="health-inline-link" href="<?= Html::echapper(Html::url('/sante-naturelle/plante/' . rawurlencode($plante['slug']))) ?>">Consulter la fiche <span aria-hidden="true">↗</span></a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                <?php if ($nombrePages > 1): ?>
                    <nav class="health-pagination" aria-label="Pagination des plantes">
                        <?php if ($resultats['page'] > 1): ?><a href="<?= Html::echapper(Html::url('/sante-naturelle/plantes?' . http_build_query(['q' => $recherche, 'categorie' => $categorieSlug, 'propriete' => $propriete, 'page' => $resultats['page'] - 1]))) ?>">← Précédent</a><?php endif; ?>
                        <span>Page <?= (int) $resultats['page'] ?> sur <?= (int) $nombrePages ?></span>
                        <?php if ($resultats['page'] < $nombrePages): ?><a href="<?= Html::echapper(Html::url('/sante-naturelle/plantes?' . http_build_query(['q' => $recherche, 'categorie' => $categorieSlug, 'propriete' => $propriete, 'page' => $resultats['page'] + 1]))) ?>">Suivant →</a><?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php else: ?>
                <div class="health-empty-panel"><span aria-hidden="true">✳</span><h2><?= $recherche !== '' || $categorieSlug !== '' || $propriete !== '' ? 'Aucune fiche ne correspond à ces filtres' : 'Aucune plante publiée pour le moment' ?></h2><p>Les fiches apparaîtront ici après contrôle éditorial de leurs informations et références.</p></div>
            <?php endif; ?>
            </div>
        </div>
    </section>
</main>
<?php require dirname(__DIR__, 2) . '/partials/footer-public.php'; ?>
