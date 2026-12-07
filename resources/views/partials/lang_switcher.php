<?php
/** Selector de idioma: enlaces ?lang=xx (funciona sin JavaScript). @var string $variant */
use App\Core\I18n\Translator;

$options = Translator::options(tenant()->enabledLocales);
if (count($options) < 2) {
    return;
}
$current = Translator::locale();
$dark = ($variant ?? '') === 'dark';
?>
<nav aria-label="<?= e(__('lang.label')) ?>" class="flex flex-wrap items-center justify-center gap-x-1 gap-y-1 text-xs">
  <svg class="mr-1 h-4 w-4 <?= $dark ? 'text-white/70' : 'text-slate-400' ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg>
  <?php foreach ($options as $code => $name): ?>
    <a href="<?= e(lang_url($code)) ?>" hreflang="<?= e($code === 'va' ? 'ca-ES-valencia' : $code) ?>" lang="<?= e($code === 'va' ? 'ca-ES-valencia' : $code) ?>"
       <?= $code === $current ? 'aria-current="true"' : '' ?>
       class="rounded-full px-2 py-1 <?= $code === $current
           ? ($dark ? 'bg-white/20 font-semibold text-white' : 'bg-primary/10 font-semibold text-primary')
           : ($dark ? 'text-white/80 hover:text-white' : 'text-slate-500 hover:text-slate-800') ?>"><?= e($name) ?></a>
  <?php endforeach; ?>
</nav>
