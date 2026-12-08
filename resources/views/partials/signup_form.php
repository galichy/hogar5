<?php
/** Formulario de alta (código de captación o bono). @var string $action @var array<string,string> $errors @var string $submit */
$err = static fn (string $f): string => isset($errors[$f])
    ? '<p class="mt-1 text-xs text-red-600" id="err-' . $f . '">' . e($errors[$f]) . '</p>' : '';
$aria = static fn (string $f): string => isset($errors[$f]) ? ' aria-invalid="true" aria-describedby="err-' . $f . '"' : '';
?>
<form method="post" action="<?= e($action) ?>" class="card mt-6 space-y-4" novalidate>
  <?= csrf_field() ?>
  <div class="grid grid-cols-2 gap-3">
    <div>
      <label for="first_name" class="label"><?= e(__('signup.first_name')) ?></label>
      <input id="first_name" name="first_name" autocomplete="given-name" required maxlength="80" class="input" value="<?= e(old('first_name')) ?>"<?= $aria('first_name') ?>>
      <?= $err('first_name') ?>
    </div>
    <div>
      <label for="last_name" class="label"><?= e(__('signup.last_name')) ?></label>
      <input id="last_name" name="last_name" autocomplete="family-name" maxlength="120" class="input" value="<?= e(old('last_name')) ?>"<?= $aria('last_name') ?>>
      <?= $err('last_name') ?>
    </div>
  </div>
  <div>
    <label for="email" class="label"><?= e(__('auth.email')) ?></label>
    <input id="email" name="email" type="email" inputmode="email" autocomplete="email" required class="input" value="<?= e(old('email')) ?>"<?= $aria('email') ?>>
    <?= $err('email') ?>
  </div>
  <div>
    <label for="phone" class="label"><?= e(__('signup.phone')) ?></label>
    <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" class="input" value="<?= e(old('phone')) ?>"<?= $aria('phone') ?>>
    <?= $err('phone') ?>
  </div>
  <div>
    <label class="flex items-start gap-3 text-sm">
      <input type="checkbox" name="accept_terms" value="1" class="mt-0.5 h-5 w-5 rounded border-slate-300 text-primary focus:ring-primary" <?= old('accept_terms') ? 'checked' : '' ?><?= $aria('accept_terms') ?>>
      <span><?= str_replace(
          [':terms', ':privacy'],
          ['<a href="/legal/condiciones" class="text-primary underline" target="_blank">' . e(__('signup.terms')) . '</a>',
           '<a href="/legal/privacidad" class="text-primary underline" target="_blank">' . e(__('signup.privacy')) . '</a>'],
          e(__('signup.accept_terms'))
      ) ?></span>
    </label>
    <?= $err('accept_terms') ?>
  </div>
  <label class="flex items-start gap-3 text-sm text-slate-600">
    <input type="checkbox" name="share_inventory" value="1" class="mt-0.5 h-5 w-5 rounded border-slate-300 text-primary focus:ring-primary" <?= old('share_inventory') ? 'checked' : '' ?>>
    <span><?= e(__('signup.share')) ?></span>
  </label>
  <button class="btn-primary w-full text-base"><?= e($submit ?? __('signup.submit')) ?></button>
  <p class="text-center text-xs text-slate-500"><?= e(__('signup.no_password')) ?></p>
</form>
