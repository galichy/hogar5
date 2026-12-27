<?php
/** @var string $email @var string|null $devLink */
use App\Core\Session;

$this->layout('guest', ['title' => __('auth.check.title')]);
$welcome = (bool) Session::get('signup_done');
Session::forget('signup_done');
?>
<div class="card text-center">
  <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-primary/10 text-primary">
    <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
  </div>
  <h1 class="text-xl font-bold"><?= e(__('auth.check.title')) ?></h1>
  <p class="mt-3 text-slate-600"><?= e(__($welcome ? 'auth.check.welcome' : 'auth.check.text', ['email' => $email ?: '—'])) ?></p>
  <p class="mt-2 text-sm text-slate-500"><?= e(__('auth.check.spam')) ?></p>
</div>
<?php if ($devLink): ?>
  <div class="mt-4 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm">
    <p class="font-semibold text-amber-900"><?= e(__('auth.dev_link')) ?></p>
    <a href="<?= e($devLink) ?>" class="mt-1 block break-all text-amber-800 underline" data-dev-link><?= e($devLink) ?></a>
  </div>
<?php endif; ?>
<?php if (!$welcome): ?>
  <?= $this->partial('no_account', ['signupCode' => $signupCode, 'text' => __('auth.check.no_account')]) ?>
<?php endif; ?>
<p class="mt-6 text-center text-sm"><a href="/entrar" class="text-primary hover:underline"><?= e(__('auth.check.retry')) ?></a></p>
