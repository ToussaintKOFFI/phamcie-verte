<?php use App\Helpers\Html; ?>
<section class="admin-module-page">
    <div class="admin-page-heading"><div><p class="eyebrow">GESTION DES E-MAILS</p><h1>Historique des traitements</h1><p><?= (int) $totalHistoriqueEmail ?> tentative(s) correspondant aux filtres.</p></div></div>
    <nav class="admin-module-links"><a href="<?= Html::echapper(Html::url('/admin/emails')) ?>">Tableau de bord</a><a href="<?= Html::echapper(Html::url('/admin/emails/modeles')) ?>">Modèles</a><a href="<?= Html::echapper(Html::url('/admin/emails/automatisations')) ?>">Automatisations</a></nav>
    <form class="admin-filter-form" method="get" action="<?= Html::echapper(Html::url('/admin/emails/historique')) ?>">
        <label>Destinataire<input type="search" name="destinataire" value="<?= Html::echapper($destinataire) ?>" maxlength="254"></label>
        <label>Catégorie<input type="text" name="categorie" value="<?= Html::echapper($categorie) ?>" maxlength="60"></label>
        <label>Statut<select name="statut"><option value="">Tous</option><?php foreach (['queued'=>'En file','smtp_accepted'=>'Accepté par SMTP','failed'=>'Échec','cancelled'=>'Annulé'] as $key=>$label): ?><option value="<?= Html::echapper($key) ?>" <?= $statut === $key ? 'selected' : '' ?>><?= Html::echapper($label) ?></option><?php endforeach; ?></select></label>
        <label>Du<input type="date" name="date_debut" value="<?= Html::echapper($dateDebut) ?>"></label><label>Au<input type="date" name="date_fin" value="<?= Html::echapper($dateFin) ?>"></label>
        <button class="button button-dark" type="submit">Filtrer</button>
    </form>
    <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Date</th><th>Destinataire</th><th>Sujet</th><th>Catégorie</th><th>Modèle</th><th>Tentative</th><th>Résultat</th></tr></thead><tbody>
    <?php foreach ($historiqueEmail as $ligne): ?><tr><td><?= Html::echapper($ligne['created_at']) ?></td><td><?= Html::echapper($ligne['destinataire']) ?></td><td><?= Html::echapper($ligne['sujet']) ?></td><td><?= Html::echapper($ligne['categorie']) ?></td><td><?= Html::echapper($ligne['template_key']) ?></td><td><?= (int) $ligne['tentative'] ?></td><td><?= Html::echapper(match ($ligne['statut']) {'smtp_accepted'=>'Accepté par SMTP','failed'=>'Échec','cancelled'=>'Annulé',default=>'En file'}) ?><?php if ($ligne['code_erreur']): ?><small><?= Html::echapper($ligne['code_erreur']) ?></small><?php endif; ?></td></tr><?php endforeach; ?>
    <?php if (!$historiqueEmail): ?><tr><td colspan="7">Aucune tentative ne correspond à ces filtres.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
