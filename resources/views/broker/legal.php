<?php
/** @var array $docs @var string $locale @var array $locales */
use App\Core\I18n\Translator;

$this->layout('broker', ['title' => __('broker.nav.legal')]);
$names = Translator::options($locales);
?>
<div class="flex flex-wrap items-end justify-between gap-3">
  <div>
    <h1 class="text-2xl font-bold"><?= e(__('broker.nav.legal')) ?></h1>
    <p class="mt-1 max-w-2xl text-sm text-slate-600"><?= e(__('broker.legal.intro')) ?></p>
  </div>
  <nav class="flex flex-wrap gap-1" aria-label="<?= e(__('lang.label')) ?>">
    <?php foreach ($locales as $l): ?>
      <a href="/gestion/legal?idioma=<?= e($l) ?>" class="rounded-lg px-3 py-1.5 text-sm <?= $l === $locale ? 'bg-primary text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200' ?>"><?= e($names[$l] ?? $l) ?></a>
    <?php endforeach; ?>
  </nav>
</div>
<form method="post" action="/gestion/legal" class="mt-5 space-y-6">
  <?= csrf_field() ?><input type="hidden" name="locale" value="<?= e($locale) ?>">
  <?php foreach ($docs as $doc => $d): ?>
    <section class="card">
      <div class="flex items-center justify-between gap-3">
        <h2 class="font-semibold"><?= e(__('legal.' . $doc)) ?></h2>
        <span class="text-xs <?= $d['saved'] ? 'text-emerald-700' : 'text-amber-700' ?>"><?= e($d['saved'] ? __('broker.legal.published', ['v' => $d['version']]) : __('broker.legal.draft')) ?></span>
      </div>
      <label class="sr-only" for="doc-<?= $doc ?>"><?= e(__('legal.' . $doc)) ?></label>
      <textarea class="input mt-3 font-mono text-sm" id="doc-<?= $doc ?>" name="<?= $doc ?>" rows="16"><?= e($d['body']) ?></textarea>
      <p class="mt-2 text-xs text-slate-500"><?= e(__('broker.legal.format')) ?> · <a class="text-primary underline" href="/legal/<?= \App\Modules\Legal\LegalService::DOCS[$doc] ?>" target="_blank"><?= e(__('broker.legal.view')) ?></a></p>
    </section>
  <?php endforeach; ?>
  <p class="rounded-xl bg-amber-50 p-3 text-sm text-amber-900">⚖️ <?= e(__('broker.legal.disclaimer')) ?></p>
  <button class="btn-primary"><?= e(__('broker.legal.save')) ?></button>
</form>
