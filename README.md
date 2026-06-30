# TaskMahasiswa

Aplikasi manajemen tugas kuliah berbasis PHP + MySQL, dengan dashboard sidebar, login multi-role (admin & mahasiswa), serta CRUD untuk Mahasiswa, Mata Kuliah, dan Tugas.

## Struktur Tabel Database
- **mahasiswa** — data diri mahasiswa (NIM, nama, email, jurusan)
- **users** — akun login, memiliki `role` (`admin` / `mahasiswa`), terhubung ke `mahasiswa`
- **matakuliah** — daftar mata kuliah (kode, nama, SKS, dosen)
- **tugas** — daftar tugas, terhubung ke `mahasiswa` dan `matakuliah`

## Fitur
- Login responsif (mobile & desktop) dengan CSRF protection + password hashing (bcrypt)
- Dashboard dengan sidebar (collapsible di mobile), statistik tugas, progress bar, grafik tugas per mata kuliah
- Role **admin**: kelola semua data (mahasiswa, mata kuliah, pengguna/role, semua tugas)
- Role **mahasiswa**: hanya bisa melihat & mengelola tugas miliknya sendiri
- Seluruh query database menggunakan **prepared statement** (anti SQL Injection)
- Output di-escape dengan `htmlspecialchars` (anti XSS)

## Menjalankan dengan Docker
```bash
docker-compose up -d --build
```
Akses di `http://localhost:8080`

## Akun Demo
| Username | Password   | Role       |
|----------|------------|------------|
| admin    | admin123   | admin      |
| budi     | budi123    | mahasiswa  |
| siti     | siti123    | mahasiswa  |

Database otomatis terisi (seed) saat container `db` pertama kali dibuat, melalui `database/init.sql`.
