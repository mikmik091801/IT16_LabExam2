<?php
/**
 * login.php
 * Secure authentication.
 *
 * Fixes applied:
 *  - Prepared statement (no SQL injection).
 *  - password_verify() against a bcrypt hash (no plaintext comparison).
 *  - session_regenerate_id() after login (prevents session fixation).
 *  - exit() after every redirect (prevents code running past the redirect).
 *  - Generic error message (no user enumeration).
 *  - Basic brute-force throttling (lockout after repeated failures).
 *  - CSRF token on the login form.
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

secure_session_start();

// If already logged in, go straight to the dashboard.
if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

$error = '';
$MAX_ATTEMPTS = 5;
$LOCKOUT_SECONDS = 300; // 5 minutes

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {

    csrf_verify();

    // --- brute-force lockout ------------------------------------------
    $now = time();
    if (isset($_SESSION['lockout_until']) && $now < $_SESSION['lockout_until']) {
        $wait = $_SESSION['lockout_until'] - $now;
        $error = "Too many failed attempts. Try again in {$wait} seconds.";
    } else {
        // --- input validation -----------------------------------------
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === '' || $password === '') {
            $error = 'Username and password are required.';
        } else {
            // --- prepared statement (parameterized query) -------------
            $stmt = $conn->prepare('SELECT id, username, password FROM users WHERE username = ? LIMIT 1');
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            $stmt->close();

            // --- verify hashed password -------------------------------
            if ($row && password_verify($password, $row['password'])) {
                // Success: reset throttling, regenerate session id.
                unset($_SESSION['login_attempts'], $_SESSION['lockout_until']);
                session_regenerate_id(true);

                $_SESSION['user_id']       = $row['id'];
                $_SESSION['user']          = $row['username'];
                $_SESSION['last_activity'] = time();
                $_SESSION['fingerprint']   = hash('sha256', ($_SERVER['HTTP_USER_AGENT'] ?? ''));

                header('Location: dashboard.php');
                exit();
            }

            // Failure: increment attempt counter (generic message).
            $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
            if ($_SESSION['login_attempts'] >= $MAX_ATTEMPTS) {
                $_SESSION['lockout_until'] = $now + $LOCKOUT_SECONDS;
                $_SESSION['login_attempts'] = 0;
            }
            $error = 'Invalid username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <h2>Admin Login</h2>

    <p style="color:#64748b;margin-top:0;">Sign in to continue</p>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
        <?php echo csrf_field(); ?>
        <input type="text" name="username" placeholder="Username" required maxlength="100"><br>
        <input type="password" name="password" placeholder="Password" required><br>
        <button name="login">Login</button>
    </form>
</div>

</body>
</html>
