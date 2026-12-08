<?php

use App\Helpers\Html;

require dirname(__DIR__) . '/partials/header-public.php';
$etapeActive = (int) $etape;
$formatsLivres = $formatsCommande ?? [];
?>
<main class="book-checkout-page section-pad" id="contenu">
    <div class="container">
        <a class="library-back" href="<?= Html::echapper(Html::url('/panier')) ?>">← Retour au panier</a>
        <p class="eyebrow"><span class="eyebrow-line"></span> Achat de livres · paiement simulé</p>
        <h1><?= Html::echapper($titre ?? 'Votre commande') ?></h1>
        <ol class="book-checkout-progress" aria-label="Étapes de la commande">
            <?php foreach ([1 => 'Panier', 2 => 'Acheteur', 3 => 'Livraison ou accès', 4 => 'Confirmation'] as $numeroEtape => $libelleEtape): ?>
                <li class="<?= $numeroEtape === $etapeActive ? 'is-current' : ($numeroEtape < $etapeActive ? 'is-complete' : '') ?>">
                    <span><?= $numeroEtape ?></span><?= Html::echapper($libelleEtape) ?>
                </li>
            <?php endforeach; ?>
        </ol>

        <?php if ($etapeActive === 2): ?>
            <section class="book-checkout-card">
                <h2>Vos coordonnées</h2>
                <?php if (!empty($compteClientConnecte)): ?>
                    <p>Les coordonnées de votre compte seront utilisées pour cette commande.</p>
                <?php else: ?>
                    <p>Vous pouvez commander comme invité, sans créer de compte. <a href="<?= Html::echapper(Html::url('/client/connexion?retour=panier')) ?>">Se connecter à mon compte</a>.</p>
                <?php endif; ?>
                <form class="book-checkout-form" action="<?= Html::echapper(Html::url('/commande-livre/identification')) ?>" method="post">
                    <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                    <label>Prénom
                        <input type="text" name="prenom" maxlength="100" autocomplete="given-name" value="<?= Html::echapper($clientCommande['prenom'] ?? '') ?>" <?= !empty($compteClientConnecte) ? 'readonly' : 'required' ?>>
                    </label>
                    <label>Nom
                        <input type="text" name="nom" maxlength="100" autocomplete="family-name" value="<?= Html::echapper($clientCommande['nom'] ?? '') ?>" <?= !empty($compteClientConnecte) ? 'readonly' : 'required' ?>>
                    </label>
                    <label>Adresse e-mail
                        <input type="email" name="email" maxlength="150" autocomplete="email" value="<?= Html::echapper($clientCommande['email'] ?? '') ?>" <?= !empty($compteClientConnecte) ? 'readonly' : 'required' ?>>
                    </label>
                    <label>Téléphone
                        <input type="tel" name="telephone" maxlength="30" autocomplete="tel" value="<?= Html::echapper($clientCommande['telephone'] ?? '') ?>" required>
                    </label>
                    <button class="button button-dark" type="submit">Continuer vers la livraison</button>
                </form>
            </section>
        <?php elseif ($etapeActive === 3): ?>
            <section class="book-checkout-card">
                <h2>Choisissez le format de chaque livre</h2>
                <form class="book-checkout-form" action="<?= Html::echapper(Html::url('/commande-livre/livraison')) ?>" method="post" data-book-delivery-form>
                    <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                    <?php foreach ($articlesLivres as $article): ?>
                        <?php
                        $idLivre = (int) $article['livre_id'];
                        $format = $formatsLivres[(string) $idLivre] ?? ($article['type_livre'] === 'physique' ? 'physique' : 'numerique');
                        $hasPdf = (int) $article['a_fichier_numerique'] === 1;
                        ?>
                        <article class="book-checkout-item">
                            <?php if (!empty($article['couverture'])): ?>
                                <img src="<?= Html::echapper(Html::url($article['couverture'])) ?>" alt="Couverture de <?= Html::echapper($article['titre']) ?>">
                            <?php endif; ?>
                            <div>
                                <h3><?= Html::echapper($article['titre']) ?></h3>
                                <p><?= Html::echapper($article['auteur']) ?> · <?= (int) $article['quantite'] ?> exemplaire(s)</p>
                                <?php if ($article['type_livre'] === 'mixte' && $hasPdf): ?>
                                    <label>Format
                                        <select name="formats[<?= $idLivre ?>]" data-book-format>
                                            <option value="numerique" <?= $format === 'numerique' ? 'selected' : '' ?>>Numérique — accès après confirmation</option>
                                            <option value="physique" <?= $format === 'physique' ? 'selected' : '' ?>>Physique — livraison standard</option>
                                        </select>
                                    </label>
                                <?php else: ?>
                                    <?php $formatFixe = $article['type_livre'] === 'physique' || !$hasPdf ? 'physique' : 'numerique'; ?>
                                    <p><?= $formatFixe === 'physique' ? 'Livre physique — livraison standard' : 'Livre numérique — accès après confirmation' ?></p>
                                    <input type="hidden" name="formats[<?= $idLivre ?>]" value="<?= Html::echapper($formatFixe) ?>" data-book-format>
                                <?php endif; ?>
                            </div>
                            <strong><?= number_format((float) $article['total_ligne'], 0, ',', ' ') ?> XOF</strong>
                        </article>
                    <?php endforeach; ?>

                    <fieldset class="book-shipping-fields" data-book-shipping-fields>
                        <legend>Adresse de livraison</legend>
                        <p>Les frais sont appliqués une seule fois par commande physique. Pour une sélection numérique, aucun frais de livraison ne sera ajouté.</p>
                        <?php if ($fraisLivraisonConfigure !== null): ?>
                            <p class="book-shipping-rate">Forfait configuré : <?= number_format((float) $fraisLivraisonConfigure, 0, ',', ' ') ?> XOF</p>
                        <?php else: ?>
                            <p class="book-checkout-warning" role="status">Le forfait de livraison doit d’abord être défini dans les paramètres du site.</p>
                        <?php endif; ?>
                        <input type="hidden" name="mode_livraison" value="standard">
                        <label>Ville<input type="text" name="ville" maxlength="120" value="<?= Html::echapper($livraisonCommande['ville'] ?? '') ?>" data-shipping-required></label>
                        <label>Commune<input type="text" name="commune" maxlength="120" value="<?= Html::echapper($livraisonCommande['commune'] ?? '') ?>" data-shipping-required></label>
                        <label>Quartier<input type="text" name="quartier" maxlength="120" value="<?= Html::echapper($livraisonCommande['quartier'] ?? '') ?>" data-shipping-required></label>
                        <label>Adresse et informations complémentaires<textarea name="adresse" rows="3" maxlength="1000" data-shipping-required><?= Html::echapper($livraisonCommande['adresse'] ?? '') ?></textarea></label>
                    </fieldset>
                    <button class="button button-dark" type="submit">Continuer vers la confirmation</button>
                </form>
            </section>
        <?php else: ?>
            <section class="book-checkout-card">
                <h2>Vérifiez votre commande</h2>
                <div class="book-order-summary">
                    <?php foreach ($articlesLivres as $article): ?>
                        <div>
                            <span><?= Html::echapper($article['titre']) ?> · <?= (int) $article['quantite'] ?> × <?= number_format((float) $article['prix'], 0, ',', ' ') ?> XOF
                                <small><?= ($formatsLivres[(string) $article['livre_id']] ?? '') === 'numerique' ? 'Format numérique' : 'Format physique' ?></small>
                            </span>
                            <strong><?= number_format((float) $article['total_ligne'], 0, ',', ' ') ?> XOF</strong>
                        </div>
                    <?php endforeach; ?>
                    <div><span>Sous-total</span><strong><?= number_format((float) $sousTotalCommande, 0, ',', ' ') ?> XOF</strong></div>
                    <div><span>Réduction</span><strong>0 XOF</strong></div>
                    <div><span>Livraison</span><strong><?= number_format((float) $fraisLivraisonCommande, 0, ',', ' ') ?> XOF</strong></div>
                    <div class="book-order-total"><span>Total à payer</span><strong><?= number_format((float) $montantTotalCommande, 0, ',', ' ') ?> XOF</strong></div>
                </div>
                <h3>Acheteur</h3>
                <p><?= Html::echapper($clientCommande['prenom'] . ' ' . $clientCommande['nom']) ?><br><?= Html::echapper($clientCommande['email']) ?> · <?= Html::echapper($clientCommande['telephone']) ?></p>
                <?php if (!empty($contientPhysique)): ?>
                    <h3>Livraison standard</h3>
                    <p><?= Html::echapper($livraisonCommande['adresse'] ?? '') ?><br><?= Html::echapper($livraisonCommande['quartier'] ?? '') ?>, <?= Html::echapper($livraisonCommande['commune'] ?? '') ?>, <?= Html::echapper($livraisonCommande['ville'] ?? '') ?></p>
                <?php else: ?>
                    <p class="book-access-note">Aucune livraison physique. Les livres numériques seront accessibles après une simulation réussie.</p>
                <?php endif; ?>
                <form action="<?= Html::echapper(Html::url('/commande-livre/creer')) ?>" method="post">
                    <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                    <button class="button button-dark" type="submit">Confirmer et choisir mon paiement</button>
                </form>
            </section>
        <?php endif; ?>
    </div>
</main>
<?php require dirname(__DIR__) . '/partials/footer-public.php'; ?>
