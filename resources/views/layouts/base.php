<?php
/** @var string $content @var string|null $title */
use App\Core\App;
use App\Core\I18n\Translator;

$t = App::$tenant;
$pageTitle = isset($title) && $title ? $title . ' · ' . ($t?->displayName ?? '') : ($t?->displayName ?? 'App');
?><!DOCTYPE html>
<html lang="<?= e(Translator::htmlLang()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($pageTitle) ?></title>
<meta name="theme-color" content="<?= e($t?->primaryHex ?? '#0D47A1') ?>">
<meta name="robots" content="noindex">
<link rel="manifest" href="/manifest.webmanifest">
<link rel="icon" href="<?= e($t?->iconUrl('icon.svg') ?? '/icon.svg') ?>" type="image/svg+xml">
<link rel="apple-touch-icon" href="<?= e($t?->iconUrl('icon-192.png') ?? '/icon-192.png') ?>">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="<?= e($t?->displayName ?? '') ?>">
<link rel="stylesheet" href="<?= e(asset('app.css')) ?>">
<style>:root{--c-primary:<?= e($t?->primaryRgb() ?? '13 71 161') ?>;--c-accent:<?= e($t?->accentRgb() ?? '255 179 0') ?>}</style>
<script src="<?= e(asset('app.js')) ?>" defer></script>
</head>
<body class="min-h-full bg-slate-50 text-slate-800 antialiased <?= e($bodyClass ?? '') ?>">
<?= $content ?>
</body>
</html>
