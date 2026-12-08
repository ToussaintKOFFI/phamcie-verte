<?php

use App\Helpers\Html;

?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Maintenance en cours · La Pharmacie Verte</title>
    <style>
        :root{color-scheme:light;--green:#075c32;--deep:#06482c;--cream:#fbf8ef;--gold:#dfab35}*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:radial-gradient(circle at 85% 12%,#e8f2db,transparent 30%),var(--cream);font-family:Inter,"Segoe UI",Arial,sans-serif;color:#173b29}.maintenance-card{width:min(640px,100%);padding:clamp(30px,7vw,64px);border:1px solid #e8e2d1;border-radius:28px;background:#fffdf8;box-shadow:0 24px 70px #183b2818;text-align:center}.maintenance-logo{width:76px;height:76px;object-fit:contain}.maintenance-kicker{margin:20px 0 10px;color:var(--green);font-weight:750;letter-spacing:.1em;text-transform:uppercase;font-size:.75rem}.maintenance-card h1{margin:0;color:var(--deep);font-size:clamp(2rem,7vw,3.25rem);line-height:1.05}.maintenance-card p{max-width:440px;margin:18px auto 28px;color:#58665e;line-height:1.7}.maintenance-mark{width:52px;height:4px;margin:22px auto;border-radius:5px;background:var(--gold)}.maintenance-link{display:inline-flex;padding:12px 19px;border-radius:999px;background:var(--green);color:white;text-decoration:none;font-weight:700}.maintenance-link:hover{background:var(--deep)}
    </style>
</head>
<body>
    <main class="maintenance-card">
        <img class="maintenance-logo" src="<?= Html::echapper(Html::url('/assets/images/logo-pharmacie-verte.png')) ?>" alt="La Pharmacie Verte">
        <p class="maintenance-kicker">La Pharmacie Verte</p>
        <h1>Nous préparons votre retour.</h1>
        <div class="maintenance-mark" aria-hidden="true"></div>
        <p>Notre site fait actuellement l’objet d’une mise à jour. Nous revenons très bientôt pour vous accueillir à nouveau.</p>
        <a class="maintenance-link" href="<?= Html::echapper(Html::url('/admin/connexion')) ?>">Accès administration</a>
    </main>
</body>
</html>
