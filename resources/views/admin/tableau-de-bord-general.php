<?php

use App\Helpers\Html;

$stats = $statistiques;
$chart = static function (
    array $labels,
    array $valeurs,
    string $titre,
    string $type = 'line',
    bool $remplir = false,
    bool $monetaire = false
): void {
    $valeurs = array_map(static fn(mixed $valeur): float => (float) $valeur, $valeurs);
    if (!$labels || array_sum($valeurs) <= 0) {
        ?>
        <p class="dashboard-empty">Aucune donnée enregistrée pour cette période.</p>
        <?php
        return;
    }

    $configuration = json_encode(
        [
            'type' => $type,
            'labels' => array_values($labels),
            'values' => array_values($valeurs),
            'label' => $titre,
            'fill' => $remplir,
            'currency' => $monetaire,
        ],
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE
    );
    if (!is_string($configuration)) {
        throw new RuntimeException('Les données du graphique ne peuvent pas être préparées.');
    }
    ?>
    <figure class="dashboard-chart">
        <div class="admin-chart-frame<?= in_array($type, ['pie', 'doughnut'], true) ? ' is-compact' : '' ?>">
            <canvas class="admin-chart-canvas" data-dashboard-chart
                    data-chart-kind="<?= Html::echapper($type) ?>"
                    data-chart-config="<?= Html::echapper($configuration) ?>"
                    role="img" aria-label="<?= Html::echapper($titre) ?>"></canvas>
        </div>
        <ul class="visually-hidden">
            <?php foreach ($labels as $index => $label): ?>
                <li><?= Html::echapper((string) $label) ?> : <?= Html::echapper((string) $valeurs[$index]) ?><?= $monetaire ? ' XOF' : '' ?></li>
            <?php endforeach; ?>
        </ul>
        <figcaption class="visually-hidden"><?= Html::echapper($titre) ?></figcaption>
    </figure>
    <?php
};

$evolution = static function (float $actuel, float $precedent, bool $monetaire = false): array {
    $variation = $actuel - $precedent;
    if ($variation === 0.0) {
        return ['classe' => 'is-neutral', 'icone' => 'dash', 'texte' => 'Stable face à la période précédente'];
    }
    if ($precedent === 0.0) {
        return [
            'classe' => $variation > 0 ? 'is-positive' : 'is-negative',
            'icone' => $variation > 0 ? 'arrow-up-right' : 'arrow-down-right',
            'texte' => $variation > 0 ? 'Nouvelle activité sur la période' : 'Aucune activité sur la période',
        ];
    }
    $pourcentage = (int) round(abs($variation) / abs($precedent) * 100);
    $valeur = number_format(abs($variation), 0, ',', ' ') . ($monetaire ? ' XOF' : '');
    $direction = $variation > 0 ? 'de plus' : 'de moins';

    return [
        'classe' => $variation > 0 ? 'is-positive' : 'is-negative',
        'icone' => $variation > 0 ? 'arrow-up-right' : 'arrow-down-right',
        'texte' => $valeur . ' ' . $direction . ' (' . $pourcentage . '%) vs période précédente',
    ];
};

$carteStatistique = static function (
    string $icone,
    string $libelle,
    string $valeur,
    string $detail,
    ?array $indicateur = null
): void {
    ?>
    <article class="dashboard-stat-card">
        <div class="dashboard-stat-heading">
            <span><?= Html::echapper($libelle) ?></span>
            <i class="bi bi-<?= Html::echapper($icone) ?>" aria-hidden="true"></i>
        </div>
        <strong><?= Html::echapper($valeur) ?></strong>
        <small class="dashboard-stat-detail"><?= Html::echapper($detail) ?></small>
        <?php if ($indicateur !== null): ?>
            <small class="dashboard-trend <?= Html::echapper($indicateur['classe']) ?>">
                <i class="bi bi-<?= Html::echapper($indicateur['icone']) ?>" aria-hidden="true"></i>
                <?= Html::echapper($indicateur['texte']) ?>
            </small>
        <?php endif; ?>
    </article>
    <?php
};

$instantane = [
    'classe' => 'is-neutral',
    'icone' => 'clock-history',
    'texte' => 'État courant · historique indisponible',
];
?>
<section class="admin-page-heading dashboard-heading">
    <div>
        <p class="eyebrow"><span class="eyebrow-line"></span> Vue d’ensemble de votre plateforme</p>
        <h1>Tableau de bord Administrateur</h1>
        <p>Indicateurs issus des données enregistrées. Période analysée : <?= Html::echapper($libellePeriode) ?>.</p>
    </div>
    <nav class="dashboard-heading-actions" aria-label="Raccourcis d’administration">
        <?php if (!empty($adminContexte['permissions']['audit.consulter'])): ?><a class="button button-outline" href="<?= Html::echapper(Html::url('/admin/audit')) ?>"><i class="bi bi-journal-check" aria-hidden="true"></i> Audit</a><?php endif; ?>
        <?php if (!empty($adminContexte['permissions']['contenu.gerer'])): ?><a class="button button-outline" href="<?= Html::echapper(Html::url('/admin/contenus/parametres')) ?>"><i class="bi bi-gear" aria-hidden="true"></i> Paramètres</a><?php endif; ?>
    </nav>
</section>

<section class="dashboard-period-card">
    <form class="dashboard-period-form" data-period-form method="get" action="<?= Html::echapper(Html::url('/admin')) ?>">
        <label for="periode">Période des graphiques et du chiffre d’affaires</label>
        <select id="periode" name="periode">
            <option value="jour" <?= $periode === 'jour' ? 'selected' : '' ?>>Aujourd’hui</option>
            <option value="semaine" <?= $periode === 'semaine' ? 'selected' : '' ?>>Cette semaine</option>
            <option value="mois" <?= $periode === 'mois' ? 'selected' : '' ?>>Ce mois</option>
            <option value="annee" <?= $periode === 'annee' ? 'selected' : '' ?>>Cette année</option>
            <option value="personnalise" <?= $periode === 'personnalise' ? 'selected' : '' ?>>Période personnalisée</option>
        </select>
        <label for="date_debut">Du</label>
        <input id="date_debut" type="date" name="date_debut" value="<?= Html::echapper($debutFormulaire) ?>" <?= $periode !== 'personnalise' ? 'disabled' : '' ?>>
        <label for="date_fin">Au</label>
        <input id="date_fin" type="date" name="date_fin" value="<?= Html::echapper($finFormulaire) ?>" <?= $periode !== 'personnalise' ? 'disabled' : '' ?>>
        <button class="button button-primary" type="submit" data-period-submit aria-busy="false">Appliquer</button>
        <a class="button button-outline" href="<?= Html::echapper(Html::url('/admin/rapports/export.csv?periode=' . rawurlencode($periode) . '&date_debut=' . rawurlencode($debutFormulaire) . '&date_fin=' . rawurlencode($finFormulaire))) ?>">Exporter CSV</a>
        <span class="visually-hidden" data-period-status role="status" aria-live="polite"></span>
    </form>
</section>

<section class="dashboard-featured-stats" aria-label="Indicateurs principaux">
    <?php $carteStatistique('people', 'Clients inscrits', number_format((int) $stats['clients'], 0, ',', ' '), (int) $stats['clients_periode'] . ' nouveaux dans la période', $evolution((float) $stats['clients_periode'], (float) $stats['clients_periode_precedente'])); ?>
    <?php $carteStatistique('cart3', 'Commandes totales', number_format((int) $stats['commandes'], 0, ',', ' '), (int) $stats['commandes_periode'] . ' créées dans la période', $evolution((float) $stats['commandes_periode'], (float) $stats['commandes_periode_precedente'])); ?>
    <?php $carteStatistique('leaf', 'Produits en stock', number_format((int) $stats['produits_disponibles'], 0, ',', ' '), 'Produits vendables actuellement', $instantane); ?>
    <?php $carteStatistique('mortarboard', 'Formations disponibles', number_format((int) $stats['formations'], 0, ',', ' '), 'Catalogue publié', $instantane); ?>
</section>

<section class="dashboard-overview-grid" aria-label="Activité globale et activité récente">
    <article class="admin-card dashboard-overview-chart">
        <div class="dashboard-chart-heading"><div><h2>Activité globale</h2><p>Commandes payées · <?= Html::echapper($libellePeriode) ?></p></div><span>Évolution</span></div>
        <?= $chart(array_column($ventes, 'libelle'), array_column($ventes, 'commandes'), 'Commandes payées par période', 'line', true) ?>
        <p class="dashboard-chart-note">Nombre de commandes payées confirmées durant la période sélectionnée.</p>
    </article>
    <article class="admin-card dashboard-overview-activity">
        <div class="dashboard-chart-heading"><div><h2>Activités récentes</h2><p>Dernières actions enregistrées</p></div><?php if (!empty($adminContexte['permissions']['audit.consulter'])): ?><a href="<?= Html::echapper(Html::url('/admin/audit')) ?>">Voir l’audit <i class="bi bi-arrow-right" aria-hidden="true"></i></a><?php endif; ?></div>
        <?php if (!$activites_recentes): ?>
            <p class="dashboard-empty">Aucune activité enregistrée.</p>
        <?php else: ?>
            <ol class="admin-activity-list">
                <?php foreach (array_slice($activites_recentes, 0, 6) as $activite): ?>
                    <?php $dateActivite = strtotime($activite['created_at']); ?>
                    <li><span class="admin-activity-dot" aria-hidden="true"></span><span><strong><?= Html::echapper(ucfirst(str_replace('_', ' ', $activite['action']))) ?></strong><small><?= Html::echapper(ucfirst(str_replace('_', ' ', $activite['module']))) ?></small></span><time datetime="<?= Html::echapper($dateActivite !== false ? date(DATE_ATOM, $dateActivite) : $activite['created_at']) ?>"><?= Html::echapper($dateActivite !== false ? date('d/m H:i', $dateActivite) : $activite['created_at']) ?></time></li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </article>
</section>

<section class="dashboard-modules-panel admin-card" aria-labelledby="dashboard-modules-title">
    <div class="dashboard-chart-heading"><div><h2 id="dashboard-modules-title">Modules disponibles</h2><p>Accédez directement aux espaces que votre rôle peut gérer.</p></div></div>
    <div class="dashboard-module-grid">
        <?php
        $iconesModules = [
            '/admin' => 'house-door', '/admin/audit' => 'journal-check', '/admin/categories' => 'tags',
            '/admin/produits' => 'box-seam', '/admin/commandes' => 'cart3', '/admin/bibliotheque/achats' => 'book',
            '/admin/sante' => 'flower1', '/admin/contact' => 'headset', '/admin/contact/faq' => 'patch-question',
            '/admin/utilisateurs' => 'people', '/admin/roles' => 'shield-lock', '/admin/contenus' => 'window',
            '/admin/contenus/formations' => 'mortarboard', '/admin/contenus/parametres' => 'gear',
            '/admin/evenements' => 'calendar-event', '/admin/formations/lms' => 'journal-bookmark',
            '/admin/contenus/livres' => 'book-half', '/admin/newsletter' => 'envelope-paper',
        ];
        $liensModules = [];
        foreach ($adminContexte['menu'] as $groupeModule) {
            foreach ($groupeModule['liens'] as $lienModule) {
                $liensModules[$lienModule['url']] = $lienModule;
            }
        }
        foreach ($liensModules as $lienModule):
            ?>
            <a class="dashboard-module-link" href="<?= Html::echapper(Html::url($lienModule['url'])) ?>">
                <i class="bi bi-<?= Html::echapper($iconesModules[$lienModule['url']] ?? 'grid') ?>" aria-hidden="true"></i>
                <span><?= Html::echapper($lienModule['titre']) ?></span><i class="bi bi-arrow-up-right" aria-hidden="true"></i>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section class="admin-stats dashboard-stats dashboard-key-stats" aria-label="Statistiques clés">
    <div class="dashboard-section-heading"><h2>Statistiques clés</h2><span><?= Html::echapper($libellePeriode) ?></span></div>
    <?php $carteStatistique('exclamation-triangle', 'Produits en rupture', (string) (int) $stats['produits_rupture'], 'État du stock physique publié', $instantane); ?>
    <?php $carteStatistique('hourglass-split', 'Commandes en attente', (string) (int) $stats['commandes_en_attente'], 'Toutes périodes confondues', $instantane); ?>
    <?php $carteStatistique('currency-exchange', 'Chiffre d’affaires confirmé', number_format((float) $stats['revenu_periode'], 0, ',', ' ') . ' XOF', 'Paiements confirmés · période sélectionnée', $evolution((float) $stats['revenu_periode'], (float) $stats['revenu_precedent'], true)); ?>
    <?php $carteStatistique('person-check', 'Inscriptions aux formations', (string) (int) $stats['inscriptions'], (int) $stats['inscriptions_periode'] . ' créées dans la période', $evolution((float) $stats['inscriptions_periode'], (float) $stats['inscriptions_periode_precedente'])); ?>
    <?php $carteStatistique('book', 'Livres publiés', (string) (int) $stats['documents'], 'Catalogue actuel', $instantane); ?>
    <?php $carteStatistique('newspaper', 'Articles publiés', (string) (int) $stats['articles'], 'Contenus publiés', $instantane); ?>
    <?php $carteStatistique('credit-card', 'Paiements en attente', (string) (int) $stats['paiements_en_attente'], (int) $stats['paiements_en_attente_periode'] . ' créés en attente dans la période', $evolution((float) $stats['paiements_en_attente_periode'], (float) $stats['paiements_en_attente_periode_precedente'])); ?>
    <?php $carteStatistique('chat-left-text', 'Demandes nouvelles', (string) (int) $stats['demandes_nouvelles'], (int) $stats['demandes_assistance'] . ' demandes au total', $instantane); ?>
</section>

<section class="dashboard-charts" aria-label="Évolution des ventes et inscriptions">
    <article class="admin-card">
        <div class="dashboard-chart-heading"><h2>Revenus confirmés</h2><span>Aire</span></div>
        <?= $chart(array_column($ventes, 'libelle'), array_column($ventes, 'revenu'), 'Montant des paiements confirmés en XOF', 'line', true, true) ?>
        <p class="dashboard-chart-note">Calculé depuis les paiements confirmés et datés de la période.</p>
    </article>
    <article class="admin-card">
        <div class="dashboard-chart-heading"><h2>Nouveaux clients</h2><span>Courbe</span></div>
        <?= $chart(array_column($clients_et_inscriptions['clients'], 'libelle'), array_column($clients_et_inscriptions['clients'], 'total'), 'Comptes clients créés') ?>
    </article>
    <article class="admin-card">
        <div class="dashboard-chart-heading"><h2>Inscriptions aux formations</h2><span>Courbe</span></div>
        <?= $chart(array_column($clients_et_inscriptions['inscriptions'], 'libelle'), array_column($clients_et_inscriptions['inscriptions'], 'total'), 'Inscriptions créées') ?>
    </article>
</section>

<section class="dashboard-distributions" aria-label="Répartition des données">
    <article class="admin-card">
        <div class="dashboard-chart-heading"><h2>Commandes par statut</h2><span>État courant</span></div>
        <?= $chart(array_column($commandes_statuts, 'libelle'), array_column($commandes_statuts, 'total'), 'Répartition des commandes par statut', 'doughnut') ?>
    </article>
    <article class="admin-card">
        <div class="dashboard-chart-heading"><h2>Paiements par statut</h2><span>État courant</span></div>
        <?= $chart(array_column($paiements_statuts, 'libelle'), array_column($paiements_statuts, 'total'), 'Répartition des paiements par statut', 'doughnut') ?>
    </article>
    <article class="admin-card">
        <div class="dashboard-chart-heading"><h2>Produits par catégorie</h2><span>Catalogue actuel</span></div>
        <?= $chart(array_column($produits_categories, 'libelle'), array_column($produits_categories, 'total'), 'Répartition des produits publiés par catégorie', 'pie') ?>
    </article>
    <article class="admin-card">
        <div class="dashboard-chart-heading"><h2>Comptes actifs par profil</h2><span>État courant</span></div>
        <?= $chart(array_column($utilisateurs_profils, 'libelle'), array_column($utilisateurs_profils, 'total'), 'Répartition des comptes actifs par rôle', 'pie') ?>
    </article>
</section>

<section class="dashboard-secondary">
    <article class="admin-card">
        <div class="dashboard-chart-heading"><h2>Produits les plus vendus</h2><span>Barres</span></div>
        <?= $chart(array_column($produits_vendus, 'nom_produit'), array_column($produits_vendus, 'quantite'), 'Produits vendus durant la période', 'bar') ?>
    </article>
    <article class="admin-card">
        <div class="dashboard-chart-heading"><h2>Formations les plus suivies</h2><span>Barres</span></div>
        <?= $chart(array_column($formations_populaires, 'libelle'), array_column($formations_populaires, 'total'), 'Inscriptions par formation', 'bar') ?>
    </article>
</section>

<p class="admin-notice dashboard-data-note">Les tendances comparent la période sélectionnée à la période immédiatement précédente. Le stock, les publications et les changements de statut ne disposent pas d’historique; ils sont affichés comme état courant. Aucun statut « lu/non lu » n’est enregistré pour les demandes privées.</p>
<script src="<?= Html::echapper(Html::url('/assets/js/vendor/chart.umd.js')) ?>"></script>
<script src="<?= Html::echapper(Html::url('/assets/js/admin-charts.js')) ?>" defer></script>
<script type="module" src="<?= Html::echapper(Html::url('/assets/js/admin-dashboard.js')) ?>"></script>
