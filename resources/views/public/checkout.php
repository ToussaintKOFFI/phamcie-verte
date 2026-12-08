<?php

use App\Helpers\Html;

?>
<main class="page-shell" id="main-content">
    <section class="section">
        <p class="eyebrow">Commande</p>
        <h1>Finaliser ma commande</h1>
        <p><strong>Total :</strong> <?= number_format($total, 0, ',', ' ') ?> FCFA</p>
        <form method="post" action="<?= Html::echapper(Html::url('/commande/creer')) ?>">
            <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
            <input type="hidden" name="cle_idempotence" value="<?= bin2hex(random_bytes(32)) ?>">
            <label>Nom complet <input name="nom" required maxlength="150"></label>
            <label>E-mail <input name="email" type="email" required maxlength="150"></label>
            <label>Téléphone <input name="telephone" maxlength="30"></label>
            <label>Adresse de livraison <textarea name="adresse" required minlength="5" maxlength="1000"></textarea></label>
            <button class="button button-dark" type="submit">Créer la commande</button>
        </form>
    </section>
</main>
