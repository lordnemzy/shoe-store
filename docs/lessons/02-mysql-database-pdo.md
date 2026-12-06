# Lesson 2 — Moving the shoes into a MySQL database

**Cookbook chapters used:** 1.6 Connecting to a Database (1.6.4 PDO) · 1.7 Form Handling ($_GET) · 1.3.5 Conditionals

## Goal
Stop typing shoes into PHP code. Keep them in a **database** so the site reads whatever stock you have, and add brand filter buttons.

## Why a database?
In Lesson 1 every new shoe meant editing `products.php`. A database is like a spreadsheet the website can read and write by itself. In Lesson 4 you'll get an admin page to add shoes from your browser, and that needs a database.

## Step 1 — Start MySQL
Open the XAMPP Control Panel and click **Start** next to **MySQL** (Apache too).

## Step 2 — Create the database (`database/schema.sql`)
1. Go to `http://localhost/phpmyadmin`.
2. Click the **Import** tab.
3. Click **Choose File** and pick `C:\xampp\htdocs\shoe-store\database\schema.sql`.
4. Scroll down and click **Import** (or **Go**).

You should now see a database called **shoe_store** on the left, with a **products** table holding 4 shoes.

What the SQL does:
- `CREATE DATABASE shoe_store` makes the database.
- `CREATE TABLE products (...)` defines the columns: name, brand, size, condition, price, stock, image and description. Each column has a type: `VARCHAR` for text, `INT` for whole numbers, `DECIMAL(3,1)` so sizes like 42.5 work.
- `id ... AUTO_INCREMENT PRIMARY KEY` gives every shoe a unique number automatically.
- `INSERT INTO products ...` adds the 4 starter shoes.

## Step 3 — Your database login (`includes/db_config.php`)
`db_config.example.php` is a template. Your real copy, `db_config.php`, holds the actual login. XAMPP's default is user `root` with an **empty** password.

`db_config.php` is listed in `.gitignore`, so it **never goes to GitHub**. Real passwords must never be public, and this is the habit that keeps them safe.

## Step 4 — Connect with PDO (`includes/db.php`, ch. 1.6.4)
The cookbook shows four ways to connect. We use **PDO**, its recommended one:
```php
$pdo = new PDO('mysql:host=localhost;dbname=shoe_store;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
```
- `try { ... } catch (PDOException $ex)` catches a failed connection. Shoppers see a polite "temporarily unavailable" message instead of an error that reveals details about your server.
- `FETCH_ASSOC` makes each row come back as an associative array, `['name' => ..., 'price' => ...]`. That's the same shape as Lesson 1's array, so the HTML part of `index.php` barely changed.

## Step 5 — Read the shoes (`index.php`)
```php
$stmt = $pdo->query('SELECT * FROM products WHERE stock > 0 ORDER BY created_at DESC');
$products = $stmt->fetchAll();
```
`SELECT *` means "give me every column". `WHERE stock > 0` hides sold-out pairs. `ORDER BY created_at DESC` puts the newest first.

## Step 6 — Brand filter with a PREPARED STATEMENT (the important part)
Clicking **Nike** loads `index.php?brand=Nike`. PHP reads it with `$_GET['brand']`.

Never paste that value straight into SQL. Someone could type `?brand=x' OR 1=1--` and change your query. That attack is called **SQL injection**. Use a placeholder instead:
```php
$stmt = $pdo->prepare('SELECT * FROM products WHERE brand = ? AND stock > 0');
$stmt->execute([$brand]);
```
The `?` holds the spot, and the value travels separately, so it can never become part of the SQL command. **Rule: any value that comes from a visitor goes through `prepare()` + `execute()`.** (We tested that exact attack. It just shows "0 pairs available".)

## Where the cookbook is out of date
- **`mysql_connect()` (1.6.1) no longer exists.** It was removed in PHP 7, and code using it crashes on modern PHP.
- Its PDO example creates `$dbConnect` but then calls `$conn->setAttribute(...)`, a typo that would fail. Ours passes the options straight into `new PDO(...)`.
- It hard-codes the password inside the connection code. We keep it in a separate, git-ignored file.

## Try it yourself
1. In phpMyAdmin, open **products** → **Insert**, add a shoe, and refresh the shop. It appears with no code changes.
2. Set a shoe's `stock` to 0. It disappears from the shop.
3. Add a brand you don't have yet (e.g. "Puma"). A new filter button appears by itself.
