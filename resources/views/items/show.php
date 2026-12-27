<?php
/** @var array $item @var ?array $category @var ?array $room @var array $photos @var ?array $receipt @var array $tasks @var array $docs */
use App\Core\I18n\Fmt;
use App\Modules\Items\Services\Catalog;
use App\Modules\Items\Services\WarrantyService;

$this->layout('client', ['title' => $item['name']]);
$w = WarrantyService::status($item['effective_warranty_until']);
$badge = [
    'valid'    => ['bg-emerald-50 text-emerald-800 ring-emerald-200', '✅'],
    'expiring' => ['bg-amber-50 text-amber-800 ring-amber-200', '⚠️'],
    'expired'  => ['bg-slate-100 text-slate-600 ring-slate-200', '⌛'],
    'none'     => ['bg-slate-100 text-slate-600 ring-slate-200', 'ℹ️'],
][$w['state']];
$rows = array_filter([
    'item.category'      => $category ? Catalog::label($category) : null,
    'item.room'          => $room ? $room['home_name'] . ' · ' . $room['name'] : null,
    'item.brand'         => $item['brand'],
    'item.model'         => $item['model'],
    'item.serial'        => $item['serial_number'],
    'item.purchase_date' => $item['purchase_date'] ? Fmt::date($item['purchase_date']) : null,
    'item.merchant'      => $item['merchant_name'],
    'item.unit_price'    => $item['purchase_price_cents'] !== null ? money($item['purchase_price_cents']) : null,
    'item.quantity'      => (int) $item['quantity'] > 1 ? (string) $item['quantity'] : null,
    'item.condition'     => __('item.condition.' . $item['condition_at_purchase']),
    'item.extended_provider' => $item['extended_warranty_provider'],
], fn ($v) => $v !== null && $v !== '');
?>
<a href="/inventario" class="mt-2 inline-block text-sm text-slate-500">← <?= e(__('nav.inventory')) ?></a>

<?php if ($photos): ?>
  <div class="mt-3 flex snap-x gap-3 overflow-x-auto">
    <?php foreach ($photos as $p): ?>
      <a href="/f/<?= e($p['uuid']) ?>" target="_blank" rel="noopener" class="shrink-0 snap-start"><img src="/f/<?= e($p['uuid']) ?>?t=1" alt="" class="h-40 w-40 rounded-2xl object-cover"></a>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<h1 class="mt-4 text-2xl font-bold"><?= e($item['name']) ?></h1>
<?php if ($item['status'] !== 'active'): ?><p class="mt-1 text-sm font-medium text-slate-500"><?= e(__('item.status.' . $item['status'])) ?></p><?php endif; ?>
<p class="mt-2 text-3xl font-bold text-primary"><?= e(money((int) $item['value_cents'] * (int) $item['quantity'])) ?></p>

<section class="mt-4 rounded-2xl p-4 ring-1 <?= $badge[0] ?>">
  <p class="font-semibold"><?= $badge[1] ?> <?= e(__('item.warranty.' . $w['state'], ['days' => $w['days'] ?? 0, 'date' => $item['effective_warranty_until'] ? Fmt::date($item['effective_warranty_until']) : ''])) ?></p>
  <?php if ($w['state'] === 'expiring' || $w['state'] === 'valid'): ?>
    <p class="mt-1 text-sm"><?= e(__('item.warranty_until', ['date' => Fmt::date($item['effective_warranty_until'])])) ?></p>
  <?php endif; ?>
</section>

<?php if (in_array($item['status'], ['active', 'broken'], true)): ?>
  <a href="/averia?articulo=<?= e($item['uuid']) ?>" class="mt-4 flex items-center gap-3 rounded-2xl border-2 border-dashed border-primary/30 bg-white p-4">
    <span class="text-2xl" aria-hidden="true">🛠️</span>
    <span class="text-sm"><span class="block font-semibold"><?= e(__('home.broken_title')) ?></span><?= e(__('item.broken_hint')) ?></span>
  </a>
<?php endif; ?>

<section class="card mt-4">
  <dl class="divide-y divide-slate-100 text-sm">
    <?php foreach ($rows as $k => $v): ?>
      <div class="flex justify-between gap-4 py-2"><dt class="text-slate-500"><?= e(__($k)) ?></dt><dd class="text-right font-medium"><?= e($v) ?></dd></div>
    <?php endforeach; ?>
  </dl>
  <?php if ($item['manufacturer_support_phone'] || $item['manufacturer_support_url']): ?>
    <div class="mt-3 flex gap-2">
      <?php if ($item['manufacturer_support_phone']): ?><a class="btn-secondary flex-1 px-3 py-2 text-sm" href="tel:<?= e($item['manufacturer_support_phone']) ?>">📞 <?= e(__('item.support_phone')) ?></a><?php endif; ?>
      <?php if ($item['manufacturer_support_url']): ?><a class="btn-secondary flex-1 px-3 py-2 text-sm" href="<?= e($item['manufacturer_support_url']) ?>" target="_blank" rel="noopener nofollow">🌐 <?= e(__('item.support_url')) ?></a><?php endif; ?>
    </div>
  <?php endif; ?>
  <?php if ($item['notes']): ?><p class="mt-3 whitespace-pre-line text-sm text-slate-700"><?= e($item['notes']) ?></p><?php endif; ?>
</section>

<?php if (in_array($item['status'], ['active', 'broken', 'repaired'], true)): ?>
  <section class="card mt-4">
    <div class="flex items-center justify-between gap-3">
      <h2 class="font-semibold">🧰 <?= e(__('maint.title')) ?></h2>
      <a class="text-sm font-medium text-primary" href="/mantenimiento?articulo=<?= e($item['uuid']) ?>#nueva">+ <?= e(__('maint.add_short')) ?></a>
    </div>
    <?php if ($tasks): ?>
      <ul class="mt-2 divide-y divide-slate-100 text-sm">
        <?php foreach ($tasks as $t): ?>
          <li class="flex justify-between gap-3 py-2"><span><?= e($t['title']) ?></span><span class="<?= (int) $t['days_left'] < 0 ? 'text-red-700' : 'text-slate-500' ?>"><?= e(Fmt::date($t['next_due_on'])) ?></span></li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <p class="mt-1 text-sm text-slate-500"><?= e(__('maint.item_empty')) ?></p>
    <?php endif; ?>
  </section>
<?php endif; ?>

<?php if ($receipt): ?>
  <a href="/f/<?= e($receipt['uuid']) ?>" target="_blank" rel="noopener" class="card mt-4 flex items-center gap-3">
    <span class="text-2xl" aria-hidden="true">🧾</span><span class="font-medium text-primary"><?= e(__('item.view_receipt')) ?></span>
  </a>
<?php endif; ?>

<?php foreach ($docs as $d): ?>
  <a href="/f/<?= e($d['uuid']) ?>" target="_blank" rel="noopener" class="card mt-4 flex items-center gap-3">
    <span class="text-2xl" aria-hidden="true">📄</span><span class="min-w-0 break-words font-medium text-primary"><?= e($d['title']) ?></span>
  </a>
<?php endforeach; ?>

<form method="post" action="/articulos/<?= e($item['uuid']) ?>/foto" enctype="multipart/form-data" class="card mt-4" data-upload-form>
  <?= csrf_field() ?>
  <label class="flex cursor-pointer items-center gap-3">
    <span class="text-2xl" aria-hidden="true">📎</span><span class="font-medium text-primary"><?= e(__('item.add_photo')) ?></span>
    <input type="file" name="photo" accept="image/*,application/pdf" class="sr-only" data-compress data-autosubmit>
  </label>
  <p class="mt-2 hidden text-sm text-slate-600" data-upload-status role="status"><?= e(__('receipt.uploading')) ?></p>
</form>

<div class="mt-5 flex gap-3">
  <a href="/articulos/<?= e($item['uuid']) ?>/editar" class="btn-secondary flex-1"><?= e(__('item.edit')) ?></a>
  <form method="post" action="/articulos/<?= e($item['uuid']) ?>/borrar" class="flex-1" data-confirm="<?= e(__('item.delete_confirm')) ?>">
    <?= csrf_field() ?>
    <button class="w-full rounded-xl px-4 py-3 text-sm font-semibold text-red-700 ring-1 ring-red-200 hover:bg-red-50"><?= e(__('item.delete')) ?></button>
  </form>
</div>
