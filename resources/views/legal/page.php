<?php
/** @var string $doc @var array|null $legal */
use App\Core\I18n\Fmt;
use App\Modules\Legal\LegalService;

$this->layout('guest', ['title' => __('legal.' . $doc)]);
?>
<article class="card">
  <h1 class="text-xl font-bold"><?= e(__('legal.' . $doc)) ?></h1>
  <?php if ($legal): ?>
    <div class="mt-4 space-y-3 text-sm leading-relaxed text-slate-700">
      <?php foreach (LegalService::blocks($legal['body']) as $b): ?>
        <?php if ($b['type'] === 'h'): ?><h2 class="pt-2 text-base font-semibold text-slate-900"><?= e($b['text']) ?></h2>
        <?php else: ?><p><?= nl2br(e($b['text'])) ?></p><?php endif; ?>
      <?php endforeach; ?>
    </div>
    <p class="mt-6 text-xs text-slate-400"><?= e(__('legal.updated', ['date' => Fmt::date($legal['updated_at'])])) ?></p>
  <?php else: ?>
    <p class="mt-3 text-slate-600"><?= e(__('legal.responsible', ['brand' => tenant()->legalName])) ?></p>
    <p class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-900"><?= e(__('legal.pending')) ?></p>
  <?php endif; ?>
</article>
