<?php
/** @var array $req @var array $photos @var string $shareUrl */
use App\Core\I18n\Fmt;
use App\Modules\Triage\Services\TriageService;

$this->layout('broker', ['title' => __('broker.nav.requests')]);
$name = trim($req['first_name'] . ' ' . $req['last_name']);
$wa = whatsapp_url($req['phone'], __('triage.wa_reply', ['name' => $req['first_name']]));
?>
<a href="/gestion/solicitudes" class="text-sm text-slate-500">← <?= e(__('broker.nav.requests')) ?></a>
<div class="mt-2 grid gap-6 lg:grid-cols-3">
  <section class="card lg:col-span-2">
    <p class="text-sm text-slate-500"><?= e(Fmt::date($req['created_at'])) ?> · <?= e(__('triage.cause.' . $req['cause'])) ?></p>
    <h1 class="mt-1 text-2xl font-bold"><a class="hover:underline" href="/gestion/clientes/<?= (int) $req['client_id'] ?>"><?= e($name) ?></a></h1>
    <p class="mt-1 text-slate-600"><?= e($req['item_name'] ?? __('triage.no_item')) ?><?= $req['item_brand'] ? ' · ' . e($req['item_brand'] . ' ' . $req['item_model']) : '' ?></p>
    <?php if ($req['description']): ?><p class="mt-4 whitespace-pre-line rounded-xl bg-slate-50 p-4"><?= e($req['description']) ?></p><?php endif; ?>
    <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
      <div><dt class="text-slate-500"><?= e(__('triage.warranty')) ?></dt><dd class="font-medium"><?= e(__('triage.warranty_state.' . $req['warranty_state'], ['date' => $req['item_warranty_until'] ? Fmt::date($req['item_warranty_until']) : ''])) ?></dd></div>
      <div><dt class="text-slate-500"><?= e(__('triage.policy')) ?></dt><dd class="font-medium"><?= e(trim(($req['policy_insurer'] ?? '') . ' ' . ($req['policy_number'] ?? '')) ?: '—') ?></dd></div>
      <div><dt class="text-slate-500"><?= e(__('item.serial')) ?></dt><dd class="font-medium"><?= e($req['item_serial'] ?? '—') ?></dd></div>
      <div><dt class="text-slate-500"><?= e(__('item.purchase_date')) ?></dt><dd class="font-medium"><?= e($req['item_purchase_date'] ? Fmt::date($req['item_purchase_date']) : '—') ?></dd></div>
    </dl>
    <?php if ($photos): ?>
      <div class="mt-5 grid grid-cols-3 gap-3">
        <?php foreach ($photos as $p): ?><a href="/f/<?= e($p['uuid']) ?>" target="_blank" rel="noopener"><img src="/f/<?= e($p['uuid']) ?>?t=1" alt="" class="aspect-square w-full rounded-xl object-cover"></a><?php endforeach; ?>
      </div>
    <?php endif; ?>
    <?php if ($req['receipt_file_uuid']): ?><a class="btn-secondary mt-5" href="/f/<?= e($req['receipt_file_uuid']) ?>" target="_blank" rel="noopener">🧾 <?= e(__('item.view_receipt')) ?></a><?php endif; ?>
  </section>
  <aside class="space-y-4">
    <form method="post" class="card space-y-4">
      <?= csrf_field() ?>
      <div>
        <label class="label" for="st"><?= e(__('broker.col.status')) ?></label>
        <select class="input" id="st" name="status">
          <?php foreach (TriageService::STATUSES as $s): ?><option value="<?= $s ?>" <?= $req['status'] === $s ? 'selected' : '' ?>><?= e(__('triage.status.' . $s)) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div><label class="label" for="ref"><?= e(__('triage.claim_ref')) ?></label><input class="input" id="ref" name="insurer_claim_ref" maxlength="60" value="<?= e($req['insurer_claim_ref']) ?>"></div>
      <div><label class="label" for="notes"><?= e(__('triage.notes')) ?></label><textarea class="input" id="notes" name="broker_notes" rows="4"><?= e($req['broker_notes']) ?></textarea></div>
      <button class="btn-primary w-full"><?= e(__('item.save')) ?></button>
    </form>
    <div class="card space-y-2 text-sm">
      <?php if ($wa): ?><a class="btn-whatsapp w-full" href="<?= e($wa) ?>" target="_blank" rel="noopener"><?= e(__('home.whatsapp')) ?></a><?php endif; ?>
      <?php if ($req['phone']): ?><a class="btn-secondary w-full" href="tel:<?= e($req['phone']) ?>"><?= e(__('home.call')) ?> · <?= e($req['phone']) ?></a><?php endif; ?>
      <a class="btn-secondary w-full" href="mailto:<?= e($req['email']) ?>"><?= e($req['email']) ?></a>
      <p class="pt-2 text-xs text-slate-500"><?= e(__('triage.share_link')) ?></p>
      <input class="input text-xs" readonly value="<?= e($shareUrl) ?>" data-select-on-focus aria-label="<?= e(__('triage.share_link')) ?>">
    </div>
  </aside>
</div>
