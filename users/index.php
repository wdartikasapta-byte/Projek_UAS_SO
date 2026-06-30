<?php
define('ASSET_PATH', '../');
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';
require_role('admin');

$current = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        flash('danger', 'Sesi tidak valid.');
        header('Location: index.php'); exit;
    }

    $id            = (int)($_POST['id'] ?? 0);
    $username      = trim($_POST['username'] ?? '');
    $password      = $_POST['password'] ?? '';
    $role          = in_array($_POST['role'] ?? '', ['admin','mahasiswa'], true) ? $_POST['role'] : 'mahasiswa';
    $mahasiswa_id  = $role === 'mahasiswa' ? (int)($_POST['mahasiswa_id'] ?? 0) : null;
    if ($mahasiswa_id === 0) $mahasiswa_id = null;

    if ($username === '') {
        flash('danger', 'Username wajib diisi.');
        header('Location: index.php'); exit;
    }

    if ($id > 0) {
        if ($password !== '') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "UPDATE users SET username=?, password=?, role=?, mahasiswa_id=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, 'sssii', $username, $hash, $role, $mahasiswa_id, $id);
        } else {
            $stmt = mysqli_prepare($conn, "UPDATE users SET username=?, role=?, mahasiswa_id=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, 'ssii', $username, $role, $mahasiswa_id, $id);
        }
        $msg = 'Pengguna berhasil diperbarui.';
    } else {
        if ($password === '') {
            flash('danger', 'Password wajib diisi untuk pengguna baru.');
            header('Location: index.php'); exit;
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($conn, "INSERT INTO users (username, password, role, mahasiswa_id) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'sssi', $username, $hash, $role, $mahasiswa_id);
        $msg = 'Pengguna baru berhasil ditambahkan.';
    }

    if (mysqli_stmt_execute($stmt)) {
        flash('success', $msg);
    } else {
        flash('danger', 'Gagal menyimpan data (username mungkin sudah dipakai).');
    }
    header('Location: index.php');
    exit;
}

$result = mysqli_query($conn, "SELECT u.id, u.username, u.role, u.mahasiswa_id, m.nama AS nama_mahasiswa
                                FROM users u LEFT JOIN mahasiswa m ON m.id = u.mahasiswa_id
                                ORDER BY u.role DESC, u.username");
$mahasiswa_list = mysqli_query($conn, "SELECT id, nama, nim FROM mahasiswa ORDER BY nama");
$mahasiswa_options = [];
while ($r = mysqli_fetch_assoc($mahasiswa_list)) $mahasiswa_options[] = $r;

$token = csrf_token();
$page_title = 'Pengguna & Role';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h5 class="fw-bold mb-0">Pengguna &amp; Role</h5>
    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalUser" onclick="openAdd()">
        <i class="bi bi-plus-circle"></i> Tambah Pengguna
    </button>
</div>

<div class="card shadow">
    <div class="card-body p-0">
        <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr><th>No</th><th>Username</th><th>Role</th><th>Terhubung Mahasiswa</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                <?php $no = 1; while ($row = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= htmlspecialchars($row['username']) ?></td>
                    <td>
                        <span class="badge <?= $row['role'] === 'admin' ? 'bg-dark' : 'bg-primary' ?>">
                            <?= htmlspecialchars($row['role']) ?>
                        </span>
                    </td>
                    <td><?= htmlspecialchars($row['nama_mahasiswa'] ?? '-') ?></td>
                    <td class="text-nowrap">
                        <button class="btn btn-warning btn-sm" title="Edit" data-bs-toggle="modal" data-bs-target="#modalUser"
                            onclick='openEdit(<?= json_encode($row) ?>)'>
                            <i class="bi bi-pencil-square"></i>
                        </button>
                        <?php if ((int)$row['id'] !== (int)$current['id']): ?>
                        <a href="hapus.php?id=<?= $row['id'] ?>" class="btn btn-danger btn-sm" title="Hapus" onclick="return confirm('Yakin hapus pengguna ini?')"><i class="bi bi-trash"></i></a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modalUser" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token) ?>">
        <input type="hidden" name="id" id="f_id">
        <div class="modal-header">
          <h5 class="modal-title" id="modalTitle">Tambah Pengguna</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" id="f_username" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Password <span id="pwHint" class="text-muted small"></span></label>
                <input type="password" name="password" id="f_password" class="form-control" placeholder="Kosongkan jika tidak ingin mengubah">
            </div>
            <div class="mb-3">
                <label class="form-label">Role</label>
                <select name="role" id="f_role" class="form-select" onchange="toggleMhsField()">
                    <option value="mahasiswa">mahasiswa</option>
                    <option value="admin">admin</option>
                </select>
            </div>
            <div class="mb-3" id="mhsField">
                <label class="form-label">Terhubung ke Mahasiswa</label>
                <select name="mahasiswa_id" id="f_mahasiswa_id" class="form-select">
                    <option value="">-- Tidak terhubung --</option>
                    <?php foreach ($mahasiswa_options as $m): ?>
                        <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nama']) ?> (<?= htmlspecialchars($m['nim']) ?>)</option>
                    <?php endforeach; ?>
                </select>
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
function toggleMhsField() {
    const role = document.getElementById('f_role').value;
    document.getElementById('mhsField').style.display = role === 'mahasiswa' ? 'block' : 'none';
}
function openAdd() {
    document.getElementById('modalTitle').innerText = 'Tambah Pengguna';
    document.getElementById('f_id').value = '';
    document.getElementById('f_username').value = '';
    document.getElementById('f_password').value = '';
    document.getElementById('f_password').required = true;
    document.getElementById('f_role').value = 'mahasiswa';
    document.getElementById('f_mahasiswa_id').value = '';
    document.getElementById('pwHint').innerText = '';
    toggleMhsField();
}
function openEdit(data) {
    document.getElementById('modalTitle').innerText = 'Edit Pengguna';
    document.getElementById('f_id').value = data.id;
    document.getElementById('f_username').value = data.username;
    document.getElementById('f_password').value = '';
    document.getElementById('f_password').required = false;
    document.getElementById('f_role').value = data.role;
    document.getElementById('f_mahasiswa_id').value = data.mahasiswa_id || '';
    document.getElementById('pwHint').innerText = '(kosongkan jika tidak diubah)';
    toggleMhsField();
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
