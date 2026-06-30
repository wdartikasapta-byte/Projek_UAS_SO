<?php
define('ASSET_PATH', '');
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/auth.php';
require_login();

$user = current_user();
$mahasiswa_filter = '';
$params = [];
$types = '';

if (!is_admin()) {
    $mahasiswa_filter = ' WHERE mahasiswa_id = ?';
    $params[] = $user['mahasiswa_id'];
    $types .= 'i';
}

function count_query($conn, $sql, $types, $params) {
    $stmt = mysqli_prepare($conn, $sql);
    if ($types) mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    return mysqli_fetch_assoc($res)['c'];
}

$total   = count_query($conn, "SELECT COUNT(*) c FROM tugas" . $mahasiswa_filter, $types, $params);
$belum   = count_query($conn, "SELECT COUNT(*) c FROM tugas" . $mahasiswa_filter . ($mahasiswa_filter ? " AND" : " WHERE") . " status='Belum Selesai'", $types, $params);
$selesai = count_query($conn, "SELECT COUNT(*) c FROM tugas" . $mahasiswa_filter . ($mahasiswa_filter ? " AND" : " WHERE") . " status='Selesai'", $types, $params);

$today = date('Y-m-d');
$deadline_today = count_query($conn, "SELECT COUNT(*) c FROM tugas" . $mahasiswa_filter . ($mahasiswa_filter ? " AND" : " WHERE") . " deadline = ?", $types . 's', array_merge($params, [$today]));

$persentase = $total > 0 ? round(($selesai / $total) * 100) : 0;

// Tugas terdekat deadline
$sql_dekat = "SELECT t.*, m.nama AS nama_mahasiswa, mk.nama AS nama_mk
              FROM tugas t
              JOIN mahasiswa m ON m.id = t.mahasiswa_id
              JOIN matakuliah mk ON mk.id = t.matakuliah_id"
              . $mahasiswa_filter
              . ($mahasiswa_filter ? " AND" : " WHERE") . " t.status = 'Belum Selesai'
              ORDER BY t.deadline ASC LIMIT 5";
$stmt = mysqli_prepare($conn, $sql_dekat);
if ($types) mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$dekat = mysqli_stmt_get_result($stmt);

// Statistik per mata kuliah (untuk admin)
$per_mk = [];
if (is_admin()) {
    $r = mysqli_query($conn, "SELECT mk.nama, COUNT(t.id) jumlah
                               FROM matakuliah mk
                               LEFT JOIN tugas t ON t.matakuliah_id = mk.id
                               GROUP BY mk.id, mk.nama ORDER BY jumlah DESC");
    while ($row = mysqli_fetch_assoc($r)) $per_mk[] = $row;
}

$page_title = 'Dashboard';
include __DIR__ . '/includes/header.php';
?>

<div class="mb-4">
    <h4 class="fw-bold mb-1">Halo, <?= htmlspecialchars($user['nama'] ?? $user['username']) ?> 👋</h4>
    <p class="text-muted mb-0">
        <?= is_admin() ? 'Berikut ringkasan seluruh tugas mahasiswa.' : 'Berikut ringkasan tugas kuliahmu.' ?>
    </p>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card shadow bg-primary text-white h-100">
            <div class="card-body">
                <h6><i class="bi bi-list-task"></i> Total Tugas</h6>
                <h2 class="mb-0"><?= $total ?></h2>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card shadow bg-warning text-dark h-100">
            <div class="card-body">
                <h6><i class="bi bi-hourglass-split"></i> Belum Selesai</h6>
                <h2 class="mb-0"><?= $belum ?></h2>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card shadow bg-success text-white h-100">
            <div class="card-body">
                <h6><i class="bi bi-check-circle-fill"></i> Selesai</h6>
                <h2 class="mb-0"><?= $selesai ?></h2>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card shadow bg-danger text-white h-100">
            <div class="card-body">
                <h6><i class="bi bi-alarm-fill"></i> Deadline Hari Ini</h6>
                <h2 class="mb-0"><?= $deadline_today ?></h2>
            </div>
        </div>
    </div>
</div>

<div class="card shadow mb-4">
    <div class="card-body">
        <h6 class="fw-semibold mb-3">Progress Penyelesaian Tugas</h6>
        <div class="progress" style="height:24px;border-radius:10px;">
            <div class="progress-bar bg-success" style="width: <?= $persentase ?>%;">
                <?= $persentase ?>%
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-<?= is_admin() ? '7' : '12' ?>">
        <div class="card shadow h-100">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-clock-history"></i> Tugas Terdekat Deadline
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Judul</th>
                            <th>Mata Kuliah</th>
                            <?php if (is_admin()): ?><th>Mahasiswa</th><?php endif; ?>
                            <th>Deadline</th>
                            <th>Prioritas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($dekat) === 0): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">Tidak ada tugas yang belum selesai 🎉</td></tr>
                        <?php endif; ?>
                        <?php while ($row = mysqli_fetch_assoc($dekat)): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['judul_tugas']) ?></td>
                            <td><?= htmlspecialchars($row['nama_mk']) ?></td>
                            <?php if (is_admin()): ?><td><?= htmlspecialchars($row['nama_mahasiswa']) ?></td><?php endif; ?>
                            <td><?= htmlspecialchars($row['deadline']) ?></td>
                            <td>
                                <?php
                                $cls = $row['prioritas'] === 'Tinggi' ? 'danger' : ($row['prioritas'] === 'Sedang' ? 'warning text-dark' : 'success');
                                ?>
                                <span class="badge bg-<?= $cls ?>"><?= htmlspecialchars($row['prioritas']) ?></span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>
    </div>

    <?php if (is_admin()): ?>
    <div class="col-lg-5">
        <div class="card shadow h-100">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-bar-chart-fill"></i> Tugas per Mata Kuliah
            </div>
            <div class="card-body">
                <?php foreach ($per_mk as $mk):
                    $max = max(array_column($per_mk, 'jumlah')) ?: 1;
                    $w = $mk['jumlah'] > 0 ? round(($mk['jumlah'] / $max) * 100) : 0;
                ?>
                <div class="mb-3">
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="fw-medium"><?= htmlspecialchars($mk['nama']) ?></span>
                        <span class="text-muted"><?= $mk['jumlah'] ?> tugas</span>
                    </div>
                    <div class="progress" style="height:8px;">
                        <div class="progress-bar bg-primary" style="width:<?= $w ?>%"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
