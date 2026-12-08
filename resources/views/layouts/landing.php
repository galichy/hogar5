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
<meta name="theme-color" content="#1D4ED8">
<link rel="canonical" href="<?= e($url . '/') ?>">
<meta property="og:type" content="website">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($description) ?>">
<meta property="og:url" content="<?= e($url . '/') ?>">
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='16' fill='%231D4ED8'/%3E%3Cpath d='M14 31 32 16l18 15v17a2 2 0 0 1-2 2H16a2 2 0 0 1-2-2z' fill='none' stroke='white' stroke-width='5' stroke-linejoin='round'/%3E%3Ctext x='32' y='45' font-family='Arial' font-weight='700' font-size='18' fill='%23F59E0B' text-anchor='middle'%3E5%3C/text%3E%3C/svg%3E">
<link rel="stylesheet" href="<?= e(asset('app.css')) ?>">
<style>:root{--c-primary:29 78 216;--c-accent:245 158 11}</style>
<script src="<?= e(asset('app.js')) ?>" defer></script>
</head>
<body class="bg-white text-slate-800 antialiased">
<?= $content ?>
</body>
</html>
