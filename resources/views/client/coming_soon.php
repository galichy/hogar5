<?php /** @var string $section */ $this->layout('client', ['title' => __('soon.title')]); ?>
<div class="card mt-6 text-center">
  <p class="text-4xl" aria-hidden="true"><?= ['inventory' => '📦', 'vault' => '🔒', 'ticket' => '📷'][$section] ?></p>
  <h1 class="mt-3 text-xl font-bold"><?= e(__('soon.title')) ?></h1>
  <p class="mt-2 text-slate-600"><?= e(__('soon.' . $section)) ?></p>
  <a href="/inicio" class="btn-secondary mt-6 w-full"><?= e(__('soon.back')) ?></a>
</div>
