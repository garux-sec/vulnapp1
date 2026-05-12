<?php
// ============================================================
// HR Portal - Employee Profile
// VULNERABILITIES:
//   #1  SQL Injection (/profile.php?id= - string concat)
//   #16 IDOR - no ownership check, any ID is accessible
//   #19 Parameter Tampering - ?role=admin promotes privilege
// ============================================================

session_start();
if (!isset($_SESSION['user'])) { header('Location: /login.php'); exit; }
require_once __DIR__ . '/config.php';

// VULNERABLE: IDOR - no check that $id belongs to the logged-in user
$id = $_GET['id'] ?? 1;

$conn = db_connect();

// VULNERABLE: SQL Injection - $id injected directly
// Payload: /profile.php?id=1 OR 1=1--
// Payload: /profile.php?id=1 UNION SELECT 1,username,password,email,role,department,salary,phone,address,national_id,hire_date FROM users--
$sql = "SELECT e.*, u.username, u.email, u.role, u.department AS user_dept
        FROM employees e
        JOIN users u ON e.user_id = u.id
        WHERE e.id = $id";  // VULNERABLE: SQL Injection

$result = $conn->query($sql);
$emp    = $result ? $result->fetch_assoc() : null;

// VULNERABLE: Parameter Tampering - role can be overridden via GET/POST
// Attacker: /profile.php?id=1&role=admin  ->  session role promoted
if (isset($_GET['role'])) {
    // VULNERABLE: Parameter Tampering - trusting user-supplied role value
    $_SESSION['role'] = $_GET['role']; // VULNERABLE: Role escalation via parameter
}

// Handle profile update
$update_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $phone   = $_POST['phone']   ?? '';
    $address = $_POST['address'] ?? '';

    // VULNERABLE: No CSRF token check
    // VULNERABLE: SQL Injection in update query
    $upd = "UPDATE employees SET phone='$phone', address='$address' WHERE id=$id";
    $conn->query($upd); // VULNERABLE: SQL Injection
    $update_msg = 'Profile updated successfully.';

    $res2 = $conn->query($sql);
    $emp  = $res2 ? $res2->fetch_assoc() : $emp;
}

$conn->close();

$page_title = $emp ? htmlspecialchars($emp['full_name']) : 'Profile';
include __DIR__ . '/includes/header.php';
?>

<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h4 class="mb-0 fw-bold"><i class="bi bi-person-badge me-2" style="color:#1a5c2a;"></i>Employee Profile</h4>
        <!-- VULNERABLE: IDOR notice for testing -->
        <small class="text-muted">Viewing record ID: <strong><?= htmlspecialchars((string)$id) ?></strong>
            <span class="badge bg-warning text-dark badge-vuln ms-1">IDOR</span></small>
    </div>
    <div>
        <!-- VULNERABLE: Parameter Tampering - role promotion links -->
        <div class="dropdown">
            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                Role: <?= htmlspecialchars($_SESSION['role'] ?? 'employee') ?>
            </button>
            <ul class="dropdown-menu">
                <li><a class="dropdown-item small" href="?id=<?= $id ?>&role=employee">employee</a></li>
                <li><a class="dropdown-item small" href="?id=<?= $id ?>&role=manager">manager</a></li>
                <li><a class="dropdown-item small text-danger" href="?id=<?= $id ?>&role=admin">admin <span class="badge bg-danger badge-vuln">VULN</span></a></li>
            </ul>
        </div>
    </div>
</div>

<?php if ($update_msg): ?>
<div class="alert alert-success"><?= $update_msg ?></div>
<?php endif; ?>

<?php if (!$emp): ?>
<div class="alert alert-danger">
    <i class="bi bi-exclamation-triangle me-2"></i>
    Employee not found for ID: <code><?= htmlspecialchars((string)$id) ?></code>
</div>
<?php else: ?>

<div class="row g-4">
    <!-- Profile Card -->
    <div class="col-md-4">
        <div class="card text-center">
            <div class="card-body py-4">
                <div class="bg-secondary bg-opacity-10 rounded-circle d-inline-flex align-items-center
                            justify-content-center mb-3" style="width:80px;height:80px;">
                    <i class="bi bi-person-fill fs-1 text-secondary"></i>
                </div>
                <h5 class="fw-bold mb-1"><?= htmlspecialchars($emp['full_name']) ?></h5>
                <p class="text-muted mb-1"><?= htmlspecialchars($emp['position']) ?></p>
                <span class="badge <?= $emp['role'] === 'admin' ? 'bg-danger' : ($emp['role'] === 'manager' ? 'bg-warning text-dark' : 'bg-secondary') ?>">
                    <?= htmlspecialchars($emp['role']) ?></span>
            </div>
        </div>

        <!-- Quick nav -->
        <div class="card mt-3">
            <div class="card-header small fw-semibold">Quick Access (IDOR Test)</div>
            <div class="list-group list-group-flush small">
                <?php for ($i = 1; $i <= 10; $i++): ?>
                <a href="/profile.php?id=<?= $i ?>" class="list-group-item list-group-item-action <?= $i == $id ? 'active' : '' ?>">
                    Employee #<?= $i ?></a>
                <?php endfor; ?>
            </div>
        </div>
    </div>

    <!-- Details -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-white fw-semibold py-3">Personal Information
                <span class="badge bg-danger badge-vuln ms-2">Sensitive Data</span>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="text-muted small">Employee ID</label>
                        <p class="fw-semibold"><?= $emp['id'] ?></p>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Username</label>
                        <p class="fw-semibold"><?= htmlspecialchars($emp['username']) ?></p>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Email</label>
                        <p class="fw-semibold"><?= htmlspecialchars($emp['email']) ?></p>
                    </div>
                    <!-- VULNERABLE: National ID exposed via IDOR -->
                    <div class="col-md-6">
                        <label class="text-muted small">National ID <span class="badge bg-danger badge-vuln">PII</span></label>
                        <p class="fw-semibold text-danger"><?= htmlspecialchars($emp['national_id']) ?></p>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Department</label>
                        <p class="fw-semibold"><?= htmlspecialchars($emp['department']) ?></p>
                    </div>
                    <!-- VULNERABLE: Salary exposed via IDOR -->
                    <div class="col-md-6">
                        <label class="text-muted small">Salary (THB) <span class="badge bg-danger badge-vuln">Sensitive</span></label>
                        <p class="fw-semibold text-success"><?= number_format($emp['salary'], 2) ?></p>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Phone</label>
                        <p class="fw-semibold"><?= htmlspecialchars($emp['phone']) ?></p>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Hire Date</label>
                        <p class="fw-semibold"><?= htmlspecialchars($emp['hire_date']) ?></p>
                    </div>
                    <div class="col-12">
                        <label class="text-muted small">Address</label>
                        <p class="fw-semibold"><?= htmlspecialchars($emp['address']) ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- VULNERABLE: Edit form with no CSRF token -->
        <div class="card mt-3">
            <div class="card-header bg-white fw-semibold py-3">
                Edit Profile <span class="badge bg-warning text-dark badge-vuln">No CSRF Token</span>
            </div>
            <div class="card-body">
                <!-- VULNERABLE: No CSRF token, no ownership verification -->
                <form method="POST" action="/profile.php?id=<?= $id ?>">
                    <input type="hidden" name="update" value="1">
                    <!-- VULNERABLE: Hidden role field - parameter tampering -->
                    <input type="hidden" name="role" value="<?= htmlspecialchars($_SESSION['role'] ?? 'employee') ?>">
                    <div class="mb-3">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" class="form-control"
                               value="<?= htmlspecialchars($emp['phone']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <textarea name="address" class="form-control" rows="2"><?= htmlspecialchars($emp['address']) ?></textarea>
                    </div>
                    <button type="submit" class="btn text-white" style="background:#1a5c2a;">Update Profile</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
