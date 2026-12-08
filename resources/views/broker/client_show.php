<?php
/**
 * Ficha del cliente para el mediador.
 * @var array $cp @var array $byRoom @var array $byCat @var array $items @var bool $shared @var array $alerts
 * @var array $requests @var array $docs @var array $agents @var bool $isAdmin @var array $premium
 */
use App\Core\I18n\Fmt;
use App\Modules\Items\Services\WarrantyService;
use App\Modules\Vault\VaultService;

$this->layout('broker', ['title' => trim($cp['first_name'] . ' ' . $cp['last_name'])]);
$name = trim($cp['first_name'] . ' ' . $cp['last_name']);
$inv = (int) $cp['inventory_total_cents'];
$ins = (int) $cp['contents_insured_cents'];
$pct = $ins > 0 ? (int) round($inv * 100 / $ins) : null;
$wa = whatsapp_url($cp['whatsapp'] ?: $cp['phone'], __('triage.wa_reply', ['name' => $cp['first_name']]));
?>
<a href="/gestion/clientes" class="text-sm text-slate-500">← <?= e(__('broker.nav.clients')) ?></a>
<div class="mt-2 flex flex-wrap items-start justify-between gap-4">
  <div>
    <h1 class="text-2xl font-bold"><?= e($name) ?></h1>
    <p class="text-sm text-slate-500"><?= e($cp['email']) ?><?= $cp['phone'] ? ' · ' . e($cp['phone']) : '' ?> · <?= e(__('broker.col.since')) ?> <?= e(Fmt::date($cp['created_at'])) ?></p>
  </div>
  <div class="flex flex-wrap gap-2">
    <?php if ($wa): ?><a class="btn-whatsapp px-4 py-2 text-sm" href="<?= e($wa) ?>" target="_blank" rel="noopener"><?= e(__('home.whatsapp')) ?></a><?php endif; ?>
    <?php if ($cp['phone']): ?><a class="btn-secondary px-4 py-2 text-sm" href="tel:<?= e($cp['phone']) ?>"><?= e(__('home.call')) ?></a><?php endif; ?>
    <?php if ($shared && $cp['inventory_items_count'] > 0): ?><a class="btn-secondary px-4 py-2 text-sm" href="/gestion/clientes/<?= (int) $cp['id'] ?>/informe.pdf">📄 PDF</a><?php endif; ?>
  </div>
</div>

<?php foreach ($alerts as $a): ?>
  <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl p-4 <?= $a['level'] === 'critical' ? 'bg-red-50 ring-1 ring-red-200' : 'bg-amber-50 ring-1 ring-amber-200' ?>">
    <p class="text-sm"><strong>⚠️ <?= e(__('broker.alert.' . $a['level'])) ?>:</strong>
      <?= e(__('broker.alert_text.' . $a['kind'], ['inv' => money($a['inventoried_cents'], 'EUR', false), 'ins' => money($a['insured_cents'], 'EUR', false), 'pct' => (int) round((float) $a['ratio_pct'])])) ?></p>
    <form method="post" action="/gestion/infraseguro/<?= (int) $a['id'] ?>" class="flex flex-wrap items-center gap-2">
      <?= csrf_field() ?><input type="hidden" name="back" value="client"><input type="hidden" name="client_id" value="<?= (int) $cp['id'] ?>">
      <?php if ($a['status'] === 'open'): ?><button name="action" value="contacted" class="btn-secondary px-3 py-1.5 text-xs"><?= e(__('broker.ui.contacted')) ?></button><?php endif; ?>
      <input class="input w-28 py-1.5 text-xs" name="premium" inputmode="decimal" placeholder="<?= e(__('broker.ui.premium_ph')) ?>" aria-label="<?= e(__('broker.ui.premium_ph')) ?>">
      <button name="action" value="converted" class="btn-primary px-3 py-1.5 text-xs"><?= e(__('broker.ui.converted')) ?></button>
      <button name="action" value="dismissed" class="px-2 text-xs text-slate-500 underline"><?= e(__('broker.ui.dismissed')) ?></button>
    </form>
  </div>
<?php endforeach; ?>

<div class="mt-6 grid gap-6 lg:grid-cols-3">
  <div class="space-y-6 lg:col-span-2">
    <section class="grid gap-4 sm:grid-cols-3">
      <div class="card"><p class="text-sm text-slate-500"><?= e(__('broker.inventory')) ?></p><p class="mt-1 text-xl font-bold tabular-nums"><?= e(money($inv, 'EUR', false)) ?></p></div>
      <div class="card"><p class="text-sm text-slate-500"><?= e(__('broker.col.insured')) ?></p><p class="mt-1 text-xl font-bold tabular-nums"><?= e($ins ? money($ins, 'EUR', false) : '—') ?></p></div>
      <div class="card"><p class="text-sm text-slate-500"><?= e(__('broker.coverage')) ?></p><p class="mt-1 text-xl font-bold tabular-nums <?= $pct !== null && $pct >= 90 ? 'text-red-600' : '' ?>"><?= $pct !== null ? $pct . ' %' : '—' ?></p></div>
    </section>

    <section class="card">
      <h2 class="font-semibold"><?= e(__('broker.by_room')) ?></h2>
      <?php if (!$byRoom): ?><p class="mt-2 text-sm text-slate-500"><?= e(__('broker.no_items')) ?></p><?php else: ?>
      <table class="mt-2 w-full text-sm"><tbody class="divide-y divide-slate-100">
        <?php foreach ($byRoom as $row): ?>
          <tr><td class="py-2"><?= e($row['home'] ?: __('inventory.unassigned')) ?><?= $row['room'] !== '' ? ' · ' . e($row['room']) : '' ?></td><td class="py-2 text-right text-slate-500"><?= (int) $row['n'] ?></td><td class="py-2 text-right tabular-nums"><?= e(money($row['total'], 'EUR', false)) ?></td></tr>
        <?php endforeach; ?>
      </tbody></table>
      <?php endif; ?>
    </section>

    <section class="card">
      <h2 class="font-semibold"><?= e(__('broker.by_category')) ?></h2>
      <table class="mt-2 w-full text-sm"><tbody class="divide-y divide-slate-100">
        <?php foreach ($byCat as $row): ?>
          <tr><td class="py-2"><?= e($row['label']) ?><?= $row['valuable'] ? ' 💎' : '' ?><?php if ($row['hint']): ?><p class="text-xs text-emerald-700">💡 <?= e($row['hint']) ?></p><?php endif; ?></td>
              <td class="py-2 text-right text-slate-500"><?= (int) $row['n'] ?></td><td class="py-2 text-right tabular-nums"><?= e(money($row['total'], 'EUR', false)) ?></td></tr>
        <?php endforeach; ?>
      </tbody></table>
    </section>

    <section class="card">
      <h2 class="font-semibold"><?= e(__('broker.items_detail')) ?></h2>
      <?php if (!$shared): ?>
        <p class="mt-2 rounded-xl bg-slate-50 p-3 text-sm text-slate-600">🔒 <?= e(__('broker.not_shared')) ?></p>
      <?php elseif (!$items): ?>
        <p class="mt-2 text-sm text-slate-500"><?= e(__('broker.no_items')) ?></p>
      <?php else: ?>
        <table class="mt-2 w-full text-sm"><tbody class="divide-y divide-slate-100">
          <?php foreach ($items as $it): $w = WarrantyService::status($it['effective_warranty_until']); ?>
            <tr><td class="py-2"><?= e($it['name']) ?><?= (int) $it['quantity'] > 1 ? ' ×' . (int) $it['quantity'] : '' ?><p class="text-xs text-slate-500"><?= e(trim(($it['brand'] ?? '') . ' ' . ($it['model'] ?? ''))) ?></p></td>
                <td class="py-2 text-xs text-slate-500"><?= e(__('item.warranty_short.' . $w['state'], ['days' => $w['days'] ?? 0])) ?></td>
                <td class="py-2 text-right tabular-nums"><?= e(money((int) $it['value_cents'] * (int) $it['quantity'], 'EUR', false)) ?></td></tr>
          <?php endforeach; ?>
        </tbody></table>
      <?php endif; ?>
    </section>

    <section class="card">
      <h2 class="font-semibold"><?= e(__('broker.nav.requests')) ?></h2>
      <?php if (!$requests): ?><p class="mt-2 text-sm text-slate-500"><?= e(__('triage.none')) ?></p><?php else: ?>
        <ul class="mt-2 divide-y divide-slate-100 text-sm">
          <?php foreach ($requests as $q): ?>
            <li><a class="flex justify-between py-2 hover:text-primary" href="/gestion/solicitudes/<?= e($q['uuid']) ?>"><span><?= e($q['item_name'] ?? __('triage.no_item')) ?> · <?= e(__('triage.cause.' . $q['cause'])) ?></span><span class="text-slate-500"><?= e(__('triage.status.' . $q['status'])) ?> · <?= e(Fmt::date($q['created_at'])) ?></span></a></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
  </div>

  <aside class="space-y-6">
    <?php if ($premium['state'] !== 'none'): ?>
      <section class="card">
        <h2 class="font-semibold">⭐ <?= e(__('premium.title')) ?></h2>
        <p class="mt-1 text-sm <?= $premium['state'] === 'active' ? 'text-slate-600' : 'text-red-700' ?>">
          <?= e(__($premium['state'] === 'active' ? 'voucher.ends_on' : 'voucher.ended_on', ['date' => \App\Core\I18n\Fmt::date($premium['ends_on'])])) ?>
          <?php if ($premium['sponsor']): ?> · <?= e(__('premium.gift_of', ['sponsor' => $premium['sponsor']])) ?><?php endif; ?>
        </p>
        <form method="post" action="/gestion/clientes/<?= (int) $cp['id'] ?>/renovar" class="mt-3">
          <?= csrf_field() ?>
          <button class="btn-secondary w-full px-3 py-2 text-sm">↻ <?= e(__('voucher.renew12')) ?></button>
        </form>
      </section>
    <?php endif; ?>
    <form method="post" action="/gestion/clientes/<?= (int) $cp['id'] ?>/poliza" class="card space-y-3">
      <?= csrf_field() ?>
      <h2 class="font-semibold"><?= e(__('broker.policy_data')) ?></h2>
      <div><label class="label" for="pi"><?= e(__('broker.policy_insurer')) ?></label><input class="input" id="pi" name="policy_insurer" maxlength="120" value="<?= e($cp['policy_insurer']) ?>"></div>
      <div><label class="label" for="pn"><?= e(__('broker.policy_number')) ?></label><input class="input" id="pn" name="policy_number" maxlength="60" value="<?= e($cp['policy_number']) ?>"></div>
      <div><label class="label" for="pr"><?= e(__('broker.policy_renewal')) ?></label><input class="input" id="pr" type="date" name="policy_renewal_date" value="<?= e($cp['policy_renewal_date']) ?>"></div>
      <div><label class="label" for="ci"><?= e(__('broker.contents_insured')) ?></label><input class="input" id="ci" inputmode="decimal" name="contents_insured" value="<?= e(money_input($cp['contents_insured_cents'])) ?>"></div>
      <div><label class="label" for="vl"><?= e(__('broker.valuables_limit')) ?></label><input class="input" id="vl" inputmode="decimal" name="valuables_limit" value="<?= e(money_input($cp['valuables_limit_cents'])) ?>"></div>
      <div><label class="label" for="bi"><?= e(__('broker.building_insured')) ?></label><input class="input" id="bi" inputmode="decimal" name="building_insured" value="<?= e(money_input($cp['building_insured_cents'])) ?>"></div>
      <div><label class="label" for="er"><?= e(__('broker.external_ref')) ?></label><input class="input" id="er" name="external_ref" maxlength="60" value="<?= e($cp['external_ref']) ?>"></div>
      <?php if ($isAdmin): ?>
        <div><label class="label" for="ag"><?= e(__('broker.col.agent')) ?></label>
          <select class="input" id="ag" name="agent_user_id"><option value="0">—</option>
            <?php foreach ($agents as $ag): ?><option value="<?= (int) $ag['id'] ?>" <?= (int) $cp['agent_user_id'] === (int) $ag['id'] ? 'selected' : '' ?>><?= e(trim($ag['first_name'] . ' ' . $ag['last_name'])) ?></option><?php endforeach; ?>
          </select></div>
      <?php endif; ?>
      <div><label class="label" for="ni"><?= e(__('broker.notes_internal')) ?></label><textarea class="input" id="ni" name="notes_internal" rows="3"><?= e($cp['notes_internal']) ?></textarea></div>
      <button class="btn-primary w-full"><?= e(__('item.save')) ?></button>
    </form>

    <section class="card" id="documentos">
      <h2 class="font-semibold"><?= e(__('nav.vault')) ?></h2>
      <?php if ($docs): ?>
        <ul class="mt-2 divide-y divide-slate-100 text-sm">
          <?php foreach ($docs as $d): ?>
            <li class="py-2"><a class="text-primary hover:underline" href="/f/<?= e($d['file_uuid']) ?>" target="_blank" rel="noopener"><?= e($d['title']) ?></a>
              <p class="text-xs text-slate-500"><?= e(__('vault.category.' . $d['category'])) ?><?= $d['expires_on'] ? ' · ' . e(__('vault.expires', ['date' => Fmt::date($d['expires_on'])])) : '' ?></p></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
      <form method="post" action="/gestion/clientes/<?= (int) $cp['id'] ?>/documentos" enctype="multipart/form-data" class="mt-3 space-y-2">
        <?= csrf_field() ?>
        <input class="block w-full text-xs text-slate-600 file:mr-2 file:rounded-lg file:border-0 file:bg-slate-100 file:px-2 file:py-1.5" type="file" name="file" required accept="application/pdf,image/*" aria-label="<?= e(__('vault.file')) ?>">
        <?php if ($shared): ?>
          <select class="input py-1.5 text-sm" name="category" aria-label="<?= e(__('vault.type')) ?>"><?php foreach (VaultService::CATEGORIES as $c): ?><option value="<?= $c ?>"><?= e(__('vault.category.' . $c)) ?></option><?php endforeach; ?></select>
        <?php else: ?><input type="hidden" name="category" value="policy"><?php endif; ?>
        <input class="input py-1.5 text-sm" name="title" maxlength="190" placeholder="<?= e(__('vault.title')) ?>" aria-label="<?= e(__('vault.title')) ?>">
        <input class="input py-1.5 text-sm" type="date" name="expires_on" aria-label="<?= e(__('vault.expires_on')) ?>">
        <button class="btn-secondary w-full py-2 text-sm"><?= e(__($shared ? 'vault.add' : 'broker.upload_policy')) ?></button>
      </form>
    </section>
  </aside>
</div>
