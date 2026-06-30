<?php
$current_dir  = trim(basename(dirname($_SERVER['SCRIPT_NAME'])), '/');
$current_file = basename($_SERVER['SCRIPT_NAME']);

function nav_active($dir, $file, $matchDir, $matchFiles = []) {
    if ($dir === $matchDir && (empty($matchFiles) || in_array($file, $matchFiles))) {
        return 'active';
    }
    return '';
}
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <i class="bi bi-mortarboard-fill"></i>
        <span>TaskMahasiswa</span>
    </div>

    <nav class="sidebar-nav">
        <a href="<?= ASSET_PATH ?>dashboard.php" class="<?= ($current_dir === '' && $current_file === 'dashboard.php') ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i> <span>Dashboard</span>
        </a>

        <a href="<?= ASSET_PATH ?>tugas/index.php" class="<?= nav_active($current_dir, $current_file, 'tugas') ?>">
            <i class="bi bi-list-task"></i> <span>Tugas</span>
        </a>

        <?php if (is_admin()): ?>
        <div class="sidebar-section">Manajemen</div>

        <a href="<?= ASSET_PATH ?>mahasiswa/index.php" class="<?= nav_active($current_dir, $current_file, 'mahasiswa') ?>">
            <i class="bi bi-people-fill"></i> <span>Mahasiswa</span>
        </a>

        <a href="<?= ASSET_PATH ?>matakuliah/index.php" class="<?= nav_active($current_dir, $current_file, 'matakuliah') ?>">
            <i class="bi bi-journal-bookmark-fill"></i> <span>Mata Kuliah</span>
        </a>

        <a href="<?= ASSET_PATH ?>users/index.php" class="<?= nav_active($current_dir, $current_file, 'users') ?>">
            <i class="bi bi-person-badge-fill"></i> <span>Pengguna &amp; Role</span>
        </a>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <a href="<?= ASSET_PATH ?>logout.php" class="text-danger">
            <i class="bi bi-box-arrow-right"></i> <span>Logout</span>
        </a>
    </div>
</aside>
