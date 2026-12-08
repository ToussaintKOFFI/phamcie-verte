<?php

use App\Helpers\Html;

$plante = $planteModification ?? [];
?>
<section class="admin-page-heading">
    <p class="eyebrow"><span class="eyebrow-line"></span> Encyclopédie</p>
    <h1>Plantes médicinales</h1>
    <p>Les modifications repassent en validation. Une publication exige des références vérifiées.</p>
</section>
<section class="admin-card health-admin-card">
    <h2>Fiches existantes</h2>
    <?php if ($plantes): ?>
        <div class="admin-table-wrap"><table>
            <thead><tr><th>Plante</th><th>Statut</th><th>Sources vérifiées</th><th>Action</th></tr></thead>
            <tbody><?php foreach ($plantes as $item): ?>
                <tr>
                    <td><strong><?= Html::echapper($item['nom_courant']) ?></strong><small><em><?= Html::echapper($item['nom_scientifique']) ?></em></small></td>
                    <td><?= Html::echapper(str_replace('_', ' ', $item['statut'])) ?></td>
                    <td><?= (int) $item['sources_verifiees'] ?></td>
                    <td><a href="<?= Html::echapper(Html::url('/admin/sante/plantes?id=' . (int) $item['id'])) ?>">Modifier</a></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php else: ?><p class="empty-note">Aucune fiche plante n’est encore enregistrée.</p><?php endif; ?>
</section>

<?php if ($peutVerifier): ?>
<section class="admin-card health-admin-card">
    <h2><?= $plante ? 'Modifier une fiche' : 'Créer une fiche en brouillon' ?></h2>
    <form class="admin-form health-admin-form" action="<?= Html::echapper(Html::url('/admin/sante/plantes/enregistrer')) ?>" method="post" enctype="multipart/form-data">
        <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
        <input type="hidden" name="id" value="<?= (int) ($plante['id'] ?? 0) ?: '' ?>">
        <div class="health-admin-fields">
            <label>Nom courant<input type="text" name="nom_courant" maxlength="180" value="<?= Html::echapper($plante['nom_courant'] ?? '') ?>" required></label>
            <label>Nom scientifique<input type="text" name="nom_scientifique" maxlength="200" value="<?= Html::echapper($plante['nom_scientifique'] ?? '') ?>" required></label>
            <label>Noms locaux<input type="text" name="nom_local" maxlength="180" value="<?= Html::echapper($plante['nom_local'] ?? '') ?>"></label>
            <label>Famille botanique<input type="text" name="famille" maxlength="150" value="<?= Html::echapper($plante['famille'] ?? '') ?>"></label>
            <label class="health-admin-wide">Origine géographique<textarea name="origine" rows="2" maxlength="10000"><?= Html::echapper($plante['origine'] ?? '') ?></textarea></label>
            <label class="health-admin-wide">Description botanique<textarea name="description" rows="5" maxlength="100000" required><?= Html::echapper($plante['description'] ?? '') ?></textarea></label>
            <label>Parties utilisées<textarea name="parties_utilisees" rows="3" maxlength="10000"><?= Html::echapper($plante['parties_utilisees'] ?? '') ?></textarea></label>
            <label>Usages traditionnels documentés<textarea name="usages_traditionnels" rows="4" maxlength="50000"><?= Html::echapper($plante['usages_traditionnels'] ?? '') ?></textarea></label>
            <label>Niveau de preuve (description éditoriale)<textarea name="niveau_preuve_scientifique" rows="3" maxlength="20000"><?= Html::echapper($plante['niveau_preuve_scientifique'] ?? '') ?></textarea></label>
            <label>Précautions<textarea name="precautions" rows="4" maxlength="50000"><?= Html::echapper($plante['precautions'] ?? '') ?></textarea></label>
            <label>Contre-indications documentées<textarea name="contre_indications" rows="3" maxlength="30000"><?= Html::echapper($plante['contre_indications'] ?? '') ?></textarea></label>
            <label>Interactions documentées<textarea name="interactions" rows="3" maxlength="30000"><?= Html::echapper($plante['interactions'] ?? '') ?></textarea></label>
            <label>Notes de références<textarea name="references_scientifiques" rows="3" maxlength="30000"><?= Html::echapper($plante['references_scientifiques'] ?? '') ?></textarea></label>
            <label>Mise en avant
                <select name="a_la_une">
                    <option value="0">Non</option>
                    <option value="1" <?= (int) ($plante['a_la_une'] ?? 0) === 1 ? 'selected' : '' ?>>Oui</option>
                </select>
            </label>
            <label>Ajouter des images JPEG, PNG ou WebP (8 maximum, 5 Mo chacune)
                <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple>
            </label>
            <label>Texte alternatif des nouvelles images
                <input type="text" name="texte_alternatif_images" maxlength="200" value="<?= Html::echapper($plante['nom_courant'] ?? '') ?>">
            </label>
        </div>
        <?php if ($categories): ?>
            <fieldset class="health-admin-picker">
                <legend>Catégories validées</legend>
                <?php foreach ($categories as $categorie): ?>
                    <label><input type="checkbox" name="categories[]" value="<?= (int) $categorie['id'] ?>" <?= in_array((int) $categorie['id'], array_map('intval', $plante['categories'] ?? []), true) ? 'checked' : '' ?>> <?= Html::echapper($categorie['nom']) ?></label>
                <?php endforeach; ?>
            </fieldset>
        <?php else: ?><p class="admin-notice">Créez et validez d’abord une catégorie pour classer cette fiche.</p><?php endif; ?>
        <fieldset class="health-admin-picker">
            <legend>Sources associées à la fiche</legend>
            <?php if ($sources): foreach ($sources as $source): ?>
                <label>
                    <input type="checkbox" name="sources[]" value="<?= (int) $source['id'] ?>" <?= in_array((int) $source['id'], array_map('intval', $plante['sources'] ?? []), true) ? 'checked' : '' ?>>
                    <?= Html::echapper($source['titre']) ?><?= (int) $source['est_verifiee'] === 1 ? ' · vérifiée' : ' · en attente' ?>
                </label>
            <?php endforeach; else: ?>
                <p>Aucune source documentaire. <a href="<?= Html::echapper(Html::url('/admin/sante/sources')) ?>">Enregistrer une source</a>.</p>
            <?php endif; ?>
        </fieldset>
        <?php if ($produits): ?>
            <fieldset class="health-admin-picker">
                <legend>Produits publiés associés (sans allégation de bénéfice)</legend>
                <?php foreach ($produits as $produit): ?>
                    <label><input type="checkbox" name="produits[]" value="<?= (int) $produit['id'] ?>" <?= in_array((int) $produit['id'], array_map('intval', $plante['produits'] ?? []), true) ? 'checked' : '' ?>> <?= Html::echapper($produit['nom']) ?></label>
                <?php endforeach; ?>
            </fieldset>
        <?php endif; ?>
        <?php if (!empty($plante['images'])): ?>
            <fieldset class="health-admin-images">
                <legend>Images actuelles — choisir l’image principale ou supprimer une image</legend>
                <div class="health-admin-image-grid">
                    <?php foreach ($plante['images'] as $image): ?>
                        <label class="health-admin-image">
                            <img src="<?= Html::echapper(Html::url($image['chemin_image'])) ?>" alt="<?= Html::echapper($image['texte_alternatif'] ?: $image['description'] ?: $plante['nom_courant']) ?>">
                            <span><input type="radio" name="image_principale" value="<?= (int) $image['id'] ?>" <?= (int) $image['est_principale'] === 1 ? 'checked' : '' ?>> Principale</span>
                            <span><input type="checkbox" name="supprimer_images[]" value="<?= (int) $image['id'] ?>> Supprimer</span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
        <?php endif; ?>
        <button class="button button-dark" type="submit">Enregistrer en attente de validation</button>
    </form>

    <?php if ($plante): ?>
        <div class="health-admin-actions">
            <?php if ($peutPublier && $plante['statut'] !== 'publie'): ?>
                <form action="<?= Html::echapper(Html::url('/admin/sante/plantes/publier')) ?>" method="post">
                    <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                    <input type="hidden" name="id" value="<?= (int) $plante['id'] ?>">
                    <button class="button button-dark" type="submit">Publier après contrôle des sources</button>
                </form>
            <?php endif; ?>
            <form action="<?= Html::echapper(Html::url('/admin/sante/plantes/archiver')) ?>" method="post">
                <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                <input type="hidden" name="id" value="<?= (int) $plante['id'] ?>">
                <button class="button button-outline" type="submit">Désactiver / archiver</button>
            </form>
        </div>
    <?php endif; ?>
</section>

<?php if ($plante): ?>
<section class="admin-card health-admin-card">
    <h2>Propriétés documentées et niveau de preuve</h2>
    <?php if (!empty($plante['informations'])): ?>
        <?php foreach ($plante['informations'] as $information): ?>
            <details class="health-admin-evidence" open>
                <summary><?= Html::echapper($information['propriete']) ?> — <?= Html::echapper(str_replace('_', ' ', $information['statut_verification'])) ?></summary>
                <form class="admin-form" action="<?= Html::echapper(Html::url('/admin/sante/plantes/informations/enregistrer')) ?>" method="post">
                    <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                    <input type="hidden" name="id" value="<?= (int) $information['id'] ?>">
                    <input type="hidden" name="plante_id" value="<?= (int) $plante['id'] ?>">
                    <label>Propriété étudiée<input type="text" name="propriete" maxlength="220" value="<?= Html::echapper($information['propriete']) ?>" required></label>
                    <label>Résumé strictement documenté<textarea name="resume" rows="3" maxlength="20000" required><?= Html::echapper($information['resume']) ?></textarea></label>
                    <label>Niveau / type de preuve décrit par la source<input type="text" name="niveau_preuve" maxlength="150" value="<?= Html::echapper($information['niveau_preuve']) ?>" required></label>
                    <label>Sources associées
                        <select name="sources[]" multiple size="4">
                            <?php foreach ($sources as $source): ?>
                                <option value="<?= (int) $source['id'] ?>" <?= in_array((int) $source['id'], array_map('intval', $information['sources']), true) ? 'selected' : '' ?>>
                                    <?= Html::echapper($source['titre']) ?><?= (int) $source['est_verifiee'] === 1 ? ' · vérifiée' : ' · en attente' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Validation
                        <select name="statut_verification">
                            <option value="a_verifier" <?= $information['statut_verification'] === 'a_verifier' ? 'selected' : '' ?>>À vérifier</option>
                            <option value="verifiee" <?= $information['statut_verification'] === 'verifiee' ? 'selected' : '' ?>>Vérifiée (exige une source vérifiée)</option>
                        </select>
                    </label>
                    <label>Ordre<input type="number" name="ordre" min="0" max="100000" value="<?= (int) $information['ordre'] ?>"></label>
                    <button class="button button-dark" type="submit">Enregistrer l’information</button>
                </form>
                <form action="<?= Html::echapper(Html::url('/admin/sante/plantes/informations/supprimer')) ?>" method="post">
                    <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                    <input type="hidden" name="id" value="<?= (int) $information['id'] ?>">
                    <input type="hidden" name="plante_id" value="<?= (int) $plante['id'] ?>">
                    <button class="health-admin-text-button" type="submit">Supprimer cette information</button>
                </form>
            </details>
        <?php endforeach; ?>
    <?php else: ?><p class="empty-note">Aucune propriété étudiée n’est documentée.</p><?php endif; ?>
    <details class="health-admin-evidence">
        <summary>Ajouter une propriété étudiée</summary>
        <form class="admin-form" action="<?= Html::echapper(Html::url('/admin/sante/plantes/informations/enregistrer')) ?>" method="post">
            <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
            <input type="hidden" name="plante_id" value="<?= (int) $plante['id'] ?>">
            <label>Propriété<input type="text" name="propriete" maxlength="220" required></label>
            <label>Résumé documenté<textarea name="resume" rows="3" maxlength="20000" required></textarea></label>
            <label>Niveau / type de preuve<input type="text" name="niveau_preuve" maxlength="150" required></label>
            <label>Sources associées
                <select name="sources[]" multiple size="4">
                    <?php foreach ($sources as $source): ?>
                        <option value="<?= (int) $source['id'] ?>"><?= Html::echapper($source['titre']) ?><?= (int) $source['est_verifiee'] === 1 ? ' · vérifiée' : ' · en attente' ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Validation
                <select name="statut_verification">
                    <option value="a_verifier">À vérifier</option>
                    <option value="verifiee">Vérifiée (exige une source vérifiée)</option>
                </select>
            </label>
            <label>Ordre<input type="number" name="ordre" min="0" max="100000" value="0"></label>
            <button class="button button-dark" type="submit">Ajouter l’information</button>
        </form>
    </details>
</section>
<?php endif; ?>
<?php else: ?>
    <p class="admin-notice">La permission de vérification scientifique est requise pour consulter et modifier les fiches détaillées.</p>
<?php endif; ?>
