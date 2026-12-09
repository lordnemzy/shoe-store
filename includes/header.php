<?php
// header.php: the top of every page (Cookbook ch. 1.8: include & require).
// Pages require includes/init.php first, set $pageTitle, then require this file.
require_once __DIR__ . '/init.php';
$pageTitle = $pageTitle ?? STORE_NAME;
$flashMessage = flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · <?= e(STORE_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(asset('assets/css/style.css')) ?>">
</head>
<body>
<header class="site-header">
    <a class="logo" href="index.php"><?= e(STORE_NAME) ?></a>
    <nav>
        <a href="index.php">Shop</a>
        <a href="cart.php">Cart (<?= cart_count() ?>)</a>
    </nav>
</header>
<main class="container">
<?php if ($flashMessage): ?>
    <div class="flash"><?= e($flashMessage) ?></div>
<?php endif; ?>
