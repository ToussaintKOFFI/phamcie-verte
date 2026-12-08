<?php

use App\Helpers\Html;

$article = $articleModification ?? [];
?>
<section class="admin-page-heading">
    <p class="eyebrow"><span class="eyebrow-line"></span> Contenus pédagogiques</p>
    <h1>Articles et conseils</h1>
    <p>Les articles sont enregistrés en brouillon. Une source vérifiée est obligatoire avant publication.</p>
</section>
<section class="admin-card health-admin-card">
    <h2>Articles santé</h2>
    <?php if ($articles): ?>
        <div class="admin-table-wrap"><table>
            <thead><tr><th>Titre</th><th>Auteur</th><th>Statut</th><th>Action</th></tr></thead>
            <tbody><?php foreach ($articles as $item): ?>
                <tr>
                    <td><strong><?= Html::echapper($item['titre']) ?></strong><small><?= Html::echapper($item['slug']) ?></small></td>
                    <td><?= Html::echapper(trim(($item['auteur_prenom'] ?? '') . ' ' . ($item['auteur_nom'] ?? ''))) ?></td>
                    <td><?= Html::echapper(str_replace('_', ' ', $item['statut_revision'])) ?> · <?= Html::echapper($item['statut']) ?></td>
                    <td><a href="<?= Html::echapper(Html::url('/admin/sante/articles?id=' . (int) $item['id'])) ?>">Modifier</a></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php else: ?><p class="empty-note">Aucun article santé n’est enregistré.</p><?php endif; ?>
</section>

<?php if ($peutVerifier): ?>
<section class="admin-card health-admin-card">
    <h2><?= $article ? 'Modifier un article' : 'Rédiger un article en brouillon' ?></h2>
    <form class="admin-form health-admin-form" action="<?= Html::echapper(Html::url('/admin/sante/articles/enregistrer')) ?>" method="post" enctype="multipart/form-data">
        <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
        <input type="hidden" name="id" value="<?= (int) ($article['id'] ?? 0) ?: '' ?>">
        <div class="health-admin-fields">
            <label>Titre<input type="text" name="titre" maxlength="200" value="<?= Html::echapper($article['titre'] ?? '') ?>" required></label>
            <label>Auteur
                <select name="auteur_id">
                    <option value="">Équipe éditoriale</option>
                    <?php foreach ($auteurs as $auteur): ?>
                        <option value="<?= (int) $auteur['id'] ?>" <?= (int) ($article['auteur_id'] ?? 0) === (int) $auteur['id'] ? 'selected' : '' ?>><?= Html::echapper(trim($auteur['prenom'] . ' ' . $auteur['nom'])) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="health-admin-wide">Résumé<textarea name="resume" rows="3" maxlength="20000"><?= Html::echapper($article['resume'] ?? '') ?></textarea></label>
            <label class="health-admin-wide">Contenu pédagogique<textarea name="contenu" rows="12" maxlength="150000" required><?= Html::echapper($article['contenu'] ?? '') ?></textarea></label>
            <label>Visuel JPEG, PNG ou WebP (5 Mo maximum)<input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
            <label>Titre SEO<input type="text" name="meta_titre" maxlength="200" value="<?= Html::echapper($article['meta_titre'] ?? '') ?>"></label>
            <label class="health-admin-wide">Description SEO<textarea name="meta_description" rows="2" maxlength="500"><?= Html::echapper($article['meta_description'] ?? '') ?></textarea></label>
        </div>
        <?php if ($categories): ?>
            <fieldset class="health-admin-picker">
                <legend>Catégories validées</legend>
                <?php foreach ($categories as $categorie): ?>
                    <label><input type="checkbox" name="categories[]" value="<?= (int) $categorie['id'] ?>" <?= in_array((int) $categorie['id'], array_map('intval', $article['categories'] ?? []), true) ? 'checked' : '' ?>> <?= Html::echapper($categorie['nom']) ?></label>
                <?php endforeach; ?>
            </fieldset>
        <?php else: ?><p class="admin-notice">Créez et validez une catégorie avant de publier des articles santé.</p><?php endif; ?>
        <fieldset class="health-admin-picker">
            <legend>Sources documentaires (publication exige au moins une source vérifiée)</legend>
            <?php foreach ($sources as $source): ?>
                <label><input type="checkbox" name="sources[]" value="<?= (int) $source['id'] ?>" <?= in_array((int) $source['id'], array_map('intval', $article['sources'] ?? []), true) ? 'checked' : '' ?>> <?= Html::echapper($source['titre']) ?><?= (int) $source['est_verifiee'] === 1 ? ' · vérifiée' : ' · en attente' ?></label>
            <?php endforeach; ?>
            <?php if (!$sources): ?><p>Aucune source. <a href="<?= Html::echapper(Html::url('/admin/sante/sources')) ?>">Ajouter une référence</a>.</p><?php endif; ?>
        </fieldset>
        <?php if ($plantes): ?>
            <fieldset class="health-admin-picker">
                <legend>Plantes associées</legend>
                <?php foreach ($plantes as $plante): ?>
                    <label><input type="checkbox" name="plantes[]" value="<?= (int) $plante['id'] ?>" <?= in_array((int) $plante['id'], array_map('intval', $article['plantes'] ?? []), true) ? 'checked' : '' ?>> <?= Html::echapper($plante['nom_courant']) ?> · <?= Html::echapper($plante['statut']) ?></label>
                <?php endforeach; ?>
            </fieldset>
        <?php endif; ?>
        <button class="button button-dark" type="submit">Enregistrer en brouillon</button>
        <?php if ($article): ?><a href="<?= Html::echapper(Html::url('/admin/sante/articles')) ?>">Nouvel article</a><?php endif; ?>
    </form>
    <?php if ($article && $peutPublier): ?>
        <div class="health-admin-actions">
            <?php if ($article['statut'] !== 'publie'): ?>
                <form action="<?= Html::echapper(Html::url('/admin/sante/articles/statut')) ?>" method="post">
                    <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                    <input type="hidden" name="id" value="<?= (int) $article['id'] ?>">
                    <input type="hidden" name="statut" value="publie">
                    <button class="button button-dark" type="submit">Valider et publier</button>
                </form>
            <?php else: ?>
                <form action="<?= Html::echapper(Html::url('/admin/sante/articles/statut')) ?>" method="post">
                    <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                    <input type="hidden" name="id" value="<?= (int) $article['id'] ?>">
                    <input type="hidden" name="statut" value="brouillon">
                    <button class="button button-outline" type="submit">Dépublier</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>
<?php else: ?>
    <p class="admin-notice">La permission de vérification est requise pour rédiger ou modifier des contenus de santé naturelle.</p>
<?php endif; ?>
