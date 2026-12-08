<?php
/** @var array $docs */
use App\Core\I18n\Fmt;
use App\Modules\Items\Services\WarrantyService;
use App\Modules\Vault\VaultService;

$this->layout('client', ['title' => __('nav.vault')]);
$icons = ['policy' => '🛡️', 'receipt_payment' => '💶', 'manual' => '📘', 'warranty' => '📜', 'certificate' => '⚡', 'deed' => '🏠', 'other' => '📄'];
$grouped = [];
foreach ($docs as $d) {
    $grouped[$d['category']][] = $d;
}
?>
<h1 class="mt-2 text-2xl font-bold"><?= e(__('nav.vault')) ?></h1>
<p class="mt-1 text-sm text-slate-600"><?= e(__('vault.intro')) ?></p>

<a href="/mantenimiento" class="card mt-4 flex items-center gap-3">
  <span class="text-2xl" aria-hidden="true">🧰</span>
  <span class="min-w-0 flex-1"><span class="block font-semibold"><?= e(__('maint.title')) ?></span><span class="block text-sm text-slate-600"><?= e(__('maint.vault_link')) ?></span></span>
  <span class="text-slate-400" aria-hidden="true">›</span>
</a>

<?php if (!$docs): ?>
  <section class="card mt-5 text-center">
    <p class="text-4xl" aria-hidden="true">🗄️</p>
    <p class="mt-2 font-semibold"><?= e(__('vault.empty')) ?></p>
  </section>
<?php endif; ?>

<?php foreach ($grouped as $cat => $list): ?>
  <section class="card mt-5">
    <h2 class="font-semibold"><?= $icons[$cat] ?> <?= e(__('vault.category.' . $cat)) ?></h2>
    <ul class="mt-2 divide-y divide-slate-100">
      <?php foreach ($list as $d):
          $w = WarrantyService::status($d['expires_on']); ?>
        <li class="flex items-center gap-3 py-2.5">
          <a href="/f/<?= e($d['file_uuid']) ?>" target="_blank" rel="noopener" class="min-w-0 flex-1">
            <span class="block truncate font-medium text-primary"><?= e($d['title']) ?></span>
            <span class="block text-xs text-slate-500">
              <?= e(Fmt::date($d['created_at'])) ?>
              <?php if ($d['uploader_role'] && $d['uploader_role'] !== 'client'): ?> · <?= e(__('vault.from_broker')) ?><?php endif; ?>
              <?php if ($d['expires_on']): ?> · <span class="<?= $w['state'] === 'expired' ? 'text-red-700' : ($w['state'] === 'expiring' ? 'text-amber-700' : '') ?>"><?= e(__('vault.expires', ['date' => Fmt::date($d['expires_on'])])) ?></span><?php endif; ?>
            </span>
          </a>
          <form method="post" action="/boveda/<?= (int) $d['id'] ?>/borrar" data-confirm="<?= e(__('vault.delete_confirm')) ?>">
            <?= csrf_field() ?>
            <button class="rounded-lg p-2 text-slate-400 hover:bg-red-50 hover:text-red-700" aria-label="<?= e(__('item.delete')) ?>">✕</button>
          </form>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endforeach; ?>

<details class="mt-5 rounded-2xl border-2 border-dashed border-primary/30 bg-white p-5" <?= $docs ? '' : 'open' ?>>
  <summary class="cursor-pointer font-semibold text-primary">+ <?= e(__('vault.add')) ?></summary>
  <form method="post" action="/boveda" enctype="multipart/form-data" class="mt-4 space-y-4">
    <?= csrf_field() ?>
    <div>
      <label class="label" for="vf"><?= e(__('vault.file')) ?></label>
      <input class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:font-medium" id="vf" type="file" name="file" required accept="application/pdf,image/*" data-compress>
    </div>
    <div>
      <label class="label" for="vc"><?= e(__('vault.type')) ?></label>
      <select class="input" id="vc" name="category">
        <?php foreach (VaultService::CATEGORIES as $c): ?><option value="<?= $c ?>"><?= e(__('vault.category.' . $c)) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div><label class="label" for="vt"><?= e(__('vault.title')) ?></label><input class="input" id="vt" name="title" maxlength="190" placeholder="<?= e(__('vault.title_ph')) ?>"></div>
    <div class="grid grid-cols-2 gap-3">
      <div><label class="label" for="ve"><?= e(__('vault.expires_on')) ?></label><input class="input" id="ve" type="date" name="expires_on"></div>
      <div><label class="label" for="vr"><?= e(__('vault.remind')) ?></label><input class="input" id="vr" type="number" min="0" max="365" name="remind_days_before" value="30"></div>
    </div>
    <button class="btn-primary w-full"><?= e(__('vault.save')) ?></button>
  </form>
</details>
