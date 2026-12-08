<?php

use App\Helpers\Html;

$source = $sourceModification ?? [];
?>
<section class="admin-page-heading">
    <p class="eyebrow"><span class="eyebrow-line"></span> Références documentaires</p>
    <h1>Sources</h1>
    <p>Une source n’est affichée comme référence vérifiée qu’après contrôle éditorial.</p>
</section>
<?php if ($peutVerifier): ?>
<section class="admin-card health-admin-card">
    <h2><?= $source ? 'Modifier une référence' : 'Ajouter une référence' ?></h2>
    <form class="admin-form health-admin-form" action="<?= Html::echapper(Html::url('/admin/sante/sources/enregistrer')) ?>" method="post">
        <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
        <input type="hidden" name="id" value="<?= (int) ($source['id'] ?? 0) ?: '' ?>">
        <label>Titre / citation bibliographique<input type="text" name="titre" maxlength="500" value="<?= Html::echapper($source['titre'] ?? '') ?>" required></label>
        <label>Auteur(s)<input type="text" name="auteur" maxlength="500" value="<?= Html::echapper($source['auteur'] ?? '') ?>"></label>
        <label>Revue, éditeur ou organisme<input type="text" name="publication" maxlength="300" value="<?= Html::echapper($source['publication'] ?? '') ?>"></label>
        <label>Année<input type="number" name="annee" min="1000" max="<?= (int) date('Y') + 1 ?>" value="<?= Html::echapper(isset($source['annee']) ? (string) $source['annee'] : '') ?>"></label>
        <label>DOI<input type="text" name="doi" maxlength="255" value="<?= Html::echapper($source['doi'] ?? '') ?>"></label>
        <label>URL HTTP(S)<input type="text" name="url" maxlength="1000" value="<?= Html::echapper($source['url'] ?? '') ?>"></label>
        <label>Type de source<input type="text" name="type_source" maxlength="100" value="<?= Html::echapper($source['type_source'] ?? '') ?>" placeholder="À renseigner selon la référence"></label>
        <label>Note éditoriale<textarea name="note" rows="3" maxlength="10000"><?= Html::echapper($source['note'] ?? '') ?></textarea></label>
        <p class="admin-notice">Toute modification d’une référence retire son statut vérifié. Elle devra être vérifiée de nouveau.</p>
        <button class="button button-dark" type="submit">Enregistrer la source</button>
        <?php if ($source): ?><a href="<?= Html::echapper(Html::url('/admin/sante/sources')) ?>">Annuler</a><?php endif; ?>
    </form>
</section>
<?php endif; ?>
<section class="admin-card health-admin-card">
    <h2>Références enregistrées</h2>
    <?php if ($sources): ?>
        <div class="admin-table-wrap"><table>
            <thead><tr><th>Citation</th><th>État</th><th>Actions</th></tr></thead>
            <tbody><?php foreach ($sources as $item): ?>
                <tr>
                    <td>
                        <strong><?= Html::echapper($item['titre']) ?></strong>
                        <small><?= Html::echapper(trim(($item['auteur'] ?? '') . ' ' . ($item['publication'] ?? '') . ' ' . ($item['annee'] ?? ''))) ?></small>
                        <?php if (!empty($item['doi'])): ?><small>DOI: <?= Html::echapper($item['doi']) ?></small><?php endif; ?>
                        <?php if (!empty($item['url'])): ?><small><a href="<?= Html::echapper($item['url']) ?>" target="_blank" rel="noopener noreferrer">Ouvrir la référence</a></small><?php endif; ?>
                    </td>
                    <td>
                        <?= (int) $item['est_verifiee'] === 1 ? 'Vérifiée' : 'En attente' ?>
                        <?php if (!empty($item['verificateur_nom'])): ?><small>Contrôle : <?= Html::echapper(trim($item['verificateur_prenom'] . ' ' . $item['verificateur_nom'])) ?></small><?php endif; ?>
                    </td>
                    <td class="admin-actions">
                        <?php if ($peutVerifier): ?>
                            <a href="<?= Html::echapper(Html::url('/admin/sante/sources?id=' . (int) $item['id'])) ?>">Modifier</a>
                            <form action="<?= Html::echapper(Html::url('/admin/sante/sources/verifier')) ?>" method="post">
                                <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                <input type="hidden" name="verifiee" value="<?= (int) $item['est_verifiee'] === 1 ? '0' : '1' ?>">
                                <button type="submit"><?= (int) $item['est_verifiee'] === 1 ? 'Retirer la vérification' : 'Marquer vérifiée' ?></button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php else: ?><p class="empty-note">Aucune source enregistrée. Aucune référence n’est présumée.</p><?php endif; ?>
</section>
