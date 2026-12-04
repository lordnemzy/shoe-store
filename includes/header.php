<?php
// header.php — the top of every page (Cookbook ch. 1.8: include & require).
// Pages set $pageTitle before requiring this file.
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';
$pageTitle = $pageTitle ?? STORE_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="site-header">
    <a class="logo" href="index.php"><?= e(STORE_NAME) ?></a>
    <nav>
        <a href="index.php">Shop</a>
        <a href="#">About</a>
        <a href="#">Cart (0)</a>
    </nav>
</header>
<main class="container">
