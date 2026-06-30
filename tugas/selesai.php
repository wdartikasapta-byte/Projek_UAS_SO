<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';
require_login();

$user = current_user();
$id = (int)($_GET['id'] ?? 0);

$stmt = mysqli_prepare($conn, "SELECT mahasiswa_id FROM tugas WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$row) {
    flash('danger', 'Data tidak ditemukan.');
} elseif (!is_admin() && (int)$row['mahasiswa_id'] !== (int)$user['mahasiswa_id']) {
    flash('danger', 'Anda tidak berhak mengubah tugas ini.');
} else {
    $upd = mysqli_prepare($conn, "UPDATE tugas SET status = 'Selesai' WHERE id = ?");
    mysqli_stmt_bind_param($upd, 'i', $id);
    if (mysqli_stmt_execute($upd)) {
        flash('success', 'Tugas telah ditandai selesai.');
    } else {
        flash('danger', 'Gagal memperbarui status.');
    }
}

header('Location: index.php');
exit;
