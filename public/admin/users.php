<?php
// ============================================================
// HR Portal - Admin: User Management
// VULNERABILITIES:
//   #11 Passwords stored and displayed as plain text
//   #17 No Auth Check - accessible without login
//   #18 Forceful Browsing
// ============================================================

// VULNERABLE: No authentication or authorisation check
session_start();
require_once __DIR__ . '/../config.php';

$conn    = db_connect();
$msg     = '';
$msg_type = 'success';

// Add user (VULNERABLE: No CSRF, no input sanitisation)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $uname = $_POST['username'] ?? '';
    $upass = $_POST['password'] ?? ''; // VULNERABLE: Stored as plain text
    $uemail = $_POST['email']  ?? '';
    $urole  = $_POST['role']   ?? 'employee';
    $udept  = $_POST['dept']   ?? '';

    // VULNERABLE: SQL Injection in INSERT, plain text password stored
    // VULNERABLE: No CSRF token
    $sql = "INSERT INTO users (username, password, email, role, department)
            VALUES ('$uname', '$upass', '$uemail', '$urole', '$udept')"; // VULNERABLE: SQLi + plain text pass
    if ($conn->query($sql)) {
        $msg = "User <strong>$uname</strong> added successfully.";
    } else {
        $msg      = "Error: " . $conn->error;
        $msg_type = 'danger';
    }
}

// Delete user
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $del_id = $_GET['delete'];
    // VULNERABLE: No CSRF token on destructive action
    $conn->query("DELETE FROM users WHERE id = $del_id"); // VULNERABLE: SQLi
    $msg = "User deleted.";
}

// VULNERABLE: Fetches and displays all users including plain text passwords
$users = $conn->query("SELECT * FROM users ORDER BY id ASC");

$page_title = 'Admin: User Management';
include __DIR__ . '/../includes/header.php';
?>

<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h4 class="mb-0 fw-bold"><i class="bi bi-people me-2 text-danger"></i>User Management</h4>
        <small><span class="badge bg-danger">No Auth Check</span>
        <span class="badge bg-danger ms-1">Plain Text Passwords</span></small>
    </div>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?= $msg_type ?>"><?= $msg ?></div>
<?php endif; ?>

<!-- Add User Form -->
<div class="card mb-4">
    <div class="card-header bg-white fw-semibold py-3">
        Add New User <span class="badge bg-warning text-dark badge-vuln ms-2">No CSRF Token</span>
    </div>
    <div class="card-body">
        <!-- VULNERABLE: No CSRF token -->
        <form method="POST" action="/admin/users.php" class="row g-3">
            <div class="col-md-2">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" required>
            </div>
            <div class="col-md-2">
                <!-- VULNERABLE: Password stored as plain text -->
                <label class="form-label">Password <span class="badge bg-danger badge-vuln">Plain Text</span></label>
                <input type="text" name="password" class="form-control" required placeholder="stored as-is">
            </div>
            <div class="col-md-2">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control">
            </div>
            <div class="col-md-2">
                <label class="form-label">Role</label>
                <select name="role" class="form-select">
                    <option>employee</option>
                    <option>manager</option>
                    <option>hr</option>
                    <option>admin</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Department</label>
                <input type="text" name="dept" class="form-control">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" name="add_user" class="btn text-white w-100" style="background:#1a5c2a;">
                    Add User
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Users Table -->
<div class="card">
    <div class="card-header bg-white fw-semibold py-3">
        All Users — Credentials in Plain Text
        <span class="badge bg-danger badge-vuln ms-2">CWE-256</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <!-- VULNERABLE: Passwords displayed in plain text in UI -->
                        <th class="text-danger">Password <small>(plain text!)</small></th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Department</th>
                        <th>Created</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($u = $users->fetch_assoc()): ?>
                <tr>
                    <td><span class="badge bg-secondary"><?= $u['id'] ?></span></td>
                    <td><i class="bi bi-person me-1"></i><?= htmlspecialchars($u['username']) ?></td>
                    <!-- VULNERABLE: Plain text password shown in table -->
                    <td><code class="text-danger"><?= htmlspecialchars($u['password']) ?></code></td>
                    <td><?= htmlspecialchars($u['email']) ?></td>
                    <td><span class="badge <?= $u['role'] === 'admin' ? 'bg-danger' : 'bg-secondary' ?>">
                        <?= $u['role'] ?></span></td>
                    <td><?= htmlspecialchars($u['department'] ?? '') ?></td>
                    <td class="small text-muted"><?= $u['created_at'] ?></td>
                    <td>
                        <!-- VULNERABLE: Delete with no CSRF token -->
                        <a href="/admin/users.php?delete=<?= $u['id'] ?>"
                           class="btn btn-sm btn-outline-danger"
                           onclick="return confirm('Delete user <?= htmlspecialchars($u['username']) ?>?')">
                           <i class="bi bi-trash"></i>
                        </a>
                    </td>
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
