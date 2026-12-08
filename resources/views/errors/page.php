<?php

use App\Helpers\Html;

$codeErreur = htmlspecialchars((string) ($codeErreur ?? '500'), ENT_QUOTES, 'UTF-8');
$titreErreur = htmlspecialchars((string) ($titreErreur ?? 'Un imprévu est survenu'), ENT_QUOTES, 'UTF-8');
$messageErreur = htmlspecialchars((string) ($messageErreur ?? 'Veuillez réessayer plus tard.'), ENT_QUOTES, 'UTF-8');
$urlAccueil = Html::echapper(Html::url('/'));
$urlContact = Html::echapper(Html::url('/contact'));
$urlLogo = Html::echapper(Html::url('/assets/images/logo-pharmacie-verte.png'));
$urlStyle = Html::echapper(Html::url('/assets/css/error-page.css'));
$urlAnimation = Html::echapper(Html::url('/assets/js/error-page.js'));
$urlGsap = Html::echapper(Html::url('/assets/js/vendor/gsap.min.js'));
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f7ef">
    <title><?= $codeErreur ?> · <?= $titreErreur ?> | La Pharmacie Verte</title>
    <link rel="icon" type="image/svg+xml" href="<?= Html::echapper(Html::url('/assets/images/favicon.svg')) ?>">
    <link rel="stylesheet" href="<?= $urlStyle ?>">
    <script src="<?= $urlGsap ?>" defer></script>
    <script src="<?= $urlAnimation ?>" defer></script>
</head>
<body class="error-page" data-error-page>
    <a class="error-skip-link" href="#error-main">Aller au message d’erreur</a>
    <main class="error-layout" id="error-main">
        <a class="error-brand" href="<?= $urlAccueil ?>" aria-label="La Pharmacie Verte, accueil">
            <img src="<?= $urlLogo ?>" alt="" width="44" height="44">
            <span><strong>La Pharmacie Verte</strong><small>Nature, savoirs et bien-être</small></span>
        </a>

        <div class="error-visual" aria-hidden="true">
            <div class="error-visual__glow"></div>
            <svg class="error-botanical" viewBox="0 0 520 500" role="presentation">
                <defs>
                    <linearGradient id="error-leaf-gradient" x1="0" x2="1" y1="0" y2="1">
                        <stop offset="0" stop-color="#8cb279"></stop>
                        <stop offset="1" stop-color="#2e6348"></stop>
                    </linearGradient>
                    <linearGradient id="error-stem-gradient" x1="0" x2="1">
                        <stop offset="0" stop-color="#3c744f"></stop>
                        <stop offset="1" stop-color="#9ab785"></stop>
                    </linearGradient>
                </defs>
                <circle class="error-orbit error-orbit--outer" cx="260" cy="250" r="205"></circle>
                <circle class="error-orbit error-orbit--inner" cx="260" cy="250" r="154"></circle>
                <path class="error-stem" d="M259 389 C255 326 269 271 250 210 C238 170 243 130 260 98"></path>
                <path class="error-leaf error-leaf--one" d="M250 292 C193 294 152 269 145 222 C196 218 237 239 250 292Z"></path>
                <path class="error-leaf error-leaf--two" d="M263 259 C315 252 352 222 353 177 C307 183 273 209 263 259Z"></path>
                <path class="error-leaf error-leaf--three" d="M246 207 C204 197 179 167 186 132 C224 143 246 167 246 207Z"></path>
                <path class="error-leaf error-leaf--four" d="M254 173 C286 147 296 111 278 82 C249 108 240 139 254 173Z"></path>
                <path class="error-leaf error-leaf--five" d="M258 334 C303 330 332 306 333 270 C293 273 267 295 258 334Z"></path>
                <path class="error-leaf-vein" d="M250 292 L174 236 M263 259 L335 191 M246 207 L195 145 M254 173 L275 97 M258 334 L319 281"></path>
                <circle class="error-seed error-seed--one" cx="103" cy="145" r="5"></circle>
                <circle class="error-seed error-seed--two" cx="402" cy="322" r="7"></circle>
                <circle class="error-seed error-seed--three" cx="363" cy="105" r="4"></circle>
                <circle class="error-core" cx="260" cy="250" r="72"></circle>
                <text class="error-code" x="260" y="266" text-anchor="middle"><?= $codeErreur ?></text>
            </svg>
            <span class="error-visual__caption">Un détour dans votre parcours</span>
        </div>

        <section class="error-content" aria-labelledby="error-title">
            <p class="error-eyebrow"><span aria-hidden="true"></span> Erreur <?= $codeErreur ?></p>
            <h1 id="error-title"><?= $titreErreur ?></h1>
            <p class="error-message"><?= $messageErreur ?></p>
            <div class="error-actions">
                <a class="error-button error-button--primary" href="<?= $urlAccueil ?>">
                    <span>Retourner à l’accueil</span><span aria-hidden="true">↗</span>
                </a>
                <a class="error-button error-button--secondary" href="<?= $urlContact ?>">Besoin d’aide ? Contactez-nous</a>
            </div>
            <p class="error-reassurance">Prenez une respiration, nous sommes là pour vous guider.</p>
        </section>

        <footer class="error-footer">© <?= date('Y') ?> La Pharmacie Verte</footer>
    </main>
</body>
</html>
