<?php
// ============================================================
// HR Portal - Employee Search
// VULNERABILITIES:
//   #1  SQL Injection (search query - string concat)
//   #2  Reflected XSS (echo $_GET['q'] without escaping)
// ============================================================

session_start();
if (!isset($_SESSION['user'])) { header('Location: /login.php'); exit; }
require_once __DIR__ . '/config.php';

$q       = $_GET['q'] ?? '';
$results = [];
$sql_shown = '';

if ($q !== '') {
    $conn = db_connect();

    // VULNERABLE: SQL Injection - $q injected directly into query
    // Payload example: ' OR '1'='1
    // Payload example: ' UNION SELECT id,username,password,email,role,department,created_at FROM users-- -
    $sql = "SELECT e.*, u.username, u.role
            FROM employees e
            JOIN users u ON e.user_id = u.id
            WHERE e.full_name   LIKE '%$q%'
               OR e.department  LIKE '%$q%'
               OR e.position    LIKE '%$q%'";

    $sql_shown = $sql; // Debug output - exposes query structure
    $res = $conn->query($sql);
    if ($res) {
        while ($row = $res->fetch_assoc()) $results[] = $row;
    }
    $conn->close();
    log_action($_SESSION['user'], "Searched employees: $q");
}

$page_title = 'Employee Search';
include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <h4 class="mb-0 fw-bold"><i class="bi bi-search me-2" style="color:#1a5c2a;"></i>Employee Search</h4>
</div>

<!-- VULNERABLE: No CSRF token on this form -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="/search.php" class="d-flex gap-2">
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" name="q" class="form-control form-control-lg"
                       placeholder="Search by name, department, or position..."
                       value="<?= $_GET['q'] ?? '' // VULNERABLE: Reflected XSS - no htmlspecialchars ?>">
            </div>
            <button type="submit" class="btn btn-lg text-white px-4" style="background:#1a5c2a;">Search</button>
        </form>
    </div>
</div>

<?php if ($q !== ''): ?>
<!-- VULNERABLE: Reflected XSS - $q echoed without sanitisation -->
<div class="alert alert-info py-2">
    <i class="bi bi-info-circle me-1"></i>
    Search results for: <strong><?= $q /* VULNERABLE: Reflected XSS */ ?></strong>
    &mdash; <?= count($results) ?> record(s) found
</div>

<?php if (!empty($results)): ?>
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th>#</th><th>Full Name</th><th>Department</th>
                        <th>Position</th><th>Phone</th><th>Role</th><th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($results as $r): ?>
                <tr>
                    <td><?= $r['id'] ?></td>
                    <td><?= htmlspecialchars($r['full_name']) ?></td>
                    <td><?= htmlspecialchars($r['department']) ?></td>
                    <td><?= htmlspecialchars($r['position']) ?></td>
                    <td><?= htmlspecialchars($r['phone']) ?></td>
                    <td><span class="badge bg-secondary"><?= $r['role'] ?></span></td>
                    <!-- VULNERABLE: IDOR - anyone can view any profile -->
                    <td><a href="/profile.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-secondary">View</a></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- VULNERABLE: Debug info - SQL query exposed -->
<details class="mt-3">
    <summary class="text-muted small">Debug: SQL Query</summary>
    <pre class="bg-light p-2 rounded small mt-1"><?= htmlspecialchars($sql_shown) ?></pre>
</details>

<?php else: ?>
<div class="alert alert-warning">No employees found matching your search.</div>
<?php endif; ?>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
