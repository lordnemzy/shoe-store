<?php
// ------------------------------------------------------------
// env.example.php: a TEMPLATE for settings that differ between
// your PC and the live website.
//
// 1. Copy this file and name the copy env.php (same folder).
// 2. Fill in the values for THAT computer.
//
// env.php is in .gitignore, so each machine keeps its own copy and
// nothing private ends up on GitHub. If env.php is missing, the site
// uses the "local" values below.
// ------------------------------------------------------------

// 'local' while building on your PC: errors are shown on screen.
// 'production' on the live site: errors are hidden from visitors
// and written to storage/logs/php-errors.log instead.
define('APP_ENV', 'local');

// The full address of the store, with no "/" at the end.
//   On your PC:   http://localhost/shoe-store
//   Live:         https://www.yourdomain.com
define('BASE_URL', 'http://localhost/shoe-store');

// true on the live site once its SSL certificate is installed:
// every http:// visit is redirected to https:// (the padlock).
define('FORCE_HTTPS', false);

// 'log' on your PC (emails saved in storage/emails/),
// 'mail' on the live site (emails really sent).
define('MAIL_MODE', 'log');

// A real mailbox on YOUR domain once live, e.g. orders@yourdomain.com.
// Emails "from" Gmail/Yahoo addresses sent by your host usually land in spam.
define('STORE_EMAIL', 'orders@soleswap.example');

// Your bank account, shown to customers who choose bank transfer.
// Kept here (private) instead of config.php (public on GitHub).
define('BANK_NAME', 'Your Bank');
define('BANK_ACCOUNT_NAME', 'SoleSwap Enterprises');
define('BANK_ACCOUNT_NUMBER', '0000000000');
