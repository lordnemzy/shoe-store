# Lesson 3 — Product page and shopping cart

**Cookbook chapters used:** 1.7 Form Handling · 8.1.1 Forms · 8.1.2 Sessions · 8.1.3 HTML Tables · 1.5 Functions

## Goal
Click a shoe to see its own page, add it to a cart, and change or remove items in the cart.

## New files
| File | Job |
|---|---|
| `includes/init.php` | Starts the session and loads everything. Every page requires it first. |
| `includes/cart.php` | Cart functions: `cart_add()`, `cart_update()`, `cart_remove()`, `cart_count()`, `cart_contents()`, `find_product()` |
| `product.php` | One shoe's page, e.g. `product.php?id=3` |
| `cart.php` | The cart table |

## Step 1 — Sessions: how the site remembers you (ch. 8.1.2)
Websites forget everything between pages. A **session** fixes that: PHP gives each visitor a hidden ID (in a cookie) and a private `$_SESSION` array that survives from page to page.

Two rules from the book:
1. Call `session_start()` **before any HTML is printed**. That's why `init.php` exists: it runs first on every page, before `header.php`.
2. Read and write `$_SESSION` like any associative array.

Our cart is one entry in it:
```php
$_SESSION['cart'] = [3 => 2, 2 => 1];   // product id => quantity
```
That means "2 pairs of shoe #3, 1 pair of shoe #2".

**We store only IDs and quantities, never prices.** Prices are read fresh from the database every time, so nobody can edit their way to a cheaper shoe, and if you change a price it updates in everyone's cart.

## Step 2 — The product page and `$_GET` (`product.php`)
Each card on the homepage now links to `product.php?id=3`. The page reads the number:
```php
$id = (int) ($_GET['id'] ?? 0);
$shoe = find_product($pdo, $id);   // prepared statement inside
```
`(int)` forces the value to be a whole number, so `abc` becomes `0` and junk can't get through. If the shoe isn't found, the page sends a real **404 Not Found** with `http_response_code(404)`.

## Step 3 — The "Add to cart" form (ch. 1.7)
```html
<form method="post">
    <input type="number" name="qty" value="1" min="1" max="2">
    <button type="submit">Add to cart</button>
</form>
```
With no `action`, the form posts back to the same page. At the top of `product.php`:
```php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    cart_add($pdo, $shoe['id'], (int) $_POST['qty']);
    flash('Added to your cart.');
    redirect('cart.php');
}
```
The `max="2"` in the HTML is just a convenience. Anyone can change HTML in their browser, which is the same warning the book gives about uploads in ch. 2.2.1. The real limit is enforced in PHP: `cart_add()` never lets the quantity go over `stock`.

## Step 4 — Post/Redirect/Get
After handling a form, we always `redirect()` to a normal page. Without that, pressing Refresh asks "Resubmit form?" and could add the shoe twice. The book's session example skips this; real shops always do it.

## Step 5 — Flash messages
`flash('Added to your cart.')` saves a one-time message in the session. The next page shows it once, and then it's gone. That's the green bar at the top of the cart.

## Step 6 — CSRF tokens (security)
Every form includes a hidden random token: `<?= csrf_field() ?>`. `csrf_check()` rejects any POST without the matching token. This stops another website from secretly submitting forms on your site using a visitor's session. Every form you build from now on gets one.

## Step 7 — The cart table (ch. 8.1.3)
`cart.php` uses `<table>`, `<thead>`, `<tbody>` and `<tfoot>` from the book's table chapter. On phones, a little CSS turns each row into a card so it stays readable.

## What we tested
- Adding 5 pairs when only 2 are in stock → capped at 2
- Adding the last pair twice → "You have every pair we've got in your cart"
- A shoe sells out while in someone's cart → it drops out of the cart automatically
- A form submitted without the token → rejected (400)
- `product.php?id=999` or `?id=abc` → 404 page
- A shoe named `<script>alert(1)</script>` → shown as plain text, not run

## Where the cookbook is out of date
- Its session example checks `if($_SESSION['num']==null)` before the value exists, which throws a warning in modern PHP. Use `isset()` or `??` instead, as `cart.php` does.
- It stores each form's data in numbered keys (`first`, `first1`, `first2`...). An array (`$_SESSION['cart'][$id] = $qty`) handles any number of items.

## Try it yourself
1. Add a "Continue shopping" link under the flash message on the cart page.
2. Show the cart's subtotal in the header next to the count.
3. In phpMyAdmin, change a shoe's price while it's in your cart, then refresh the cart.
