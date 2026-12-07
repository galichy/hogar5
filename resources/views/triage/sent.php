<?php
/** Solicitud enviada: además se ofrece WhatsApp con el enlace firmado. @var array $req @var ?string $wa @var string $agentName */
$this->layout('client', ['title' => __('triage.sent_title')]);
?>
<div class="mt-10 text-center">
  <p class="text-5xl" aria-hidden="true">📨</p>
  <h1 class="mt-4 text-2xl font-bold"><?= e(__('triage.sent_title')) ?></h1>
  <p class="mx-auto mt-2 max-w-sm text-slate-600"><?= e(__('triage.sent_text', ['agent' => $agentName])) ?></p>
</div>
<?php if ($wa): ?>
  <a href="<?= e($wa) ?>" target="_blank" rel="noopener" class="btn-whatsapp mt-6 w-full">💬 <?= e(__('triage.send_whatsapp', ['agent' => $agentName])) ?></a>
  <p class="mt-2 text-center text-xs text-slate-500"><?= e(__('triage.whatsapp_hint')) ?></p>
<?php endif; ?>
<a href="/inicio" class="btn-secondary mt-4 w-full"><?= e(__('soon.back')) ?></a>
