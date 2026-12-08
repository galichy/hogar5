<?php
/** @var array $profile @var int $homes @var array $expiring @var array $maintenance @var array $premium @var array $agent */
use App\Core\I18n\Fmt;

$this->layout('client', ['title' => __('nav.home')]);
$u = auth_user();
$items = (int) ($profile['inventory_items_count'] ?? 0);
$waText = __('home.whatsapp_hello', ['agent' => $agent['name'], 'name' => $u['first_name'], 'brand' => tenant()->displayName]);
$wa = whatsapp_url($agent['whatsapp'], $waText);
?>
<h1 class="mt-2 text-2xl font-bold"><?= e(__('home.hello', ['name' => $u['first_name']])) ?></h1>

<section class="mt-5 rounded-3xl bg-primary p-6 text-white shadow-lg shadow-primary/20">
  <p class="text-sm text-white/80"><?= e(__('home.value_title')) ?></p>
  <p class="mt-1 text-4xl font-bold tracking-tight" data-inventory-total><?= e(money($profile['inventory_total_cents'] ?? 0, 'EUR', false)) ?></p>
  <p class="mt-2 text-sm text-white/80"><?= e(__n('home.items', $items, ['n' => Fmt::number($items)])) ?> · <?= e(__n('home.homes', $homes, ['n' => Fmt::number($homes)])) ?></p>
</section>

<?= $this->partial('premium_badge', ['premium' => $premium]) ?>

<?php if ($items === 0): ?>
  <section class="card mt-5">
    <h2 class="font-semibold"><?= e(__('home.empty_title')) ?></h2>
    <p class="mt-1 text-sm text-slate-600"><?= e(__('home.empty_text')) ?></p>
    <a href="/nuevo" class="btn-primary mt-4 w-full">📷 <?= e(__('home.add_ticket')) ?></a>
  </section>
<?php endif; ?>

<?php if ($expiring): ?>
  <section class="card mt-5">
    <h2 class="font-semibold">⚠️ <?= e(__('home.expiring')) ?></h2>
    <ul class="mt-3 divide-y divide-slate-100">
      <?php foreach ($expiring as $it): ?>
        <li class="flex justify-between py-2 text-sm"><span><?= e($it['name']) ?></span><span class="font-medium text-amber-700"><?= e(__n('home.days_left', (int) $it['days_left'], ['days' => (int) $it['days_left']])) ?></span></li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endif; ?>

<?php if ($maintenance): ?>
  <section class="card mt-5">
    <div class="flex items-center justify-between gap-3">
      <h2 class="font-semibold">🧰 <?= e(__('maint.upcoming')) ?></h2>
      <a href="/mantenimiento" class="text-sm font-medium text-primary"><?= e(__('maint.see_all')) ?></a>
    </div>
    <ul class="mt-3 divide-y divide-slate-100">
      <?php foreach (array_slice($maintenance, 0, 4) as $m):
          $d = (int) $m['days_left']; ?>
        <li class="flex justify-between gap-3 py-2 text-sm"><span><?= e($m['title']) ?></span><span class="font-medium <?= $d < 0 ? 'text-red-700' : 'text-amber-700' ?>"><?= e($d < 0 ? __n('maint.overdue', -$d, ['days' => -$d]) : ($d === 0 ? __('maint.today') : Fmt::date($m['next_due_on']))) ?></span></li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endif; ?>

<a href="/averia" class="mt-5 flex items-center gap-4 rounded-2xl border-2 border-dashed border-primary/30 bg-white p-5">
  <span class="text-3xl" aria-hidden="true">🛠️</span>
  <span><span class="block font-semibold"><?= e(__('home.broken_title')) ?></span><span class="block text-sm text-slate-600"><?= e(__('home.broken_text')) ?></span></span>
</a>

<section class="card mt-5">
  <p class="text-xs font-semibold uppercase tracking-wide text-slate-500"><?= e(__('home.your_agent')) ?></p>
  <div class="mt-2 flex items-center justify-between gap-3">
    <p class="font-semibold"><?= e($agent['name']) ?></p>
    <div class="flex gap-2">
      <?php if ($agent['phone']): ?><a href="tel:<?= e($agent['phone']) ?>" class="btn-secondary px-3 py-2 text-sm"><?= e(__('home.call')) ?></a><?php endif; ?>
      <?php if ($wa): ?><a href="<?= e($wa) ?>" target="_blank" rel="noopener" class="btn-whatsapp px-3 py-2 text-sm"><?= e(__('home.whatsapp')) ?></a><?php endif; ?>
    </div>
  </div>
</section>

<section class="card mt-5 hidden" data-install-card>
  <h2 class="font-semibold">📲 <?= e(__('home.install.title')) ?></h2>
  <p class="mt-1 text-sm text-slate-600"><?= e(__('home.install.text')) ?></p>
  <button type="button" class="btn-primary mt-4 hidden w-full" data-install-button><?= e(__('home.install.button')) ?></button>
  <p class="mt-3 hidden text-sm text-slate-600" data-install-ios><?= e(__('home.install.ios')) ?></p>
</section>
