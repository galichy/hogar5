<?php
/** @var array $rows @var array $stats */
$this->layout('broker', ['title' => __('broker.nav.underinsurance')]);
$handled = (int) ($stats['handled'] ?? 0);
$conv = (int) ($stats['converted'] ?? 0);
?>
<h1 class="text-2xl font-bold"><?= e(__('broker.nav.underinsurance')) ?></h1>
<p class="mt-1 text-sm text-slate-600"><?= e(__('broker.ui.intro')) ?></p>

<section class="mt-5 grid gap-4 sm:grid-cols-3">
  <div class="card"><p class="text-sm text-slate-500"><?= e(__('broker.ui.open')) ?></p><p class="mt-1 text-2xl font-bold"><?= count($rows) ?></p></div>
  <div class="card"><p class="text-sm text-slate-500"><?= e(__('broker.ui.conversion')) ?></p><p class="mt-1 text-2xl font-bold"><?= $handled ? (int) round($conv * 100 / $handled) . ' %' : '—' ?></p></div>
  <div class="card"><p class="text-sm text-slate-500"><?= e(__('broker.ui.premium')) ?></p><p class="mt-1 text-2xl font-bold"><?= e(money($stats['premium'] ?? 0, 'EUR', false)) ?></p></div>
</section>

<section class="card mt-5 overflow-hidden p-0">
  <?php if (!$rows): ?>
    <p class="p-6 text-slate-500"><?= e(__('broker.ui.none')) ?></p>
  <?php else: ?>
  <div class="overflow-x-auto">
    <table class="w-full text-left text-sm">
      <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
        <tr><th class="px-5 py-2 font-medium"><?= e(__('broker.col.name')) ?></th><th class="px-3 py-2 font-medium"><?= e(__('broker.ui.kind')) ?></th>
            <th class="px-3 py-2 text-right font-medium"><?= e(__('broker.col.insured')) ?></th><th class="px-3 py-2 text-right font-medium"><?= e(__('broker.col.inventory')) ?></th>
            <th class="px-3 py-2 text-right font-medium">%</th><th class="px-3 py-2 font-medium"></th></tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
      <?php foreach ($rows as $a): ?>
        <tr>
          <td class="px-5 py-3"><a class="font-medium text-primary hover:underline" href="/gestion/clientes/<?= (int) $a['client_id'] ?>"><?= e(trim($a['first_name'] . ' ' . $a['last_name'])) ?></a>
            <p class="text-xs text-slate-500"><?= e($a['policy_number'] ?? '') ?></p></td>
          <td class="px-3 py-3"><span class="rounded-full px-2 py-0.5 text-xs font-medium <?= $a['level'] === 'critical' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800' ?>"><?= e(__('broker.ui.kind.' . $a['kind'])) ?></span>
            <?php if ($a['status'] === 'contacted'): ?><p class="mt-1 text-xs text-slate-500"><?= e(__('broker.ui.contacted')) ?></p><?php endif; ?></td>
          <td class="px-3 py-3 text-right tabular-nums"><?= e(money($a['insured_cents'], 'EUR', false)) ?></td>
          <td class="px-3 py-3 text-right tabular-nums"><?= e(money($a['inventoried_cents'], 'EUR', false)) ?></td>
          <td class="px-3 py-3 text-right font-semibold tabular-nums"><?= (int) round((float) $a['ratio_pct']) ?> %</td>
          <td class="px-3 py-3">
            <form method="post" action="/gestion/infraseguro/<?= (int) $a['id'] ?>" class="flex flex-wrap items-center gap-1.5">
              <?= csrf_field() ?>
              <?php if ($a['status'] === 'open'): ?><button name="action" value="contacted" class="btn-secondary px-2.5 py-1 text-xs"><?= e(__('broker.ui.contacted')) ?></button><?php endif; ?>
              <input class="input w-24 px-2 py-1 text-xs" name="premium" inputmode="decimal" placeholder="<?= e(__('broker.ui.premium_ph')) ?>" aria-label="<?= e(__('broker.ui.premium_ph')) ?>">
              <button name="action" value="converted" class="btn-primary px-2.5 py-1 text-xs"><?= e(__('broker.ui.converted')) ?></button>
              <button name="action" value="dismissed" class="px-1 text-xs text-slate-500 underline"><?= e(__('broker.ui.dismissed')) ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>
