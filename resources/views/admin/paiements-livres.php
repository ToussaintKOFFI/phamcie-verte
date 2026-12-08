<?php

use App\Helpers\Html;
?>
<section class="admin-page-heading">
    <p class="eyebrow"><span class="eyebrow-line"></span> Bibliothèque</p>
    <h1>Achats et paiements</h1>
    <p>Les paiements simulés sont identifiés séparément. Ils ne constituent pas un revenu réel et ne peuvent pas être modifiés depuis l’administration.</p>
</section>

<section class="admin-stats" aria-label="Statistiques des achats de livres">
    <article><span>Commandes de livres</span><strong><?= (int) ($statistiques['total'] ?? 0) ?></strong></article>
    <article><span>En attente de paiement</span><strong><?= (int) ($statistiques['en_attente'] ?? 0) ?></strong></article>
    <article><span>Commandes payées</span><strong><?= (int) ($statistiques['payees'] ?? 0) ?></strong></article>
    <article><span>Commandes simulées</span><strong><?= (int) ($statistiques['simulees'] ?? 0) ?></strong></article>
    <article><span>Chiffre d’affaires confirmé</span><strong><?= number_format((float) ($statistiques['chiffre_affaires'] ?? 0), 0, ',', ' ') ?> XOF</strong></article>
</section>

<section class="admin-card">
    <h2>Frais de livraison physique</h2>
    <?php if ($fraisLivraisonConfigure !== null): ?>
        <p>Forfait actuel : <strong><?= number_format((float) $fraisLivraisonConfigure, 0, ',', ' ') ?> XOF</strong> par commande avec livraison physique.</p>
    <?php else: ?>
        <p class="admin-notice">Aucun forfait n’est configuré. Les commandes de livres physiques resteront bloquées jusqu’à sa définition.</p>
    <?php endif; ?>
    <a class="button button-outline" href="<?= Html::echapper(Html::url('/admin/contenus/parametres')) ?>">Configurer les frais de livraison</a>
</section>

<section class="admin-card">
    <h2>Historique des achats</h2>
    <form class="admin-filter-form" method="get" action="<?= Html::echapper(Html::url('/admin/bibliotheque/achats')) ?>">
        <label>Rechercher
            <input type="search" name="q" value="<?= Html::echapper($recherche ?? '') ?>" maxlength="100" placeholder="Commande, client ou livre">
        </label>
        <label>Statut de paiement
            <select name="statut">
                <option value="">Tous les statuts</option>
                <?php foreach ([
                    'en_attente' => 'En attente',
                    'partiel' => 'Partiel',
                    'paye' => 'Payé (réel)',
                    'echoue' => 'Échoué',
                    'rembourse' => 'Remboursé',
                    'simule' => 'Simulé',
                ] as $codeStatut => $libelleStatut): ?>
                    <option value="<?= Html::echapper($codeStatut) ?>" <?= ($statutFiltre ?? '') === $codeStatut ? 'selected' : '' ?>><?= Html::echapper($libelleStatut) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Mode de paiement
            <select name="mode">
                <option value="">Tous les modes</option>
                <option value="simulation" <?= ($modeFiltre ?? '') === 'simulation' ? 'selected' : '' ?>>Simulation</option>
                <option value="reel" <?= ($modeFiltre ?? '') === 'reel' ? 'selected' : '' ?>>Paiement réel</option>
            </select>
        </label>
        <button class="button button-dark" type="submit">Filtrer</button>
    </form>
    <?php if ($achats): ?>
        <div class="admin-table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Commande</th>
                    <th>Livre</th>
                    <th>Client</th>
                    <th>Montant commande / transaction</th>
                    <th>Commande / paiement</th>
                    <th>Transaction</th>
                    <th>Date</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($achats as $achat): ?>
                    <tr>
                        <td><?= Html::echapper($achat['numero_commande']) ?></td>
                        <td><?= Html::echapper($achat['nom_produit']) ?></td>
                        <td><?= Html::echapper($achat['nom_client']) ?><small><?= Html::echapper($achat['email_client']) ?></small></td>
                        <td>
                            <?= number_format((float) $achat['montant_total'], 0, ',', ' ') ?> <?= Html::echapper($achat['devise']) ?>
                            <?php if ($achat['montant_paiement'] !== null): ?><small>Transaction : <?= number_format((float) $achat['montant_paiement'], 0, ',', ' ') ?> <?= Html::echapper($achat['devise']) ?></small><?php endif; ?>
                        </td>
                        <td>
                            <?= Html::echapper(str_replace('_', ' ', $achat['statut'])) ?>
                            <small><?= Html::echapper(str_replace('_', ' ', $achat['statut_paiement'])) ?></small>
                        </td>
                        <td>
                            <?php if ($achat['reference_paiement'] !== null): ?>
                                <?= Html::echapper($achat['mode_transaction'] === 'simulation' ? 'Simulation' : $achat['prestataire']) ?> · <?= Html::echapper($achat['methode']) ?>
                                <small>Réf. <?= Html::echapper($achat['reference_paiement']) ?></small>
                                <?php if ($achat['mode_transaction'] !== 'simulation' && $achat['reference_externe'] !== null): ?><small>Prestataire : <?= Html::echapper($achat['reference_externe']) ?></small><?php endif; ?>
                                <small><?= Html::echapper(str_replace('_', ' ', $achat['statut_transaction'])) ?></small>
                                <?php if ($achat['date_transaction'] !== null): ?><small><?= Html::echapper(date('d/m/Y H:i', strtotime($achat['date_transaction']))) ?></small><?php endif; ?>
                            <?php else: ?>
                                <span>Aucune tentative enregistrée</span>
                            <?php endif; ?>
                        </td>
                        <td><?= Html::echapper(date('d/m/Y H:i', strtotime($achat['created_at']))) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class="empty-note">Aucun achat de livre n’est enregistré.</p>
    <?php endif; ?>
    <p class="admin-notice">Les statuts et montants affichés proviennent des commandes et paiements enregistrés. Cette page ne propose aucune action de confirmation ou de correction manuelle.</p>
</section>
