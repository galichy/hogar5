<?php /** @var bool $valid @var string $token */ $this->layout('guest', ['title' => __('auth.confirm.title')]); ?>
<?php if ($valid): ?>
  <div class="card text-center">
    <h1 class="text-xl font-bold"><?= e(__('auth.confirm.title')) ?></h1>
    <form method="post" action="/entrar/<?= e($token) ?>" class="mt-6">
      <?= csrf_field() ?>
      <button class="btn-primary w-full" autofocus><?= e(__('auth.confirm.button')) ?></button>
    </form>
  </div>
<?php else: ?>
  <div class="card text-center">
    <p class="text-slate-700"><?= e(__('auth.link_invalid')) ?></p>
    <a href="/entrar" class="btn-primary mt-6 w-full"><?= e(__('auth.send_link')) ?></a>
  </div>
<?php endif; ?>
