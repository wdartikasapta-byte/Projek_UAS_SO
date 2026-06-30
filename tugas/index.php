<?php
define('ASSET_PATH', '../');
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';
require_login();

$user = current_user();

$cari   = trim($_GET['cari'] ?? '');
$status = $_GET['status'] ?? '';
$mk_id  = $_GET['matakuliah'] ?? '';

$where  = [];
$params = [];
$types  = '';

if (!is_admin()) {
    $where[] = 't.mahasiswa_id = ?';
    $params[] = $user['mahasiswa_id'];
    $types .= 'i';
}
if ($cari !== '') {
    $where[] = '(t.judul_tugas LIKE ? OR mk.nama LIKE ?)';
    $like = '%' . $cari . '%';
    $params[] = $like; $params[] = $like;
    $types .= 'ss';
}
if ($status !== '' && in_array($status, ['Belum Selesai', 'Selesai'], true)) {
    $where[] = 't.status = ?';
    $params[] = $status;
    $types .= 's';
}
if ($mk_id !== '' && ctype_digit((string)$mk_id)) {
    $where[] = 't.matakuliah_id = ?';
    $params[] = (int)$mk_id;
    $types .= 'i';
}

$sql = "SELECT t.*, m.nama AS nama_mahasiswa, mk.nama AS nama_mk
        FROM tugas t
        JOIN mahasiswa m ON m.id = t.mahasiswa_id
        JOIN matakuliah mk ON mk.id = t.matakuliah_id";
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY t.deadline ASC';

$stmt = mysqli_prepare($conn, $sql);
if ($types) mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$matakuliah_list = mysqli_query($conn, "SELECT id, nama FROM matakuliah ORDER BY nama");

$page_title = 'Daftar Tugas';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h5 class="fw-bold mb-0">Daftar Tugas</h5>
    <a href="tambah.php" class="btn btn-success">
        <i class="bi bi-plus-circle"></i> Tambah Tugas
    </a>
</div>

<div class="card shadow mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small text-muted mb-1">Cari</label>
                <input type="text" name="cari" class="form-control" placeholder="🔍 Cari judul atau mata kuliah..." value="<?= htmlspecialchars($cari) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted mb-1">Status</label>
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="Belum Selesai" <?= $status === 'Belum Selesai' ? 'selected' : '' ?>>Belum Selesai</option>
                    <option value="Selesai" <?= $status === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted mb-1">Mata Kuliah</label>
                <select name="matakuliah" class="form-select">
                    <option value="">Semua Mata Kuliah</option>
                    <?php while ($mk = mysqli_fetch_assoc($matakuliah_list)): ?>
                        <option value="<?= $mk['id'] ?>" <?= ((string)$mk_id === (string)$mk['id']) ? 'selected' : '' ?>><?= htmlspecialchars($mk['nama']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-primary flex-fill"><i class="bi bi-funnel"></i> Filter</button>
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
                <tr>
                    <th>No</th>
                    <th>Mata Kuliah</th>
                    <th>Judul</th>
                    <?php if (is_admin()): ?><th>Mahasiswa</th><?php endif; ?>
                    <th>Deadline</th>
                    <th>Prioritas</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; while ($row = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= htmlspecialchars($row['nama_mk']) ?></td>
                    <td><?= htmlspecialchars($row['judul_tugas']) ?></td>
                    <?php if (is_admin()): ?><td><?= htmlspecialchars($row['nama_mahasiswa']) ?></td><?php endif; ?>
                    <td>
                        <?php if ($row['deadline'] < date('Y-m-d') && $row['status'] === 'Belum Selesai'): ?>
                            <span class="text-danger fw-bold"><?= htmlspecialchars($row['deadline']) ?></span>
                        <?php else: ?>
                            <?= htmlspecialchars($row['deadline']) ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php
                        $cls = $row['prioritas'] === 'Tinggi' ? 'danger' : ($row['prioritas'] === 'Sedang' ? 'warning text-dark' : 'success');
                        ?>
                        <span class="badge bg-<?= $cls ?>"><?= htmlspecialchars($row['prioritas']) ?></span>
                    </td>
                    <td>
                        <?php if ($row['status'] === 'Selesai'): ?>
                            <span class="badge bg-success">Selesai</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">Belum Selesai</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-nowrap">
                        <a href="edit.php?id=<?= $row['id'] ?>" class="btn btn-warning btn-sm" title="Edit"><i class="bi bi-pencil-square"></i></a>
                        <a href="hapus.php?id=<?= $row['id'] ?>" class="btn btn-danger btn-sm" title="Hapus" onclick="return confirm('Yakin hapus tugas ini?')"><i class="bi bi-trash"></i></a>
                        <?php if ($row['status'] === 'Belum Selesai'): ?>
                            <a href="selesai.php?id=<?= $row['id'] ?>" class="btn btn-success btn-sm" title="Tandai selesai" onclick="return confirm('Tandai tugas ini sebagai selesai?')"><i class="bi bi-check-circle"></i></a>
                        <?php else: ?>
                            <button class="btn btn-secondary btn-sm" disabled title="Sudah selesai"><i class="bi bi-check-circle-fill"></i></button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if ($no === 1): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data tugas.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
