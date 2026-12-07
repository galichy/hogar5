<?php
/** @var array $pending */
$this->layout('client', ['title' => __('receipt.new_title')]);
$maxMb = (int) env('UPLOAD_MAX_MB', 15);
?>
<h1 class="mt-2 text-2xl font-bold"><?= e(__('receipt.new_title')) ?></h1>
<p class="mt-1 text-sm text-slate-600"><?= e(__('receipt.new_intro')) ?></p>

<form method="post" action="/tickets" enctype="multipart/form-data" class="mt-5 space-y-3" data-upload-form>
  <?= csrf_field() ?>
  <label class="flex cursor-pointer items-center gap-4 rounded-2xl bg-primary p-5 text-white shadow-lg shadow-primary/20">
    <span class="text-3xl" aria-hidden="true">📷</span>
    <span><span class="block font-semibold"><?= e(__('receipt.take_photo')) ?></span><span class="block text-sm text-white/80"><?= e(__('receipt.take_photo_hint')) ?></span></span>
    <input type="file" name="file" accept="image/*" capture="environment" class="sr-only" data-compress data-autosubmit>
  </label>
  <label class="flex cursor-pointer items-center gap-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
    <span class="text-3xl" aria-hidden="true">📄</span>
    <span><span class="block font-semibold"><?= e(__('receipt.upload_file')) ?></span><span class="block text-sm text-slate-600"><?= e(__('receipt.upload_file_hint', ['mb' => $maxMb])) ?></span></span>
    <input type="file" name="file" accept="image/jpeg,image/png,image/webp,application/pdf" class="sr-only" data-compress data-autosubmit>
  </label>
  <p class="hidden rounded-xl bg-slate-100 px-4 py-3 text-center text-sm text-slate-700" data-upload-status role="status"><?= e(__('receipt.uploading')) ?></p>
  <noscript><button class="btn-primary w-full"><?= e(__('receipt.send')) ?></button></noscript>
</form>

<a href="/articulos/nuevo" class="mt-3 flex items-center gap-4 rounded-2xl border-2 border-dashed border-slate-300 bg-white p-5">
  <span class="text-3xl" aria-hidden="true">✍️</span>
  <span><span class="block font-semibold"><?= e(__('receipt.manual')) ?></span><span class="block text-sm text-slate-600"><?= e(__('receipt.manual_hint')) ?></span></span>
</a>

<?php if ($pending): ?>
  <section class="card mt-6">
    <h2 class="font-semibold"><?= e(__('receipt.pending')) ?></h2>
    <ul class="mt-2 divide-y divide-slate-100">
      <?php foreach ($pending as $p): ?>
        <li><a href="/tickets/<?= (int) $p['id'] ?>" class="flex justify-between py-2.5 text-sm">
          <span><?= e($p['merchant_name'] ?: __('receipt.untitled')) ?> · <span class="text-slate-500"><?= e(\App\Core\I18n\Fmt::date($p['created_at'])) ?></span></span>
          <span class="font-medium text-primary"><?= e(__('receipt.status.' . $p['status'])) ?> →</span>
        </a></li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endif; ?>
