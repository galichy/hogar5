<?php
/**
 * Layout de la portada pública del producto (dominio principal).
 * Marca propia de Hogar5, indexable, independiente de la marca del mediador.
 * @var string $content @var string $title @var string $description
 */
use App\Core\I18n\Translator;
use App\Core\ProductBrand as B;

$url = rtrim((string) env('APP_URL', ''), '/');
$path = $path ?? '/';
$p = B::primary();
$s = B::signal();
?><!DOCTYPE html>
<html lang="<?= e(Translator::htmlLang()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($description) ?>">
<meta name="theme-color" content="<?= e($p) ?>">
<link rel="canonical" href="<?= e($url . $path) ?>">
<meta property="og:type" content="website">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($description) ?>">
<meta property="og:url" content="<?= e($url . $path) ?>">
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<?= rawurlencode(B::logo()) ?>">
<link rel="preload" href="/assets/archivo.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('app.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('landing.css')) ?>">
<style>:root{--c-primary:<?= B::triplet($p) ?>;--c-accent:<?= B::triplet($s) ?>;--brand:<?= $p ?>;--on-brand:<?= B::on($p) ?>;--signal:<?= $s ?>;--on-signal:<?= B::on($s) ?>;--ink:<?= B::INK ?>}</style>
<script src="<?= e(asset('app.js')) ?>" defer></script>
<script src="<?= e(asset('landing.js')) ?>" defer></script>
</head>
<body class="lp<?= $path === '/' ? '' : ' doc' ?>">
<?= $content ?>
</body>
</html>
