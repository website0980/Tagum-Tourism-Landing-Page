<?php
// Admin Login Page - Hardened
require_once 'config.php';

$error = '';

// Brute-force protection: DB-backed, IP + account aware (see auth.php).
$clientIp = clientIp();
$attemptedUsername = trim((string)($_POST['username'] ?? ''));
$lockedOut = isLoginLockedOut($clientIp, $attemptedUsername);

// Secondary session-scoped counter (defence in depth).
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['last_attempt_time'] = time();
}
if (time() - ($_SESSION['last_attempt_time'] ?? 0) > LOGIN_WINDOW) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['last_attempt_time'] = time();
}

if ($lockedOut) {
    $error = 'Too many failed attempts. Please try again in 30 minutes.';
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$lockedOut) {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $csrf = $_POST['csrf_token'] ?? '';

    // Validate CSRF token
    if (!validateCsrfToken($csrf)) {
        $error = 'Invalid or expired session. Please refresh and try again.';
    } elseif (($user = getAdminUserByLogin($username)) && password_verify($password, $user['password_hash'])) {
        // Successful login: regenerate session ID to prevent fixation
        session_regenerate_id(true);
        // Rotate the CSRF token so the pre-login token cannot be reused.
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_user_id'] = (int)$user['id'];
        $_SESSION['admin_username'] = $user['username'];
        $_SESSION['admin_password_fingerprint'] = hash('sha256', $user['password_hash']);
        $_SESSION['last_activity'] = time();
        $_SESSION['login_attempts'] = 0;
        clearLoginAttempts($clientIp, $username);
        recordLoginAttempt($clientIp, $username, true);
        logAdminActivity('login_success', 'auth', 'admin_user', (int)$user['id'], 'Signed in as ' . $user['username']);
        header('Location: dashboard.php');
        exit();
    } else {
        $_SESSION['login_attempts']++;
        $_SESSION['last_attempt_time'] = time();
        recordLoginAttempt($clientIp, $username, false);
        logAdminActivity('login_failed', 'auth', 'admin_user', null, 'Failed sign-in for "' . $username . '"');
        $error = 'Invalid username or password';
        if (isLoginLockedOut($clientIp, $username)) {
            $error = 'Too many failed attempts. Please try again in 30 minutes.';
        }
    }
}

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Tagum City</title>
<link rel="stylesheet" href="../css/admin.css">
</head>
<body class="login-body">
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
<img src="../images/TagumTourism.jpg" alt="Tagum City" class="logo-img logo-img-small" loading="lazy">
                <h1>Tourism Admin</h1>
                <p>Destination Management System</p>
            </div>

            <form method="POST" class="login-form" autocomplete="off">
                <?php echo csrfField(); ?>
                <?php if ($error): ?>
                    <div class="error-message">
                        <span>⚠️</span>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label for="username">Username or email</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        required
                        autofocus
                        placeholder="Enter your username or email"
                        class="form-control"
                        autocomplete="username"
                    >
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                        placeholder="Enter your password"
                        class="form-control"
                        autocomplete="current-password"
                    >
                </div>

                <button type="submit" class="login-btn" <?php echo $lockedOut ? 'disabled' : ''; ?>>Login</button>
            </form>

            <div class="back-to-site">
                <a href="forgot-password.php">Forgot password?</a>
            </div>

            <div class="back-to-site">
<a href="../index.php">← Back to Website</a>
            </div>
        </div>
    </div>
</body>
</html>
