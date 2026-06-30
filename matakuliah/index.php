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

    $id    = (int)($_POST['id'] ?? 0);
    $kode  = trim($_POST['kode'] ?? '');
    $nama  = trim($_POST['nama'] ?? '');
    $sks   = (int)($_POST['sks'] ?? 0);
    $dosen = trim($_POST['dosen'] ?? '');

    if ($kode === '' || $nama === '') {
        flash('danger', 'Kode dan Nama mata kuliah wajib diisi.');
        header('Location: index.php'); exit;
    }

    if ($id > 0) {
        $stmt = mysqli_prepare($conn, "UPDATE matakuliah SET kode=?, nama=?, sks=?, dosen=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'ssisi', $kode, $nama, $sks, $dosen, $id);
        $msg = 'Mata kuliah berhasil diperbarui.';
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO matakuliah (kode, nama, sks, dosen) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'ssis', $kode, $nama, $sks, $dosen);
        $msg = 'Mata kuliah baru berhasil ditambahkan.';
    }

    if (mysqli_stmt_execute($stmt)) {
        flash('success', $msg);
    } else {
        flash('danger', 'Gagal menyimpan data (kode mungkin sudah terdaftar).');
    }
    header('Location: index.php');
    exit;
}

$result = mysqli_query($conn, "SELECT mk.*, COUNT(t.id) jumlah_tugas
                                FROM matakuliah mk
                                LEFT JOIN tugas t ON t.matakuliah_id = mk.id
                                GROUP BY mk.id ORDER BY mk.nama");

$token = csrf_token();
$page_title = 'Mata Kuliah';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h5 class="fw-bold mb-0">Data Mata Kuliah</h5>
    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalMk" onclick="openAdd()">
        <i class="bi bi-plus-circle"></i> Tambah Mata Kuliah
    </button>
</div>

<div class="card shadow">
    <div class="card-body p-0">
        <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr><th>No</th><th>Kode</th><th>Nama</th><th>SKS</th><th>Dosen</th><th>Jumlah Tugas</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                <?php $no = 1; while ($row = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= htmlspecialchars($row['kode']) ?></td>
                    <td><?= htmlspecialchars($row['nama']) ?></td>
                    <td><?= htmlspecialchars($row['sks']) ?></td>
                    <td><?= htmlspecialchars($row['dosen']) ?></td>
                    <td><span class="badge bg-primary-subtle text-primary"><?= $row['jumlah_tugas'] ?></span></td>
                    <td class="text-nowrap">
                        <button class="btn btn-warning btn-sm" title="Edit" data-bs-toggle="modal" data-bs-target="#modalMk"
                            onclick='openEdit(<?= json_encode($row) ?>)'>
                            <i class="bi bi-pencil-square"></i>
                        </button>
                        <a href="hapus.php?id=<?= $row['id'] ?>" class="btn btn-danger btn-sm" title="Hapus" onclick="return confirm('Yakin hapus mata kuliah ini? Semua tugas terkait juga akan terhapus.')"><i class="bi bi-trash"></i></a>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if ($no === 1): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data mata kuliah.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modalMk" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token) ?>">
        <input type="hidden" name="id" id="f_id">
        <div class="modal-header">
          <h5 class="modal-title" id="modalTitle">Tambah Mata Kuliah</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <div class="mb-3">
                <label class="form-label">Kode</label>
                <input type="text" name="kode" id="f_kode" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Nama</label>
                <input type="text" name="nama" id="f_nama" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">SKS</label>
                <input type="number" name="sks" id="f_sks" class="form-control" min="1" max="6" value="3">
            </div>
            <div class="mb-3">
                <label class="form-label">Dosen Pengampu</label>
                <input type="text" name="dosen" id="f_dosen" class="form-control">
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
    document.getElementById('modalTitle').innerText = 'Tambah Mata Kuliah';
    document.getElementById('f_id').value = '';
    document.getElementById('f_kode').value = '';
    document.getElementById('f_nama').value = '';
    document.getElementById('f_sks').value = 3;
    document.getElementById('f_dosen').value = '';
}
function openEdit(data) {
    document.getElementById('modalTitle').innerText = 'Edit Mata Kuliah';
    document.getElementById('f_id').value = data.id;
    document.getElementById('f_kode').value = data.kode;
    document.getElementById('f_nama').value = data.nama;
    document.getElementById('f_sks').value = data.sks;
    document.getElementById('f_dosen').value = data.dosen || '';
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
