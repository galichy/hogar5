<?php /** Accesos para quien aún no tiene cuenta. @var ?string $signupCode @var string $text */ ?>
<div class="mt-8 border-t border-slate-200 pt-6 text-center">
  <p class="text-sm text-slate-600"><?= e($text) ?></p>
  <div class="mt-3 flex flex-col gap-3 sm:flex-row">
    <?php if ($signupCode): ?>
      <a href="/alta/<?= e(rawurlencode($signupCode)) ?>" class="btn-secondary w-full"><?= e(__('auth.create_account')) ?></a>
    <?php endif; ?>
    <a href="/bono" class="btn-secondary w-full"><?= e(__('auth.have_voucher')) ?></a>
  </div>
</div>
