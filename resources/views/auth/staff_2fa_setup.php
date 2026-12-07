<?php /** @var string $qr @var string $secret */ $this->layout('guest', ['title' => __('auth.setup.title')]); ?>
<h1 class="text-2xl font-bold"><?= e(__('auth.setup.title')) ?></h1>
<ol class="mt-4 space-y-5">
  <li>
    <p class="text-slate-600">1. <?= e(__('auth.setup.step1')) ?></p>
    <img src="<?= e($qr) ?>" alt="QR" width="220" height="220" class="mx-auto mt-3 rounded-xl bg-white p-2 ring-1 ring-slate-200">
    <p class="mt-3 text-center text-xs text-slate-500"><?= e(__('auth.setup.manual')) ?></p>
    <p class="mt-1 select-all text-center font-mono text-sm tracking-wider" data-totp-secret><?= e($secret) ?></p>
  </li>
  <li>
    <p class="text-slate-600">2. <?= e(__('auth.setup.step2')) ?></p>
    <form method="post" action="/gestion/2fa/configurar" class="mt-3 space-y-4">
      <?= csrf_field() ?>
      <input name="code" aria-label="<?= e(__('auth.2fa.code')) ?>" inputmode="numeric" pattern="[0-9 ]{6,7}" maxlength="7" autocomplete="one-time-code" required class="input text-center text-2xl tracking-[0.4em]">
      <button class="btn-primary w-full"><?= e(__('auth.setup.button')) ?></button>
    </form>
  </li>
</ol>
