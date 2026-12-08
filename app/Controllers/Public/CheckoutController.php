<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Exceptions\ErreurApplication;
use App\Helpers\Html;
use App\Helpers\JetonCsrf;

final class CheckoutController
{
    public function formulaire(): void
    {
        $this->redirigerVersPanier();
    }

    public function creer(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
            || !JetonCsrf::estValide($_POST['_jeton_csrf'] ?? null)) {
            throw new ErreurApplication('La session a expiré. Actualisez la page puis réessayez.', 419);
        }

        $this->redirigerVersPanier();
    }

    private function redirigerVersPanier(): void
    {
        $_SESSION['message_client'] = 'La finalisation de commande est temporairement fermée. Votre panier est conservé; aucune commande ni aucun paiement ne sera créé.';
        header('Location: ' . Html::url('/panier'), true, 303);
    }
}
