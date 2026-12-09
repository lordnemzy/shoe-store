<?php
// admin/index.php: list of ALL shoes (including sold out), with Edit and Delete.

require '../includes/init.php';
require '../includes/upload.php';
require_admin();

// --- Delete a shoe ------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    csrf_check();
    $shoe = find_product($pdo, (int) ($_POST['id'] ?? 0));
    if ($shoe) {
        $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$shoe['id']]);
        delete_product_image($shoe['image']);
        flash('Deleted "' . $shoe['name'] . '".');
    }
    redirect('index.php');
}

$products = $pdo->query('SELECT * FROM products ORDER BY created_at DESC, id DESC')->fetchAll();
$inStock  = count(array_filter($products, fn($p) => $p['stock'] > 0));

$pageTitle = 'Products';
require '_header.php';
?>

<div class="admin-top">
    <div>
        <h1>Products</h1>
        <p class="muted"><?= count($products) ?> shoes · <?= $inStock ?> in stock</p>
    </div>
    <a class="btn" href="product-form.php">+ Add a shoe</a>
</div>

<?php if (!$products): ?>
    <p class="empty">No shoes yet. Add your first one!</p>
<?php else: ?>
    <table class="cart-table admin-table">
        <thead>
            <tr><th>Shoe</th><th>Size</th><th>Price</th><th>Stock</th><th></th></tr>
        </thead>
        <tbody>
        <?php foreach ($products as $p): ?>
            <tr class="<?= $p['stock'] < 1 ? 'sold-out' : '' ?>">
                <td>
                    <div class="cart-shoe">
                        <img src="../<?= e($p['image']) ?>" alt="">
                        <div>
                            <strong><?= e($p['name']) ?></strong>
                            <small><?= e($p['brand']) ?> · <?= e(condition_label($p['condition'])) ?></small>
                        </div>
                    </div>
                </td>
                <td data-label="Size">EU <?= e(format_size($p['size'])) ?></td>
                <td data-label="Price"><?= format_price($p['price']) ?></td>
                <td data-label="Stock"><?= $p['stock'] > 0 ? (int) $p['stock'] : '<span class="tag">Sold out</span>' ?></td>
                <td>
                    <div class="row-actions">
                        <a class="btn-small" href="product-form.php?id=<?= (int) $p['id'] ?>">Edit</a>
                        <form method="post" onsubmit="return confirm('Delete this shoe for good?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                            <button type="submit" class="btn-link">Delete</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
