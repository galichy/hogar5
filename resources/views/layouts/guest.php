<?php
/** Pantallas sin sesión (acceso, alta): tarjeta centrada con la marca del mediador. */
$this->layout('base', ['title' => $title ?? null]);
?>
<main class="mx-auto flex min-h-screen max-w-md flex-col px-5 pb-8 pt-10">
  <header class="mb-8 flex items-center gap-3">
    <?= $this->partial('brand_mark', ['size' => 'lg']) ?>
    <div>
      <p class="text-lg font-bold leading-tight"><?= e(tenant()->displayName) ?></p>
      <?php if (tenant()->contactHours): ?><p class="text-xs text-slate-500"><?= e(tenant()->contactHours) ?></p><?php endif; ?>
    </div>
  </header>
  <div class="flex-1">
    <?= $this->partial('flash') ?>
    <?= $content ?>
  </div>
  <footer class="mt-10 border-t border-slate-200 pt-5">
    <?= $this->partial('lang_switcher') ?>
  </footer>
</main>
