<?php

declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

$limite = 100;
foreach ($argv ?? [] as $argument) {
    if (preg_match('/^--limit=(\d+)$/', $argument, $correspondance)) {
        $limite = max(1, min(500, (int) $correspondance[1]));
    }
}

try {
    $nombre = (new App\Services\EmailWorkerService(App\Core\Database::connexion()))->traiterLot($limite);
    fwrite(STDOUT, 'E-mails traités : ' . $nombre . PHP_EOL);
    exit(0);
} catch (Throwable $exception) {
    error_log('Le traitement de la file e-mail a échoué.');
    fwrite(STDERR, 'Le traitement e-mail a échoué. Consultez le journal PHP.' . PHP_EOL);
    exit(1);
}
