<?php

use App\Helpers\Html;
?>
<section class="admin-page-heading">
    <p class="eyebrow"><span class="eyebrow-line"></span> Back-office</p>
    <h1>Gestion de la boutique</h1>
    <p>Les indicateurs ci-dessous proviennent des données présentes dans la base.</p>
</section>
<section class="admin-stats" aria-label="Indicateurs boutique">
    <article><span>Catégories actives</span><strong><?= (int) $stats['categories'] ?></strong></article>
    <article><span>Produits publiés</span><strong><?= (int) $stats['produits'] ?></strong></article>
    <article><span>Commandes en attente</span><strong><?= (int) $stats['commandes'] ?></strong></article>
</section>
<nav class="admin-shortcuts" aria-label="Raccourcis boutique">
    <a href="<?= Html::echapper(Html::url('/admin/categories')) ?>">Gérer les catégories <span aria-hidden="true">↗</span></a>
    <a href="<?= Html::echapper(Html::url('/admin/produits')) ?>">Gérer les produits et stocks <span aria-hidden="true">↗</span></a>
    <a href="<?= Html::echapper(Html::url('/admin/commandes')) ?>">Consulter les commandes <span aria-hidden="true">↗</span></a>
</nav>
<p class="admin-notice">Le passage de commande reste désactivé tant que les moyens de paiement et de livraison ne sont pas configurés.</p>
