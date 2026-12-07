# SoleSwap — Sneaker Resale Store

An e-commerce website for reselling shoes, built from scratch in **PHP** and **MySQL** while working through the *PHP Programming Cookbook*. Every lesson ends with a checkpoint commit, so the history of this repo shows the store growing step by step.

## Progress

| Lesson | What it adds | Status |
|---|---|---|
| 1 | Project setup, shared header/footer, shoe catalog | ✅ Done |
| 2 | Products stored in a MySQL database (PDO), brand filter | ✅ Done |
| 3 | Product page and shopping cart (forms + sessions) | ✅ Done |
| 4 | Admin login and adding shoes with photo upload | ⏳ Next |
| 5 | Checkout, orders and email confirmation | ⬜ |
| 6 | Putting the site online | ⬜ |

Lesson notes are in [`docs/lessons`](docs/lessons).

## Run it locally

1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL**.
2. Put this folder inside `C:\xampp\htdocs\` (Windows) or `/Applications/XAMPP/htdocs/` (Mac).
3. Create the database: open <http://localhost/phpmyadmin> → **Import** → choose `database/schema.sql` → **Import**.
4. Copy `includes/db_config.example.php` to `includes/db_config.php` (the defaults match XAMPP).
5. Open <http://localhost/shoe-store/> in your browser.

## Project structure

```
shoe-store/
├── index.php                  # shop homepage (catalog + brand filter)
├── product.php                # one shoe's page + add-to-cart form
├── cart.php                   # shopping cart
├── database/
│   └── schema.sql             # creates the database, table and starter shoes
├── includes/
│   ├── init.php               # starts the session, loads everything (required first)
│   ├── config.php             # store name, currency
│   ├── cart.php               # cart functions (session-based)
│   ├── db.php                 # PDO database connection
│   ├── db_config.example.php  # template for your DB login (real one is git-ignored)
│   ├── functions.php          # helpers: e(), format_price(), redirect(), flash(), CSRF
│   ├── header.php             # top of every page
│   └── footer.php             # bottom of every page
├── assets/
│   ├── css/style.css
│   └── images/
└── docs/lessons/              # notes for each lesson
```

## Security practices so far

- All output escaped with `htmlspecialchars()` to prevent XSS
- All visitor input sent to the database through PDO prepared statements to prevent SQL injection
- CSRF tokens on every form
- Stock limits and prices enforced on the server, never trusted from the browser
- Post/Redirect/Get after every form so refreshing can't resubmit
- Database credentials kept out of version control

## Tech

PHP 8 · MySQL / MariaDB (PDO) · HTML · CSS
