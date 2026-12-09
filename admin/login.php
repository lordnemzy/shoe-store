<?php
// admin/login.php: the admin login form (Cookbook ch. 6.4).

require '../includes/init.php';

if (!admin_exists($pdo)) {
    redirect('setup.php');        // first time: create an account
}
if (is_admin()) {
    redirect('index.php');        // already logged in
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim($_POST['username'] ?? '');
    $result = admin_login($pdo, $username, $_POST['password'] ?? '');

    if ($result === 'ok') {
        redirect('index.php');
    } elseif ($result === 'locked') {
        $error = 'Too many wrong passwords. This account is locked for ' . LOCKOUT_MINUTES . ' minutes.';
    } else {
        // Same message whether the username or the password was wrong.
        $error = 'Wrong username or password.';
    }
}

$pageTitle = 'Log in';
require '_header.php';
?>

<div class="auth-box">
    <h1>Admin login</h1>

    <?php if ($error): ?>
        <p class="error"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="post" class="stack">
        <?= csrf_field() ?>
        <label>Username
            <input type="text" name="username" value="<?= e($username) ?>" required autofocus autocomplete="username">
        </label>
        <label>Password
            <input type="password" name="password" required autocomplete="current-password">
        </label>
        <button type="submit" class="btn">Log in</button>
    </form>
</div>

<?php include '../includes/footer.php'; ?>
