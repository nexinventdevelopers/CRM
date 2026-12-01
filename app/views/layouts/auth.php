<?php /** Minimal layout for sign-in and error pages. @var string $content */
$toastData = \App\Core\Session::getFlash('toast'); ?>
<!doctype html>
<html lang="en">
<head><?= partial('layouts/head', ['title' => $title ?? null]) ?></head>
<body<?= $toastData ? ' data-toast="' . e(json_encode($toastData)) . '"' : '' ?>>
<?= $content ?>
<script type="module" src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
