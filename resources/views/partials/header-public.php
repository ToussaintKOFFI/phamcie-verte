<?php

use App\Helpers\Html;

$pharmacieUrl = Html::url('/pharmacie');
$accueilUrl = Html::url('/');
$panierUrl = Html::url('/panier');
$logoSource = !empty($logo) ? $logo : '/assets/images/logo-pharmacie-verte.png';
$urlBoutique = Html::url('/boutique');
$urlSanteNaturelle = Html::url('/sante-naturelle');
$urlContact = Html::url('/contact');
$navigationPersonnalisee = $parametres['_navigation_public'] ?? null;
$hrefNavigation = static fn(string $url): string => str_starts_with($url, '/') ? Html::url($url) : $url;
$pageNavigationActive = is_string($pageCourante ?? null) ? $pageCourante : '';
$termeRechercheSite = is_string($_GET['_recherche_site'] ?? null)
    ? trim($_GET['_recherche_site'])
    : (is_string($termeRecherche ?? null) ? $termeRecherche : '');
$identifiantCompteNavigation = filter_var($_SESSION['utilisateur_id'] ?? null, FILTER_VALIDATE_INT);
$profilCompteNavigation = null;
if ($identifiantCompteNavigation !== false && $identifiantCompteNavigation !== null && $identifiantCompteNavigation > 0) {
if (is_array($profil ?? null) && isset($profil['id']) && (int) $profil['id'] === $identifiantCompteNavigation) {
        $profilCompteNavigation = $profil;
    } else {
        $requeteProfilNavigation = \App\Core\Database::connexion()->prepare(
            'SELECT id, prenom, photo FROM utilisateurs WHERE id = :id AND statut = \'actif\' LIMIT 1'
        );
        $requeteProfilNavigation->execute(['id' => $identifiantCompteNavigation]);
        $profilCompteNavigation = $requeteProfilNavigation->fetch() ?: null;
    }
}
$photoCompteNavigation = is_array($profilCompteNavigation)
    && \App\Services\PhotoProfilService::estCheminValide($profilCompteNavigation['photo'] ?? null)
        ? Html::url($profilCompteNavigation['photo'])
        : (is_array($profilCompteNavigation)
            && \App\Services\PhotoProfilService::estUrlGoogleValide($profilCompteNavigation['photo'] ?? null)
                ? $profilCompteNavigation['photo']
                : null);
$initialeCompteNavigation = is_array($profilCompteNavigation) && !empty($profilCompteNavigation['prenom'])
    ? (function_exists('mb_substr')
        ? mb_substr($profilCompteNavigation['prenom'], 0, 1, 'UTF-8')
        : substr($profilCompteNavigation['prenom'], 0, 1))
    : '';
$urlCompteNavigation = is_array($profilCompteNavigation)
    ? (($_SESSION['type_connexion'] ?? '') === 'administrateur'
        ? Html::url('/admin/utilisateur?id=' . (int) $profilCompteNavigation['id'])
        : Html::url('/client'))
    : Html::url('/client');
$cleNavigationPourUrl = static function (string $url): ?string {
    if ((!str_starts_with($url, '/') && !str_starts_with($url, '#')) || str_starts_with($url, '//')) {
        return null;
    }

    $chemin = parse_url($url, PHP_URL_PATH);
    $fragment = parse_url($url, PHP_URL_FRAGMENT);
    if (!is_string($chemin)) {
        return null;
    }

    $chemin = '/' . trim($chemin, '/');
    if ($chemin === '//') {
        $chemin = '/';
    }
    if ($chemin === '/') {
        return match ($fragment) {
            'academie' => 'academie',
            'bibliotheque' => 'bibliotheque',
            'actualites' => 'actualites',
            default => 'accueil',
        };
    }

    $routesExactes = [
        '/pharmacie' => 'pharmacie',
        '/boutique' => 'boutique',
        '/sante-naturelle' => 'sante-naturelle',
        '/contact' => 'contact',
        '/client' => 'client',
        '/formations' => 'academie',
        '/evenements' => 'evenements',
        '/bibliotheque' => 'bibliotheque',
        '/actualites' => 'actualites',
    ];
    if (isset($routesExactes[$chemin])) {
        return $routesExactes[$chemin];
    }

    return match (true) {
        preg_match('~^/(?:produit|boutique/categorie)/[^/]+$~', $chemin) === 1 => 'boutique',
        preg_match('~^/actualite/[^/]+$~', $chemin) === 1 => 'actualites',
        preg_match('~^/formation/[^/]+$~', $chemin) === 1 => 'academie',
        preg_match('~^/evenement/[^/]+$~', $chemin) === 1 => 'evenements',
        str_starts_with($chemin, '/sante-naturelle/') => 'sante-naturelle',
        str_starts_with($chemin, '/client/') => 'client',
        default => null,
    };
};
?>
<a class="skip-link" href="#contenu">Aller au contenu</a>
<div class="topbar">
    <div class="container topbar-inner">
        <div class="topbar-contact">
            <?php if ($telephone !== ''): ?><a href="tel:<?= Html::echapper($telephoneLien) ?>"><?= Html::echapper($telephone) ?></a><?php endif; ?>
            <?php if (!empty($parametres['contact.adresse'])): ?><span><?= Html::echapper($parametres['contact.adresse']) ?></span><?php endif; ?>
            <?php if (!empty($parametres['contact.horaires'])): ?><span><?= Html::echapper($parametres['contact.horaires']) ?></span><?php endif; ?>
        </div>
        <?php if ($lienWhatsApp !== ''): ?>
            <a href="<?= Html::echapper($lienWhatsApp) ?>" target="_blank" rel="noopener noreferrer">WhatsApp <span aria-hidden="true">↗</span></a>
        <?php endif; ?>
    </div>
</div>
<header class="site-header site-header-home" data-site-header data-current-page="<?= Html::echapper($pageNavigationActive) ?>">
    <div class="container nav-wrap">
        <a class="brand" href="<?= Html::echapper($accueilUrl) ?>" aria-label="La Pharmacie Verte, accueil">
            <img class="brand-logo" src="<?= Html::echapper(Html::url($logoSource)) ?>" alt="Logo Pharmacie Verte Naturelle">
        </a>
        <nav class="main-nav" aria-label="Navigation principale">
            <?php if (is_array($navigationPersonnalisee)): ?>
                <?php $navigationActiveApplied = false; ?>
                <?php foreach ($navigationPersonnalisee as $lienNavigation): ?>
                    <?php
                    $urlLienNavigation = $lienNavigation['url'];
                    $cleNavigation = $cleNavigationPourUrl($urlLienNavigation);
                    $estActif = !$navigationActiveApplied
                        && $cleNavigation !== null
                        && $cleNavigation === $pageNavigationActive;
                    $navigationActiveApplied = $navigationActiveApplied || $estActif;
                    $estExterne = str_starts_with($urlLienNavigation, 'https://');
                    ?>
                    <a class="<?= $estActif ? 'active' : '' ?>" <?= $cleNavigation !== null ? 'data-nav-key="' . Html::echapper($cleNavigation) . '"' : '' ?>
                       <?= $estActif ? 'aria-current="page"' : '' ?>
                       href="<?= Html::echapper($hrefNavigation($urlLienNavigation)) ?>"
                       <?= $estExterne ? 'target="_blank" rel="noopener noreferrer"' : '' ?>><?= Html::echapper($lienNavigation['libelle']) ?></a>
                <?php endforeach; ?>
            <?php else: ?>
                <a class="<?= $pageNavigationActive === 'accueil' ? 'active' : '' ?>" data-nav-key="accueil"
                   <?= $pageNavigationActive === 'accueil' ? 'aria-current="page"' : '' ?>
                   href="<?= Html::echapper($accueilUrl) ?>">Accueil</a>
                <details class="nav-dropdown <?= $pageNavigationActive === 'pharmacie' ? 'active' : '' ?>">
                    <summary data-nav-key="pharmacie">Qui sommes-nous ?</summary>
                    <div class="nav-dropdown-panel">
                        <a href="<?= Html::echapper($pharmacieUrl) ?>" data-nav-page-key="pharmacie" <?= $pageNavigationActive === 'pharmacie' ? 'aria-current="page"' : '' ?>>Présentation</a>
                        <a href="<?= Html::echapper($pharmacieUrl . '#histoire') ?>">Notre histoire</a>
                        <a href="<?= Html::echapper($pharmacieUrl . '#notre-mission') ?>">Notre mission et notre vision</a>
                        <a href="<?= Html::echapper($pharmacieUrl . '#notre-equipe') ?>">Notre équipe et nos partenaires</a>
                    </div>
                </details>
                <a class="<?= $pageNavigationActive === 'boutique' ? 'active' : '' ?>" data-nav-key="boutique"
                   <?= $pageNavigationActive === 'boutique' ? 'aria-current="page"' : '' ?>
                   href="<?= Html::echapper($urlBoutique) ?>">Boutique</a>
                <a class="<?= $pageNavigationActive === 'sante-naturelle' ? 'active' : '' ?>" data-nav-key="sante-naturelle"
                   <?= $pageNavigationActive === 'sante-naturelle' ? 'aria-current="page"' : '' ?>
                   href="<?= Html::echapper($urlSanteNaturelle) ?>">Encyclopédie des plantes</a>
                <a class="<?= $pageNavigationActive === 'academie' ? 'active' : '' ?>" data-nav-key="academie"
                   <?= $pageNavigationActive === 'academie' ? 'aria-current="page"' : '' ?>
                   href="<?= Html::echapper(Html::url('/formations')) ?>">Formations</a>
                <a class="<?= $pageNavigationActive === 'evenements' ? 'active' : '' ?>" data-nav-key="evenements"
                   <?= $pageNavigationActive === 'evenements' ? 'aria-current="page"' : '' ?>
                   href="<?= Html::echapper(Html::url('/evenements')) ?>">Événements</a>
                <a class="<?= $pageNavigationActive === 'bibliotheque' ? 'active' : '' ?>" data-nav-key="bibliotheque"
                   <?= $pageNavigationActive === 'bibliotheque' ? 'aria-current="page"' : '' ?>
                   href="<?= Html::echapper(Html::url('/bibliotheque')) ?>">Bibliothèque</a>
                <a class="<?= $pageNavigationActive === 'actualites' ? 'active' : '' ?>" data-nav-key="actualites"
                   <?= $pageNavigationActive === 'actualites' ? 'aria-current="page"' : '' ?>
                   href="<?= Html::echapper(Html::url('/actualites')) ?>">Conseils et astuces</a>
                <a class="<?= $pageNavigationActive === 'contact' ? 'active' : '' ?>" data-nav-key="contact"
                   <?= $pageNavigationActive === 'contact' ? 'aria-current="page"' : '' ?>
                   href="<?= Html::echapper($urlContact) ?>">Contact</a>
            <?php endif; ?>
            <span class="nav-active-indicator" aria-hidden="true"></span>
        </nav>
        <div class="nav-actions">
            <form class="home-search-form" action="<?= Html::echapper($accueilUrl) ?>" method="get" role="search" data-global-search>
                <label class="visually-hidden" for="home-site-search">Rechercher sur le site</label>
                <input id="home-site-search" type="search" name="q" value="<?= Html::echapper($termeRechercheSite) ?>" placeholder="Rechercher un produit, une formation…" maxlength="100">
                <button type="submit" aria-label="Rechercher">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.3"></circle><path d="m16 16 4.2 4.2"></path></svg>
                </button>
            </form>
            <p class="visually-hidden" data-global-search-status role="status" aria-live="polite"></p>
            <a class="icon-link account-link <?= $pageNavigationActive === 'client' ? 'active' : '' ?>" data-nav-key="client"
               <?= $pageNavigationActive === 'client' ? 'aria-current="page"' : '' ?>
               href="<?= Html::echapper($urlCompteNavigation) ?>"
               aria-label="<?= $profilCompteNavigation !== null ? 'Ouvrir mon compte' : 'Accéder à l’espace client' ?>"
               title="<?= $profilCompteNavigation !== null ? 'Mon compte' : 'Espace client' ?>">
                <?php if ($photoCompteNavigation !== null): ?>
                    <img class="account-avatar-image" src="<?= Html::echapper($photoCompteNavigation) ?>" alt="">
                <?php elseif ($profilCompteNavigation !== null): ?>
                    <span class="account-avatar-fallback" aria-hidden="true"><?= Html::echapper($initialeCompteNavigation) ?></span>
                <?php else: ?>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.3"></circle><path d="M5.5 20c.5-3.1 2.8-5 6.5-5s6 1.9 6.5 5"></path></svg>
                <?php endif; ?>
            </a>
            <a class="icon-link cart-link" href="<?= Html::echapper($panierUrl) ?>" aria-label="Voir le panier">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.2 11.1a2 2 0 0 0 2 1.6h8.5a2 2 0 0 0 1.9-1.5L21 8H6"></path><circle cx="9.5" cy="20" r="1"></circle><circle cx="18" cy="20" r="1"></circle></svg>
                <span class="cart-count" data-cart-count><?= (int) $nombreArticlesPanier ?></span>
            </a>
            <details class="mobile-nav">
                <summary aria-label="Ouvrir le menu" aria-controls="mobile-site-navigation" aria-expanded="false">
                    <span></span><span></span><span class="visually-hidden">Menu</span>
                </summary>
                <nav id="mobile-site-navigation" aria-label="Navigation mobile">
                    <?php if (is_array($navigationPersonnalisee)): ?>
                        <?php $navigationActiveApplied = false; ?>
                        <?php foreach ($navigationPersonnalisee as $lienNavigation): ?>
                            <?php
                            $cleNavigation = $cleNavigationPourUrl($lienNavigation['url']);
                            $estActif = !$navigationActiveApplied
                                && $cleNavigation !== null
                                && $cleNavigation === $pageNavigationActive;
                            $navigationActiveApplied = $navigationActiveApplied || $estActif;
                            $estExterne = str_starts_with($lienNavigation['url'], 'https://');
                            ?>
                            <a class="<?= $estActif ? 'active' : '' ?>" <?= $cleNavigation !== null ? 'data-nav-key="' . Html::echapper($cleNavigation) . '"' : '' ?>
                               <?= $estActif ? 'aria-current="page"' : '' ?>
                               href="<?= Html::echapper($hrefNavigation($lienNavigation['url'])) ?>"
                               <?= $estExterne ? 'target="_blank" rel="noopener noreferrer"' : '' ?>><?= Html::echapper($lienNavigation['libelle']) ?></a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <a class="<?= $pageNavigationActive === 'accueil' ? 'active' : '' ?>" data-nav-key="accueil" <?= $pageNavigationActive === 'accueil' ? 'aria-current="page"' : '' ?> href="<?= Html::echapper($accueilUrl) ?>">Accueil</a>
                        <a class="<?= $pageNavigationActive === 'pharmacie' ? 'active' : '' ?>" data-nav-key="pharmacie" <?= $pageNavigationActive === 'pharmacie' ? 'aria-current="page"' : '' ?> href="<?= Html::echapper($pharmacieUrl) ?>">Qui sommes-nous ?</a>
                        <a class="<?= $pageNavigationActive === 'boutique' ? 'active' : '' ?>" data-nav-key="boutique" <?= $pageNavigationActive === 'boutique' ? 'aria-current="page"' : '' ?> href="<?= Html::echapper($urlBoutique) ?>">Boutique</a>
                        <a class="<?= $pageNavigationActive === 'client' ? 'active' : '' ?>" data-nav-key="client" <?= $pageNavigationActive === 'client' ? 'aria-current="page"' : '' ?> href="<?= Html::echapper(Html::url('/client')) ?>">Espace client</a>
                        <a class="<?= $pageNavigationActive === 'sante-naturelle' ? 'active' : '' ?>" data-nav-key="sante-naturelle" <?= $pageNavigationActive === 'sante-naturelle' ? 'aria-current="page"' : '' ?> href="<?= Html::echapper($urlSanteNaturelle) ?>">Encyclopédie des plantes</a>
                        <a class="<?= $pageNavigationActive === 'academie' ? 'active' : '' ?>" data-nav-key="academie"
                           <?= $pageNavigationActive === 'academie' ? 'aria-current="page"' : '' ?>
                           href="<?= Html::echapper(Html::url('/formations')) ?>">Formations</a>
                        <a class="<?= $pageNavigationActive === 'evenements' ? 'active' : '' ?>" data-nav-key="evenements"
                           <?= $pageNavigationActive === 'evenements' ? 'aria-current="page"' : '' ?>
                           href="<?= Html::echapper(Html::url('/evenements')) ?>">Événements</a>
                        <a class="<?= $pageNavigationActive === 'bibliotheque' ? 'active' : '' ?>" data-nav-key="bibliotheque"
                           <?= $pageNavigationActive === 'bibliotheque' ? 'aria-current="page"' : '' ?>
                           href="<?= Html::echapper(Html::url('/bibliotheque')) ?>">Bibliothèque</a>
                        <a class="<?= $pageNavigationActive === 'actualites' ? 'active' : '' ?>" data-nav-key="actualites"
                           <?= $pageNavigationActive === 'actualites' ? 'aria-current="page"' : '' ?>
                           href="<?= Html::echapper(Html::url('/actualites')) ?>">Conseils et astuces</a>
                        <a class="<?= $pageNavigationActive === 'contact' ? 'active' : '' ?>" data-nav-key="contact" <?= $pageNavigationActive === 'contact' ? 'aria-current="page"' : '' ?> href="<?= Html::echapper($urlContact) ?>">Contact</a>
                    <?php endif; ?>
                </nav>
            </details>
        </div>
    </div>
</header>
