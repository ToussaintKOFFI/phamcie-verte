<?php

use App\Helpers\Html;

?>
<section class="admin-page">
    <div class="admin-page-heading"><div><p class="eyebrow">Fidélisation</p><h1>Abonnements</h1></div></div>
    <section class="admin-card">
        <h2>Créer une formule</h2>
        <form method="post" action="<?= Html::echapper(Html::url('/admin/abonnements/enregistrer')) ?>">
            <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
            <label>Nom <input name="nom" required maxlength="100"></label>
            <label>Description <textarea name="description" maxlength="1000"></textarea></label>
            <label>Prix <input name="prix" value="0" pattern="\d+(?:\.\d{1,2})?" required></label>
            <label>Durée en jours <input name="duree_jours" type="number" min="1" value="30" required></label>
            <label>Avantages JSON <textarea name="avantages" required>{}</textarea></label>
            <button class="button button-primary" type="submit">Créer</button>
        </form>
    </section>
    <section class="admin-card">
        <h2>Formules</h2>
        <?php foreach ($formules as $formule): ?>
            <p><strong><?= Html::echapper($formule['nom']) ?></strong> — <?= number_format((float) $formule['prix'], 0, ',', ' ') ?> FCFA — <?= (int) $formule['duree_jours'] ?> jours</p>
        <?php endforeach; ?>
    </section>
    <section class="admin-card">
        <h2>Abonnements clients</h2>
        <?php if (!$abonnements): ?>
            <p class="empty-state">Aucun abonnement enregistré.</p>
        <?php else: ?>
            <table>
                <thead><tr><th>Client</th><th>Formule</th><th>Statut</th><th>Fin</th></tr></thead>
                <tbody>
                    <?php foreach ($abonnements as $abonnement): ?>
                        <tr>
                            <td><?= Html::echapper($abonnement['prenom'] . ' ' . $abonnement['nom']) ?></td>
                            <td><?= Html::echapper($abonnement['formule_nom']) ?></td>
                            <td><?= Html::echapper($abonnement['statut']) ?></td>
                            <td><?= Html::echapper($abonnement['date_fin']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</section>
