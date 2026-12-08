<?php

use App\Helpers\Html;

?>
<section class="admin-page-heading">
    <p class="eyebrow"><span class="eyebrow-line"></span> Pages publiques</p>
    <h1>Pages de présentation</h1>
    <p>Les contenus sont affichés comme du texte brut, avec échappement HTML côté public.</p>
</section>
<section class="admin-card">
    <div class="admin-table-wrap">
        <table>
            <thead><tr><th>Page</th><th>Adresse</th><th>État</th><th>Dernière modification</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($pages as $page): ?>
                    <tr>
                        <td><strong><?= Html::echapper($page['titre']) ?></strong></td>
                        <td><code><?= Html::echapper($page['slug']) ?></code></td>
                        <td><?= Html::echapper($page['statut'] === 'absent' ? 'À créer' : ucfirst($page['statut'])) ?></td>
                        <td><?= Html::echapper($page['updated_at'] ?? '—') ?></td>
                        <td><a href="<?= Html::echapper(Html::url('/admin/contenus/page?slug=' . rawurlencode($page['slug']))) ?>">Modifier</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
