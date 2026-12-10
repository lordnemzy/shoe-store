<?php
// ------------------------------------------------------------
// db.php: connects to MySQL with PDO (Cookbook ch. 1.6.4).
// Any page that needs the database does: require 'includes/db.php';
// and then uses the $pdo variable.
// ------------------------------------------------------------

if (!file_exists(__DIR__ . '/db_config.php')) {
    die('Missing includes/db_config.php. Copy db_config.example.php to db_config.php and fill it in.');
}
require_once __DIR__ . '/db_config.php';

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // problems throw errors we can catch
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // rows come back as ['name' => ...] arrays
            PDO::ATTR_EMULATE_PREPARES   => false,                  // use the database's real prepared statements
        ]
    );

    // Lesson 5: make MySQL use the same clock as PHP (set in config.php).
    // date('P') gives the offset, e.g. "+01:00" for Lagos. Without this,
    // NOW() in MySQL could be hours off from the times PHP shows.
    $pdo->exec("SET time_zone = '" . date('P') . "'");
} catch (PDOException $ex) {
    // Log the real error for you, show a calm message to shoppers.
    error_log('Database connection failed: ' . $ex->getMessage());
    http_response_code(503);   // 503 = "temporarily unavailable", so search engines retry later
    die('Sorry, the store is temporarily unavailable. Please try again shortly.');
}
