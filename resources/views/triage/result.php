<?php
/**
 * Paso 3: resultado. SAT/vendedor si es avería normal en garantía; si no, formulario al mediador.
 * @var ?array $item @var string $sel @var string $cause @var string $state @var string $outcome @var ?array $receipt
 */
use App\Core\I18n\Fmt;

$this->layout('client', ['title' => __('triage.title')]);
$until = $item['effective_warranty_until'] ?? null;
?>
<a href="/averia?articulo=<?= e($sel) ?>" class="mt-2 inline-block text-sm text-slate-500">← <?= e(__('common.back')) ?></a>
<h1 class="mt-1 text-2xl font-bold"><?= e($item['name'] ?? __('triage.no_item')) ?></h1>
<p class="mt-1 text-sm text-slate-600"><?= e(__('triage.cause.' . $cause)) ?></p>

<?php if ($outcome === 'redirect_sat'): ?>
  <section class="mt-5 rounded-2xl bg-emerald-50 p-5 ring-1 ring-emerald-200">
    <p class="text-lg font-semibold text-emerald-900">✅ <?= e(__('triage.in_warranty', ['date' => Fmt::date($until)])) ?></p>
    <p class="mt-2 text-sm text-emerald-900"><?= e(__('triage.sat_text')) ?></p>
    <div class="mt-4 grid gap-2">
      <?php if (!empty($item['manufacturer_support_phone'])): ?>
        <a class="btn-primary w-full" href="tel:<?= e($item['manufacturer_support_phone']) ?>">📞 <?= e(__('triage.call_sat', ['phone' => $item['manufacturer_support_phone']])) ?></a>
      <?php endif; ?>
      <?php if (!empty($item['manufacturer_support_url'])): ?>
        <a class="btn-secondary w-full" href="<?= e($item['manufacturer_support_url']) ?>" target="_blank" rel="noopener nofollow">🌐 <?= e(__('item.support_url')) ?></a>
      <?php endif; ?>
      <?php if ($receipt): ?>
        <a class="btn-secondary w-full" href="/f/<?= e($receipt['uuid']) ?>?dl=1">🧾 <?= e(__('triage.download_receipt')) ?></a>
      <?php endif; ?>
    </div>
    <?php if (!empty($item['merchant_name'])): ?><p class="mt-3 text-sm text-emerald-900"><?= e(__('triage.bought_at', ['shop' => $item['merchant_name']])) ?></p><?php endif; ?>
    <?php if (empty($item['manufacturer_support_phone']) && empty($item['manufacturer_support_url'])): ?>
      <p class="mt-3 text-sm text-emerald-900"><?= e(__('triage.no_sat')) ?> <a class="underline" href="/articulos/<?= e($item['uuid']) ?>/editar"><?= e(__('item.edit')) ?></a></p>
    <?php endif; ?>
  </section>
  <a href="/averia?<?= e(http_build_query(['articulo' => $sel, 'causa' => $cause, 'mediador' => 1])) ?>" class="mt-4 block text-center text-sm text-primary underline"><?= e(__('triage.not_solved')) ?></a>
<?php else: ?>
  <section class="mt-5 rounded-2xl bg-sky-50 p-5 ring-1 ring-sky-200">
    <p class="font-semibold text-sky-900">ℹ️ <?= e(__('triage.maybe_insurance')) ?></p>
    <?php if ($item): ?><p class="mt-1 text-sm text-sky-900"><?= e(__('triage.warranty_state.' . $state, ['date' => $until ? Fmt::date($until) : ''])) ?></p><?php endif; ?>
    <?php if (in_array($cause, ['theft', 'fire'], true)): ?><p class="mt-2 text-sm font-medium text-sky-900"><?= e(__('triage.urgent_' . $cause)) ?></p><?php endif; ?>
  </section>
  <form method="post" action="/averia" enctype="multipart/form-data" class="card mt-4 space-y-4">
    <?= csrf_field() ?>
    <input type="hidden" name="articulo" value="<?= e($sel) ?>">
    <input type="hidden" name="causa" value="<?= e($cause) ?>">
    <div>
      <label class="label" for="desc"><?= e(__('triage.describe')) ?></label>
      <textarea class="input" id="desc" name="description" rows="4" maxlength="2000" placeholder="<?= e(__('triage.describe_ph')) ?>"></textarea>
    </div>
    <div>
      <label class="label" for="photos"><?= e(__('triage.photos')) ?></label>
      <input class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:font-medium" id="photos" type="file" name="photos[]" accept="image/*" multiple data-compress>
      <p class="mt-1 text-xs text-slate-500"><?= e(__('triage.photos_hint', ['n' => \App\Modules\Triage\Services\TriageService::MAX_PHOTOS])) ?></p>
    </div>
    <button class="btn-primary w-full"><?= e(__('triage.send')) ?></button>
  </form>
<?php endif; ?>
