<?php

use App\Helpers\Html;

$accueilUrl = Html::url('/');
$logoSource = !empty($logo) ? $logo : '/assets/images/logo-pharmacie-verte.png';
$liensPiedPersonnalises = $parametres['_footer_links_public'] ?? null;
$descriptionPied = $parametres['site.footer_description'] ?? 'La nature, les savoirs et le bien-être réunis dans un même espace.';
$texteLegal = $parametres['site.footer_legal'] ?? 'Mentions légales · Confidentialité · Conditions générales';
?>
<footer class="site-footer" data-three-root>
    <div class="three-scene three-scene-footer" data-three-scene="footer" aria-hidden="true"></div>
    <div class="container footer-main">
        <div class="footer-brand">
            <a class="brand brand-footer" href="<?= Html::echapper($accueilUrl) ?>">
                <img class="brand-logo" src="<?= Html::echapper(Html::url($logoSource)) ?>" alt="Logo Pharmacie Verte Naturelle">
            </a>
            <p><?= Html::echapper($descriptionPied) ?></p>
        </div>
        <?php if (is_array($liensPiedPersonnalises)): ?>
            <div class="footer-links">
                <strong>Explorer</strong>
                <?php foreach ($liensPiedPersonnalises as $lienPied): ?>
                    <?php $hrefPied = str_starts_with($lienPied['url'], '/') ? Html::url($lienPied['url']) : $lienPied['url']; $estExterne = str_starts_with($lienPied['url'], 'https://'); ?>
                    <a href="<?= Html::echapper($hrefPied) ?>" <?= $estExterne ? 'target="_blank" rel="noopener noreferrer"' : '' ?>><?= Html::echapper($lienPied['libelle']) ?></a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="footer-links">
                <strong>Explorer</strong>
                <a href="<?= Html::echapper(Html::url('/pharmacie')) ?>">La pharmacie</a>
                <a href="<?= Html::echapper(Html::url('/boutique')) ?>">Boutique</a>
                <a href="<?= Html::echapper(Html::url('/sante-naturelle')) ?>">Santé naturelle</a>
                <a href="<?= Html::echapper(Html::url('/bibliotheque')) ?>">Bibliothèque</a>
                <a href="<?= Html::echapper($accueilUrl . '#academie') ?>">Académie</a>
                <a href="<?= Html::echapper(Html::url('/actualites')) ?>">Actualités</a>
            </div>
        <?php endif; ?>
        <div class="footer-links">
            <strong>Contact</strong>
            <a href="<?= Html::echapper(Html::url('/contact')) ?>">Formulaire et assistance</a>
            <?php if ($telephone !== ''): ?><a href="tel:<?= Html::echapper($telephoneLien) ?>"><?= Html::echapper($telephone) ?></a><?php endif; ?>
            <?php if ($emailContact !== ''): ?><a href="mailto:<?= Html::echapper($emailContact) ?>">Courriel</a><?php endif; ?>
            <?php if ($lienWhatsApp !== ''): ?><a href="<?= Html::echapper($lienWhatsApp) ?>" target="_blank" rel="noopener noreferrer">WhatsApp</a><?php endif; ?>
            <a href="<?= Html::echapper($accueilUrl . '#newsletter') ?>">Newsletter</a>
        </div>
    </div>
    <div class="container footer-bottom">
        <span>© <?= date('Y') ?> La Pharmacie Verte</span>
        <span><?= Html::echapper($texteLegal) ?></span>
        <span>Built by <a href="https://tkode.tech" target="_blank" rel="noopener noreferrer">Tkode</a></span>
    </div>
</footer>
