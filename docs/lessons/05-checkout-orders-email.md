# Lesson 5 — Checkout, orders and confirmation emails

**Cookbook chapters used:** 3 Sending Emails · 4 Dates and Time · 1.6 Databases (PDO) · 1.7 Forms · 8.1.2 Sessions

## Goal
Turn a cart into a real order: the shopper enters their details, the order is saved, stock goes down, they get a confirmation page and email, and you manage orders in the admin area.

## Setup on your PC (one time)
1. In phpMyAdmin, click **shoe_store** → **Import** → choose `database/lesson-05-orders.sql` → **Import**. It only *adds* the `orders` and `order_items` tables, so your shoes and admin account are untouched.
2. Open `includes/config.php` and set your real `BANK_NAME`, `BANK_ACCOUNT_NAME` and `BANK_ACCOUNT_NUMBER`, plus `DELIVERY_FEE`.
3. Place a test order. The emails appear as `.txt` files in `storage/emails/`.

## New files
| File | Job |
|---|---|
| `includes/orders.php` | `validate_checkout()`, `place_order()` (the transaction), `find_order()`, `update_order_status()` |
| `includes/mailer.php` | `send_email()` (log or send), the customer confirmation and the owner's new-order alert |
| `checkout.php` | Details form + order summary; places the order |
| `order-complete.php` | Thank-you page with payment instructions (visible only to the buyer) |
| `admin/orders.php` | All orders, filter by status |
| `admin/order.php` | One order: customer, address, items, change status |
| `storage/.htaccess` | Blocks browser access to the saved emails |
| `database/lesson-05-orders.sql` | The two new tables |

## Idea 1 — An order is a snapshot
`orders` has one row per order. `order_items` has one row per shoe, with the **name, size and price copied in** at the moment of purchase. Like a paper receipt, it doesn't change if you later edit the price or delete the product. `product_id` is linked to `products` with `ON DELETE SET NULL`, so deleting a shoe keeps its old orders and just marks it "product since deleted".

## Idea 2 — Transactions and row locks (the "last pair" problem)
Two people click **Place order** on your last pair at the same time. A naive store checks stock (both see 1) and then saves both orders: one pair sold twice.

```php
$pdo->beginTransaction();                                        // all or nothing
$lock = $pdo->prepare('SELECT ... FROM products WHERE id = ? FOR UPDATE');  // read + lock
// ... check stock, insert the order and items, reduce stock ...
$pdo->commit();                                                  // save it all, release locks
// on any error: $pdo->rollBack();                               // undo every step
```
- `FOR UPDATE` locks the shoe's row, so the second buyer **waits** until the first commits, then sees stock 0 and gets "Sorry, it just sold out".
- `rollBack()` means you can never end up with stock taken but no order saved, or the other way round.
- Shoes are locked in **ID order** (`sort($productIds)`) so two checkouts can't wait on each other forever (a *deadlock*).

**Tested:** 10 buyers raced for 1 pair as 10 parallel processes. Exactly 1 order was saved, 9 got "sold out", and stock ended at 0. The naive version let all 10 think they'd bought it; 9 crashed only because `stock` is `UNSIGNED` (can't go below 0).

## Idea 3 — Emails (ch. 3)
PHP's `mail()` needs a mail server. On your PC there isn't one, so `MAIL_MODE = 'log'` saves each email as a text file instead. On the live site (Lesson 6) you switch to `'mail'`. **One setting, no code changes.**

- **From the book:** `Content-Type: text/plain; charset=UTF-8` so ₦ arrives intact (3.2.1), and `\r\n` between headers.
- **Header injection** (not in the book): a line break in an email address or subject lets an attacker add their own headers, like `Bcc: 5000 strangers`, and use your store to spam. We validate the address with `filter_var(..., FILTER_VALIDATE_EMAIL)` and strip line breaks from subjects.
- **Order first, email second:** the email is sent only after the order is saved, and a failed email never cancels an order.
- Saved emails hold customers' private details, so they're blocked from the browser (`storage/.htaccess`) and kept off GitHub (`.gitignore`).

## Idea 4 — Dates and time zones (ch. 4)
The book's advice: store time in one standard way, and convert it when you *show* it.
- `date_default_timezone_set('Africa/Lagos')` in `config.php` sets PHP's clock.
- `SET time_zone = '+01:00'` in `db.php` makes MySQL agree, so `NOW()` and PHP's `date()` match.
- `format_date()` uses the `DateTime` class (4.3.3) to turn `2026-12-10 14:05:00` into **10 Dec 2026, 14:05**.

## Other things worth knowing
- **Random order references** (`SS-7KQ4MZ`, made with `random_int()`). Sequential numbers (#1, #2…) reveal your sales volume and let people guess other orders. There's no `0/O/1/I`, so references are easy to read out on the phone.
- **The thank-you page is private.** It opens only for the session that placed the order (`$_SESSION['my_orders']`). Anyone else gets "not found".
- **Cancelling restocks** the shoes in a transaction, and a cancelled order can't be reopened (its stock is already back on sale).
- **`GROUP BY`**: `SELECT status, COUNT(*) FROM orders GROUP BY status` counts every status in one query, for the filter buttons.

## The bug the tests caught
With 2 shoes in the cart and 1 selling out during checkout, the order went through with **only 1 shoe, without asking**. The cart had quietly dropped the sold-out shoe. Now `cart_contents()` reports `'changed' => true`, and checkout stops with *"X sold out and was removed. Please check your order below and place it again."* The first test used a 1-item cart, which hid the bug, so **always test with realistic data**.

## What we tested
- An empty cart can't check out; bad details show every error and keep the form filled in
- A real order: correct totals, stock reduced, cart emptied, 2 emails logged, Lagos time
- A stranger can't open someone's thank-you page (404); the buyer can refresh it
- Status: pending → paid → shipped; an unknown status is rejected; cancel → stock back; a cancelled order can't be changed
- A shoe sells out mid-checkout (1 of 2, and all of them) → the shopper is told, and no partial order is saved
- An email with a hidden `Bcc:` header → rejected
- A deleted product → its old orders still show it
- Under Apache: saved emails and `storage/` return 403
- A fresh install from `schema.sql` works, and re-running it keeps the admin account

## Where the cookbook is out of date
- **It puts your Gmail password in a config file.** Gmail has refused plain-password sign-ins from apps since 2022 (you'd need an "app password"), and a password in a file is easy to leak. On a real host, use the host's mail service or an email API.
- It uses **sSMTP, which is no longer maintained**, and `php5` package names.
- It doesn't mention **header injection** at all.

## Try it yourself
1. Set your real bank details and delivery fee in `config.php`.
2. Place an order on your own store, then find the email in `storage/emails/` and open it in Notepad.
3. In admin, move the order to **Paid → Shipped**. Then place another one and **Cancel** it, and watch the stock go back up on the Products page.
