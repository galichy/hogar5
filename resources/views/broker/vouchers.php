<?php
/** @var array $vouchers @var array $expiring @var array $counts @var ?string $status @var string $q @var string $defaultSponsor */
use App\Core\I18n\Fmt;
use App\Modules\Vouchers\VoucherService;

$this->layout('broker', ['title' => __('voucher.nav')]);
$today = date('Y-m-d');
$badge = ['active' => 'bg-blue-100 text-blue-800', 'redeemed' => 'bg-emerald-100 text-emerald-800', 'revoked' => 'bg-slate-100 text-slate-600'];
?>
<h1 class="text-2xl font-bold"><?= e(__('voucher.nav')) ?></h1>
<p class="mt-1 text-sm text-slate-600"><?= e(__('voucher.broker_intro', ['price' => money(VoucherService::retailYearCents())])) ?></p>

<section class="mt-5 grid gap-4 sm:grid-cols-3">
  <?php foreach (['active', 'redeemed', 'revoked'] as $s): ?>
    <a href="/gestion/bonos?estado=<?= $s ?>" class="card block <?= $status === $s ? 'ring-2 ring-primary' : '' ?>">
      <p class="text-sm text-slate-500"><?= e(__('voucher.status.' . $s)) ?></p>
      <p class="mt-1 text-2xl font-bold"><?= (int) ($counts[$s] ?? 0) ?></p>
    </a>
  <?php endforeach; ?>
</section>

<div class="mt-5 grid gap-5 lg:grid-cols-3">
  <div class="space-y-5 lg:col-span-2">
    <?php if ($expiring): ?>
      <section class="card">
        <h2 class="font-semibold">⏳ <?= e(__('voucher.expiring_title')) ?></h2>
        <ul class="mt-3 divide-y divide-slate-100">
          <?php foreach ($expiring as $c): ?>
            <li class="flex flex-wrap items-center justify-between gap-3 py-2.5 text-sm">
              <span><a class="font-medium text-primary hover:underline" href="/gestion/clientes/<?= (int) $c['id'] ?>"><?= e(trim($c['first_name'] . ' ' . $c['last_name'])) ?></a>
                <span class="block text-xs <?= $c['ends_on'] < $today ? 'text-red-700' : 'text-amber-700' ?>"><?= e(__($c['ends_on'] < $today ? 'voucher.ended_on' : 'voucher.ends_on', ['date' => Fmt::date($c['ends_on'])])) ?></span></span>
              <form method="post" action="/gestion/clientes/<?= (int) $c['id'] ?>/renovar">
                <?= csrf_field() ?><input type="hidden" name="back" value="bonos">
                <button class="btn-primary px-3 py-1.5 text-xs">↻ <?= e(__('voucher.renew12')) ?></button>
              </form>
            </li>
          <?php endforeach; ?>
        </ul>
      </section>
    <?php endif; ?>

    <section class="card overflow-hidden p-0">
      <form method="get" class="flex flex-wrap gap-2 border-b border-slate-100 p-4">
        <?php if ($status): ?><input type="hidden" name="estado" value="<?= e($status) ?>"><?php endif; ?>
        <input class="input min-w-0 flex-1" name="q" value="<?= e($q) ?>" placeholder="<?= e(__('voucher.search')) ?>">
        <button class="btn-secondary px-4"><?= e(__('triage.search')) ?></button>
        <?php if ($status || $q !== ''): ?><a href="/gestion/bonos" class="self-center text-sm text-slate-500 underline"><?= e(__('voucher.clear')) ?></a><?php endif; ?>
      </form>
      <?php if (!$vouchers): ?>
        <p class="p-6 text-slate-500"><?= e(__('voucher.none')) ?></p>
      <?php else: ?>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
            <tr><th class="px-5 py-2 font-medium"><?= e(__('voucher.code')) ?></th><th class="px-3 py-2 font-medium"><?= e(__('voucher.col.for')) ?></th>
                <th class="px-3 py-2 font-medium"><?= e(__('voucher.col.status')) ?></th><th class="px-3 py-2 font-medium"><?= e(__('voucher.col.premium')) ?></th><th class="px-3 py-2"></th></tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
          <?php foreach ($vouchers as $v): ?>
            <tr>
              <td class="px-5 py-3"><span class="font-mono font-semibold tracking-wider"><?= e($v['code']) ?></span>
                <span class="block text-xs text-slate-500"><?= e($v['sponsor_name']) ?> · <?= e(__n('voucher.months', (int) $v['grants_months'], ['n' => (int) $v['grants_months']])) ?><?= $v['batch_label'] ? ' · ' . e($v['batch_label']) : '' ?></span></td>
              <td class="px-3 py-3">
                <?php if ($v['client_id']): ?>
                  <a class="font-medium text-primary hover:underline" href="/gestion/clientes/<?= (int) $v['client_id'] ?>"><?= e(trim($v['first_name'] . ' ' . $v['last_name'])) ?></a>
                  <span class="block text-xs text-slate-500"><?= e($v['email']) ?></span>
                <?php endif; ?>
                <?php if ($v['recipient_name']): ?><span class="block text-xs text-slate-500"><?= e($v['recipient_name']) ?></span><?php endif; ?>
              </td>
              <td class="px-3 py-3"><span class="rounded-full px-2 py-0.5 text-xs font-medium <?= $badge[$v['status']] ?>"><?= e(__('voucher.status.' . $v['status'])) ?></span>
                <span class="block text-xs text-slate-500"><?= e(Fmt::date($v['redeemed_at'] ?? $v['created_at'])) ?></span></td>
              <td class="px-3 py-3 text-xs"><?= $v['premium_until'] ? e(__('voucher.until', ['date' => Fmt::date($v['premium_until'])])) : '—' ?></td>
              <td class="px-3 py-3 text-right">
                <?php if ($v['status'] === 'active'): ?>
                  <div class="flex justify-end gap-2">
                    <a class="btn-secondary px-2.5 py-1 text-xs" href="/gestion/bonos/imprimir?ids=<?= (int) $v['id'] ?>"><?= e(__('voucher.share')) ?></a>
                    <form method="post" action="/gestion/bonos/<?= (int) $v['id'] ?>/revocar" data-confirm="<?= e(__('voucher.revoke_confirm')) ?>">
                      <?= csrf_field() ?><button class="px-1 text-xs text-slate-500 underline"><?= e(__('voucher.revoke')) ?></button>
                    </form>
                  </div>
                <?php elseif ($v['status'] === 'redeemed'): ?>
                  <form method="post" action="/gestion/clientes/<?= (int) $v['client_id'] ?>/renovar">
                    <?= csrf_field() ?><input type="hidden" name="back" value="bonos">
                    <button class="btn-secondary px-2.5 py-1 text-xs">↻ <?= e(__('voucher.renew12')) ?></button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </section>
  </div>

  <aside>
    <form method="post" action="/gestion/bonos" class="card space-y-4">
      <?= csrf_field() ?>
      <h2 class="font-semibold">🎁 <?= e(__('voucher.new')) ?></h2>
      <div><label class="label" for="vs"><?= e(__('voucher.sponsor')) ?></label><input class="input" id="vs" name="sponsor" maxlength="120" required value="<?= e($defaultSponsor) ?>">
        <p class="mt-1 text-xs text-slate-500"><?= e(__('voucher.sponsor_hint')) ?></p></div>
      <div><label class="label" for="vn"><?= e(__('voucher.recipients')) ?></label><textarea class="input" id="vn" name="recipients" rows="5" placeholder="<?= e(__('voucher.recipients_ph')) ?>"></textarea>
        <p class="mt-1 text-xs text-slate-500"><?= e(__('voucher.recipients_hint')) ?></p></div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="label" for="vq"><?= e(__('voucher.count')) ?></label><input class="input" id="vq" type="number" name="count" min="1" max="<?= VoucherService::MAX_BATCH ?>" value="1"></div>
        <div><label class="label" for="vm"><?= e(__('voucher.months_label')) ?></label><input class="input" id="vm" type="number" name="months" min="1" max="36" value="12"></div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="label" for="vb"><?= e(__('voucher.batch')) ?></label><input class="input" id="vb" name="batch" maxlength="120"></div>
        <div><label class="label" for="vd"><?= e(__('voucher.redeem_before_label')) ?></label><input class="input" id="vd" type="date" name="redeem_before" value="<?= date('Y-m-d', strtotime('+90 days')) ?>"></div>
      </div>
      <button class="btn-primary w-full"><?= e(__('voucher.generate')) ?></button>
    </form>
  </aside>
</div>
