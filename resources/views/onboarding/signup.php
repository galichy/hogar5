<?php
/** @var array $code @var array<string,string> $errors */
use App\Core\I18n\Translator;

$t = tenant();
$this->layout('guest', ['title' => __('signup.title')]);
$agent = trim(($code['agent_first_name'] ?? '') . ' ' . ($code['agent_last_name'] ?? ''));
$welcome = $t->welcomeText(Translator::locale());
$err = static fn (string $f): string => isset($errors[$f])
    ? '<p class="mt-1 text-xs text-red-600" id="err-' . $f . '">' . e($errors[$f]) . '</p>' : '';
$aria = static fn (string $f): string => isset($errors[$f]) ? ' aria-invalid="true" aria-describedby="err-' . $f . '"' : '';
?>
<p class="inline-flex items-center gap-1.5 rounded-full bg-accent/20 px-3 py-1 text-xs font-semibold text-slate-800">
  <span aria-hidden="true">🎁</span> <?= e(__('signup.gift', ['brand' => $t->displayName])) ?>
</p>
<h1 class="mt-4 text-3xl font-bold leading-tight"><?= e(__('signup.title')) ?></h1>
<p class="mt-3 text-slate-600"><?= e($welcome ?: __('signup.intro')) ?></p>

<ul class="mt-5 space-y-2 text-sm">
  <?php foreach (['signup.benefit1', 'signup.benefit2', 'signup.benefit3'] as $b): ?>
    <li class="flex items-start gap-2"><svg class="mt-0.5 h-5 w-5 shrink-0 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg><?= e(__($b)) ?></li>
  <?php endforeach; ?>
</ul>

<?php if ($agent !== ''): ?>
  <p class="mt-5 rounded-xl bg-white px-4 py-3 text-sm shadow-sm ring-1 ring-slate-200"><?= e(__('signup.your_agent', ['name' => $agent])) ?></p>
<?php endif; ?>

<form method="post" action="/alta/<?= e($code['code']) ?>" class="card mt-6 space-y-4" novalidate>
  <?= csrf_field() ?>
  <div class="grid grid-cols-2 gap-3">
    <div>
      <label for="first_name" class="label"><?= e(__('signup.first_name')) ?></label>
      <input id="first_name" name="first_name" autocomplete="given-name" required maxlength="80" class="input" value="<?= e(old('first_name')) ?>"<?= $aria('first_name') ?>>
      <?= $err('first_name') ?>
    </div>
    <div>
      <label for="last_name" class="label"><?= e(__('signup.last_name')) ?></label>
      <input id="last_name" name="last_name" autocomplete="family-name" maxlength="120" class="input" value="<?= e(old('last_name')) ?>"<?= $aria('last_name') ?>>
      <?= $err('last_name') ?>
    </div>
  </div>
  <div>
    <label for="email" class="label"><?= e(__('auth.email')) ?></label>
    <input id="email" name="email" type="email" inputmode="email" autocomplete="email" required class="input" value="<?= e(old('email')) ?>"<?= $aria('email') ?>>
    <?= $err('email') ?>
  </div>
  <div>
    <label for="phone" class="label"><?= e(__('signup.phone')) ?></label>
    <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" class="input" value="<?= e(old('phone')) ?>"<?= $aria('phone') ?>>
    <?= $err('phone') ?>
  </div>
  <div>
    <label class="flex items-start gap-3 text-sm">
      <input type="checkbox" name="accept_terms" value="1" class="mt-0.5 h-5 w-5 rounded border-slate-300 text-primary focus:ring-primary" <?= old('accept_terms') ? 'checked' : '' ?><?= $aria('accept_terms') ?>>
      <span><?= str_replace(
          [':terms', ':privacy'],
          ['<a href="/legal/condiciones" class="text-primary underline" target="_blank">' . e(__('signup.terms')) . '</a>',
           '<a href="/legal/privacidad" class="text-primary underline" target="_blank">' . e(__('signup.privacy')) . '</a>'],
          e(__('signup.accept_terms'))
      ) ?></span>
    </label>
    <?= $err('accept_terms') ?>
  </div>
  <label class="flex items-start gap-3 text-sm text-slate-600">
    <input type="checkbox" name="share_inventory" value="1" class="mt-0.5 h-5 w-5 rounded border-slate-300 text-primary focus:ring-primary" <?= old('share_inventory') ? 'checked' : '' ?>>
    <span><?= e(__('signup.share')) ?></span>
  </label>
  <button class="btn-primary w-full text-base"><?= e(__('signup.submit')) ?></button>
  <p class="text-center text-xs text-slate-500"><?= e(__('signup.no_password')) ?></p>
</form>
