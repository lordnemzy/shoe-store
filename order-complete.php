<?php
// order-complete.php: the "thank you" page after placing an order.
//
// It shows a customer's name, phone and address, so it must NOT be
// viewable by anyone who just types in an order number. Only the visitor
// whose session placed the order can see it.

require 'includes/init.php';

$reference = $_GET['ref'] ?? '';
$order = null;
if (in_array($reference, $_SESSION['my_orders'] ?? [], true)) {
    $order = find_order($pdo, $reference);
}

if (!$order) {
    http_response_code(404);
    $pageTitle = 'Order not found';
    require 'includes/header.php';
    echo '<h1>Order not found</h1><p>If you placed an order, check your email for the confirmation.</p>'
       . '<p><a class="link" href="index.php">&larr; Back to the shop</a></p>';
    include 'includes/footer.php';
    exit;
}

$pageTitle = 'Thank you!';
require 'includes/header.php';
?>

<div class="thanks">
    <p class="tick">✓</p>
    <h1>Thank you, <?= e(explode(' ', $order['customer_name'])[0]) ?>!</h1>
    <p>Your order <strong><?= e($order['reference']) ?></strong> is in. We've emailed a copy to <strong><?= e($order['email']) ?></strong>.</p>
</div>

<?php if ($order['payment_method'] === 'bank_transfer'): ?>
    <div class="notice pay-box">
        <h2>Next step: pay by bank transfer</h2>
        <p>Please transfer <strong><?= format_price($order['total']) ?></strong> to:</p>
        <dl class="specs">
            <dt>Bank</dt>           <dd><?= e(BANK_NAME) ?></dd>
            <dt>Account name</dt>   <dd><?= e(BANK_ACCOUNT_NAME) ?></dd>
            <dt>Account number</dt> <dd><?= e(BANK_ACCOUNT_NUMBER) ?></dd>
            <dt>Reference</dt>      <dd><?= e($order['reference']) ?></dd>
        </dl>
        <p>We'll ship as soon as your payment arrives.</p>
    </div>
<?php else: ?>
    <div class="notice pay-box">
        <h2>Pay on delivery</h2>
        <p>Please have <strong><?= format_price($order['total']) ?></strong> ready when your shoes arrive. We'll call <?= e($order['phone']) ?> before delivery.</p>
    </div>
<?php endif; ?>

<div class="product-form order-summary">
    <h2>Order summary</h2>
    <table class="cart-table">
        <tbody>
        <?php foreach ($order['items'] as $item): ?>
            <tr>
                <td><strong><?= e($item['product_name']) ?></strong><small>EU <?= e(format_size($item['size'])) ?> · Qty <?= (int) $item['quantity'] ?></small></td>
                <td data-label="Total"><?= format_price($item['unit_price'] * $item['quantity']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr><td>Delivery</td><td><?= format_price($order['delivery_fee']) ?></td></tr>
            <tr><th>Total</th><th><?= format_price($order['total']) ?></th></tr>
        </tfoot>
    </table>
    <p class="muted">Delivering to <?= e($order['address']) ?>, <?= e($order['city']) ?>, <?= e($order['state']) ?> · Placed <?= e(format_date($order['created_at'])) ?></p>
</div>

<p><a class="btn" href="index.php">Keep shopping</a></p>

<?php include 'includes/footer.php'; ?>
