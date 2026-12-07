<?php
/** Vista pública firmada de una solicitud (mediador/perito desde WhatsApp). @var array $req @var array $photos @var string $token */
use App\Core\I18n\Fmt;

$this->layout('guest', ['title' => __('triage.shared_title')]);
$base = '/s/' . $token . '/f/';
$rows = array_filter([
    'item.name'          => $req['item_name'],
    'item.brand'         => trim(($req['item_brand'] ?? '') . ' ' . ($req['item_model'] ?? '')),
    'item.serial'        => $req['item_serial'],
    'item.purchase_date' => $req['item_purchase_date'] ? Fmt::date($req['item_purchase_date']) : null,
    'item.merchant'      => $req['item_merchant'],
    'item.unit_price'    => $req['item_price_cents'] !== null ? money($req['item_price_cents']) : null,
    'triage.warranty'    => __('triage.warranty_state.' . $req['warranty_state'], ['date' => $req['item_warranty_until'] ? Fmt::date($req['item_warranty_until']) : '']),
    'triage.policy'      => trim(($req['policy_insurer'] ?? '') . ' ' . ($req['policy_number'] ?? '')),
], fn ($v) => $v !== null && $v !== '');
?>
<article class="card">
  <p class="text-xs font-semibold uppercase tracking-wide text-slate-500"><?= e(__('triage.shared_title')) ?> · <?= e(Fmt::date($req['created_at'])) ?></p>
  <h1 class="mt-1 text-xl font-bold"><?= e(trim($req['first_name'] . ' ' . $req['last_name'])) ?></h1>
  <p class="mt-1 font-medium text-primary"><?= e(__('triage.cause.' . $req['cause'])) ?></p>
  <?php if ($req['description']): ?><p class="mt-3 whitespace-pre-line text-slate-700"><?= e($req['description']) ?></p><?php endif; ?>
  <dl class="mt-4 divide-y divide-slate-100 text-sm">
    <?php foreach ($rows as $k => $v): ?>
      <div class="flex justify-between gap-4 py-2"><dt class="text-slate-500"><?= e(__($k)) ?></dt><dd class="text-right font-medium"><?= e($v) ?></dd></div>
    <?php endforeach; ?>
  </dl>
  <?php if ($photos): ?>
    <h2 class="mt-5 font-semibold"><?= e(__('triage.photos')) ?></h2>
    <div class="mt-2 grid grid-cols-3 gap-2">
      <?php foreach ($photos as $p): ?><a href="<?= e($base . $p['uuid']) ?>" target="_blank" rel="noopener"><img src="<?= e($base . $p['uuid']) ?>?t=1" alt="" class="aspect-square w-full rounded-xl object-cover"></a><?php endforeach; ?>
    </div>
  <?php endif; ?>
  <?php if ($req['receipt_file_uuid']): ?>
    <a href="<?= e($base . $req['receipt_file_uuid']) ?>" target="_blank" rel="noopener" class="btn-secondary mt-5 w-full">🧾 <?= e(__('item.view_receipt')) ?></a>
  <?php endif; ?>
  <p class="mt-5 text-xs text-slate-400"><?= e(__('triage.shared_expiry')) ?></p>
</article>
