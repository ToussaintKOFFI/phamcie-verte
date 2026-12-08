<?php

use App\Helpers\Html;

$permissionsParModule = [];
foreach ($permissionsDisponibles as $permission) {
    $permissionsParModule[$permission['module']][] = $permission;
}
?>
<section class="admin-page-heading">
    <p class="eyebrow"><span class="eyebrow-line"></span> Sécurité</p>
    <h1>Rôles et permissions</h1>
    <p>Les rôles existants sont conservés. Le rôle super-administrateur et ses permissions sont protégés.</p>
</section>
<div class="admin-columns roles-admin-columns">
    <section class="admin-card">
        <h2>Rôles existants</h2>
        <div class="admin-role-list">
            <?php foreach ($roles as $item): ?>
                <a class="<?= $role && (int) $role['id'] === (int) $item['id'] ? 'is-selected' : '' ?>" href="<?= Html::echapper(Html::url('/admin/roles?id=' . (int) $item['id'])) ?>">
                    <strong><?= Html::echapper($item['nom']) ?></strong>
                    <small><?= (int) $item['utilisateurs'] ?> compte<?= (int) $item['utilisateurs'] === 1 ? '' : 's' ?> · <?= (int) $item['permissions'] ?> permission<?= (int) $item['permissions'] === 1 ? '' : 's' ?></small>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="admin-card">
        <?php if (!$role): ?>
            <h2>Sélectionner un rôle</h2>
            <p>Choisissez un rôle dans la liste pour consulter ou modifier ses permissions.</p>
        <?php elseif ($role['nom'] === 'super_administrateur'): ?>
            <h2><?= Html::echapper($role['nom']) ?></h2>
            <p class="admin-notice">Ce rôle conserve ses permissions actuelles et ne peut pas être modifié depuis l’interface.</p>
            <p><?= Html::echapper($role['description'] ?? '') ?></p>
        <?php else: ?>
            <h2>Modifier le rôle : <?= Html::echapper($role['nom']) ?></h2>
            <form class="admin-form admin-permission-form" action="<?= Html::echapper(Html::url('/admin/roles/enregistrer')) ?>" method="post">
                <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                <input type="hidden" name="id" value="<?= (int) $role['id'] ?>">
                <label>Description<textarea name="description" rows="3" maxlength="1000"><?= Html::echapper($role['description'] ?? '') ?></textarea></label>
                <?php foreach ($permissionsParModule as $module => $permissions): ?>
                    <fieldset>
                        <legend><?= Html::echapper(ucfirst(str_replace('_', ' ', $module))) ?></legend>
                        <?php foreach ($permissions as $permission): ?>
                            <label class="admin-checkbox-label">
                                <input type="checkbox" name="permissions[]" value="<?= (int) $permission['id'] ?>" <?= isset($permissionsRole[$permission['id']]) ? 'checked' : '' ?>>
                                <span><strong><?= Html::echapper($permission['nom']) ?></strong><small><?= Html::echapper($permission['description'] ?? '') ?></small></span>
                            </label>
                        <?php endforeach; ?>
                    </fieldset>
                <?php endforeach; ?>
                <p class="admin-form-hint">Les permissions à attribuer doivent déjà faire partie de vos propres autorisations.</p>
                <button class="button button-primary" type="submit">Enregistrer le rôle</button>
            </form>
        <?php endif; ?>
    </section>
</div>
