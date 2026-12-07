<?php $this->layout('guest', ['title' => __('offline.title')]); ?>
<div class="card text-center">
  <p class="text-4xl" aria-hidden="true">📡</p>
  <h1 class="mt-3 text-xl font-bold"><?= e(__('offline.title')) ?></h1>
  <p class="mt-2 text-slate-600"><?= e(__('offline.text')) ?></p>
  <a href="/inicio" class="btn-primary mt-6 w-full"><?= e(__('offline.retry')) ?></a>
</div>
