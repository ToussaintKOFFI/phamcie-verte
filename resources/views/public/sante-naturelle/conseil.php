<?php

use App\Helpers\Html;

require dirname(__DIR__, 2) . '/partials/header-public.php';
?>
<main id="contenu" class="health-page health-article-detail">
    <article class="health-editorial-article">
        <header class="health-article-header">
            <div class="container health-article-header-grid">
                <div class="health-article-header-copy">
                    <a class="health-back-link" href="<?= Html::echapper(Html::url('/sante-naturelle/conseils')) ?>">← Tous les conseils</a>
                    <?php if ($article['categories']): ?><p class="health-kicker"><?= Html::echapper(implode(' · ', array_column($article['categories'], 'nom'))) ?></p><?php endif; ?>
                    <h1><?= Html::echapper($article['titre']) ?></h1>
                    <?php if (!empty($article['resume'])): ?><p class="health-article-summary"><?= Html::echapper($article['resume']) ?></p><?php endif; ?>
                    <div class="health-article-byline">
                        <?php if (!empty($article['auteur_nom'])): ?><span><?= Html::echapper(trim($article['auteur_prenom'] . ' ' . $article['auteur_nom'])) ?></span><?php endif; ?>
                        <?php if (!empty($article['date_publication'])): ?><time datetime="<?= Html::echapper($article['date_publication']) ?>"><?= Html::echapper(date('d/m/Y', strtotime($article['date_publication']))) ?></time><?php endif; ?>
                    </div>
                </div>
                <figure class="health-article-header-image"><img src="<?= Html::echapper(Html::url(!empty($article['image']) ? $article['image'] : '/assets/images/pharmacie_verte_conseils_hero.jpg')) ?>" alt="" fetchpriority="high"></figure>
            </div>
        </header>
        <div class="container health-article-body-grid">
            <div class="health-prose health-editorial-copy"><?= Html::texte($article['contenu']) ?></div>
            <aside class="health-article-aside">
                <h2>À retenir</h2>
                <p>Cette publication est informative et ne constitue ni un diagnostic, ni une prescription, ni un dosage personnalisé.</p>
                <?php if ($article['plantes']): ?><h3>Plantes associées</h3><ul><?php foreach ($article['plantes'] as $plante): ?><li><a href="<?= Html::echapper(Html::url('/sante-naturelle/plante/' . rawurlencode($plante['slug']))) ?>"><?= Html::echapper($plante['nom_courant']) ?></a></li><?php endforeach; ?></ul><?php endif; ?>
            </aside>
        </div>
        <section class="health-references section-pad">
            <div class="container">
                <p class="eyebrow"><span class="eyebrow-line"></span> Traçabilité éditoriale</p>
                <h2>Sources documentaires vérifiées</h2>
                <ol><?php foreach ($article['sources'] as $source): ?>
                    <li><?= Html::echapper(trim(($source['auteur'] ?? '') . ' ' . ($source['publication'] ?? '') . ' ' . ($source['annee'] ?? '') . ' — ' . $source['titre'])) ?>
                        <?php $lienSource = $source['url'] ?? ''; if ($lienSource === '' && !empty($source['doi'])): $lienSource = 'https://doi.org/' . $source['doi']; endif; if (filter_var($lienSource, FILTER_VALIDATE_URL) && in_array(strtolower((string) parse_url($lienSource, PHP_URL_SCHEME)), ['http', 'https'], true)): ?>
                            <a href="<?= Html::echapper($lienSource) ?>" target="_blank" rel="noopener noreferrer">Consulter</a>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?></ol>
            </div>
        </section>
    </article>
</main>
<?php require dirname(__DIR__, 2) . '/partials/footer-public.php'; ?>
