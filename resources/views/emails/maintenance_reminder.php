<?php
/** @var \App\Core\Tenant\Tenant $tenant @var array $user @var array $task @var string $url */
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
    <p style="margin:0 0 16px"><?= e(__('mail.maint.text', ['title' => $task['title'], 'date' => Fmt::date($task['next_due_on'])])) ?></p>
    <?php if ($task['item_name']): ?><p style="margin:0 0 16px;color:#64748b"><?= e(__('maint.item')) ?>: <?= e($task['item_name']) ?></p><?php endif; ?>
    <?php if ($task['description']): ?><p style="margin:0 0 16px;color:#64748b;white-space:pre-line"><?= e($task['description']) ?></p><?php endif; ?>
    <p style="margin:0 0 16px"><?= e(__('mail.maint.tip')) ?></p>
    <p style="margin:0;text-align:center"><a href="<?= e($url) ?>" style="display:inline-block;background:<?= e($c) ?>;color:#ffffff;text-decoration:none;font-weight:bold;padding:14px 28px;border-radius:10px"><?= e(__('mail.maint.button')) ?></a></p>
  </td></tr>
  <tr><td style="padding:16px 24px;background:#f8fafc;font-size:12px;color:#94a3b8"><?= e(__('mail.warranty.footer', ['brand' => $tenant->displayName])) ?></td></tr>
</table></td></tr></table>
</body></html>
