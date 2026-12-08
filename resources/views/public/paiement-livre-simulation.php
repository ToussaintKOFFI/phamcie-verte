<?php

use App\Helpers\Html;

require dirname(__DIR__) . '/partials/header-public.php';
$statutSimulation = $commande['simulation']['statut'] ?? null;
$paiementSimuleReussi = $commande['statut_paiement'] === 'simule' && $statutSimulation === 'simulated_success';
$formatsNumeriques = array_filter(
    $commande['articles'],
    static fn(array $article): bool => $article['format_livre'] === 'numerique'
);
?>
<main class="book-checkout-page section-pad" id="contenu">
    <div class="container">
        <a class="library-back" href="<?= Html::echapper(Html::url('/bibliotheque')) ?>">← Retour à la bibliothèque</a>
        <p class="eyebrow"><span class="eyebrow-line"></span> Paiement en mode simulation</p>
        <h1>Finaliser la commande</h1>
        <section class="book-checkout-card">
            <h2>Commande <?= Html::echapper($commande['numero_commande']) ?></h2>
            <div class="book-order-summary">
                <?php foreach ($commande['articles'] as $article): ?>
                    <div>
                        <span><?= Html::echapper($article['nom_produit']) ?> · <?= (int) $article['quantite'] ?> × <?= number_format((float) $article['prix_unitaire'], 0, ',', ' ') ?> <?= Html::echapper($commande['devise']) ?>
                            <small><?= Html::echapper(ucfirst((string) $article['format_livre'])) ?></small>
                        </span>
                        <strong><?= number_format((float) $article['total_ligne'], 0, ',', ' ') ?> <?= Html::echapper($commande['devise']) ?></strong>
                    </div>
                <?php endforeach; ?>
                <div><span>Sous-total</span><strong><?= number_format((float) $commande['sous_total'], 0, ',', ' ') ?> <?= Html::echapper($commande['devise']) ?></strong></div>
                <div><span>Réduction</span><strong><?= number_format((float) $commande['montant_reduction'], 0, ',', ' ') ?> <?= Html::echapper($commande['devise']) ?></strong></div>
                <div><span>Livraison</span><strong><?= number_format((float) $commande['frais_livraison'], 0, ',', ' ') ?> <?= Html::echapper($commande['devise']) ?></strong></div>
                <div class="book-order-total"><span>Montant simulé</span><strong><?= number_format((float) $commande['montant_total'], 0, ',', ' ') ?> <?= Html::echapper($commande['devise']) ?></strong></div>
            </div>
            <p><strong>Acheteur :</strong> <?= Html::echapper($commande['nom_client']) ?> · <?= Html::echapper($commande['email_client']) ?></p>
            <?php if ($commande['mode_livraison'] !== null): ?>
                <p><strong>Livraison :</strong> <?= Html::echapper($commande['adresse_livraison']) ?>, <?= Html::echapper($commande['quartier_livraison']) ?>, <?= Html::echapper($commande['commune_livraison']) ?>, <?= Html::echapper($commande['ville_livraison']) ?></p>
            <?php else: ?>
                <p class="book-access-note">Livraison numérique uniquement. Aucun frais de livraison n’est appliqué.</p>
            <?php endif; ?>

            <?php if ($paiementSimuleReussi): ?>
                <div class="book-payment-result is-success" role="status">
                    <span aria-hidden="true">✓</span>
                    <div>
                        <h2>Paiement simulé avec succès ! Votre commande a été confirmée.</h2>
                        <p>Référence de commande : <?= Html::echapper($commande['numero_commande']) ?></p>
                        <p>Référence de transaction simulée : <?= Html::echapper($commande['simulation']['reference_transaction']) ?></p>
                        <p>Date : <?= Html::echapper(date('d/m/Y H:i', strtotime($commande['simulation']['created_at']))) ?></p>
                        <p>Moyen de paiement : <?= Html::echapper($methodesPaiement[$commande['simulation']['methode']] ?? $commande['simulation']['methode']) ?></p>
                        <p>Montant simulé : <?= number_format((float) $commande['simulation']['montant'], 0, ',', ' ') ?> <?= Html::echapper($commande['simulation']['devise']) ?></p>
                        <p>Aucun montant réel n’a été débité.</p>
                    </div>
                </div>
                <?php if ($formatsNumeriques): ?>
                    <section class="book-download-section">
                        <h3>Accès à vos livres numériques</h3>
                        <?php foreach ($formatsNumeriques as $article): ?>
                            <?php if (!empty($utilisateurConnecte) && !empty($article['slug'])): ?>
                                <a class="button button-dark" href="<?= Html::echapper(Html::url('/livre/' . rawurlencode($article['slug']) . '/telecharger')) ?>">Télécharger <?= Html::echapper($article['nom_produit']) ?></a>
                            <?php elseif (is_string($jetonInvite) && !empty($article['livre_id'])): ?>
                                <a class="button button-dark" href="<?= Html::echapper(Html::url('/commande-invite/' . rawurlencode($jetonInvite) . '/livre/' . (int) $article['livre_id'])) ?>">Télécharger <?= Html::echapper($article['nom_produit']) ?></a>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </section>
                <?php endif; ?>
            <?php elseif ($statutSimulation === 'simulated_failed'): ?>
                <p class="book-payment-result is-error" role="alert">Le paiement n'a pas pu être effectué. Veuillez réessayer.</p>
            <?php elseif ($statutSimulation === 'simulated_cancelled'): ?>
                <p class="book-payment-result is-cancelled" role="status">Vous avez annulé le paiement. Votre commande reste en attente.</p>
            <?php endif; ?>

            <?php if (!$paiementSimuleReussi && $simulationActive && $simulationPossible): ?>
                <p class="book-payment-disclaimer">Simulation uniquement : aucun opérateur, banque ou réseau de carte n’est connecté. Aucun numéro de carte ni CVV n’est demandé ou enregistré.</p>
                <form class="book-payment-form" action="<?= Html::echapper(Html::url('/paiement-livre/' . rawurlencode($commande['numero_commande']) . '/simuler')) ?>" method="post" data-payment-simulation-form>
                    <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                    <input type="hidden" name="cle_idempotence" value="<?= Html::echapper($cleSimulation) ?>">
                    <fieldset>
                        <legend>Choisissez un moyen de paiement simulé</legend>
                        <div class="book-payment-methods">
                            <?php foreach ($methodesPaiement as $codeMethode => $nomMethode): ?>
                                <?php if ($codeMethode === 'paiement_livraison' && $commande['mode_livraison'] === null) { continue; } ?>
                                <label class="book-payment-option">
                                    <input type="radio" name="methode" value="<?= Html::echapper($codeMethode) ?>" <?= $codeMethode === 'orange_money' ? 'checked' : '' ?>>
                                    <span class="book-payment-option__content">
                                        <span class="book-payment-option__brand" aria-hidden="true"><?= Html::echapper(match ($codeMethode) {
                                            'orange_money' => 'OM',
                                            'mtn_money' => 'MTN',
                                            'wave' => 'W',
                                            'moov_money' => 'Moov',
                                            'visa' => 'VISA',
                                            'mastercard' => 'MC',
                                            'virement' => 'IBAN',
                                            'paiement_livraison' => 'COD',
                                            default => 'SIM',
                                        }) ?></span>
                                        <span><?= Html::echapper($nomMethode) ?><small>Paiement simulé, aucun débit réel</small></span>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                    <p class="book-payment-test-reference">Référence de test : elle sera générée automatiquement au moment de la simulation.</p>
                    <fieldset>
                        <legend>Résultat du scénario de test</legend>
                        <label><input type="radio" name="scenario" value="success" checked> Simuler une réussite</label>
                        <label><input type="radio" name="scenario" value="failed"> Simuler un refus</label>
                        <label><input type="radio" name="scenario" value="cancelled"> Simuler une annulation</label>
                    </fieldset>
                    <button class="button button-dark" type="submit">Simuler le paiement de <?= number_format((float) $commande['montant_total'], 0, ',', ' ') ?> <?= Html::echapper($commande['devise']) ?></button>
                </form>
            <?php elseif (!$paiementSimuleReussi && !$simulationActive): ?>
                <p class="book-checkout-warning" role="status">Le paiement n’est pas disponible dans ce mode de configuration. Aucun paiement réel ne sera lancé.</p>
            <?php elseif (!$paiementSimuleReussi): ?>
                <p class="book-checkout-warning" role="status">Cette commande n’accepte plus de nouvelle simulation de paiement. Contactez l’équipe si vous pensez qu’il s’agit d’une erreur.</p>
            <?php endif; ?>
            <p class="book-order-status">Statut de commande : <?= Html::echapper(str_replace('_', ' ', $commande['statut'])) ?> · Statut de paiement : <?= Html::echapper(str_replace('_', ' ', $commande['statut_paiement'])) ?></p>
            <a class="text-link text-link-green" href="<?= Html::echapper(Html::url('/bibliotheque')) ?>">Retour à la bibliothèque</a>
        </section>
    </div>
</main>
<?php require dirname(__DIR__) . '/partials/footer-public.php'; ?>
