<?php
define('ASSET_PATH', '../');
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';
require_login();

$user = current_user();
$id = (int)($_GET['id'] ?? 0);

$stmt = mysqli_prepare($conn, "SELECT * FROM tugas WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$data) {
    flash('danger', 'Data tugas tidak ditemukan.');
    header('Location: index.php'); exit;
}
if (!is_admin() && (int)$data['mahasiswa_id'] !== (int)$user['mahasiswa_id']) {
    flash('danger', 'Anda tidak berhak mengedit tugas ini.');
    header('Location: index.php'); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        flash('danger', 'Sesi tidak valid.');
        header('Location: edit.php?id=' . $id); exit;
    }

    $matakuliah_id = (int)($_POST['matakuliah_id'] ?? 0);
    $judul     = trim($_POST['judul_tugas'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $deadline  = $_POST['deadline'] ?? '';
    $prioritas = in_array($_POST['prioritas'] ?? '', ['Rendah','Sedang','Tinggi'], true) ? $_POST['prioritas'] : 'Sedang';
    $mahasiswa_id = is_admin() ? (int)($_POST['mahasiswa_id'] ?? $data['mahasiswa_id']) : (int)$data['mahasiswa_id'];

    $stmt = mysqli_prepare($conn, "UPDATE tugas SET mahasiswa_id=?, matakuliah_id=?, judul_tugas=?, deskripsi=?, deadline=?, prioritas=? WHERE id=?");
    mysqli_stmt_bind_param($stmt, 'iissssi', $mahasiswa_id, $matakuliah_id, $judul, $deskripsi, $deadline, $prioritas, $id);

    if (mysqli_stmt_execute($stmt)) {
        flash('success', 'Tugas berhasil diperbarui.');
    } else {
        flash('danger', 'Gagal memperbarui data.');
    }
    header('Location: index.php');
    exit;
}

$matakuliah_list = mysqli_query($conn, "SELECT id, nama FROM matakuliah ORDER BY nama");
$mahasiswa_list = is_admin() ? mysqli_query($conn, "SELECT id, nama, nim FROM mahasiswa ORDER BY nama") : null;

$token = csrf_token();
$page_title = 'Edit Tugas';
include __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
<div class="col-lg-8">
<div class="card shadow">
    <div class="card-header bg-warning">
        <h5 class="mb-0"><i class="bi bi-pencil-square"></i> Edit Tugas</h5>
    </div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token) ?>">

            <?php if (is_admin()): ?>
            <div class="mb-3">
                <label class="form-label">Mahasiswa</label>
                <select name="mahasiswa_id" class="form-select" required>
                    <?php while ($m = mysqli_fetch_assoc($mahasiswa_list)): ?>
                        <option value="<?= $m['id'] ?>" <?= $m['id'] == $data['mahasiswa_id'] ? 'selected' : '' ?>><?= htmlspecialchars($m['nama']) ?> (<?= htmlspecialchars($m['nim']) ?>)</option>
                    <?php endwhile; ?>
                </select>
            </div>
            <?php endif; ?>

            <div class="mb-3">
                <label class="form-label">Mata Kuliah</label>
                <select name="matakuliah_id" class="form-select" required>
                    <?php while ($mk = mysqli_fetch_assoc($matakuliah_list)): ?>
                        <option value="<?= $mk['id'] ?>" <?= $mk['id'] == $data['matakuliah_id'] ? 'selected' : '' ?>><?= htmlspecialchars($mk['nama']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Judul Tugas</label>
                <input type="text" name="judul_tugas" class="form-control" value="<?= htmlspecialchars($data['judul_tugas']) ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Deskripsi</label>
                <textarea name="deskripsi" class="form-control" rows="4"><?= htmlspecialchars($data['deskripsi']) ?></textarea>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Deadline</label>
                    <input type="date" name="deadline" class="form-control" value="<?= htmlspecialchars($data['deadline']) ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Prioritas</label>
                    <select name="prioritas" class="form-select">
                        <?php foreach (['Rendah','Sedang','Tinggi'] as $p): ?>
                            <option <?= $data['prioritas'] === $p ? 'selected' : '' ?>><?= $p ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="d-flex justify-content-between">
                <a href="index.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Batal</a>
                <button type="submit" class="btn btn-warning"><i class="bi bi-save"></i> Update</button>
            </div>
        </form>
    </div>
</div>
</div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
