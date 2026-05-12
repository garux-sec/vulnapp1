<?php
// ============================================================
// HR Portal - Admin: Activity Logs
// VULNERABILITIES:
//   #17 No Auth Check - accessible without login
//   #18 Forceful Browsing
// ============================================================

// VULNERABLE: No authentication check
session_start();
require_once __DIR__ . '/../config.php';

$conn = db_connect();

// Filter (VULNERABLE: SQL Injection via $filter)
$filter = $_GET['user'] ?? '';
if ($filter !== '') {
    // VULNERABLE: SQL Injection in filter query
    $logs = $conn->query("SELECT * FROM logs WHERE username LIKE '%$filter%' ORDER BY id DESC");
} else {
    $logs = $conn->query("SELECT * FROM logs ORDER BY id DESC");
}

$page_title = 'Admin: Activity Logs';
include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h4 class="mb-0 fw-bold"><i class="bi bi-journal-text me-2 text-info"></i>Activity Logs</h4>
    <small><span class="badge bg-danger">No Auth Check</span> — accessible by any unauthenticated user</small>
</div>

<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="d-flex gap-2 align-items-center">
            <label class="form-label mb-0">Filter by user:</label>
            <input type="text" name="user" class="form-control form-control-sm" style="max-width:200px;"
                   placeholder="username" value="<?= htmlspecialchars($filter) ?>">
            <button type="submit" class="btn btn-sm text-white" style="background:#1a5c2a;">Filter</button>
            <a href="/admin/logs.php" class="btn btn-sm btn-outline-secondary">Clear</a>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white fw-semibold py-3">
        System Activity Log
        <span class="badge bg-secondary badge-vuln ms-2"><?= $logs->num_rows ?> entries</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 small align-middle">
                <thead>
                    <tr>
                        <th>#</th><th>User</th><th>Action</th>
                        <th>IP Address</th><th>User Agent</th><th>Timestamp</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($log = $logs->fetch_assoc()): ?>
                <tr>
                    <td><?= $log['id'] ?></td>
                    <td><code><?= htmlspecialchars($log['username'] ?? '') ?></code></td>
                    <td><?= htmlspecialchars($log['action'] ?? '') ?></td>
                    <td><code><?= htmlspecialchars($log['ip_address'] ?? '') ?></code></td>
                    <td class="text-muted" style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                        <?= htmlspecialchars($log['user_agent'] ?? '') ?></td>
                    <td><?= $log['created_at'] ?></td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$conn->close();
include __DIR__ . '/../includes/footer.php';
?>
