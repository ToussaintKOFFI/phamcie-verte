<?php

declare(strict_types=1);

use App\Core\Application;

require dirname(__DIR__) . '/vendor/autoload.php';

$application = new Application(dirname(__DIR__));
$application->demarrer();
