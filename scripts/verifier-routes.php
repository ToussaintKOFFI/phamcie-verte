<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\Routeur;

$routeur = new Routeur();
foreach (['web', 'client', 'admin', 'api'] as $nom) {
    $routeur->charger(dirname(__DIR__) . '/routes/' . $nom . '.php');
}
echo "Routes chargées\n";
