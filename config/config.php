<?php
/**
 * Konfigurasi koneksi database.
 * Menggunakan environment variable jika tersedia (untuk fleksibilitas docker),
 * dengan fallback ke nilai default.
 */

$host     = getenv('DB_HOST') ?: 'db';
$user     = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASS') ?: 'root';
$database = getenv('DB_NAME') ?: 'task_mahasiswa';

mysqli_report(MYSQLI_REPORT_OFF); // jangan throw exception bawaan, kita handle manual

$conn = mysqli_connect($host, $user, $password, $database);

if (!$conn) {
    http_response_code(500);
    die("Koneksi database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($conn, 'utf8mb4');
