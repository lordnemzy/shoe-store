<?php
// cart.php: shows what's in the cart; lets the shopper change quantities or remove pairs.
// The cart lives in $_SESSION (Cookbook ch. 8.1.2), the table layout is ch. 8.1.3.

require 'includes/init.php';

// --- Handle the cart forms ---------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action    = $_POST['action'] ?? '';
    $productId = (int) ($_POST['product_id'] ?? 0);

    if ($action === 'update') {
        cart_update($pdo, $productId, (int) ($_POST['qty'] ?? 1));
        flash('Cart updated.');
    } elseif ($action === 'remove') {
        cart_remove($productId);
        flash('Removed from your cart.');
    } elseif ($action === 'clear') {
        $_SESSION['cart'] = [];
        flash('Your cart is empty.');
    }
    redirect('cart.php');   // Post/Redirect/Get: refreshing won't resubmit
}

$cart = cart_contents($pdo);
$pageTitle = 'Your cart';
require 'includes/header.php';
?>

<h1>Your cart</h1>

<?php if (count($cart['items']) === 0): ?>
    <p class="empty">Your cart is empty.</p>
    <p><a class="btn" href="index.php">Browse shoes</a></p>
<?php else: ?>
    <table class="cart-table">
        <thead>
            <tr>
                <th>Shoe</th>
                <th>Price</th>
                <th>Qty</th>
                <th>Total</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($cart['items'] as $item): ?>
            <tr>
                <td>
                    <div class="cart-shoe">
                        <img src="<?= e($item['image']) ?>" alt="">
                        <div>
                            <a href="product.php?id=<?= (int) $item['id'] ?>"><strong><?= e($item['name']) ?></strong></a>
                            <small>EU <?= e(format_size($item['size'])) ?> · <?= e(condition_label($item['condition'])) ?></small>
                        </div>
                    </div>
                </td>
                <td data-label="Price"><?= format_price($item['price']) ?></td>
                <td data-label="Qty">
                    <?php if ($item['stock'] > 1): ?>
                        <form method="post" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                            <input type="number" name="qty" value="<?= (int) $item['qty'] ?>" min="1" max="<?= (int) $item['stock'] ?>">
                            <button type="submit" class="btn-small">Update</button>
                        </form>
                    <?php else: ?>
                        <span>1 <small class="note">(last pair)</small></span>
                    <?php endif; ?>
                </td>
                <td data-label="Total"><?= format_price($item['line_total']) ?></td>
                <td>
                    <form method="post" class="inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                        <button type="submit" class="btn-link">Remove</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <th colspan="3">Subtotal</th>
                <th colspan="2"><?= format_price($cart['total']) ?></th>
            </tr>
        </tfoot>
    </table>

    <div class="cart-actions">
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="clear">
            <button type="submit" class="btn-link">Empty cart</button>
        </form>
        <div>
            <a class="link" href="index.php">&larr; Keep shopping</a>
            <button class="btn" disabled title="Checkout arrives in Lesson 5">Checkout (coming soon)</button>
        </div>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
