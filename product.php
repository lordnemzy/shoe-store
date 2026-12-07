<?php
// product.php: one shoe's page, e.g. product.php?id=3
// Shows the details and an "Add to cart" form (Cookbook ch. 1.7: forms).

require 'includes/init.php';

// (int) turns whatever is in the URL into a whole number.
// "3" -> 3, "abc" -> 0, "3; DROP TABLE" -> 3. Bad input can't get through.
$id = (int) ($_GET['id'] ?? 0);
$shoe = find_product($pdo, $id);

// --- Handle the "Add to cart" form --------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $shoe) {
    csrf_check();
    $qty = (int) ($_POST['qty'] ?? 1);

    if (cart_add($pdo, $shoe['id'], $qty)) {
        flash('Added ' . $shoe['name'] . ' to your cart.');
        redirect('cart.php');
    }
    flash('Sorry, that pair just sold out.');
    redirect('product.php?id=' . $shoe['id']);
}

// --- Shoe not found: show a proper "404 Not Found" page -----------------
if (!$shoe) {
    http_response_code(404);
    $pageTitle = 'Not found';
    require 'includes/header.php';
    echo '<h1>Shoe not found</h1><p><a class="link" href="index.php">&larr; Back to the shop</a></p>';
    include 'includes/footer.php';
    exit;
}

$inCart  = $_SESSION['cart'][$shoe['id']] ?? 0;
$canAdd  = $shoe['stock'] - $inCart;          // how many more they may add
$pageTitle = $shoe['name'];
require 'includes/header.php';
?>

<p><a class="link" href="index.php">&larr; Back to the shop</a></p>

<div class="product">
    <img src="<?= e($shoe['image']) ?>" alt="<?= e($shoe['name']) ?>">

    <div class="product-info">
        <p class="brand"><?= e($shoe['brand']) ?></p>
        <h1><?= e($shoe['name']) ?></h1>
        <p class="price big"><?= format_price($shoe['price']) ?></p>

        <dl class="specs">
            <dt>Size</dt>      <dd>EU <?= e(format_size($shoe['size'])) ?></dd>
            <dt>Condition</dt> <dd><?= e(condition_label($shoe['condition'])) ?></dd>
            <dt>In stock</dt>  <dd><?= $shoe['stock'] > 0 ? (int) $shoe['stock'] . ($shoe['stock'] == 1 ? ' pair' : ' pairs') : 'Sold out' ?></dd>
        </dl>

        <?php if (!empty($shoe['description'])): ?>
            <p class="description"><?= nl2br(e($shoe['description'])) ?></p>
        <?php endif; ?>

        <?php if ($shoe['stock'] < 1): ?>
            <p class="notice">Sold out.</p>
        <?php elseif ($canAdd < 1): ?>
            <p class="notice">You have every pair we've got in your cart. <a class="link" href="cart.php">View cart</a></p>
        <?php else: ?>
            <form method="post" class="add-form">
                <?= csrf_field() ?>
                <?php if ($canAdd > 1): ?>
                    <label>Qty
                        <input type="number" name="qty" value="1" min="1" max="<?= (int) $canAdd ?>">
                    </label>
                <?php else: ?>
                    <input type="hidden" name="qty" value="1">
                <?php endif; ?>
                <button type="submit" class="btn">Add to cart</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
