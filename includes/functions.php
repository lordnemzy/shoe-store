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
