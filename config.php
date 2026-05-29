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
    // ใช้ real_connect เพื่อ set MYSQLI_OPT_CONNECT_TIMEOUT ก่อน connect
    $conn = mysqli_init();
    $conn->options(MYSQLI_OPT_CONNECT_TIMEOUT, 5);  // connect timeout 5 วิ
    $conn->real_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        // VULNERABLE: Sensitive connection info in error output
        die('<div style="background:#f8d7da;padding:15px;border:1px solid #f5c6cb;">'
            . '<b>DB Connection Error:</b> ' . $conn->connect_error
            . '<br>Host: ' . DB_HOST
            . '<br>User: ' . DB_USER
            . '</div>');
    }
    // ป้องกัน time-based SQLi (SLEEP/BENCHMARK) hang scanner
    // SQLi ยังใช้ได้ปกติ แค่ SLEEP เกิน 8 วิจะถูก kill
    $conn->query("SET SESSION MAX_EXECUTION_TIME=8000");
    return $conn;
}

// VULNERABLE: SQL Injection in logging helper (string concat)
// แก้: รับ $conn จากภายนอกแทนเปิดใหม่ทุกครั้ง เพื่อไม่ให้ log hang แยกต่างหาก
function log_action($username, $action, $conn = null) {
    $own_conn = false;
    try {
        if ($conn === null) {
            $conn     = db_connect();
            $own_conn = true;
        }
        $ip  = $_SERVER['REMOTE_ADDR']     ?? 'unknown';
        $ua  = substr($_SERVER['HTTP_USER_AGENT'] ?? 'unknown', 0, 255); // จำกัด UA ไม่เกิน 255
        // VULNERABLE: SQL Injection via unsanitised $action and $username
        $conn->query("INSERT INTO logs (username, action, ip_address, user_agent)
                      VALUES ('$username', '$action', '$ip', '$ua')");
        if ($own_conn) $conn->close();
    } catch (Exception $e) {} // silently fail ไม่ให้ log crash หน้าหลัก
}
