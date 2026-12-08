<?php

use App\Helpers\Html;

$categorie = $categorieModification ?? [];
?>
<section class="admin-page-heading">
    <p class="eyebrow"><span class="eyebrow-line"></span> Taxonomie</p>
    <h1>Catégories de santé naturelle</h1>
    <p>Les catégories sont inactives par défaut et doivent être validées avant d’être proposées au public.</p>
</section>
<div class="admin-columns health-admin-columns">
    <section class="admin-card health-admin-card">
        <h2><?= $categorie ? 'Modifier une catégorie' : 'Créer une catégorie' ?></h2>
        <form class="admin-form" action="<?= Html::echapper(Html::url('/admin/sante/categories/enregistrer')) ?>" method="post">
            <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
            <input type="hidden" name="id" value="<?= (int) ($categorie['id'] ?? 0) ?: '' ?>">
            <label>Type
                <select name="type">
                    <option value="plante" <?= $type === 'plante' ? 'selected' : '' ?>>Catégorie de plantes</option>
                    <option value="article" <?= $type === 'article' ? 'selected' : '' ?>>Catégorie d’articles</option>
                </select>
            </label>
            <label>Nom<input type="text" name="nom" maxlength="150" value="<?= Html::echapper($categorie['nom'] ?? '') ?>" required></label>
            <label>Description<textarea name="description" rows="4" maxlength="10000"><?= Html::echapper($categorie['description'] ?? '') ?></textarea></label>
            <label>Ordre d’affichage<input type="number" name="ordre_affichage" min="0" max="100000" value="<?= (int) ($categorie['ordre_affichage'] ?? 0) ?>"></label>
            <?php if ($peutPublier): ?>
                <label>Publication
                    <select name="statut">
                        <option value="0" <?= (int) ($categorie['statut'] ?? 0) === 0 ? 'selected' : '' ?>>En attente de validation</option>
                        <option value="1" <?= (int) ($categorie['statut'] ?? 0) === 1 ? 'selected' : '' ?>>Active et validée</option>
                    </select>
                </label>
            <?php else: ?>
                <input type="hidden" name="statut" value="<?= (int) ($categorie['statut'] ?? 0) ?>">
                <p class="admin-notice">Seule une personne avec la permission de publication peut activer une catégorie.</p>
            <?php endif; ?>
            <button class="button button-dark" type="submit">Enregistrer</button>
            <?php if ($categorie): ?><a href="<?= Html::echapper(Html::url('/admin/sante/categories')) ?>">Annuler</a><?php endif; ?>
        </form>
    </section>
    <section class="admin-card health-admin-card">
        <h2>Catégories de plantes</h2>
        <?php if ($categoriesPlantes): ?>
            <div class="admin-table-wrap"><table>
                <thead><tr><th>Catégorie</th><th>État</th><th>Plantes</th><th>Action</th></tr></thead>
                <tbody><?php foreach ($categoriesPlantes as $item): ?>
                    <tr>
                        <td><strong><?= Html::echapper($item['nom']) ?></strong><small><?= Html::echapper($item['slug']) ?></small></td>
                        <td><?= (int) $item['statut'] === 1 ? 'Active' : 'À valider' ?></td>
                        <td><?= (int) $item['nombre_plantes'] ?></td>
                        <td><a href="<?= Html::echapper(Html::url('/admin/sante/categories?type=plante&id=' . (int) $item['id'])) ?>">Modifier</a></td>
                    </tr>
                <?php endforeach; ?></tbody>
            </table></div>
        <?php else: ?><p class="empty-note">Aucune catégorie n’est configurée.</p><?php endif; ?>
    </section>
</div>
<section class="admin-card health-admin-card">
    <h2>Catégories d’articles</h2>
    <?php if ($categoriesArticles): ?>
        <div class="admin-table-wrap"><table>
            <thead><tr><th>Catégorie</th><th>État</th><th>Action</th></tr></thead>
            <tbody><?php foreach ($categoriesArticles as $item): ?>
                <tr>
                    <td><strong><?= Html::echapper($item['nom']) ?></strong><small><?= Html::echapper($item['slug']) ?></small></td>
                    <td><?= (int) $item['statut'] === 1 ? 'Active' : 'À valider' ?></td>
                    <td><a href="<?= Html::echapper(Html::url('/admin/sante/categories?type=article&id=' . (int) $item['id'])) ?>">Modifier</a></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php else: ?><p class="empty-note">Aucune catégorie n’est configurée.</p><?php endif; ?>
</section>
