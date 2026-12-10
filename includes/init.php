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

// Lesson 4: safer session cookie. httponly = JavaScript can't read it;
// samesite = other websites can't send it along with their requests.
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();   // gives every visitor their own $_SESSION array, kept between pages

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';      // gives us $pdo
require_once __DIR__ . '/cart.php';
require_once __DIR__ . '/auth.php';     // Lesson 4: admin login
require_once __DIR__ . '/orders.php';   // Lesson 5: checkout and orders
require_once __DIR__ . '/mailer.php';   // Lesson 5: emails
