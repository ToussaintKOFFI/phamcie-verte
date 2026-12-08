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
?>
<section class="admin-page-heading">
    <a class="contact-admin-back" href="<?= Html::echapper(Html::url('/admin/contact')) ?>">← Toutes les demandes</a>
    <p class="eyebrow"><span class="eyebrow-line"></span> Demande privée</p>
    <h1><?= Html::echapper($demande['reference']) ?></h1>
    <p><?= Html::echapper($demande['categorie_nom']) ?> · reçue <?= Html::echapper(date('d/m/Y H:i', strtotime($demande['created_at']))) ?></p>
</section>
<div class="contact-admin-detail-grid">
    <div>
        <section class="admin-card contact-admin-card">
            <h2><?= Html::echapper($demande['sujet']) ?></h2>
            <dl class="contact-sender">
                <div><dt>Expéditeur</dt><dd><?= Html::echapper(trim($demande['prenom'] . ' ' . $demande['nom'])) ?></dd></div>
                <div><dt>Courriel</dt><dd><a href="mailto:<?= Html::echapper($demande['email']) ?>"><?= Html::echapper($demande['email']) ?></a></dd></div>
                <?php if (!empty($demande['telephone'])): ?><div><dt>Téléphone</dt><dd><a href="tel:<?= Html::echapper(preg_replace('/[^0-9+]/', '', $demande['telephone'])) ?>"><?= Html::echapper($demande['telephone']) ?></a></dd></div><?php endif; ?>
                <div><dt>Consentement</dt><dd><?= (int) $demande['consentement'] === 1 ? 'Donné le ' . Html::echapper($demande['consentement_le']) : 'Non enregistré' ?></dd></div>
            </dl>
        </section>
        <section class="admin-card contact-admin-card">
            <h2>Conversation</h2>
            <div class="contact-conversation">
                <?php foreach ($demande['messages'] as $message): ?>
                    <article class="contact-message <?= $message['auteur_type'] === 'agent' ? 'contact-message-agent' : '' ?>">
                        <header><strong><?= Html::echapper($message['auteur_nom']) ?></strong><span><?= $message['auteur_type'] === 'agent' ? 'Équipe' : 'Demandeur' ?> · <?= Html::echapper(date('d/m/Y H:i', strtotime($message['created_at']))) ?></span></header>
                        <p><?= nl2br(Html::echapper($message['message'])) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
        <?php if ($peutGerer): ?>
            <section class="admin-card contact-admin-card">
                <h2>Répondre au demandeur</h2>
                <form class="admin-form" action="<?= Html::echapper(Html::url('/admin/contact/repondre')) ?>" method="post">
                    <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                    <input type="hidden" name="id" value="<?= (int) $demande['id'] ?>">
                    <label>Réponse (texte brut)
                        <textarea name="message" rows="7" maxlength="5000" required></textarea>
                    </label>
                    <p class="admin-notice">La réponse est conservée dans l’historique privé et envoyée par courriel si le service SMTP est configuré.</p>
                    <button class="button button-dark" type="submit">Enregistrer et notifier</button>
                </form>
            </section>
        <?php endif; ?>
    </div>
    <aside>
        <?php if ($peutGerer): ?>
            <section class="admin-card contact-admin-card">
                <h2>Traitement</h2>
                <form class="admin-form" action="<?= Html::echapper(Html::url('/admin/contact/traiter')) ?>" method="post">
                    <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                    <input type="hidden" name="id" value="<?= (int) $demande['id'] ?>">
                    <label>Statut
                        <select name="statut">
                            <?php foreach ($libellesStatut as $cle => $libelle): ?>
                                <option value="<?= Html::echapper($cle) ?>" <?= $demande['statut'] === $cle ? 'selected' : '' ?>><?= Html::echapper($libelle) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Priorité
                        <select name="priorite">
                            <?php foreach ($libellesPriorite as $cle => $libelle): ?>
                                <option value="<?= Html::echapper($cle) ?>" <?= $demande['priorite'] === $cle ? 'selected' : '' ?>><?= Html::echapper($libelle) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Responsable
                        <select name="responsable_id">
                            <option value="">Non affectée</option>
                            <?php foreach ($agents as $agent): ?>
                                <option value="<?= (int) $agent['id'] ?>" <?= (int) ($demande['responsable_id'] ?? 0) === (int) $agent['id'] ? 'selected' : '' ?>><?= Html::echapper(trim($agent['prenom'] . ' ' . $agent['nom'])) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <button class="button button-dark" type="submit">Mettre à jour</button>
                </form>
            </section>
        <?php endif; ?>
        <section class="admin-card contact-admin-card">
            <h2>Historique</h2>
            <ol class="contact-history">
                <?php foreach ($demande['historique'] as $evenement): ?>
                    <li>
                        <strong><?= Html::echapper(str_replace('_', ' ', $evenement['action'])) ?></strong>
                        <?php if ($evenement['ancienne_valeur'] !== null || $evenement['nouvelle_valeur'] !== null): ?>
                            <span><?= Html::echapper($evenement['ancienne_valeur'] ?? '—') ?> → <?= Html::echapper($evenement['nouvelle_valeur'] ?? '—') ?></span>
                        <?php endif; ?>
                        <small><?= Html::echapper(trim(($evenement['prenom'] ?? '') . ' ' . ($evenement['nom'] ?? ''))) ?> · <?= Html::echapper(date('d/m/Y H:i', strtotime($evenement['created_at']))) ?></small>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>
    </aside>
</div>
