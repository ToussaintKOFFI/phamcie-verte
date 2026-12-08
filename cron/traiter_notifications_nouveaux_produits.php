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
    $connexion = App\Core\Database::connexion();
    $requete = $connexion->prepare(
        "SELECT id
         FROM email_queue
         WHERE categorie = 'newsletter'
           AND template_key = 'nouveau_produit'
           AND statut = 'pending'
           AND disponible_le <= UTC_TIMESTAMP()
           AND tentatives < tentatives_max
         ORDER BY disponible_le, id
         LIMIT :limite"
    );
    $requete->bindValue(':limite', $limite, PDO::PARAM_INT);
    $requete->execute();
    $identifiants = $requete->fetchAll(PDO::FETCH_COLUMN);

    $worker = new App\Services\EmailWorkerService($connexion);
    $traites = 0;
    foreach ($identifiants as $identifiant) {
        if ($worker->traiterIdentifiant((int) $identifiant)) {
            $traites++;
        }
    }

    fwrite(STDOUT, 'Notifications produit traitées : ' . $traites . PHP_EOL);
    exit(0);
} catch (Throwable $exception) {
    error_log('Le traitement des notifications de nouveaux produits a échoué.');
    fwrite(STDERR, 'Le traitement des notifications produit a échoué. Consultez le journal PHP.' . PHP_EOL);
    exit(1);
}
