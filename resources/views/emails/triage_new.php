<?php
/** Aviso al mediador de una solicitud nueva. @var \App\Core\Tenant\Tenant $tenant @var array $req @var string $url */
use App\Core\I18n\Translator;
$c = $tenant->primaryHex;
?><!DOCTYPE html>
<html lang="<?= e(Translator::htmlLang()) ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"></head>
<body style="margin:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#1e293b">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="padding:24px 12px"><tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:480px;background:#ffffff;border-radius:16px;overflow:hidden">
  <tr><td style="background:<?= e($c) ?>;padding:20px 24px;color:#ffffff;font-size:18px;font-weight:bold"><?= e($tenant->displayName) ?></td></tr>
  <tr><td style="padding:28px 24px;font-size:15px;line-height:1.55">
    <p style="margin:0 0 8px;font-weight:bold"><?= e(trim($req['first_name'] . ' ' . $req['last_name'])) ?></p>
    <p style="margin:0 0 4px"><?= e($req['item_name'] ?? __('triage.no_item')) ?> · <?= e(__('triage.cause.' . $req['cause'])) ?></p>
    <?php if ($req['description']): ?><p style="margin:12px 0;padding:12px;background:#f8fafc;border-radius:8px;white-space:pre-line"><?= e(mb_substr($req['description'], 0, 500)) ?></p><?php endif; ?>
    <p style="margin:24px 0 0;text-align:center"><a href="<?= e($url) ?>" style="display:inline-block;background:<?= e($c) ?>;color:#ffffff;text-decoration:none;font-weight:bold;padding:14px 28px;border-radius:10px"><?= e(__('mail.triage.button')) ?></a></p>
  </td></tr>
</table></td></tr></table>
</body></html>
