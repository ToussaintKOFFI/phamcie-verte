<?php

use App\Helpers\Html;
?>
<section class="admin-page-heading">
    <p class="eyebrow"><span class="eyebrow-line"></span> Informations officielles</p>
    <h1>Coordonnées publiques</h1>
    <p>Ne renseignez que les coordonnées, horaires et liens officiels validés par la pharmacie.</p>
</section>
<section class="admin-card contact-admin-card">
    <form class="admin-form contact-admin-coordinates" action="<?= Html::echapper(Html::url('/admin/contact/coordonnees/enregistrer')) ?>" method="post">
        <input type="hidden" name="_jeton_csrf" value="<?= Html::echapper($jetonCsrf) ?>">
        <label>Adresse physique
            <input type="text" name="adresse" maxlength="400" value="<?= Html::echapper($coordonnees['contact.adresse'] ?? '') ?>">
        </label>
        <label>Ville
            <input type="text" name="ville" maxlength="120" value="<?= Html::echapper($coordonnees['contact.ville'] ?? '') ?>">
        </label>
        <label>Téléphone principal
            <input type="tel" name="telephone" maxlength="30" value="<?= Html::echapper($coordonnees['contact.telephone'] ?? '') ?>">
        </label>
        <label>Téléphone secondaire
            <input type="tel" name="telephone_secondaire" maxlength="30" value="<?= Html::echapper($coordonnees['contact.telephone_secondaire'] ?? '') ?>">
        </label>
        <label>Adresse e-mail
            <input type="email" name="email" maxlength="254" value="<?= Html::echapper($coordonnees['contact.email'] ?? '') ?>">
        </label>
        <label>WhatsApp
            <input type="tel" name="whatsapp" maxlength="30" value="<?= Html::echapper($coordonnees['contact.whatsapp'] ?? '') ?>">
        </label>
        <label class="contact-admin-wide">Horaires officiels
            <textarea name="horaires" rows="5" maxlength="1000"><?= Html::echapper($coordonnees['contact.horaires'] ?? '') ?></textarea>
        </label>
        <label>Latitude exacte
            <input type="text" inputmode="decimal" name="latitude" maxlength="20" value="<?= Html::echapper($coordonnees['contact.latitude'] ?? '') ?>" placeholder="-90 à 90">
        </label>
        <label>Longitude exacte
            <input type="text" inputmode="decimal" name="longitude" maxlength="20" value="<?= Html::echapper($coordonnees['contact.longitude'] ?? '') ?>" placeholder="-180 à 180">
        </label>
        <p class="admin-notice contact-admin-wide">La carte Google Maps n’est affichée publiquement que lorsque les deux coordonnées sont renseignées et valides.</p>
        <?php foreach (['facebook', 'instagram', 'tiktok', 'youtube', 'linkedin'] as $reseau): ?>
            <label><?= Html::echapper(ucfirst($reseau)) ?> officiel
                <input type="url" name="<?= Html::echapper($reseau) ?>" maxlength="500" value="<?= Html::echapper($coordonnees['contact.' . $reseau] ?? '') ?>" placeholder="https://">
            </label>
        <?php endforeach; ?>
        <button class="button button-dark contact-admin-wide" type="submit">Enregistrer les coordonnées</button>
    </form>
</section>
