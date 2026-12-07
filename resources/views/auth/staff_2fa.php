<?php $this->layout('guest', ['title' => __('auth.2fa.title')]); ?>
<h1 class="text-2xl font-bold"><?= e(__('auth.2fa.title')) ?></h1>
<p class="mt-2 text-slate-600"><?= e(__('auth.2fa.intro')) ?></p>
<form method="post" action="/gestion/2fa" class="mt-6 space-y-4">
  <?= csrf_field() ?>
  <div>
    <label for="code" class="label"><?= e(__('auth.2fa.code')) ?></label>
    <input id="code" name="code" inputmode="numeric" pattern="[0-9 ]{6,7}" maxlength="7" autocomplete="one-time-code" required autofocus class="input text-center text-2xl tracking-[0.4em]">
  </div>
  <button class="btn-primary w-full"><?= e(__('auth.2fa.verify')) ?></button>
</form>
