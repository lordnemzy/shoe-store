# Lesson 1 — Setup, page layout and the shoe catalog

**Cookbook chapters used:** 1.2 XAMPP Setup · 1.3 Language Basics · 1.4 Arrays · 1.5 Functions · 1.8 Include & Require

## Goal
A homepage that shows the shoes you have for sale, with a header and footer shared by every page.

## Step 1 — Install XAMPP (ch. 1.2)
PHP runs on a **server**, not directly in the browser. XAMPP gives you a server on your own computer.
1. Download and install XAMPP.
2. Open the XAMPP Control Panel and click **Start** next to **Apache** (and **MySQL**, which we need in Lesson 2).
3. Visit `http://localhost`. If you see the XAMPP welcome page, the server works.
4. Create the folder `htdocs/shoe-store`. Everything we build goes in there.

## Step 2 — Keep settings in one place (`includes/config.php`)
`define('STORE_NAME', 'SoleSwap');` creates a **constant**: a value that never changes while the page runs. Rename your store here and every page updates.

## Step 3 — Reusable functions (`includes/functions.php`, ch. 1.5)
- `e($text)` makes text safe to print in HTML. If a product name ever contained `<script>`, it would show as plain text instead of running. **Use it on everything you print from data.** (The cookbook doesn't cover this; it's a must for real sites.)
- `format_price(185000)` returns `₦185,000`.
- `condition_label()` uses **if / elseif / else** (ch. 1.3.5) to turn `used-good` into a friendly label.

## Step 4 — Products as arrays (`includes/products.php`, ch. 1.4)
Each shoe is an **associative array** (named keys like `'price' => 185000`). The whole list is an **array of arrays**, which the cookbook calls a *multidimensional array*. This is temporary: in Lesson 2 the shoes move into a database.

## Step 5 — Shared header and footer (ch. 1.8)
`header.php` holds the `<head>`, logo and menu; `footer.php` closes the page. Every page does:
```php
require 'includes/header.php';   // stop with an error if missing
include 'includes/footer.php';   // only a warning if missing
```
Change the menu once and every page gets the change.

## Step 6 — Loop through the shoes (`index.php`, ch. 1.3.6)
```php
<?php foreach ($products as $shoe): ?>
    <h3><?= e($shoe['name']) ?></h3>
<?php endforeach; ?>
```
`foreach` runs once per shoe. `<?= ... ?>` is short for `<?php echo ... ?>`.

## Where the cookbook is out of date
- It shows `<? ... ?>` short tags. Use the full `<?php` tag; short tags are often switched off.
- It uses `var $brand;` in classes. Modern PHP uses `public $brand;`.

## Try it yourself
1. Add a fifth shoe to `products.php`. Refresh: the count and grid update on their own.
2. Change `STORE_NAME` to your real store name.
3. Add `'color' => 'Chicago Red'` to each shoe and show it on the card.
