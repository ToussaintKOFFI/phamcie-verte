<?php use App\Helpers\Html; ?>
<section class="admin-module-page">
    <div class="admin-page-heading"><div><p class="eyebrow">GESTION DES E-MAILS</p><h1>Communications automatiques</h1><p>Les statistiques distinguent les messages en attente des messages acceptés par le serveur SMTP. L’acceptation SMTP ne confirme pas la livraison en boîte de réception.</p></div></div>
    <nav class="admin-module-links" aria-label="Pages de gestion des e-mails">
        <a href="<?= Html::echapper(Html::url('/admin/emails/historique')) ?>">Historique</a>
        <a href="<?= Html::echapper(Html::url('/admin/emails/modeles')) ?>">Modèles</a>
        <a href="<?= Html::echapper(Html::url('/admin/emails/automatisations')) ?>">Automatisations</a>
        <a href="<?= Html::echapper(Html::url('/admin/emails/campagnes')) ?>">Campagnes</a>
        <a href="<?= Html::echapper(Html::url('/admin/emails/configuration')) ?>">Configuration SMTP</a>
    </nav>
    <div class="admin-overview-grid">
        <article><span>Total en file</span><strong><?= (int) $statsEmail['total'] ?></strong></article>
        <article><span>En attente de traitement</span><strong><?= (int) ($statsEmail['pending'] + $statsEmail['processing']) ?></strong></article>
        <article><span>Acceptés par SMTP</span><strong><?= (int) $statsEmail['smtp_acceptes'] ?></strong></article>
        <article><span>Échecs</span><strong><?= (int) $statsEmail['failed'] ?></strong></article>
        <article><span>Taux d’échec</span><strong><?= Html::echapper((string) $statsEmail['taux_echec']) ?> %</strong></article>
        <article><span>Programmés</span><strong><?= (int) $statsEmail['programmés'] ?></strong></article>
        <article><span>Relances de paniers</span><strong><?= (int) $statsEmail['relances_paniers'] ?></strong></article>
        <article><span>Rappels de formations</span><strong><?= (int) $statsEmail['rappels_formations'] ?></strong></article>
        <article><span>Campagnes e-mail enregistrées</span><strong><?= (int) $campagnes ?></strong></article>
    </div>
    <div class="admin-dashboard-grid">
        <section class="admin-panel"><h2>Envois acceptés par SMTP · 14 derniers jours</h2><canvas id="emails-par-jour" height="120" aria-label="Envois e-mail acceptés par jour"></canvas></section>
        <section class="admin-panel"><h2>Répartition des statuts</h2><canvas id="emails-par-statut" height="180" aria-label="Répartition des statuts d’e-mail"></canvas></section>
        <section class="admin-panel"><h2>Messages par catégorie</h2><canvas id="emails-par-categorie" height="180" aria-label="Messages e-mail par catégorie"></canvas></section>
    </div>
    <section class="admin-panel"><h2>Configuration</h2>
        <?php if ($smtp['configuree']): ?>
            <p>SMTP configuré · <?= Html::echapper($smtp['hote']) ?>:<?= (int) $smtp['port'] ?> · <?= Html::echapper($smtp['chiffrement']) ?> · expéditeur <?= Html::echapper($smtp['expediteur']) ?>.</p>
        <?php else: ?>
            <p>SMTP non configuré ou incomplet. <?= Html::echapper($smtp['erreur']) ?></p>
        <?php endif; ?>
        <a class="button button-dark" href="<?= Html::echapper(Html::url('/admin/emails/configuration')) ?>">Configurer et tester</a>
    </section>
</section>
<script src="<?= Html::echapper(Html::url('/assets/js/vendor/chart.umd.js')) ?>"></script>
<script>
(() => {
    const jours = <?= json_encode(array_column($envoisQuotidiens, 'jour'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const nombres = <?= json_encode(array_map('intval', array_column($envoisQuotidiens, 'total'))) ?>;
    const categories = <?= json_encode(array_column($repartitionEmail, 'categorie'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const volumes = <?= json_encode(array_map('intval', array_column($repartitionEmail, 'total'))) ?>;
    const statuts = ['En attente','En cours','Acceptés par SMTP','Échecs','Annulés'];
    const valeursStatuts = <?= json_encode([(int) $statsEmail['pending'], (int) $statsEmail['processing'], (int) $statsEmail['smtp_acceptes'], (int) $statsEmail['failed'], (int) $statsEmail['cancelled']]) ?>;
    if (typeof Chart === 'undefined') return;
    new Chart(document.getElementById('emails-par-jour'), {type:'line',data:{labels:jours,datasets:[{label:'Acceptés par SMTP',data:nombres,borderColor:'#276b45',backgroundColor:'rgba(39,107,69,.12)',fill:true,tension:.3}]},options:{responsive:true,plugins:{legend:{display:true}}}});
    new Chart(document.getElementById('emails-par-statut'), {type:'doughnut',data:{labels:statuts,datasets:[{data:valeursStatuts,backgroundColor:['#d9ad55','#79a6a1','#276b45','#d48769','#8f8ba8']}]},options:{responsive:true,plugins:{legend:{position:'bottom'}}}});
    new Chart(document.getElementById('emails-par-categorie'), {type:'bar',data:{labels:categories,datasets:[{label:'Messages en file',data:volumes,backgroundColor:'#6a966e'}]},options:{responsive:true,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true}}}});
})();
</script>
