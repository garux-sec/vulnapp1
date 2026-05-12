<?php
// ============================================================
// HR Portal - File Upload
// VULNERABILITIES:
//   #25 Unrestricted File Upload - accepts any file type incl. .php
//       Files saved to /uploads/ which has PHP execution enabled
// ============================================================

session_start();
if (!isset($_SESSION['user'])) { header('Location: /login.php'); exit; }
require_once __DIR__ . '/config.php';

$msg     = '';
$msg_type = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $file     = $_FILES['file'];
    $filename = $file['name'];

    // VULNERABLE: No CSRF token validation
    // VULNERABLE: No file type validation - accepts ANY file including .php webshells
    // VULNERABLE: No file size limit enforced in code
    // VULNERABLE: Original filename used directly (no rename)
    // VULNERABLE: Uploaded to a directory with PHP execution enabled

    if ($file['error'] === UPLOAD_ERR_OK) {
        $dest = '/var/www/html/uploads/' . $filename; // VULNERABLE: Path uses original filename

        if (move_uploaded_file($file['tmp_name'], $dest)) {
            $msg = "File <strong>" . htmlspecialchars($filename) . "</strong> uploaded successfully. "
                 . "Access it at: <a href='/uploads/" . rawurlencode($filename) . "' target='_blank'>/uploads/" . htmlspecialchars($filename) . "</a>";
            log_action($_SESSION['user'], "Uploaded file: $filename");
        } else {
            $msg      = 'Upload failed. Check directory permissions.';
            $msg_type = 'danger';
        }
    } else {
        $msg      = 'Upload error code: ' . $file['error'];
        $msg_type = 'danger';
    }
}

// List uploaded files
$upload_dir = '/var/www/html/uploads/';
$files = array_diff(scandir($upload_dir), ['.', '..', '.gitkeep']);

$page_title = 'Upload Files';
include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <h4 class="mb-0 fw-bold"><i class="bi bi-cloud-upload me-2" style="color:#1a5c2a;"></i>Upload Documents</h4>
    <small class="text-muted">Upload HR documents and attachments</small>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?= $msg_type ?>"><?= $msg ?></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-white fw-semibold py-3">
                Upload File
                <span class="badge bg-danger badge-vuln ms-2">No Type Validation</span>
            </div>
            <div class="card-body">
                <!-- VULNERABLE: No CSRF token -->
                <!-- VULNERABLE: No accept attribute restriction (and server ignores type anyway) -->
                <form method="POST" action="/upload.php" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Select File</label>
                        <!-- VULNERABLE: accept="*" allows all types, and server does not validate -->
                        <input type="file" name="file" class="form-control" required>
                        <div class="form-text text-muted">
                            Supported: PDF, DOC, XLS, PNG, JPG... <em>(and anything else)</em>
                        </div>
                    </div>
                    <button type="submit" class="btn text-white" style="background:#1a5c2a;">
                        <i class="bi bi-upload me-1"></i> Upload
                    </button>
                </form>

                <div class="alert alert-warning mt-3 small">
                    <i class="bi bi-exclamation-triangle me-1"></i>
                    <strong>Test:</strong> Upload a PHP webshell (e.g. <code>&lt;?php system($_GET['cmd']); ?&gt;</code>
                    saved as <code>shell.php</code>) — it will be executable at <code>/uploads/shell.php</code>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-white fw-semibold py-3">
                Uploaded Files
                <!-- VULNERABLE: Directory listing also enabled via Apache -->
                <a href="/uploads/" class="btn btn-sm btn-outline-secondary float-end" target="_blank">
                    <i class="bi bi-folder2-open"></i> Browse Dir
                </a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($files)): ?>
                <p class="text-muted p-3 mb-0">No files uploaded yet.</p>
                <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($files as $f): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <?php
                            $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
                            if ($ext === 'pdf') {
                                $icon = 'bi-file-earmark-pdf text-danger';
                            } elseif ($ext === 'php') {
                                $icon = 'bi-filetype-php text-danger';
                            } elseif (in_array($ext, ['jpg','jpeg','png','gif'])) {
                                $icon = 'bi-file-earmark-image text-primary';
                            } elseif (in_array($ext, ['doc','docx'])) {
                                $icon = 'bi-file-earmark-word text-primary';
                            } elseif (in_array($ext, ['xls','xlsx'])) {
                                $icon = 'bi-file-earmark-excel text-success';
                            } else {
                                $icon = 'bi-file-earmark text-secondary';
                            }
                            ?>
                            <i class="bi <?= $icon ?> me-2"></i>
                            <a href="/uploads/<?= rawurlencode($f) ?>" target="_blank">
                                <?= htmlspecialchars($f) ?></a>
                            <?php if ($ext === 'php'): ?>
                            <span class="badge bg-danger badge-vuln ms-1">Webshell!</span>
                            <?php endif; ?>
                        </div>
                        <small class="text-muted"><?= number_format(filesize($upload_dir . $f)) ?> B</small>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
