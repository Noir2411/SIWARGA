# SIWARGA

Sistem Informasi Warga RT. Aplikasi web responsif untuk mendigitalisasi administrasi RT, mulai dari iuran warga, pencatatan pemeriksaan kesehatan, hingga pengaduan warga, dibangun dengan PHP dan MySQL/MariaDB.

## Ringkasan Fitur

| Modul | Status | Keterangan |
|---|---|---|
| Autentikasi dan registrasi | Berjalan | Login dengan username. Warga mendaftar dengan mencocokkan nomor KK dan nama. |
| Manajemen pengguna dan data warga | Berjalan | Super Admin mengelola akun, data warga, dan relasi KK. |
| Iuran warga | Berjalan | Pembuatan tagihan, upload bukti pembayaran, verifikasi, dan rekap kas. |
| Cek kesehatan | Berjalan | Pencatatan tekanan darah, gula darah, tinggi dan berat badan, IMT otomatis, status alert, dan consent. |
| Riwayat kesehatan keluarga | Berjalan | Warga melihat hasil pemeriksaan anggota KK yang sama. |
| Pengaduan warga | Dalam pengembangan | Warga membuat pengaduan, memantau status (Baru → Diproses → Selesai). |
| Notifikasi | Berjalan | Notifikasi tagihan, verifikasi pembayaran, dan perubahan status pengaduan. |
| Pembuangan sampah | Dalam pengembangan | Jadwal pengangkutan, checklist, dan laporan sampah belum diambil. |
| Pengumuman RT | Dalam pengembangan | Pengumuman resmi dari Super Admin kepada warga. |

### Peran Pengguna

| Peran | Hak utama |
|---|---|
| Super Admin (Ketua RT) | Mengelola pengguna, data warga, dan pengaduan. Melihat modul sesuai hak akses. |
| Admin | Mengelola iuran dan verifikasi pembayaran, mencatat pemeriksaan kesehatan. |
| Warga | Melihat tagihan dan riwayat pembayaran, mengajukan pengaduan, melihat hasil kesehatan anggota KK yang sama. |

### Catatan Privasi Data Kesehatan

- Warga hanya dapat melihat hasil pemeriksaan anggota yang memiliki nomor KK yang sama dengan akunnya.
- Hasil pemeriksaan adalah hasil pengukuran dan alert sistem, **bukan diagnosis medis**.
- Pada versi saat ini, akun Warga yang sah dalam satu KK dapat melihat hasil kesehatan anggota KK lainnya.

## Teknologi

- PHP 8.0 atau lebih baru (PDO untuk koneksi database)
- MySQL atau MariaDB
- HTML, CSS, dan JavaScript
- XAMPP untuk lingkungan lokal di Windows

## Instalasi Lokal

### 1. Unduh project

```bash
git clone https://github.com/Noir2411/siwarga.git
```

Atau unduh ZIP dari GitHub, lalu ekstrak.

### 2. Pindahkan ke folder web server

Salin folder project ke `C:\xampp\htdocs\siwarga\`.

### 3. Jalankan Apache dan MySQL

Buka **XAMPP Control Panel**, lalu klik **Start** pada **Apache** dan **MySQL**.

### 4. Buat database

Buka http://localhost/phpmyadmin, lalu buat database baru:
- Nama: `siwarga`
- Collation: `utf8mb4_general_ci`

### 5. Impor struktur tabel

Di phpMyAdmin, pilih database `siwarga`, buka tab **Import**, pilih file `DB/schema.sql`, lalu klik **Go**.

Atau lewat terminal:
```bash
mysql -u root siwarga < DB/schema.sql
```

> `schema.sql` hanya berisi struktur tabel tanpa data. Akun pertama dibuat lewat halaman registrasi, atau ditambahkan langsung ke database.

### 6. Buat file konfigurasi

Konfigurasi database tidak disertakan di repository:

1. Salin `CONFIG/config.example.php` menjadi `CONFIG/config.php`.
2. Sesuaikan nilainya:

```php
$host   = 'localhost';
$dbname = 'siwarga';
$dbuser = 'root';
$dbpass = '';   // isi password MySQL kamu, kosongkan jika default XAMPP
```

### 7. Buka aplikasi

```
http://localhost/siwarga/PAGES/login.php
```

Untuk membuat akun baru, buka `PAGES/register.php`.

## Konfigurasi

| Pengaturan | Lokasi | Keterangan |
|---|---|---|
| `APP_DEBUG` | `CONFIG/config.php` | `true` saat pengembangan, `false` saat dipakai sungguhan |
| Zona waktu | `CONFIG/config.php` | Default `Asia/Jakarta` |

## Struktur Folder

```
SIWARGA/
├── ASSETS/    # CSS dan JavaScript
├── CONFIG/    # Konfigurasi database dan autentikasi
├── DB/        # Struktur database (schema.sql)
├── PAGES/     # Halaman aplikasi: ADMIN, SUPER ADMIN, USER, login, register
└── README/    # Dokumen SRS, PRD, dan workflow
```

## Dokumen Perancangan

Dokumen kebutuhan sistem ada di folder `README/`:
- `SRS_SIWARGA_v1.2.md`: Software Requirements Specification versi terbaru.
- `prd.md`: Product Requirements Document.
- `workflow.md`: Alur kerja sistem.

## Catatan Keamanan

- File `CONFIG/config.php` dan file `.sql` yang berisi data asli tidak disertakan di repository.
- Konfigurasi default XAMPP memakai user `root` tanpa password. Ini hanya cocok untuk komputer lokal.
- Sebelum dipakai di server, buat user database khusus, set `APP_DEBUG` ke `false`, dan pastikan koneksi menggunakan HTTPS.
