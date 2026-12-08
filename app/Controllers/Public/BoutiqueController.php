<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Core\Database;
use App\Exceptions\ErreurApplication;
use App\Helpers\ContextePublic;
use App\Helpers\Html;
use App\Helpers\JetonCsrf;
use App\Repositories\BoutiqueRepository;

final class BoutiqueController
{
    private const PRODUITS_PAR_PAGE = 12;

    public function index(): void
    {
        $this->afficherCatalogue(null);
    }

    public function categorie(string $slug): void
    {
        $this->afficherCatalogue($slug);
    }

    public function produit(string $slug): void
    {
        $connexion = Database::connexion();
        $depot = new BoutiqueRepository($connexion);
        $produit = $depot->trouverProduit($slug);
        if ($produit === null) {
            throw new ErreurApplication('Produit introuvable.', 404);
        }

        [
            'parametres' => $parametres,
            'logo' => $logo,
            'telephone' => $telephone,
            'telephoneLien' => $telephoneLien,
            'emailContact' => $emailContact,
            'lienWhatsApp' => $lienWhatsApp,
            'nombreArticlesPanier' => $nombreArticlesPanier,
            'termeRecherche' => $termeRecherche,
        ] = ContextePublic::charger($connexion);
        $donnees = ['banniere' => null];
        $produitsAssocies = $depot->chargerProduitsAssocies((int) $produit['id'], (int) $produit['categorie_id']);
        $titre = $produit['nom'] . ' | La Pharmacie Verte';
        $description = Html::extrait($produit['description'], 155);
        $pageCourante = 'boutique';
        $feuillesStyle = ['boutique.css', 'pages-editoriales.css'];
        $inclureAccueilJs = true;
        $inclureScenesThree = false;
        $jetonCsrf = JetonCsrf::obtenir();
        $prix = $this->prixActuel($produit);
        $urlProduit = Html::url('/produit/' . rawurlencode($produit['slug']));
        $donneesStructurees = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $produit['nom'],
            'description' => Html::extrait($produit['description'], 500),
            'offers' => [
                '@type' => 'Offer',
                'url' => $urlProduit,
                'priceCurrency' => 'XOF',
                'price' => number_format((float) $prix, 2, '.', ''),
                'availability' => (int) $produit['stock_disponible'] > 0
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/OutOfStock',
            ],
        ];
        if (!empty($produit['images'][0]['chemin_image'])) {
            $donneesStructurees['image'] = Html::url($produit['images'][0]['chemin_image']);
        }
        $schemaOrg = json_encode(
            $donneesStructurees,
            JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );

        ob_start();
        require dirname(__DIR__, 3) . '/resources/views/public/produit.php';
        $contenu = (string) ob_get_clean();
        require dirname(__DIR__, 3) . '/resources/views/layouts/public.php';
    }

    private function afficherCatalogue(?string $slugCategorie): void
    {
        $connexion = Database::connexion();
        $depot = new BoutiqueRepository($connexion);
        $categorie = $slugCategorie === null ? null : $depot->trouverCategorie($slugCategorie);
        if ($slugCategorie !== null && $categorie === null) {
            throw new ErreurApplication('Catégorie introuvable.', 404);
        }

        $filtres = $this->lireFiltres($_GET, $slugCategorie);
        $nombreProduits = $depot->compterProduits($filtres);
        $nombrePages = max(1, (int) ceil($nombreProduits / self::PRODUITS_PAR_PAGE));
        $page = $this->lireEntier($_GET['page'] ?? '1', 'page', 1, 100000);
        $page = min($page, $nombrePages);
        $produits = $depot->chargerProduits(
            $filtres,
            self::PRODUITS_PAR_PAGE,
            ($page - 1) * self::PRODUITS_PAR_PAGE
        );
        [
            'parametres' => $parametres,
            'logo' => $logo,
            'telephone' => $telephone,
            'telephoneLien' => $telephoneLien,
            'emailContact' => $emailContact,
            'lienWhatsApp' => $lienWhatsApp,
            'nombreArticlesPanier' => $nombreArticlesPanier,
            'termeRecherche' => $termeRecherche,
        ] = ContextePublic::charger($connexion, $filtres['recherche']);
        $donnees = ['banniere' => null];
        $categories = $depot->chargerCategories();
        $titre = $categorie
            ? $categorie['nom'] . ' | Boutique La Pharmacie Verte'
            : 'Notre boutique | La Pharmacie Verte';
        $description = $categorie && !empty($categorie['description'])
            ? Html::extrait($categorie['description'], 155)
            : 'Parcourez les produits publiés par La Pharmacie Verte.';
        $pageCourante = 'boutique';
        $feuillesStyle = ['immersive.css', 'boutique.css', 'pages-editoriales.css'];
        $inclureAccueilJs = true;
        $inclureScenesThree = false;
        $jetonCsrf = JetonCsrf::obtenir();

        ob_start();
        require dirname(__DIR__, 3) . '/resources/views/public/boutique.php';
        $contenu = (string) ob_get_clean();
        require dirname(__DIR__, 3) . '/resources/views/layouts/public.php';
    }

    private function lireFiltres(array $entree, ?string $slugCategorie): array
    {
        $recherche = $entree['q'] ?? '';
        $longueurRecherche = is_string($recherche)
            ? (function_exists('mb_strlen') ? mb_strlen($recherche, 'UTF-8') : strlen($recherche))
            : 0;
        if (!is_string($recherche) || $longueurRecherche > 400 || preg_match('//u', $recherche) !== 1) {
            throw new ErreurApplication('Le terme de recherche est invalide.', 422);
        }
        $recherche = trim($recherche);

        $tri = $entree['tri'] ?? 'nouveautes';
        $trisAutorises = ['nouveautes', 'prix_croissant', 'prix_decroissant', 'popularite'];
        if (!is_string($tri) || !in_array($tri, $trisAutorises, true)) {
            throw new ErreurApplication('Le tri demandé est invalide.', 422);
        }

        $prixMin = $this->lirePrix($entree['prix_min'] ?? '');
        $prixMax = $this->lirePrix($entree['prix_max'] ?? '');
        if ($prixMin !== null && $prixMax !== null && (float) $prixMin > (float) $prixMax) {
            throw new ErreurApplication('Le prix minimum dépasse le prix maximum.', 422);
        }

        $promotion = $entree['promotion'] ?? '';
        $disponible = $entree['disponible'] ?? '';
        $nouveau = $entree['nouveau'] ?? '';
        if (!in_array($promotion, ['', '1'], true)
            || !in_array($disponible, ['', '1'], true)
            || !in_array($nouveau, ['', '1'], true)) {
            throw new ErreurApplication('Un filtre demandé est invalide.', 422);
        }

        return [
            'recherche' => $recherche,
            'categorie' => $slugCategorie,
            'prix_min' => $prixMin,
            'prix_max' => $prixMax,
            'promotion' => $promotion === '1',
            'disponible' => $disponible === '1',
            'nouveau' => $nouveau === '1',
            'tri' => $tri,
        ];
    }

    private function lirePrix(mixed $valeur): ?string
    {
        if ($valeur === '' || $valeur === null) {
            return null;
        }
        if (!is_string($valeur) || !preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $valeur)) {
            throw new ErreurApplication('Une fourchette de prix est invalide.', 422);
        }

        return $valeur;
    }

    private function lireEntier(mixed $valeur, string $nom, int $minimum, int $maximum): int
    {
        $entier = filter_var($valeur, FILTER_VALIDATE_INT);
        if ($entier === false || $entier < $minimum || $entier > $maximum) {
            throw new ErreurApplication('Le paramètre « ' . $nom . ' » est invalide.', 422);
        }

        return $entier;
    }

    private function prixActuel(array $produit): string
    {
        return $produit['prix_promotionnel'] !== null
            && (float) $produit['prix_promotionnel'] > 0
            && (float) $produit['prix_promotionnel'] < (float) $produit['prix_vente']
            ? (string) $produit['prix_promotionnel']
            : (string) $produit['prix_vente'];
    }

}
