<?php
/**
 * logout.php
 * Proper, complete logout.
 *
 * Fixes applied over the original (which only called session_destroy()):
 *  - Clears the $_SESSION array.
 *  - Expires the session cookie in the browser.
 *  - Destroys the session on the server.
 *  - exit() after the redirect.
 */

require_once __DIR__ . '/auth.php';

secure_session_start();
logout_and_redirect();
