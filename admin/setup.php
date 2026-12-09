<?php
// admin/setup.php: create the FIRST admin account.
// It only works while there are no admins. After that it refuses to run,
// so nobody can use it to make themselves an admin later.
//
// The cookbook's create_user.php puts the password in the URL
// (?username=...&password=...). Never do that: URLs end up in browser
// history and server logs. We use a POST form instead.

require '../includes/init.php';

if (admin_exists($pdo)) {
    flash('An admin account already exists. Please log in.');
    redirect('login.php');
}

$errors = [];
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
        $errors[] = 'Username must be 3–50 letters, numbers or underscores.';
    }
    if (strlen($password) < 10) {
        $errors[] = 'Password must be at least 10 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The two passwords don\'t match.';
    }

    if (!$errors) {
        create_admin($pdo, $username, $password);
        admin_login($pdo, $username, $password);
        flash('Welcome! Your admin account is ready.');
        redirect('index.php');
    }
}

$pageTitle = 'Set up admin';
require '_header.php';
?>

<div class="auth-box">
    <h1>Create your admin account</h1>
    <p class="muted">This page works only once. After this, use the login page.</p>

    <?php foreach ($errors as $error): ?>
        <p class="error"><?= e($error) ?></p>
    <?php endforeach; ?>

    <form method="post" class="stack">
        <?= csrf_field() ?>
        <label>Username <small>(3–50 letters, numbers or _ only. No spaces, dots or @)</small>
            <input type="text" name="username" value="<?= e($username) ?>" required autocomplete="username"
                   pattern="[A-Za-z0-9_]{3,50}" title="3–50 letters, numbers or underscores. No spaces, dots or @.">
        </label>
        <label>Password <small>(at least 10 characters)</small>
            <input type="password" name="password" required minlength="10" autocomplete="new-password">
        </label>
        <label>Type the password again
            <input type="password" name="confirm" required minlength="10" autocomplete="new-password">
        </label>
        <button type="submit" class="btn">Create account</button>
    </form>
</div>

<?php include '../includes/footer.php'; ?>
