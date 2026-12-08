<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class PharmacieRepository
{
    private const SLUGS = [
        'pharmacie-presentation',
        'pharmacie-histoire',
        'pharmacie-mission',
        'pharmacie-vision',
    ];

    public function __construct(private readonly PDO $connexion)
    {
    }

    public function chargerContenu(): array
    {
        $pages = $this->chargerPages();
        $elements = $this->chargerElements();

        return [
            'presentation' => $pages['pharmacie-presentation'] ?? null,
            'histoire' => $pages['pharmacie-histoire'] ?? null,
            'mission' => $pages['pharmacie-mission'] ?? null,
            'vision' => $pages['pharmacie-vision'] ?? null,
            'etapes' => $elements['histoire'] ?? [],
            'valeurs' => $elements['valeur'] ?? [],
            'engagements' => $elements['engagement'] ?? [],
            'equipe' => $elements['equipe'] ?? [],
            'partenaires' => $elements['partenaire'] ?? [],
        ];
    }

    private function chargerPages(): array
    {
        $marqueurs = [];
        $parametres = [];
        foreach (self::SLUGS as $index => $slug) {
            $marqueur = ':slug_' . $index;
            $marqueurs[] = $marqueur;
            $parametres['slug_' . $index] = $slug;
        }

        $requete = $this->connexion->prepare(
            'SELECT slug, titre, contenu, image_couverture, meta_titre, meta_description
             FROM pages
             WHERE statut = \'publie\' AND slug IN (' . implode(', ', $marqueurs) . ')'
        );
        $requete->execute($parametres);

        $pages = [];
        foreach ($requete->fetchAll() as $page) {
            $pages[$page['slug']] = $page;
        }

        return $pages;
    }

    private function chargerElements(): array
    {
        $requete = $this->connexion->query(
            "SELECT type, titre, sous_titre, contenu, date_evenement, image, lien_url
             FROM pharmacie_elements
             WHERE statut = 'publie'
             ORDER BY ordre_affichage ASC, id ASC"
        );
        $elements = [];
        foreach ($requete->fetchAll() as $element) {
            $element['lien_url'] = $this->lienValide($element['lien_url']);
            $elements[$element['type']][] = $element;
        }

        return $elements;
    }

    private function lienValide(?string $lien): ?string
    {
        if ($lien === null || $lien === '' || str_contains($lien, '\\')) {
            return null;
        }

        if (str_starts_with($lien, '/') && !str_starts_with($lien, '//')) {
            return $lien;
        }

        $schema = parse_url($lien, PHP_URL_SCHEME);
        $hote = parse_url($lien, PHP_URL_HOST);
        if (filter_var($lien, FILTER_VALIDATE_URL) && $hote !== null && in_array(strtolower((string) $schema), ['http', 'https'], true)) {
            return $lien;
        }

        return null;
    }
}
