<?php /** Bare layout for printing a quote / invoice. @var string $content */ ?>
<!doctype html>
<html lang="en">
<head><?= partial('layouts/head', ['title' => $title ?? null]) ?></head>
<body style="padding:24px 16px;background:var(--bg)">
<?= $content ?>
</body>
</html>
