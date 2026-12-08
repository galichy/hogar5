<?php
/** @var int $status @var string $detail */
use App\Core\App;

$known = [403, 404, 405, 419, 429, 500, 503];
$msg = __('error.' . (in_array($status, $known, true) ? $status : 500));
if (App::$tenant === null): ?>
<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= (int) $status ?></title></head>
<body style="font-family:system-ui;max-width:28rem;margin:4rem auto;padding:0 1rem;text-align:center;color:#334155">
<h1 style="font-size:3rem;margin:0"><?= (int) $status ?></h1><p><?= e($msg) ?></p></body></html>
<?php return; endif;
$this->layout('guest', ['title' => (string) $status]); ?>
<div class="card text-center">
  <p class="text-5xl font-bold text-primary"><?= (int) $status ?></p>
  <p class="mt-3 text-slate-700"><?= e($msg) ?></p>
  <?php if ($detail !== '' && env('APP_DEBUG', false)): ?><pre class="mt-4 overflow-x-auto rounded bg-slate-100 p-3 text-left text-xs"><?= e($detail) ?></pre><?php endif; ?>
  <a href="/" class="btn-secondary mt-6 w-full"><?= e(__('error.back')) ?></a>
</div>
