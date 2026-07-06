<?php
/**
 * config.php
 * Central configuration. Credentials are kept out of the application logic
 * so they can be changed in one place and (in production) supplied through
 * environment variables instead of being hardcoded.
 *
 * SECURITY NOTE: In a real deployment the database account should NOT be
 * "root". Create a least-privilege account, e.g.:
 *   CREATE USER 'infosec_app'@'localhost' IDENTIFIED BY 'a-strong-password';
 *   GRANT SELECT, INSERT, DELETE ON infosec_lab.* TO 'infosec_app'@'localhost';
 * and use those credentials below. We keep root/"" here only so the lab runs
 * on a default XAMPP install.
 */

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'infosec_lab');

// Session timeout in seconds (30 minutes of inactivity).
define('SESSION_TIMEOUT', 1800);
