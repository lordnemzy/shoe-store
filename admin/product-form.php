<?php
// admin/product-form.php: add a new shoe, or edit one (?id=3).
// One form does both jobs: if there's an id we UPDATE, otherwise we INSERT.

require '../includes/init.php';
require '../includes/upload.php';
require_admin();

const CONDITIONS = ['new', 'used-excellent', 'used-good'];

$id      = (int) ($_GET['id'] ?? 0);
$editing = $id > 0;
$errors  = [];

// Start with empty values (adding) or the shoe's current values (editing).
$shoe = [
    'name' => '', 'brand' => '', 'size' => '', 'condition' => 'new',
    'price' => '', 'stock' => 1, 'description' => '',
    'image' => 'assets/images/placeholder.svg',
];
if ($editing) {
    $shoe = find_product($pdo, $id);
    if (!$shoe) {
        flash('That shoe no longer exists.');
        redirect('index.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    // 1. Read the form (ch. 1.7). Keep what they typed so the form
    //    stays filled in if we have to show errors.
    $shoe['name']        = trim($_POST['name'] ?? '');
    $shoe['brand']       = trim($_POST['brand'] ?? '');
    $shoe['size']        = trim($_POST['size'] ?? '');
    $shoe['condition']   = $_POST['condition'] ?? '';
    $shoe['price']       = trim(str_replace([',', '₦', ' '], '', $_POST['price'] ?? ''));
    $shoe['stock']       = trim($_POST['stock'] ?? '');
    $shoe['description'] = trim($_POST['description'] ?? '');

    // 2. Validate on the server. Browser checks (required, min, max) are only
    //    a convenience, because anyone can switch them off.
    if ($shoe['name'] === '' || mb_strlen($shoe['name']) > 150) {
        $errors[] = 'Name is required (up to 150 characters).';
    }
    if ($shoe['brand'] === '' || mb_strlen($shoe['brand']) > 60) {
        $errors[] = 'Brand is required (up to 60 characters).';
    }
    if (!is_numeric($shoe['size']) || $shoe['size'] < 30 || $shoe['size'] > 52 || fmod($shoe['size'] * 2, 1) != 0) {
        $errors[] = 'Size must be an EU size between 30 and 52, like 42 or 42.5.';
    }
    if (!in_array($shoe['condition'], CONDITIONS, true)) {
        $errors[] = 'Please choose a condition.';
    }
    if (!ctype_digit($shoe['price']) || (int) $shoe['price'] < 1) {
        $errors[] = 'Price must be a whole number of Naira, like 85000.';
    }
    if (!ctype_digit((string) $shoe['stock'])) {
        $errors[] = 'Stock must be 0 or more.';
    }

    // 3. Photo: optional when editing (keep the old one), recommended when adding.
    $newImage = null;
    if (!$errors && isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $result = save_product_image($_FILES['photo']);
        if (isset($result['error'])) {
            $errors[] = $result['error'];
        } else {
            $newImage = $result['path'];
        }
    }

    // 4. Save with a prepared statement.
    if (!$errors) {
        $values = [
            $shoe['name'], $shoe['brand'], $shoe['size'], $shoe['condition'],
            (int) $shoe['price'], (int) $shoe['stock'], $shoe['description'],
            $newImage ?? $shoe['image'],
        ];

        if ($editing) {
            $values[] = $id;
            $pdo->prepare('UPDATE products SET name = ?, brand = ?, size = ?, `condition` = ?,
                           price = ?, stock = ?, description = ?, image = ? WHERE id = ?')
                ->execute($values);
            if ($newImage) {
                delete_product_image($shoe['image']);   // remove the replaced photo
            }
            flash('Saved changes to "' . $shoe['name'] . '".');
        } else {
            $pdo->prepare('INSERT INTO products (name, brand, size, `condition`, price, stock, description, image)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute($values);
            flash('Added "' . $shoe['name'] . '" to the shop.');
        }
        redirect('index.php');
    }
}

$pageTitle = $editing ? 'Edit shoe' : 'Add a shoe';
require '_header.php';
?>

<p><a class="link" href="index.php">&larr; All products</a></p>
<h1><?= $editing ? 'Edit ' . e($shoe['name']) : 'Add a shoe' ?></h1>

<?php if ($errors): ?>
    <div class="error">
        <strong>Please fix these:</strong>
        <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<!-- enctype="multipart/form-data" is REQUIRED for file uploads (ch. 2.2) -->
<form method="post" enctype="multipart/form-data" class="product-form">
    <?= csrf_field() ?>

    <div class="form-grid">
        <label class="full">Shoe name
            <input type="text" name="name" value="<?= e($shoe['name']) ?>" required maxlength="150" placeholder="Air Jordan 1 Retro High">
        </label>
        <label>Brand
            <input type="text" name="brand" value="<?= e($shoe['brand']) ?>" required maxlength="60" placeholder="Nike" list="brand-list">
        </label>
        <label>EU size
            <input type="number" name="size" value="<?= e($shoe['size'] === '' ? '' : format_size($shoe['size'])) ?>" required min="30" max="52" step="0.5">
        </label>
        <label>Condition
            <select name="condition" required>
                <?php foreach (CONDITIONS as $c): ?>
                    <option value="<?= $c ?>" <?= $shoe['condition'] === $c ? 'selected' : '' ?>><?= e(condition_label($c)) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Price (<?= e(CURRENCY) ?>)
            <input type="number" name="price" value="<?= e($shoe['price']) ?>" required min="1" step="1" placeholder="85000">
        </label>
        <label>Pairs in stock
            <input type="number" name="stock" value="<?= e($shoe['stock']) ?>" required min="0" step="1">
        </label>
        <label class="full">Description <small>(optional)</small>
            <textarea name="description" rows="4" placeholder="Box, receipt, any wear…"><?= e($shoe['description']) ?></textarea>
        </label>

        <div class="full photo-field">
            <img src="../<?= e($shoe['image']) ?>" alt="Current photo">
            <label>Photo <small>JPG, PNG or WebP, up to 3 MB<?= $editing ? '. Leave empty to keep the current one.' : '' ?></small>
                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
            </label>
        </div>
    </div>

    <button type="submit" class="btn"><?= $editing ? 'Save changes' : 'Add to shop' ?></button>
</form>

<datalist id="brand-list">
    <?php foreach ($pdo->query('SELECT DISTINCT brand FROM products ORDER BY brand')->fetchAll(PDO::FETCH_COLUMN) as $b): ?>
        <option value="<?= e($b) ?>">
    <?php endforeach; ?>
</datalist>

<?php include '../includes/footer.php'; ?>
