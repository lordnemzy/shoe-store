# Lesson 4 — Admin login and adding shoes with photos

**Cookbook chapters used:** 6 Login Form (6.2 password storage, 6.3 creating users, 6.4 login) · 2 File Upload (2.2 upload form, 2.3.1 secure upload) · 1.7 Forms

## Goal
A private admin area at `/admin` where you log in and add, edit or delete shoes, with real photos, straight from your browser. No more phpMyAdmin for everyday stock.

## Setup on your PC (one time)
1. In phpMyAdmin, click **shoe_store** on the left → **Import** → choose `database/lesson-04-admins.sql` → **Import**. This adds the `admins` table and doesn't touch your shoes.
2. Visit `http://localhost/shoe-store/admin/`. The first time, it sends you to **setup.php** to create your account.
3. Choose a username and a password of at least 10 characters. After that, setup.php locks itself and you use the login page.

## New files
| File | Job |
|---|---|
| `includes/auth.php` | `admin_login()`, `require_admin()`, `admin_logout()`, `create_admin()` |
| `includes/upload.php` | `save_product_image()`, `delete_product_image()` |
| `uploads/.htaccess` | Stops Apache from running anything in the uploads folder |
| `admin/setup.php` | Create the first admin account (works only once) |
| `admin/login.php` / `logout.php` | Log in and out |
| `admin/index.php` | All shoes, with Edit and Delete |
| `admin/product-form.php` | One form for adding AND editing a shoe |
| `database/lesson-04-admins.sql` | The new `admins` table |

## Part A — Passwords (ch. 6.2)
The book ranks the ways to store a password from worst to best:
1. **Plain text**: anyone who sees the database knows every password.
2. **Hash** (e.g. `sha1`): better, but attackers have huge tables of precomputed hashes.
3. **Hash + salt**: each password gets random extra bytes, so those tables don't work.
4. **Key derivation function (bcrypt)**: salted *and* deliberately slow, so guessing billions of passwords takes forever.

PHP does option 4 for you in two functions:
```php
$hash = password_hash($password, PASSWORD_DEFAULT);   // when creating the account
password_verify($typedPassword, $hash);              // when logging in → true/false
```
Your database stores something like `$2y$10$...` (60 characters). Your real password is never stored, so even you can't read it back. If you forget it, you make a new one.

## Part B — Logging in (ch. 6.4)
`admin_login()` in `includes/auth.php`:
1. Finds the user with a **prepared statement**.
2. Checks the password with `password_verify()`.
3. On success, calls `session_regenerate_id(true)` (a new session ID, so a stolen old one is useless) and saves `$_SESSION['admin_id']`.

Every admin page starts with `require_admin();`. If you're not logged in, it sends you to the login page before anything else runs.

Extra protection the book doesn't cover:
- **Lockout:** 5 wrong passwords in a row lock the account for 15 minutes. That turns millions of guesses into a handful per hour.
- **Same message for a wrong username or a wrong password**, so attackers can't discover your username.
- **The session cookie is `httponly` and `samesite`** (in `init.php`), so scripts and other sites can't grab it.
- **Logout is a POST form with a CSRF token**, so a sneaky link can't log you out.

## Part C — Uploading photos (ch. 2)
The form needs one special attribute, or the file never arrives:
```html
<form method="post" enctype="multipart/form-data">
    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
```
PHP puts the upload in `$_FILES['photo']`: `name`, `tmp_name`, `size` and `error`.

The book's key lesson (2.2.1) is that **`accept=` in HTML is NOT security**: anyone can bypass it. So `save_product_image()` checks everything on the server:
| Check | How | Stops |
|---|---|---|
| Really an upload | `is_uploaded_file()` | Tricks that point at other files on your server |
| Size | `$file['size'] <= 3 MB` | Huge files filling your disk |
| Real content type | `finfo` + `getimagesize()` read *inside* the file | A PHP script renamed `shoe.jpg` |
| New random name | `bin2hex(random_bytes(16)) . '.jpg'` | Overwriting files, `../` path tricks, guessing others' uploads |
| No scripts in the folder | `uploads/.htaccess` | Running anything that slips through anyway |

## Part D — One form for add AND edit (`product-form.php`)
- `product-form.php` → empty form → `INSERT`
- `product-form.php?id=3` → filled-in form → `UPDATE ... WHERE id = 3`

If validation fails, the form shows a list of errors and **keeps what you typed**. Every value is checked in PHP, not just with `required` / `min` / `max` in the HTML. When you replace a photo, the old file is deleted so the uploads folder doesn't fill up with orphans.

## What we tested
- Admin pages while logged out → sent to the login page
- A weak setup password, or mismatched passwords → errors; setup.php refuses once an admin exists
- The password is stored as a 60-character bcrypt hash; the session ID changes on login
- 5 wrong passwords → locked, and even the right password is refused until the lock ends
- A PHP file named `.jpg`, a PHP file with a fake image header, and a 3.3 MB photo → all rejected, nothing saved
- Add with a photo → random filename, shows in the shop; edit with a new photo → old photo deleted; stock 0 → hidden from the shop but still in admin; delete → row and photo gone
- Under real Apache, `uploads/` serves photos but blocks `.php`, `.phtml` and `.html` files, plus folder listings (403)

## Where the cookbook is out of date
- **`create_user.php?username=...&password=...` puts the password in the URL.** URLs are saved in browser history and server logs. We use a POST form that works only once.
- **`mcrypt_create_iv()` was removed in PHP 7.2**, and passing your own `salt` to `password_hash()` is deprecated. Let `password_hash()` make the salt.
- **Its upload script keeps the original filename** (`basename($_FILES['file']['name'])`). Two uploads named `photo.jpg` would overwrite each other. We always generate a new name.
- **Its login prints `"Hello $username"` without escaping** (an XSS hole). We print everything through `e()`.
- It uses a fixed bcrypt cost of 14 (about 1 second per login). We use `PASSWORD_DEFAULT` plus `password_needs_rehash()`, which upgrades automatically as PHP improves.

## Try it yourself
1. Add a real pair you're selling, with a photo from your phone.
2. Edit it and set stock to 0. It vanishes from the shop. Set it back to 1.
3. Type the wrong password 5 times and watch the lock kick in. (Unlock early in phpMyAdmin: set `locked_until` to NULL.)
