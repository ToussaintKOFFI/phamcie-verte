<?php

use App\Helpers\Html;

$article = $article ?? [];
$datePublicationForm = !empty($article['date_publication'])
    ? str_replace(' ', 'T', substr($article['date_publication'], 0, 16))
    : '';
?>
<section class="admin-page-heading">
    <p class="eyebrow"><span class="eyebrow-line"></span> Page d’accueil · Journal</p>
    <h1>Actualités et articles</h1>
    <p>Les articles publiés apparaissent sur la page d’accueil et dans le journal public.</p>
</section>
<section class="admin-card">
    <h2><?= $article ? 'Modifier un article' : 'Rédiger un article' ?></h2>
    <form class="admin-form admin-product-fields" action="<?= Html::echapper(Html::url('/admin/contenus/actualites/enregistrer')) ?>" method="post">
        <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
        <input type="hidden" name="id" value="<?= Html::echapper((string) ($article['id'] ?? '')) ?>">
        <label>Titre<input type="text" name="titre" maxlength="200" value="<?= Html::echapper($article['titre'] ?? '') ?>" required></label>
        <label>Catégorie existante
            <select name="categorie_id">
                <option value="">Aucune catégorie</option>
                <?php foreach ($categories as $categorie): ?>
                    <option value="<?= (int) $categorie['id'] ?>" <?= (int) ($article['categorie_id'] ?? 0) === (int) $categorie['id'] ? 'selected' : '' ?>><?= Html::echapper($categorie['nom']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Ou nouvelle catégorie<input type="text" name="nouvelle_categorie" maxlength="150"></label>
        <label>Statut
            <select name="statut">
                <?php foreach (['brouillon' => 'Brouillon', 'publie' => 'Publié', 'archive' => 'Archivé'] as $value => $label): ?>
                    <option value="<?= Html::echapper($value) ?>" <?= ($article['statut'] ?? 'brouillon') === $value ? 'selected' : '' ?>><?= Html::echapper($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Date de publication<input type="datetime-local" name="date_publication" value="<?= Html::echapper($datePublicationForm) ?>"></label>
        <label>Image (chemin de la médiathèque ou URL HTTPS)
            <input type="text" name="image" maxlength="500" value="<?= Html::echapper($article['image'] ?? '') ?>" list="liste-medias-actualites">
        </label>
        <?php if ($medias): ?><datalist id="liste-medias-actualites"><?php foreach ($medias as $media): ?><option value="<?= Html::echapper($media['chemin']) ?>"><?= Html::echapper($media['nom_original']) ?></option><?php endforeach; ?></datalist><?php endif; ?>
        <label class="admin-form-wide">Résumé<textarea name="resume" rows="3" maxlength="20000"><?= Html::echapper($article['resume'] ?? '') ?></textarea></label>
        <label class="admin-form-wide">Article<textarea name="contenu" rows="12" maxlength="150000" required><?= Html::echapper($article['contenu'] ?? '') ?></textarea></label>
        <label>Titre SEO<input type="text" name="meta_titre" maxlength="200" value="<?= Html::echapper($article['meta_titre'] ?? '') ?>"></label>
        <label>Description SEO<textarea name="meta_description" rows="3" maxlength="500"><?= Html::echapper($article['meta_description'] ?? '') ?></textarea></label>
        <div class="admin-form-actions admin-form-wide">
            <button class="button button-primary" type="submit">Enregistrer l’article</button>
            <a href="<?= Html::echapper(Html::url('/admin/medias')) ?>">Téléverser une image</a>
            <?php if ($article): ?><a href="<?= Html::echapper(Html::url('/admin/contenus/actualites')) ?>">Nouvel article</a><?php endif; ?>
        </div>
    </form>
</section>
<section class="admin-card">
    <h2>Articles enregistrés</h2>
    <?php if ($actualites): ?>
        <div class="admin-table-wrap"><table>
            <thead><tr><th>Article</th><th>Catégorie</th><th>Publication</th><th>Statut</th><th>Actions</th></tr></thead>
            <tbody><?php foreach ($actualites as $item): ?>
                <tr>
                    <td><strong><?= Html::echapper($item['titre']) ?></strong><small><?= Html::echapper($item['slug']) ?></small></td>
                    <td><?= Html::echapper($item['categorie'] ?? '—') ?></td>
                    <td><?= Html::echapper($item['date_publication'] ?? '—') ?></td>
                    <td><?= Html::echapper($item['statut']) ?></td>
                    <td class="admin-actions">
                        <a href="<?= Html::echapper(Html::url('/admin/contenus/actualites?id=' . (int) $item['id'])) ?>">Modifier</a>
                        <?php if ($item['statut'] === 'publie'): ?><a href="<?= Html::echapper(Html::url('/actualite/' . rawurlencode($item['slug']))) ?>" target="_blank" rel="noopener">Voir le public</a><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php else: ?><p class="empty-note">Aucun article éditorial enregistré.</p><?php endif; ?>
</section>
