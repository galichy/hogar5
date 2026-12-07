<?php
/** @var array $receipt  (la cabecera Refresh lleva a /tickets/{id}/procesar) */
$this->layout('client', ['title' => __('receipt.reading')]);
?>
<div class="mt-16 text-center">
  <div class="mx-auto h-14 w-14 animate-spin rounded-full border-4 border-primary/20 border-t-primary" aria-hidden="true"></div>
  <h1 class="mt-6 text-xl font-bold" role="status"><?= e(__('receipt.reading')) ?></h1>
  <p class="mx-auto mt-2 max-w-xs text-sm text-slate-600"><?= e(__('receipt.reading_text')) ?></p>
  <a href="/tickets/<?= (int) $receipt['id'] ?>/procesar" class="mt-6 inline-block text-sm text-primary underline"><?= e(__('receipt.reading_retry')) ?></a>
</div>
