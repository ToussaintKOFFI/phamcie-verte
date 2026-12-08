<?php

use App\Helpers\Html;
?>
<section class="admin-page-heading">
    <p class="eyebrow"><span class="eyebrow-line"></span> Gestion commerciale</p>
    <h1>Commandes</h1>
</section>
<section class="admin-card">
    <?php if ($commandes): ?>
        <div class="admin-table-wrap">
            <table>
                <thead><tr><th>Référence</th><th>Client</th><th>Total</th><th>Commande</th><th>Paiement</th><th>Date</th><th>Action autorisée</th></tr></thead>
                <tbody>
                <?php foreach ($commandes as $commande): ?>
                    <tr>
                        <td><?= Html::echapper($commande['numero_commande']) ?></td>
                        <td><?= Html::echapper($commande['nom_client']) ?></td>
                        <td><?= number_format((float) $commande['montant_total'], 0, ',', ' ') ?> <?= Html::echapper($commande['devise']) ?></td>
                        <td><?= Html::echapper(str_replace('_', ' ', $commande['statut'])) ?></td>
                        <td><?= Html::echapper(str_replace('_', ' ', $commande['statut_paiement'])) ?></td>
                        <td><?= Html::echapper(date('d/m/Y H:i', strtotime($commande['created_at']))) ?></td>
                        <td>
                            <?php if ($commande['statut'] === 'en_attente' && in_array($commande['statut_paiement'], ['en_attente', 'echoue'], true)): ?>
                                <form action="<?= Html::echapper(Html::url('/admin/commandes/statut')) ?>" method="post">
                                    <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                                    <input type="hidden" name="commande_id" value="<?= (int) $commande['id'] ?>">
                                    <input type="hidden" name="statut" value="annulee">
                                    <button type="submit">Annuler (non payée)</button>
                                </form>
                            <?php elseif ($commande['statut'] === 'payee' && $commande['statut_paiement'] === 'paye'): ?>
                                <form action="<?= Html::echapper(Html::url('/admin/commandes/statut')) ?>" method="post">
                                    <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                                    <input type="hidden" name="commande_id" value="<?= (int) $commande['id'] ?>">
                                    <input type="hidden" name="statut" value="en_preparation">
                                    <button type="submit">Passer en préparation</button>
                                </form>
                            <?php else: ?>
                                <span>—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class="empty-note">Aucune commande n’est enregistrée.</p>
        <p class="admin-notice">Le passage de commande reste désactivé jusqu’à la configuration d’un prestataire de paiement et des services de livraison.</p>
    <?php endif; ?>
</section>
