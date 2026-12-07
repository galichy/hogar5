<?php
/** @var \App\Core\Tenant\Tenant $tenant @var array $user @var array $items @var string $url */
use App\Core\I18n\Fmt;
use App\Core\I18n\Translator;
$c = $tenant->primaryHex;
?><!DOCTYPE html>
<html lang="<?= e(Translator::htmlLang()) ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"></head>
<body style="margin:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#1e293b">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="padding:24px 12px"><tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:480px;background:#ffffff;border-radius:16px;overflow:hidden">
  <tr><td style="background:<?= e($c) ?>;padding:20px 24px;color:#ffffff;font-size:18px;font-weight:bold"><?= e($tenant->displayName) ?></td></tr>
  <tr><td style="padding:28px 24px;font-size:15px;line-height:1.55">
    <p style="margin:0 0 12px"><?= e(__('mail.hello', ['name' => $user['first_name']])) ?></p>
    <p style="margin:0 0 16px"><?= e(__('mail.warranty.intro')) ?></p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;border-collapse:collapse">
      <?php foreach ($items as $it): ?>
        <tr><td style="padding:10px 0;border-bottom:1px solid #e2e8f0">
          <a href="<?= e($url . '/articulos/' . $it['uuid']) ?>" style="color:#1e293b;font-weight:bold;text-decoration:none"><?= e($it['name']) ?></a><br>
          <span style="font-size:13px;color:<?= $it['type'] === 'warranty_0d' ? '#b91c1c' : '#b45309' ?>">
            <?= e($it['type'] === 'warranty_0d' ? __('mail.warranty.today', ['date' => Fmt::date($it['until'])]) : __n('home.days_left', (int) $it['days'], ['days' => (int) $it['days']]) . ' · ' . Fmt::date($it['until'])) ?>
          </span>
        </td></tr>
      <?php endforeach; ?>
    </table>
    <p style="margin:0 0 24px"><?= e(__('mail.warranty.tip')) ?></p>
    <p style="margin:0 0 8px;text-align:center"><a href="<?= e($url . '/inventario') ?>" style="display:inline-block;background:<?= e($c) ?>;color:#ffffff;text-decoration:none;font-weight:bold;padding:14px 28px;border-radius:10px"><?= e(__('mail.warranty.button')) ?></a></p>
  </td></tr>
  <tr><td style="padding:16px 24px;background:#f8fafc;font-size:12px;color:#94a3b8"><?= e(__('mail.warranty.footer', ['brand' => $tenant->displayName])) ?></td></tr>
</table></td></tr></table>
</body></html>
