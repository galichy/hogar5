<?php
/** Portada pública de Hogar5 (dominio principal, sin sesión). */
use App\Modules\Vouchers\VoucherService;

$year = VoucherService::retailYearCents();
$month = (int) round($year / 12);
$contact = (string) env('LANDING_CONTACT_EMAIL', 'admin@hogar5.com');
$product = (string) env('PRODUCT_NAME', 'Hogar5');

$this->layout('landing', ['title' => __('landing.meta_title'), 'description' => __('landing.meta_desc')]);

/** Iconos de trazo (24x24). */
$icon = static function (string $name, string $cls = 'h-6 w-6'): string {
    $paths = [
        'receipt' => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6M9 16h3"/>',
        'shield' => '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/><path d="m9 12 2 2 4-4"/>',
        'boxes' => '<path d="M3 7l9-4 9 4-9 4z"/><path d="M3 7v10l9 4 9-4V7"/><path d="M12 11v10"/>',
        'wrench' => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.6 2.6-2.4-.6-.6-2.4z"/>',
        'folder' => '<path d="M3 6a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M12 11v5M9.5 13.5h5"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/><path d="m9 15 2 2 4-4"/>',
        'brush' => '<path d="M4 20c3 0 5-2 5-5l9-9a2 2 0 0 0-3-3l-9 9c-3 0-5 2-5 5"/>',
        'gift' => '<rect x="3" y="8" width="18" height="5" rx="1"/><path d="M5 13v7h14v-7M12 8v12"/><path d="M12 8C10 4 6 4 6 6.5S9 8 12 8zm0 0c2-4 6-4 6-1.5S15 8 12 8z"/>',
        'chart' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'file' => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M9 14l2 2 4-4"/>',
        'chat' => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/>',
        'lock' => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'check' => '<path d="m5 12 5 5 9-10"/>',
    ];
    return '<svg class="' . $cls . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[$name] . '</svg>';
};
$logo = static fn (string $cls = 'h-9 w-9') => '<svg class="' . $cls . '" viewBox="0 0 64 64" aria-hidden="true"><rect width="64" height="64" rx="16" fill="#1D4ED8"/><path d="M14 31 32 16l18 15v17a2 2 0 0 1-2 2H16a2 2 0 0 1-2-2z" fill="none" stroke="#fff" stroke-width="5" stroke-linejoin="round"/><text x="32" y="45" font-family="Arial,sans-serif" font-weight="700" font-size="18" fill="#F59E0B" text-anchor="middle">5</text></svg>';
?>
<a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-3 focus:top-3 focus:z-50 focus:rounded-lg focus:bg-white focus:px-3 focus:py-2"><?= e(__('landing.skip')) ?></a>

<header class="sticky top-0 z-40 border-b border-slate-200/70 bg-white/90 backdrop-blur">
  <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-5 py-3">
    <a href="/" class="flex items-center gap-2.5 font-bold text-slate-900">
      <?= $logo() ?><span class="text-xl tracking-tight"><?= e($product) ?></span>
    </a>
    <nav class="hidden items-center gap-7 text-sm font-medium text-slate-600 md:flex" aria-label="<?= e(__('landing.nav.label')) ?>">
      <a href="#funciones" class="hover:text-slate-900"><?= e(__('landing.nav.features')) ?></a>
      <a href="#precio" class="hover:text-slate-900"><?= e(__('landing.nav.price')) ?></a>
      <a href="#corredurias" class="hover:text-slate-900"><?= e(__('landing.nav.brokers')) ?></a>
      <a href="#preguntas" class="hover:text-slate-900"><?= e(__('landing.nav.faq')) ?></a>
    </nav>
    <div class="flex items-center gap-2">
      <a href="/bono" class="hidden rounded-xl px-3 py-2 text-sm font-semibold text-primary hover:bg-primary/5 sm:inline-flex"><?= e(__('landing.nav.gift')) ?></a>
      <a href="/entrar" class="inline-flex rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700"><?= e(__('landing.nav.login')) ?></a>
    </div>
  </div>
</header>

<main id="main">
  <!-- Portada -->
  <section class="relative overflow-hidden bg-gradient-to-b from-primary/5 via-white to-white">
    <div class="pointer-events-none absolute -right-40 -top-40 h-[32rem] w-[32rem] rounded-full bg-primary/10 blur-3xl" aria-hidden="true"></div>
    <div class="mx-auto grid max-w-6xl items-center gap-12 px-5 pb-20 pt-14 md:grid-cols-2 md:pt-20">
      <div class="relative">
        <p class="inline-flex items-center gap-2 rounded-full bg-accent/15 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-amber-800"><?= e(__('landing.hero.eyebrow')) ?></p>
        <h1 class="mt-5 text-4xl font-extrabold leading-[1.05] tracking-tight text-slate-900 sm:text-5xl lg:text-6xl"><?= e(__('landing.hero.title')) ?></h1>
        <p class="mt-6 max-w-xl text-lg leading-relaxed text-slate-600"><?= e(__('landing.hero.lead')) ?></p>
        <div class="mt-8 flex flex-wrap items-center gap-3">
          <a href="#precio" class="inline-flex items-center gap-2 rounded-xl bg-primary px-5 py-3.5 text-base font-semibold text-white shadow-lg shadow-primary/25 hover:bg-primary/90"><?= $icon('gift', 'h-5 w-5') ?><?= e(__('landing.hero.cta_gift')) ?></a>
          <a href="#funciones" class="inline-flex items-center rounded-xl px-5 py-3.5 text-base font-semibold text-slate-700 ring-1 ring-slate-300 hover:bg-slate-50"><?= e(__('landing.hero.cta_how')) ?></a>
        </div>
        <dl class="mt-10 grid max-w-md grid-cols-3 gap-4 text-sm">
          <div><dt class="text-slate-500"><?= e(__('landing.hero.stat_price')) ?></dt><dd class="mt-1 text-lg font-bold text-slate-900"><?= e(money($month)) ?><span class="text-sm font-medium text-slate-500"><?= e(__('landing.per_month')) ?></span></dd></div>
          <div><dt class="text-slate-500"><?= e(__('landing.hero.stat_install')) ?></dt><dd class="mt-1 text-lg font-bold text-slate-900"><?= e(__('landing.hero.stat_install_v')) ?></dd></div>
          <div><dt class="text-slate-500"><?= e(__('landing.hero.stat_langs')) ?></dt><dd class="mt-1 text-lg font-bold text-slate-900">7</dd></div>
        </dl>
      </div>

      <!-- Maqueta del móvil (pantalla de inicio del cliente) -->
      <div class="relative mx-auto w-full max-w-[20rem]" aria-hidden="true">
        <div class="absolute -left-36 bottom-32 z-10 hidden rotate-[-6deg] rounded-2xl bg-white p-4 shadow-xl ring-1 ring-slate-200 lg:block">
          <p class="text-xs font-semibold text-slate-500"><?= e(__('landing.mock.receipt')) ?></p>
          <p class="mt-1 text-sm font-bold text-slate-900">MediaMarkt · 649,00 €</p>
          <p class="mt-0.5 flex items-center gap-1 text-xs text-emerald-600"><?= $icon('check', 'h-3.5 w-3.5') ?><?= e(__('landing.mock.read')) ?></p>
        </div>
        <div class="rounded-[2.6rem] bg-slate-900 p-3 shadow-2xl shadow-slate-900/30">
          <div class="overflow-hidden rounded-[2rem] bg-slate-50">
            <div class="flex items-center justify-between px-5 pb-2 pt-4 text-[11px] font-semibold text-slate-500"><span>9:41</span><span class="h-1.5 w-16 rounded-full bg-slate-300"></span><span>100%</span></div>
            <div class="space-y-3 px-4 pb-6">
              <p class="text-base font-bold text-slate-900"><?= e(__('landing.mock.hello')) ?></p>
              <div class="rounded-2xl bg-primary p-4 text-white">
                <p class="text-xs text-white/80"><?= e(__('landing.mock.valued')) ?></p>
                <p class="mt-1 text-3xl font-extrabold">18.450 €</p>
                <p class="mt-1 text-xs text-white/80"><?= e(__('landing.mock.items')) ?></p>
              </div>
              <div class="flex items-center gap-3 rounded-2xl bg-amber-50 p-3 ring-1 ring-amber-200">
                <span class="text-lg">⭐</span>
                <div><p class="text-xs font-bold text-slate-900"><?= e($product) ?> Premium</p><p class="text-[11px] text-slate-600"><?= e(__('landing.mock.premium')) ?></p></div>
              </div>
              <div class="rounded-2xl bg-white p-3 shadow-sm ring-1 ring-slate-200">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500"><?= e(__('landing.mock.expiring')) ?></p>
                <div class="mt-2 flex items-center justify-between text-sm"><span class="font-semibold text-slate-800"><?= e(__('landing.mock.item1')) ?></span><span class="rounded-full bg-red-50 px-2 py-0.5 text-[11px] font-semibold text-red-700"><?= e(__('landing.mock.days')) ?></span></div>
                <div class="mt-2 flex items-center justify-between text-sm"><span class="font-semibold text-slate-800"><?= e(__('landing.mock.item2')) ?></span><span class="rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-700"><?= e(__('landing.mock.days2')) ?></span></div>
              </div>
              <div class="flex items-center gap-3 rounded-2xl bg-white p-3 shadow-sm ring-1 ring-slate-200">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-primary/10 text-primary"><?= $icon('wrench', 'h-5 w-5') ?></span>
                <div><p class="text-xs font-bold text-slate-900"><?= e(__('landing.mock.broken')) ?></p><p class="text-[11px] text-slate-500"><?= e(__('landing.mock.broken_sub')) ?></p></div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Funciones -->
  <section id="funciones" class="scroll-mt-20 py-20">
    <div class="mx-auto max-w-6xl px-5">
      <div class="max-w-2xl">
        <h2 class="text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl"><?= e(__('landing.f.title')) ?></h2>
        <p class="mt-4 text-lg text-slate-600"><?= e(__('landing.f.lead')) ?></p>
      </div>
      <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        <?php foreach ([1 => 'receipt', 2 => 'shield', 3 => 'boxes', 4 => 'wrench', 5 => 'folder', 6 => 'calendar'] as $i => $ic): ?>
          <article class="rounded-2xl bg-slate-50 p-6 ring-1 ring-slate-200/70">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-white text-primary shadow-sm ring-1 ring-slate-200"><?= $icon($ic) ?></span>
            <h3 class="mt-5 text-lg font-bold text-slate-900"><?= e(__("landing.f{$i}.title")) ?></h3>
            <p class="mt-2 leading-relaxed text-slate-600"><?= e(__("landing.f{$i}.text")) ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- Cómo funciona -->
  <section class="bg-slate-900 py-20 text-white">
    <div class="mx-auto max-w-6xl px-5">
      <h2 class="text-3xl font-extrabold tracking-tight sm:text-4xl"><?= e(__('landing.how.title')) ?></h2>
      <ol class="mt-12 grid gap-8 md:grid-cols-3">
        <?php for ($i = 1; $i <= 3; $i++): ?>
          <li>
            <span class="flex h-10 w-10 items-center justify-center rounded-full bg-accent text-lg font-extrabold text-slate-900"><?= $i ?></span>
            <h3 class="mt-5 text-xl font-bold"><?= e(__("landing.how.s{$i}.title")) ?></h3>
            <p class="mt-2 leading-relaxed text-slate-300"><?= e(__("landing.how.s{$i}.text")) ?></p>
          </li>
        <?php endfor; ?>
      </ol>
    </div>
  </section>

  <!-- Precio -->
  <section id="precio" class="scroll-mt-20 py-20">
    <div class="mx-auto grid max-w-6xl gap-10 px-5 lg:grid-cols-2 lg:items-center">
      <div>
        <h2 class="text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl"><?= e(__('landing.price.title')) ?></h2>
        <p class="mt-4 text-lg text-slate-600"><?= e(__('landing.price.lead')) ?></p>
        <div class="mt-8 rounded-3xl bg-white p-7 shadow-xl shadow-slate-200 ring-1 ring-slate-200">
          <p class="text-sm font-semibold uppercase tracking-wide text-primary"><?= e($product) ?> Premium</p>
          <p class="mt-3 flex items-baseline gap-1"><span class="text-5xl font-extrabold tracking-tight text-slate-900"><?= e(money($month)) ?></span><span class="text-lg font-medium text-slate-500"><?= e(__('landing.per_month')) ?></span></p>
          <p class="mt-1 text-sm text-slate-500"><?= e(__('landing.price.year', ['price' => money($year)])) ?></p>
          <ul class="mt-6 space-y-3">
            <?php for ($i = 1; $i <= 6; $i++): ?>
              <li class="flex items-start gap-3 text-slate-700"><span class="mt-0.5 text-primary"><?= $icon('check', 'h-5 w-5') ?></span><?= e(__("landing.price.i{$i}")) ?></li>
            <?php endfor; ?>
          </ul>
        </div>
      </div>
      <div class="rounded-3xl bg-gradient-to-br from-primary to-blue-900 p-8 text-white shadow-xl shadow-primary/20">
        <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white/15"><?= $icon('gift', 'h-7 w-7') ?></span>
        <h3 class="mt-6 text-2xl font-bold"><?= e(__('landing.gift.title')) ?></h3>
        <p class="mt-3 leading-relaxed text-white/85"><?= e(__('landing.gift.text')) ?></p>
        <form method="post" action="/bono" class="mt-6 flex flex-col gap-3 sm:flex-row">
          <?= csrf_field() ?>
          <label for="code" class="sr-only"><?= e(__('landing.gift.label')) ?></label>
          <input id="code" name="code" required autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="XXXX-XXXX"
                 class="min-w-0 flex-1 rounded-xl border-0 bg-white px-4 py-3.5 font-mono text-lg uppercase tracking-widest text-slate-900 placeholder:text-slate-400 focus:ring-4 focus:ring-accent/60">
          <button class="rounded-xl bg-accent px-6 py-3.5 text-base font-bold text-slate-900 hover:bg-amber-400"><?= e(__('landing.gift.activate')) ?></button>
        </form>
        <p class="mt-4 text-sm text-white/70"><?= e(__('landing.gift.none')) ?></p>
      </div>
    </div>
  </section>

  <!-- Corredurías -->
  <section id="corredurias" class="scroll-mt-20 bg-slate-50 py-20">
    <div class="mx-auto max-w-6xl px-5">
      <div class="grid gap-12 lg:grid-cols-5 lg:items-start">
        <div class="lg:col-span-2">
          <p class="text-sm font-semibold uppercase tracking-wide text-primary"><?= e(__('landing.b.eyebrow')) ?></p>
          <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl"><?= e(__('landing.b.title')) ?></h2>
          <p class="mt-4 text-lg text-slate-600"><?= e(__('landing.b.lead')) ?></p>
          <p class="mt-6 rounded-2xl bg-white p-5 font-semibold text-slate-800 ring-1 ring-slate-200"><?= e(__('landing.b.value', ['price' => money($year)])) ?></p>
          <div class="mt-6 flex flex-wrap gap-3">
            <a href="mailto:<?= e($contact) ?>?subject=<?= rawurlencode(__('landing.b.subject')) ?>" class="inline-flex rounded-xl bg-primary px-5 py-3 font-semibold text-white hover:bg-primary/90"><?= e(__('landing.b.cta')) ?></a>
            <a href="/gestion/entrar" class="inline-flex rounded-xl px-5 py-3 font-semibold text-slate-700 ring-1 ring-slate-300 hover:bg-white"><?= e(__('landing.b.login')) ?></a>
          </div>
          <!-- Maqueta del panel del mediador -->
          <div class="mt-10 rounded-2xl bg-white p-5 shadow-lg shadow-slate-200 ring-1 ring-slate-200" aria-hidden="true">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500"><?= e(__('landing.mock.panel')) ?></p>
            <div class="mt-3 grid grid-cols-3 gap-3 text-center">
              <div class="rounded-xl bg-slate-50 p-3"><p class="text-xl font-extrabold text-slate-900">128</p><p class="text-[11px] text-slate-500"><?= e(__('landing.mock.clients')) ?></p></div>
              <div class="rounded-xl bg-slate-50 p-3"><p class="text-xl font-extrabold text-slate-900">2,1 M€</p><p class="text-[11px] text-slate-500"><?= e(__('landing.mock.inventory')) ?></p></div>
              <div class="rounded-xl bg-amber-50 p-3"><p class="text-xl font-extrabold text-amber-700">14</p><p class="text-[11px] text-amber-800"><?= e(__('landing.mock.under')) ?></p></div>
            </div>
          </div>
        </div>
        <div class="grid gap-5 sm:grid-cols-2 lg:col-span-3">
          <?php foreach ([1 => 'brush', 2 => 'gift', 3 => 'chart', 4 => 'file', 5 => 'chat', 6 => 'lock'] as $i => $ic): ?>
            <article class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
              <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-primary/10 text-primary"><?= $icon($ic) ?></span>
              <h3 class="mt-5 text-lg font-bold text-slate-900"><?= e(__("landing.b{$i}.title")) ?></h3>
              <p class="mt-2 leading-relaxed text-slate-600"><?= e(__("landing.b{$i}.text")) ?></p>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </section>

  <!-- Preguntas -->
  <section id="preguntas" class="scroll-mt-20 py-20">
    <div class="mx-auto max-w-3xl px-5">
      <h2 class="text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl"><?= e(__('landing.faq.title')) ?></h2>
      <div class="mt-10 divide-y divide-slate-200 border-y border-slate-200">
        <?php for ($i = 1; $i <= 5; $i++): ?>
          <details class="group py-5">
            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-lg font-semibold text-slate-900">
              <?= e(__("landing.faq.q{$i}")) ?>
              <span class="text-2xl font-light text-slate-400 transition group-open:rotate-45">+</span>
            </summary>
            <p class="mt-3 leading-relaxed text-slate-600"><?= e(__("landing.faq.a{$i}")) ?></p>
          </details>
        <?php endfor; ?>
      </div>
    </div>
  </section>
</main>

<footer class="border-t border-slate-200 bg-slate-50">
  <div class="mx-auto flex max-w-6xl flex-col items-center gap-5 px-5 py-10 text-sm text-slate-500 md:flex-row md:justify-between">
    <div class="flex items-center gap-2 font-semibold text-slate-700"><?= $logo('h-7 w-7') ?><?= e($product) ?></div>
    <?= $this->partial('lang_switcher') ?>
    <p>© <?= date('Y') ?> <?= e($product) ?> · <a href="mailto:<?= e($contact) ?>" class="hover:text-slate-800"><?= e(__('landing.footer.contact')) ?></a></p>
  </div>
</footer>
