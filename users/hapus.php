<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';
require_role('admin');

$id = (int)($_GET['id'] ?? 0);
$current = current_user();

if ($id === (int)$current['id']) {
    flash('danger', 'Anda tidak dapat menghapus akun Anda sendiri.');
    header('Location: index.php'); exit;
}

$stmt = mysqli_prepare($conn, "DELETE FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);

if (mysqli_stmt_execute($stmt)) {
    flash('success', 'Pengguna berhasil dihapus.');
} else {
    flash('danger', 'Gagal menghapus data.');
}

header('Location: index.php');
exit;
