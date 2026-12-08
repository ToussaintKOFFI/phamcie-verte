<?php

use App\Helpers\Html;

?>
<section class="admin-page-heading">
    <p class="eyebrow"><span class="eyebrow-line"></span> Gestion éditoriale</p>
    <h1>Contenus du site</h1>
    <p>Les formulaires modifient les tables CMS existantes; aucune donnée de démonstration n’est créée.</p>
</section>
<section class="admin-stats" aria-label="État des contenus">
    <article><span>Pages institutionnelles existantes</span><strong><?= (int) $stats['pages'] ?></strong></article>
    <article><span>Bannières</span><strong><?= (int) $stats['bannieres'] ?></strong></article>
    <article><span>Sections institutionnelles</span><strong><?= (int) $stats['elements'] ?></strong></article>
    <article><span>Formations publiées</span><strong><?= (int) $stats['formations'] ?></strong></article>
    <article><span>Livres publiés</span><strong><?= (int) $stats['livres'] ?></strong></article>
    <article><span>Articles publiés</span><strong><?= (int) $stats['articles'] ?></strong></article>
    <article><span>Témoignages publiés</span><strong><?= (int) $stats['temoignages'] ?></strong></article>
</section>
<nav class="admin-shortcuts content-shortcuts" aria-label="Gestion des contenus">
    <a href="<?= Html::echapper(Html::url('/admin/contenus/pages')) ?>">Pages d’accueil et de la pharmacie <span aria-hidden="true">↗</span></a>
    <a href="<?= Html::echapper(Html::url('/admin/contenus/bannieres')) ?>">Bannières et promotions <span aria-hidden="true">↗</span></a>
    <a href="<?= Html::echapper(Html::url('/admin/contenus/elements')) ?>">Sections institutionnelles <span aria-hidden="true">↗</span></a>
    <a href="<?= Html::echapper(Html::url('/admin/contenus/formations')) ?>">Formations de l’accueil <span aria-hidden="true">↗</span></a>
    <a href="<?= Html::echapper(Html::url('/admin/contenus/livres')) ?>">Livres de la bibliothèque <span aria-hidden="true">↗</span></a>
    <a href="<?= Html::echapper(Html::url('/admin/contenus/actualites')) ?>">Articles et actualités <span aria-hidden="true">↗</span></a>
    <a href="<?= Html::echapper(Html::url('/admin/contenus/temoignages')) ?>">Témoignages <span aria-hidden="true">↗</span></a>
    <a href="<?= Html::echapper(Html::url('/admin/contenus/parametres')) ?>">Paramètres du site et frais de livraison des livres <span aria-hidden="true">↗</span></a>
    <a href="<?= Html::echapper(Html::url('/admin/medias')) ?>">Bibliothèque de médias <span aria-hidden="true">↗</span></a>
    <a href="<?= Html::echapper(Html::url('/admin/newsletter')) ?>">Abonnés à la newsletter <span aria-hidden="true">↗</span></a>
</nav>
<p class="admin-notice">Les contenus marqués « Publié » sont lus depuis la base de données et affichés sur les espaces publics correspondants. Les brouillons et archives restent masqués.</p>
