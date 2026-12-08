<?php

use App\Helpers\Html;

$faq = $faqModification ?? [];
$categorie = $categorieModification ?? [];
?>
<section class="admin-page-heading">
    <p class="eyebrow"><span class="eyebrow-line"></span> Contenu public</p>
    <h1>Foire aux questions</h1>
    <p>Publiez uniquement des réponses validées par la pharmacie. Les catégories et réponses restent vides tant qu’elles ne sont pas renseignées.</p>
</section>
<div class="contact-admin-faq-grid">
    <section class="admin-card contact-admin-card">
        <h2><?= $faq ? 'Modifier une question' : 'Rédiger une question' ?></h2>
        <form class="admin-form" action="<?= Html::echapper(Html::url('/admin/contact/faq/enregistrer')) ?>" method="post">
            <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
            <input type="hidden" name="id" value="<?= (int) ($faq['id'] ?? 0) ?: '' ?>">
            <label>Catégorie
                <select name="categorie_id" required>
                    <option value="">Choisir une catégorie</option>
                    <?php foreach ($categoriesFaq as $item): ?>
                        <option value="<?= (int) $item['id'] ?>" <?= (int) ($faq['categorie_id'] ?? 0) === (int) $item['id'] ? 'selected' : '' ?>>
                            <?= Html::echapper($item['nom']) ?><?= (int) $item['statut'] === 1 ? '' : ' · inactive' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Question<input type="text" name="question" maxlength="500" value="<?= Html::echapper($faq['question'] ?? '') ?>" required></label>
            <label>Réponse (texte brut)<textarea name="reponse" rows="7" maxlength="10000" required><?= Html::echapper($faq['reponse'] ?? '') ?></textarea></label>
            <label>Ordre<input type="number" name="ordre" min="0" max="100000" value="<?= (int) ($faq['ordre'] ?? 0) ?>"></label>
            <label>Publication
                <select name="statut">
                    <option value="brouillon" <?= ($faq['statut'] ?? 'brouillon') === 'brouillon' ? 'selected' : '' ?>>Brouillon</option>
                    <option value="publie" <?= ($faq['statut'] ?? '') === 'publie' ? 'selected' : '' ?>>Publié</option>
                </select>
            </label>
            <button class="button button-dark" type="submit">Enregistrer</button>
            <?php if ($faq): ?><a href="<?= Html::echapper(Html::url('/admin/contact/faq')) ?>">Nouvelle question</a><?php endif; ?>
        </form>
    </section>
    <section class="admin-card contact-admin-card">
        <h2><?= $categorie ? 'Modifier une catégorie' : 'Créer une catégorie FAQ' ?></h2>
        <form class="admin-form" action="<?= Html::echapper(Html::url('/admin/contact/faq/categories/enregistrer')) ?>" method="post">
            <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
            <input type="hidden" name="id" value="<?= (int) ($categorie['id'] ?? 0) ?: '' ?>">
            <label>Nom<input type="text" name="nom" maxlength="120" value="<?= Html::echapper($categorie['nom'] ?? '') ?>" required></label>
            <label>Ordre<input type="number" name="ordre" min="0" max="100000" value="<?= (int) ($categorie['ordre'] ?? 0) ?>"></label>
            <label>État
                <select name="statut">
                    <option value="0" <?= (int) ($categorie['statut'] ?? 0) === 0 ? 'selected' : '' ?>>Inactive</option>
                    <option value="1" <?= (int) ($categorie['statut'] ?? 0) === 1 ? 'selected' : '' ?>>Active</option>
                </select>
            </label>
            <button class="button button-outline" type="submit">Enregistrer la catégorie</button>
        </form>
        <h3>Catégories existantes</h3>
        <?php if ($categoriesFaq): ?>
            <ul class="contact-admin-category-list">
                <?php foreach ($categoriesFaq as $item): ?>
                    <li>
                        <span><?= Html::echapper($item['nom']) ?> · <?= (int) $item['statut'] === 1 ? 'active' : 'inactive' ?></span>
                        <a href="<?= Html::echapper(Html::url('/admin/contact/faq?categorie_id=' . (int) $item['id'])) ?>">Modifier</a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?><p class="empty-note">Aucune catégorie n’est configurée.</p><?php endif; ?>
    </section>
</div>
<section class="admin-card contact-admin-card">
    <h2>Questions enregistrées</h2>
    <?php if ($questions): ?>
        <div class="admin-table-wrap"><table>
            <thead><tr><th>Question</th><th>Catégorie</th><th>État</th><th>Action</th></tr></thead>
            <tbody><?php foreach ($questions as $item): ?>
                <tr>
                    <td><strong><?= Html::echapper($item['question']) ?></strong><small><?= Html::echapper($item['reponse']) ?></small></td>
                    <td><?= Html::echapper($item['categorie_nom']) ?></td>
                    <td><?= $item['statut'] === 'publie' ? 'Publié' : 'Brouillon' ?></td>
                    <td><a href="<?= Html::echapper(Html::url('/admin/contact/faq?id=' . (int) $item['id'])) ?>">Modifier</a></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php else: ?><p class="empty-note">Aucune réponse de FAQ n’est enregistrée.</p><?php endif; ?>
</section>
