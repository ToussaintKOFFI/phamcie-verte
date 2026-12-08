<?php use App\Helpers\Html; ?>
<section class="admin-module-page">
    <div class="admin-page-heading"><div><p class="eyebrow">GESTION DES E-MAILS</p><h1>Campagnes d’information</h1><p>Les messages commerciaux sont envoyés uniquement aux destinataires ayant activé la catégorie correspondante. Chaque message inclut un lien de désabonnement.</p></div></div>
    <nav class="admin-module-links"><a href="<?= Html::echapper(Html::url('/admin/emails')) ?>">Tableau de bord</a><a href="<?= Html::echapper(Html::url('/admin/emails/historique')) ?>">Historique</a><a href="<?= Html::echapper(Html::url('/admin/emails/modeles')) ?>">Modèles</a><a href="<?= Html::echapper(Html::url('/admin/emails/automatisations')) ?>">Automatisations</a></nav>
    <section class="admin-panel"><h2>Créer une campagne</h2>
        <form method="post" action="<?= Html::echapper(Html::url('/admin/emails/campagnes/creer')) ?>" class="admin-form-grid">
            <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
            <label>Nom interne<input name="nom" maxlength="200" required></label>
            <label>Catégorie de consentement<select name="categorie" required><?php foreach (\App\Services\EmailPreferenceService::CATEGORIES as $categorie => $libelle): ?><option value="<?= Html::echapper($categorie) ?>"><?= Html::echapper($libelle) ?></option><?php endforeach; ?></select></label>
            <label>Sujet<input name="sujet" maxlength="255" required></label>
            <label>Programmer pour (UTC, facultatif)<input type="datetime-local" name="date_programmee"></label>
            <label class="admin-form-span">Contenu<textarea name="contenu" rows="8" maxlength="20000" required></textarea></label>
            <button class="button button-dark" type="submit">Enregistrer la campagne</button>
        </form>
    </section>
    <section class="admin-panel"><h2>Campagnes enregistrées</h2><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Campagne</th><th>Catégorie</th><th>Programmée</th><th>État</th><th>Destinataires</th><th>Acceptés SMTP</th><th>Échecs</th><th>Action</th></tr></thead><tbody>
        <?php foreach ($campagnesEmail as $campagne): ?><tr><td><strong><?= Html::echapper($campagne['nom']) ?></strong><small><?= Html::echapper($campagne['segment']['sujet'] ?? '') ?></small></td><td><?= Html::echapper($campagne['segment']['categorie'] ?? '') ?></td><td><?= Html::echapper($campagne['date_programmee'] ?? '—') ?></td><td><?= Html::echapper(match ($campagne['statut']) {'programme'=>'Programmée','en_file'=>'En file d’envoi','envoyee'=>'Terminée','annulee'=>'Annulée',default=>'Brouillon'}) ?></td><td><?= (int) $campagne['total_destinataires'] ?></td><td><?= (int) ($campagne['acceptes_smtp'] ?? 0) ?></td><td><?= (int) ($campagne['echecs'] ?? 0) ?></td><td><?php if (in_array($campagne['statut'], ['programme','en_file'], true)): ?><form method="post" action="<?= Html::echapper(Html::url('/admin/emails/campagnes/annuler')) ?>"><input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>"><input type="hidden" name="id" value="<?= (int) $campagne['id'] ?>"><button class="button button-light" type="submit">Annuler</button></form><?php else: ?>—<?php endif; ?></td></tr><?php endforeach; ?>
        <?php if (!$campagnesEmail): ?><tr><td colspan="8">Aucune campagne n’a été créée.</td></tr><?php endif; ?>
    </tbody></table></div></section>
</section>
