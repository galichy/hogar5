<?php $this->layout('guest', ['title' => __('signup.invalid.title')]); ?>
<div class="card text-center">
  <h1 class="text-xl font-bold"><?= e(__('signup.invalid.title')) ?></h1>
  <p class="mt-3 text-slate-600"><?= e(__('signup.invalid.text')) ?></p>
  <?php if (tenant()->contactPhone): ?>
    <a href="tel:<?= e(tenant()->contactPhone) ?>" class="btn-secondary mt-6 w-full"><?= e(tenant()->contactPhone) ?></a>
  <?php endif; ?>
</div>
