<?php

use App\Helpers\Html;

$livre = $livre ?? [];
?>
<section class="admin-page-heading">
    <p class="eyebrow"><span class="eyebrow-line"></span> Page d’accueil · Bibliothèque</p>
    <h1>Livres</h1>
    <p>Les livres publiés apparaissent dans la section Bibliothèque de la page d’accueil.</p>
</section>
<section class="admin-card">
    <h2><?= $livre ? 'Modifier un livre' : 'Ajouter un livre' ?></h2>
    <form class="admin-form admin-product-fields" action="<?= Html::echapper(Html::url('/admin/contenus/livres/enregistrer')) ?>" method="post" enctype="multipart/form-data">
        <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
        <input type="hidden" name="id" value="<?= Html::echapper((string) ($livre['id'] ?? '')) ?>">
        <label>Titre<input type="text" name="titre" maxlength="200" value="<?= Html::echapper($livre['titre'] ?? '') ?>" required></label>
        <label>Auteur<input type="text" name="auteur" maxlength="150" value="<?= Html::echapper($livre['auteur'] ?? '') ?>" required></label>
        <label>Type
            <select name="type_livre">
                <?php foreach (['physique' => 'Physique', 'numerique' => 'Numérique', 'mixte' => 'Mixte'] as $value => $label): ?>
                    <option value="<?= Html::echapper($value) ?>" <?= ($livre['type_livre'] ?? 'physique') === $value ? 'selected' : '' ?>><?= Html::echapper($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Prix (FCFA)<input type="number" name="prix" min="0" step="0.01" value="<?= Html::echapper((string) ($livre['prix'] ?? '0')) ?>" required></label>
        <label>Collection (facultatif)<input type="text" name="collection" maxlength="180" value="<?= Html::echapper($livre['collection'] ?? '') ?>"></label>
        <label>Statut
            <select name="statut">
                <?php foreach (['brouillon' => 'Brouillon', 'publie' => 'Publié', 'archive' => 'Archivé'] as $value => $label): ?>
                    <option value="<?= Html::echapper($value) ?>" <?= ($livre['statut'] ?? 'brouillon') === $value ? 'selected' : '' ?>><?= Html::echapper($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="admin-form-wide">Description<textarea name="description" rows="5" maxlength="100000"><?= Html::echapper($livre['description'] ?? '') ?></textarea></label>
        <label>Image de couverture (JPEG, PNG ou WebP, 5 Mo maximum)
            <input type="file" name="couverture" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
            <?php if (!empty($livre['couverture'])): ?>
                <small>Une couverture est déjà enregistrée. Choisir un fichier la remplacera; laisser vide la conserve.</small>
                <?php if (str_starts_with($livre['couverture'], '/uploads/medias/')): ?>
                    <img src="<?= Html::echapper(Html::url($livre['couverture'])) ?>" alt="Couverture actuelle de <?= Html::echapper($livre['titre']) ?>" width="120" loading="lazy">
                <?php endif; ?>
            <?php endif; ?>
        </label>
        <label>Document numérique (PDF, 30 Mo maximum)
            <input type="file" name="fichier_numerique" accept=".pdf,application/pdf">
            <?php if (!empty($livre['fichier_numerique'])): ?><small>Un document privé est déjà enregistré ; laisser vide le conserve.</small><?php endif; ?>
        </label>
        <label>Extrait gratuit (PDF, 30 Mo maximum)
            <input type="file" name="extrait_gratuit" accept=".pdf,application/pdf">
            <?php if (!empty($livre['extrait_gratuit'])): ?><small>Un extrait est déjà disponible publiquement ; laisser vide le conserve.</small><?php endif; ?>
        </label>
        <p class="admin-form-hint admin-form-wide">Les fichiers numériques complets sont conservés hors du dossier public et ne sont accessibles qu’aux comptes ayant un droit actif. Un livre numérique publié doit avoir un PDF.</p>
        <div class="admin-form-actions admin-form-wide">
            <button class="button button-primary" type="submit">Enregistrer le livre</button>
            <?php if ($livre): ?><a href="<?= Html::echapper(Html::url('/admin/contenus/livres')) ?>">Nouveau livre</a><?php endif; ?>
        </div>
    </form>
</section>
<section class="admin-card">
    <h2>Livres enregistrés</h2>
    <?php if ($livres): ?>
        <div class="admin-table-wrap"><table>
            <thead><tr><th>Livre</th><th>Auteur</th><th>Collection</th><th>Prix</th><th>Fichiers</th><th>Statut public</th><th>Action</th></tr></thead>
            <tbody><?php foreach ($livres as $item): ?>
                <tr>
                    <td><strong><?= Html::echapper($item['titre']) ?></strong><small><?= Html::echapper($item['slug']) ?></small></td>
                    <td><?= Html::echapper($item['auteur']) ?></td>
                    <td><?= Html::echapper($item['collection'] ?? '—') ?></td>
                    <td><?= (float) $item['prix'] > 0 ? number_format((float) $item['prix'], 0, ',', ' ') . ' FCFA' : 'Gratuit' ?></td>
                    <td><?= (int) $item['a_fichier_numerique'] === 1 ? 'PDF numérique' : '—' ?><?= (int) $item['a_extrait'] === 1 ? ' · extrait' : '' ?></td>
                    <td><?= Html::echapper($item['statut']) ?></td>
                    <td class="admin-actions">
                        <a href="<?= Html::echapper(Html::url('/admin/contenus/livres?id=' . (int) $item['id'])) ?>">Modifier</a>
                        <?php if ($item['statut'] === 'publie'): ?><a href="<?= Html::echapper(Html::url('/livre/' . rawurlencode($item['slug']))) ?>" target="_blank" rel="noopener">Voir le public</a><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php else: ?><p class="empty-note">Aucun livre enregistré.</p><?php endif; ?>
</section>
