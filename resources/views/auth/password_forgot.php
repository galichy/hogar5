<?php /** @var string|null $devLink */ $this->layout('guest', ['title' => __('auth.reset.title')]); ?>
<h1 class="text-2xl font-bold"><?= e(__('auth.reset.title')) ?></h1>
<p class="mt-2 text-slate-600"><?= e(__('auth.reset.text')) ?></p>
<form method="post" action="/gestion/recuperar" class="mt-6 space-y-4">
  <?= csrf_field() ?>
  <div>
    <label for="email" class="label"><?= e(__('auth.email')) ?></label>
    <input id="email" name="email" type="email" autocomplete="username" required autofocus class="input">
  </div>
  <button class="btn-primary w-full"><?= e(__('auth.reset.send')) ?></button>
</form>
<?php if ($devLink): ?>
  <div class="mt-4 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm">
    <p class="font-semibold text-amber-900"><?= e(__('auth.dev_link')) ?></p>
    <a href="<?= e($devLink) ?>" class="mt-1 block break-all text-amber-800 underline" data-dev-link><?= e($devLink) ?></a>
  </div>
<?php endif; ?>
<p class="mt-8 text-center text-sm"><a href="/gestion/entrar" class="text-slate-500 hover:text-primary">← <?= e(__('auth.staff.title')) ?></a></p>
