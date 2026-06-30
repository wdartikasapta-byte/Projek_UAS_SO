<?php
define('ASSET_PATH', '../');
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';
require_login();

$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        flash('danger', 'Sesi tidak valid, silakan coba lagi.');
        header('Location: tambah.php'); exit;
    }

    $mahasiswa_id = is_admin() ? (int)($_POST['mahasiswa_id'] ?? 0) : (int)$user['mahasiswa_id'];
    $matakuliah_id = (int)($_POST['matakuliah_id'] ?? 0);
    $judul     = trim($_POST['judul_tugas'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $deadline  = $_POST['deadline'] ?? '';
    $prioritas = in_array($_POST['prioritas'] ?? '', ['Rendah','Sedang','Tinggi'], true) ? $_POST['prioritas'] : 'Sedang';

    if ($mahasiswa_id <= 0 || $matakuliah_id <= 0 || $judul === '' || $deadline === '') {
        flash('danger', 'Semua field wajib (kecuali deskripsi) harus diisi.');
        header('Location: tambah.php'); exit;
    }

    $stmt = mysqli_prepare($conn, "INSERT INTO tugas (mahasiswa_id, matakuliah_id, judul_tugas, deskripsi, deadline, prioritas)
                                    VALUES (?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, 'iissss', $mahasiswa_id, $matakuliah_id, $judul, $deskripsi, $deadline, $prioritas);

    if (mysqli_stmt_execute($stmt)) {
        flash('success', 'Tugas berhasil ditambahkan.');
    } else {
        flash('danger', 'Gagal menyimpan data.');
    }
    header('Location: index.php');
    exit;
}

$matakuliah_list = mysqli_query($conn, "SELECT id, nama FROM matakuliah ORDER BY nama");
$mahasiswa_list = is_admin() ? mysqli_query($conn, "SELECT id, nama, nim FROM mahasiswa ORDER BY nama") : null;

$token = csrf_token();
$page_title = 'Tambah Tugas';
include __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
<div class="col-lg-8">
<div class="card shadow">
    <div class="card-header bg-success text-white">
        <h5 class="mb-0"><i class="bi bi-plus-circle"></i> Tambah Tugas</h5>
    </div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token) ?>">

            <?php if (is_admin()): ?>
            <div class="mb-3">
                <label class="form-label">Mahasiswa</label>
                <select name="mahasiswa_id" class="form-select" required>
                    <option value="">-- Pilih Mahasiswa --</option>
                    <?php while ($m = mysqli_fetch_assoc($mahasiswa_list)): ?>
                        <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nama']) ?> (<?= htmlspecialchars($m['nim']) ?>)</option>
                    <?php endwhile; ?>
                </select>
            </div>
            <?php endif; ?>

            <div class="mb-3">
                <label class="form-label">Mata Kuliah</label>
                <select name="matakuliah_id" class="form-select" required>
                    <option value="">-- Pilih Mata Kuliah --</option>
                    <?php while ($mk = mysqli_fetch_assoc($matakuliah_list)): ?>
                        <option value="<?= $mk['id'] ?>"><?= htmlspecialchars($mk['nama']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Judul Tugas</label>
                <input type="text" name="judul_tugas" class="form-control" placeholder="Masukkan judul tugas" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Deskripsi</label>
                <textarea name="deskripsi" class="form-control" rows="4" placeholder="Deskripsi tugas..."></textarea>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Deadline</label>
                    <input type="date" name="deadline" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Prioritas</label>
                    <select name="prioritas" class="form-select">
                        <option>Rendah</option>
                        <option selected>Sedang</option>
                        <option>Tinggi</option>
                    </select>
                </div>
            </div>

            <div class="d-flex justify-content-between">
                <a href="index.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Kembali</a>
                <button type="submit" class="btn btn-success"><i class="bi bi-save"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>
</div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
