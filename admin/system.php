<?php
// admin/system.php: "System check". Open it after uploading the store to a
// host: it tells you, with ✓ and ✗, whether everything is set up right.

require '../includes/init.php';
require '../includes/upload.php';
require_admin();

/** One row of the checklist. $ok: true = ✓, false = ✗, null = ⚠ (warning). */
function check(string $label, ?bool $ok, string $detail, string $fix = ''): array
{
    return compact('label', 'ok', 'detail', 'fix');
}

$isLive = APP_ENV === 'production';
$checks = [];

// --- Settings ---------------------------------------------------------------
$checks[] = check('Environment', true,
    $isLive ? 'production: errors are hidden from visitors and logged' : 'local: errors are shown on screen (fine on your PC)');

$checks[] = check('Private settings file (env.php)', file_exists(__DIR__ . '/../includes/env.php') ? true : ($isLive ? false : null),
    file_exists(__DIR__ . '/../includes/env.php') ? 'found' : 'missing: using the built-in local defaults',
    'Copy includes/env.example.php to includes/env.php and fill it in.');

$checks[] = check('PHP version', version_compare(PHP_VERSION, '8.0', '>='), PHP_VERSION,
    'Choose PHP 8.1 or newer in your hosting control panel (cPanel → "Select PHP Version").');

// PHP "extensions" are optional add-ons. Some hosts switch these off by default.
foreach (['pdo_mysql' => 'talking to the database', 'mbstring' => 'measuring text with ₦ and accents',
          'fileinfo' => 'checking uploaded photos are real images'] as $ext => $why) {
    $checks[] = check("PHP extension: $ext", extension_loaded($ext), extension_loaded($ext) ? "on (needed for $why)" : "OFF (needed for $why)",
        "cPanel → \"Select PHP Version\" → Extensions → tick $ext → Save.");
}

// --- Security -----------------------------------------------------------------
$checks[] = check('HTTPS (padlock)', is_https() ? true : ($isLive ? false : null),
    is_https() ? 'this page was loaded over HTTPS' : 'this page was loaded over plain http://',
    'Install the free SSL certificate in cPanel ("SSL/TLS Status" → Run AutoSSL), then set FORCE_HTTPS to true in env.php.');

$checks[] = check('Force HTTPS', FORCE_HTTPS ? true : ($isLive ? false : null),
    FORCE_HTTPS ? 'on: http:// visits are redirected to https://' : 'off',
    'Once HTTPS works, set FORCE_HTTPS to true in env.php.');

$checks[] = check('Errors hidden from visitors', ini_get('display_errors') == '0' || !$isLive ? ($isLive ? true : null) : false,
    ini_get('display_errors') == '0' ? 'yes' : 'no: errors are shown on screen',
    'Set APP_ENV to \'production\' in env.php.');

$checks[] = check('Base URL', str_starts_with(BASE_URL, 'http') && !str_ends_with(BASE_URL, '/'),
    BASE_URL, 'Set BASE_URL in env.php to your full address, like https://www.yourdomain.com (no / at the end).');

// --- Folders the site writes to ------------------------------------------------
foreach (['uploads/products' => UPLOAD_DIR, 'storage' => __DIR__ . '/../storage/'] as $name => $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $checks[] = check("Folder $name/ writable", is_writable($dir), is_writable($dir) ? 'yes' : 'no',
        "In cPanel File Manager, right-click $name → Change Permissions → 755.");
}

// --- Safety files that must have been uploaded ---------------------------------
foreach (['.htaccess', 'includes/.htaccess', 'uploads/.htaccess', 'storage/.htaccess', 'database/.htaccess'] as $file) {
    $exists = file_exists(__DIR__ . '/../' . $file);
    $checks[] = check("Protection file $file", $exists, $exists ? 'present' : 'MISSING',
        'Files starting with a dot are hidden by default. Turn on "Show Hidden Files" in your FTP program / File Manager and upload it.');
}

// --- Database --------------------------------------------------------------------
$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
$missing = array_diff(['products', 'admins', 'orders', 'order_items'], $tables);
$checks[] = check('Database tables', !$missing,
    $missing ? 'missing: ' . implode(', ', $missing) : 'all 4 tables found',
    'Import your database export (or the lesson SQL files) in phpMyAdmin.');

$dbTime = $pdo->query('SELECT NOW()')->fetchColumn();
$drift  = abs(strtotime($dbTime) - time());
$checks[] = check('Clocks agree (PHP and MySQL)', $drift < 120,
    'PHP: ' . date('H:i') . ' · MySQL: ' . date('H:i', strtotime($dbTime)), 'Check the time zone settings in config.php and db.php.');

// --- Email ------------------------------------------------------------------------
$checks[] = check('Email mode', $isLive ? MAIL_MODE === 'mail' : null,
    MAIL_MODE === 'mail' ? 'mail: emails are really sent' : 'log: emails are saved in storage/emails/, not sent',
    'Set MAIL_MODE to \'mail\' in env.php on the live site.');

$storeDomain = substr(strrchr(STORE_EMAIL, '@'), 1);
$siteDomain  = preg_replace('/^www\./', '', (string) parse_url(BASE_URL, PHP_URL_HOST));
$checks[] = check('Store email on your own domain', $isLive ? $storeDomain === $siteDomain : null,
    STORE_EMAIL, 'Create a mailbox like orders@' . ($siteDomain ?: 'yourdomain.com') . ' in cPanel → Email Accounts, and put it in STORE_EMAIL. Emails from other domains often land in spam.');

// --- Store details -------------------------------------------------------------------
$checks[] = check('Bank details set', BANK_ACCOUNT_NUMBER !== '0000000000',
    BANK_ACCOUNT_NUMBER === '0000000000' ? 'still the placeholder 0000000000' : BANK_NAME . ' · ' . BANK_ACCOUNT_NUMBER,
    'Put your real account in includes/env.php (BANK_NAME, BANK_ACCOUNT_NAME, BANK_ACCOUNT_NUMBER). Not config.php: that one is public on GitHub.');

$failed   = count(array_filter($checks, fn($c) => $c['ok'] === false));
$warnings = count(array_filter($checks, fn($c) => $c['ok'] === null));

$pageTitle = 'System check';
require '_header.php';
?>

<div class="admin-top">
    <div>
        <h1>System check</h1>
        <p class="muted">
            <?= $failed ? "$failed problem(s) to fix" : 'No problems found' ?>
            <?= $warnings ? ' · ' . $warnings . ($isLive ? ' thing(s) to check' : ' thing(s) marked ! that only apply once the store is live') : '' ?>
        </p>
    </div>
</div>

<table class="cart-table checks">
    <tbody>
    <?php foreach ($checks as $c): ?>
        <tr class="<?= $c['ok'] === false ? 'bad' : ($c['ok'] === null ? 'warn' : 'good') ?>">
            <td class="mark"><?= $c['ok'] === false ? '✗' : ($c['ok'] === null ? '!' : '✓') ?></td>
            <td>
                <strong><?= e($c['label']) ?></strong>
                <small><?= e($c['detail']) ?></small>
                <?php if ($c['ok'] === null && !$isLive): ?>
                    <small class="fix">Nothing to do on your PC. On the live site: <?= e($c['fix']) ?></small>
                <?php elseif ($c['ok'] !== true && $c['fix']): ?>
                    <small class="fix">How to fix: <?= e($c['fix']) ?></small>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<?php include '../includes/footer.php'; ?>
