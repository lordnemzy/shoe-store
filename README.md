# SoleSwap — Sneaker Resale Store

An e-commerce website for reselling shoes, built from scratch in **PHP** and **MySQL** while working through the *PHP Programming Cookbook*. Every lesson ends with a checkpoint commit, so the history of this repo shows the store growing step by step.

## Progress

| Lesson | What it adds | Status |
|---|---|---|
| 1 | Project setup, shared header/footer, shoe catalog | ✅ Done |
| 2 | Products stored in a MySQL database (PDO) | ⏳ Next |
| 3 | Product page and shopping cart (forms + sessions) | ⬜ |
| 4 | Admin login and adding shoes with photo upload | ⬜ |
| 5 | Checkout, orders and email confirmation | ⬜ |
| 6 | Putting the site online | ⬜ |

Lesson notes are in [`docs/lessons`](docs/lessons).

## Run it locally

1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache**.
2. Put this folder inside `C:\xampp\htdocs\` (Windows) or `/Applications/XAMPP/htdocs/` (Mac).
3. Open <http://localhost/shoe-store/> in your browser.

Or, with PHP installed: run `php -S localhost:8000` in this folder and open <http://localhost:8000>.

## Project structure

```
shoe-store/
├── index.php            # shop homepage (catalog)
├── includes/
│   ├── config.php       # store name, currency
│   ├── functions.php    # helpers: e(), format_price(), condition_label()
│   ├── products.php     # product list (moves to a database in Lesson 2)
│   ├── header.php       # top of every page
│   └── footer.php       # bottom of every page
├── assets/
│   ├── css/style.css
│   └── images/
└── docs/lessons/        # notes for each lesson
```

## Tech

PHP 8 · MySQL / MariaDB · HTML · CSS
