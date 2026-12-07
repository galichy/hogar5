<?php /** @var string $doc */ $this->layout('guest', ['title' => __('legal.' . $doc)]); ?>
<article class="card">
  <h1 class="text-xl font-bold"><?= e(__('legal.' . $doc)) ?></h1>
  <p class="mt-3 text-slate-600"><?= e(__('legal.responsible', ['brand' => tenant()->legalName])) ?></p>
  <p class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-900"><?= e(__('legal.pending')) ?></p>
</article>
