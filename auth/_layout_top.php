<?php
// auth/_layout_top.php — uses M3's shared header if it exists, otherwise a simple fallback.
// Either way, the M2 stylesheet (assets/auth.css) is loaded so the pages match the wireframes.
$__header = __DIR__ . '/../includes/header.php';
$__css    = auth_url('assets/auth.css');
if (is_file($__header)) {
    // M3's header builds its CSS/link paths from $basePath. Our pages are one folder down (auth/).
    $basePath = $basePath ?? '..';
    include $__header;
    echo '<link rel="stylesheet" href="' . e($__css) . '">' . "\n";
    return;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(($pageTitle ?? '') . ' | Sarawakian Roots') ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="<?= e($__css) ?>">
</head>
<body>
