<?php
// ------------------------------------------------------------
// orders.php: placing orders and changing their status.
//
// The key idea is the TRANSACTION: several database steps that either
// ALL happen or NONE happen. Placing an order touches three tables
// (products, orders, order_items); a half-finished order would be a mess.
// ------------------------------------------------------------

const ORDER_STATUSES = [
    'pending'   => 'Pending',
    'paid'      => 'Paid',
    'shipped'   => 'Shipped',
    'delivered' => 'Delivered',
    'cancelled' => 'Cancelled',
];

const PAYMENT_METHODS = [
    'bank_transfer'   => 'Bank transfer',
    'pay_on_delivery' => 'Pay on delivery',
];

/** Nigeria's 36 states + FCT, for the checkout form. */
const NIGERIAN_STATES = [
    'Abia', 'Adamawa', 'Akwa Ibom', 'Anambra', 'Bauchi', 'Bayelsa', 'Benue', 'Borno',
    'Cross River', 'Delta', 'Ebonyi', 'Edo', 'Ekiti', 'Enugu', 'FCT (Abuja)', 'Gombe',
    'Imo', 'Jigawa', 'Kaduna', 'Kano', 'Katsina', 'Kebbi', 'Kogi', 'Kwara', 'Lagos',
    'Nasarawa', 'Niger', 'Ogun', 'Ondo', 'Osun', 'Oyo', 'Plateau', 'Rivers', 'Sokoto',
    'Taraba', 'Yobe', 'Zamfara',
];

/**
 * Check the checkout form. Returns a list of error messages (empty = all good).
 * $data is changed in place to hold the cleaned-up values.
 */
function validate_checkout(array &$data): array
{
    $errors = [];
    foreach (['name', 'email', 'phone', 'address', 'city', 'state', 'notes', 'payment_method'] as $field) {
        $data[$field] = trim($data[$field] ?? '');
    }

    if ($data['name'] === '' || mb_strlen($data['name']) > 100) {
        $errors[] = 'Please enter your full name.';
    }
    // filter_var with FILTER_VALIDATE_EMAIL is PHP's built-in email checker.
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($data['email']) > 150) {
        $errors[] = 'Please enter a valid email address, like ada@example.com.';
    }
    // Keep only digits and a leading +, then check the length: 0803 123 4567 or +234 803 123 4567.
    $data['phone'] = preg_replace('/(?!^\+)[^\d]/', '', $data['phone']);
    if (!preg_match('/^\+?\d{10,14}$/', $data['phone'])) {
        $errors[] = 'Please enter a valid phone number, like 0803 123 4567.';
    }
    if (mb_strlen($data['address']) < 5 || mb_strlen($data['address']) > 255) {
        $errors[] = 'Please enter your delivery address (street and house number).';
    }
    if ($data['city'] === '' || mb_strlen($data['city']) > 80) {
        $errors[] = 'Please enter your city or town.';
    }
    if (!in_array($data['state'], NIGERIAN_STATES, true)) {
        $errors[] = 'Please choose your state.';
    }
    if (mb_strlen($data['notes']) > 500) {
        $errors[] = 'Delivery notes can be up to 500 characters.';
    }
    if (!isset(PAYMENT_METHODS[$data['payment_method']])) {
        $errors[] = 'Please choose how you\'ll pay.';
    }
    return $errors;
}

/**
 * Create a short, random, hard-to-guess order reference like SS-7KQ4MZ.
 * No 0/O or 1/I, so customers can read it out on the phone without mix-ups.
 */
function new_order_reference(): string
{
    $letters = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $ref = 'SS-';
    for ($i = 0; $i < 6; $i++) {
        $ref .= $letters[random_int(0, strlen($letters) - 1)];
    }
    return $ref;
}

/**
 * Place an order for everything in $cart (product id => quantity).
 *
 * Returns ['ok' => true, 'reference' => 'SS-7KQ4MZ', 'order_id' => 12]
 *      or ['ok' => false, 'error' => 'Sorry, ... just sold out.']
 */
function place_order(PDO $pdo, array $customer, array $cart): array
{
    if (!$cart) {
        return ['ok' => false, 'error' => 'Your cart is empty.'];
    }

    // Lock products in id order every time. If two checkouts lock the same
    // rows in different orders they can wait on each other forever (a "deadlock").
    $productIds = array_map('intval', array_keys($cart));
    sort($productIds);

    $pdo->beginTransaction();                        // ---- START: all or nothing ----
    try {
        // 1. Read each shoe AND lock its row. "FOR UPDATE" makes any other
        //    checkout that wants this row wait until we COMMIT or ROLLBACK.
        $lock = $pdo->prepare('SELECT id, name, size, price, stock FROM products WHERE id = ? FOR UPDATE');
        $items = [];
        $subtotal = 0;
        foreach ($productIds as $id) {
            $lock->execute([$id]);
            $product = $lock->fetch();
            $qty = (int) $cart[$id];

            if (!$product || $product['stock'] < 1) {
                $pdo->rollBack();                    // undo, release the locks
                $name = $product['name'] ?? 'A shoe in your cart';
                return ['ok' => false, 'error' => "Sorry, $name just sold out. We've updated your cart."];
            }
            if ($product['stock'] < $qty) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => "Sorry, only {$product['stock']} pair(s) of {$product['name']} left. We've updated your cart."];
            }
            $items[] = ['product' => $product, 'qty' => $qty];
            $subtotal += $product['price'] * $qty;
        }

        // 2. Save the order. Retry in the (very unlikely) case the random
        //    reference is already taken: the UNIQUE index would refuse it.
        $insertOrder = $pdo->prepare(
            'INSERT INTO orders (reference, customer_name, email, phone, address, city, state, notes,
                                 payment_method, subtotal, delivery_fee, total)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        for ($attempt = 1; ; $attempt++) {
            $reference = new_order_reference();
            try {
                $insertOrder->execute([
                    $reference, $customer['name'], $customer['email'], $customer['phone'],
                    $customer['address'], $customer['city'], $customer['state'],
                    $customer['notes'] === '' ? null : $customer['notes'],
                    $customer['payment_method'], $subtotal, DELIVERY_FEE, $subtotal + DELIVERY_FEE,
                ]);
                break;
            } catch (PDOException $e) {
                if ($e->errorInfo[1] !== 1062 || $attempt >= 5) {   // 1062 = duplicate key
                    throw $e;
                }
            }
        }
        $orderId = (int) $pdo->lastInsertId();

        // 3. Save each item (as a snapshot) and take it out of stock.
        $insertItem = $pdo->prepare(
            'INSERT INTO order_items (order_id, product_id, product_name, size, unit_price, quantity)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $reduceStock = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
        foreach ($items as $item) {
            $p = $item['product'];
            $insertItem->execute([$orderId, $p['id'], $p['name'], $p['size'], $p['price'], $item['qty']]);
            $reduceStock->execute([$item['qty'], $p['id']]);
        }

        $pdo->commit();                              // ---- END: save it all at once ----
        return ['ok' => true, 'reference' => $reference, 'order_id' => $orderId];

    } catch (Throwable $e) {
        // Anything unexpected (database down, bug...): undo every step above.
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/** One order by its reference, with its items. Returns null if not found. */
function find_order(PDO $pdo, string $reference): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE reference = ?');
    $stmt->execute([$reference]);
    $order = $stmt->fetch();
    if (!$order) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id');
    $stmt->execute([$order['id']]);
    $order['items'] = $stmt->fetchAll();
    return $order;
}

/**
 * Change an order's status. Cancelling puts the shoes back in stock,
 * in a transaction, so the two changes can't get out of step.
 * A cancelled order is final: it can't be reopened (its stock is already back on sale).
 */
function update_order_status(PDO $pdo, int $orderId, string $newStatus): string
{
    if (!isset(ORDER_STATUSES[$newStatus])) {
        return 'Unknown status.';
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT status FROM orders WHERE id = ? FOR UPDATE');
        $stmt->execute([$orderId]);
        $current = $stmt->fetchColumn();

        if ($current === false) {
            $pdo->rollBack();
            return 'Order not found.';
        }
        if ($current === 'cancelled') {
            $pdo->rollBack();
            return 'This order was cancelled and can\'t be changed.';
        }
        if ($current === $newStatus) {
            $pdo->rollBack();
            return 'Nothing to change.';
        }

        if ($newStatus === 'cancelled') {
            // Put every pair back. product_id is NULL if the shoe was deleted; skip those.
            $pdo->prepare('UPDATE products p
                           JOIN order_items i ON i.product_id = p.id
                           SET p.stock = p.stock + i.quantity
                           WHERE i.order_id = ?')
                ->execute([$orderId]);
        }
        $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$newStatus, $orderId]);

        $pdo->commit();
        return 'ok';
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
