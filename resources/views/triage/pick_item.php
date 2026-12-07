<?php
/** Paso 1: ¿qué se ha estropeado? @var array $items */
$this->layout('client', ['title' => __('triage.title')]);
?>
<h1 class="mt-2 text-2xl font-bold"><?= e(__('triage.title')) ?></h1>
<p class="mt-1 text-sm text-slate-600"><?= e(__('triage.step1')) ?></p>

<?php if (count($items) > 8): ?>
  <label class="sr-only" for="q"><?= e(__('triage.search')) ?></label>
  <input id="q" type="search" class="input mt-4" placeholder="<?= e(__('triage.search')) ?>" data-filter-list="#triage-items">
<?php endif; ?>
<ul id="triage-items" class="card mt-4 divide-y divide-slate-100 p-0">
  <?php foreach ($items as $it): ?>
    <li data-filter-text="<?= e(mb_strtolower($it['name'] . ' ' . $it['brand'])) ?>">
      <a href="/averia?articulo=<?= e($it['uuid']) ?>" class="flex items-center justify-between px-5 py-3.5">
        <span class="font-medium"><?= e($it['name']) ?></span><span class="text-slate-400" aria-hidden="true">›</span>
      </a>
    </li>
  <?php endforeach; ?>
  <li><a href="/averia?articulo=ninguno" class="flex items-center justify-between px-5 py-3.5 text-primary">
    <span><?= e(__('triage.other_thing')) ?></span><span aria-hidden="true">›</span></a></li>
</ul>
