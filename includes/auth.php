<?php
// ------------------------------------------------------------
// auth.php: admin login, logout and page protection (Cookbook ch. 6).
//
// Passwords are stored with password_hash() and checked with
// password_verify(). The real password is never saved anywhere.
// ------------------------------------------------------------

const MAX_LOGIN_ATTEMPTS = 5;    // wrong passwords in a row before locking
const LOCKOUT_MINUTES    = 15;   // how long the lock lasts

/** Is someone logged in as admin right now? */
function is_admin(): bool
{
    return !empty($_SESSION['admin_id']);
}

/** Put this at the top of every admin page. Visitors who aren't logged in get sent to the login page. */
function require_admin(): void
{
    if (!is_admin()) {
        flash('Please log in first.');
        redirect('login.php');
    }
}

/** Are there any admin accounts yet? (If not, setup.php lets you create the first one.) */
function admin_exists(PDO $pdo): bool
{
    return (int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn() > 0;
}

/** Create an admin account. The password is hashed before it touches the database. */
function create_admin(PDO $pdo, string $username, string $password): void
{
    $stmt = $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)');
    $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
}

/**
 * Try to log in. Returns 'ok', 'wrong' or 'locked'.
 *
 * Note: for a wrong username AND a wrong password we return the same
 * answer, so attackers can't find out which usernames exist.
 */
function admin_login(PDO $pdo, string $username, string $password): string
{
    $stmt = $pdo->prepare('SELECT * FROM admins WHERE username = ?');
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if (!$admin) {
        // Still run a hash check so a missing username takes as long as a real one.
        password_verify($password, '$2y$10$5xt0JZHT5nYFw3.hd3mXJ.Z9iiC2Zz54/EDclgMgMg8WfEFDBJ58a');
        return 'wrong';
    }

    if ($admin['locked_until'] !== null && strtotime($admin['locked_until']) > time()) {
        return 'locked';
    }

    if (!password_verify($password, $admin['password_hash'])) {
        $attempts = $admin['failed_attempts'] + 1;
        $lockUntil = $attempts >= MAX_LOGIN_ATTEMPTS
            ? date('Y-m-d H:i:s', time() + LOCKOUT_MINUTES * 60)
            : null;
        $pdo->prepare('UPDATE admins SET failed_attempts = ?, locked_until = ? WHERE id = ?')
            ->execute([$lockUntil ? 0 : $attempts, $lockUntil, $admin['id']]);
        return $lockUntil ? 'locked' : 'wrong';
    }

    // Correct password. If PHP's recommended hashing got stronger since this
    // password was saved, quietly re-hash it with the new settings.
    if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
        $pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $admin['id']]);
    }

    $pdo->prepare('UPDATE admins SET failed_attempts = 0, locked_until = NULL, last_login_at = NOW() WHERE id = ?')
        ->execute([$admin['id']]);

    // New session id on login, so an old (possibly stolen) id becomes useless.
    session_regenerate_id(true);
    $_SESSION['admin_id']   = (int) $admin['id'];
    $_SESSION['admin_name'] = $admin['username'];
    return 'ok';
}

function admin_logout(): void
{
    unset($_SESSION['admin_id'], $_SESSION['admin_name']);
    session_regenerate_id(true);
}
