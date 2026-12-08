<?php

use App\Helpers\Html;

$temoignage = $temoignage ?? [];
?>
<section class="admin-page-heading">
    <p class="eyebrow"><span class="eyebrow-line"></span> Page d’accueil · Avis</p>
    <h1>Témoignages</h1>
    <p>Seuls les témoignages publiés apparaissent sur la page d’accueil. Vérifiez le consentement avant publication.</p>
</section>
<section class="admin-card">
    <h2><?= $temoignage ? 'Modifier un témoignage' : 'Ajouter un témoignage' ?></h2>
    <form class="admin-form" action="<?= Html::echapper(Html::url('/admin/contenus/temoignages/enregistrer')) ?>" method="post">
        <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
        <input type="hidden" name="id" value="<?= Html::echapper((string) ($temoignage['id'] ?? '')) ?>">
        <label>Nom affiché<input type="text" name="nom_affiche" maxlength="150" value="<?= Html::echapper($temoignage['nom_affiche'] ?? '') ?>" required></label>
        <label>Témoignage<textarea name="contenu" rows="5" maxlength="5000" required><?= Html::echapper($temoignage['contenu'] ?? '') ?></textarea></label>
        <label>Note facultative
            <select name="note">
                <option value="">Sans note</option>
                <?php for ($note = 1; $note <= 5; $note++): ?>
                    <option value="<?= $note ?>" <?= (int) ($temoignage['note'] ?? 0) === $note ? 'selected' : '' ?>><?= $note ?> / 5</option>
                <?php endfor; ?>
            </select>
        </label>
        <label>Publication
            <select name="statut">
                <?php foreach (['en_attente' => 'En attente', 'publie' => 'Publié', 'rejete' => 'Refusé'] as $value => $label): ?>
                    <option value="<?= Html::echapper($value) ?>" <?= ($temoignage['statut'] ?? 'en_attente') === $value ? 'selected' : '' ?>><?= Html::echapper($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="admin-form-actions">
            <button class="button button-primary" type="submit">Enregistrer le témoignage</button>
            <?php if ($temoignage): ?><a href="<?= Html::echapper(Html::url('/admin/contenus/temoignages')) ?>">Nouveau témoignage</a><?php endif; ?>
        </div>
    </form>
</section>
<section class="admin-card">
    <h2>Témoignages enregistrés</h2>
    <?php if ($temoignages): ?>
        <div class="admin-table-wrap"><table>
            <thead><tr><th>Nom</th><th>Extrait</th><th>Note</th><th>Statut</th><th>Action</th></tr></thead>
            <tbody><?php foreach ($temoignages as $item): ?>
                <tr>
                    <td><?= Html::echapper($item['nom_affiche']) ?></td>
                    <td><?= Html::echapper(Html::extrait($item['contenu'], 120)) ?></td>
                    <td><?= $item['note'] === null ? '—' : (int) $item['note'] . ' / 5' ?></td>
                    <td><?= Html::echapper(str_replace('_', ' ', $item['statut'])) ?></td>
                    <td><a href="<?= Html::echapper(Html::url('/admin/contenus/temoignages?id=' . (int) $item['id'])) ?>">Modifier</a></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php else: ?><p class="empty-note">Aucun témoignage enregistré.</p><?php endif; ?>
</section>
