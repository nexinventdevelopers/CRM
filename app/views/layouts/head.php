<?php /** Shared <head> contents. @var string|null $title */ ?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($title ?? null) ? $title . ' · ' : '') ?><?= e(setting('company_name', 'Nexinvent') ) ?> CRM</title>
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<meta name="base-path" content="<?= e(base_path()) ?>">
<meta name="icon-sprite" content="<?= e(asset('icons/sprite.svg')) ?>">
<meta name="robots" content="noindex">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='9' fill='%233a50d9'/><text x='16' y='22' font-family='Arial' font-weight='700' font-size='16' text-anchor='middle' fill='white'>N</text></svg>">
<link rel="preload" href="<?= e(url('assets/fonts/inter-400.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<script>
  // Apply the saved / OS theme before first paint to avoid a flash.
  (function () {
    var t = null;
    try { t = localStorage.getItem('crm-theme'); } catch (e) {}
    if (!t) t = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    document.documentElement.setAttribute('data-theme', t);
  })();
</script>
