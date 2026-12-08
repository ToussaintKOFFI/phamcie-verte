<?php
declare(strict_types=1);

use App\Helpers\Html;
?>
<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= Html::echapper($sujet) ?></title></head>
<body style="margin:0;background:#f4f7f2;color:#26342b;font-family:Arial,Helvetica,sans-serif;line-height:1.65">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f4f7f2;padding:28px 12px">
    <tr><td align="center">
      <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:620px;background:#fff;border:1px solid #e1e9df;border-radius:14px;overflow:hidden">
        <tr><td style="padding:24px 30px;background:#173f2b;color:#fff">
          <?php if (!empty($logoUrl)): ?>
            <img src="<?= Html::echapper($logoUrl) ?>" alt="<?= Html::echapper($marque) ?>" width="180" style="display:block;width:180px;max-width:100%;height:auto;padding:8px 12px;border-radius:8px;background:#fff">
          <?php else: ?>
            <strong style="font-size:18px"><?= Html::echapper($marque) ?></strong>
          <?php endif; ?>
        </td></tr>
        <tr><td style="padding:30px;font-size:15px"><?= $contenuHtml ?></td></tr>
        <tr><td style="padding:18px 30px;background:#f7f9f6;color:#617066;font-size:12px">Ce message a été envoyé par <?= Html::echapper($marque) ?>. Pour toute question, répondez à ce courriel ou contactez notre équipe.</td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
