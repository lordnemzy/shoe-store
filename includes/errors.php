<?php
// ------------------------------------------------------------
// errors.php: what happens when something goes wrong (Lesson 6).
//
//   local      -> show the full error on screen, so you can fix it fast
//   production -> show visitors a calm "something went wrong" page, and
//                 write the real details to storage/logs/php-errors.log
//
// Why hide errors online? A message like "Fatal error in
// C:\xampp\htdocs\shoe-store\admin\_header.php:17" tells an attacker
// your folder layout, file names and which part is broken.
// ------------------------------------------------------------

const ERROR_LOG_FILE = __DIR__ . '/../storage/logs/php-errors.log';

error_reporting(E_ALL);   // always notice every problem; only WHERE it's shown changes

if (APP_ENV === 'production') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    if (!is_dir(dirname(ERROR_LOG_FILE))) {
        @mkdir(dirname(ERROR_LOG_FILE), 0755, true);
    }
    ini_set('error_log', ERROR_LOG_FILE);
} else {
    ini_set('display_errors', '1');
}

/**
 * Last line of defence: any exception nobody caught ends up here.
 * We log it, then show a friendly page instead of a white screen or a raw error.
 */
set_exception_handler(function (Throwable $e) {
    error_log(sprintf(
        "Uncaught %s: %s in %s:%d\n%s",
        get_class($e), $e->getMessage(), $e->getFile(), $e->getLine(), $e->getTraceAsString()
    ));

    if (!headers_sent()) {
        http_response_code(500);
    }
    if (APP_ENV !== 'production') {
        // On your PC: show everything.
        echo '<pre style="white-space:pre-wrap;padding:16px;background:#fdecea;color:#8a1c13">'
           . htmlspecialchars((string) $e) . '</pre>';
        return;
    }
    // Online: a calm message, no technical details.
    echo '<!DOCTYPE html><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>Something went wrong</title>'
       . '<div style="font-family:system-ui,sans-serif;max-width:480px;margin:80px auto;padding:0 16px;text-align:center">'
       . '<h1>Sorry, something went wrong.</h1>'
       . '<p>We\'ve been notified. Please try again in a minute.</p>'
       . '<p><a href="' . htmlspecialchars(BASE_URL) . '/">Back to the shop</a></p></div>';
});
