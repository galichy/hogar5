<?php
/**
 * Layout de la portada pública del producto (dominio principal).
 * Marca propia de Hogar5, indexable, independiente de la marca del mediador.
 * @var string $content @var string $title @var string $description
 */
use App\Core\I18n\Translator;

$url = rtrim((string) env('APP_URL', ''), '/');
?><!DOCTYPE html>
<html lang="<?= e(Translator::htmlLang()) ?>" class="scroll-smooth">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($description) ?>">
<meta name="theme-color" content="#1F3A5F">
<link rel="canonical" href="<?= e($url . '/') ?>">
<meta property="og:type" content="website">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($description) ?>">
<meta property="og:url" content="<?= e($url . '/') ?>">
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%2064%2064%22%20aria-hidden%3D%22true%22%3E%3Crect%20width%3D%2264%22%20height%3D%2264%22%20rx%3D%2215%22%20fill%3D%22%231F3A5F%22%2F%3E%3Cpath%20d%3D%22M11%2030%2029%2014l18%2016v18a3%203%200%200%201-3%203H14a3%203%200%200%201-3-3z%22%20fill%3D%22%23fff%22%2F%3E%3Crect%20x%3D%2224%22%20y%3D%2237%22%20width%3D%2210%22%20height%3D%2214%22%20rx%3D%222%22%20fill%3D%22%23C9D8EC%22%2F%3E%3Ccircle%20cx%3D%2247%22%20cy%3D%2247%22%20r%3D%2214%22%20fill%3D%22%2316294A%22%2F%3E%3Ccircle%20cx%3D%2247%22%20cy%3D%2247%22%20r%3D%2211.5%22%20fill%3D%22%2314A873%22%2F%3E%3Ctext%20x%3D%2247%22%20y%3D%2252.5%22%20font-family%3D%22Arial%2Csans-serif%22%20font-weight%3D%22700%22%20font-size%3D%2215%22%20fill%3D%22%23fff%22%20text-anchor%3D%22middle%22%3E5%3C%2Ftext%3E%3C%2Fsvg%3E">
<link rel="stylesheet" href="<?= e(asset('app.css')) ?>">
<style>:root{--c-primary:31 58 95;--c-accent:20 168 115}</style>
<script src="<?= e(asset('app.js')) ?>" defer></script>
</head>
<body class="bg-white text-slate-800 antialiased">
<?= $content ?>
</body>
</html>
