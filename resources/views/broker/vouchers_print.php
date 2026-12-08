<?php
/** @var array $vouchers @var string $base */
use App\Core\I18n\Fmt;
use App\Core\Qr;
use App\Modules\Vouchers\VoucherService;

$this->layout('base', ['title' => __('voucher.print_title')]);
$t = tenant();
$product = (string) env('PRODUCT_NAME', 'Hogar5');
?>
<div class="mx-auto max-w-4xl p-5 print:p-0">
  <div class="mb-5 flex flex-wrap items-center justify-between gap-3 print:hidden">
    <a href="/gestion/bonos" class="text-sm text-primary">← <?= e(__('voucher.nav')) ?></a>
    <button type="button" class="btn-primary px-4 py-2" data-print><?= e(__('voucher.print')) ?></button>
  </div>
  <?= $this->partial('flash') ?>
  <?php if (!$vouchers): ?><p class="card text-slate-500"><?= e(__('voucher.none')) ?></p><?php endif; ?>

  <div class="grid gap-5 sm:grid-cols-2 print:grid-cols-2 print:gap-3">
    <?php foreach ($vouchers as $v):
        $url = $base . '/bono/' . $v['code'];
        $months = (int) $v['grants_months'];
        $value = money((int) round(VoucherService::retailYearCents() * $months / 12));
        $wa = 'https://wa.me/?text=' . rawurlencode(__('voucher.wa_text', ['sponsor' => $v['sponsor_name'], 'n' => $months, 'product' => $product, 'value' => $value, 'url' => $url])); ?>
      <article class="break-inside-avoid overflow-hidden rounded-2xl bg-white ring-1 ring-slate-300">
        <div class="bg-primary px-5 py-4 text-white">
          <p class="text-xs font-semibold uppercase tracking-wide text-white/80">🎁 <?= e(__('voucher.gift_from', ['sponsor' => $v['sponsor_name']])) ?></p>
          <p class="mt-1 text-xl font-bold leading-tight"><?= e(__n('voucher.headline', $months, ['n' => $months, 'product' => $product])) ?></p>
          <p class="mt-1 text-sm text-white/90"><?= e(__('voucher.value', ['price' => $value])) ?></p>
        </div>
        <div class="flex items-center gap-4 p-5">
          <div class="h-32 w-32 shrink-0 [&>svg]:h-full [&>svg]:w-full"><?= Qr::svg($url, 256, $t->primaryHex) ?></div>
          <div class="min-w-0 text-sm">
            <?php if ($v['recipient_name']): ?><p class="font-semibold"><?= e(__('voucher.for', ['name' => $v['recipient_name']])) ?></p><?php endif; ?>
            <p class="mt-1 text-slate-600"><?= e(__('voucher.scan')) ?></p>
            <p class="mt-2 font-mono text-lg font-bold tracking-widest"><?= e($v['code']) ?></p>
            <p class="break-all text-xs text-slate-500"><?= e(preg_replace('#^https?://#', '', $base)) ?>/bono</p>
            <?php if ($v['redeem_before']): ?><p class="mt-1 text-xs text-slate-500"><?= e(__('voucher.redeem_before', ['date' => Fmt::date($v['redeem_before'])])) ?></p><?php endif; ?>
          </div>
        </div>
        <div class="flex gap-2 border-t border-slate-100 p-3 print:hidden">
          <a href="<?= e($wa) ?>" target="_blank" rel="noopener" class="btn-whatsapp flex-1 px-3 py-2 text-sm"><?= e(__('voucher.send_wa')) ?></a>
          <button type="button" class="btn-secondary flex-1 px-3 py-2 text-sm" data-copy="<?= e($url) ?>" data-copied-label="<?= e(__('broker.copied')) ?>"><?= e(__('voucher.copy_link')) ?></button>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</div>
