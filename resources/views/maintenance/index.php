<?php
/** @var array $tasks @var array $items @var string $selectedItem @var bool $hasOld */
use App\Core\I18n\Fmt;
use App\Modules\Maintenance\MaintenanceService;

$this->layout('client', ['title' => __('maint.title')]);
$openForm = !$tasks || $hasOld || $selectedItem !== '';
?>
<h1 class="mt-2 text-2xl font-bold"><?= e(__('maint.title')) ?></h1>
<p class="mt-1 text-sm text-slate-600"><?= e(__('maint.intro')) ?></p>

<?php if (!$tasks): ?>
  <section class="card mt-5 text-center">
    <p class="text-4xl" aria-hidden="true">🧰</p>
    <p class="mt-2 font-semibold"><?= e(__('maint.empty')) ?></p>
  </section>
<?php else: ?>
  <section class="card mt-5">
    <ul class="divide-y divide-slate-100">
      <?php foreach ($tasks as $t):
          $days = (int) $t['days_left'];
          $cls = $days < 0 ? 'text-red-700' : ($days <= (int) $t['remind_days_before'] ? 'text-amber-700' : 'text-slate-500'); ?>
        <li class="py-3">
          <div class="flex items-start gap-3">
            <div class="min-w-0 flex-1">
              <p class="font-medium"><?= e($t['title']) ?></p>
              <p class="text-xs text-slate-500">
                <?php if ($t['item_name']): ?><a class="text-primary" href="/articulos/<?= e($t['item_uuid']) ?>"><?= e($t['item_name']) ?></a> · <?php endif; ?>
                <?= e($t['recurrence_months'] ? __n('maint.every', (int) $t['recurrence_months'], ['n' => (int) $t['recurrence_months']]) : __('maint.once')) ?>
                <?php if ($t['last_done_on']): ?> · <?= e(__('maint.last_done', ['date' => Fmt::date($t['last_done_on'])])) ?><?php endif; ?>
              </p>
              <p class="mt-0.5 text-sm font-medium <?= $cls ?>">
                <?= e($days < 0 ? __n('maint.overdue', -$days, ['days' => -$days]) : ($days === 0 ? __('maint.today') : __n('maint.due_in', $days, ['days' => $days, 'date' => Fmt::date($t['next_due_on'])]))) ?>
              </p>
              <?php if ($t['description']): ?><p class="mt-1 whitespace-pre-line text-sm text-slate-600"><?= e($t['description']) ?></p><?php endif; ?>
            </div>
            <form method="post" action="/mantenimiento/<?= (int) $t['id'] ?>/borrar" data-confirm="<?= e(__('maint.delete_confirm')) ?>">
              <?= csrf_field() ?>
              <button class="rounded-lg p-2 text-slate-400 hover:bg-red-50 hover:text-red-700" aria-label="<?= e(__('item.delete')) ?>">✕</button>
            </form>
          </div>
          <form method="post" action="/mantenimiento/<?= (int) $t['id'] ?>/hecho" class="mt-2">
            <?= csrf_field() ?>
            <button class="btn-secondary w-full px-3 py-2 text-sm">✓ <?= e(__('maint.mark_done')) ?></button>
          </form>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endif; ?>

<details id="nueva" class="mt-5 rounded-2xl border-2 border-dashed border-primary/30 bg-white p-5" <?= $openForm ? 'open' : '' ?>>
  <summary class="cursor-pointer font-semibold text-primary">+ <?= e(__('maint.add')) ?></summary>
  <form method="post" action="/mantenimiento" class="mt-4 space-y-4">
    <?= csrf_field() ?>
    <div>
      <label class="label" for="mp"><?= e(__('maint.preset')) ?></label>
      <select class="input" id="mp" name="preset" data-maint-preset>
        <option value=""><?= e(__('maint.preset_custom')) ?></option>
        <?php foreach (MaintenanceService::PRESETS as $key => $months): ?>
          <option value="<?= $key ?>" data-title="<?= e(__('maint.preset.' . $key)) ?>" data-months="<?= $months ?>" <?= old('preset') === $key ? 'selected' : '' ?>><?= e(__('maint.preset.' . $key)) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div><label class="label" for="mt"><?= e(__('maint.task_title')) ?></label><input class="input" id="mt" name="title" maxlength="160" value="<?= e(old('title')) ?>" placeholder="<?= e(__('maint.title_ph')) ?>"></div>
    <?php if ($items): ?>
      <div>
        <label class="label" for="mi"><?= e(__('maint.item')) ?></label>
        <select class="input" id="mi" name="item">
          <option value=""><?= e(__('maint.item_none')) ?></option>
          <?php foreach ($items as $it): ?><option value="<?= e($it['uuid']) ?>" <?= $selectedItem === $it['uuid'] ? 'selected' : '' ?>><?= e($it['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
    <?php endif; ?>
    <div class="grid grid-cols-2 gap-3">
      <div><label class="label" for="mr"><?= e(__('maint.recurrence')) ?></label><input class="input" id="mr" type="number" min="0" max="<?= MaintenanceService::MAX_RECURRENCE ?>" name="recurrence_months" value="<?= e(old('recurrence_months')) ?>" placeholder="0"></div>
      <div><label class="label" for="md"><?= e(__('maint.next_due')) ?></label><input class="input" id="md" type="date" name="next_due_on" value="<?= e(old('next_due_on')) ?>"></div>
    </div>
    <p class="-mt-2 text-xs text-slate-500"><?= e(__('maint.recurrence_hint')) ?></p>
    <div><label class="label" for="mn"><?= e(__('maint.remind')) ?></label><input class="input" id="mn" type="number" min="0" max="90" name="remind_days_before" value="<?= e(old('remind_days_before', '7')) ?>"></div>
    <div><label class="label" for="mx"><?= e(__('maint.description')) ?></label><textarea class="input" id="mx" name="description" rows="2" maxlength="500"><?= e(old('description')) ?></textarea></div>
    <button class="btn-primary w-full"><?= e(__('maint.save')) ?></button>
  </form>
</details>
