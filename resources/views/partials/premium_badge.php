<?php
/** Estado Premium del cliente. @var array $premium (VoucherService::status) */
use App\Core\I18n\Fmt;
use App\Modules\Vouchers\VoucherService;

if (($premium['state'] ?? 'none') === 'none') {
    return;
}
$active = $premium['state'] === 'active';
$product = (string) env('PRODUCT_NAME', 'Hogar5');
?>
<section class="mt-5 flex items-start gap-3 rounded-2xl p-4 ring-1 <?= $active ? 'bg-amber-50 ring-amber-200' : 'bg-slate-100 ring-slate-200' ?>">
  <span class="text-2xl" aria-hidden="true"><?= $active ? '⭐' : '⌛' ?></span>
  <div class="min-w-0 text-sm">
    <p class="font-semibold"><?= e(__('premium.plan', ['product' => $product])) ?>
      <?php if ($premium['sponsor']): ?><span class="font-normal text-slate-600">· <?= e(__('premium.gift_of', ['sponsor' => $premium['sponsor']])) ?></span><?php endif; ?></p>
    <?php if ($active): ?>
      <p class="mt-0.5 text-slate-600"><?= e(__('premium.active_until', ['date' => Fmt::date($premium['ends_on'])])) ?> · <?= e(__('premium.value', ['price' => money(VoucherService::retailYearCents())])) ?></p>
    <?php else: ?>
      <p class="mt-0.5 text-slate-600"><?= e(__('premium.expired', ['date' => Fmt::date($premium['ends_on'])])) ?></p>
    <?php endif; ?>
  </div>
</section>
