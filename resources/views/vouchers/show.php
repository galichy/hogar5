<?php
/** @var array $voucher @var array<string,string> $errors @var bool $client */
use App\Core\I18n\Fmt;
use App\Modules\Vouchers\VoucherService;

$this->layout('guest', ['title' => __('voucher.title')]);
$months = (int) $voucher['grants_months'];
$value = (int) round(VoucherService::retailYearCents() * $months / 12);
$product = (string) env('PRODUCT_NAME', 'Hogar5');
?>
<section class="overflow-hidden rounded-3xl bg-primary text-white shadow-lg shadow-primary/20">
  <div class="p-6">
    <p class="text-sm font-semibold uppercase tracking-wide text-white/80">🎁 <?= e(__('voucher.gift_from', ['sponsor' => $voucher['sponsor_name']])) ?></p>
    <h1 class="mt-2 text-3xl font-bold leading-tight"><?= e(__n('voucher.headline', $months, ['n' => $months, 'product' => $product])) ?></h1>
    <p class="mt-3 text-white/90"><?= e(__('voucher.value', ['price' => money($value)])) ?></p>
  </div>
  <div class="flex items-center justify-between gap-3 border-t border-dashed border-white/30 bg-white/10 px-6 py-3 text-sm">
    <span><?= e(__('voucher.code')) ?> <strong class="font-mono tracking-wider"><?= e($voucher['code']) ?></strong></span>
    <?php if ($voucher['redeem_before']): ?><span class="text-white/80"><?= e(__('voucher.redeem_before', ['date' => Fmt::date($voucher['redeem_before'])])) ?></span><?php endif; ?>
  </div>
</section>

<ul class="mt-5 space-y-2 text-sm">
  <?php foreach (['voucher.benefit1', 'voucher.benefit2', 'voucher.benefit3', 'voucher.benefit4'] as $b): ?>
    <li class="flex items-start gap-2"><svg class="mt-0.5 h-5 w-5 shrink-0 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg><?= e(__($b)) ?></li>
  <?php endforeach; ?>
</ul>

<?php if ($client): ?>
  <form method="post" action="/bono/<?= e($voucher['code']) ?>" class="card mt-6">
    <?= csrf_field() ?>
    <p class="text-sm text-slate-600"><?= e(__('voucher.logged_in', ['name' => auth_user()['first_name'] ?? ''])) ?></p>
    <button class="btn-primary mt-4 w-full text-base"><?= e(__('voucher.redeem_here')) ?></button>
  </form>
<?php else: ?>
  <?= $this->partial('signup_form', ['action' => '/bono/' . $voucher['code'], 'errors' => $errors, 'submit' => __('voucher.submit')]) ?>
  <p class="mt-3 text-center text-sm text-slate-500"><?= e(__('voucher.have_account')) ?></p>
<?php endif; ?>
