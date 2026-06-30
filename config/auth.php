<?php
/**
 * auth.php
 * Helper otentikasi & otorisasi sederhana berbasis session.
 * Wajib di-include SETELAH config.php pada setiap halaman yang dilindungi.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Apakah user sudah login? */
function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

/** Wajib login, kalau belum -> redirect ke login.php */
function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: ' . base_url('login.php'));
        exit;
    }
}

/** Wajib role tertentu (string atau array role) */
function require_role($roles): void
{
    require_login();
    $roles = is_array($roles) ? $roles : [$roles];
    if (!in_array($_SESSION['role'], $roles, true)) {
        http_response_code(403);
        echo "<div style='font-family:sans-serif;padding:40px;text-align:center'>
                <h2>403 - Akses Ditolak</h2>
                <p>Anda tidak memiliki izin untuk mengakses halaman ini.</p>
                <a href='" . base_url('dashboard.php') . "'>Kembali ke Dashboard</a>
              </div>";
        exit;
    }
}

function current_user(): array
{
    return [
        'id'           => $_SESSION['user_id'] ?? null,
        'username'     => $_SESSION['username'] ?? null,
        'role'         => $_SESSION['role'] ?? null,
        'mahasiswa_id' => $_SESSION['mahasiswa_id'] ?? null,
        'nama'         => $_SESSION['nama'] ?? null,
    ];
}

function is_admin(): bool
{
    return ($_SESSION['role'] ?? null) === 'admin';
}

/** Base URL helper supaya link tidak rusak jika app dipasang di subfolder */
function base_url(string $path = ''): string
{
    $base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
    // Jika dipanggil dari dalam subfolder (tugas/, mahasiswa/, dst), naikkan satu level
    return $path;
}

/** Generate & simpan CSRF token */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Validasi CSRF token dari form POST */
function csrf_verify(): bool
{
    return isset($_POST['csrf_token'], $_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}
