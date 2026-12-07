<?php
use App\Core\Session;

foreach (Session::pullFlash() as $f):
    $cls = $f['type'] === 'success'
        ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
        : 'border-red-200 bg-red-50 text-red-800';
?>
<div role="<?= $f['type'] === 'success' ? 'status' : 'alert' ?>" class="mb-4 rounded-xl border px-4 py-3 text-sm <?= $cls ?>"><?= e($f['message']) ?></div>
<?php endforeach; ?>
