<?php $this->layout('guest', ['title' => __('auth.client.title')]); ?>
<h1 class="text-2xl font-bold"><?= e(__('auth.client.title')) ?></h1>
<p class="mt-2 text-slate-600"><?= e(__('auth.client.intro')) ?></p>
<form method="post" action="/entrar" class="mt-6 space-y-4">
  <?= csrf_field() ?>
  <div>
    <label for="email" class="label"><?= e(__('auth.email')) ?></label>
    <input id="email" name="email" type="email" inputmode="email" autocomplete="email" required autofocus class="input" value="<?= e(old('email')) ?>">
  </div>
  <button class="btn-primary w-full"><?= e(__('auth.send_link')) ?></button>
</form>
<?= $this->partial('no_account', ['signupCode' => $signupCode, 'text' => __('auth.no_account')]) ?>
<p class="mt-8 text-center text-sm"><a href="/gestion/entrar" class="text-slate-500 hover:text-primary"><?= e(__('auth.staff_link')) ?></a></p>
