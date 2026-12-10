<?php
// ------------------------------------------------------------
// functions.php — small reusable helpers (Cookbook ch. 1.5: Functions)
// ------------------------------------------------------------

/**
 * Safely print text into HTML.
 * ALWAYS use this when showing data that came from users or a database,
 * so nobody can inject <script> tags into your pages.
 */
function e($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

/**
 * Format a number as a price, e.g. 85000 -> ₦85,000
 */
function format_price($amount)
{
    return CURRENCY . number_format($amount);
}

/**
 * Show a shoe size without trailing zeros: 43.0 -> 43, 42.5 -> 42.5
 */
function format_size($size)
{
    return rtrim(rtrim((string) $size, '0'), '.');
}

/**
 * Show a database date nicely (Cookbook ch. 4.3.3, the DateTime class).
 * '2026-12-10 14:05:00' -> '10 Dec 2026, 14:05'
 */
function format_date($dbDate)
{
    $date = new DateTime($dbDate);          // reads the database format
    return $date->format('j M Y, H:i');     // j = day, M = short month, H:i = 24h time
}

/**
 * Link to a CSS/JS file with its last-changed time on the end, e.g.
 * assets/css/style.css?v=1733740000. Browsers keep ("cache") old copies of
 * stylesheets; when the file changes, the ?v= number changes too, so the
 * browser knows to download the new version instead of showing the old one.
 * $prefix is '../' for pages inside the admin/ folder.
 */
function asset($path, $prefix = '')
{
    $file = __DIR__ . '/../' . $path;
    $version = is_file($file) ? filemtime($file) : 0;
    return $prefix . $path . '?v=' . $version;
}

/**
 * Is this visit using HTTPS (the padlock)?
 * Many hosts sit behind a "proxy" that handles HTTPS for them and then
 * passes the visit on to PHP; that proxy says so in X-Forwarded-Proto.
 */
function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ($_SERVER['SERVER_PORT'] ?? null) == 443
        || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

/**
 * Send the visitor to another page and stop this one.
 * After handling a form we always redirect, so pressing Refresh
 * doesn't submit the form a second time ("Post/Redirect/Get").
 */
function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

/**
 * Flash messages: a one-time note saved in the session ("Added to cart!")
 * that shows on the NEXT page and then disappears.
 */
function flash($message = null)
{
    if ($message !== null) {
        $_SESSION['flash'] = $message;     // save it
        return null;
    }
    $saved = $_SESSION['flash'] ?? null;   // read it once...
    unset($_SESSION['flash']);             // ...then forget it
    return $saved;
}

/**
 * CSRF protection. Every form we build includes a secret token that only
 * our own pages know. Without it, another website could trick a visitor's
 * browser into submitting forms on our site.
 */
function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** The hidden <input> to put inside every POST form. */
function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Stop the request if the form's token doesn't match the session's. */
function csrf_check()
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        die('Your session expired. Please go back, refresh the page and try again.');
    }
}

/**
 * Turn a condition code into a friendly label (ch. 1.3.5: if / elseif / else).
 */
function condition_label($condition)
{
    if ($condition === 'new') {
        return 'Brand new (deadstock)';
    } elseif ($condition === 'used-excellent') {
        return 'Pre-owned · Excellent';
    } else {
        return 'Pre-owned · Good';
    }
}
