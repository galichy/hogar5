<?php /** @var array $agent */
$this->layout('client', ['title' => __('help.title')]);
$wa = whatsapp_url($agent['whatsapp'], __('home.whatsapp_hello', ['agent' => $agent['name'], 'name' => auth_user()['first_name'], 'brand' => tenant()->displayName]));
?>
<h1 class="mt-2 text-2xl font-bold"><?= e(__('help.title')) ?></h1>
<p class="mt-2 text-slate-600"><?= e(__('help.intro')) ?></p>
<section class="card mt-5 space-y-3">
  <p class="text-lg font-semibold"><?= e($agent['name']) ?></p>
  <?php if ($agent['hours']): ?><p class="text-sm text-slate-600"><?= e(__('help.hours')) ?>: <?= e($agent['hours']) ?></p><?php endif; ?>
  <div class="grid gap-2">
    <?php if ($wa): ?><a href="<?= e($wa) ?>" target="_blank" rel="noopener" class="btn-whatsapp w-full"><?= e(__('home.whatsapp')) ?></a><?php endif; ?>
    <?php if ($agent['phone']): ?><a href="tel:<?= e($agent['phone']) ?>" class="btn-secondary w-full"><?= e(__('home.call')) ?> · <?= e($agent['phone']) ?></a><?php endif; ?>
    <?php if ($agent['email']): ?><a href="mailto:<?= e($agent['email']) ?>" class="btn-secondary w-full"><?= e($agent['email']) ?></a><?php endif; ?>
  </div>
</section>
