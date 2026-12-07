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

session_start();   // gives every visitor their own $_SESSION array, kept between pages

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';      // gives us $pdo
require_once __DIR__ . '/cart.php';
