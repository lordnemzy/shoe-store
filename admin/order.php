<?php
// admin/order.php: one order's full details, and changing its status.

require '../includes/init.php';
require_admin();

$order = find_order($pdo, $_GET['ref'] ?? '');
if (!$order) {
    flash('Order not found.');
    redirect('orders.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $result = update_order_status($pdo, (int) $order['id'], $_POST['status'] ?? '');
    flash($result === 'ok'
        ? 'Order ' . $order['reference'] . ' is now ' . strtolower(ORDER_STATUSES[$_POST['status']]) . '.'
        : $result);
    redirect('order.php?ref=' . urlencode($order['reference']));
}

$pageTitle = 'Order ' . $order['reference'];
require '_header.php';
?>

<p><a class="link" href="orders.php">&larr; All orders</a></p>

<div class="admin-top">
    <div>
        <h1>Order <?= e($order['reference']) ?></h1>
        <p class="muted">Placed <?= e(format_date($order['created_at'])) ?> · last updated <?= e(format_date($order['updated_at'])) ?></p>
    </div>
    <span class="status status-<?= e($order['status']) ?> big"><?= e(ORDER_STATUSES[$order['status']]) ?></span>
</div>

<div class="checkout">
    <div class="product-form">
        <h2>Items</h2>
        <table class="cart-table">
            <tbody>
            <?php foreach ($order['items'] as $item): ?>
                <tr>
                    <td>
                        <strong><?= e($item['product_name']) ?></strong>
                        <small>EU <?= e(format_size($item['size'])) ?> · <?= (int) $item['quantity'] ?> × <?= format_price($item['unit_price']) ?>
                            <?= $item['product_id'] === null ? ' · product since deleted' : '' ?></small>
                    </td>
                    <td data-label="Total"><?= format_price($item['unit_price'] * $item['quantity']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr><td>Subtotal</td><td><?= format_price($order['subtotal']) ?></td></tr>
                <tr><td>Delivery</td><td><?= format_price($order['delivery_fee']) ?></td></tr>
                <tr><th>Total</th><th><?= format_price($order['total']) ?></th></tr>
            </tfoot>
        </table>
        <p class="muted">Payment: <?= e(PAYMENT_METHODS[$order['payment_method']]) ?></p>
    </div>

    <aside class="summary">
        <h2>Customer</h2>
        <p><strong><?= e($order['customer_name']) ?></strong><br>
            <a class="link" href="mailto:<?= e($order['email']) ?>"><?= e($order['email']) ?></a><br>
            <a class="link" href="tel:<?= e($order['phone']) ?>"><?= e($order['phone']) ?></a></p>
        <h2>Deliver to</h2>
        <p><?= e($order['address']) ?><br><?= e($order['city']) ?>, <?= e($order['state']) ?></p>
        <?php if ($order['notes']): ?>
            <h2>Notes</h2>
            <p><?= nl2br(e($order['notes'])) ?></p>
        <?php endif; ?>

        <h2>Status</h2>
        <?php if ($order['status'] === 'cancelled'): ?>
            <p class="muted">Cancelled. The shoes went back into stock.</p>
        <?php else: ?>
            <form method="post" class="stack" onsubmit="return this.status.value !== 'cancelled' || confirm('Cancel this order and put the shoes back in stock? This can\'t be undone.');">
                <?= csrf_field() ?>
                <select name="status">
                    <?php foreach (ORDER_STATUSES as $value => $label): ?>
                        <option value="<?= $value ?>" <?= $order['status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn">Update status</button>
            </form>
        <?php endif; ?>
    </aside>
</div>

<?php include '../includes/footer.php'; ?>
