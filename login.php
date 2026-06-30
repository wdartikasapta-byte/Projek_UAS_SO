<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/auth.php';

if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Sesi tidak valid, silakan coba lagi.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === '' || $password === '') {
            $error = 'Username dan password wajib diisi.';
        } else {
            $stmt = mysqli_prepare($conn, "SELECT u.id, u.username, u.password, u.role, u.mahasiswa_id, m.nama
                                            FROM users u
                                            LEFT JOIN mahasiswa m ON m.id = u.mahasiswa_id
                                            WHERE u.username = ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, "s", $username);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result);

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id']      = $user['id'];
                $_SESSION['username']     = $user['username'];
                $_SESSION['role']         = $user['role'];
                $_SESSION['mahasiswa_id'] = $user['mahasiswa_id'];
                $_SESSION['nama']         = $user['nama'] ?? ucfirst($user['username']);

                header('Location: dashboard.php');
                exit;
            } else {
                $error = 'Username atau password salah.';
            }
        }
    }
}

$token = csrf_token();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login - TaskMahasiswa</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">

<div class="login-wrapper">
    <div class="login-card shadow-lg">

        <div class="login-illustration d-none d-lg-flex">
            <div>
                <i class="bi bi-mortarboard-fill display-1"></i>
                <h2 class="fw-bold mt-3">TaskMahasiswa</h2>
                <p class="mb-0">Kelola tugas kuliahmu dengan lebih rapi, tepat waktu, dan tanpa drama deadline mendadak.</p>
            </div>
        </div>

        <div class="login-form-area">
            <div class="text-center mb-4 d-lg-none">
                <i class="bi bi-mortarboard-fill fs-1 text-primary"></i>
                <h4 class="fw-bold mt-2">TaskMahasiswa</h4>
            </div>

            <h3 class="fw-bold mb-1">Selamat Datang 👋</h3>
            <p class="text-muted mb-4">Masuk untuk mengelola tugas perkuliahanmu.</p>

            <?php if ($error): ?>
                <div class="alert alert-danger d-flex align-items-center gap-2">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <div><?= htmlspecialchars($error) ?></div>
                </div>
            <?php endif; ?>

            <form method="POST" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token) ?>">

                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person-fill"></i></span>
                        <input type="text" name="username" class="form-control" placeholder="Masukkan username" required autofocus>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                        <input type="password" name="password" id="password" class="form-control" placeholder="Masukkan password" required>
                        <button type="button" class="btn btn-outline-secondary" id="togglePassword" tabindex="-1">
                            <i class="bi bi-eye" id="toggleIcon"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                    <i class="bi bi-box-arrow-in-right"></i> Masuk
                </button>
            </form>

            <hr class="my-4">
            <div class="demo-accounts">
                <p class="text-muted small mb-2 fw-semibold">Akun Demo:</p>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge text-bg-light border">admin / admin123</span>
                    <span class="badge text-bg-light border">budi / budi123</span>
                    <span class="badge text-bg-light border">siti / siti123</span>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('togglePassword').addEventListener('click', function () {
    const pw = document.getElementById('password');
    const icon = document.getElementById('toggleIcon');
    if (pw.type === 'password') {
        pw.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        pw.type = 'password';
        icon.className = 'bi bi-eye';
    }
});
</script>
</body>
</html>
