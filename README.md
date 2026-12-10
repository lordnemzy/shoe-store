# SoleSwap — Sneaker Resale Store

An e-commerce website for reselling shoes, built from scratch in **PHP** and **MySQL** while working through the *PHP Programming Cookbook*. Every lesson ends with a checkpoint commit, so the history of this repo shows the store growing step by step.

## Progress

| Lesson | What it adds | Status |
|---|---|---|
| 1 | Project setup, shared header/footer, shoe catalog | ✅ Done |
| 2 | Products stored in a MySQL database (PDO), brand filter | ✅ Done |
| 3 | Product page and shopping cart (forms + sessions) | ✅ Done |
| 4 | Admin login and adding shoes with photo upload | ✅ Done |
| 5 | Checkout, orders and email confirmation | ✅ Done |
| 6 | Production-ready: hidden errors, HTTPS, locked-down files, system check | ✅ Done |
| 7 | Card payments with Paystack | ⏳ Next |

Lesson notes are in [`docs/lessons`](docs/lessons). To put the store online, follow [`docs/DEPLOY.md`](docs/DEPLOY.md).

## Run it locally

1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL**.
2. Put this folder inside `C:\xampp\htdocs\` (Windows) or `/Applications/XAMPP/htdocs/` (Mac).
3. Create the database: open <http://localhost/phpmyadmin> → **Import** → choose `database/schema.sql` → **Import**.
4. Copy `includes/db_config.example.php` to `includes/db_config.php` (the defaults match XAMPP).
5. Copy `includes/env.example.php` to `includes/env.php` and put your bank details there (it's git-ignored, so they never reach GitHub). Without it, local defaults and placeholders are used.
6. Open <http://localhost/shoe-store/> in your browser.
7. Open <http://localhost/shoe-store/admin/> to create your admin account and start adding shoes.

Upgrading an existing install? Import only the newer `database/lesson-XX-*.sql` files. They add tables without touching your products.

## Project structure

```
shoe-store/
├── index.php                  # shop homepage (catalog + brand filter)
├── product.php                # one shoe's page + add-to-cart form
├── cart.php                   # shopping cart
├── checkout.php               # customer details + place order
├── order-complete.php         # thank-you page (only the buyer can see it)
├── admin/
│   ├── setup.php              # create the first admin account (works once)
│   ├── login.php, logout.php  # admin sign in / out
│   ├── index.php              # all shoes, edit / delete
│   ├── orders.php, order.php  # orders list, order details + status
│   ├── system.php             # ✓/✗ checklist for a live server
│   └── product-form.php       # add or edit a shoe, with photo upload
├── database/
│   ├── schema.sql             # full database for a fresh install
│   ├── lesson-04-admins.sql   # adds the admins table to an existing install
│   └── lesson-05-orders.sql   # adds the orders tables to an existing install
├── includes/
│   ├── init.php               # loads settings, errors, HTTPS, session, everything (required first)
│   ├── config.php             # store-wide settings (name, currency, bank details)
│   ├── env.example.php        # template for per-machine settings (real env.php is git-ignored)
│   ├── errors.php             # show errors locally; hide + log them in production
│   ├── cart.php               # cart functions (session-based)
│   ├── auth.php               # admin login, lockout, require_admin()
│   ├── upload.php             # secure photo upload
│   ├── orders.php             # place_order() transaction, order status
│   ├── mailer.php             # confirmation emails (log locally, send when live)
│   ├── db.php                 # PDO database connection
│   ├── db_config.example.php  # template for your DB login (real one is git-ignored)
│   ├── functions.php          # helpers: e(), format_price(), redirect(), flash(), CSRF
│   ├── header.php             # top of every page
│   └── footer.php             # bottom of every page
├── assets/
│   ├── css/style.css
│   └── images/
├── uploads/
│   └── .htaccess              # blocks scripts in the uploads folder (photos are git-ignored)
├── storage/
│   └── .htaccess              # blocks browser access (logged emails are git-ignored)
├── .htaccess                  # blocks private files/folders, security headers
└── docs/
    ├── DEPLOY.md              # how to put the store on a cPanel host
    └── lessons/               # notes for each lesson
```

## Security practices so far

- All output escaped with `htmlspecialchars()` to prevent XSS
- All visitor input sent to the database through PDO prepared statements to prevent SQL injection
- CSRF tokens on every form
- Stock limits and prices enforced on the server, never trusted from the browser
- Post/Redirect/Get after every form so refreshing can't resubmit
- Admin passwords hashed with bcrypt (`password_hash`), session ID regenerated on login
- Account lockout after 5 wrong passwords; same error for unknown user and wrong password
- Uploads checked by real content type and size, renamed randomly, stored where scripts can't run
- Orders placed in a database transaction with row locks, so the last pair can never be sold twice
- Email addresses validated and subjects stripped of line breaks to prevent header injection
- Order confirmation pages visible only to the buyer's session; random, unguessable order references
- Customer data (logged emails) blocked from the web and kept out of version control
- Production mode hides errors from visitors and logs them privately
- HTTPS forced with HSTS; session cookie marked secure
- Private folders, hidden files (including `.git`) and `.sql`/`.md` files blocked by Apache
- Security headers: `nosniff`, `X-Frame-Options`, `Referrer-Policy`
- Database credentials and per-machine settings kept out of version control

## Tech

PHP 8 · MySQL / MariaDB (PDO, transactions) · HTML · CSS
