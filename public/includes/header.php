<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? htmlspecialchars($page_title) . ' — ' : '' ?>HR Portal</title>
    <!-- VULNERABLE: No Content-Security-Policy header -->
    <!-- VULNERABLE: No X-Frame-Options header        -->
    <!-- VULNERABLE: No X-Content-Type-Options header -->
    <!-- VULNERABLE: No HSTS header                   -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root { --mp-green: #1a5c2a; --mp-light: #e8f5e9; }
        body { background: #f5f7fa; }
        .navbar { background: var(--mp-green) !important; }
        .sidebar { background: var(--mp-green); min-height: calc(100vh - 56px); }
        .sidebar .nav-link { color: rgba(255,255,255,.75); padding: .5rem 1rem; border-radius: 6px; margin-bottom: 2px; }
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active { color: #fff; background: rgba(255,255,255,.15); }
        .sidebar .nav-link i { width: 20px; }
        .card { border: none; box-shadow: 0 1px 4px rgba(0,0,0,.08); }
        .card-stat { border-left: 4px solid var(--mp-green); }
        .badge-vuln { font-size: .6rem; vertical-align: middle; }
        .table th { background: var(--mp-light); }
        .page-header { background: #fff; border-bottom: 1px solid #dee2e6; padding: 1rem 0; margin-bottom: 1.5rem; }
    </style>
</head>
<body>

<!-- ===== Top Navbar ===== -->
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container-fluid px-4">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="/index.php">
            <i class="bi bi-building fs-5"></i>
            <span>HR <span class="fw-light">Portal</span></span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#topNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="topNav">
            <ul class="navbar-nav ms-auto align-items-center gap-1">
                <?php if (isset($_SESSION['user'])): ?>
                <li class="nav-item">
                    <span class="navbar-text text-white-50 small me-2">
                        <i class="bi bi-shield-check text-warning"></i>
                        <?= htmlspecialchars($_SESSION['role'] ?? 'employee') ?>
                    </span>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle text-white" href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle"></i>
                        <?= htmlspecialchars($_SESSION['user']) ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow">
                        <li><a class="dropdown-item" href="/profile.php?id=<?= $_SESSION['user_id'] ?? 1 ?>">
                            <i class="bi bi-person me-2"></i>My Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="/logout.php">
                            <i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                    </ul>
                </li>
                <?php else: ?>
                <li class="nav-item">
                    <a class="nav-link text-white" href="/login.php">
                        <i class="bi bi-box-arrow-in-right"></i> Login
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- ===== Layout wrapper ===== -->
<div class="d-flex">

    <?php if (isset($_SESSION['user'])): ?>
    <!-- Sidebar -->
    <div class="sidebar d-none d-md-flex flex-column p-3" style="width:220px;min-width:220px;">
        <p class="text-white-50 small text-uppercase fw-semibold mb-2 px-1">Menu</p>
        <nav class="nav flex-column gap-1">
            <a class="nav-link <?= (basename($_SERVER['PHP_SELF']) === 'index.php' && strpos($_SERVER['PHP_SELF'],'admin') === false) ? 'active' : '' ?>"
               href="/index.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'search.php' ? 'active' : '' ?>"
               href="/search.php"><i class="bi bi-search"></i> Employee Search</a>
            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'profile.php' ? 'active' : '' ?>"
               href="/profile.php?id=<?= $_SESSION['user_id'] ?? 1 ?>"><i class="bi bi-person-badge"></i> My Profile</a>
            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'upload.php' ? 'active' : '' ?>"
               href="/upload.php"><i class="bi bi-cloud-upload"></i> Upload Files</a>
            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'download.php' ? 'active' : '' ?>"
               href="/download.php"><i class="bi bi-cloud-download"></i> Download Files</a>
            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'ping.php' ? 'active' : '' ?>"
               href="/ping.php"><i class="bi bi-wifi"></i> Network Ping</a>
            <hr class="border-secondary">
            <p class="text-white-50 small text-uppercase fw-semibold mb-1 px-1">Admin</p>
            <a class="nav-link" href="/admin/"><i class="bi bi-shield-lock"></i> Admin Panel</a>
            <a class="nav-link" href="/admin/users.php"><i class="bi bi-people"></i> Manage Users</a>
            <a class="nav-link" href="/admin/logs.php"><i class="bi bi-journal-text"></i> Activity Logs</a>
            <a class="nav-link" href="/admin/comments.php"><i class="bi bi-chat-dots"></i> Comments</a>
        </nav>
    </div>
    <?php endif; ?>

    <!-- Main content area -->
    <main class="flex-grow-1 p-4" style="min-height:calc(100vh - 56px);">
