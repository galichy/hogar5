<?php
/** App del asegurado: cabecera con marca + navegación inferior fija (mobile-first). */
use App\Core\App;

$this->layout('base', ['title' => $title ?? null]);
$path = App::$request?->path ?? '/';
$nav = [
    ['/inicio',     'nav.home',      '<path d="M3 11.5 12 4l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>'],
    ['/inventario', 'nav.inventory', '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18M9 14h6"/>'],
    ['/nuevo',      'nav.add',       ''],
    ['/boveda',     'nav.vault',     '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>'],
    ['/ayuda',      'nav.help',      '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 21l1.9-5.4A8 8 0 1 1 21 12z"/>'],
];
?>
<div class="mx-auto min-h-screen max-w-lg pb-28">
  <header class="sticky top-0 z-20 flex items-center justify-between bg-slate-50/90 px-5 pb-3 pt-[max(1rem,env(safe-area-inset-top))] backdrop-blur">
    <a href="/inicio" class="flex items-center gap-2.5">
      <?= $this->partial('brand_mark') ?>
      <span class="font-semibold"><?= e(tenant()->displayName) ?></span>
    </a>
    <details class="relative">
      <summary class="flex h-9 w-9 cursor-pointer list-none items-center justify-center rounded-full bg-white text-sm font-semibold text-slate-600 shadow-sm ring-1 ring-slate-200" aria-label="<?= e(__('lang.label')) ?>">
        <?= e(mb_strtoupper(mb_substr((string) (auth_user()['first_name'] ?? '?'), 0, 1))) ?>
      </summary>
      <div class="absolute right-0 mt-2 w-64 rounded-2xl bg-white p-4 shadow-lg ring-1 ring-slate-200">
        <p class="mb-3 truncate text-sm text-slate-500"><?= e(auth_user()['email'] ?? '') ?></p>
        <div class="mb-4"><?= $this->partial('lang_switcher') ?></div>
        <a href="/ajustes" class="mb-2 block rounded-xl px-4 py-2 text-center text-sm font-medium text-primary ring-1 ring-slate-200 hover:bg-slate-50"><?= e(__('settings.title')) ?></a>
        <form method="post" action="/salir"><?= csrf_field() ?>
          <button class="w-full rounded-xl bg-slate-100 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-200"><?= e(__('nav.logout')) ?></button>
        </form>
      </div>
    </details>
  </header>

  <main class="px-5">
    <?= $this->partial('flash') ?>
    <?= $content ?>
  </main>
</div>

<nav class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur" aria-label="<?= e(__('nav.home')) ?>">
  <ul class="mx-auto grid max-w-lg grid-cols-5">
    <?php foreach ($nav as [$href, $key, $icon]):
        $active = $path === $href; ?>
      <li class="flex justify-center">
        <?php if ($href === '/nuevo'): ?>
          <a href="/nuevo" class="-mt-6 flex h-14 w-14 items-center justify-center rounded-full bg-primary text-white shadow-lg shadow-primary/30 ring-4 ring-white" aria-label="<?= e(__('nav.add')) ?>">
            <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
          </a>
        <?php else: ?>
          <a href="<?= $href ?>" class="flex flex-col items-center gap-0.5 py-2 text-[11px] <?= $active ? 'font-semibold text-primary' : 'text-slate-500' ?>" <?= $active ? 'aria-current="page"' : '' ?>>
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><?= $icon ?></svg>
            <?= e(__($key)) ?>
          </a>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
</nav>
