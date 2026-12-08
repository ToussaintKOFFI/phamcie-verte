<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\ErreurApplication;

final class Routeur
{
    /** @var array<string, array{0: class-string, 1: string}> */
    private array $routes = [];

    public function charger(string $fichier): void
    {
        $routes = require $fichier;
        foreach ($routes as $definition => $action) {
            $this->routes[$definition] = $action;
        }
    }

    public function resoudre(string $methode, string $uri): void
    {
        $uri = rtrim($uri, '/') ?: '/';
        $cle = strtoupper($methode) . ' ' . $uri;
        $action = $this->routes[$cle] ?? null;
        $arguments = [];

        if ($action === null) {
            $methode = strtoupper($methode);
            foreach ($this->routes as $definition => $routeAction) {
                [$methodeRoute, $cheminRoute] = explode(' ', $definition, 2);
                if ($methodeRoute !== $methode || !str_contains($cheminRoute, '{')) {
                    continue;
                }

                $segments = preg_split('/(\{[A-Za-z][A-Za-z0-9_]*\})/', $cheminRoute, -1, PREG_SPLIT_DELIM_CAPTURE);
                $motif = '';
                $nomsParametres = [];
                foreach ($segments as $segment) {
                    if (preg_match('/^\{([A-Za-z][A-Za-z0-9_]*)\}$/', $segment, $correspondance)) {
                        $nomsParametres[] = $correspondance[1];
                        $motif .= '(?P<' . $correspondance[1] . '>[A-Za-z0-9-]+)';
                    } else {
                        $motif .= preg_quote($segment, '~');
                    }
                }

                if (preg_match('~^' . $motif . '$~D', $uri, $valeurs)) {
                    $action = $routeAction;
                    foreach ($nomsParametres as $nom) {
                        $arguments[] = $valeurs[$nom];
                    }
                    break;
                }
            }
        }

        if ($action === null) {
            throw new ErreurApplication('Page introuvable', 404);
        }

        [$classe, $methodeControleur] = $action;
        $controleur = new $classe();

        if (!is_callable([$controleur, $methodeControleur])) {
            throw new ErreurApplication('Action introuvable', 500);
        }

        $controleur->{$methodeControleur}(...$arguments);
    }
}
