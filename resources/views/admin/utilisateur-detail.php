<?php

use App\Helpers\Html;

$peutGererUtilisateur = isset($adminContexte['permissions']['utilisateurs.gerer']);
$peutAffecterRoles = $peutGererUtilisateur && isset($adminContexte['permissions']['roles.gerer']);
$rolesSelectionnes = array_fill_keys(array_column($rolesUtilisateur, 'id'), true);
$estMonCompte = (int) $utilisateur['id'] === (int) ($_SESSION['utilisateur_id'] ?? 0);
$photoUtilisateur = \App\Services\PhotoProfilService::estCheminValide($utilisateur['photo'] ?? null)
    ? Html::url($utilisateur['photo'])
    : null;
$initialeUtilisateur = function_exists('mb_substr')
    ? mb_substr($utilisateur['prenom'], 0, 1, 'UTF-8')
    : substr($utilisateur['prenom'], 0, 1);
?>
<section class="admin-page-heading">
    <p class="eyebrow"><span class="eyebrow-line"></span> Profil de compte</p>
    <h1><?= Html::echapper(trim($utilisateur['prenom'] . ' ' . $utilisateur['nom'])) ?></h1>
    <p>Compte créé le <?= Html::echapper($utilisateur['created_at']) ?> · <?= Html::echapper($utilisateur['email']) ?></p>
</section>
<?php if ($estMonCompte): ?>
    <section class="admin-card account-photo-card">
        <div class="account-photo-preview">
            <span class="account-photo-avatar" aria-hidden="true">
                <?php if ($photoUtilisateur !== null): ?><img src="<?= Html::echapper($photoUtilisateur) ?>" alt="">
                <?php else: ?><?= Html::echapper($initialeUtilisateur) ?><?php endif; ?>
            </span>
            <div><h2>Votre photo de profil</h2><p>Elle apparaît dans l’en-tête de l’administration.</p></div>
        </div>
        <form class="admin-profile-photo-form" action="<?= Html::echapper(Html::url('/admin/utilisateur/photo')) ?>" method="post" enctype="multipart/form-data">
            <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
            <label for="admin-profile-photo">Choisir une image
                <input id="admin-profile-photo" type="file" name="photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>
                <small>JPEG, PNG ou WebP · 5 Mo maximum</small>
            </label>
            <button class="button button-primary" type="submit"><i class="bi bi-camera" aria-hidden="true"></i> Enregistrer la photo</button>
        </form>
    </section>
<?php endif; ?>
<div class="admin-columns account-admin-columns">
    <section class="admin-card">
        <h2>Informations du compte</h2>
        <?php if ($peutGererUtilisateur): ?>
            <form class="admin-form" action="<?= Html::echapper(Html::url('/admin/utilisateurs/enregistrer')) ?>" method="post">
                <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                <input type="hidden" name="id" value="<?= (int) $utilisateur['id'] ?>">
                <label>Prénom<input name="prenom" value="<?= Html::echapper($utilisateur['prenom']) ?>" maxlength="100" required></label>
                <label>Nom<input name="nom" value="<?= Html::echapper($utilisateur['nom']) ?>" maxlength="100" required></label>
                <label>Adresse e-mail<input type="email" name="email" value="<?= Html::echapper($utilisateur['email']) ?>" maxlength="150" required></label>
                <label>Téléphone<input type="tel" name="telephone" value="<?= Html::echapper($utilisateur['telephone'] ?? '') ?>" maxlength="30"></label>
                <button class="button button-primary" type="submit">Enregistrer le profil</button>
            </form>
        <?php else: ?>
            <dl class="admin-definition-list">
                <dt>Prénom et nom</dt><dd><?= Html::echapper(trim($utilisateur['prenom'] . ' ' . $utilisateur['nom'])) ?></dd>
                <dt>E-mail</dt><dd><?= Html::echapper($utilisateur['email']) ?></dd>
                <dt>Téléphone</dt><dd><?= Html::echapper($utilisateur['telephone'] ?? 'Non renseigné') ?></dd>
            </dl>
        <?php endif; ?>
    </section>
    <section class="admin-card">
        <h2>État et rôles</h2>
        <p><span class="admin-status-badge is-<?= Html::echapper($utilisateur['statut']) ?>"><?= Html::echapper(ucfirst($utilisateur['statut'])) ?></span></p>
        <dl class="admin-definition-list">
            <dt>E-mail vérifié</dt><dd><?= Html::echapper($utilisateur['email_verifie_le'] ?: 'Non') ?></dd>
            <dt>Dernière connexion</dt><dd><?= Html::echapper($utilisateur['derniere_connexion'] ?: 'Jamais') ?></dd>
            <dt>Rôles</dt><dd><?= Html::echapper(implode(', ', array_column($rolesUtilisateur, 'nom')) ?: 'Aucun') ?></dd>
        </dl>
        <?php if ($peutGererUtilisateur && !$estMonCompte && !$estSuperAdministrateur && $utilisateur['statut'] !== 'bloque'): ?>
            <form class="admin-inline-form" action="<?= Html::echapper(Html::url('/admin/utilisateurs/statut')) ?>" method="post">
                <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                <input type="hidden" name="id" value="<?= (int) $utilisateur['id'] ?>">
                <input type="hidden" name="statut" value="<?= $utilisateur['statut'] === 'actif' ? 'suspendu' : 'actif' ?>">
                <button class="button <?= $utilisateur['statut'] === 'actif' ? 'button-outline' : 'button-primary' ?>" type="submit">
                    <?= $utilisateur['statut'] === 'actif' ? 'Suspendre le compte' : 'Réactiver le compte' ?>
                </button>
            </form>
        <?php elseif ($estSuperAdministrateur): ?>
            <p class="admin-notice">Le compte super-administrateur est protégé contre la suspension et la modification de ses rôles.</p>
        <?php endif; ?>
        <?php if ($peutAffecterRoles && !$estSuperAdministrateur && !$estMonCompte): ?>
            <form class="admin-form admin-role-form" action="<?= Html::echapper(Html::url('/admin/utilisateurs/roles')) ?>" method="post">
                <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                <input type="hidden" name="id" value="<?= (int) $utilisateur['id'] ?>">
                <fieldset>
                    <legend>Rôles administratifs attribuables</legend>
                    <?php foreach ($rolesDisponibles as $role): ?>
                        <label class="admin-checkbox-label">
                            <input type="checkbox" name="roles[]" value="<?= (int) $role['id'] ?>" <?= isset($rolesSelectionnes[$role['id']]) ? 'checked' : '' ?>>
                            <span><?= Html::echapper($role['nom']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>
                <p class="admin-form-hint">Les rôles client et super-administrateur ne sont pas modifiables ici. Vous ne pouvez pas attribuer de droits que vous ne possédez pas.</p>
                <button class="button button-primary" type="submit">Enregistrer les rôles</button>
            </form>
        <?php endif; ?>
    </section>
</div>
<?php if ($estMonCompte): ?>
    <section class="admin-card account-password-card">
        <h2>Sécurité du compte</h2>
        <p>Pour protéger votre compte, confirmez votre mot de passe actuel avant d’en choisir un nouveau.</p>
        <form class="admin-form" action="<?= Html::echapper(Html::url('/admin/utilisateur/mot-de-passe')) ?>" method="post">
            <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
            <label>Mot de passe actuel
                <input type="password" name="mot_de_passe_actuel" maxlength="200" autocomplete="current-password" required>
            </label>
            <label>Nouveau mot de passe
                <input type="password" name="nouveau_mot_de_passe" minlength="8" maxlength="72" autocomplete="new-password" required>
            </label>
            <label>Confirmer le nouveau mot de passe
                <input type="password" name="confirmation_mot_de_passe" minlength="8" maxlength="72" autocomplete="new-password" required>
            </label>
            <p class="admin-form-hint">8 caractères minimum. Limite technique : 72 octets.</p>
            <button class="button button-primary" type="submit">Modifier mon mot de passe</button>
        </form>
    </section>
<?php endif; ?>
<section class="admin-card">
    <h2>Historique des activités</h2>
    <div class="admin-table-wrap">
        <table>
            <thead><tr><th>Date</th><th>Module</th><th>Action</th><th>Détail</th></tr></thead>
            <tbody>
                <?php if (!$historique): ?><tr><td colspan="4">Aucune activité enregistrée pour ce compte.</td></tr><?php endif; ?>
                <?php foreach ($historique as $evenement): ?>
                    <tr><td><?= Html::echapper($evenement['created_at']) ?></td><td><?= Html::echapper($evenement['module']) ?></td><td><?= Html::echapper($evenement['action']) ?></td><td><?= Html::echapper($evenement['description'] ?? '') ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php if (isset($adminContexte['permissions']['utilisateurs.consulter']) || isset($adminContexte['permissions']['utilisateurs.gerer'])): ?>
    <p><a href="<?= Html::echapper(Html::url('/admin/utilisateurs')) ?>">← Retour aux utilisateurs</a></p>
<?php endif; ?>
