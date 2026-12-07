<?php
/** @var array $kpi @var array $clients @var array $codes @var bool $isAgent @var array $requests */
use App\Core\I18n\Fmt;
use App\Core\I18n\Translator;

$this->layout('broker', ['title' => __('broker.title')]);
$cards = [
    ['broker.clients', Fmt::number((int) ($kpi['total'] ?? 0))],
    ['broker.new_month', '+' . Fmt::number((int) ($kpi['new_month'] ?? 0))],
    ['broker.pending', Fmt::number((int) ($kpi['pending'] ?? 0))],
    ['broker.inventory', money($kpi['inventory'] ?? 0, 'EUR', false)],
    ['broker.underinsured', Fmt::number((int) ($kpi['underinsured'] ?? 0)), '/gestion/infraseguro'],
];
$statusCls = ['active' => 'bg-emerald-100 text-emerald-800', 'pending' => 'bg-amber-100 text-amber-800', 'disabled' => 'bg-slate-200 text-slate-600'];
?>
<div class="flex flex-wrap items-end justify-between gap-2">
  <h1 class="text-2xl font-bold"><?= e(__('broker.title')) ?></h1>
  <?php if ($isAgent): ?><p class="text-sm text-slate-500"><?= e(__('broker.agent_scope')) ?></p><?php endif; ?>
</div>

<section class="mt-6 grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-5" aria-label="KPI">
  <?php foreach ($cards as $card): [$label, $value] = $card; $href = $card[2] ?? null; ?>
    <<?= $href ? 'a href="' . $href . '"' : 'div' ?> class="card block<?= $href ? ' hover:ring-primary' : '' ?>">
      <p class="text-sm text-slate-500"><?= e(__($label)) ?></p>
      <p class="mt-1 text-2xl font-bold tabular-nums<?= $href && $value !== '0' ? ' text-amber-600' : '' ?>"><?= e($value) ?></p>
    </<?= $href ? 'a' : 'div' ?>>
  <?php endforeach; ?>
</section>

<?php if ($requests): ?>
<section class="card mt-8">
  <div class="flex items-center justify-between"><h2 class="text-lg font-semibold"><?= e(__('broker.open_requests')) ?></h2><a class="text-sm text-primary" href="/gestion/solicitudes"><?= e(__('broker.see_all')) ?> →</a></div>
  <ul class="mt-3 divide-y divide-slate-100">
    <?php foreach ($requests as $q): ?>
      <li><a href="/gestion/solicitudes/<?= e($q['uuid']) ?>" class="flex flex-wrap items-center justify-between gap-2 py-2.5 text-sm hover:text-primary">
        <span><span class="mr-1 inline-block h-2 w-2 rounded-full <?= $q['status'] === 'new' ? 'bg-red-500' : 'bg-amber-500' ?>"></span><strong><?= e(trim($q['first_name'] . ' ' . $q['last_name'])) ?></strong> · <?= e($q['item_name'] ?? __('triage.no_item')) ?> · <?= e(__('triage.cause.' . $q['cause'])) ?></span>
        <span class="text-slate-500"><?= e(Fmt::date($q['created_at'])) ?></span>
      </a></li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<section class="card mt-8 overflow-hidden p-0">
  <h2 class="px-5 pt-5 text-lg font-semibold"><?= e(__('broker.recent')) ?></h2>
  <?php if (!$clients): ?>
    <p class="px-5 pb-6 pt-2 text-slate-500"><?= e(__('broker.no_clients')) ?></p>
  <?php else: ?>
  <div class="mt-3 overflow-x-auto">
    <table class="w-full text-left text-sm">
      <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
        <tr>
          <th class="px-5 py-2 font-medium"><?= e(__('broker.col.name')) ?></th>
          <th class="px-3 py-2 font-medium"><?= e(__('broker.col.status')) ?></th>
          <th class="px-3 py-2 font-medium"><?= e(__('broker.col.since')) ?></th>
          <th class="px-3 py-2 text-right font-medium"><?= e(__('broker.col.inventory')) ?></th>
          <th class="hidden px-3 py-2 font-medium md:table-cell"><?= e(__('broker.col.source')) ?></th>
          <th class="hidden px-3 py-2 font-medium md:table-cell"><?= e(__('broker.col.lang')) ?></th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
      <?php foreach ($clients as $c): ?>
        <tr>
          <td class="px-5 py-3"><a class="font-medium text-primary hover:underline" href="/gestion/clientes/<?= (int) $c['id'] ?>"><?= e(trim($c['first_name'] . ' ' . $c['last_name'])) ?></a><p class="text-xs text-slate-500"><?= e($c['email']) ?></p></td>
          <td class="px-3 py-3"><span class="rounded-full px-2 py-0.5 text-xs font-medium <?= $statusCls[$c['status']] ?? '' ?>"><?= e(__('broker.status.' . $c['status'])) ?></span></td>
          <td class="px-3 py-3 tabular-nums text-slate-600"><?= e(Fmt::date($c['created_at'])) ?></td>
          <td class="px-3 py-3 text-right tabular-nums"><?= e(money($c['inventory_total_cents'], 'EUR', false)) ?></td>
          <td class="hidden px-3 py-3 text-slate-600 md:table-cell"><?= e($c['code_label'] ?? '—') ?></td>
          <td class="hidden px-3 py-3 text-slate-600 md:table-cell"><?= e(Translator::LOCALES[$c['locale'] ?? '']['0'] ?? '—') ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>

<section id="captacion" class="mt-8 scroll-mt-6">
  <h2 class="text-lg font-semibold"><?= e(__('broker.capture')) ?></h2>
  <p class="mt-1 text-sm text-slate-600"><?= e(__('broker.capture_intro')) ?></p>

  <div class="mt-4 grid gap-4 lg:grid-cols-2">
    <?php foreach ($codes as $c): ?>
      <article class="card flex gap-4 <?= $c['is_active'] ? '' : 'opacity-60' ?>">
        <img src="<?= e($c['qr']) ?>" alt="QR <?= e($c['code']) ?>" width="112" height="112" class="h-28 w-28 shrink-0 rounded-lg ring-1 ring-slate-200">
        <div class="min-w-0 flex-1">
          <p class="font-mono text-sm font-semibold"><?= e($c['code']) ?> <?php if (!$c['is_active']): ?><span class="ml-1 rounded bg-slate-200 px-1.5 text-xs font-sans font-normal"><?= e(__('broker.inactive')) ?></span><?php endif; ?></p>
          <p class="truncate text-sm text-slate-600"><?= e($c['label'] ?? '') ?><?= $c['agent_name'] ? ' · ' . e($c['agent_name']) : '' ?></p>
          <p class="mt-1 text-xs text-slate-500"><?= e(Fmt::number((int) $c['visits_count'])) ?> <?= e(__('broker.visits')) ?> · <?= e(Fmt::number((int) $c['uses_count'])) ?> <?= e(__('broker.signups')) ?></p>
          <input readonly value="<?= e($c['url']) ?>" class="input mt-2 py-1.5 text-xs" aria-label="URL" data-select-on-focus>
          <div class="mt-2 flex flex-wrap gap-2">
            <button type="button" class="btn-secondary px-3 py-1.5 text-xs" data-copy="<?= e($c['url']) ?>" data-copied-label="<?= e(__('broker.copied')) ?>"><?= e(__('broker.copy')) ?></button>
            <a href="/gestion/codigos/<?= (int) $c['id'] ?>/qr.svg" class="btn-secondary px-3 py-1.5 text-xs"><?= e(__('broker.download_qr')) ?></a>
            <form method="post" action="/gestion/codigos/<?= (int) $c['id'] ?>/estado"><?= csrf_field() ?>
              <button class="px-2 py-1.5 text-xs text-slate-500 hover:text-slate-800"><?= e(__($c['is_active'] ? 'broker.deactivate' : 'broker.activate')) ?></button>
            </form>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>

  <form method="post" action="/gestion/codigos" class="card mt-4 grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
    <?= csrf_field() ?>
    <div><label for="label" class="label"><?= e(__('broker.code_label')) ?></label><input id="label" name="label" maxlength="120" class="input"></div>
    <div><label for="code" class="label"><?= e(__('broker.code_custom')) ?></label><input id="code" name="code" maxlength="40" pattern="[A-Za-z0-9-]{4,40}" class="input uppercase"></div>
    <button class="btn-primary"><?= e(__('broker.code_create')) ?></button>
  </form>
</section>
