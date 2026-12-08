<?php

use App\Helpers\Html;
?>
<section class="admin-page-heading">
    <p class="eyebrow"><span class="eyebrow-line"></span> Contenu éditorial</p>
    <h1>Présentation de l’espace</h1>
    <p>Utilisez un texte pédagogique et validé par l’équipe de la pharmacie.</p>
</section>
<section class="admin-card health-admin-card">
    <form class="admin-form" action="<?= Html::echapper(Html::url('/admin/sante/presentation')) ?>" method="post">
        <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
        <label>Titre
            <input type="text" name="titre" maxlength="200" value="<?= Html::echapper($presentation['titre'] ?? 'Santé naturelle') ?>" required>
        </label>
        <label>Texte de présentation
            <textarea name="contenu" rows="9" maxlength="20000" required><?= Html::echapper($presentation['contenu'] ?? '') ?></textarea>
        </label>
        <label>Image de couverture (URL HTTPS ou image téléversée du module)
            <input type="text" name="image" maxlength="1000" value="<?= Html::echapper($presentation['image_couverture'] ?? '') ?>">
        </label>
        <?php if ($peutPublier): ?>
            <label>Statut
                <select name="statut">
                    <option value="brouillon" <?= ($presentation['statut'] ?? 'brouillon') === 'brouillon' ? 'selected' : '' ?>>Brouillon</option>
                    <option value="publie" <?= ($presentation['statut'] ?? '') === 'publie' ? 'selected' : '' ?>>Publié</option>
                </select>
            </label>
        <?php else: ?>
            <input type="hidden" name="statut" value="brouillon">
            <p class="admin-notice">Vous pouvez enregistrer un brouillon. Une personne habilitée à publier devra le valider.</p>
        <?php endif; ?>
        <button class="button button-dark" type="submit">Enregistrer la présentation</button>
    </form>
</section>
