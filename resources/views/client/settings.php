<?php
/** @var array $cp @var array $user @var array $premium */
$this->layout('client', ['title' => __('settings.title')]);
$shared = (bool) $cp['share_inventory_with_broker'];
?>
<h1 class="mt-2 text-2xl font-bold"><?= e(__('settings.title')) ?></h1>
<?= $this->partial('premium_badge', ['premium' => $premium]) ?>
<p class="mt-2 text-sm"><a class="text-primary underline" href="/bono"><?= e(__('premium.have_code')) ?></a></p>
<form method="post" action="/ajustes" class="mt-5 space-y-5">
  <?= csrf_field() ?>
  <section class="card space-y-3">
    <h2 class="font-semibold"><?= e(__('settings.contact')) ?></h2>
    <div><span class="label"><?= e(__('auth.email')) ?></span><p class="text-slate-700"><?= e($user['email']) ?></p></div>
    <div><label class="label" for="phone"><?= e(__('settings.phone')) ?></label>
      <input class="input" id="phone" name="phone" type="tel" autocomplete="tel" maxlength="30" value="<?= e($user['phone'] ?? '') ?>"></div>
  </section>
  <section class="card">
    <h2 class="font-semibold"><?= e(__('settings.privacy')) ?></h2>
    <label class="mt-3 flex cursor-pointer items-start gap-3">
      <input type="hidden" name="share" value="0">
      <input type="checkbox" name="share" value="1" class="mt-1 h-5 w-5 rounded border-slate-300 text-primary" <?= $shared ? 'checked' : '' ?>>
      <span><span class="font-medium"><?= e(__('settings.share', ['brand' => tenant()->displayName])) ?></span>
        <span class="mt-1 block text-sm text-slate-500"><?= e(__('settings.share_help')) ?></span></span>
    </label>
  </section>
  <button class="btn-primary w-full"><?= e(__('item.save')) ?></button>
</form>
<p class="mt-6 text-center text-sm text-slate-500">
  <a class="hover:text-primary" href="/legal/condiciones"><?= e(__('legal.terms')) ?></a> ·
  <a class="hover:text-primary" href="/legal/privacidad"><?= e(__('legal.privacy')) ?></a>
</p>
