<?php
// admin/logout.php: logs out. Only accepts a POST with a CSRF token,
// so a sneaky link or image elsewhere can't log you out.

require '../includes/init.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    admin_logout();
    flash('You have been logged out.');
}
redirect('login.php');
