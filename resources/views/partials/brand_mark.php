<?php
/** Logotipo del tenant (iniciales sobre su color hasta que suba su logo). @var string $size */
$t = tenant();
$cls = ($size ?? 'md') === 'lg' ? 'h-14 w-14 text-xl rounded-2xl' : 'h-9 w-9 text-sm rounded-xl';
?>
<span class="inline-flex shrink-0 items-center justify-center bg-primary font-bold text-white shadow-sm <?= $cls ?>" aria-hidden="true"><?= e($t->initials()) ?></span>
