<?php

use App\Helpers\Html;

?>
<section class="admin-page-heading">
    <p class="eyebrow"><span class="eyebrow-line"></span> Identité du site</p>
    <h1>Paramètres du site</h1>
    <p>Gérez ici l’identité du site, sa navigation, son pied de page et le forfait de livraison des livres.</p>
</section>
<section class="admin-card maintenance-settings-card">
    <div>
        <p class="eyebrow"><span class="eyebrow-line"></span> Disponibilité</p>
        <h2>Mode maintenance</h2>
        <p><?= $maintenanceActivee
            ? 'Le site public est actuellement en maintenance. L’administration et les API restent accessibles.'
            : 'Le site public est en ligne. Vous pouvez afficher temporairement une page de maintenance aux visiteurs.' ?></p>
        <span class="maintenance-state<?= $maintenanceActivee ? ' is-active' : '' ?>">
            <i class="bi bi-<?= $maintenanceActivee ? 'exclamation-circle' : 'check-circle' ?>" aria-hidden="true"></i>
            <?= $maintenanceActivee ? 'Maintenance activée' : 'Site en ligne' ?>
        </span>
    </div>
    <form action="<?= Html::echapper(Html::url('/admin/site/maintenance')) ?>" method="post">
        <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
        <input type="hidden" name="active" value="<?= $maintenanceActivee ? '0' : '1' ?>">
        <button class="button <?= $maintenanceActivee ? 'button-outline' : 'button-primary' ?>" type="submit">
            <?= $maintenanceActivee ? 'Remettre le site en ligne' : 'Activer la maintenance' ?>
        </button>
    </form>
</section>
<section class="admin-card content-form-card">
    <form class="admin-form" action="<?= Html::echapper(Html::url('/admin/contenus/parametres/enregistrer')) ?>" method="post">
        <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
        <label>Logo (chemin ou URL HTTPS)<input name="logo" value="<?= Html::echapper($parametres['site.logo_url'] ?? '') ?>" maxlength="500"></label>
        <label>Description du pied de page<textarea name="description_pied" rows="3" maxlength="500"><?= Html::echapper($parametres['site.footer_description'] ?? '') ?></textarea></label>
        <label>Texte d’informations légales<textarea name="texte_legal" rows="3" maxlength="1000"><?= Html::echapper($parametres['site.footer_legal'] ?? '') ?></textarea></label>
        <label>Avertissement santé<textarea name="avertissement_sante" rows="3" maxlength="1000"><?= Html::echapper($parametres['site.footer_health_notice'] ?? '') ?></textarea></label>
        <label>Frais de livraison des livres physiques (XOF)
            <input type="number" name="frais_livraison_livres" min="0" max="5000000" step="1" value="<?= Html::echapper($parametres['site.frais_livraison_livres'] ?? '0') ?>" required>
            <small>Ce forfait est ajouté une seule fois à chaque commande contenant au moins un livre physique. Les commandes numériques sont sans frais de livraison.</small>
        </label>
        <label>Navigation principale<textarea name="navigation" rows="8" maxlength="8000" placeholder="Accueil|/&#10;La pharmacie|/pharmacie&#10;Boutique|/boutique&#10;Contact|/contact"><?= Html::echapper($navigationTexte) ?></textarea></label>
        <label>Liens du pied de page<textarea name="liens_pied" rows="8" maxlength="8000" placeholder="La pharmacie|/pharmacie&#10;Boutique|/boutique&#10;Contact|/contact"><?= Html::echapper($liensPiedTexte) ?></textarea></label>
        <p class="admin-form-hint">Les URL acceptées sont des chemins internes (par exemple <code>/#actualites</code>), des liens HTTPS ou des adresses e-mail <code>mailto:</code>. Les liens externes s’ouvrent dans un nouvel onglet.</p>
        <button class="button button-primary" type="submit">Enregistrer les paramètres du site</button>
    </form>
</section>
