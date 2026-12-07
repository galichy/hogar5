<?php /** @var bool $valid @var string $token */
use App\Modules\Auth\Controllers\PasswordController;
$this->layout('guest', ['title' => __('auth.pw.title')]); ?>
<h1 class="text-2xl font-bold"><?= e(__('auth.pw.title')) ?></h1>
<?php if (!$valid): ?>
  <p class="mt-4 text-slate-700"><?= e(__('auth.link_invalid')) ?></p>
<?php else: ?>
<form method="post" action="/clave/<?= e($token) ?>" class="mt-6 space-y-4">
  <?= csrf_field() ?>
  <div>
    <label for="password" class="label"><?= e(__('auth.pw.new')) ?></label>
    <input id="password" name="password" type="password" autocomplete="new-password" minlength="<?= PasswordController::MIN_LENGTH ?>" required class="input">
    <p class="mt-1 text-xs text-slate-500"><?= e(__('auth.pw.hint', ['n' => PasswordController::MIN_LENGTH])) ?></p>
  </div>
  <div>
    <label for="password_confirmation" class="label"><?= e(__('auth.pw.confirm')) ?></label>
    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required class="input">
  </div>
  <button class="btn-primary w-full"><?= e(__('auth.pw.save')) ?></button>
</form>
<?php endif; ?>
