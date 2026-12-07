<?php $this->layout('guest', ['title' => __('auth.staff.title')]); ?>
<h1 class="text-2xl font-bold"><?= e(__('auth.staff.title')) ?></h1>
<form method="post" action="/gestion/entrar" class="mt-6 space-y-4">
  <?= csrf_field() ?>
  <div>
    <label for="email" class="label"><?= e(__('auth.email')) ?></label>
    <input id="email" name="email" type="email" autocomplete="username" required autofocus class="input" value="<?= e(old('email')) ?>">
  </div>
  <div>
    <label for="password" class="label"><?= e(__('auth.password')) ?></label>
    <input id="password" name="password" type="password" autocomplete="current-password" required class="input">
  </div>
  <button class="btn-primary w-full"><?= e(__('auth.login')) ?></button>
</form>
<p class="mt-4 text-center text-sm"><a href="/gestion/recuperar" class="text-primary hover:underline"><?= e(__('auth.reset.link')) ?></a></p>
<p class="mt-8 text-center text-sm"><a href="/entrar" class="text-slate-500 hover:text-primary"><?= e(__('auth.client_link')) ?></a></p>
