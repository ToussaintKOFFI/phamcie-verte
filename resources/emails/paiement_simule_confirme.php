<?php

declare(strict_types=1);

return [
    'subject' => 'Confirmation de commande simulée | La Pharmacie Verte',
    'body' => "Bonjour {{prenom}},\n\nLe paiement simulé de votre commande {{numero_commande}} a réussi.\nRéférence de simulation : {{reference_transaction}}\nMontant simulé : {{montant}}\n\nAucun montant réel n’a été débité. Consultez votre commande : {{lien_commande}}\n\nLa Pharmacie Verte",
];
