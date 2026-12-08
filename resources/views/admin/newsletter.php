<?php

use App\Helpers\Html;

$pagesTotal = max(1, (int) ceil($total / 50));
?>
<section class="admin-page-heading">
    <p class="eyebrow"><span class="eyebrow-line"></span> Communications</p>
    <h1>Abonnés à la newsletter</h1>
    <p><?= (int) $total ?> inscription<?= $total === 1 ? '' : 's' ?> correspondant aux filtres.</p>
</section>
<section class="admin-card">
    <form class="admin-filter-form newsletter-filter-form" method="get" action="<?= Html::echapper(Html::url('/admin/newsletter')) ?>">
        <label>Adresse e-mail<input type="search" name="q" value="<?= Html::echapper($recherche) ?>" maxlength="100"></label>
        <label>Statut<select name="statut"><option value="">Tous</option><option value="actif" <?= $statutFiltre === 'actif' ? 'selected' : '' ?>>Actif</option><option value="desinscrit" <?= $statutFiltre === 'desinscrit' ? 'selected' : '' ?>>Désinscrit</option></select></label>
        <button class="button button-primary" type="submit">Filtrer</button>
    </form>
</section>
<section class="admin-card">
    <div class="admin-table-wrap"><table>
        <thead><tr><th>Abonné</th><th>Statut</th><th>Inscription</th><th>Désinscription</th></tr></thead>
        <tbody>
            <?php if (!$abonnements): ?><tr><td colspan="4">Aucun abonné trouvé.</td></tr><?php endif; ?>
            <?php foreach ($abonnements as $abonnement): ?>
                <tr><td><strong><?= Html::echapper($abonnement['email']) ?></strong><small><?= Html::echapper($abonnement['nom'] ?? '') ?></small></td><td><?= Html::echapper(ucfirst($abonnement['statut'])) ?></td><td><?= Html::echapper($abonnement['date_inscription']) ?></td><td><?= Html::echapper($abonnement['date_desinscription'] ?? '—') ?></td></tr>
            <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php if ($pagesTotal > 1): ?><nav class="admin-pagination" aria-label="Pagination newsletter">
        <?php if ($page > 1): ?><a href="<?= Html::echapper(Html::url('/admin/newsletter?' . http_build_query(['q' => $recherche, 'statut' => $statutFiltre, 'page' => $page - 1]))) ?>">Précédent</a><?php endif; ?>
        <span>Page <?= (int) $page ?> sur <?= $pagesTotal ?></span>
        <?php if ($page < $pagesTotal): ?><a href="<?= Html::echapper(Html::url('/admin/newsletter?' . http_build_query(['q' => $recherche, 'statut' => $statutFiltre, 'page' => $page + 1]))) ?>">Suivant</a><?php endif; ?>
    </nav><?php endif; ?>
</section>
