<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';
require_role('admin');

$id = (int)($_GET['id'] ?? 0);

$stmt = mysqli_prepare($conn, "DELETE FROM mahasiswa WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);

if (mysqli_stmt_execute($stmt)) {
    flash('success', 'Data mahasiswa berhasil dihapus.');
} else {
    flash('danger', 'Gagal menghapus data.');
}

header('Location: index.php');
exit;
