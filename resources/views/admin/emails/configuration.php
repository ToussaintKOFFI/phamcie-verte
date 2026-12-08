<?php use App\Helpers\Html; ?>
<section class="admin-module-page">
    <div class="admin-page-heading"><div><p class="eyebrow">GESTION DES E-MAILS</p><h1>Configuration SMTP</h1><p>Les secrets restent dans le fichier d’environnement du serveur et ne sont pas accessibles depuis cette page.</p></div></div>
    <nav class="admin-module-links"><a href="<?= Html::echapper(Html::url('/admin/emails')) ?>">Tableau de bord</a><a href="<?= Html::echapper(Html::url('/admin/emails/historique')) ?>">Historique</a></nav>
    <section class="admin-panel">
        <?php if ($smtp['configuree']): ?>
            <dl class="admin-definition-list"><dt>État</dt><dd>Configuration présente</dd><dt>Serveur</dt><dd><?= Html::echapper($smtp['hote']) ?>:<?= (int) $smtp['port'] ?></dd><dt>Chiffrement</dt><dd><?= Html::echapper($smtp['chiffrement']) ?></dd><dt>Expéditeur</dt><dd><?= Html::echapper($smtp['nom']) ?> &lt;<?= Html::echapper($smtp['expediteur']) ?>&gt;</dd></dl>
            <form method="post" action="<?= Html::echapper(Html::url('/admin/emails/test-smtp')) ?>" class="admin-filter-form"><input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>"><label>Envoyer un test à<input type="email" name="email" maxlength="254" required autocomplete="email"></label><button class="button button-dark" type="submit">Envoyer un e-mail de test</button></form>
        <?php else: ?>
            <p role="status">SMTP incomplet : <?= Html::echapper($smtp['erreur']) ?></p>
        <?php endif; ?>
    </section>
    <section class="admin-panel"><h2>Variables du fichier .env</h2><ul><li><code>MAIL_HOST</code> et <code>MAIL_PORT</code></li><li><code>MAIL_USERNAME</code> et <code>MAIL_PASSWORD</code></li><li><code>MAIL_ENCRYPTION</code> : tls ou ssl</li><li><code>MAIL_FROM_ADDRESS</code> et <code>MAIL_FROM_NAME</code></li></ul><p>Le mot de passe n’est jamais affiché ni inscrit dans les journaux. En production, configurez aussi SPF, DKIM et DMARC chez le fournisseur du domaine d’envoi.</p></section>
</section>
