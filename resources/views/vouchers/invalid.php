<?php $this->layout('guest', ['title' => __('voucher.invalid_title')]); ?>
<div class="card text-center">
  <p class="text-4xl" aria-hidden="true">🎁</p>
  <h1 class="mt-2 text-xl font-bold"><?= e(__('voucher.invalid_title')) ?></h1>
  <p class="mt-3 text-slate-600"><?= e(__('voucher.invalid_text')) ?></p>
  <a href="/bono" class="btn-secondary mt-6 w-full"><?= e(__('voucher.try_other')) ?></a>
  <?php if (tenant()->contactPhone): ?>
    <a href="tel:<?= e(tenant()->contactPhone) ?>" class="mt-3 block text-sm text-primary"><?= e(tenant()->contactPhone) ?></a>
  <?php endif; ?>
</div>
