<?php /** @var array $agent @var array $requests */
$this->layout('client', ['title' => __('help.title')]);
$wa = whatsapp_url($agent['whatsapp'], __('home.whatsapp_hello', ['agent' => $agent['name'], 'name' => auth_user()['first_name'], 'brand' => tenant()->displayName]));
?>
<h1 class="mt-2 text-2xl font-bold"><?= e(__('help.title')) ?></h1>
<p class="mt-2 text-slate-600"><?= e(__('help.intro')) ?></p>
<a href="/averia" class="mt-5 flex items-center gap-4 rounded-2xl bg-primary p-5 text-white shadow-lg shadow-primary/20">
  <span class="text-3xl" aria-hidden="true">🛠️</span>
  <span><span class="block font-semibold"><?= e(__('home.broken_title')) ?></span><span class="block text-sm text-white/80"><?= e(__('home.broken_text')) ?></span></span>
</a>
<section class="card mt-5 space-y-3">
  <p class="text-lg font-semibold"><?= e($agent['name']) ?></p>
  <?php if ($agent['hours']): ?><p class="text-sm text-slate-600"><?= e(__('help.hours')) ?>: <?= e($agent['hours']) ?></p><?php endif; ?>
  <div class="grid gap-2">
    <?php if ($wa): ?><a href="<?= e($wa) ?>" target="_blank" rel="noopener" class="btn-whatsapp w-full"><?= e(__('home.whatsapp')) ?></a><?php endif; ?>
    <?php if ($agent['phone']): ?><a href="tel:<?= e($agent['phone']) ?>" class="btn-secondary w-full"><?= e(__('home.call')) ?> · <?= e($agent['phone']) ?></a><?php endif; ?>
    <?php if ($agent['email']): ?><a href="mailto:<?= e($agent['email']) ?>" class="btn-secondary w-full"><?= e($agent['email']) ?></a><?php endif; ?>
  </div>
</section>

<?php if ($requests): ?>
  <section class="card mt-5">
    <h2 class="font-semibold"><?= e(__('triage.my_requests')) ?></h2>
    <ul class="mt-2 divide-y divide-slate-100 text-sm">
      <?php foreach ($requests as $q): ?>
        <li class="flex justify-between gap-3 py-2.5"><span><?= e($q['item_name'] ?? __('triage.no_item')) ?> · <span class="text-slate-500"><?= e(\App\Core\I18n\Fmt::date($q['created_at'])) ?></span></span><span class="font-medium"><?= e(__('triage.status.' . $q['status'])) ?></span></li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endif; ?>
