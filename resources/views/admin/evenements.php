<?php

use App\Helpers\Html;

?>
<section class="admin-page">
    <div class="admin-page-heading">
        <div><p class="eyebrow">Contenus</p><h1>Événements</h1></div>
    </div>
    <section class="admin-card">
        <h2>Créer un événement</h2>
        <form method="post" action="<?= Html::echapper(Html::url('/admin/evenements/enregistrer')) ?>">
            <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
            <label>Titre <input name="titre" required maxlength="200"></label>
            <label>Description <textarea name="description" maxlength="100000"></textarea></label>
            <label>Lieu <input name="lieu" maxlength="200"></label>
            <label>Catégorie
                <select name="categorie" required>
                    <?php foreach (\App\Helpers\CategoriesEvenements::options() as $codeCategorie => $libelleCategorie): ?>
                        <option value="<?= Html::echapper($codeCategorie) ?>"><?= Html::echapper($libelleCategorie) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Date de début <input name="date_debut" type="datetime-local" required></label>
            <label>Date de fin <input name="date_fin" type="datetime-local"></label>
            <label>Prix <input name="prix" value="0" pattern="\d+(?:\.\d{1,2})?" required></label>
            <label>Capacité <input name="capacite" type="number" min="1"></label>
            <label>Statut
                <select name="statut">
                    <option value="brouillon">Brouillon</option>
                    <option value="publie">Publié</option>
                    <option value="termine">Terminé</option>
                    <option value="annule">Annulé</option>
                </select>
            </label>
            <button class="button button-primary" type="submit">Enregistrer</button>
        </form>
    </section>
    <section class="admin-card">
        <h2>Événements existants</h2>
        <?php if (!$evenements): ?>
            <p class="empty-state">Aucun événement enregistré.</p>
        <?php else: ?>
            <table>
                <thead><tr><th>Titre</th><th>Catégorie</th><th>Date</th><th>Lieu</th><th>Statut</th></tr></thead>
                <tbody>
                    <?php foreach ($evenements as $evenement): ?>
                        <tr>
                            <td><?= Html::echapper($evenement['titre']) ?></td>
                            <td><?= Html::echapper(\App\Helpers\CategoriesEvenements::libelle($evenement['categorie'] ?? null)) ?></td>
                            <td><?= Html::echapper($evenement['date_debut']) ?></td>
                            <td><?= Html::echapper($evenement['lieu'] ?? '') ?></td>
                            <td><?= Html::echapper($evenement['statut']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</section>
