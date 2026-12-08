<?php

use App\Helpers\Html;

$categorie = $categorieModification ?? [];
?>
<section class="admin-page-heading">
    <p class="eyebrow"><span class="eyebrow-line"></span> Catalogue</p>
    <h1>Catégories</h1>
</section>
<div class="admin-columns">
    <section class="admin-card">
        <h2><?= $categorie ? 'Modifier une catégorie' : 'Ajouter une catégorie' ?></h2>
        <form class="admin-form" action="<?= Html::echapper(Html::url('/admin/categories/enregistrer')) ?>" method="post">
            <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
            <input type="hidden" name="id" value="<?= Html::echapper((string) ($categorie['id'] ?? '')) ?>">
            <label>Nom<input type="text" name="nom" maxlength="150" value="<?= Html::echapper($categorie['nom'] ?? '') ?>" required></label>
            <label>Description<textarea name="description" rows="4" maxlength="10000"><?= Html::echapper($categorie['description'] ?? '') ?></textarea></label>
            <label>Image (chemin de la médiathèque ou URL HTTPS)<input type="text" name="image" maxlength="255" value="<?= Html::echapper($categorie['image'] ?? '') ?>" list="images-categories"></label>
            <?php if ($medias): ?><datalist id="images-categories"><?php foreach ($medias as $media): ?><option value="<?= Html::echapper($media['chemin']) ?>"><?= Html::echapper($media['nom_original']) ?></option><?php endforeach; ?></datalist><?php endif; ?>
            <small>Ajoutez d’abord une image dans la <a href="<?= Html::echapper(Html::url('/admin/medias')) ?>">médiathèque</a>, puis sélectionnez son chemin.</small>
            <label>Ordre d’affichage<input type="number" name="ordre_affichage" min="0" max="100000" value="<?= (int) ($categorie['ordre_affichage'] ?? 0) ?>"></label>
            <label>Statut
                <select name="statut">
                    <option value="1" <?= (int) ($categorie['statut'] ?? 1) === 1 ? 'selected' : '' ?>>Active</option>
                    <option value="0" <?= isset($categorie['statut']) && (int) $categorie['statut'] === 0 ? 'selected' : '' ?>>Inactive</option>
                </select>
            </label>
            <button class="button button-dark" type="submit">Enregistrer la catégorie</button>
            <?php if ($categorie): ?><a href="<?= Html::echapper(Html::url('/admin/categories')) ?>">Annuler</a><?php endif; ?>
        </form>
    </section>
    <section class="admin-card">
        <h2>Catégories enregistrées</h2>
        <?php if ($categories): ?>
            <div class="admin-table-wrap">
                <table>
                    <thead><tr><th>Catégorie</th><th>Statut</th><th>Ordre</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($categories as $item): ?>
                        <tr>
                            <td><strong><?= Html::echapper($item['nom']) ?></strong><small><?= Html::echapper($item['slug']) ?></small></td>
                            <td><?= (int) $item['statut'] === 1 ? 'Active' : 'Inactive' ?></td>
                            <td><?= (int) $item['ordre_affichage'] ?></td>
                            <td class="admin-actions">
                                <a href="<?= Html::echapper(Html::url('/admin/categories?id=' . (int) $item['id'])) ?>">Modifier</a>
                                <?php if ((int) $item['statut'] === 1): ?>
                                    <form action="<?= Html::echapper(Html::url('/admin/categories/desactiver')) ?>" method="post">
                                        <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                        <button type="submit">Désactiver</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="empty-note">Aucune catégorie n’est enregistrée.</p>
        <?php endif; ?>
    </section>
</div>
