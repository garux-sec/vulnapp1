<?php
// ============================================================
// HR Portal - File Download
// VULNERABILITIES:
//   #26 Path Traversal - file_get_contents($_GET['file']) reads
//       any file on the server filesystem
// ============================================================

session_start();
if (!isset($_SESSION['user'])) { header('Location: /login.php'); exit; }
require_once __DIR__ . '/config.php';

$file    = $_GET['file'] ?? '';
$content = null;
$error   = '';

if ($file !== '') {
    // VULNERABLE: Path Traversal - no sanitisation of $file
    // Payload: /download.php?file=../../../etc/passwd
    // Payload: /download.php?file=../config.php
    // Payload: /download.php?file=../.env
    // Payload: /download.php?file=../backup/backup.sql
    $full_path = '/var/www/html/' . $file; // VULNERABLE: Path Traversal

    if (isset($_GET['raw'])) {
        // VULNERABLE: Serve raw file content (forces download / shows in browser)
        if (file_exists($full_path)) {
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . basename($file) . '"');
            readfile($full_path);
            exit;
        }
    }

    // VULNERABLE: file_get_contents reads ANY file on the server
    $content = @file_get_contents($full_path); // VULNERABLE: Path Traversal
    if ($content === false) {
        $error = "Cannot read file: <code>" . htmlspecialchars($full_path) . "</code>";
    }

    log_action($_SESSION['user'], "Downloaded file: $file");
}

// Preset file list (for demo)
$preset_files = [
    'uploads/'            => 'Uploads directory listing',
    'backup/backup.sql'   => 'Database backup (SQL dump)',
    '../config.php'       => 'App config (path traversal)',
    '../.env'             => '.env credentials (path traversal)',
    '../../../etc/passwd' => '/etc/passwd (path traversal)',
    '../../../etc/hosts'  => '/etc/hosts (path traversal)',
];

$page_title = 'Download Files';
include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <h4 class="mb-0 fw-bold"><i class="bi bi-cloud-download me-2" style="color:#1a5c2a;"></i>Download Files</h4>
    <small class="text-muted">Download HR documents and reports</small>
</div>

<div class="row g-4">
    <div class="col-md-5">
        <div class="card">
            <div class="card-header bg-white fw-semibold py-3">
                File Download
                <span class="badge bg-danger badge-vuln ms-2">Path Traversal</span>
            </div>
            <div class="card-body">
                <!-- VULNERABLE: No CSRF token -->
                <form method="GET" action="/download.php">
                    <div class="mb-3">
                        <label class="form-label">File path (relative to web root)</label>
                        <input type="text" name="file" class="form-control font-monospace"
                               placeholder="e.g. backup/backup.sql"
                               value="<?= htmlspecialchars($file) ?>">
                        <div class="form-text text-danger">
                            <i class="bi bi-bug me-1"></i>
                            Try: <code>../../../etc/passwd</code> or <code>../.env</code>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn text-white" style="background:#1a5c2a;">
                            <i class="bi bi-eye me-1"></i> View
                        </button>
                        <button type="submit" name="raw" value="1" class="btn btn-outline-secondary">
                            <i class="bi bi-download me-1"></i> Download
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Quick links -->
        <div class="card mt-3">
            <div class="card-header bg-white fw-semibold py-3">
                Quick Links <span class="badge bg-danger badge-vuln ms-1">PoC Payloads</span>
            </div>
            <div class="list-group list-group-flush small">
                <?php foreach ($preset_files as $path => $label): ?>
                <a href="/download.php?file=<?= urlencode($path) ?>"
                   class="list-group-item list-group-item-action d-flex justify-content-between">
                    <code><?= htmlspecialchars($path) ?></code>
                    <span class="text-muted"><?= $label ?></span>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="col-md-7">
        <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
        <?php elseif ($content !== null): ?>
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <span class="fw-semibold">
                    <i class="bi bi-file-text me-2"></i><?= htmlspecialchars(basename($file)) ?>
                </span>
                <a href="/download.php?file=<?= urlencode($file) ?>&raw=1"
                   class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-download"></i> Download raw
                </a>
            </div>
            <div class="card-body p-0">
                <pre class="p-3 mb-0 small" style="max-height:500px;overflow:auto;background:#1e1e1e;color:#d4d4d4;"><?= htmlspecialchars($content) ?></pre>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
