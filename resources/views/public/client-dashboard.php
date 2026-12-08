<?php

use App\Helpers\Html;

$nombreCommandesClient = count($commandes);
$nombreFormationsClient = count($formationsInscrites);
$rendezVousAVenir = array_values(array_filter(
    $rendezVous,
    static fn(array $rendezVousClient): bool => strtotime($rendezVousClient['date_debut']) >= time()
        && $rendezVousClient['statut_inscription'] !== 'annule'
));
$lettreProfilClient = function_exists('mb_substr')
    ? mb_substr($profil['prenom'], 0, 1, 'UTF-8')
    : substr($profil['prenom'], 0, 1);
$photoProfilClient = \App\Services\PhotoProfilService::estCheminValide($profil['photo'] ?? null)
    ? Html::url($profil['photo'])
    : (\App\Services\PhotoProfilService::estUrlGoogleValide($profil['photo'] ?? null) ? $profil['photo'] : null);
$dateClientLisible = static function (?string $date): string {
    $horodatage = $date !== null ? strtotime($date) : false;

    return $horodatage !== false ? date('d/m/Y', $horodatage) : 'Date à confirmer';
};
?>
<main class="client-page client-dashboard-page section-pad" id="contenu">
    <div class="client-dashboard-shell">
        <aside class="client-dashboard-sidebar" aria-label="Navigation de l’espace client">
            <a class="client-account-card" href="#mon-profil">
                <span class="client-avatar" aria-hidden="true"><?php if ($photoProfilClient !== null): ?><img src="<?= Html::echapper($photoProfilClient) ?>" alt=""><?php else: ?><?= Html::echapper($lettreProfilClient) ?><?php endif; ?></span>
                <span><strong>Mon compte</strong><small>Bienvenue, <?= Html::echapper($profil['prenom']) ?> !</small></span>
            </a>
            <nav class="client-dashboard-nav">
                <a class="is-active" href="#client-dashboard"><i class="bi bi-grid-fill" aria-hidden="true"></i>Tableau de bord</a>
                <a href="#mes-commandes"><i class="bi bi-cart3" aria-hidden="true"></i>Mes commandes</a>
                <a href="#mes-formations"><i class="bi bi-mortarboard" aria-hidden="true"></i>Mes formations</a>
                <a href="#mes-rendez-vous"><i class="bi bi-calendar-event" aria-hidden="true"></i>Mes rendez-vous</a>
                <a href="#mon-profil"><i class="bi bi-person" aria-hidden="true"></i>Mon profil</a>
                <a href="#mes-connexions"><i class="bi bi-shield-lock" aria-hidden="true"></i>Mes connexions</a>
                <a href="#mes-avis"><i class="bi bi-star" aria-hidden="true"></i>Mes avis</a>
            </nav>
            <a class="client-help-card" href="<?= Html::echapper(Html::url('/contact')) ?>">
                <i class="bi bi-headset" aria-hidden="true"></i>
                <strong>Besoin d’aide ?</strong>
                <span>Notre équipe est à votre écoute.</span>
                <span class="client-help-link">Nous contacter <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
            </a>
            <form class="client-logout-form" action="<?= Html::echapper(Html::url('/client/deconnexion')) ?>" method="post">
                <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                <button type="submit"><i class="bi bi-box-arrow-left" aria-hidden="true"></i>Se déconnecter</button>
            </form>
        </aside>

        <div class="client-dashboard-content" id="client-dashboard">
            <header class="client-dashboard-heading">
                <div>
                    <p class="eyebrow"><span class="eyebrow-line"></span> Espace client</p>
                    <h1>Tableau de bord</h1>
                    <p>Retrouvez vos commandes, formations et prochains rendez-vous.</p>
                </div>
                <span class="client-today"><i class="bi bi-calendar3" aria-hidden="true"></i> Aujourd’hui · <?= Html::echapper(date('d/m/Y')) ?></span>
            </header>
            <?php if (!empty($messageFormulaire)): ?><p class="client-dashboard-feedback" role="status"><i class="bi bi-check-circle-fill" aria-hidden="true"></i><?= Html::echapper($messageFormulaire) ?></p><?php endif; ?>

            <section class="client-profile-card" id="mon-profil" aria-labelledby="client-profile-name">
                <div class="client-profile-cover" aria-hidden="true"><span>Votre espace bien-être</span></div>
                <div class="client-profile-card-body">
                    <span class="client-avatar is-large client-profile-avatar" aria-hidden="true">
                        <?php if ($photoProfilClient !== null): ?><img src="<?= Html::echapper($photoProfilClient) ?>" alt="">
                        <?php else: ?><?= Html::echapper($lettreProfilClient) ?><?php endif; ?>
                    </span>
                    <div class="client-profile-identity">
                        <p class="client-profile-kicker">Mon profil</p>
                        <h2 id="client-profile-name"><?= Html::echapper($profil['prenom'] . ' ' . $profil['nom']) ?></h2>
                        <p>Votre espace personnel à La Pharmacie Verte.</p>
                    </div>
                    <dl class="client-profile-contact">
                        <div><dt><i class="bi bi-envelope" aria-hidden="true"></i> Adresse e-mail</dt><dd><?= Html::echapper($profil['email']) ?></dd></div>
                        <div><dt><i class="bi bi-telephone" aria-hidden="true"></i> Téléphone</dt><dd><?= Html::echapper($profil['telephone'] ?: 'Non renseigné') ?></dd></div>
                    </dl>
                    <details class="client-profile-editor">
                        <summary class="client-outline-button">
                            <i class="bi bi-pencil-square" aria-hidden="true"></i>
                            <span class="client-profile-edit-label">Modifier le profil</span>
                            <span class="client-profile-close-label">Fermer</span>
                            <i class="bi bi-chevron-down client-profile-editor-chevron" aria-hidden="true"></i>
                        </summary>
                        <div class="client-profile-editor-panel">
                            <h3>Modifier mes informations</h3>
                            <p>Mettez à jour vos coordonnées et votre photo de profil.</p>
                            <form class="client-profile-form" action="<?= Html::echapper(Html::url('/client/profil')) ?>" method="post" enctype="multipart/form-data">
                                <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                                <label>Prénom<input name="prenom" value="<?= Html::echapper($profil['prenom']) ?>" required maxlength="100" autocomplete="given-name"></label>
                                <label>Nom<input name="nom" value="<?= Html::echapper($profil['nom']) ?>" required maxlength="100" autocomplete="family-name"></label>
                                <label>Téléphone<input name="telephone" type="tel" value="<?= Html::echapper($profil['telephone'] ?? '') ?>" maxlength="30" autocomplete="tel"></label>
                                <label class="client-profile-photo">Photo de profil<input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"><small>JPEG, PNG ou WebP · 5 Mo maximum</small></label>
                                <button type="submit" class="client-profile-save"><i class="bi bi-check2" aria-hidden="true"></i> Enregistrer les modifications</button>
                            </form>
                        </div>
                    </details>
                </div>
            </section>

            <section class="client-panel" id="mes-connexions" aria-labelledby="client-google-auth-title">
                <div class="client-panel-heading">
                    <div><span class="client-panel-icon is-leaf"><i class="bi bi-shield-lock" aria-hidden="true"></i></span><h2 id="client-google-auth-title">Mes connexions</h2></div>
                </div>
                <?php if (!empty($googleAssociation)): ?>
                    <p>Google est associé à <strong><?= Html::echapper($googleAssociation['provider_email']) ?></strong> depuis le <?= Html::echapper($dateClientLisible($googleAssociation['created_at'])) ?>.</p>
                    <?php if (!empty($motDePasseConfigure)): ?>
                        <form action="<?= Html::echapper(Html::url('/account/google/unlink')) ?>" method="post" onsubmit="return confirm('Dissocier ce compte Google ? Vous pourrez continuer avec votre mot de passe.');">
                            <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                            <button class="button button-light" type="submit">Dissocier Google</button>
                        </form>
                    <?php else: ?>
                        <p class="client-empty-state">Google est votre seule méthode de connexion. Pour protéger l’accès à votre compte, la dissociation est désactivée tant qu’une autre méthode n’est pas configurée.</p>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="client-empty-state">Associez Google pour vous connecter à votre compte avec votre adresse Google vérifiée.</p>
                    <?php if (\App\Services\GoogleOAuthService::estConfigure()): ?>
                        <form action="<?= Html::echapper(Html::url('/account/google/link')) ?>" method="post">
                            <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                            <button class="button button-light client-google-button" type="submit"><i class="bi bi-google" aria-hidden="true"></i>Associer Google</button>
                        </form>
                    <?php else: ?>
                        <p class="client-empty-state">La connexion Google n’est pas encore configurée.</p>
                    <?php endif; ?>
                <?php endif; ?>
            </section>

            <section class="client-summary-grid" aria-label="Résumé du compte">
                <a class="client-summary-card is-green" href="#mes-commandes"><span class="client-summary-icon"><i class="bi bi-cart3" aria-hidden="true"></i></span><strong><?= number_format($nombreCommandesClient, 0, ',', ' ') ?></strong><span>Commandes</span><small>Voir mes commandes <i class="bi bi-arrow-right" aria-hidden="true"></i></small></a>
                <a class="client-summary-card is-mint" href="#mes-formations"><span class="client-summary-icon"><i class="bi bi-mortarboard" aria-hidden="true"></i></span><strong><?= number_format($nombreFormationsClient, 0, ',', ' ') ?></strong><span>Formations suivies</span><small>Voir mes formations <i class="bi bi-arrow-right" aria-hidden="true"></i></small></a>
                <a class="client-summary-card is-gold" href="#mes-rendez-vous"><span class="client-summary-icon"><i class="bi bi-calendar-event" aria-hidden="true"></i></span><strong><?= number_format(count($rendezVousAVenir), 0, ',', ' ') ?></strong><span>Rendez-vous à venir</span><small>Voir mon agenda <i class="bi bi-arrow-right" aria-hidden="true"></i></small></a>
                <a class="client-summary-card is-sage" href="#mes-avis"><span class="client-summary-icon"><i class="bi bi-star-fill" aria-hidden="true"></i></span><strong><?= number_format(count($avisClient), 0, ',', ' ') ?></strong><span>Avis déposés</span><small>Voir mes avis <i class="bi bi-arrow-right" aria-hidden="true"></i></small></a>
            </section>

            <div class="client-dashboard-main-grid">
                <section class="client-panel client-orders-panel" id="mes-commandes">
                    <div class="client-panel-heading"><div><span class="client-panel-icon"><i class="bi bi-box-seam" aria-hidden="true"></i></span><h2>Mes dernières commandes</h2></div><span class="client-panel-count"><?= number_format($nombreCommandesClient, 0, ',', ' ') ?></span></div>
                    <?php if ($commandes): ?>
                        <div class="client-responsive-table">
                            <table class="client-data-table">
                                <thead><tr><th>N° commande</th><th>Date</th><th>Montant</th><th>Statut</th></tr></thead>
                                <tbody>
                                <?php foreach (array_slice($commandes, 0, 6) as $commande): ?>
                                    <tr>
                                        <td><strong><?= Html::echapper($commande['numero_commande']) ?></strong></td>
                                        <td><?= Html::echapper($dateClientLisible($commande['created_at'])) ?></td>
                                        <td><?= number_format((float) $commande['montant_total'], 0, ',', ' ') ?> <?= Html::echapper($commande['devise']) ?></td>
                                        <td><span class="client-status"><?= Html::echapper(ucfirst(str_replace('_', ' ', $commande['statut']))) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="client-empty-state">Aucune commande n’est encore associée à votre compte.</p>
                        <a class="client-inline-link" href="<?= Html::echapper(Html::url('/boutique')) ?>">Découvrir la boutique <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                    <?php endif; ?>
                </section>

            </div>

            <section class="client-panel client-deadlines-panel" aria-labelledby="client-deadlines-title">
                <div class="client-panel-heading"><div><span class="client-panel-icon is-leaf"><i class="bi bi-calendar2-check" aria-hidden="true"></i></span><h2 id="client-deadlines-title">Mes prochaines échéances</h2></div><a class="client-inline-link" href="#mes-rendez-vous">Tout voir <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>
                <?php
                $prochainRendezVous = $rendezVousAVenir[0] ?? null;
                $prochaineFormation = null;
                foreach ($formationsInscrites as $formationInscrite) {
                    if (!empty($formationInscrite['date_debut']) && strtotime($formationInscrite['date_debut']) >= time()) {
                        $prochaineFormation = $formationInscrite;
                        break;
                    }
                }
                ?>
                <?php if ($prochainRendezVous || $prochaineFormation): ?>
                    <div class="client-deadline-list">
                        <?php if ($prochaineFormation): ?><article><span class="client-deadline-date"><strong><?= Html::echapper(date('d', strtotime($prochaineFormation['date_debut']))) ?></strong><small><?= Html::echapper(date('M', strtotime($prochaineFormation['date_debut']))) ?></small></span><span><strong>Formation · <?= Html::echapper($prochaineFormation['titre']) ?></strong><small><?= Html::echapper($dateClientLisible($prochaineFormation['date_debut'])) ?> · <?= Html::echapper(ucfirst(str_replace('_', ' ', $prochaineFormation['statut']))) ?></small></span><a href="#mes-formations" aria-label="Voir mes formations"><i class="bi bi-arrow-right" aria-hidden="true"></i></a></article><?php endif; ?>
                        <?php if ($prochainRendezVous): ?><article><span class="client-deadline-date"><strong><?= Html::echapper(date('d', strtotime($prochainRendezVous['date_debut']))) ?></strong><small><?= Html::echapper(date('M', strtotime($prochainRendezVous['date_debut']))) ?></small></span><span><strong>Rendez-vous · <?= Html::echapper($prochainRendezVous['titre']) ?></strong><small><?= Html::echapper($dateClientLisible($prochainRendezVous['date_debut'])) ?><?= !empty($prochainRendezVous['lieu']) ? ' · ' . Html::echapper($prochainRendezVous['lieu']) : '' ?></small></span><a href="#mes-rendez-vous" aria-label="Voir mes rendez-vous"><i class="bi bi-arrow-right" aria-hidden="true"></i></a></article><?php endif; ?>
                    </div>
                <?php else: ?>
                    <p class="client-empty-state">Aucune échéance à venir. Vos prochaines formations et inscriptions apparaîtront ici.</p>
                <?php endif; ?>
            </section>

            <div class="client-dashboard-lower-grid">
                <section class="client-panel" id="mes-formations">
                    <div class="client-panel-heading"><div><span class="client-panel-icon is-academy"><i class="bi bi-mortarboard" aria-hidden="true"></i></span><h2>Mes formations</h2></div><a class="client-inline-link" href="<?= Html::echapper(Html::url('/formations')) ?>">Explorer <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>
                    <?php if ($formationsInscrites): ?><div class="client-list"><?php foreach ($formationsInscrites as $formation): ?><article><span><strong><?= Html::echapper($formation['titre']) ?></strong><small><?= Html::echapper($formation['date_debut'] ? $dateClientLisible($formation['date_debut']) : 'Session à venir') ?> · <?= Html::echapper(ucfirst(str_replace('_', ' ', $formation['statut']))) ?></small></span><a href="<?= Html::echapper(Html::url('/client')) ?>" aria-label="Ouvrir mon espace client"><i class="bi bi-arrow-right" aria-hidden="true"></i></a></article><?php endforeach; ?></div><?php else: ?><p class="client-empty-state">Aucune formation n’est associée à votre compte pour le moment.</p><?php endif; ?>
                </section>
                <section class="client-panel" id="mes-rendez-vous">
                    <div class="client-panel-heading"><div><span class="client-panel-icon is-gold"><i class="bi bi-calendar-event" aria-hidden="true"></i></span><h2>Mes rendez-vous</h2></div><a class="client-inline-link" href="<?= Html::echapper(Html::url('/evenements')) ?>">Découvrir <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>
                    <?php if ($rendezVous): ?><div class="client-list"><?php foreach ($rendezVous as $rendezVousClient): ?><article><span><strong><?= Html::echapper($rendezVousClient['titre']) ?></strong><small><?= Html::echapper($dateClientLisible($rendezVousClient['date_debut'])) ?><?= !empty($rendezVousClient['lieu']) ? ' · ' . Html::echapper($rendezVousClient['lieu']) : '' ?></small></span><span class="client-status"><?= Html::echapper(ucfirst(str_replace('_', ' ', $rendezVousClient['statut_inscription']))) ?></span></article><?php endforeach; ?></div><?php else: ?><p class="client-empty-state">Vous n’avez pas encore de rendez-vous réservé.</p><?php endif; ?>
                </section>
            </div>

            <section class="client-panel" id="preferences-communication" aria-labelledby="preferences-communication-title">
                <div class="client-panel-heading">
                    <div><span class="client-panel-icon is-leaf"><i class="bi bi-envelope-check" aria-hidden="true"></i></span><h2 id="preferences-communication-title">Mes préférences de communication</h2></div>
                </div>
                <p class="client-empty-state">Les messages nécessaires à votre compte, vos commandes et vos inscriptions restent séparés des communications commerciales.</p>
                <form action="<?= Html::echapper(Html::url('/client/preferences-communication')) ?>" method="post" class="client-communication-preferences">
                    <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                    <?php foreach (($preferencesEmail ?? []) as $categorieEmail => $preferenceEmail): ?>
                        <label class="client-preference-option">
                            <input type="checkbox" name="preferences[<?= Html::echapper($categorieEmail) ?>]" value="1" <?= !empty($preferenceEmail['actif']) ? 'checked' : '' ?>>
                            <span><?= Html::echapper($preferenceEmail['libelle']) ?></span>
                        </label>
                    <?php endforeach; ?>
                    <button class="button button-dark" type="submit">Enregistrer mes préférences</button>
                </form>
            </section>

            <section class="client-panel" id="mes-avis">
                <div class="client-panel-heading"><div><span class="client-panel-icon is-gold"><i class="bi bi-star-fill" aria-hidden="true"></i></span><h2>Mes avis</h2></div><a class="client-inline-link" href="<?= Html::echapper(Html::url('/boutique')) ?>">Voir la boutique <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>
                <?php if ($avisClient): ?><div class="client-review-grid"><?php foreach ($avisClient as $avis): ?><article><div><strong><?= Html::echapper($avis['produit_nom']) ?></strong><span class="client-review-rating" aria-label="Note : <?= (int) $avis['note'] ?> sur 5"><?= str_repeat('★', (int) $avis['note']) ?><?= str_repeat('☆', 5 - (int) $avis['note']) ?></span></div><?php if (!empty($avis['commentaire'])): ?><p><?= Html::echapper($avis['commentaire']) ?></p><?php endif; ?><small><?= Html::echapper($dateClientLisible($avis['created_at'])) ?> · <?= Html::echapper(ucfirst(str_replace('_', ' ', $avis['statut']))) ?></small></article><?php endforeach; ?></div><?php else: ?><p class="client-empty-state">Vous n’avez pas encore déposé d’avis sur un produit.</p><?php endif; ?>
            </section>

            <div class="client-dashboard-lower-grid">
                <section class="client-panel" id="mes-livres">
                    <div class="client-panel-heading"><div><span class="client-panel-icon"><i class="bi bi-book-half" aria-hidden="true"></i></span><h2>Mes livres numériques</h2></div><a class="client-inline-link" href="<?= Html::echapper(Html::url('/bibliotheque')) ?>">Bibliothèque <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>
                    <?php if ($livres): ?><div class="client-list"><?php foreach ($livres as $livre): ?><article><span><strong><?= Html::echapper($livre['titre']) ?></strong><small><?= Html::echapper($livre['auteur']) ?> · Accès actif</small></span><span><a class="client-inline-link" href="<?= Html::echapper(Html::url('/livre/' . rawurlencode($livre['slug']) . '/lire')) ?>">Lire</a> · <a class="client-inline-link" href="<?= Html::echapper(Html::url('/livre/' . rawurlencode($livre['slug']) . '/telecharger')) ?>">Télécharger</a></span></article><?php endforeach; ?></div><?php else: ?><p class="client-empty-state">Aucun livre numérique n’est associé à votre compte.</p><?php endif; ?>
                </section>
                <section class="client-panel" id="mes-avantages">
                    <div class="client-panel-heading"><div><span class="client-panel-icon is-leaf"><i class="bi bi-award" aria-hidden="true"></i></span><h2>Fidélité et attestations</h2></div></div>
                    <p class="client-loyalty-points"><strong><?= (int) $pointsFidelite ?></strong> point(s) de fidélité</p>
                    <?php if ($attestations): ?><ul class="client-plain-list"><?php foreach ($attestations as $attestation): ?><li><?= Html::echapper($attestation['formation_titre']) ?> <span><?= Html::echapper($attestation['numero_attestation']) ?></span></li><?php endforeach; ?></ul><?php else: ?><p class="client-empty-state">Aucune attestation disponible pour le moment.</p><?php endif; ?>
                    <?php if ($abonnementsClient): ?><h3>Mes abonnements</h3><ul class="client-plain-list"><?php foreach ($abonnementsClient as $abonnement): ?><li><?= Html::echapper($abonnement['formule_nom']) ?> <span><?= Html::echapper(ucfirst(str_replace('_', ' ', $abonnement['statut']))) ?> · fin le <?= Html::echapper($dateClientLisible($abonnement['date_fin'])) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
                </section>
            </div>

            <?php if ($reclamations): ?>
                <section class="client-panel" id="mes-reclamations">
                    <div class="client-panel-heading"><div><span class="client-panel-icon"><i class="bi bi-chat-left-text" aria-hidden="true"></i></span><h2>Mes demandes d’assistance</h2></div><a class="client-inline-link" href="<?= Html::echapper(Html::url('/contact')) ?>">Contacter l’équipe <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>
                    <ul class="client-plain-list"><?php foreach ($reclamations as $reclamation): ?><li><?= Html::echapper($reclamation['sujet']) ?> <span><?= Html::echapper(ucfirst(str_replace('_', ' ', $reclamation['statut']))) ?></span></li><?php endforeach; ?></ul>
                </section>
            <?php endif; ?>
        </div>
    </div>
</main>
