<?php

use App\Helpers\Html;

$formation = $formation ?? [];
?>
<section class="admin-page-heading">
    <p class="eyebrow"><span class="eyebrow-line"></span> Page d’accueil · Académie</p>
    <h1>Formations</h1>
    <p>Les formations publiées apparaissent dans la section Académie de la page d’accueil.</p>
</section>
<section class="admin-card">
    <h2><?= $formation ? 'Modifier une formation' : 'Ajouter une formation' ?></h2>
    <form class="admin-form admin-product-fields" action="<?= Html::echapper(Html::url('/admin/contenus/formations/enregistrer')) ?>" method="post">
        <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
        <input type="hidden" name="id" value="<?= Html::echapper((string) ($formation['id'] ?? '')) ?>">
        <label>Titre<input type="text" name="titre" maxlength="200" value="<?= Html::echapper($formation['titre'] ?? '') ?>" required></label>
        <label>Type
            <select name="type_formation">
                <?php foreach (['en_ligne' => 'En ligne', 'presentiel' => 'Présentiel', 'hybride' => 'Hybride'] as $value => $label): ?>
                    <option value="<?= Html::echapper($value) ?>" <?= ($formation['type_formation'] ?? 'en_ligne') === $value ? 'selected' : '' ?>><?= Html::echapper($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Niveau<input type="text" name="niveau" maxlength="80" value="<?= Html::echapper($formation['niveau'] ?? '') ?>"></label>
        <label>Durée (heures)<input type="number" name="duree_heures" min="0" max="100000" value="<?= (int) ($formation['duree_heures'] ?? 0) ?>"></label>
        <label>Prix (FCFA)<input type="number" name="prix" min="0" step="0.01" value="<?= Html::echapper((string) ($formation['prix'] ?? '0')) ?>" required></label>
        <label>Statut
            <select name="statut">
                <?php foreach (['brouillon' => 'Brouillon', 'publie' => 'Publié', 'archive' => 'Archivé'] as $value => $label): ?>
                    <option value="<?= Html::echapper($value) ?>" <?= ($formation['statut'] ?? 'brouillon') === $value ? 'selected' : '' ?>><?= Html::echapper($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Date et heure d’envoi de l’annonce (UTC, facultatif)
            <input type="datetime-local" name="notification_programmee_le" value="<?= Html::echapper(str_replace(' ', 'T', substr((string) ($formation['notification_programmee_le'] ?? ''), 0, 16))) ?>">
            <small>Laisser vide pour utiliser le délai défini dans Automatisations. Une date choisie remplace ce délai.</small>
        </label>
        <label class="admin-form-wide">Description<textarea name="description" rows="5" maxlength="100000" required><?= Html::echapper($formation['description'] ?? '') ?></textarea></label>
        <label class="admin-form-wide">Objectifs<textarea name="objectifs" rows="3" maxlength="100000"><?= Html::echapper($formation['objectifs'] ?? '') ?></textarea></label>
        <label class="admin-form-wide">Programme<textarea name="programme" rows="4" maxlength="150000"><?= Html::echapper($formation['programme'] ?? '') ?></textarea></label>
        <label>Image de couverture (chemin de la médiathèque ou URL HTTPS)
            <input type="text" name="image" maxlength="500" value="<?= Html::echapper($formation['image'] ?? '') ?>" list="liste-medias-formations">
        </label>
        <?php if ($medias): ?><datalist id="liste-medias-formations"><?php foreach ($medias as $media): ?><option value="<?= Html::echapper($media['chemin']) ?>"><?= Html::echapper($media['nom_original']) ?></option><?php endforeach; ?></datalist><?php endif; ?>
        <div class="admin-form-actions admin-form-wide">
            <button class="button button-primary" type="submit">Enregistrer la formation</button>
            <a href="<?= Html::echapper(Html::url('/admin/medias')) ?>">Téléverser une image</a>
            <?php if ($formation): ?><a href="<?= Html::echapper(Html::url('/admin/contenus/formations')) ?>">Nouvelle formation</a><?php endif; ?>
        </div>
    </form>
</section>
<section class="admin-card">
    <h2>Formations enregistrées</h2>
    <?php if ($formations): ?>
        <div class="admin-table-wrap"><table>
            <thead><tr><th>Formation</th><th>Type</th><th>Tarif</th><th>Statut public</th><th>Action</th></tr></thead>
            <tbody><?php foreach ($formations as $item): ?>
                <tr>
                    <td><strong><?= Html::echapper($item['titre']) ?></strong><small><?= Html::echapper($item['slug']) ?></small></td>
                    <td><?= Html::echapper(str_replace('_', ' ', $item['type_formation'])) ?></td>
                    <td><?= (float) $item['prix'] > 0 ? number_format((float) $item['prix'], 0, ',', ' ') . ' FCFA' : 'Gratuit' ?></td>
                    <td><?= Html::echapper($item['statut']) ?></td>
                    <td><a href="<?= Html::echapper(Html::url('/admin/contenus/formations?id=' . (int) $item['id'])) ?>">Modifier</a></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php else: ?><p class="empty-note">Aucune formation enregistrée.</p><?php endif; ?>
</section>
