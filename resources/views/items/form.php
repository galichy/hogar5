<?php
/**
 * Alta / edición de artículo.
 * @var ?array $item @var array $v @var array $errors @var array $categories @var array $rooms
 */
use App\Modules\Items\Services\Catalog;
use App\Modules\Items\Services\ItemService;

$editing = $item !== null;
$this->layout('client', ['title' => __($editing ? 'item.edit_title' : 'item.new_title')]);
$val = static fn (string $k): string => (string) ($v[$k] ?? '');
$err = static fn (string $f): string => isset($errors[$f]) ? '<p class="mt-1 text-xs text-red-600" id="err-' . $f . '">' . e($errors[$f]) . '</p>' : '';
$aria = static fn (string $f): string => isset($errors[$f]) ? ' aria-invalid="true" aria-describedby="err-' . $f . '"' : '';
$cond = $v['condition'] ?? $v['condition_at_purchase'] ?? 'new';
?>
<a href="<?= $editing ? '/articulos/' . e($item['uuid']) : '/nuevo' ?>" class="mt-2 inline-block text-sm text-slate-500">← <?= e(__('common.back')) ?></a>
<h1 class="mt-1 text-2xl font-bold"><?= e(__($editing ? 'item.edit_title' : 'item.new_title')) ?></h1>

<form method="post" action="<?= $editing ? '/articulos/' . e($item['uuid']) : '/articulos' ?>" enctype="multipart/form-data" class="mt-5 space-y-4" novalidate>
  <?= csrf_field() ?>
  <section class="card space-y-4">
    <div>
      <label class="label" for="name"><?= e(__('item.name')) ?> *</label>
      <input class="input" id="name" name="name" required maxlength="190" value="<?= e($val('name')) ?>" placeholder="<?= e(__('item.name_ph')) ?>"<?= $aria('name') ?>>
      <?= $err('name') ?>
    </div>
    <div>
      <label class="label" for="category"><?= e(__('item.category')) ?></label>
      <select class="input" id="category" name="category_id">
        <option value=""><?= e(__('item.choose')) ?></option>
        <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (int) $c['id'] === (int) $val('category_id') ? 'selected' : '' ?>><?= e($c['label']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="label" for="room"><?= e(__('item.room')) ?></label>
      <select class="input" id="room" name="room_id">
        <option value=""><?= e(__('item.no_room')) ?></option>
        <?= Catalog::roomOptions($rooms, (int) $val('room_id') ?: null) ?>
      </select>
    </div>
    <div class="grid grid-cols-2 gap-3">
      <div><label class="label" for="brand"><?= e(__('item.brand')) ?></label><input class="input" id="brand" name="brand" maxlength="80" value="<?= e($val('brand')) ?>"></div>
      <div><label class="label" for="model"><?= e(__('item.model')) ?></label><input class="input" id="model" name="model" maxlength="120" value="<?= e($val('model')) ?>"></div>
    </div>
    <div><label class="label" for="serial"><?= e(__('item.serial')) ?></label><input class="input" id="serial" name="serial_number" maxlength="120" value="<?= e($val('serial_number')) ?>"></div>
    <?php if (!$editing): ?>
      <div>
        <label class="label" for="photo"><?= e(__('item.photo')) ?></label>
        <input class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:font-medium" id="photo" type="file" name="photo" accept="image/*,application/pdf" data-compress>
      </div>
    <?php endif; ?>
  </section>

  <section class="card space-y-4">
    <h2 class="font-semibold"><?= e(__('item.purchase')) ?></h2>
    <div class="grid grid-cols-2 gap-3">
      <div>
        <label class="label" for="pdate"><?= e(__('item.purchase_date')) ?></label>
        <input class="input" id="pdate" type="date" name="purchase_date" max="<?= date('Y-m-d') ?>" value="<?= e($val('purchase_date')) ?>"<?= $aria('purchase_date') ?>>
        <?= $err('purchase_date') ?>
      </div>
      <div>
        <label class="label" for="qty"><?= e(__('item.quantity')) ?></label>
        <input class="input" id="qty" type="number" min="1" max="999" name="quantity" value="<?= e($val('quantity') ?: '1') ?>">
      </div>
      <div>
        <label class="label" for="price"><?= e(__('item.unit_price')) ?></label>
        <input class="input" id="price" inputmode="decimal" name="price" value="<?= e($val('price')) ?>"<?= $aria('price') ?>>
        <?= $err('price') ?>
      </div>
      <div>
        <label class="label" for="value"><?= e(__('item.value')) ?></label>
        <input class="input" id="value" inputmode="decimal" name="value" value="<?= e($val('value')) ?>" aria-describedby="value-hint"<?= $aria('value') ?>>
        <?= $err('value') ?>
      </div>
    </div>
    <p class="-mt-2 text-xs text-slate-500" id="value-hint"><?= e(__('item.value_hint')) ?></p>
    <div><label class="label" for="merchant"><?= e(__('item.merchant')) ?></label><input class="input" id="merchant" name="merchant_name" maxlength="190" value="<?= e($val('merchant_name')) ?>"></div>
    <fieldset>
      <legend class="label"><?= e(__('item.condition')) ?></legend>
      <div class="grid grid-cols-2 gap-2">
        <?php foreach (ItemService::CONDITIONS as $c): ?>
          <label class="flex items-center gap-2 rounded-xl bg-slate-50 px-3 py-2 text-sm ring-1 ring-slate-200">
            <input type="radio" name="condition" value="<?= $c ?>" class="accent-primary" <?= $cond === $c ? 'checked' : '' ?>> <?= e(__('item.condition.' . $c)) ?>
          </label>
        <?php endforeach; ?>
      </div>
    </fieldset>
  </section>

  <details class="card" <?= isset($errors['extended_warranty_expires_on']) ? 'open' : '' ?>>
    <summary class="cursor-pointer font-semibold"><?= e(__('item.warranty_section')) ?></summary>
    <div class="mt-4 space-y-4">
      <div>
        <label class="label" for="wm"><?= e(__('item.warranty_months')) ?></label>
        <input class="input" id="wm" type="number" min="0" max="240" name="warranty_months" value="<?= e($val('warranty_months')) ?>" aria-describedby="wm-hint">
        <p class="mt-1 text-xs text-slate-500" id="wm-hint"><?= e(__('item.warranty_months_hint', ['n' => tenant()->defaultWarrantyMonths])) ?></p>
      </div>
      <div>
        <label class="label" for="ext"><?= e(__('item.extended_until')) ?></label>
        <input class="input" id="ext" type="date" name="extended_warranty_expires_on" value="<?= e($val('extended_warranty_expires_on')) ?>"<?= $aria('extended_warranty_expires_on') ?>>
        <?= $err('extended_warranty_expires_on') ?>
      </div>
      <div><label class="label" for="extp"><?= e(__('item.extended_provider')) ?></label><input class="input" id="extp" name="extended_warranty_provider" maxlength="120" value="<?= e($val('extended_warranty_provider')) ?>"></div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="label" for="sp"><?= e(__('item.support_phone')) ?></label><input class="input" id="sp" type="tel" name="manufacturer_support_phone" maxlength="30" value="<?= e($val('manufacturer_support_phone')) ?>"></div>
        <div><label class="label" for="su"><?= e(__('item.support_url')) ?></label><input class="input" id="su" name="manufacturer_support_url" maxlength="255" value="<?= e($val('manufacturer_support_url')) ?>"></div>
      </div>
      <?php if ($editing): ?>
        <div>
          <label class="label" for="status"><?= e(__('item.status')) ?></label>
          <select class="input" id="status" name="status">
            <?php foreach (ItemService::STATUSES as $s): ?><option value="<?= $s ?>" <?= ($v['status'] ?? 'active') === $s ? 'selected' : '' ?>><?= e(__('item.status.' . $s)) ?></option><?php endforeach; ?>
          </select>
        </div>
      <?php endif; ?>
      <div><label class="label" for="notes"><?= e(__('item.notes')) ?></label><textarea class="input" id="notes" name="notes" rows="3" maxlength="2000"><?= e($val('notes')) ?></textarea></div>
    </div>
  </details>

  <button class="btn-primary w-full"><?= e(__('item.save')) ?></button>
</form>
