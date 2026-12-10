<?php
// ------------------------------------------------------------
// config.php — settings for the whole site live in ONE place.
// Change the store name or currency here and every page updates.
//
// Lesson 6: settings that are DIFFERENT on your PC and the live site
// (environment, address, email mode) live in includes/env.php instead.
// Everything in this file is the same everywhere.
// ------------------------------------------------------------

// Load this computer's private settings first, if it has any.
if (file_exists(__DIR__ . '/env.php')) {
    require __DIR__ . '/env.php';
}

/** Define a setting only if env.php didn't already set it. */
function config_default(string $name, $value): void
{
    if (!defined($name)) {
        define($name, $value);
    }
}

// --- Lesson 6: environment (defaults = your PC) ---------------------------
config_default('APP_ENV', 'local');                       // 'local' or 'production'
config_default('BASE_URL', 'http://localhost/shoe-store'); // full address, no trailing /
config_default('FORCE_HTTPS', false);

define('STORE_NAME', 'SoleSwap');          // your store's name
define('STORE_TAGLINE', 'Authentic sneakers, resold right.');
define('CURRENCY', '₦');                   // currency symbol shown before prices

// --- Lesson 5: time zone (Cookbook ch. 4) ---------------------------------
// Every date PHP creates or shows uses Lagos time. db.php tells MySQL the same,
// so both clocks agree.
date_default_timezone_set('Africa/Lagos');

// --- Lesson 5: checkout ----------------------------------------------------
define('DELIVERY_FEE', 3000);              // flat delivery fee in Naira (0 for free delivery)

// Shown to customers who choose bank transfer.
// ⚠ Put your REAL account in includes/env.php, not here: this file goes to
// GitHub (public), env.php doesn't. These placeholders are only the fallback.
config_default('BANK_NAME', 'Your Bank');
config_default('BANK_ACCOUNT_NAME', 'SoleSwap Enterprises');
config_default('BANK_ACCOUNT_NUMBER', '0000000000');

// --- Lesson 5: email (Cookbook ch. 3) --------------------------------------
// 'log'  = save each email as a file in storage/emails/ (for your PC, where
//          XAMPP has no mail server). Open the files to read the emails.
// 'mail' = really send with PHP's mail(). Set this in env.php on the live site.
config_default('MAIL_MODE', 'log');
config_default('STORE_EMAIL', 'orders@soleswap.example');  // "From" address, and where new-order alerts go
