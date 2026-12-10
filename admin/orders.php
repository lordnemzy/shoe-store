<?php
// admin/orders.php: every order, newest first, with a status filter.

require '../includes/init.php';
require_admin();

$status = $_GET['status'] ?? '';
if ($status !== '' && !isset(ORDER_STATUSES[$status])) {
    $status = '';
}

if ($status !== '') {
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE status = ? ORDER BY created_at DESC, id DESC');
    $stmt->execute([$status]);
} else {
    $stmt = $pdo->query('SELECT * FROM orders ORDER BY created_at DESC, id DESC');
}
$orders = $stmt->fetchAll();

// How many orders in each status, for the filter buttons.
// GROUP BY makes MySQL count per status in one query: ['pending' => 3, 'paid' => 1, ...]
$counts = $pdo->query('SELECT status, COUNT(*) FROM orders GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);

$pageTitle = 'Orders';
require '_header.php';
?>

<div class="admin-top">
    <div>
        <h1>Orders</h1>
        <p class="muted"><?= array_sum($counts) ?> orders · <?= (int) ($counts['pending'] ?? 0) ?> waiting for payment or confirmation</p>
    </div>
</div>

<nav class="filters">
    <a href="orders.php" class="<?= $status === '' ? 'active' : '' ?>">All</a>
    <?php foreach (ORDER_STATUSES as $value => $label): ?>
        <a href="orders.php?status=<?= $value ?>" class="<?= $status === $value ? 'active' : '' ?>">
            <?= e($label) ?> (<?= (int) ($counts[$value] ?? 0) ?>)
        </a>
    <?php endforeach; ?>
</nav>

<?php if (!$orders): ?>
    <p class="empty">No orders <?= $status ? 'with this status ' : '' ?>yet.</p>
<?php else: ?>
    <table class="cart-table admin-table">
        <thead>
            <tr><th>Order</th><th>Customer</th><th>Total</th><th>Payment</th><th>Status</th></tr>
        </thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
            <tr>
                <td>
                    <a class="link" href="order.php?ref=<?= urlencode($o['reference']) ?>"><strong><?= e($o['reference']) ?></strong></a>
                    <small><?= e(format_date($o['created_at'])) ?></small>
                </td>
                <td data-label="Customer"><?= e($o['customer_name']) ?><small><?= e($o['city']) ?>, <?= e($o['state']) ?></small></td>
                <td data-label="Total"><?= format_price($o['total']) ?></td>
                <td data-label="Payment"><?= e(PAYMENT_METHODS[$o['payment_method']]) ?></td>
                <td data-label="Status"><span class="status status-<?= e($o['status']) ?>"><?= e(ORDER_STATUSES[$o['status']]) ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
