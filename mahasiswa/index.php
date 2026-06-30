<?php
define('ASSET_PATH', '../');
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        flash('danger', 'Sesi tidak valid.');
        header('Location: index.php'); exit;
    }

    $id      = (int)($_POST['id'] ?? 0);
    $nim     = trim($_POST['nim'] ?? '');
    $nama    = trim($_POST['nama'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $jurusan = trim($_POST['jurusan'] ?? '');

    if ($nim === '' || $nama === '') {
        flash('danger', 'NIM dan Nama wajib diisi.');
        header('Location: index.php'); exit;
    }

    if ($id > 0) {
        $stmt = mysqli_prepare($conn, "UPDATE mahasiswa SET nim=?, nama=?, email=?, jurusan=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'ssssi', $nim, $nama, $email, $jurusan, $id);
        $msg = 'Data mahasiswa berhasil diperbarui.';
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO mahasiswa (nim, nama, email, jurusan) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'ssss', $nim, $nama, $email, $jurusan);
        $msg = 'Mahasiswa baru berhasil ditambahkan.';
    }

    if (mysqli_stmt_execute($stmt)) {
        flash('success', $msg);
    } else {
        flash('danger', mysqli_error($conn) ?: 'Gagal menyimpan data (NIM mungkin sudah terdaftar).');
    }
    header('Location: index.php');
    exit;
}

$cari = trim($_GET['cari'] ?? '');
if ($cari !== '') {
    $stmt = mysqli_prepare($conn, "SELECT * FROM mahasiswa WHERE nim LIKE ? OR nama LIKE ? ORDER BY nama");
    $like = '%' . $cari . '%';
    mysqli_stmt_bind_param($stmt, 'ss', $like, $like);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = mysqli_query($conn, "SELECT * FROM mahasiswa ORDER BY nama");
}

$token = csrf_token();
$page_title = 'Data Mahasiswa';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h5 class="fw-bold mb-0">Data Mahasiswa</h5>
    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalMahasiswa" onclick="openAdd()">
        <i class="bi bi-plus-circle"></i> Tambah Mahasiswa
    </button>
</div>

<div class="card shadow mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2">
            <div class="col-md-6">
                <input type="text" name="cari" class="form-control" placeholder="🔍 Cari NIM atau nama..." value="<?= htmlspecialchars($cari) ?>">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-primary flex-fill"><i class="bi bi-search"></i> Cari</button>
                <a href="index.php" class="btn btn-secondary"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow">
    <div class="card-body p-0">
        <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr><th>No</th><th>NIM</th><th>Nama</th><th>Email</th><th>Jurusan</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                <?php $no = 1; while ($row = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= htmlspecialchars($row['nim']) ?></td>
                    <td><?= htmlspecialchars($row['nama']) ?></td>
                    <td><?= htmlspecialchars($row['email']) ?></td>
                    <td><?= htmlspecialchars($row['jurusan']) ?></td>
                    <td class="text-nowrap">
                        <button class="btn btn-warning btn-sm" title="Edit" data-bs-toggle="modal" data-bs-target="#modalMahasiswa"
                            onclick='openEdit(<?= json_encode($row) ?>)'>
                            <i class="bi bi-pencil-square"></i>
                        </button>
                        <a href="hapus.php?id=<?= $row['id'] ?>" class="btn btn-danger btn-sm" title="Hapus" onclick="return confirm('Yakin hapus mahasiswa ini? Semua tugas terkait juga akan terhapus.')"><i class="bi bi-trash"></i></a>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if ($no === 1): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data mahasiswa.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<!-- Modal Tambah/Edit -->
<div class="modal fade" id="modalMahasiswa" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token) ?>">
        <input type="hidden" name="id" id="f_id">
        <div class="modal-header">
          <h5 class="modal-title" id="modalTitle">Tambah Mahasiswa</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <div class="mb-3">
                <label class="form-label">NIM</label>
                <input type="text" name="nim" id="f_nim" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Nama</label>
                <input type="text" name="nama" id="f_nama" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" id="f_email" class="form-control">
            </div>
            <div class="mb-3">
                <label class="form-label">Jurusan</label>
                <input type="text" name="jurusan" id="f_jurusan" class="form-control">
            </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-success">Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function openAdd() {
    document.getElementById('modalTitle').innerText = 'Tambah Mahasiswa';
    document.getElementById('f_id').value = '';
    document.getElementById('f_nim').value = '';
    document.getElementById('f_nama').value = '';
    document.getElementById('f_email').value = '';
    document.getElementById('f_jurusan').value = '';
}
function openEdit(data) {
    document.getElementById('modalTitle').innerText = 'Edit Mahasiswa';
    document.getElementById('f_id').value = data.id;
    document.getElementById('f_nim').value = data.nim;
    document.getElementById('f_nama').value = data.nama;
    document.getElementById('f_email').value = data.email || '';
    document.getElementById('f_jurusan').value = data.jurusan || '';
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
