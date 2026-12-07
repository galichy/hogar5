<?php
/** Paso 2: ¿qué ha pasado? @var ?array $item @var string $sel */
$this->layout('client', ['title' => __('triage.title')]);
$icons = ['normal_failure' => '⚙️', 'accidental' => '💥', 'electrical' => '⚡', 'water' => '💧', 'fire' => '🔥', 'theft' => '🔓', 'other' => '❓'];
?>
<a href="/averia" class="mt-2 inline-block text-sm text-slate-500">← <?= e(__('common.back')) ?></a>
<h1 class="mt-1 text-2xl font-bold"><?= e($item['name'] ?? __('triage.no_item')) ?></h1>
<p class="mt-1 text-sm text-slate-600"><?= e(__('triage.step2')) ?></p>
<div class="mt-4 grid gap-2">
  <?php foreach (\App\Modules\Triage\Services\TriageService::CAUSES as $c):
      if ($c === 'normal_failure' && !$item) { continue; } ?>
    <a href="/averia?<?= e(http_build_query(['articulo' => $sel, 'causa' => $c])) ?>" class="flex items-center gap-4 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200 hover:ring-primary">
      <span class="text-2xl" aria-hidden="true"><?= $icons[$c] ?></span>
      <span class="font-medium"><?= e(__('triage.cause_q.' . $c)) ?></span>
    </a>
  <?php endforeach; ?>
</div>
