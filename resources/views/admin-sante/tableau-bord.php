<?php

use App\Helpers\Html;
?>
<section class="admin-page-heading">
    <p class="eyebrow"><span class="eyebrow-line"></span> Module 4</p>
    <h1>Santé naturelle</h1>
    <p>Les contenus médicaux et botaniques sont publiés seulement après vérification des références.</p>
</section>
<div class="admin-stats health-admin-stats">
    <article><span>Plantes publiées</span><strong><?= (int) $stats['plantes'] ?></strong></article>
    <article><span>Fiches en attente</span><strong><?= (int) $stats['a_valider'] ?></strong></article>
    <article><span>Articles publiés</span><strong><?= (int) $stats['articles'] ?></strong></article>
    <article><span>Sources vérifiées</span><strong><?= (int) $stats['sources'] ?></strong></article>
</div>
<div class="admin-shortcuts health-admin-shortcuts">
    <a href="<?= Html::echapper(Html::url('/admin/sante/plantes')) ?>">Gérer les plantes <span aria-hidden="true">↗</span></a>
    <a href="<?= Html::echapper(Html::url('/admin/sante/sources')) ?>">Vérifier les sources <span aria-hidden="true">↗</span></a>
    <a href="<?= Html::echapper(Html::url('/admin/sante/articles')) ?>">Gérer les articles <span aria-hidden="true">↗</span></a>
    <a href="<?= Html::echapper(Html::url('/admin/sante/categories')) ?>">Catégories à valider <span aria-hidden="true">↗</span></a>
</div>
<section class="admin-notice health-review-notice">
    <strong>Contrôle éditorial requis</strong>
    <p>Aucune propriété ni conseil n’est prérempli. Chaque contenu doit être vérifié à partir de références documentaires avant publication. Les informations du site ne remplacent pas un avis médical.</p>
</section>
