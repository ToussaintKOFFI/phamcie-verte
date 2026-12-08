<?php

use App\Helpers\Html;

?>
<section class="admin-page-heading">
    <p class="eyebrow"><span class="eyebrow-line"></span> Pages publiques</p>
    <h1><?= Html::echapper($page['titre']) ?></h1>
    <p>Adresse interne : <code><?= Html::echapper($page['slug']) ?></code></p>
</section>
<section class="admin-card content-form-card">
    <form class="admin-form" action="<?= Html::echapper(Html::url('/admin/contenus/page/enregistrer')) ?>" method="post">
        <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
        <input type="hidden" name="slug" value="<?= Html::echapper($page['slug']) ?>">
        <label>Titre<input name="titre" value="<?= Html::echapper($page['titre']) ?>" maxlength="200" required></label>
        <label>Texte de la page
            <textarea name="contenu" rows="12" maxlength="100000" aria-describedby="page-text-help"><?= Html::echapper($page['contenu']) ?></textarea>
            <small id="page-text-help">Texte brut uniquement; le HTML saisi ne sera pas exécuté.</small>
        </label>
        <label>Image de couverture (chemin ou URL HTTPS)
            <input name="image" value="<?= Html::echapper($page['image_couverture'] ?? '') ?>" maxlength="500" list="liste-medias">
        </label>
        <?php if ($medias): ?>
            <datalist id="liste-medias"><?php foreach ($medias as $media): ?><option value="<?= Html::echapper($media['chemin']) ?>"><?= Html::echapper($media['nom_original']) ?></option><?php endforeach; ?></datalist>
        <?php endif; ?>
        <label>Titre SEO<input name="meta_titre" value="<?= Html::echapper($page['meta_titre'] ?? '') ?>" maxlength="200"></label>
        <label>Description SEO<textarea name="meta_description" rows="3" maxlength="500"><?= Html::echapper($page['meta_description'] ?? '') ?></textarea></label>
        <label>Publication
            <select name="statut">
                <?php foreach (['brouillon' => 'Brouillon', 'publie' => 'Publié', 'archive' => 'Archivé'] as $value => $label): ?>
                    <option value="<?= Html::echapper($value) ?>" <?= $page['statut'] === $value ? 'selected' : '' ?>><?= Html::echapper($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="admin-form-actions">
            <button class="button button-primary" type="submit">Enregistrer la page</button>
            <a href="<?= Html::echapper(Html::url('/admin/contenus/pages')) ?>">Annuler</a>
        </div>
    </form>
</section>
