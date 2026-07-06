<?php
/**
 * auth.php
 * Central place for session hardening, access control and CSRF protection.
 * Include this at the top of every page that needs a logged-in user.
 */

require_once __DIR__ . '/config.php';

/**
 * Start a session with secure cookie settings.
 * Must be called before any output.
 */
function secure_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    // Harden the session cookie.
    session_set_cookie_params([
        'lifetime' => 0,          // expires when browser closes
        'path'     => '/',
        'httponly' => true,       // JavaScript cannot read the cookie (anti-XSS theft)
        'samesite' => 'Strict',   // cookie not sent on cross-site requests (anti-CSRF)
        'secure'   => isset($_SERVER['HTTPS']), // only over HTTPS when available
    ]);

    session_start();
}

/**
 * Enforce that a valid, non-expired session exists.
 * Redirects to the login page otherwise. Call at the top of protected pages.
 */
function require_login(): void
{
    secure_session_start();

    // No authenticated user -> bounce to login.
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit();   // IMPORTANT: stop execution so protected code never runs.
    }

    // Session timeout on inactivity.
    if (isset($_SESSION['last_activity'])
        && (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
        logout_and_redirect();
    }
    $_SESSION['last_activity'] = time();

    // Bind the session to the browser fingerprint to reduce hijacking.
    $fingerprint = hash('sha256', ($_SERVER['HTTP_USER_AGENT'] ?? ''));
    if (!isset($_SESSION['fingerprint'])) {
        $_SESSION['fingerprint'] = $fingerprint;
    } elseif (!hash_equals($_SESSION['fingerprint'], $fingerprint)) {
        logout_and_redirect();
    }
}

/**
 * Fully destroy the session and send the user back to login.
 */
function logout_and_redirect(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']);
    }
    session_destroy();
    header('Location: login.php');
    exit();
}

/* ------------------------- CSRF protection ------------------------- */

/**
 * Return the CSRF token for this session, creating one if needed.
 */
function csrf_token(): string
{
    secure_session_start();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Output a hidden input carrying the CSRF token, for use inside forms.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Validate the submitted CSRF token; kill the request if it is wrong.
 */
function csrf_verify(): void
{
    secure_session_start();
    $sent = $_POST['csrf_token'] ?? '';
    if (empty($_SESSION['csrf_token'])
        || !hash_equals($_SESSION['csrf_token'], $sent)) {
        http_response_code(403);
        die('Invalid CSRF token. Request rejected.');
    }
}
