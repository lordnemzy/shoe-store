<?php
// ------------------------------------------------------------
// cart.php: the shopping cart, stored in the visitor's session.
//
// $_SESSION['cart'] is an associative array of  product id => quantity
//   e.g. [3 => 1, 1 => 2]  means "1 of shoe #3 and 2 of shoe #1".
//
// We store ONLY ids and quantities, never prices. Prices are always
// read fresh from the database, so nobody can tamper with them and
// a price change shows up in carts straight away.
// ------------------------------------------------------------

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

/** Add $qty pairs of a shoe, never more than we have in stock. */
function cart_add(PDO $pdo, int $productId, int $qty = 1): bool
{
    $product = find_product($pdo, $productId);
    if (!$product || $product['stock'] < 1) {
        return false;
    }
    $current = $_SESSION['cart'][$productId] ?? 0;
    $_SESSION['cart'][$productId] = min($current + max(1, $qty), (int) $product['stock']);
    return true;
}

/** Set an exact quantity. 0 removes the shoe from the cart. */
function cart_update(PDO $pdo, int $productId, int $qty): void
{
    if ($qty <= 0) {
        cart_remove($productId);
        return;
    }
    $product = find_product($pdo, $productId);
    if ($product) {
        $_SESSION['cart'][$productId] = min($qty, (int) $product['stock']);
    }
}

function cart_remove(int $productId): void
{
    unset($_SESSION['cart'][$productId]);
}

/** Total number of pairs in the cart (shown in the header). */
function cart_count(): int
{
    return array_sum($_SESSION['cart']);
}

/**
 * The cart's contents with full product details and line totals.
 * Returns ['items' => [...], 'total' => 123000]
 */
function cart_contents(PDO $pdo): array
{
    $items = [];
    $total = 0;

    foreach ($_SESSION['cart'] as $productId => $qty) {
        $product = find_product($pdo, (int) $productId);
        if (!$product || $product['stock'] < 1) {
            cart_remove((int) $productId);   // sold out or deleted since it was added
            continue;
        }
        $qty = min($qty, (int) $product['stock']);
        $product['qty']        = $qty;
        $product['line_total'] = $qty * $product['price'];
        $total += $product['line_total'];
        $items[] = $product;
    }

    return ['items' => $items, 'total' => $total];
}

/** Look up one shoe by id with a prepared statement. Returns null if not found. */
function find_product(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}
