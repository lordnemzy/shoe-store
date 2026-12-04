<?php
// index.php — the home page / shop catalog.

$pageTitle = 'Shop';
require 'includes/header.php';    // require: the page can't work without it
require 'includes/products.php';  // gives us the $products array
?>

<section class="hero">
    <h1><?= e(STORE_NAME) ?></h1>
    <p><?= e(STORE_TAGLINE) ?></p>
</section>

<h2><?= count($products) ?> pairs available</h2>

<div class="grid">
    <?php foreach ($products as $shoe): ?>
        <article class="card">
            <img src="<?= e($shoe['image']) ?>" alt="<?= e($shoe['name']) ?>">
            <div class="card-body">
                <p class="brand"><?= e($shoe['brand']) ?></p>
                <h3><?= e($shoe['name']) ?></h3>
                <p class="meta">
                    EU <?= e($shoe['size']) ?> · <?= e(condition_label($shoe['condition'])) ?>
                </p>
                <p class="price"><?= format_price($shoe['price']) ?></p>
            </div>
        </article>
    <?php endforeach; ?>
</div>

<?php include 'includes/footer.php'; // include: page still loads if it's missing ?>
