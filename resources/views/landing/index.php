<?php
/** Portada pública de Hogar5 (dominio principal, sin sesión). */
use App\Core\I18n\Fmt;
use App\Core\I18n\Translator;
use App\Core\ProductBrand;
use App\Modules\Legal\ProductLegal;
use App\Modules\Vouchers\VoucherService;

$year = VoucherService::retailYearCents();
$month = (int) round($year / 12);
$contact = (string) env('LANDING_CONTACT_EMAIL', 'admin@hogar5.com');
$product = (string) env('PRODUCT_NAME', 'Hogar5');
$langs = Translator::options(tenant()->enabledLocales);
$curLang = Translator::locale();

$this->layout('landing', ['title' => __('landing.meta_title'), 'description' => __('landing.meta_desc')]);

/* Casa de ejemplo: precio y meses de garantía que le quedan a cada cosa (de 36). */
$items = [
    'washer' => ['cents' => 47900,  'left' => 1, 'day' => 18,  'room' => 'laundry'],
    'laptop' => ['cents' => 109900, 'left' => 4, 'day' => 9,  'room' => 'bedroom'],
    'tv'     => ['cents' => 64900,  'left' => 10, 'day' => 24, 'room' => 'living'],
    'oven'   => ['cents' => 44900,  'left' => 14, 'day' => 6, 'room' => 'kitchen'],
    'fridge' => ['cents' => 89900,  'left' => 19, 'day' => 14, 'room' => 'kitchen'],
    'bike'   => ['cents' => 78000,  'left' => 22, 'day' => 27, 'room' => 'attic'],
    'sofa'   => ['cents' => 129000, 'left' => 27, 'day' => 11, 'room' => 'living'],
    'boiler' => ['cents' => 165000, 'left' => 34, 'day' => 21, 'room' => 'laundry'],
];
$total = array_sum(array_column($items, 'cents'));
$rooms = [];
foreach ($items as $k => $it) {
    $rooms[$it['room']]['items'][] = __('landing.item.' . $k);
    $rooms[$it['room']]['cents'] = ($rooms[$it['room']]['cents'] ?? 0) + $it['cents'];
}
$today = new DateTimeImmutable('first day of this month');
$until = static fn (array $it, int $back = 0): string => Fmt::date($today->modify(($it['left'] - $back) . ' months')->format('Y-m-') . sprintf('%02d', $it['day']));
$first = $items['washer'];
/** Nombre con el número final en el color de señal. */
$brand = preg_match('/^(.*?)(\d+)$/', $product, $m) ? e($m[1]) . '<b>' . e($m[2]) . '</b>' : e($product);
/** Eslogan: «pequeñas *grande*» va en columna; sin asteriscos (en, fr, eu) sale como texto normal. */
$slogan = preg_replace('/\s*([^*]+?)\s*\*([^*]+)\*/u', '<span><i>$1</i> <b>$2</b></span> ', e(__('landing.hero.title')), -1, $stacked);
$num = static fn (int $c): string => money($c, 'EUR', false);
?>
<a href="#main" class="skip"><?= e(__('landing.skip')) ?></a>

<header class="top">
  <a href="/" class="brand"><?= ProductBrand::logo('width="34" height="34"') ?><span><?= $brand ?></span></a>
  <nav class="links" aria-label="<?= e(__('landing.nav.label')) ?>">
    <a href="#funciones"><?= e(__('landing.nav.features')) ?></a>
    <a href="#precio"><?= e(__('landing.nav.price')) ?></a>
    <a href="#empresas"><?= e(__('landing.nav.business')) ?></a>
    <a href="#preguntas"><?= e(__('landing.nav.faq')) ?></a>
  </nav>
  <?php if (count($langs) > 1): ?>
  <details class="lang">
    <summary aria-label="<?= e(__('lang.label')) ?>"><?= e(strtoupper($curLang)) ?><svg viewBox="0 0 12 12" width="10" height="10" aria-hidden="true"><path d="m2 4 4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></summary>
    <ul>
      <?php foreach ($langs as $code => $name): $tag = $code === 'va' ? 'ca-ES-valencia' : $code; ?>
        <li><a href="<?= e(lang_url($code)) ?>" hreflang="<?= e($tag) ?>" lang="<?= e($tag) ?>"<?= $code === $curLang ? ' aria-current="true"' : '' ?>><?= e($name) ?></a></li>
      <?php endforeach; ?>
    </ul>
  </details>
  <?php endif; ?>
  <a href="/entrar" class="enter"><?= e(__('landing.nav.login')) ?></a>
</header>

<main id="main">
  <section class="hero" data-house data-lang="<?= e(Translator::htmlLang()) ?>">
    <div class="hero-text">
      <h1<?= $stacked ? ' class="stack"' : '' ?>><?= $slogan ?></h1>
      <p class="lead"><?= e(__('landing.hero.lead')) ?></p>
      <p class="cta"><a class="btn" href="#bono"><?= e(__('landing.hero.cta_gift')) ?></a><a class="more" href="#funciones"><?= e(__('landing.hero.cta_how')) ?></a></p>
    </div>
    <?php require __DIR__ . '/house.php'; ?>

    <div class="ground">
      <div class="time">
        <p class="count"><span class="big" data-count><?= count($items) ?></span><span><?= e(__('landing.house.covered', ['total' => count($items)])) ?></span></p>
        <div class="slide">
          <label for="t"><?= e(__('landing.house.hint')) ?></label>
          <input id="t" type="range" min="0" max="36" value="0" step="1" data-time>
          <output for="t" data-date><?= e(__('landing.house.today')) ?></output>
        </div>
      </div>
      <div class="slot">
        <div class="ticket" data-ticket aria-live="polite">
          <p class="tk-name" data-t="name"><?= e(__('landing.item.washer')) ?></p>
          <dl>
            <div><dt><?= e(__('landing.tk.bought')) ?></dt><dd data-t="bought"><?= e($until($first, 36)) ?></dd></div>
            <div><dt><?= e(__('landing.tk.price')) ?></dt><dd data-t="price"><?= e(money($first['cents'])) ?></dd></div>
            <div class="st"><dt data-t="state"><?= e(__('landing.tk.until')) ?></dt><dd data-t="until"><?= e($until($first)) ?></dd></div>
            <div><dt><?= e(__('landing.tk.call')) ?></dt><dd data-t="call"><?= e(__('landing.tk.service')) ?></dd></div>
          </dl>
          <p class="tk-note"><?= e(__('landing.house.sample')) ?></p>
        </div>
      </div>
      <script type="application/json" data-items><?= json_encode([
          'items' => array_map(static fn ($k, $it) => ['id' => $k, 'left' => $it['left'], 'day' => $it['day'], 'name' => __('landing.item.' . $k), 'price' => money($it['cents'])], array_keys($items), $items),
          'today' => __('landing.house.today'), 'until' => __('landing.tk.until'), 'ended' => __('landing.tk.ended'),
          'service' => __('landing.tk.service'), 'insurer' => __('landing.tk.insurer'),
      ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
    </div>
  </section>

  <section id="funciones" class="wrap feats">
    <h2><?= e(__('landing.f.title')) ?></h2>

    <article class="feat">
      <div><h3><?= e(__('landing.f1.title')) ?></h3><p><?= e(__('landing.f1.text')) ?></p></div>
      <div class="read" aria-hidden="true">
        <div class="paper">
          <p class="hl"><?= e(__('landing.rc.shop')) ?></p>
          <p class="hl r2"><?= e($until($first, 36)) ?></p>
          <p class="ln2"><span><?= e(__('landing.item.washer')) ?></span><span><?= e(money(43900)) ?></span></p>
          <p class="ln2"><span><?= e(__('landing.rc.delivery')) ?></span><span><?= e(money(4000)) ?></span></p>
          <p class="ln2 tot"><span><?= e(__('landing.rc.total')) ?></span><span class="hl"><?= e(money($first['cents'])) ?></span></p>
        </div>
        <ul class="tags"><li><?= e(__('landing.rc.store')) ?></li><li><?= e(__('landing.rc.date')) ?></li><li><?= e(__('landing.rc.total')) ?></li></ul>
      </div>
    </article>

    <article class="feat">
      <div><h3><?= e(__('landing.f2.title')) ?></h3><p><?= e(__('landing.f2.text')) ?></p></div>
      <ul class="bars">
        <?php foreach ($items as $k => $it): ?>
          <li><span><?= e(__('landing.item.' . $k)) ?></span><i style="--w:<?= round($it['left'] / 36 * 100, 1) ?>%"></i><time><?= e($until($it)) ?></time></li>
        <?php endforeach; ?>
      </ul>
    </article>

    <article class="feat">
      <div><h3><?= e(__('landing.f3.title')) ?></h3><p><?= e(__('landing.f3.text')) ?></p></div>
      <div class="sum">
        <table>
          <caption class="sr-only"><?= e(__('landing.house.value')) ?></caption>
          <?php foreach ($rooms as $r => $d): ?>
            <tr><th scope="row"><?= e(__('landing.room.' . $r)) ?></th><td><?= e(implode(', ', $d['items'])) ?></td><td><?= e($num($d['cents'])) ?></td></tr>
          <?php endforeach; ?>
        </table>
        <p class="total"><span><?= e(__('landing.house.value')) ?></span><strong><?= e($num($total)) ?></strong></p>
      </div>
    </article>

    <article class="feat">
      <div><h3><?= e(__('landing.f4.title')) ?></h3><p><?= e(__('landing.f4.text')) ?></p></div>
      <dl class="who">
        <div><dt><?= e(__('landing.case.1')) ?></dt><dd><svg viewBox="0 0 60 20" aria-hidden="true"><path d="M0 10h56M47 2l9 8-9 8"/></svg><b class="yes"><?= e(__('landing.tk.service')) ?></b></dd></div>
        <div><dt><?= e(__('landing.case.2')) ?></dt><dd><svg viewBox="0 0 60 20" aria-hidden="true"><path d="M0 10h56M47 2l9 8-9 8"/></svg><b><?= e(__('landing.tk.insurer')) ?></b></dd></div>
      </dl>
    </article>

    <div class="pair">
      <?php foreach ([5, 6] as $i): ?>
        <article><h3><?= e(__("landing.f{$i}.title")) ?></h3><p><?= e(__("landing.f{$i}.text")) ?></p></article>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="wrap how">
    <h2><?= e(__('landing.how.title')) ?></h2>
    <ol>
      <?php for ($i = 1; $i <= 3; $i++): ?>
        <li><span class="big" aria-hidden="true"><?= $i ?></span><h3><?= e(__("landing.how.s{$i}.title")) ?></h3><p><?= e(__("landing.how.s{$i}.text")) ?></p></li>
      <?php endfor; ?>
    </ol>
  </section>

  <section id="precio" class="wrap price">
    <h2><?= e(__('landing.price.title')) ?></h2>
    <p class="amount"><strong class="big"><?= e(money($month)) ?></strong><span><?= e(__('landing.per_month')) ?></span></p>
    <div>
      <p class="lead"><?= e(__('landing.price.lead')) ?></p>
      <p><?= e(ucfirst(__('landing.price.year', ['price' => money($year)]))) ?></p>
    </div>
    <ul>
      <?php for ($i = 1; $i <= 6; $i++): ?><li><?= e(__("landing.price.i{$i}")) ?></li><?php endfor; ?>
    </ul>
  </section>

  <section id="bono" class="gift">
    <div>
      <h2><?= e(__('landing.gift.title')) ?></h2>
      <p><?= e(__('landing.gift.text')) ?></p>
    </div>
    <form method="post" action="/bono">
      <?= csrf_field() ?>
      <label for="code"><?= e(__('landing.gift.label')) ?></label>
      <input id="code" name="code" required maxlength="12" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="XXXX-XXXX">
      <button class="btn"><?= e(__('landing.gift.activate')) ?></button>
      <p><?= e(__('landing.gift.none')) ?></p>
    </form>
  </section>

  <section id="empresas" class="wrap biz">
    <div>
      <h2><?= e(__('landing.b.title')) ?></h2>
      <p class="lead"><?= e(__('landing.b.lead')) ?></p>
      <p><?= e(__('landing.b.value', ['price' => money($year)])) ?></p>
      <p class="cta"><a class="btn" href="mailto:<?= e($contact) ?>?subject=<?= rawurlencode(__('landing.b.subject')) ?>"><?= e(__('landing.b.cta')) ?></a><a class="more" href="/gestion/entrar"><?= e(__('landing.b.login')) ?></a></p>
    </div>
    <dl>
      <?php for ($i = 1; $i <= 4; $i++): ?><div><dt><?= e(__("landing.b{$i}.title")) ?></dt><dd><?= e(__("landing.b{$i}.text")) ?></dd></div><?php endfor; ?>
    </dl>
  </section>

  <section id="preguntas" class="wrap faq">
    <h2><?= e(__('landing.faq.title')) ?></h2>
    <div>
      <?php for ($i = 1; $i <= 5; $i++): ?>
        <details><summary><?= e(__("landing.faq.q{$i}")) ?></summary><p><?= e(__("landing.faq.a{$i}")) ?></p></details>
      <?php endfor; ?>
    </div>
  </section>
</main>

<footer class="foot">
  <svg viewBox="0 0 1440 120" preserveAspectRatio="none" aria-hidden="true"><path d="M0 120 420 0l1020 120z"/></svg>
  <div>
    <p class="brand"><?= ProductBrand::logo('width="34" height="34"') ?><span><?= e($product) ?></span></p>
    <p><a href="mailto:<?= e($contact) ?>"><?= e(__('landing.footer.contact')) ?></a><?php if (ProductLegal::owner()): foreach (ProductLegal::DOCS as $slug => $key): ?><a href="/<?= e($slug) ?>"><?= e(__($key)) ?></a><?php endforeach; endif; ?></p>
    <p>© <?= date('Y') ?> <?= e($product) ?></p>
  </div>
</footer>
