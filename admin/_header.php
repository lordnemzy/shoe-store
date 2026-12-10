<?php
// admin/_header.php: top of every admin page.
// Admin pages live in the admin/ folder, so links to the shop start with ../
if (!function_exists('is_admin')) {
    exit;   // opened directly in the browser instead of through an admin page
}
$pageTitle = $pageTitle ?? 'Admin';
$flashMessage = flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= e($pageTitle) ?> · <?= e(STORE_NAME) ?> Admin</title>
    <link rel="stylesheet" href="<?= e(asset('assets/css/style.css', '../')) ?>">
</head>
<body class="admin">
<header class="site-header">
    <a class="logo" href="index.php"><?= e(STORE_NAME) ?> <span class="badge">Admin</span></a>
    <nav>
        <a href="../index.php" target="_blank">View shop ↗</a>
        <?php if (is_admin()): ?>
            <a href="orders.php">Orders</a>
            <a href="index.php">Products</a>
            <a href="product-form.php">+ Add shoe</a>
            <a href="system.php">System check</a>
            <form method="post" action="logout.php" class="nav-form">
                <?= csrf_field() ?>
                <button type="submit">Log out (<?= e($_SESSION['admin_name']) ?>)</button>
            </form>
        <?php endif; ?>
    </nav>
</header>
<main class="container">
<?php if ($flashMessage): ?>
    <div class="flash"><?= e($flashMessage) ?></div>
<?php endif; ?>
