<?php
/** @var array $rows @var ?string $status */
use App\Core\I18n\Fmt;
use App\Modules\Triage\Services\TriageService;

$this->layout('broker', ['title' => __('broker.nav.requests')]);
$cls = ['new' => 'bg-red-100 text-red-800', 'in_progress' => 'bg-amber-100 text-amber-800', 'claim_opened' => 'bg-sky-100 text-sky-800',
        'closed' => 'bg-emerald-100 text-emerald-800', 'rejected' => 'bg-slate-200 text-slate-600'];
?>
<h1 class="text-2xl font-bold"><?= e(__('broker.nav.requests')) ?></h1>
<nav class="mt-4 flex flex-wrap gap-2 text-sm">
  <a href="/gestion/solicitudes" class="rounded-full px-3 py-1 <?= $status === null ? 'bg-primary text-white' : 'bg-white ring-1 ring-slate-200' ?>"><?= e(__('triage.filter_open')) ?></a>
  <?php foreach (TriageService::STATUSES as $s): ?>
    <a href="/gestion/solicitudes?estado=<?= $s ?>" class="rounded-full px-3 py-1 <?= $status === $s ? 'bg-primary text-white' : 'bg-white ring-1 ring-slate-200' ?>"><?= e(__('triage.status.' . $s)) ?></a>
  <?php endforeach; ?>
</nav>
<section class="card mt-5 overflow-hidden p-0">
  <?php if (!$rows): ?>
    <p class="p-6 text-slate-500"><?= e(__('triage.none')) ?></p>
  <?php else: ?>
  <div class="overflow-x-auto">
    <table class="w-full text-left text-sm">
      <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
        <tr><th class="px-5 py-2 font-medium"><?= e(__('broker.col.name')) ?></th><th class="px-3 py-2 font-medium"><?= e(__('item.name')) ?></th>
            <th class="px-3 py-2 font-medium"><?= e(__('triage.col.cause')) ?></th><th class="px-3 py-2 font-medium"><?= e(__('broker.col.status')) ?></th>
            <th class="px-3 py-2 font-medium"><?= e(__('triage.col.date')) ?></th></tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
      <?php foreach ($rows as $row): ?>
        <tr class="hover:bg-slate-50">
          <td class="px-5 py-3"><a class="font-medium text-primary" href="/gestion/solicitudes/<?= e($row['uuid']) ?>"><?= e(trim($row['first_name'] . ' ' . $row['last_name'])) ?></a></td>
          <td class="px-3 py-3"><?= e($row['item_name'] ?? '—') ?></td>
          <td class="px-3 py-3"><?= e(__('triage.cause.' . $row['cause'])) ?></td>
          <td class="px-3 py-3"><span class="rounded-full px-2 py-0.5 text-xs font-medium <?= $cls[$row['status']] ?>"><?= e(__('triage.status.' . $row['status'])) ?></span></td>
          <td class="px-3 py-3 tabular-nums text-slate-600"><?= e(Fmt::date($row['created_at'])) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>
