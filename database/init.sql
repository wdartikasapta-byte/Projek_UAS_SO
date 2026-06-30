-- =========================================================
-- TaskMahasiswa - Database Schema & Seed Data
-- =========================================================
CREATE DATABASE IF NOT EXISTS task_mahasiswa;
USE task_mahasiswa;

-- ---------------------------------------------------------
-- Tabel: mahasiswa
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS mahasiswa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nim VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    jurusan VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Tabel: users (akun login, punya role admin / mahasiswa)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','mahasiswa') NOT NULL DEFAULT 'mahasiswa',
    mahasiswa_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_mahasiswa FOREIGN KEY (mahasiswa_id)
        REFERENCES mahasiswa(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Tabel: matakuliah
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS matakuliah (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    sks INT DEFAULT 0,
    dosen VARCHAR(100)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Tabel: tugas
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS tugas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mahasiswa_id INT NOT NULL,
    matakuliah_id INT NOT NULL,
    judul_tugas VARCHAR(150) NOT NULL,
    deskripsi TEXT,
    deadline DATE,
    prioritas ENUM('Rendah','Sedang','Tinggi') DEFAULT 'Sedang',
    status ENUM('Belum Selesai','Selesai') DEFAULT 'Belum Selesai',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_tugas_mahasiswa FOREIGN KEY (mahasiswa_id)
        REFERENCES mahasiswa(id) ON DELETE CASCADE,
    CONSTRAINT fk_tugas_matakuliah FOREIGN KEY (matakuliah_id)
        REFERENCES matakuliah(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================================
-- Seed Data
-- =========================================================

INSERT INTO mahasiswa (nim, nama, email, jurusan) VALUES
('2210001', 'Budi Santoso', 'budi@example.com', 'Teknik Informatika'),
('2210002', 'Siti Aminah', 'siti@example.com', 'Sistem Informasi');

INSERT INTO matakuliah (kode, nama, sks, dosen) VALUES
('SO101', 'Sistem Operasi', 3, 'Pak Andi Wijaya'),
('BD101', 'Basis Data', 3, 'Bu Rina Kartika'),
('JK101', 'Jaringan Komputer', 3, 'Pak Joko Susanto');

-- Password default (plain text untuk diingat saat login):
--   admin   / admin123   (role: admin)
--   budi    / budi123    (role: mahasiswa, terhubung ke NIM 2210001)
--   siti    / siti123    (role: mahasiswa, terhubung ke NIM 2210002)
INSERT INTO users (username, password, role, mahasiswa_id) VALUES
('admin', '$2y$10$b0oCAkGdsoVQt8KUm0s8geDPcOiAVxEL7gmzVFLMsARpu4tGIUrQa', 'admin', NULL),
('budi',  '$2y$10$0rNX34i4ViTbdYGrgqwW0uumgrwMXvlKKSDgB5QTjtq.dhsuLEppO', 'mahasiswa', 1),
('siti',  '$2y$10$kabJCuanVD/a/ByBRVTuLu.cW6QryUZ1/y9V2.NgZA2HL9upo9rmi', 'mahasiswa', 2);

INSERT INTO tugas (mahasiswa_id, matakuliah_id, judul_tugas, deskripsi, deadline, prioritas, status) VALUES
(1, 1, 'Laporan Algoritma Penjadwalan CPU', 'Membuat laporan analisis algoritma Round Robin dan FCFS', '2026-07-05', 'Tinggi', 'Belum Selesai'),
(1, 2, 'ERD Sistem Akademik', 'Merancang ERD untuk sistem akademik kampus', '2026-07-10', 'Sedang', 'Belum Selesai'),
(2, 3, 'Konfigurasi Routing Statis', 'Praktikum konfigurasi router dengan static routing', '2026-07-02', 'Tinggi', 'Selesai'),
(2, 1, 'Implementasi Sinkronisasi Proses', 'Tugas membuat program semaphore sederhana', '2026-07-15', 'Rendah', 'Belum Selesai');
