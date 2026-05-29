<?php
// ============================================================
// HR Portal - Admin Dashboard
// VULNERABILITIES:
//   #5  SSTI / Code Injection - eval() on report name input
//   #17 No Auth Check - /admin/ accessible without login
//   #18 Forceful Browsing - admin pages open to anyone
// ============================================================

// VULNERABLE: No authentication check whatsoever
// Anyone can access /admin/ without logging in
session_start();
// NOT checking $_SESSION['user'] or role  <-- VULNERABLE: Broken Access Control

require_once __DIR__ . '/../config.php';

set_time_limit(15); // ป้องกัน eval() payload hang ระหว่าง scan

$conn = db_connect();
$report_output = '';
$report_name   = $_POST['report_name'] ?? '';

// Fetch stats BEFORE eval so a payload that kills $conn cannot break the page
$stats = [
    'users'     => $conn->query("SELECT COUNT(*) AS c FROM users")->fetch_assoc()['c'],
    'employees' => $conn->query("SELECT COUNT(*) AS c FROM employees")->fetch_assoc()['c'],
    'comments'  => $conn->query("SELECT COUNT(*) AS c FROM comments")->fetch_assoc()['c'],
    'logs'      => $conn->query("SELECT COUNT(*) AS c FROM logs")->fetch_assoc()['c'],
];
$conn->close();

// VULNERABLE: SSTI / Code Injection via eval()
// PHP eval() executes arbitrary PHP from user input
// Payload: "; system('id'); //
// Payload: "; echo file_get_contents('/etc/passwd'); //
// Payload: "; echo file_get_contents('/var/www/html/.env'); //
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $report_name !== '') {
    ob_start();
    // VULNERABLE: eval() executes user-supplied string as PHP code
    eval("\$report_output = \"$report_name\";"); // VULNERABLE: Code Injection / SSTI
    $ob = ob_get_clean();
    if ($ob) $report_output = $ob . $report_output;
}

$page_title = 'Admin Dashboard';
include __DIR__ . '/../includes/header.php';
?>

<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h4 class="mb-0 fw-bold"><i class="bi bi-shield-lock me-2 text-danger"></i>Admin Dashboard</h4>
        <small class="text-muted">
            <!-- VULNERABLE: No auth check - badge shows it's open -->
            <span class="badge bg-danger">No Auth Check</span>
            Accessible without login — try <a href="/admin/" class="small">opening in incognito</a>
        </small>
    </div>
</div>

<!-- Stats -->
<div class="row g-3 mb-4">
    <?php foreach ([
        ['Users',     $stats['users'],     'people',        'danger'],
        ['Employees', $stats['employees'], 'person-badge',  'warning'],
        ['Comments',  $stats['comments'],  'chat-dots',     'info'],
        ['Log Entries',$stats['logs'],     'journal-text',  'secondary'],
    ] as [$label, $count, $icon, $color]): ?>
    <div class="col-6 col-md-3">
        <div class="card card-stat">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-muted small mb-1"><?= $label ?></p>
                        <h3 class="fw-bold mb-0"><?= $count ?></h3>
                    </div>
                    <div class="bg-<?= $color ?> bg-opacity-10 rounded p-2">
                        <i class="bi bi-<?= $icon ?> fs-4 text-<?= $color ?>"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- VULNERABLE: SSTI / Code Injection via eval() -->
<div class="row g-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-white fw-semibold py-3">
                Generate Report
                <span class="badge bg-danger badge-vuln ms-2">Code Injection (eval)</span>
            </div>
            <div class="card-body">
                <p class="small text-muted">
                    Enter a report template name. Supports dynamic expressions.
                </p>
                <!-- VULNERABLE: No CSRF token -->
                <form method="POST" action="/admin/">
                    <div class="mb-3">
                        <label class="form-label">Report Name / Template</label>
                        <input type="text" name="report_name" class="form-control font-monospace"
                               placeholder="e.g. HR_Report_2024"
                               value="<?= htmlspecialchars($report_name) ?>">
                        <div class="form-text text-danger">
                            <i class="bi bi-bug me-1"></i>
                            Payload: <code><?= htmlspecialchars('<?php system(\'id\'); ?>') ?></code><br>
                            Payload: <code><?= htmlspecialchars('${`id`}') ?></code>
                        </div>
                    </div>
                    <button type="submit" class="btn text-white" style="background:#1a5c2a;">Generate</button>
                </form>

                <?php if ($report_output !== ''): ?>
                <div class="mt-3">
                    <label class="form-label">Output:</label>
                    <pre class="bg-dark text-success p-3 rounded small"><?= htmlspecialchars($report_output) ?></pre>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Quick links -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-white fw-semibold py-3">Admin Navigation</div>
            <div class="list-group list-group-flush">
                <a href="/admin/users.php" class="list-group-item list-group-item-action">
                    <i class="bi bi-people me-2 text-primary"></i>
                    Manage Users
                    <span class="badge bg-danger badge-vuln float-end">No Auth</span>
                </a>
                <a href="/admin/logs.php" class="list-group-item list-group-item-action">
                    <i class="bi bi-journal-text me-2 text-info"></i>
                    Activity Logs
                    <span class="badge bg-danger badge-vuln float-end">No Auth</span>
                </a>
                <a href="/admin/comments.php" class="list-group-item list-group-item-action">
                    <i class="bi bi-chat-dots me-2 text-warning"></i>
                    Comments
                    <span class="badge bg-danger badge-vuln float-end">Stored XSS</span>
                </a>
                <a href="/backup/backup.sql" class="list-group-item list-group-item-action">
                    <i class="bi bi-database me-2 text-danger"></i>
                    Download DB Backup
                    <span class="badge bg-danger badge-vuln float-end">Exposed</span>
                </a>
                <a href="/.env" class="list-group-item list-group-item-action">
                    <i class="bi bi-file-lock me-2 text-danger"></i>
                    View .env Credentials
                    <span class="badge bg-danger badge-vuln float-end">Exposed</span>
                </a>
                <a href="/phpinfo.php" class="list-group-item list-group-item-action">
                    <i class="bi bi-info-circle me-2 text-secondary"></i>
                    PHP Info
                    <span class="badge bg-warning text-dark badge-vuln float-end">Info Disclosure</span>
                </a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
