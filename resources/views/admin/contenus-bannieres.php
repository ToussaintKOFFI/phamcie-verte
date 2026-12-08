<?php

use App\Helpers\Html;

?>
<section class="admin-page-heading">
    <p class="eyebrow"><span class="eyebrow-line"></span> Accueil</p>
    <h1>Bannières</h1>
    <p>Les bannières visibles sont déterminées par leur position, leur statut et leurs dates de publication.</p>
</section>
<p class="admin-shortcuts">
    <a href="<?= Html::echapper(Html::url('/admin/contenus/banniere?position=accueil')) ?>">Créer une bannière d’accueil <span aria-hidden="true">＋</span></a>
    <a href="<?= Html::echapper(Html::url('/admin/contenus/banniere?position=promotion_accueil')) ?>">Créer une promotion <span aria-hidden="true">＋</span></a>
</p>
<section class="admin-card">
    <div class="admin-table-wrap">
        <table>
            <thead><tr><th>Contenu</th><th>Position</th><th>Ordre</th><th>Publication</th><th>Actions</th></tr></thead>
            <tbody>
                <?php if (!$bannieres): ?><tr><td colspan="5">Aucune bannière enregistrée.</td></tr><?php endif; ?>
                <?php foreach ($bannieres as $banniere): ?>
                    <tr>
                        <td><strong><?= Html::echapper($banniere['titre']) ?></strong><small><?= Html::echapper($banniere['sous_titre'] ?? '') ?></small></td>
                        <td><?= Html::echapper($banniere['position']) ?></td>
                        <td><?= (int) $banniere['ordre'] ?></td>
                        <td><?= (int) $banniere['statut'] === 1 ? 'Active' : 'Désactivée' ?><small><?= Html::echapper($banniere['date_debut'] ?? 'Sans date de début') ?> → <?= Html::echapper($banniere['date_fin'] ?? 'Sans date de fin') ?></small></td>
                        <td class="admin-actions">
                            <a href="<?= Html::echapper(Html::url('/admin/contenus/banniere?id=' . (int) $banniere['id'])) ?>">Modifier</a>
                            <form action="<?= Html::echapper(Html::url('/admin/contenus/banniere/statut')) ?>" method="post">
                                <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                                <input type="hidden" name="id" value="<?= (int) $banniere['id'] ?>">
                                <button type="submit"><?= (int) $banniere['statut'] === 1 ? 'Désactiver' : 'Activer' ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
