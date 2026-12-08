<?php
/** @var array $code @var array<string,string> $errors */
use App\Core\I18n\Translator;

$t = tenant();
$this->layout('guest', ['title' => __('signup.title')]);
$agent = trim(($code['agent_first_name'] ?? '') . ' ' . ($code['agent_last_name'] ?? ''));
$welcome = $t->welcomeText(Translator::locale());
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

<?= $this->partial('signup_form', ['action' => '/alta/' . $code['code'], 'errors' => $errors]) ?>
