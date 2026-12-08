<?php $this->layout('guest', ['title' => __('voucher.enter_title')]); ?>
<h1 class="text-2xl font-bold">🎁 <?= e(__('voucher.enter_title')) ?></h1>
<p class="mt-2 text-slate-600"><?= e(__('voucher.enter_text')) ?></p>
<form method="post" action="/bono" class="card mt-6 space-y-4">
  <?= csrf_field() ?>
  <div>
    <label class="label" for="vc"><?= e(__('voucher.code')) ?></label>
    <input class="input text-center font-mono text-xl uppercase tracking-widest" id="vc" name="code" required maxlength="12" autocomplete="off" autocapitalize="characters" placeholder="XXXX-XXXX">
  </div>
  <button class="btn-primary w-full"><?= e(__('voucher.continue')) ?></button>
</form>
