<?php

use App\Helpers\Html;

$produit = $produitModification ?? [];
?>
<section class="admin-page-heading">
    <p class="eyebrow"><span class="eyebrow-line"></span> Catalogue</p>
    <h1>Produits et stocks</h1>
</section>
<section class="admin-card admin-product-form">
    <h2><?= $produit ? 'Modifier un produit' : 'Ajouter un produit' ?></h2>
    <?php if (!$categories): ?>
        <p>Créez d’abord une catégorie active avant d’ajouter un produit.</p>
        <a href="<?= Html::echapper(Html::url('/admin/categories')) ?>">Gérer les catégories</a>
    <?php else: ?>
        <form class="admin-form admin-product-fields" action="<?= Html::echapper(Html::url('/admin/produits/enregistrer')) ?>" method="post" enctype="multipart/form-data">
            <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
            <input type="hidden" name="id" value="<?= Html::echapper((string) ($produit['id'] ?? '')) ?>">
            <label>Catégorie<select name="categorie_id" required>
                <option value="">Choisir une catégorie</option>
                <?php foreach ($categories as $categorie): ?>
                    <option value="<?= (int) $categorie['id'] ?>" <?= (int) ($produit['categorie_id'] ?? 0) === (int) $categorie['id'] ? 'selected' : '' ?>><?= Html::echapper($categorie['nom']) ?></option>
                <?php endforeach; ?>
            </select></label>
            <label>Référence<input type="text" name="reference" maxlength="100" value="<?= Html::echapper($produit['reference'] ?? '') ?>" required></label>
            <label>Nom<input type="text" name="nom" maxlength="200" value="<?= Html::echapper($produit['nom'] ?? '') ?>" required></label>
            <label>Prix de vente (FCFA)<input type="number" name="prix_vente" min="0.01" step="0.01" value="<?= Html::echapper($produit['prix_vente'] ?? '') ?>" required></label>
            <label>Prix promotionnel (facultatif)<input type="number" name="prix_promotionnel" min="0.01" step="0.01" value="<?= Html::echapper($produit['prix_promotionnel'] ?? '') ?>"></label>
            <label>Type<select name="type_produit">
                <option value="physique" <?= ($produit['type_produit'] ?? 'physique') === 'physique' ? 'selected' : '' ?>>Physique</option>
                <option value="numerique" <?= ($produit['type_produit'] ?? '') === 'numerique' ? 'selected' : '' ?>>Numérique</option>
            </select></label>
            <label>Statut<select name="statut">
                <?php foreach (['brouillon' => 'Brouillon', 'publie' => 'Publié', 'archive' => 'Archivé'] as $valeur => $libelle): ?>
                    <option value="<?= Html::echapper($valeur) ?>" <?= ($produit['statut'] ?? 'brouillon') === $valeur ? 'selected' : '' ?>><?= Html::echapper($libelle) ?></option>
                <?php endforeach; ?>
            </select></label>
            <label>Date et heure d’envoi de l’annonce (UTC, facultatif)
                <input type="datetime-local" name="notification_programmee_le" value="<?= Html::echapper(str_replace(' ', 'T', substr((string) ($produit['notification_programmee_le'] ?? ''), 0, 16))) ?>">
                <small>Laisser vide pour utiliser le délai défini dans Automatisations. Une date choisie remplace ce délai.</small>
            </label>
            <label class="admin-checkbox-label"><input type="checkbox" name="est_mis_en_avant" value="1" <?= (int) ($produit['est_mis_en_avant'] ?? 0) === 1 ? 'checked' : '' ?>> Afficher dans la sélection de la page d’accueil</label>
            <label>Description complète<textarea name="description" rows="5" maxlength="50000" required><?= Html::echapper($produit['description'] ?? '') ?></textarea></label>
            <label>Composition<textarea name="composition" rows="2"><?= Html::echapper($produit['composition'] ?? '') ?></textarea></label>
            <label>Origine<input type="text" name="origine" maxlength="150" value="<?= Html::echapper($produit['origine'] ?? '') ?>"></label>
            <label>Conditionnement<input type="text" name="conditionnement" maxlength="100" value="<?= Html::echapper($produit['conditionnement'] ?? '') ?>"></label>
            <label>Conseils d’utilisation validés<textarea name="usages_autorises" rows="3"><?= Html::echapper($produit['usages_autorises'] ?? '') ?></textarea></label>
            <label>Précautions validées<textarea name="precautions" rows="3"><?= Html::echapper($produit['precautions'] ?? '') ?></textarea></label>
            <label>Contre-indications validées<textarea name="contre_indications" rows="3"><?= Html::echapper($produit['contre_indications'] ?? '') ?></textarea></label>
            <label>Conservation<textarea name="conservation" rows="3"><?= Html::echapper($produit['conservation'] ?? '') ?></textarea></label>
            <label>Informations réglementaires<textarea name="informations_reglementaires" rows="3"><?= Html::echapper($produit['informations_reglementaires'] ?? '') ?></textarea></label>
            <label>Images JPEG, PNG ou WebP (10 images maximum, 5 Mo chacune)
                <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple>
            </label>
            <?php if (!empty($produit['images'])): ?>
                <div class="product-image-previews" aria-label="Images déjà enregistrées">
                    <?php foreach ($produit['images'] as $image): ?>
                        <img src="<?= Html::echapper(Html::url($image['chemin_image'])) ?>" alt="<?= Html::echapper($image['texte_alternatif'] ?? $produit['nom']) ?>" loading="lazy">
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <button class="button button-dark" type="submit">Enregistrer le produit</button>
            <?php if ($produit): ?><a href="<?= Html::echapper(Html::url('/admin/produits')) ?>">Annuler</a><?php endif; ?>
        </form>
    <?php endif; ?>
</section>
<section class="admin-card">
    <h2>Produits enregistrés</h2>
    <?php if ($produits): ?>
        <div class="admin-table-wrap">
            <table>
                <thead><tr><th>Produit</th><th>Catégorie</th><th>Prix</th><th>Stock</th><th>Statut</th><th>Accueil</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($produits as $item): ?>
                    <tr>
                        <td><strong><?= Html::echapper($item['nom']) ?></strong><small><?= Html::echapper($item['reference']) ?></small></td>
                        <td><?= Html::echapper($item['categorie_nom']) ?></td>
                        <td><?= number_format((float) $item['prix_vente'], 0, ',', ' ') ?> FCFA</td>
                        <td><?= $item['type_produit'] === 'numerique' ? 'Numérique' : (int) $item['stock_disponible'] ?></td>
                        <td><?= Html::echapper($item['statut']) ?></td>
                        <td><?= (int) $item['est_mis_en_avant'] === 1 ? 'En vedette' : '—' ?></td>
                        <td class="admin-actions">
                            <a href="<?= Html::echapper(Html::url('/admin/produits?id=' . (int) $item['id'])) ?>">Modifier</a>
                            <?php if ($item['type_produit'] === 'physique'): ?>
                                <form class="admin-stock-form" action="<?= Html::echapper(Html::url('/admin/produits/stock')) ?>" method="post">
                                    <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                                    <input type="hidden" name="produit_id" value="<?= (int) $item['id'] ?>">
                                    <label class="visually-hidden" for="lot-<?= (int) $item['id'] ?>">Numéro de lot</label>
                                    <input id="lot-<?= (int) $item['id'] ?>" type="text" name="numero_lot" placeholder="N° lot" maxlength="100" required>
                                    <label class="visually-hidden" for="stock-<?= (int) $item['id'] ?>">Quantité</label>
                                    <input id="stock-<?= (int) $item['id'] ?>" type="number" name="quantite" min="1" max="1000000" placeholder="Qté" required>
                                    <label class="visually-hidden" for="peremption-<?= (int) $item['id'] ?>">Date de péremption</label>
                                    <input id="peremption-<?= (int) $item['id'] ?>" type="date" name="date_peremption">
                                    <button type="submit">Entrée stock</button>
                                </form>
                            <?php endif; ?>
                            <?php if ($item['statut'] !== 'archive'): ?>
                                <form action="<?= Html::echapper(Html::url('/admin/produits/archiver')) ?>" method="post">
                                    <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                    <button type="submit">Archiver</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class="empty-note">Aucun produit n’est enregistré.</p>
    <?php endif; ?>
</section>
