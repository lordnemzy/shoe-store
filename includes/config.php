<?php
// ------------------------------------------------------------
// config.php — settings for the whole site live in ONE place.
// Change the store name or currency here and every page updates.
// ------------------------------------------------------------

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
// ⚠ Replace these with your real business account before taking real orders.
define('BANK_NAME', 'Your Bank');
define('BANK_ACCOUNT_NAME', 'SoleSwap Enterprises');
define('BANK_ACCOUNT_NUMBER', '0000000000');

// --- Lesson 5: email (Cookbook ch. 3) --------------------------------------
// 'log'  = save each email as a file in storage/emails/ (for your PC, where
//          XAMPP has no mail server). Open the files to read the emails.
// 'mail' = really send with PHP's mail(). Use this on your live host (Lesson 6).
define('MAIL_MODE', 'log');
define('STORE_EMAIL', 'orders@soleswap.example');  // "From" address, and where new-order alerts go
