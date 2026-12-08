<?php

use App\Helpers\Html;

$paramsAudit = array_filter([
    'q' => $rechercheAudit,
    'module' => $moduleAudit,
    'date_debut' => $debutAudit,
    'date_fin' => $finAudit,
], static fn(string $valeur): bool => $valeur !== '');
$urlPageAudit = static function (int $numero) use ($paramsAudit): string {
    return Html::url('/admin/audit?' . http_build_query($paramsAudit + ['page' => $numero]));
};
?>
<section class="admin-page-heading">
    <p class="eyebrow"><span class="eyebrow-line"></span> Traçabilité de la plateforme</p>
    <h1>Journal d’audit</h1>
    <p>Consultez les actions enregistrées par les modules de l’administration et recherchez les changements récents.</p>
</section>

<section class="admin-card audit-filter-card">
    <form action="<?= Html::echapper(Html::url('/admin/audit')) ?>" method="get" class="audit-filter-form">
        <label class="audit-search-field">Recherche
            <span><i class="bi bi-search" aria-hidden="true"></i><input type="search" name="q" value="<?= Html::echapper($rechercheAudit) ?>" placeholder="Action, description, compte…"></span>
        </label>
        <label>Module
            <select name="module">
                <option value="">Tous les modules</option>
                <?php foreach ($modulesAudit as $moduleDisponible): ?>
                    <option value="<?= Html::echapper($moduleDisponible) ?>" <?= $moduleAudit === $moduleDisponible ? 'selected' : '' ?>><?= Html::echapper(ucfirst(str_replace('_', ' ', $moduleDisponible))) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Du<input type="date" name="date_debut" value="<?= Html::echapper($debutAudit) ?>"></label>
        <label>Au<input type="date" name="date_fin" value="<?= Html::echapper($finAudit) ?>"></label>
        <div class="audit-filter-actions">
            <button class="button button-primary" type="submit"><i class="bi bi-funnel" aria-hidden="true"></i> Filtrer</button>
            <a class="button button-outline" href="<?= Html::echapper(Html::url('/admin/audit')) ?>">Effacer</a>
        </div>
    </form>
</section>

<section class="admin-card audit-table-card">
    <div class="audit-table-heading">
        <div><h2>Activité enregistrée</h2><p><?= number_format($totalAudit, 0, ',', ' ') ?> entrée<?= $totalAudit === 1 ? '' : 's' ?> trouvée<?= $totalAudit === 1 ? '' : 's' ?></p></div>
        <span class="audit-page-count">Page <?= (int) $pageAudit ?> sur <?= (int) $pagesAudit ?></span>
    </div>
    <?php if (!$entreesAudit): ?>
        <p class="audit-empty-state"><i class="bi bi-journal-x" aria-hidden="true"></i>Aucune entrée ne correspond à ces filtres.</p>
    <?php else: ?>
        <div class="audit-table-scroll">
            <table class="audit-table">
                <thead><tr><th>Date</th><th>Compte</th><th>Module</th><th>Action</th><th>Détails</th><th>Adresse IP</th></tr></thead>
                <tbody>
                <?php foreach ($entreesAudit as $entree): ?>
                    <?php $dateAudit = strtotime($entree['created_at']); ?>
                    <tr>
                        <td><time datetime="<?= Html::echapper($dateAudit !== false ? date(DATE_ATOM, $dateAudit) : $entree['created_at']) ?>"><?= Html::echapper($dateAudit !== false ? date('d/m/Y H:i', $dateAudit) : $entree['created_at']) ?></time></td>
                        <td><strong><?= Html::echapper(trim(($entree['prenom'] ?? '') . ' ' . ($entree['nom'] ?? '')) ?: 'Compte supprimé') ?></strong><?php if (!empty($entree['email'])): ?><small><?= Html::echapper($entree['email']) ?></small><?php endif; ?></td>
                        <td><span class="audit-module-pill"><?= Html::echapper(ucfirst(str_replace('_', ' ', $entree['module']))) ?></span></td>
                        <td><code><?= Html::echapper($entree['action']) ?></code></td>
                        <td><?= Html::echapper($entree['description'] ?? '—') ?></td>
                        <td><?= Html::echapper($entree['adresse_ip'] ?? '—') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($pagesAudit > 1): ?>
            <nav class="audit-pagination" aria-label="Pagination du journal d’audit">
                <?php if ($pageAudit > 1): ?><a href="<?= Html::echapper($urlPageAudit($pageAudit - 1)) ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Précédent</a><?php else: ?><span aria-disabled="true"><i class="bi bi-arrow-left" aria-hidden="true"></i> Précédent</span><?php endif; ?>
                <span><?= (int) $pageAudit ?> / <?= (int) $pagesAudit ?></span>
                <?php if ($pageAudit < $pagesAudit): ?><a href="<?= Html::echapper($urlPageAudit($pageAudit + 1)) ?>">Suivant <i class="bi bi-arrow-right" aria-hidden="true"></i></a><?php else: ?><span aria-disabled="true">Suivant <i class="bi bi-arrow-right" aria-hidden="true"></i></span><?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
