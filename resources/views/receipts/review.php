<?php
/**
 * Revisión del OCR: datos comunes + un bloque por línea del ticket.
 * @var array $receipt @var array $ocr @var array $categories @var array $rooms @var array $errors @var ?array $input
 */
use App\Modules\Items\Services\Catalog;

$this->layout('client', ['title' => __('receipt.review_title')]);
$lines = $ocr['lines'];
$lines[] = ['name' => '', 'brand' => null, 'model' => null, 'serial_number' => null, 'quantity' => 1, 'unit_price_cents' => null, 'category' => null, '_extra' => true];
$catByCode = array_column($categories, 'id', 'code');
$defaultRoom = $rooms ? (int) array_key_first($rooms) : null;
$val = static function (int $i, string $f, mixed $default) use ($input): string {
    return $input !== null ? (string) ($input['lines'][$i][$f] ?? '') : (string) ($default ?? '');
};
$err = static fn (string $k): string => isset($errors[$k]) ? '<p class="mt-1 text-xs text-red-600">' . e($errors[$k]) . '</p>' : '';
$isPdf = $receipt['file_mime'] === 'application/pdf';
?>
<h1 class="mt-2 text-2xl font-bold"><?= e(__('receipt.review_title')) ?></h1>
<p class="mt-1 text-sm text-slate-600"><?= e(__($ocr['lines'] ? 'receipt.review_intro' : 'receipt.review_empty')) ?></p>

<a href="/f/<?= e($receipt['file_uuid']) ?>" target="_blank" rel="noopener" class="mt-4 flex items-center gap-3 rounded-2xl bg-white p-3 shadow-sm ring-1 ring-slate-200">
  <?php if ($isPdf): ?>
    <span class="flex h-16 w-16 items-center justify-center rounded-xl bg-red-50 text-2xl" aria-hidden="true">📄</span>
  <?php else: ?>
    <img src="/f/<?= e($receipt['file_uuid']) ?>?t=1" alt="" class="h-16 w-16 rounded-xl object-cover">
  <?php endif; ?>
  <span class="text-sm font-medium text-primary"><?= e(__('receipt.view_original')) ?></span>
</a>

<form method="post" action="/tickets/<?= (int) $receipt['id'] ?>/confirmar" class="mt-5 space-y-4">
  <?= csrf_field() ?>
  <section class="card space-y-4">
    <div>
      <label class="label" for="merchant"><?= e(__('item.merchant')) ?></label>
      <input class="input" id="merchant" name="merchant_name" maxlength="190" value="<?= e($input['merchant_name'] ?? $ocr['merchant_name']) ?>">
    </div>
    <div>
      <label class="label" for="pdate"><?= e(__('item.purchase_date')) ?></label>
      <input class="input" id="pdate" type="date" name="purchase_date" max="<?= date('Y-m-d') ?>" value="<?= e($input['purchase_date'] ?? $ocr['purchase_date']) ?>">
      <?= $err('purchase_date') ?>
    </div>
    <?php if ($ocr['total_cents'] !== null): ?>
      <p class="text-sm text-slate-600"><?= e(__('receipt.total')) ?>: <strong><?= e(money($ocr['total_cents'], $ocr['currency'])) ?></strong></p>
    <?php endif; ?>
  </section>

  <?php foreach ($lines as $i => $l):
      $extra = !empty($l['_extra']);
      $checked = $input !== null ? !empty($input['lines'][$i]['include']) : !$extra;
      $catSel = (int) $val($i, 'category_id', $l['category'] ? ($catByCode[$l['category']] ?? '') : '');
      $roomSel = (int) $val($i, 'room_id', $defaultRoom);
  ?>
    <details class="card group" <?= $extra && !$checked ? '' : 'open' ?>>
      <summary class="flex cursor-pointer list-none items-center gap-3">
        <input type="checkbox" name="lines[<?= $i ?>][include]" value="1" class="h-5 w-5 rounded accent-primary" <?= $checked ? 'checked' : '' ?> aria-label="<?= e(__('receipt.include')) ?>">
        <span class="flex-1 font-semibold"><?= e($extra ? __('receipt.add_line') : ($l['name'] ?: __('receipt.product_n', ['n' => $i + 1]))) ?></span>
        <?php if (!$extra && $l['unit_price_cents'] !== null): ?><span class="text-sm text-slate-600"><?= e(money($l['unit_price_cents'] * $l['quantity'])) ?></span><?php endif; ?>
      </summary>
      <div class="mt-4 grid grid-cols-2 gap-3">
        <div class="col-span-2">
          <label class="label" for="n<?= $i ?>"><?= e(__('item.name')) ?></label>
          <input class="input" id="n<?= $i ?>" name="lines[<?= $i ?>][name]" maxlength="190" value="<?= e($val($i, 'name', $l['name'])) ?>">
          <?= $err($i . '.name') ?>
        </div>
        <div class="col-span-2">
          <label class="label" for="c<?= $i ?>"><?= e(__('item.category')) ?></label>
          <select class="input" id="c<?= $i ?>" name="lines[<?= $i ?>][category_id]">
            <option value=""><?= e(__('item.choose')) ?></option>
            <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (int) $c['id'] === $catSel ? 'selected' : '' ?>><?= e($c['label']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="col-span-2">
          <label class="label" for="r<?= $i ?>"><?= e(__('item.room')) ?></label>
          <select class="input" id="r<?= $i ?>" name="lines[<?= $i ?>][room_id]">
            <option value=""><?= e(__('item.no_room')) ?></option>
            <?= Catalog::roomOptions($rooms, $roomSel ?: null) ?>
          </select>
        </div>
        <div>
          <label class="label" for="b<?= $i ?>"><?= e(__('item.brand')) ?></label>
          <input class="input" id="b<?= $i ?>" name="lines[<?= $i ?>][brand]" maxlength="80" value="<?= e($val($i, 'brand', $l['brand'])) ?>">
        </div>
        <div>
          <label class="label" for="m<?= $i ?>"><?= e(__('item.model')) ?></label>
          <input class="input" id="m<?= $i ?>" name="lines[<?= $i ?>][model]" maxlength="120" value="<?= e($val($i, 'model', $l['model'])) ?>">
        </div>
        <div class="col-span-2">
          <label class="label" for="s<?= $i ?>"><?= e(__('item.serial')) ?></label>
          <input class="input" id="s<?= $i ?>" name="lines[<?= $i ?>][serial_number]" maxlength="120" value="<?= e($val($i, 'serial_number', $l['serial_number'])) ?>">
        </div>
        <div>
          <label class="label" for="q<?= $i ?>"><?= e(__('item.quantity')) ?></label>
          <input class="input" id="q<?= $i ?>" type="number" min="1" max="999" name="lines[<?= $i ?>][quantity]" value="<?= e($val($i, 'quantity', $l['quantity'])) ?>">
        </div>
        <div>
          <label class="label" for="p<?= $i ?>"><?= e(__('item.unit_price')) ?></label>
          <input class="input" id="p<?= $i ?>" inputmode="decimal" name="lines[<?= $i ?>][price]" value="<?= e($val($i, 'price', money_input($l['unit_price_cents']))) ?>">
          <?= $err($i . '.price') ?>
        </div>
      </div>
    </details>
  <?php endforeach; ?>

  <button class="btn-primary w-full"><?= e(__('receipt.confirm')) ?></button>
</form>
<form method="post" action="/tickets/<?= (int) $receipt['id'] ?>/descartar" class="mt-3 text-center">
  <?= csrf_field() ?>
  <button class="text-sm text-slate-500 underline"><?= e(__('receipt.discard')) ?></button>
</form>
