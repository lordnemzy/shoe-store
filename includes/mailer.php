<?php
// ------------------------------------------------------------
// mailer.php: sending emails (Cookbook ch. 3).
//
// MAIL_MODE (config.php) decides what "send" means:
//   'log'  -> save the email as a .txt file in storage/emails/ (for your PC)
//   'mail' -> really send it with PHP's mail() (for your live host)
// The rest of the site just calls send_email() and doesn't care which.
// ------------------------------------------------------------

const EMAIL_LOG_DIR = __DIR__ . '/../storage/emails/';

/**
 * Send (or log) a plain-text email. Returns true on success.
 */
function send_email(string $to, string $subject, string $body): bool
{
    // SECURITY: "header injection". Email headers are separated by line breaks.
    // If an attacker could sneak "\r\nBcc: 1000@victims.com" into the address
    // or subject, they could use your store to send spam. So: the address must
    // be a valid email, and line breaks are removed from the subject.
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $subject = str_replace(["\r", "\n"], ' ', $subject);

    // The book (3.2.1): set UTF-8 so characters like ₦ arrive correctly,
    // and separate headers with \r\n.
    $headers = implode("\r\n", [
        'From: ' . STORE_NAME . ' <' . STORE_EMAIL . '>',
        'Reply-To: ' . STORE_EMAIL,
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
    ]);

    if (MAIL_MODE === 'mail') {
        // mb_encode_mimeheader makes a subject with ₦ or accents safe for email.
        return mail($to, mb_encode_mimeheader($subject, 'UTF-8'), $body, $headers);
    }

    // 'log' mode: write it to a file you can open in Notepad.
    if (!is_dir(EMAIL_LOG_DIR) && !mkdir(EMAIL_LOG_DIR, 0755, true)) {
        return false;
    }
    $file = EMAIL_LOG_DIR . date('Y-m-d_His') . '_' . bin2hex(random_bytes(3)) . '.txt';
    $content = "To: $to\r\nSubject: $subject\r\n$headers\r\nDate: " . date('r') . "\r\n\r\n$body";
    return file_put_contents($file, $content) !== false;
}

/** The list of shoes in an order, as plain text lines. */
function order_lines_text(array $order): string
{
    $lines = '';
    foreach ($order['items'] as $item) {
        $lines .= sprintf(
            "  %d x %s (EU %s) @ %s = %s\n",
            $item['quantity'], $item['product_name'], format_size($item['size']),
            format_price($item['unit_price']), format_price($item['unit_price'] * $item['quantity'])
        );
    }
    $lines .= "\n  Subtotal: " . format_price($order['subtotal'])
            . "\n  Delivery: " . format_price($order['delivery_fee'])
            . "\n  TOTAL:    " . format_price($order['total']) . "\n";
    return $lines;
}

/** Email the customer their order confirmation. */
function send_order_confirmation(array $order): bool
{
    $firstName = explode(' ', $order['customer_name'])[0];
    $body = "Hi $firstName,\n\n"
          . "Thanks for shopping with " . STORE_NAME . "! We've received your order.\n\n"
          . "Order number: {$order['reference']}\n"
          . "Placed on:    " . format_date($order['created_at']) . "\n\n"
          . order_lines_text($order) . "\n"
          . "Delivering to:\n  {$order['address']}\n  {$order['city']}, {$order['state']}\n  Phone: {$order['phone']}\n\n";

    if ($order['payment_method'] === 'bank_transfer') {
        $body .= "HOW TO PAY\n"
               . "Please transfer " . format_price($order['total']) . " to:\n"
               . "  Bank:           " . BANK_NAME . "\n"
               . "  Account name:   " . BANK_ACCOUNT_NAME . "\n"
               . "  Account number: " . BANK_ACCOUNT_NUMBER . "\n"
               . "Use {$order['reference']} as the payment reference. We'll ship as soon as it arrives.\n\n";
    } else {
        $body .= "You chose PAY ON DELIVERY. Please have " . format_price($order['total']) . " ready when your shoes arrive.\n\n";
    }

    $body .= "Questions? Just reply to this email and quote {$order['reference']}.\n\n— " . STORE_NAME;

    return send_email($order['email'], STORE_NAME . " order {$order['reference']} confirmed", $body);
}

/** Tell the store owner a new order came in. */
function send_new_order_alert(array $order): bool
{
    $body = "New order {$order['reference']} from {$order['customer_name']} ({$order['email']}, {$order['phone']})\n\n"
          . order_lines_text($order) . "\n"
          . "Payment: " . PAYMENT_METHODS[$order['payment_method']] . "\n"
          . "Deliver to: {$order['address']}, {$order['city']}, {$order['state']}\n"
          . ($order['notes'] ? "Notes: {$order['notes']}\n" : '');
    return send_email(STORE_EMAIL, "New order {$order['reference']}: " . format_price($order['total']), $body);
}
