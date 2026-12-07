<?php
/**
 * Plantilla HTML del informe pericial (dompdf: CSS 2.1, tablas, sin flex).
 * @var \App\Core\Tenant\Tenant $tenant @var array $client @var array $groups @var int $total @var int $count
 * @var array $receipts @var string $hash @var string $generatedAt
 */
use App\Core\I18n\Fmt;
use App\Core\I18n\Translator;

$c = $tenant->primaryHex;
$name = trim($client['first_name'] . ' ' . $client['last_name']);
?><!DOCTYPE html>
<html lang="<?= e(Translator::htmlLang()) ?>"><head><meta charset="utf-8">
<style>
  @page { margin: 40px 40px 50px; }
  body { font-family: "DejaVu Sans", sans-serif; font-size: 9pt; color: #1e293b; }
  h1 { font-size: 20pt; margin: 0; }
  h2 { font-size: 13pt; margin: 18px 0 6px; color: <?= e($c) ?>; }
  h3 { font-size: 10pt; margin: 12px 0 4px; text-transform: uppercase; color: #64748b; }
  .band { background: <?= e($c) ?>; color: #fff; padding: 18px 20px; }
  .muted { color: #64748b; }
  table { width: 100%; border-collapse: collapse; }
  td, th { padding: 5px 6px; vertical-align: top; }
  .items th { background: #f1f5f9; text-align: left; font-size: 8pt; color: #475569; }
  .items td { border-bottom: 1px solid #e2e8f0; }
  .r { text-align: right; }
  .kv td { padding: 3px 6px; }
  .total { font-size: 16pt; font-weight: bold; color: <?= e($c) ?>; }
  .thumb { width: 46px; height: 46px; }
  .page-break { page-break-before: always; }
  .receipt { width: 48%; display: inline-block; vertical-align: top; margin: 0 1% 12px; }
  .receipt img { max-width: 100%; max-height: 360px; }
</style></head>
<body>
  <div class="band">
    <div style="font-size:10pt;opacity:.85"><?= e($tenant->displayName) ?></div>
    <h1><?= e(__('report.title')) ?></h1>
    <div style="font-size:9pt;opacity:.85"><?= e(__('report.generated', ['date' => Fmt::date(substr($generatedAt, 0, 10)) . ' ' . substr($generatedAt, 11)])) ?></div>
  </div>

  <table style="margin-top:16px"><tr>
    <td style="width:55%">
      <h2 style="margin-top:0"><?= e(__('report.insured')) ?></h2>
      <table class="kv">
        <tr><td class="muted"><?= e(__('report.name')) ?></td><td><?= e($name) ?></td></tr>
        <tr><td class="muted">Email</td><td><?= e($client['email']) ?></td></tr>
        <?php if ($client['phone']): ?><tr><td class="muted"><?= e(__('report.phone')) ?></td><td><?= e($client['phone']) ?></td></tr><?php endif; ?>
        <tr><td class="muted"><?= e(__('report.policy')) ?></td><td><?= e(trim(($client['policy_insurer'] ?? '') . ' ' . ($client['policy_number'] ?? '')) ?: '—') ?></td></tr>
        <?php if ($client['contents_insured_cents']): ?><tr><td class="muted"><?= e(__('report.contents_insured')) ?></td><td><?= e(money($client['contents_insured_cents'])) ?></td></tr><?php endif; ?>
      </table>
    </td>
    <td style="width:45%" class="r">
      <div class="muted"><?= e(__('report.total_value')) ?></div>
      <div class="total"><?= e(money($total)) ?></div>
      <div class="muted"><?= e(__n('home.items', $count, ['n' => $count])) ?></div>
    </td>
  </tr></table>

  <h2><?= e(__('report.summary')) ?></h2>
  <table class="items">
    <tr><th><?= e(__('report.home_room')) ?></th><th class="r"><?= e(__('item.value')) ?></th></tr>
    <?php foreach ($groups as $home => $g): ?>
      <tr><td><strong><?= e($home) ?></strong></td><td class="r"><strong><?= e(money($g['total'])) ?></strong></td></tr>
      <?php foreach ($g['rooms'] as $room => $rg): ?>
        <tr><td style="padding-left:18px"><?= e($room) ?></td><td class="r"><?= e(money($rg['total'])) ?></td></tr>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </table>

  <?php foreach ($groups as $home => $g): ?>
    <h2><?= e($home) ?></h2>
    <?php foreach ($g['rooms'] as $room => $rg): ?>
      <h3><?= e($room) ?></h3>
      <table class="items">
        <tr><th style="width:50px"></th><th><?= e(__('item.name')) ?></th><th><?= e(__('report.details')) ?></th><th><?= e(__('item.purchase_date')) ?></th><th class="r"><?= e(__('item.unit_price')) ?></th><th class="r"><?= e(__('item.value')) ?></th></tr>
        <?php foreach ($rg['items'] as $it): ?>
          <tr>
            <td><?php if ($it['thumb']): ?><img class="thumb" src="<?= $it['thumb'] ?>"><?php endif; ?></td>
            <td><strong><?= e($it['name']) ?></strong><?= (int) $it['quantity'] > 1 ? ' ×' . (int) $it['quantity'] : '' ?><br><span class="muted"><?= e($it['category_label']) ?></span>
              <?php if ($it['status'] !== 'active'): ?><br><span class="muted"><?= e(__('item.status.' . $it['status'])) ?></span><?php endif; ?></td>
            <td><?= e(trim(($it['brand'] ?? '') . ' ' . ($it['model'] ?? ''))) ?><?php if ($it['serial_number']): ?><br><span class="muted">S/N <?= e($it['serial_number']) ?></span><?php endif; ?><?php if ($it['merchant_name']): ?><br><span class="muted"><?= e($it['merchant_name']) ?></span><?php endif; ?></td>
            <td><?= e($it['purchase_date'] ? Fmt::date($it['purchase_date']) : '—') ?></td>
            <td class="r"><?= e($it['purchase_price_cents'] !== null ? money($it['purchase_price_cents']) : '—') ?></td>
            <td class="r"><strong><?= e(money((int) $it['value_cents'] * (int) $it['quantity'])) ?></strong></td>
          </tr>
        <?php endforeach; ?>
      </table>
    <?php endforeach; ?>
  <?php endforeach; ?>

  <?php if ($receipts): ?>
    <div class="page-break"></div>
    <h2><?= e(__('report.annex')) ?></h2>
    <?php foreach ($receipts as $rc): ?>
      <div class="receipt">
        <div class="muted"><?= e($rc['merchant_name'] ?? '') ?> · <?= e($rc['purchase_date'] ? Fmt::date($rc['purchase_date']) : '') ?></div>
        <?php if ($rc['img']): ?><img src="<?= $rc['img'] ?>"><?php else: ?><div class="muted">PDF — <?= e(__('report.pdf_in_app')) ?></div><?php endif; ?>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <p class="muted" style="margin-top:20px;font-size:7.5pt"><?= e(__('report.disclaimer', ['brand' => $tenant->legalName])) ?><br>SHA-256: <?= e($hash) ?></p>
</body></html>
