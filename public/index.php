<?php
// VULNERABLE: Session Fixation - no regeneration
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: /login.php');
    exit;
}
require_once __DIR__ . '/config.php';

$conn = db_connect();

// Stats
$total_emp  = $conn->query("SELECT COUNT(*) AS c FROM employees")->fetch_assoc()['c'];
$total_dept = $conn->query("SELECT COUNT(DISTINCT department) AS c FROM employees")->fetch_assoc()['c'];
$total_usr  = $conn->query("SELECT COUNT(*) AS c FROM users")->fetch_assoc()['c'];
$total_log  = $conn->query("SELECT COUNT(*) AS c FROM logs")->fetch_assoc()['c'];

// Recent employees
$employees = $conn->query("SELECT e.*, u.role FROM employees e JOIN users u ON e.user_id = u.id ORDER BY e.id DESC LIMIT 10");

$page_title = 'Dashboard';
include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <h4 class="mb-0 fw-bold"><i class="bi bi-speedometer2 me-2" style="color:#1a5c2a;"></i>Dashboard</h4>
    <small class="text-muted">Welcome back, <strong><?= htmlspecialchars($_SESSION['user']) ?></strong></small>
</div>

<!-- Stats row -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card card-stat h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="text-muted small mb-1">Total Employees</p>
                        <h3 class="fw-bold mb-0"><?= $total_emp ?></h3>
                    </div>
                    <div class="bg-success bg-opacity-10 rounded p-2">
                        <i class="bi bi-people fs-4 text-success"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card card-stat h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="text-muted small mb-1">Departments</p>
                        <h3 class="fw-bold mb-0"><?= $total_dept ?></h3>
                    </div>
                    <div class="bg-primary bg-opacity-10 rounded p-2">
                        <i class="bi bi-diagram-3 fs-4 text-primary"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card card-stat h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="text-muted small mb-1">User Accounts</p>
                        <h3 class="fw-bold mb-0"><?= $total_usr ?></h3>
                    </div>
                    <div class="bg-warning bg-opacity-10 rounded p-2">
                        <i class="bi bi-person-badge fs-4 text-warning"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card card-stat h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="text-muted small mb-1">Activity Logs</p>
                        <h3 class="fw-bold mb-0"><?= $total_log ?></h3>
                    </div>
                    <div class="bg-info bg-opacity-10 rounded p-2">
                        <i class="bi bi-journal-text fs-4 text-info"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Employee table -->
<div class="card">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h6 class="mb-0 fw-semibold"><i class="bi bi-people me-2"></i>Employee Directory</h6>
        <a href="/search.php" class="btn btn-sm text-white" style="background:#1a5c2a;">
            <i class="bi bi-search me-1"></i> Search
        </a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th>ID</th><th>Full Name</th><th>Department</th>
                        <th>Position</th><th>Salary (THB)</th><th>Role</th><th></th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($emp = $employees->fetch_assoc()): ?>
                <tr>
                    <td><span class="badge bg-secondary"><?= $emp['id'] ?></span></td>
                    <td><i class="bi bi-person-circle me-1 text-muted"></i><?= htmlspecialchars($emp['full_name']) ?></td>
                    <td><?= htmlspecialchars($emp['department']) ?></td>
                    <td><?= htmlspecialchars($emp['position']) ?></td>
                    <!-- VULNERABLE: Salary visible to all authenticated users -->
                    <td class="fw-semibold"><?= number_format($emp['salary'], 0) ?></td>
                    <td><span class="badge <?= $emp['role'] === 'admin' ? 'bg-danger' : ($emp['role'] === 'manager' ? 'bg-warning text-dark' : 'bg-secondary') ?>">
                        <?= $emp['role'] ?></span></td>
                    <!-- VULNERABLE: IDOR - any id can be accessed -->
                    <td><a href="/profile.php?id=<?= $emp['id'] ?>" class="btn btn-sm btn-outline-secondary">View</a></td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$conn->close();
include __DIR__ . '/includes/footer.php';
?>
