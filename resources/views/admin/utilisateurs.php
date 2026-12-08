<?php

use App\Helpers\Html;

$baseQuery = ['q' => $terme, 'statut' => $statutFiltre, 'role' => $roleFiltre];
$pagesTotal = max(1, (int) ceil($total / 25));
?>
<section class="admin-page-heading">
    <p class="eyebrow"><span class="eyebrow-line"></span> Comptes et accès</p>
    <h1>Utilisateurs</h1>
    <p><?= (int) $total ?> compte<?= $total === 1 ? '' : 's' ?> correspondant aux filtres.</p>
</section>
<?php if (isset($adminContexte['permissions']['utilisateurs.gerer'])): ?>
    <section class="admin-card">
        <h2>Ajouter un administrateur</h2>
        <p>Créez un compte actif et attribuez-lui uniquement des rôles correspondant à vos propres autorisations.</p>
        <?php if ($rolesAttribuables): ?>
            <form class="admin-form" action="<?= Html::echapper(Html::url('/admin/utilisateurs/creer')) ?>" method="post">
                <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                <label>Prénom<input name="prenom" maxlength="100" required></label>
                <label>Nom<input name="nom" maxlength="100" required></label>
                <label>Adresse e-mail<input type="email" name="email" maxlength="150" autocomplete="email" required></label>
                <label>Téléphone<input type="tel" name="telephone" maxlength="30" autocomplete="tel"></label>
                <label>Mot de passe temporaire<input type="password" name="mot_de_passe" minlength="8" maxlength="200" autocomplete="new-password" required></label>
                <label>Confirmer le mot de passe<input type="password" name="confirmation_mot_de_passe" minlength="8" maxlength="200" autocomplete="new-password" required></label>
                <fieldset>
                    <legend>Rôles à attribuer</legend>
                    <?php foreach ($rolesAttribuables as $role): ?>
                        <label class="admin-checkbox-label">
                            <input type="checkbox" name="roles[]" value="<?= (int) $role['id'] ?>">
                            <span><?= Html::echapper($role['nom']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>
                <p class="admin-form-hint">Choisissez au moins un rôle. Communiquez le mot de passe temporaire au nouvel administrateur de façon sécurisée.</p>
                <button class="button button-primary" type="submit">Créer l’administrateur</button>
            </form>
        <?php else: ?>
            <p class="admin-notice">Aucun rôle administratif avec des permissions que vous pouvez attribuer n’est disponible.</p>
        <?php endif; ?>
    </section>
<?php endif; ?>
<section class="admin-card">
    <form method="get" action="<?= Html::echapper(Html::url('/admin/utilisateurs')) ?>" class="admin-filter-form">
        <label>Rechercher
            <input type="search" name="q" value="<?= Html::echapper($terme) ?>" maxlength="100" placeholder="Nom, prénom ou adresse e-mail">
        </label>
        <label>Statut
            <select name="statut">
                <option value="">Tous les statuts</option>
                <?php foreach (['actif' => 'Actif', 'suspendu' => 'Suspendu', 'bloque' => 'Bloqué'] as $valeur => $libelle): ?>
                    <option value="<?= Html::echapper($valeur) ?>" <?= $statutFiltre === $valeur ? 'selected' : '' ?>><?= Html::echapper($libelle) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Rôle
            <select name="role">
                <option value="">Tous les rôles</option>
                <?php foreach ($rolesDisponibles as $role): ?>
                    <option value="<?= (int) $role['id'] ?>" <?= $roleFiltre === (int) $role['id'] ? 'selected' : '' ?>><?= Html::echapper($role['nom']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button class="button button-primary" type="submit">Filtrer</button>
    </form>
</section>
<section class="admin-card">
    <div class="admin-table-wrap">
        <table>
            <thead><tr><th>Compte</th><th>Rôles</th><th>Statut</th><th>Dernière connexion</th><th>Inscription</th><th>Action</th></tr></thead>
            <tbody>
                <?php if (!$utilisateurs): ?>
                    <tr><td colspan="6">Aucun utilisateur ne correspond à la recherche.</td></tr>
                <?php else: ?>
                    <?php foreach ($utilisateurs as $utilisateur): ?>
                        <tr>
                            <td><strong><?= Html::echapper(trim($utilisateur['prenom'] . ' ' . $utilisateur['nom'])) ?></strong><small><?= Html::echapper($utilisateur['email']) ?></small></td>
                            <td><?= Html::echapper($utilisateur['roles'] !== '' ? $utilisateur['roles'] : 'Aucun rôle') ?></td>
                            <td><span class="admin-status-badge is-<?= Html::echapper($utilisateur['statut']) ?>"><?= Html::echapper(ucfirst($utilisateur['statut'])) ?></span></td>
                            <td><?= Html::echapper($utilisateur['derniere_connexion'] ?: 'Jamais') ?></td>
                            <td><?= Html::echapper($utilisateur['created_at']) ?></td>
                            <td><a href="<?= Html::echapper(Html::url('/admin/utilisateur?id=' . (int) $utilisateur['id'])) ?>">Consulter le profil</a></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pagesTotal > 1): ?>
        <nav class="admin-pagination" aria-label="Pagination des utilisateurs">
            <?php if ($page > 1): ?><a href="<?= Html::echapper(Html::url('/admin/utilisateurs?' . http_build_query($baseQuery + ['page' => $page - 1]))) ?>">Précédent</a><?php endif; ?>
            <span>Page <?= (int) $page ?> sur <?= $pagesTotal ?></span>
            <?php if ($page < $pagesTotal): ?><a href="<?= Html::echapper(Html::url('/admin/utilisateurs?' . http_build_query($baseQuery + ['page' => $page + 1]))) ?>">Suivant</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
