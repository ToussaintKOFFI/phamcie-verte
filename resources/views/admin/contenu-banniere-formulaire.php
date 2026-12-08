<?php

use App\Helpers\Html;

$dateDebutForm = !empty($banniere['date_debut']) ? str_replace(' ', 'T', substr($banniere['date_debut'], 0, 16)) : '';
$dateFinForm = !empty($banniere['date_fin']) ? str_replace(' ', 'T', substr($banniere['date_fin'], 0, 16)) : '';
?>
<section class="admin-page-heading">
    <p class="eyebrow"><span class="eyebrow-line"></span> Accueil</p>
    <h1><?= $banniere['id'] ? 'Modifier la bannière' : 'Créer une bannière' ?></h1>
</section>
<section class="admin-card content-form-card">
    <form class="admin-form" action="<?= Html::echapper(Html::url('/admin/contenus/banniere/enregistrer')) ?>" method="post">
        <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
        <input type="hidden" name="id" value="<?= Html::echapper((string) ($banniere['id'] ?? '')) ?>">
        <label>Titre<input name="titre" value="<?= Html::echapper($banniere['titre']) ?>" maxlength="200" required></label>
        <label>Sous-titre<input name="sous_titre" value="<?= Html::echapper($banniere['sous_titre'] ?? '') ?>" maxlength="255"></label>
        <label>Image (chemin ou URL HTTPS)
            <input name="image" value="<?= Html::echapper($banniere['image']) ?>" maxlength="500" list="liste-medias" required>
        </label>
        <?php if ($medias): ?><datalist id="liste-medias"><?php foreach ($medias as $media): ?><option value="<?= Html::echapper($media['chemin']) ?>"><?= Html::echapper($media['nom_original']) ?></option><?php endforeach; ?></datalist><?php endif; ?>
        <label>Texte du bouton<input name="texte_bouton" value="<?= Html::echapper($banniere['texte_bouton'] ?? '') ?>" maxlength="100"></label>
        <label>Lien du bouton (chemin interne ou HTTPS)<input name="lien_bouton" value="<?= Html::echapper($banniere['lien_bouton'] ?? '') ?>" maxlength="255"></label>
        <label>Position
            <select name="position">
                <option value="accueil" <?= $banniere['position'] === 'accueil' ? 'selected' : '' ?>>Bannière principale</option>
                <option value="promotion_accueil" <?= $banniere['position'] === 'promotion_accueil' ? 'selected' : '' ?>>Promotion</option>
            </select>
        </label>
        <label>Ordre d’affichage<input type="number" name="ordre" value="<?= (int) $banniere['ordre'] ?>" min="0" max="10000"></label>
        <label>Début d’affichage<input type="datetime-local" name="date_debut" value="<?= Html::echapper($dateDebutForm) ?>"></label>
        <label>Fin d’affichage<input type="datetime-local" name="date_fin" value="<?= Html::echapper($dateFinForm) ?>"></label>
        <label>Statut<select name="statut"><option value="1" <?= (int) $banniere['statut'] === 1 ? 'selected' : '' ?>>Active</option><option value="0" <?= (int) $banniere['statut'] === 0 ? 'selected' : '' ?>>Désactivée</option></select></label>
        <div class="admin-form-actions"><button class="button button-primary" type="submit">Enregistrer la bannière</button><a href="<?= Html::echapper(Html::url('/admin/contenus/bannieres')) ?>">Annuler</a></div>
    </form>
</section>
