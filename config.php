<?php
// ============================================================
// HR Portal - Application Configuration
// VULNERABLE: Source Code Disclosure - accessible from browser
// VULNERABLE: Hardcoded Credentials (CWE-798)
// ============================================================

// VULNERABLE: Hardcoded database credentials
define('DB_HOST', 'mysql');
define('DB_USER', 'hruser');
define('DB_PASS', 'hrpass123');       // VULNERABLE: Hardcoded DB Password
define('DB_NAME', 'hrportal');

// VULNERABLE: Hardcoded admin credentials in source code
define('ADMIN_USER', 'admin');
define('ADMIN_PASS', 'admin123');     // VULNERABLE: Hardcoded Admin Password

// VULNERABLE: Hardcoded secret key
define('SECRET_KEY', 's3cr3t_k3y_2024_hr_portal');

define('APP_NAME',    'HR Portal');
define('APP_VERSION', '2.1.4');

// VULNERABLE: Error details exposed to browser on connection failure
function db_connect() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        // VULNERABLE: Sensitive connection info in error output
        die('<div style="background:#f8d7da;padding:15px;border:1px solid #f5c6cb;">'
            . '<b>DB Connection Error:</b> ' . $conn->connect_error
            . '<br>Host: ' . DB_HOST
            . '<br>User: ' . DB_USER
            . '</div>');
    }
    return $conn;
}

// VULNERABLE: SQL Injection in logging helper (string concat)
function log_action($username, $action) {
    try {
        $conn = db_connect();
        $ip  = $_SERVER['REMOTE_ADDR']     ?? 'unknown';
        $ua  = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        // VULNERABLE: SQL Injection via unsanitised $action
        $conn->query("INSERT INTO logs (username, action, ip_address, user_agent)
                      VALUES ('$username', '$action', '$ip', '$ua')");
        $conn->close();
    } catch (Exception $e) {}
}
