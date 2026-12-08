<?php

use App\Helpers\Html;

?>
<main class="page-shell" id="main-content">
    <section class="section">
        <?php if (!$page): ?>
            <h1>Informations légales</h1>
            <p class="empty-state">Cette information n’a pas encore été publiée par La Pharmacie Verte.</p>
        <?php else: ?>
            <h1><?= Html::echapper($page['titre']) ?></h1>
            <div class="rich-content"><?= Html::echapper((string) $page['contenu']) ?></div>
        <?php endif; ?>
    </section>
</main>
