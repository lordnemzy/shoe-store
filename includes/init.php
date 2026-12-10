<?php
// ------------------------------------------------------------
// init.php: loads everything a page needs, in the right order.
// EVERY page starts with:  require 'includes/init.php';
//
// Why a separate file? session_start() must run BEFORE any HTML is
// sent to the browser (Cookbook ch. 8.1.2). Pages also need to handle
// forms and redirect before printing the header. So: init first,
// page logic second, header.php third.
// ------------------------------------------------------------

// Lesson 6: settings and error handling come first, so even a problem
// while starting up (like the database being down) is handled properly.
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/errors.php';
require_once __DIR__ . '/functions.php';

// Lesson 6: on the live site, send every http:// visit to https://
// (301 = "moved permanently", so browsers and Google remember it).
if (FORCE_HTTPS && !is_https()) {
    header('Location: https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'], true, 301);
    exit;
}
if (is_https()) {
    // HSTS: tells the browser "only ever use HTTPS for this site" for the next 6 months,
    // so even typing http:// goes straight to the secure version.
    header('Strict-Transport-Security: max-age=15552000');
}

// Lesson 4: safer session cookie. httponly = JavaScript can't read it;
// samesite = other websites can't send it along with their requests.
// Lesson 6: secure = the cookie is only ever sent over HTTPS (when we're on HTTPS).
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => is_https()]);
session_start();   // gives every visitor their own $_SESSION array, kept between pages

require_once __DIR__ . '/db.php';      // gives us $pdo
require_once __DIR__ . '/cart.php';
require_once __DIR__ . '/auth.php';     // Lesson 4: admin login
require_once __DIR__ . '/orders.php';   // Lesson 5: checkout and orders
require_once __DIR__ . '/mailer.php';   // Lesson 5: emails
