# HR Portal — Vulnerability Index

> All vulnerabilities are **intentional** for VA tool testing and security research.

---

## Summary Table

| # | Vulnerability | Endpoint / Location | Severity | OWASP 2021 | CWE |
|---|--------------|---------------------|----------|------------|-----|
| 1 | SQL Injection — Login | `POST /login.php` | Critical | A03 Injection | CWE-89 |
| 2 | SQL Injection — Search | `GET /search.php?q=` | Critical | A03 Injection | CWE-89 |
| 3 | SQL Injection — Profile | `GET /profile.php?id=` | Critical | A03 Injection | CWE-89 |
| 4 | Reflected XSS | `GET /search.php?q=` | High | A03 Injection | CWE-79 |
| 5 | Stored XSS | `POST /admin/comments.php` | High | A03 Injection | CWE-79 |
| 6 | Command Injection | `GET /ping.php?host=` | Critical | A03 Injection | CWE-78 |
| 7 | Code Injection (eval/SSTI) | `POST /admin/ report_name=` | Critical | A03 Injection | CWE-94 |
| 8 | Username Enumeration | `POST /login.php` | Medium | A07 Auth Failures | CWE-204 |
| 9 | No Rate Limit / No Lockout | `POST /login.php` | Medium | A07 Auth Failures | CWE-307 |
| 10 | Session Fixation | All pages after login | High | A07 Auth Failures | CWE-384 |
| 11 | No CSRF Token | All forms | High | A01 Broken Access Control | CWE-352 |
| 12 | Remember Me — Plain Text Cookie | `POST /login.php` | High | A07 Auth Failures | CWE-312 |
| 13 | Plain Text Passwords in DB | `users` table | Critical | A02 Crypto Failures | CWE-256 |
| 14 | Hardcoded Credentials | `config.php` | Critical | A07 Auth Failures | CWE-798 |
| 15 | Exposed .env File | `GET /.env` | Critical | A05 Security Misconfig | CWE-312 |
| 16 | Exposed Database Backup | `GET /backup/backup.sql` | Critical | A05 Security Misconfig | CWE-538 |
| 17 | Source Code Disclosure | `GET /config.php` | High | A05 Security Misconfig | CWE-540 |
| 18 | IDOR — Employee Profiles | `GET /profile.php?id=N` | High | A01 Broken Access Control | CWE-639 |
| 19 | Broken Access Control — Admin | `GET /admin/*` | Critical | A01 Broken Access Control | CWE-284 |
| 20 | Forceful Browsing | `/admin/users.php`, `/admin/logs.php` | High | A01 Broken Access Control | CWE-425 |
| 21 | Parameter Tampering (role) | `GET /profile.php?id=1&role=admin` | High | A01 Broken Access Control | CWE-472 |
| 22 | PHP display_errors Enabled | All pages (stack traces) | Medium | A05 Security Misconfig | CWE-209 |
| 23 | Missing Security Headers | All responses | Medium | A05 Security Misconfig | CWE-693 |
| 24 | PHP Version Exposed | `X-Powered-By` response header | Low | A05 Security Misconfig | CWE-200 |
| 25 | Directory Listing | `GET /uploads/` | Medium | A05 Security Misconfig | CWE-548 |
| 26 | robots.txt Path Disclosure | `GET /robots.txt` | Low | A05 Security Misconfig | CWE-538 |
| 27 | PHP Info Disclosure | `GET /phpinfo.php` | Medium | A05 Security Misconfig | CWE-200 |
| 28 | Unrestricted File Upload | `POST /upload.php` | Critical | A04 Insecure Design | CWE-434 |
| 29 | Webshell Execution | `GET /uploads/shell.php` | Critical | A04 Insecure Design | CWE-434 |
| 30 | Path Traversal | `GET /download.php?file=../../` | High | A01 Broken Access Control | CWE-22 |

---

## Detailed Notes

### #1–3 SQL Injection
All database queries use string concatenation. No prepared statements anywhere.
```php
// login.php
$query = "SELECT * FROM users WHERE username = '$username'";

// search.php
$sql = "SELECT ... WHERE full_name LIKE '%$q%'";

// profile.php
$sql = "SELECT ... WHERE e.id = $id";
```

### #4–5 XSS
- **Reflected**: `echo $q` in search.php with no `htmlspecialchars()`
- **Stored**: `echo $c['content']` in admin/comments.php without escaping

### #6 Command Injection
```php
// ping.php
$cmd = "ping -c 4 " . $host;
$output = shell_exec($cmd);
```

### #7 Code Injection via eval()
```php
// admin/index.php
eval("\$report_output = \"$report_name\";");
```
Payload: `<?php system('id'); ?>`

### #10 Session Fixation
`session_regenerate_id(true)` is **never called** after login. The session ID remains the same before and after authentication.

### #13 Plain Text Passwords
All passwords in the `users` table are stored without hashing:
```sql
INSERT INTO users (username, password) VALUES ('admin', 'admin123');
```

### #14 Hardcoded Credentials
```php
// config.php
define('ADMIN_PASS', 'admin123');
define('SECRET_KEY', 's3cr3t_k3y_2024_hr_portal');
```

### #18 IDOR
`/profile.php?id=N` returns any employee record without checking if the current user owns it. Salary, National ID, address all exposed.

### #19–20 Broken Access Control
All `/admin/*` pages have **zero authentication checks**. No `session_start()` guard, no role verification.

### #28–29 Unrestricted File Upload + Execution
- No MIME type or extension validation
- Files saved to `/uploads/` with PHP execution **enabled** in Apache
- Upload `shell.php` → access at `/uploads/shell.php?cmd=id`

### #30 Path Traversal
```php
// download.php
$full_path = '/var/www/html/' . $file;
$content = file_get_contents($full_path);
```
Payload: `?file=../../../etc/passwd`

---

## Missing Security Controls (complete list)

- [ ] Prepared statements / parameterised queries
- [ ] `htmlspecialchars()` / `htmlentities()` on output
- [ ] `shell_exec` input sanitisation / escapeshellarg()
- [ ] `session_regenerate_id(true)` after login
- [ ] CSRF tokens in all state-changing forms
- [ ] Secure / HttpOnly / SameSite cookie flags
- [ ] Password hashing (bcrypt / Argon2)
- [ ] Authentication on `/admin/*` routes
- [ ] File type whitelist for uploads
- [ ] PHP engine disabled for `/uploads/`
- [ ] Content-Security-Policy header
- [ ] X-Frame-Options header
- [ ] X-Content-Type-Options header
- [ ] Strict-Transport-Security header
- [ ] Rate limiting on login endpoint
- [ ] Account lockout policy
- [ ] `display_errors = Off` in production
- [ ] Remove `/phpinfo.php` from production
- [ ] Protect `.env` from web access
- [ ] Restrict `/backup/` from web access
