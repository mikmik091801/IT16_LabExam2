<?php
/**
 * db.php
 * Establishes the database connection.
 *
 * Improvements over the original:
 *  - Credentials moved to config.php (no hardcoding in app logic).
 *  - mysqli set to throw exceptions on error (mysqli_report) so failures are
 *    handled, not silently ignored.
 *  - Connection errors are logged server-side and a generic message is shown
 *    to the user (no leaking of internal details / stack traces).
 *  - Character set explicitly set to utf8mb4 to avoid encoding-based injection.
 */

require_once __DIR__ . '/config.php';

// Throw exceptions instead of returning false / emitting warnings.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    // Log the real error for the developer, show a safe message to the user.
    error_log('DB connection failed: ' . $e->getMessage());
    http_response_code(500);
    die('A database error occurred. Please try again later.');
}
