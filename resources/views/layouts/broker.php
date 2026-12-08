<?php
/** Panel del mediador: barra lateral en escritorio, cabecera compacta en móvil. */
$this->layout('base', ['title' => $title ?? null]);
$u = auth_user();
$path = \App\Core\App::$request?->path ?? '/gestion';
$nav = [
    ['/gestion', 'nav.panel'],
    ['/gestion/clientes', 'broker.nav.clients'],
    ['/gestion/solicitudes', 'broker.nav.requests'],
    ['/gestion/infraseguro', 'broker.nav.underinsurance'],
    ['/gestion/bonos', 'voucher.nav'],
];
if (($u['role'] ?? '') !== 'tenant_agent') {
    $nav[] = ['/gestion/legal', 'broker.nav.legal'];
}
$isActive = static fn (string $href): bool => $href === '/gestion' ? $path === '/gestion' : str_starts_with($path, $href);
?>
<div class="min-h-screen lg:flex">
  <aside class="bg-primary text-white lg:fixed lg:inset-y-0 lg:w-64 lg:flex-col">
    <div class="flex items-center justify-between gap-3 px-5 py-4 lg:block lg:py-6">
      <div class="flex items-center gap-3">
        <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-white/15 text-sm font-bold"><?= e(tenant()->initials()) ?></span>
        <span class="font-semibold leading-tight"><?= e(tenant()->displayName) ?></span>
      </div>
      <nav class="hidden lg:mt-8 lg:block">
        <?php foreach ($nav as [$href, $key]): ?>
          <a href="<?= $href ?>" class="mt-1 flex items-center gap-3 rounded-lg px-3 py-2 text-sm <?= $isActive($href) ? 'bg-white/15 font-medium' : 'text-white/80 hover:bg-white/10' ?>" <?= $isActive($href) ? 'aria-current="page"' : '' ?>><?= e(__($key)) ?></a>
        <?php endforeach; ?>
        <a href="/gestion#captacion" class="mt-1 flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-white/80 hover:bg-white/10"><?= e(__('broker.capture')) ?></a>
      </nav>
      <form method="post" action="/salir" class="lg:hidden"><?= csrf_field() ?>
        <button class="rounded-lg bg-white/15 px-3 py-1.5 text-xs"><?= e(__('nav.logout')) ?></button>
      </form>
    </div>
    <nav class="flex gap-1 overflow-x-auto px-3 pb-3 lg:hidden">
      <?php foreach ($nav as [$href, $key]): ?>
        <a href="<?= $href ?>" class="shrink-0 rounded-lg px-3 py-1.5 text-sm <?= $isActive($href) ? 'bg-white/20 font-medium' : 'text-white/80' ?>"><?= e(__($key)) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="hidden px-5 pb-6 lg:absolute lg:bottom-0 lg:block lg:w-64">
      <div class="mb-4"><?= $this->partial('lang_switcher', ['variant' => 'dark']) ?></div>
      <p class="truncate text-xs text-white/70"><?= e(trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? ''))) ?></p>
      <form method="post" action="/salir" class="mt-2"><?= csrf_field() ?>
        <button class="text-xs text-white/80 underline-offset-2 hover:underline"><?= e(__('nav.logout')) ?></button>
      </form>
    </div>
  </aside>
  <main class="flex-1 px-5 py-6 lg:ml-64 lg:px-10 lg:py-8">
    <?= $this->partial('flash') ?>
    <?= $content ?>
    <div class="mt-10 lg:hidden"><?= $this->partial('lang_switcher') ?></div>
  </main>
</div>
