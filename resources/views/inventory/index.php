<?php
/** @var array $tree @var array $unassigned @var array $profile @var int $open */
use App\Modules\Items\Services\WarrantyService;

$this->layout('client', ['title' => __('nav.inventory')]);
$total = (int) ($profile['inventory_total_cents'] ?? 0);
$insured = $profile['contents_insured_cents'] ?? null;
$itemRow = static function (array $it): string {
    $w = WarrantyService::status($it['effective_warranty_until']);
    $dot = ['valid' => 'bg-emerald-500', 'expiring' => 'bg-amber-500', 'expired' => 'bg-slate-300', 'none' => 'bg-slate-200'][$w['state']];
    $img = $it['photo']
        ? '<img src="/f/' . e($it['photo']) . '?t=1" alt="" class="h-11 w-11 rounded-xl object-cover" loading="lazy">'
        : '<span class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-lg" aria-hidden="true">📦</span>';
    $muted = in_array($it['status'], ['disposed', 'stolen'], true) ? ' opacity-50' : '';
    return '<li><a href="/articulos/' . e($it['uuid']) . '" class="flex items-center gap-3 py-2.5' . $muted . '">' . $img
        . '<span class="min-w-0 flex-1"><span class="block truncate font-medium">' . e($it['name']) . ((int) $it['quantity'] > 1 ? ' ×' . (int) $it['quantity'] : '') . '</span>'
        . '<span class="flex items-center gap-1.5 text-xs text-slate-500"><span class="h-2 w-2 rounded-full ' . $dot . '"></span>' . e(__('item.warranty_short.' . $w['state'], ['days' => $w['days'] ?? 0])) . '</span></span>'
        . '<span class="text-sm font-semibold">' . e(money((int) $it['value_cents'] * (int) $it['quantity'], 'EUR', false)) . '</span></a></li>';
};
?>
<h1 class="mt-2 text-2xl font-bold"><?= e(__('nav.inventory')) ?></h1>

<section class="mt-4 rounded-3xl bg-primary p-6 text-white shadow-lg shadow-primary/20">
  <p class="text-sm text-white/80"><?= e(__('home.value_title')) ?></p>
  <p class="mt-1 text-4xl font-bold tracking-tight"><?= e(money($total, 'EUR', false)) ?></p>
  <?php if ($insured): ?>
    <p class="mt-2 text-sm text-white/80"><?= e(__('inventory.insured', ['amount' => money($insured, 'EUR', false)])) ?></p>
    <?php if ($total > (int) $insured): ?><p class="mt-3 rounded-xl bg-white/15 px-3 py-2 text-sm">⚠️ <?= e(__('inventory.over_insured')) ?> <a href="/ayuda" class="font-semibold underline"><?= e(__('inventory.talk_agent')) ?></a></p><?php endif; ?>
  <?php endif; ?>
</section>

<div class="mt-4 grid grid-cols-2 gap-3">
  <a href="/nuevo" class="btn-primary">📷 <?= e(__('home.add_ticket')) ?></a>
  <a href="/articulos/nuevo" class="btn-secondary">✍️ <?= e(__('inventory.add_item')) ?></a>
</div>

<?php foreach ($tree as $homeId => $h): ?>
  <details class="card mt-5" <?= ($open === $homeId || ($open === 0 && array_key_first($tree) === $homeId)) ? 'open' : '' ?>>
    <summary class="flex cursor-pointer list-none items-center justify-between">
      <span class="text-lg font-semibold">🏠 <?= e($h['home']['name']) ?></span>
      <span class="font-semibold text-primary"><?= e(money($h['total'], 'EUR', false)) ?></span>
    </summary>
    <?php foreach ($h['rooms'] as $rm): ?>
      <div class="mt-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-1">
          <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-500"><?= e($rm['room']['name']) ?></h3>
          <span class="text-sm text-slate-500"><?= $rm['items'] ? e(money($rm['total'], 'EUR', false)) : '' ?></span>
        </div>
        <?php if ($rm['items']): ?>
          <ul class="divide-y divide-slate-50"><?php foreach ($rm['items'] as $it) { echo $itemRow($it); } ?></ul>
        <?php else: ?>
          <a href="/articulos/nuevo?estancia=<?= (int) $rm['room']['id'] ?>" class="block py-2 text-sm text-primary">+ <?= e(__('inventory.add_here')) ?></a>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
    <?php if ($h['loose']): ?>
      <div class="mt-4"><h3 class="border-b border-slate-100 pb-1 text-sm font-semibold uppercase tracking-wide text-slate-500"><?= e(__('item.no_room')) ?></h3>
        <ul class="divide-y divide-slate-50"><?php foreach ($h['loose'] as $it) { echo $itemRow($it); } ?></ul></div>
    <?php endif; ?>
    <form method="post" action="/estancias" class="mt-4 flex gap-2">
      <?= csrf_field() ?>
      <input type="hidden" name="home_id" value="<?= (int) $homeId ?>">
      <label class="sr-only" for="room-<?= (int) $homeId ?>"><?= e(__('inventory.new_room')) ?></label>
      <input class="input flex-1" id="room-<?= (int) $homeId ?>" name="name" maxlength="80" required placeholder="<?= e(__('inventory.new_room')) ?>">
      <button class="btn-secondary px-4"><?= e(__('inventory.add')) ?></button>
    </form>
  </details>
<?php endforeach; ?>

<?php if ($unassigned['items']): ?>
  <section class="card mt-5">
    <div class="flex items-center justify-between"><h2 class="font-semibold"><?= e(__('inventory.unassigned')) ?></h2><span class="font-semibold text-primary"><?= e(money($unassigned['total'], 'EUR', false)) ?></span></div>
    <ul class="mt-2 divide-y divide-slate-50"><?php foreach ($unassigned['items'] as $it) { echo $itemRow($it); } ?></ul>
  </section>
<?php endif; ?>

<?php if (((int) ($profile['inventory_items_count'] ?? 0)) > 0): ?>
  <a href="/inventario/informe.pdf" class="card mt-5 flex items-center gap-3">
    <span class="text-2xl" aria-hidden="true">📄</span>
    <span><span class="block font-semibold text-primary"><?= e(__('report.download')) ?></span><span class="block text-sm text-slate-600"><?= e(__('report.download_hint')) ?></span></span>
  </a>
<?php endif; ?>

<details class="mt-5 rounded-2xl border-2 border-dashed border-slate-300 bg-white p-5">
  <summary class="cursor-pointer font-semibold text-slate-700">+ <?= e(__('inventory.new_home')) ?></summary>
  <form method="post" action="/viviendas" class="mt-4 space-y-3">
    <?= csrf_field() ?>
    <div><label class="label" for="hname"><?= e(__('inventory.home_name')) ?></label><input class="input" id="hname" name="name" maxlength="80" required></div>
    <div>
      <label class="label" for="htype"><?= e(__('inventory.home_type')) ?></label>
      <select class="input" id="htype" name="type">
        <?php foreach (['secondary', 'rental', 'other', 'primary'] as $ty): ?><option value="<?= $ty ?>"><?= e(__('inventory.home_type.' . $ty)) ?></option><?php endforeach; ?>
      </select>
    </div>
    <button class="btn-primary w-full"><?= e(__('inventory.add')) ?></button>
  </form>
</details>
