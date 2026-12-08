<?php

use App\Helpers\Html;

$libellesStatut = [
    'nouveau' => 'Nouveau',
    'en_cours' => 'En cours',
    'en_attente' => 'En attente',
    'resolu' => 'Résolu',
    'ferme' => 'Fermé',
];
$libellesPriorite = ['basse' => 'Basse', 'normale' => 'Normale', 'haute' => 'Haute', 'urgente' => 'Urgente'];
$compteurs = array_column($statistiques, 'nombre', 'statut');
?>
<section class="admin-page-heading">
    <p class="eyebrow"><span class="eyebrow-line"></span> Assistance</p>
    <h1>Demandes de contact</h1>
    <p>Les messages affichés ici sont privés et réservés aux personnes autorisées.</p>
</section>
<section class="contact-admin-stats" aria-label="Résumé des demandes">
    <?php foreach ($libellesStatut as $cle => $libelle): ?>
        <div><strong><?= (int) ($compteurs[$cle] ?? 0) ?></strong><span><?= Html::echapper($libelle) ?></span></div>
    <?php endforeach; ?>
</section>
<section class="admin-card contact-admin-card">
    <form class="contact-admin-filter" action="<?= Html::echapper(Html::url('/admin/contact')) ?>" method="get">
        <label>Rechercher une demande
            <input type="search" name="q" value="<?= Html::echapper($recherche) ?>" maxlength="100" placeholder="Référence, nom, courriel ou sujet">
        </label>
        <label>Statut
            <select name="statut">
                <option value="">Tous les statuts</option>
                <?php foreach ($libellesStatut as $cle => $libelle): ?>
                    <option value="<?= Html::echapper($cle) ?>" <?= $statut === $cle ? 'selected' : '' ?>><?= Html::echapper($libelle) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button class="button button-dark" type="submit">Filtrer</button>
    </form>
    <?php if ($demandes): ?>
        <div class="admin-table-wrap"><table>
            <thead><tr><th>Référence / expéditeur</th><th>Sujet</th><th>Catégorie</th><th>Statut</th><th>Priorité</th><th>Reçue</th><th></th></tr></thead>
            <tbody><?php foreach ($demandes as $demande): ?>
                <tr>
                    <td><strong><?= Html::echapper($demande['reference']) ?></strong><small><?= Html::echapper(trim($demande['prenom'] . ' ' . $demande['nom'])) ?></small><small><?= Html::echapper($demande['email']) ?></small></td>
                    <td><?= Html::echapper($demande['sujet']) ?><small><?= (int) $demande['nombre_messages'] ?> message<?= (int) $demande['nombre_messages'] === 1 ? '' : 's' ?></small></td>
                    <td><?= Html::echapper($demande['categorie_nom']) ?></td>
                    <td><span class="contact-status contact-status-<?= Html::echapper($demande['statut']) ?>"><?= Html::echapper($libellesStatut[$demande['statut']] ?? $demande['statut']) ?></span></td>
                    <td><?= Html::echapper($libellesPriorite[$demande['priorite']] ?? $demande['priorite']) ?></td>
                    <td><time datetime="<?= Html::echapper($demande['created_at']) ?>"><?= Html::echapper(date('d/m/Y H:i', strtotime($demande['created_at']))) ?></time></td>
                    <td><a href="<?= Html::echapper(Html::url('/admin/contact/demande?id=' . (int) $demande['id'])) ?>">Ouvrir</a></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
        <p class="contact-admin-limit">Les 200 demandes correspondant au filtre sont affichées, des plus urgentes aux plus récentes.</p>
    <?php else: ?>
        <p class="empty-note">Aucune demande ne correspond à ces critères.</p>
    <?php endif; ?>
</section>
