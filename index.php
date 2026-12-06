<?php
// index.php: the home page / shop catalog.
// Lesson 2: shoes now come from the MySQL database instead of an array.

$pageTitle = 'Shop';
require 'includes/header.php';
require 'includes/db.php';        // gives us $pdo, the database connection

// --- Brand filter (?brand=Nike in the address bar) -------------------
// $_GET holds values from the URL, just like $_POST holds form values (ch. 1.7).
$brand = trim($_GET['brand'] ?? '');

if ($brand !== '') {
    // PREPARED STATEMENT: the ? is a placeholder. The value is sent separately,
    // so whatever someone types in the URL can never change our SQL.
    // This is what protects you from "SQL injection" attacks.
    $stmt = $pdo->prepare('SELECT * FROM products WHERE brand = ? AND stock > 0 ORDER BY created_at DESC');
    $stmt->execute([$brand]);
} else {
    $stmt = $pdo->query('SELECT * FROM products WHERE stock > 0 ORDER BY created_at DESC');
}
$products = $stmt->fetchAll();

// All brands we stock, for the filter buttons.
$brands = $pdo->query('SELECT DISTINCT brand FROM products WHERE stock > 0 ORDER BY brand')
              ->fetchAll(PDO::FETCH_COLUMN);
?>

<section class="hero">
    <h1><?= e(STORE_NAME) ?></h1>
    <p><?= e(STORE_TAGLINE) ?></p>
</section>

<nav class="filters">
    <a href="index.php" class="<?= $brand === '' ? 'active' : '' ?>">All</a>
    <?php foreach ($brands as $b): ?>
        <a href="index.php?brand=<?= urlencode($b) ?>" class="<?= $b === $brand ? 'active' : '' ?>"><?= e($b) ?></a>
    <?php endforeach; ?>
</nav>

<h2><?= count($products) ?> <?= count($products) === 1 ? 'pair' : 'pairs' ?> available</h2>

<?php if (count($products) === 0): ?>
    <p class="empty">No shoes here right now. Check back soon!</p>
<?php endif; ?>

<div class="grid">
    <?php foreach ($products as $shoe): ?>
        <article class="card">
            <img src="<?= e($shoe['image']) ?>" alt="<?= e($shoe['name']) ?>">
            <div class="card-body">
                <p class="brand"><?= e($shoe['brand']) ?></p>
                <h3><?= e($shoe['name']) ?></h3>
                <p class="meta">
                    EU <?= e(rtrim(rtrim($shoe['size'], '0'), '.')) ?> · <?= e(condition_label($shoe['condition'])) ?>
                </p>
                <p class="price"><?= format_price($shoe['price']) ?></p>
            </div>
        </article>
    <?php endforeach; ?>
</div>

<?php include 'includes/footer.php'; ?>
