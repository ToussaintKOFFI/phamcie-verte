<?php

declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

try {
    $resultat = (new App\Services\RelanceService(App\Core\Database::connexion()))->traiterAutomatisations();
    $campagnes = (new App\Services\EmailCampaignService(App\Core\Database::connexion()))->traiterProgrammee();
    fwrite(STDOUT, 'E-mails de panier mis en file : ' . $resultat['paniers'] . PHP_EOL);
    fwrite(STDOUT, 'Rappels de formation mis en file : ' . $resultat['formations'] . PHP_EOL);
    fwrite(STDOUT, 'Campagnes traitées : ' . $campagnes . PHP_EOL);
    exit(0);
} catch (Throwable $exception) {
    error_log('Le traitement des relances clients a échoué.');
    fwrite(STDERR, 'Le traitement des relances a échoué. Consultez le journal PHP.' . PHP_EOL);
    exit(1);
}
