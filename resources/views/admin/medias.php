<?php

use App\Helpers\Html;

?>
<section class="admin-page-heading">
    <p class="eyebrow"><span class="eyebrow-line"></span> Bibliothèque de fichiers</p>
    <h1>Médiathèque</h1>
    <p>Les images téléversées ici sont validées, renommées aléatoirement et vérifiées avant suppression.</p>
</section>
<div class="admin-columns media-admin-columns">
    <section class="admin-card">
        <h2>Ajouter une image</h2>
        <form class="admin-form" action="<?= Html::echapper(Html::url('/admin/medias/televerser')) ?>" method="post" enctype="multipart/form-data">
            <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
            <label>Fichier image
                <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>
                <small>JPEG, PNG ou WebP · 5 Mo maximum · 40 mégapixels maximum</small>
            </label>
            <button class="button button-primary" type="submit">Téléverser</button>
        </form>
    </section>
    <section class="admin-card">
        <h2>Rechercher un média</h2>
        <form class="admin-filter-form media-search-form" method="get" action="<?= Html::echapper(Html::url('/admin/medias')) ?>">
            <label>Nom du fichier<input type="search" name="q" value="<?= Html::echapper($recherche) ?>" maxlength="100"></label>
            <button class="button button-primary" type="submit">Rechercher</button>
        </form>
    </section>
</div>
<section class="media-library" aria-label="Médias de la bibliothèque">
    <?php if (!$medias): ?>
        <p class="admin-card dashboard-empty">Aucun média trouvé.</p>
    <?php endif; ?>
    <?php foreach ($medias as $media): ?>
        <article class="admin-card media-card">
            <img src="<?= Html::echapper(Html::url($media['chemin'])) ?>" alt="" loading="lazy" width="<?= (int) $media['largeur'] ?>" height="<?= (int) $media['hauteur'] ?>">
            <div class="media-card-content">
                <strong title="<?= Html::echapper($media['nom_original']) ?>"><?= Html::echapper($media['nom_original']) ?></strong>
                <small><?= (int) $media['largeur'] ?> × <?= (int) $media['hauteur'] ?> · <?= Html::echapper(number_format((int) $media['taille_octets'] / 1024, 1, ',', ' ')) ?> Ko</small>
                <code><?= Html::echapper($media['chemin']) ?></code>
                <?php if ((int) $media['references_count'] > 0): ?>
                    <span class="media-use-count">Utilisé par <?= (int) $media['references_count'] ?> contenu<?= (int) $media['references_count'] > 1 ? 's' : '' ?></span>
                <?php else: ?>
                    <form action="<?= Html::echapper(Html::url('/admin/medias/supprimer')) ?>" method="post" onsubmit="return confirm('Supprimer définitivement ce média inutilisé ?');">
                        <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
                        <input type="hidden" name="id" value="<?= (int) $media['id'] ?>">
                        <button class="button button-outline" type="submit">Supprimer l’image inutilisée</button>
                    </form>
                <?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
</section>
