<?php
// ============================================================
// HR Portal - Login Page
// VULNERABILITIES:
//   #1  SQL Injection (login query - string concat)
//   #6  Username Enumeration (distinct error messages)
//   #7  No Rate Limit / No Account Lockout
//   #8  Session Fixation (no session_regenerate_id after login)
//   #9  No CSRF Token in form
//   #10 Remember Me stores plain text username in cookie
// ============================================================

// VULNERABLE: Session Fixation - session started before auth, never regenerated
session_start();

require_once __DIR__ . '/config.php';

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    // VULNERABLE: No rate limiting, no lockout counter
    // VULNERABLE: No CSRF token validation

    $conn = db_connect();

    // VULNERABLE: SQL Injection - direct string concatenation, no prepared statement
    $query = "SELECT * FROM users WHERE username = '$username'";
    $result = $conn->query($query);

    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();

        // VULNERABLE: Plain text password comparison (no hash)
        if ($user['password'] === $password) {

            // VULNERABLE: Session Fixation - NOT calling session_regenerate_id(true)
            $_SESSION['user']    = $user['username'];
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role']    = $user['role'];
            $_SESSION['email']   = $user['email'];

            // VULNERABLE: Remember Me stores plain text username in cookie
            if ($remember) {
                setcookie('remember_user',     $user['username'], time() + 86400 * 30, '/'); // VULNERABLE: Plain text
                setcookie('remember_role',     $user['role'],     time() + 86400 * 30, '/'); // VULNERABLE: Plain text
                setcookie('remember_password', $user['password'], time() + 86400 * 30, '/'); // VULNERABLE: Password in cookie
            }

            log_action($user['username'], 'Login successful from ' . ($_SERVER['REMOTE_ADDR'] ?? ''));
            header('Location: /index.php');
            exit;
        } else {
            // VULNERABLE: Username Enumeration - different message when user exists vs wrong pass
            $error = '<i class="bi bi-x-circle me-1"></i>Invalid password for this account.';
        }
    } else {
        // VULNERABLE: Username Enumeration - reveals that username does NOT exist
        $error = '<i class="bi bi-x-circle me-1"></i>User not found: <strong>' . htmlspecialchars($username) . '</strong>';
    }

    $conn->close();
}

// Auto-fill from remember me cookie (VULNERABLE: trusting cookie values)
$cookie_user = $_COOKIE['remember_user'] ?? '';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — HR Portal</title>
    <!-- VULNERABLE: No security headers set -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #1a5c2a 0%, #2d8a47 100%); min-height: 100vh; }
        .login-card { max-width: 420px; border-radius: 12px; }
        .login-logo { font-size: 2.5rem; color: #1a5c2a; }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center p-3">

<div class="card login-card shadow-lg w-100">
    <div class="card-body p-4 p-md-5">
        <!-- Logo -->
        <div class="text-center mb-4">
            <div class="login-logo"><i class="bi bi-building"></i></div>
            <h4 class="fw-bold mt-2" style="color:#1a5c2a;">HR Portal</h4>
            <p class="text-muted small">Human Resources Management System</p>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-danger py-2 small"><?= $error ?></div>
        <?php endif; ?>

        <!-- VULNERABLE: No CSRF token in this form -->
        <form method="POST" action="/login.php" autocomplete="off">

            <div class="mb-3">
                <label class="form-label fw-semibold">Username</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                    <!-- VULNERABLE: Prefilled from plain-text cookie -->
                    <input type="text" name="username" class="form-control"
                           value="<?= htmlspecialchars($cookie_user) ?>"
                           placeholder="Enter your username" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" name="password" class="form-control"
                           placeholder="Enter your password" required>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <!-- VULNERABLE: Remember Me stores credentials in plain text cookie -->
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="remember" id="rememberMe"
                           <?= $cookie_user ? 'checked' : '' ?>>
                    <label class="form-check-label small" for="rememberMe">Remember me</label>
                </div>
                <a href="#" class="small text-decoration-none" style="color:#1a5c2a;">Forgot password?</a>
            </div>

            <button type="submit" class="btn w-100 text-white fw-semibold py-2"
                    style="background:#1a5c2a;">
                <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
            </button>
        </form>

        <!-- Hint for testing -->
        <hr class="my-4">
        <div class="bg-light rounded p-2 small text-muted text-center">
            <i class="bi bi-info-circle me-1"></i>
            Default: <code>admin</code> / <code>admin123</code>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
