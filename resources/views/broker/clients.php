<?php
/** @var array $rows @var string $q */
$this->layout('broker', ['title' => __('broker.nav.clients')]);
$alertCls = ['critical' => 'bg-red-100 text-red-800', 'warning' => 'bg-amber-100 text-amber-800'];
?>
<div class="flex flex-wrap items-end justify-between gap-3">
  <h1 class="text-2xl font-bold"><?= e(__('broker.nav.clients')) ?></h1>
  <form method="get" class="flex gap-2">
    <label class="sr-only" for="q"><?= e(__('triage.search')) ?></label>
    <input class="input w-64" id="q" type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(__('broker.search_ph')) ?>">
    <button class="btn-secondary px-4"><?= e(__('triage.search')) ?></button>
  </form>
</div>
<section class="card mt-5 overflow-hidden p-0">
  <?php if (!$rows): ?>
    <p class="p-6 text-slate-500"><?= e(__($q !== '' ? 'broker.no_results' : 'broker.no_clients')) ?></p>
  <?php else: ?>
  <div class="overflow-x-auto">
    <table class="w-full text-left text-sm">
      <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
        <tr><th class="px-5 py-2 font-medium"><?= e(__('broker.col.name')) ?></th><th class="px-3 py-2 font-medium"><?= e(__('triage.policy')) ?></th>
            <th class="px-3 py-2 text-right font-medium"><?= e(__('broker.col.inventory')) ?></th><th class="px-3 py-2 text-right font-medium"><?= e(__('broker.col.insured')) ?></th>
            <th class="px-3 py-2 font-medium"></th></tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
      <?php foreach ($rows as $c): ?>
        <tr class="hover:bg-slate-50">
          <td class="px-5 py-3"><a class="font-medium text-primary hover:underline" href="/gestion/clientes/<?= (int) $c['id'] ?>"><?= e(trim($c['first_name'] . ' ' . $c['last_name'])) ?></a><p class="text-xs text-slate-500"><?= e($c['email']) ?></p></td>
          <td class="px-3 py-3 text-slate-600"><?= e($c['policy_number'] ?? '—') ?></td>
          <td class="px-3 py-3 text-right tabular-nums"><?= e(money($c['inventory_total_cents'], 'EUR', false)) ?><p class="text-xs text-slate-500"><?= e(__n('home.items', (int) $c['inventory_items_count'], ['n' => (int) $c['inventory_items_count']])) ?></p></td>
          <td class="px-3 py-3 text-right tabular-nums"><?= e($c['contents_insured_cents'] ? money($c['contents_insured_cents'], 'EUR', false) : '—') ?></td>
          <td class="px-3 py-3"><?php if ($c['alert_level']): ?><span class="rounded-full px-2 py-0.5 text-xs font-medium <?= $alertCls[$c['alert_level']] ?>"><?= e(__('broker.alert.' . $c['alert_level'])) ?></span><?php endif; ?>
            <?php if (!(int) $c['share_inventory_with_broker']): ?><span class="ml-1 text-xs text-slate-400" title="<?= e(__('broker.not_shared')) ?>">🔒</span><?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>
