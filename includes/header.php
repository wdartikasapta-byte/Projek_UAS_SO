<?php
/**
 * includes/header.php
 * Dipanggil setelah require_login(). Membuka layout sidebar + topbar.
 * Variabel opsional: $page_title
 */
$page_title = $page_title ?? 'Dashboard';
$user = current_user();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($page_title) ?> - TaskMahasiswa</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="<?= ASSET_PATH ?>assets/css/style.css">
</head>
<body>

<div class="app-wrapper">

    <!-- Overlay untuk mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <?php include __DIR__ . '/sidebar.php'; ?>

    <div class="main-content" id="mainContent">

        <!-- Topbar -->
        <nav class="topbar d-flex align-items-center justify-content-between px-3 px-md-4">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-light btn-sm d-lg-none" id="sidebarToggle">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <h5 class="mb-0 fw-bold d-none d-md-block"><?= htmlspecialchars($page_title) ?></h5>
            </div>

            <div class="dropdown">
                <button class="btn d-flex align-items-center gap-2 dropdown-toggle border-0 bg-transparent" data-bs-toggle="dropdown">
                    <span class="avatar-circle">
                        <?= htmlspecialchars(strtoupper(substr($user['nama'] ?? $user['username'], 0, 1))) ?>
                    </span>
                    <span class="d-none d-sm-inline fw-semibold">
                        <?= htmlspecialchars($user['nama'] ?? $user['username']) ?>
                    </span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow">
                    <li><span class="dropdown-item-text text-muted small">
                        Role: <span class="badge bg-primary-subtle text-primary"><?= htmlspecialchars($user['role']) ?></span>
                    </span></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="<?= ASSET_PATH ?>logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
                </ul>
            </div>
        </nav>

        <div class="page-body p-3 p-md-4">
            <?php $f = get_flash(); if ($f): ?>
                <div class="alert alert-<?= htmlspecialchars($f['type']) ?> alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars($f['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
