<?php

use App\Helpers\Html;

?>
<section class="admin-page-heading">
    <p class="eyebrow"><span class="eyebrow-line"></span> Pages institutionnelles</p>
    <h1><?= $element['id'] ? 'Modifier une section' : 'Créer une section' ?></h1>
</section>
<section class="admin-card content-form-card">
    <form class="admin-form" action="<?= Html::echapper(Html::url('/admin/contenus/element/enregistrer')) ?>" method="post">
        <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
        <input type="hidden" name="id" value="<?= Html::echapper((string) ($element['id'] ?? '')) ?>">
        <label>Type
            <select name="type">
                <?php foreach (['histoire' => 'Étape de l’histoire', 'valeur' => 'Valeur', 'engagement' => 'Engagement', 'equipe' => 'Membre de l’équipe', 'partenaire' => 'Partenaire'] as $value => $label): ?>
                    <option value="<?= Html::echapper($value) ?>" <?= $element['type'] === $value ? 'selected' : '' ?>><?= Html::echapper($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Titre<input name="titre" value="<?= Html::echapper($element['titre']) ?>" maxlength="200" required></label>
        <label>Sous-titre<input name="sous_titre" value="<?= Html::echapper($element['sous_titre'] ?? '') ?>" maxlength="200"></label>
        <label>Texte<textarea name="contenu" rows="8" maxlength="10000" required><?= Html::echapper($element['contenu']) ?></textarea></label>
        <label>Date associée<input type="date" name="date_evenement" value="<?= Html::echapper($element['date_evenement'] ?? '') ?>"></label>
        <label>Image (chemin ou URL HTTPS)<input name="image" value="<?= Html::echapper($element['image'] ?? '') ?>" maxlength="500" list="liste-medias"></label>
        <?php if ($medias): ?><datalist id="liste-medias"><?php foreach ($medias as $media): ?><option value="<?= Html::echapper($media['chemin']) ?>"><?= Html::echapper($media['nom_original']) ?></option><?php endforeach; ?></datalist><?php endif; ?>
        <label>Lien facultatif<input name="lien_url" value="<?= Html::echapper($element['lien_url'] ?? '') ?>" maxlength="500"></label>
        <label>Ordre d’affichage<input type="number" name="ordre_affichage" value="<?= (int) $element['ordre_affichage'] ?>" min="0" max="10000"></label>
        <label>Statut<select name="statut"><?php foreach (['brouillon' => 'Brouillon', 'publie' => 'Publié', 'archive' => 'Archivé'] as $value => $label): ?><option value="<?= Html::echapper($value) ?>" <?= $element['statut'] === $value ? 'selected' : '' ?>><?= Html::echapper($label) ?></option><?php endforeach; ?></select></label>
        <div class="admin-form-actions"><button class="button button-primary" type="submit">Enregistrer la section</button><a href="<?= Html::echapper(Html::url('/admin/contenus/elements')) ?>">Annuler</a></div>
    </form>
</section>
