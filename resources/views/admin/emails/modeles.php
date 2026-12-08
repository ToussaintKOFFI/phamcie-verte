<?php use App\Helpers\Html; ?>
<section class="admin-module-page">
    <div class="admin-page-heading"><div><p class="eyebrow">GESTION DES E-MAILS</p><h1>Modèles</h1><p>Le contenu est saisi en texte simple. Les valeurs dynamiques sont échappées avant le rendu HTML.</p></div></div>
    <nav class="admin-module-links"><a href="<?= Html::echapper(Html::url('/admin/emails')) ?>">Tableau de bord</a><a href="<?= Html::echapper(Html::url('/admin/emails/historique')) ?>">Historique</a><a href="<?= Html::echapper(Html::url('/admin/emails/automatisations')) ?>">Automatisations</a></nav>
    <div class="admin-dashboard-grid">
        <section class="admin-panel"><h2>Modèles disponibles</h2><ul class="admin-link-list">
            <?php foreach ($modelesEmail as $modele): ?><li><a href="<?= Html::echapper(Html::url('/admin/emails/modeles?key=' . rawurlencode($modele['key']))) ?>"><?= Html::echapper($modele['key']) ?></a><span><?= $modele['actif'] ? 'Actif' : 'Désactivé' ?></span></li><?php endforeach; ?>
        </ul></section>
        <?php if ($modeleEmail): ?>
        <section class="admin-panel"><h2>Modifier « <?= Html::echapper($modeleEmail['key']) ?> »</h2>
            <p>Variables disponibles : <?= $modeleEmail['variables'] ? Html::echapper(implode(', ', array_map(static fn(string $v): string => '{{' . $v . '}}', $modeleEmail['variables']))) : 'aucune' ?></p>
            <form method="post" action="<?= Html::echapper(Html::url('/admin/emails/modeles/enregistrer')) ?>">
                <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>"><input type="hidden" name="key" value="<?= Html::echapper($modeleEmail['key']) ?>">
                <label>Sujet<input name="sujet" maxlength="255" required value="<?= Html::echapper($modeleEmail['sujet']) ?>"></label>
                <label>Contenu du message<textarea name="contenu" rows="12" maxlength="20000" required><?= Html::echapper($modeleEmail['contenu']) ?></textarea></label>
                <button class="button button-dark" type="submit">Enregistrer le modèle</button>
            </form>
            <?php if ($modeleEmailApercu): ?><details><summary>Prévisualiser le courriel HTML</summary><div class="email-template-preview"><?= $modeleEmailApercu['html'] ?></div><pre><?= Html::echapper($modeleEmailApercu['text']) ?></pre></details><?php endif; ?>
            <form method="post" action="<?= Html::echapper(Html::url('/admin/emails/modeles/statut')) ?>">
                <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>"><input type="hidden" name="key" value="<?= Html::echapper($modeleEmail['key']) ?>"><input type="hidden" name="actif" value="<?= $modeleEmail['actif'] ? '0' : '1' ?>">
                <button class="button button-light" type="submit"><?= $modeleEmail['actif'] ? 'Désactiver ce modèle' : 'Activer ce modèle' ?></button>
            </form>
        </section>
        <?php endif; ?>
    </div>
</section>
