# Putting SoleSwap online (cPanel hosting)

Almost every shared host in Nigeria and abroad uses **cPanel**, a control panel for your hosting account. These steps work for any of them. Expect about an hour the first time.

## What to buy
- **Hosting** with: cPanel, **PHP 8.1 or newer**, **MySQL/MariaDB**, free **SSL** ("AutoSSL" or "Let's Encrypt"), and **email accounts**. The cheapest shared plan is enough to start.
- **A domain**, e.g. `soleswap.ng` or `soleswap.com.ng`. Most hosts sell one with the plan.

## 1. Back up your PC's database
1. Start XAMPP (Apache + MySQL) and open <http://localhost/phpmyadmin>.
2. Click **shoe_store** on the left → **Export** tab → keep **Quick** and **SQL** → **Export**.
3. You get `shoe_store.sql`. It holds your shoes, your admin account (password hash only) and any orders.

## 2. Create the database on the host
1. cPanel → **MySQL® Database Wizard**.
2. Database name: `shoestore` → cPanel adds your account name in front, e.g. `nemzy_shoestore`. **Write the full name down.**
3. Create a user, e.g. `nemzy_shop`, with the **Password Generator**. **Write the password down.**
4. Tick **ALL PRIVILEGES** → **Next step**.

## 3. Import your data
1. cPanel → **phpMyAdmin** → click your new database (`nemzy_shoestore`) on the left.
2. **Import** tab → choose `shoe_store.sql` from step 1 → **Import**.
3. You should see `admins`, `order_items`, `orders`, `products`.

> Import the **export from step 1**, not `schema.sql` (that would replace your shoes with the 4 samples) and not the `lesson-XX` files (your export already includes those tables).

## 4. Upload the files
1. On your PC, open `C:\xampp\htdocs\`, right-click **shoe-store** → **Compress to ZIP file**.
2. cPanel → **File Manager** → open **public_html** (the folder your domain shows).
3. **Settings** (top right) → tick **Show Hidden Files (dotfiles)**. Without this you won't see the `.htaccess` safety files.
4. **Upload** → choose the ZIP → when done, right-click it → **Extract**.
5. Open the extracted `shoe-store` folder → **Select All** → **Move** → to `/public_html`. The shop then lives at `yourdomain.com` instead of `yourdomain.com/shoe-store`.
6. Delete the ZIP and the empty `shoe-store` folder. You can also delete `storage/emails/` (test emails from your PC).

## 5. Tell the site about its new home
In File Manager, go to `public_html/includes/`:

**`db_config.php`**: right-click → **Edit**, and use the details from step 2:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'nemzy_shoestore');   // full name with the prefix
define('DB_USER', 'nemzy_shop');
define('DB_PASS', 'the-generated-password');
```

**`env.php`**: right-click `env.example.php` → **Copy** → name it `env.php` → **Edit**:
```php
define('APP_ENV', 'production');
define('BASE_URL', 'https://www.yourdomain.com');
define('FORCE_HTTPS', false);   // turn on in step 7
define('MAIL_MODE', 'mail');
define('STORE_EMAIL', 'orders@yourdomain.com');
define('BANK_NAME', 'Your real bank');
define('BANK_ACCOUNT_NAME', 'Your account name');
define('BANK_ACCOUNT_NUMBER', '0123456789');
```

## 6. PHP version and email
1. cPanel → **Select PHP Version** → choose **8.1 or newer** → **Extensions** tab → make sure `pdo_mysql`, `mbstring` and `fileinfo` are ticked.
2. cPanel → **Email Accounts** → **Create** → `orders@yourdomain.com`. Customers' replies arrive here, and you can read it in cPanel's **Webmail** or add it to your phone's mail app.

## 7. HTTPS (the padlock)
1. cPanel → **SSL/TLS Status** → **Run AutoSSL**. It can take a few minutes, and up to a day for a brand-new domain.
2. Visit `https://yourdomain.com`. When the padlock shows, edit `env.php` again and set `FORCE_HTTPS` to `true`.

## 8. Check everything
1. Visit `https://yourdomain.com/admin/` and log in with **the same username and password as on your PC** (your account came across in the database).
2. Open **System check**. Fix anything with a ✗; each one says how.
3. Place a real test order with your own email address. Check the confirmation email arrives (look in spam too), then cancel the order in admin.

## Keeping it running
- **Backups:** once a week, phpMyAdmin → Export (as in step 1), and download `public_html/uploads/products/` (your photos). Many hosts also have a **Backup** button in cPanel.
- **Updating the code later:** upload only the files that changed. **Never overwrite `includes/db_config.php` or `includes/env.php` on the server**; they're different from your PC's.
- **Something broken?** Look in `public_html/storage/logs/php-errors.log` (visitors can't see it, but you can in File Manager).
