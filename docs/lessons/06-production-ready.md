# Lesson 6 — Making the store production-ready

**Not in the cookbook.** The book stops at building on your own PC; this is what changes when strangers on the internet can reach your site.

## Goal
Make the same code safe to run on a public web host, then follow [`docs/DEPLOY.md`](../DEPLOY.md) to put it online.

## On your PC: nothing to do
Your PC keeps working without changes. The new settings file (`env.php`) is optional, and without it everything uses "your PC" defaults. Just open **Admin → System check** to see the new page.

## New and changed files
| File | Job |
|---|---|
| `includes/env.example.php` | Template for settings that differ per machine; copy to `env.php` (git-ignored) |
| `includes/errors.php` | Show errors on your PC; hide them from visitors and log them when live |
| `includes/init.php` | Loads settings → errors → forces HTTPS → secure session → the rest |
| `.htaccess` | No folder listings, hidden files/folders blocked, `.sql`/`.md`/`.log` blocked, security headers |
| `includes/.htaccess`, `database/.htaccess`, `docs/.htaccess` | Whole folders blocked from the browser |
| `admin/system.php` | ✓/✗ checklist after deploying, each ✗ with how to fix it |
| `docs/DEPLOY.md` | Step-by-step cPanel deployment guide |

## Idea 1 — Same code, different settings
Your PC and the live site need different settings: a different database password, emails logged versus really sent, `http://localhost` versus `https://yourdomain.com`. The professional habit is to **never edit code to switch between them**. Instead, each machine has a small private settings file:
```php
// includes/env.php on the live site (never on GitHub)
define('APP_ENV', 'production');
define('BASE_URL', 'https://www.yourdomain.com');
define('FORCE_HTTPS', true);
define('MAIL_MODE', 'mail');
```
`config.php` loads it if it exists. `config_default()` fills in anything it didn't set, using the "your PC" values.

## Idea 2 — Errors: loud for you, silent for visitors
`Fatal error … in C:\xampp\htdocs\shoe-store\admin\_header.php:17` helps you fix bugs, but it also tells an attacker your folder layout and what's broken.
- **local:** `display_errors` on; you see everything.
- **production:** `display_errors` off and `log_errors` on, writing to `storage/logs/php-errors.log` (blocked from the web, git-ignored).
- `set_exception_handler()` catches any crash nobody else caught. It logs the full details and shows visitors *"Sorry, something went wrong"* with an HTTP 500 status.

**Tested:** a page crashing with a "secret" detail showed visitors nothing technical, while the log got the full warning and crash with file and line, in Lagos time.

## Idea 3 — HTTPS everywhere
Without HTTPS, passwords and addresses cross the internet as readable text.
- `FORCE_HTTPS` → `http://` visits get a **301 redirect** to `https://`.
- **HSTS** (`Strict-Transport-Security`) → the browser remembers to always use HTTPS here.
- The session cookie gets the **`secure`** flag, so it's never sent without HTTPS.
- `is_https()` also checks `X-Forwarded-Proto`, because many hosts handle HTTPS in front of PHP and pass the visit on.

## Idea 4 — Lock down everything that isn't public
On a host, every file in `public_html` can be requested by name unless you say otherwise.
- `includes/`, `database/`, `docs/`, `storage/`: whole folders blocked (`Require all denied`).
- Files starting with `.`, and files ending in `.sql`, `.md`, `.log`, `.bak`: blocked.
- **Hidden folders like `.git`: blocked with `RedirectMatch 404`**, except `.well-known`, which your host uses to issue the free SSL certificate.
- `Options -Indexes`: a folder without an index page shows "Forbidden" instead of a list of its files.

**The bug the tests caught:** the first version blocked hidden *files* but `.git/config` still downloaded, because `config` doesn't start with a dot. A public `.git` folder hands out your whole code history, and attackers scan for it automatically. The fix checks every part of the address.

## Idea 5 — Security headers
| Header | Stops |
|---|---|
| `X-Content-Type-Options: nosniff` | The browser "guessing" that a file is a script |
| `X-Frame-Options: SAMEORIGIN` | Other sites showing your store in an invisible frame to trick clicks (clickjacking) |
| `Referrer-Policy: strict-origin-when-cross-origin` | Leaking full page addresses to other sites |

## Idea 6 — Logs are how you debug a live site
On your PC, you see errors on screen. Live, you read the log. During testing the shop suddenly said "temporarily unavailable". One line in the log, `Connection refused`, showed the test database had stopped, and it was fixed in a minute.

## What we tested (under real Apache, like XAMPP and cPanel hosts)
- Blocked (403/404): `includes/db_config.php`, `includes/env.php`, `database/schema.sql`, `README.md`, `.htaccess`, `.gitignore`, `.git/config`, `docs/…`, `storage/…`, folder listings
- Working (200): shop, product, cart, admin login, CSS, photos, `.well-known/…` (for SSL)
- Production errors hidden + logged; HTTPS redirect 301; HSTS header; `secure` cookie
- **Full deployment dress rehearsal** following `DEPLOY.md`: exported the database, imported it under a cPanel-style name and user, ran the store from a domain root (not `/shoe-store`), logged in with the same admin account, added a shoe with a photo, placed an order. All worked, with zero errors logged.

## Try it yourself
1. On your PC, open **Admin → System check**. Which items show ✗ or ! and why?
2. Visit `http://localhost/shoe-store/database/schema.sql` and `http://localhost/shoe-store/includes/db_config.php`. Both should now say **Forbidden**.
3. Read `docs/DEPLOY.md` before buying hosting, so you know what you're looking for.
