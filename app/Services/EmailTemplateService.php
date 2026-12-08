<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Html;
use PDO;
use RuntimeException;

final class EmailTemplateService
{
    public function __construct(private readonly PDO $connexion)
    {
    }

    /** @return list<array{key:string, sujet:string, contenu:string, actif:bool, variables:list<string>}> */
    public function catalogue(): array
    {
        $catalogue = [];
        foreach (glob(dirname(__DIR__, 2) . '/resources/emails/*.php') ?: [] as $chemin) {
            if (basename($chemin) === 'layout.php') {
                continue;
            }
            $key = basename($chemin, '.php');
            $defaut = $this->chargerDefaut($key);
            $catalogue[$key] = [
                'key' => $key,
                'sujet' => $defaut['subject'],
                'contenu' => $defaut['body'],
                'actif' => true,
                'variables' => $this->variables($defaut['subject'] . "\n" . $defaut['body']),
            ];
        }

        $requete = $this->connexion->query('SELECT template_key, sujet, contenu_texte, actif FROM email_templates');
        foreach ($requete->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
            $key = (string) $ligne['template_key'];
            $defaut = $catalogue[$key] ?? null;
            $catalogue[$key] = [
                'key' => $key,
                'sujet' => (string) $ligne['sujet'],
                'contenu' => (string) $ligne['contenu_texte'],
                'actif' => (bool) $ligne['actif'],
                'variables' => $defaut['variables'] ?? $this->variables((string) $ligne['sujet'] . "\n" . (string) $ligne['contenu_texte']),
            ];
        }
        ksort($catalogue);

        return array_values($catalogue);
    }

    /** @return array{subject:string, text:string, html:string} */
    public function rendre(string $key, array $donnees, ?string $sujetPersonnalise = null): array
    {
        $defaut = $this->chargerDefaut($key);
        $requete = $this->connexion->prepare(
            'SELECT sujet, contenu_texte, actif FROM email_templates WHERE template_key = :key LIMIT 1'
        );
        $requete->execute(['key' => $key]);
        $personnalisation = $requete->fetch(PDO::FETCH_ASSOC);
        if ($personnalisation && !(bool) $personnalisation['actif']) {
            throw new RuntimeException('Ce modèle d’e-mail est désactivé.');
        }

        $sujetSource = $sujetPersonnalise ?? ($personnalisation['sujet'] ?? $defaut['subject']);
        $corpsSource = $personnalisation['contenu_texte'] ?? $defaut['body'];
        $remplacer = static function (string $texte, array $valeurs): string {
            return preg_replace_callback('/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/', static function (array $correspondance) use ($valeurs): string {
                $valeur = $valeurs[$correspondance[1]] ?? '';
                if (!is_scalar($valeur) && $valeur !== null) {
                    return '';
                }

                return str_replace(["\r", "\n", "\0"], ' ', (string) $valeur);
            }, $texte) ?? $texte;
        };

        $sujet = preg_replace('/[\r\n\x00-\x1F\x7F]+/', ' ', $remplacer((string) $sujetSource, $donnees)) ?: 'La Pharmacie Verte';
        $donneesTexte = $donnees;
        $donneesTexte['image_produit'] = '';
        $texte = trim($remplacer((string) $corpsSource, $donneesTexte));
        $fragmentsSurs = [];
        $repereFragment = '__EMAIL_FRAGMENT_' . bin2hex(random_bytes(12)) . '_';
        $corpsHtmlModele = preg_replace_callback(
            '/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/',
            function (array $correspondance) use ($donnees, &$fragmentsSurs, $repereFragment): string {
                $cle = $correspondance[1];
                $valeur = $donnees[$cle] ?? '';
                $fragment = null;
                if ($cle === 'articles' && is_array($donnees['articles_detail'] ?? null)) {
                    $fragment = $this->rendreArticles($donnees['articles_detail']);
                } elseif ($cle === 'image_produit') {
                    $image = $this->imageValide(is_string($valeur) ? $valeur : '');
                    $fragment = $image !== null
                        ? '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:8px 0 20px"><tr><td align="center" style="padding:12px;border-radius:12px;background:#f4f7f2"><img src="cid:nouveau-produit-image" alt="' . Html::echapper((string) ($donnees['produit'] ?? 'Nouveau produit')) . '" style="display:block;width:auto;max-width:100%;max-height:340px;border-radius:8px"></td></tr></table>'
                        : '';
                } elseif ($cle === 'lien_produit' && $this->urlValide($valeur)) {
                    $fragment = '<a href="' . Html::echapper((string) $valeur) . '" style="display:inline-block;margin:12px 0;padding:14px 24px;border-radius:7px;background:#205b3b;color:#fff;text-decoration:none;font-size:13px;font-weight:700;letter-spacing:.04em">DÉCOUVRIR LE PRODUIT</a>';
                } elseif ($cle === 'lien_boutique' && $this->urlValide($valeur)) {
                    $fragment = '<a href="' . Html::echapper((string) $valeur) . '" style="color:#205b3b;font-weight:700">Visiter la boutique</a>';
                } elseif ($cle === 'lien_panier' && $this->urlValide($valeur)) {
                    $fragment = '<a href="' . Html::echapper((string) $valeur) . '" style="display:inline-block;margin:12px 0;padding:13px 22px;border-radius:8px;background:#205b3b;color:#fff;text-decoration:none;font-weight:700">Reprendre mon panier</a>';
                } elseif ($cle === 'lien_desabonnement' && $this->urlValide($valeur)) {
                    $fragment = '<a href="' . Html::echapper((string) $valeur) . '" style="color:#526456">Me désabonner de cette catégorie</a>';
                } elseif (str_starts_with($cle, 'lien_') && $this->urlValide($valeur)) {
                    $fragment = '<a href="' . Html::echapper((string) $valeur) . '" style="color:#205b3b;font-weight:700">Ouvrir le lien</a>';
                }
                if ($fragment === null) {
                    $fragment = is_scalar($valeur) || $valeur === null
                        ? Html::echapper(str_replace(["\r", "\n", "\0"], ' ', (string) $valeur))
                        : '';
                }
                $repere = $repereFragment . count($fragmentsSurs) . '__';
                $fragmentsSurs[$repere] = $fragment;

                return $repere;
            },
            (string) $corpsSource
        ) ?? (string) $corpsSource;
        $contenuHtml = nl2br(Html::echapper($corpsHtmlModele), false);
        foreach ($fragmentsSurs as $repere => $fragment) {
            $contenuHtml = str_replace($repere, $fragment, $contenuHtml);
        }
        $marque = (string) ($_ENV['MAIL_FROM_NAME'] ?? 'La Pharmacie Verte');
        $logoUrl = $this->imageValide('/assets/images/logo-pharmacie-verte.png');
        ob_start();
        require dirname(__DIR__, 2) . '/resources/emails/layout.php';
        $html = (string) ob_get_clean();

        return ['subject' => function_exists('mb_substr') ? mb_substr($sujet, 0, 255) : substr($sujet, 0, 255), 'text' => $texte, 'html' => $html];
    }

    public function enregistrer(string $key, string $sujet, string $contenu, int $administrateurId): void
    {
        if (!preg_match('/^[a-z0-9_]{2,80}$/', $key)
            || trim($sujet) === '' || $this->longueur($sujet) > 255
            || trim($contenu) === '' || $this->longueur($contenu) > 20000) {
            throw new RuntimeException('Les champs du modèle d’e-mail sont invalides.');
        }

        $connus = array_column($this->catalogue(), 'key');
        if (!in_array($key, $connus, true)) {
            throw new RuntimeException('Le modèle demandé n’existe pas.');
        }

        $requete = $this->connexion->prepare(
            'INSERT INTO email_templates (template_key, sujet, contenu_texte, actif, modifie_par)
             VALUES (:key, :sujet, :contenu, 1, :administrateur)
             ON DUPLICATE KEY UPDATE sujet = VALUES(sujet), contenu_texte = VALUES(contenu_texte),
               actif = 1, modifie_par = VALUES(modifie_par), updated_at = CURRENT_TIMESTAMP'
        );
        $requete->execute([
            'key' => $key,
            'sujet' => trim($sujet),
            'contenu' => trim($contenu),
            'administrateur' => $administrateurId,
        ]);
    }

    public function definirActif(string $key, bool $actif, int $administrateurId): void
    {
        $catalogue = $this->catalogue();
        $modele = null;
        foreach ($catalogue as $item) {
            if ($item['key'] === $key) {
                $modele = $item;
                break;
            }
        }
        if ($modele === null) {
            throw new RuntimeException('Le modèle demandé n’existe pas.');
        }
        $requete = $this->connexion->prepare(
            'INSERT INTO email_templates (template_key, sujet, contenu_texte, actif, modifie_par)
             VALUES (:key, :sujet, :contenu, :actif, :administrateur)
             ON DUPLICATE KEY UPDATE actif = VALUES(actif), modifie_par = VALUES(modifie_par), updated_at = CURRENT_TIMESTAMP'
        );
        $requete->execute([
            'key' => $key,
            'sujet' => $modele['sujet'],
            'contenu' => $modele['contenu'],
            'actif' => $actif ? 1 : 0,
            'administrateur' => $administrateurId,
        ]);
    }

    private function chargerDefaut(string $key): array
    {
        if (!preg_match('/^[a-z0-9_]{2,80}$/', $key)) {
            throw new RuntimeException('Le modèle d’e-mail demandé est invalide.');
        }
        $chemin = dirname(__DIR__, 2) . '/resources/emails/' . $key . '.php';
        if (!is_file($chemin)) {
            throw new RuntimeException('Le modèle d’e-mail demandé est introuvable.');
        }
        $modele = require $chemin;
        if (!is_array($modele) || !isset($modele['subject'], $modele['body'])) {
            throw new RuntimeException('Le modèle d’e-mail est mal formé.');
        }

        return ['subject' => (string) $modele['subject'], 'body' => (string) $modele['body']];
    }

    private function variables(string $texte): array
    {
        preg_match_all('/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/', $texte, $correspondances);

        return array_values(array_unique($correspondances[1] ?? []));
    }

    private function rendreArticles(array $articles): string
    {
        $lignes = [];
        foreach (array_slice($articles, 0, 30) as $article) {
            if (!is_array($article)) {
                continue;
            }
            $nom = Html::echapper((string) ($article['nom'] ?? 'Article'));
            $prix = number_format((float) ($article['prix_unitaire'] ?? 0), 0, ',', ' ');
            $quantite = max(1, (int) ($article['quantite'] ?? 1));
            $image = $this->imageValide((string) ($article['image'] ?? ''));
            $imageHtml = $image !== null
                ? '<img src="' . Html::echapper($image) . '" alt="" width="64" height="64" style="width:64px;height:64px;object-fit:cover;border-radius:6px;display:block">'
                : '';
            $lignes[] = '<tr><td style="padding:8px 10px 8px 0;vertical-align:middle">' . $imageHtml . '</td><td style="padding:8px 0;vertical-align:middle"><strong>' . $nom . '</strong><br><span style="color:#617066">Quantité : ' . $quantite . ' · ' . $prix . ' XOF</span></td></tr>';
        }

        return $lignes
            ? '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;margin:8px 0 18px">' . implode('', $lignes) . '</table>'
            : '';
    }

    private function urlValide(mixed $url): bool
    {
        if (!is_string($url) || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }
        $parties = parse_url($url);

        return is_array($parties) && in_array(strtolower((string) ($parties['scheme'] ?? '')), ['http', 'https'], true)
            && empty($parties['user']) && empty($parties['pass']);
    }

    private function imageValide(string $chemin): ?string
    {
        if ($chemin === '' || !str_starts_with($chemin, '/') || str_starts_with($chemin, '//')
            || str_contains($chemin, '..') || str_contains($chemin, "\\")
            || parse_url($chemin, PHP_URL_QUERY) !== null || parse_url($chemin, PHP_URL_FRAGMENT) !== null) {
            return null;
        }
        $base = rtrim((string) ($_ENV['APP_URL'] ?? getenv('APP_URL') ?: ''), '/');
        $parties = parse_url($base);
        if (filter_var($base, FILTER_VALIDATE_URL) === false || !is_array($parties)
            || !in_array(strtolower((string) ($parties['scheme'] ?? '')), ['http', 'https'], true)
            || empty($parties['host'])
            || isset($parties['user']) || isset($parties['pass'])) {
            return null;
        }
        $origine = strtolower((string) $parties['scheme']) . '://' . $parties['host'];
        if (isset($parties['port'])) {
            $origine .= ':' . (int) $parties['port'];
        }

        return $origine . Html::url('/' . ltrim($chemin, '/'));
    }

    private function longueur(string $texte): int
    {
        return function_exists('mb_strlen') ? mb_strlen($texte) : strlen($texte);
    }
}
