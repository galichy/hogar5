<?php
/** Aviso legal / privacidad del producto. @var string $doc @var string $body */
use App\Core\I18n\Fmt;
use App\Modules\Legal\LegalService;
use App\Modules\Legal\ProductLegal;

$product = (string) env('PRODUCT_NAME', 'Hogar5');
$title = __(ProductLegal::DOCS[$doc]);
$this->layout('landing', ['title' => $title . ' · ' . $product, 'description' => $title . ' · ' . $product, 'path' => '/' . $doc]);
?>
<main class="mx-auto max-w-3xl px-5 py-12">
  <a href="/" class="text-sm font-semibold text-primary hover:underline">← <?= e($product) ?></a>
  <h1 class="mt-6 text-3xl font-extrabold tracking-tight text-slate-900"><?= e($title) ?></h1>
  <div class="mt-6 space-y-4 leading-relaxed text-slate-700" lang="es">
    <?php foreach (LegalService::blocks($body) as $b): ?>
      <?php if ($b['type'] === 'h'): ?><h2 class="pt-4 text-lg font-bold text-slate-900"><?= e($b['text']) ?></h2>
      <?php else: ?><p><?= nl2br(e($b['text'])) ?></p><?php endif; ?>
    <?php endforeach; ?>
  </div>
  <p class="mt-10 text-sm text-slate-500"><?= e(__('legal.updated', ['date' => Fmt::date(ProductLegal::UPDATED)])) ?></p>
</main>
