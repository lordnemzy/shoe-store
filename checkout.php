<?php
// checkout.php: the shopper's details form, and placing the order.

require 'includes/init.php';

$cart = cart_contents($pdo);          // also drops sold-out shoes and fixes quantities
if (!$cart['items']) {
    if (empty($_SESSION['flash'])) {      // keep a "sold out" message if cart_contents set one
        flash('Your cart is empty.');
    }
    redirect('cart.php');
}

$errors = [];
// Remember what they typed last time in this visit, so a mistake doesn't wipe the form.
$form = $_SESSION['checkout_form'] ?? ['payment_method' => 'bank_transfer', 'state' => 'Lagos'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $form = $_POST;
    $errors = validate_checkout($form);
    $_SESSION['checkout_form'] = array_diff_key($form, ['csrf_token' => 1]);

    // If a shoe sold out (or its quantity dropped) since the shopper loaded this
    // page, DON'T place the order. Show the updated summary and let them decide.
    if (!$errors && $cart['changed']) {
        $errors[] = flash() . ' Please check your order below and place it again.';
    }

    if (!$errors) {
        $result = place_order($pdo, $form, $_SESSION['cart']);

        if (!$result['ok']) {
            // Someone bought a pair first. Back to the cart, which will show the fix.
            flash($result['error']);
            redirect('cart.php');
        }

        // Success: empty the cart, and remember this visitor placed this order,
        // so only they can see its confirmation page.
        $_SESSION['cart'] = [];
        $_SESSION['my_orders'][] = $result['reference'];

        // Emails go AFTER the order is safely saved. If sending fails,
        // the order still stands; we just note it in the PHP error log.
        $order = find_order($pdo, $result['reference']);
        if (!send_order_confirmation($order)) {
            error_log("Could not send confirmation email for order {$order['reference']}");
        }
        send_new_order_alert($order);

        redirect('order-complete.php?ref=' . urlencode($result['reference']));
    }
}

$pageTitle = 'Checkout';
require 'includes/header.php';
?>

<p><a class="link" href="cart.php">&larr; Back to cart</a></p>
<h1>Checkout</h1>

<?php if ($errors): ?>
    <div class="error">
        <strong>Please fix these:</strong>
        <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<div class="checkout">
    <form method="post" class="product-form" id="checkout-form">
        <?= csrf_field() ?>

        <h2>Your details</h2>
        <div class="form-grid two">
            <label class="full">Full name
                <input type="text" name="name" value="<?= e($form['name'] ?? '') ?>" required maxlength="100" autocomplete="name">
            </label>
            <label>Email <small>(for your confirmation)</small>
                <input type="email" name="email" value="<?= e($form['email'] ?? '') ?>" required maxlength="150" autocomplete="email">
            </label>
            <label>Phone
                <input type="tel" name="phone" value="<?= e($form['phone'] ?? '') ?>" required placeholder="0803 123 4567" autocomplete="tel">
            </label>
        </div>

        <h2>Delivery address</h2>
        <div class="form-grid two">
            <label class="full">Street address
                <input type="text" name="address" value="<?= e($form['address'] ?? '') ?>" required maxlength="255" placeholder="12 Allen Avenue" autocomplete="street-address">
            </label>
            <label>City / town
                <input type="text" name="city" value="<?= e($form['city'] ?? '') ?>" required maxlength="80" placeholder="Ikeja" autocomplete="address-level2">
            </label>
            <label>State
                <select name="state" required autocomplete="address-level1">
                    <?php foreach (NIGERIAN_STATES as $state): ?>
                        <option <?= ($form['state'] ?? '') === $state ? 'selected' : '' ?>><?= e($state) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="full">Delivery notes <small>(optional: landmark, best time to call…)</small>
                <textarea name="notes" rows="2" maxlength="500"><?= e($form['notes'] ?? '') ?></textarea>
            </label>
        </div>

        <h2>Payment</h2>
        <div class="pay-options">
            <?php foreach (PAYMENT_METHODS as $value => $label): ?>
                <label class="pay-option">
                    <input type="radio" name="payment_method" value="<?= $value ?>" <?= ($form['payment_method'] ?? '') === $value ? 'checked' : '' ?> required>
                    <span>
                        <strong><?= e($label) ?></strong>
                        <small><?= $value === 'bank_transfer'
                            ? 'We\'ll show our account details on the next page and email them to you.'
                            : 'Pay in cash or by transfer when your shoes arrive.' ?></small>
                    </span>
                </label>
            <?php endforeach; ?>
        </div>

        <button type="submit" class="btn" id="place-order">Place order · <?= format_price($cart['total'] + DELIVERY_FEE) ?></button>
    </form>

    <aside class="summary">
        <h2>Your order</h2>
        <?php foreach ($cart['items'] as $item): ?>
            <div class="summary-row">
                <img src="<?= e($item['image']) ?>" alt="">
                <div>
                    <strong><?= e($item['name']) ?></strong>
                    <small>EU <?= e(format_size($item['size'])) ?> · Qty <?= (int) $item['qty'] ?></small>
                </div>
                <span><?= format_price($item['line_total']) ?></span>
            </div>
        <?php endforeach; ?>
        <dl class="totals">
            <dt>Subtotal</dt><dd><?= format_price($cart['total']) ?></dd>
            <dt>Delivery</dt><dd><?= DELIVERY_FEE > 0 ? format_price(DELIVERY_FEE) : 'Free' ?></dd>
            <dt class="grand">Total</dt><dd class="grand"><?= format_price($cart['total'] + DELIVERY_FEE) ?></dd>
        </dl>
    </aside>
</div>

<script>
// Stop double-clicks from sending the form twice. (The server is safe either
// way, because PHP handles one request per session at a time, but this is clearer for the shopper.)
document.getElementById('checkout-form').addEventListener('submit', function () {
    var button = document.getElementById('place-order');
    button.disabled = true;
    button.textContent = 'Placing your order…';
});
</script>

<?php include 'includes/footer.php'; ?>
