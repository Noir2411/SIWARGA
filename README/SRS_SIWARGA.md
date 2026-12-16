# SOFTWARE REQUIREMENTS SPECIFICATION (SRS)

## SIWARGA — SISTEM INFORMASI WARGA RT

**Versi:** 1.0  
**Status:** Draft  
**Tanggal:** 30 September 2026  
**Dokumen Acuan:** Product Requirements Document (PRD) SIWARGA, 13 September 2026

---

# 1. PENDAHULUAN

## 1.1 Tujuan Dokumen

Dokumen Software Requirements Specification (SRS) ini mendeskripsikan kebutuhan perangkat lunak untuk sistem **SIWARGA (Sistem Informasi Warga RT)**.

Dokumen ini digunakan sebagai acuan dalam proses:

1. Analisis dan perancangan sistem.
2. Pengembangan perangkat lunak.
3. Perancangan database.
4. Perancangan antarmuka pengguna.
5. Pengujian sistem.
6. Implementasi dan penerimaan sistem oleh pengguna.

SRS ini diturunkan dari kebutuhan yang terdapat pada PRD SIWARGA.

---

## 1.2 Tujuan Sistem

SIWARGA merupakan sistem informasi berbasis web responsif yang bertujuan untuk mendigitalisasi proses administrasi RT sehingga informasi dan aktivitas warga dapat dikelola secara lebih terstruktur, transparan, terdokumentasi, dan mudah diakses.

Sistem memiliki tujuan utama:

1. Mempermudah pengelolaan dan pemantauan iuran warga.
2. Mendukung pencatatan dan pemantauan kesehatan warga secara berkala.
3. Membantu pengelolaan jadwal pembuangan dan pengangkutan sampah.
4. Menyediakan kanal resmi untuk pengaduan warga.
5. Menyediakan media pengumuman resmi dari pengurus RT.
6. Menyediakan manajemen pengguna dan data dasar warga.
7. Menyediakan sistem notifikasi kepada pengguna.

---

# 2. LATAR BELAKANG

Pengelolaan administrasi RT pada kondisi awal masih dapat dilakukan menggunakan catatan manual, kertas, maupun grup komunikasi seperti WhatsApp.

Kondisi tersebut menimbulkan beberapa permasalahan, antara lain:

- Data iuran warga sulit dipantau dan berpotensi salah pencatatan.
- Data kesehatan warga tidak terdokumentasi secara terstruktur.
- Jadwal pembuangan atau pengangkutan sampah dapat terlewat.
- Komplain warga sulit ditelusuri karena bercampur dengan percakapan lainnya.
- Tidak terdapat status tindak lanjut yang jelas terhadap pengaduan.

SIWARGA dikembangkan untuk menyediakan satu sistem terintegrasi bagi warga dan pengurus RT.

---

# 3. RUANG LINGKUP SISTEM

## 3.1 Ruang Lingkup

Sistem SIWARGA mencakup:

1. Manajemen data warga.
2. Manajemen pengguna dan role.
3. Iuran warga.
4. Cek kesehatan.
5. Pengelolaan pembuangan/pengangkutan sampah.
6. Pengaduan warga.
7. Pengumuman RT.
8. Notifikasi.
9. Pelaporan dan rekapitulasi.

---

## 3.2 Di Luar Ruang Lingkup

Versi pertama sistem tidak mencakup:

1. Integrasi pembayaran online/payment gateway.
2. Aplikasi mobile native.
3. Integrasi langsung dengan sistem Puskesmas atau Kelurahan.

Untuk integrasi Puskesmas/Kelurahan, sistem hanya menyediakan fasilitas export laporan.

---

# 4. DESKRIPSI UMUM SISTEM

## 4.1 Jenis Sistem

SIWARGA merupakan aplikasi **berbasis web responsif** yang dapat digunakan melalui browser pada perangkat desktop maupun perangkat mobile.

Sistem menggunakan konsep **Role-Based Access Control (RBAC)** sehingga setiap pengguna memperoleh hak akses berdasarkan role yang dimilikinya.

---

## 4.2 Aktor Sistem

SIWARGA memiliki tiga role utama:

| No  | Aktor                 | Deskripsi                                                                                                         |
| --- | --------------------- | ----------------------------------------------------------------------------------------------------------------- |
| 1   | Super User / Ketua RT | Mengelola sistem dan memiliki akses penuh                                                                         |
| 2   | Admin                 | Mengelola iuran dan pembayaran warga, Mengelola data pemeriksaan kesehatan, Mengelola jadwal dan checklist sampah |
| 3   | Warga                 | Mengakses informasi dan layanan yang berkaitan dengan dirinya                                                     |

---

# 5. KEBUTUHAN FUNGSIONAL

## 5.1 Modul Autentikasi dan Manajemen Pengguna

### FR-001 — Login Pengguna

**Deskripsi:**  
Sistem harus menyediakan mekanisme autentikasi agar pengguna dapat masuk ke dalam sistem berdasarkan akun yang terdaftar.

**Aktor:**  
Semua pengguna.

**Input:**

- Username/email.
- Password.

**Proses:**

1. Pengguna memasukkan kredensial.
2. Sistem melakukan validasi.
3. Sistem memeriksa role pengguna.
4. Sistem mengarahkan pengguna ke halaman sesuai hak akses.

**Output:**

- Pengguna berhasil masuk ke sistem.
- Dashboard sesuai role pengguna.

---

### FR-002 — Manajemen Data Pengguna

**Deskripsi:**  
Super Admin dapat mengelola akun pengguna.

**Aktor:**  
Super Admin / Ketua RT.

**Fungsi:**

- Menambah pengguna.
- Mengubah data pengguna.
- Mengatur role.
- Mengaktifkan/nonaktifkan akun.

---

### FR-003 — Manajemen Data Warga

Sistem harus menyediakan pengelolaan data dasar warga yang sekurang-kurangnya mencakup:

- Nama.
- Nomor KK.
- Alamat/blok.

Data tersebut menjadi dasar bagi pengelolaan fitur lain seperti iuran, kesehatan, dan sampah.

---

# 6. MODUL IURAN WARGA

## 6.1 FR-101 — Pembuatan Tagihan

**Aktor:** Admin.

Sistem harus dapat membuat tagihan iuran bulanan berdasarkan KK.

Nominal tagihan dapat berbeda berdasarkan kategori warga/KK.

**Input:**

- Periode iuran.
- Nomor KK.
- Kategori.
- Nominal.

**Output:**

- Tagihan tersimpan.
- Tagihan dapat dilihat oleh warga yang bersangkutan.

---

## 6.2 FR-102 — Notifikasi Tagihan

Sistem harus mengirimkan notifikasi kepada warga mengenai:

- Tagihan baru.
- Jatuh tempo.
- Pengingat pembayaran.

---

## 6.3 FR-103 — Upload Bukti Pembayaran

Warga dapat mengunggah bukti pembayaran berupa file/gambar bukti transfer.

Data pembayaran minimal terdiri dari:

- Warga/KK.
- Periode.
- Nominal.
- Bukti pembayaran.
- Status verifikasi.

---

## 6.4 FR-104 — Verifikasi Pembayaran

Bendahara dapat:

- Melihat bukti pembayaran.
- Menyetujui pembayaran.
- Menolak pembayaran.

Status pembayaran harus diperbarui setelah proses verifikasi.

---

## 6.5 FR-105 — Rekap Iuran

Sistem harus menyediakan rekap bulanan yang meliputi:

- Jumlah warga/KK lunas.
- Jumlah warga/KK belum lunas.
- Total kas masuk.
- Total kas keluar.

---

## 6.6 FR-106 — Laporan Kas

Laporan kas dapat dilihat oleh seluruh warga dalam mode **read-only**.

Laporan dapat diunduh dalam format:

- PDF.
- Excel.

### Acceptance Criteria

1. Tagihan otomatis tersedia pada akun warga setiap awal bulan.
2. Status pembayaran diperbarui maksimal 1 × 24 jam setelah diverifikasi bendahara.
3. Rekap kas dapat diunduh dalam format PDF/Excel.

---

# 7. MODUL CEK KESEHATAN

## 7.1 FR-201 — Input Pemeriksaan Kesehatan

**Aktor:** Kader Kesehatan.

Sistem harus dapat mencatat data pemeriksaan kesehatan warga.

Data pemeriksaan meliputi:

- Gula darah.
- Tekanan darah sistolik.
- Tekanan darah diastolik.
- Tinggi badan.
- Berat badan.
- Tanggal/sesi pemeriksaan.

---

## 7.2 FR-202 — Perhitungan IMT/BMI

Sistem harus menghitung Indeks Massa Tubuh (IMT/BMI) secara otomatis berdasarkan:

- Tinggi badan.
- Berat badan.

Perhitungan dilakukan setelah data tinggi dan berat badan dimasukkan.

---

## 7.3 FR-203 — Alert Kondisi di Luar Rentang

Sistem harus memberikan alert visual apabila hasil pemeriksaan berada di luar rentang normal.

Rentang normal harus dapat dikonfigurasi sesuai kebutuhan sistem.

---

## 7.4 FR-204 — Riwayat Kesehatan

Sistem harus menyimpan riwayat pemeriksaan kesehatan setiap warga.

Warga dapat melihat riwayat kesehatan miliknya sendiri.

---

## 7.5 FR-205 — Grafik Tren Kesehatan

Sistem harus menampilkan data riwayat kesehatan dalam bentuk grafik tren sehingga perubahan data dari waktu ke waktu dapat dipantau.

---

## 7.6 FR-206 — Pembatasan Akses Data Kesehatan

Data kesehatan hanya dapat diakses oleh:

1. Warga yang bersangkutan.
2. Keluarga apabila diizinkan.
3. Kader kesehatan yang memiliki hak akses.

Warga lain tidak diperbolehkan mengakses data kesehatan tersebut.

---

## 7.7 FR-207 — Export Data Kesehatan

Kader kesehatan dapat melakukan export data kesehatan dalam bentuk rekap agregat/anonim sesuai kebutuhan pelaporan kepada Puskesmas/Kelurahan.

### Acceptance Criteria

1. Data kesehatan yang baru dimasukkan langsung muncul pada riwayat warga.
2. Alert muncul otomatis berdasarkan rentang yang dikonfigurasi.
3. Hak akses data kesehatan diterapkan sesuai role.

---

# 8. MODUL PEMBUANGAN SAMPAH

## 8.1 FR-301 — Pengaturan Jadwal

Petugas kebersihan dapat mengatur jadwal pengangkutan sampah berdasarkan:

- Hari.
- Jam.
- Rute.
- Blok.

---

## 8.2 FR-302 — Reminder Pengangkutan

Sistem harus mengirimkan reminder kepada warga sebelum jadwal pengangkutan.

Reminder dapat diberikan:

- H-1.
- Pada pagi hari sesuai jadwal.

---

## 8.3 FR-303 — Checklist Pengambilan Sampah

Petugas kebersihan dapat melakukan checklist terhadap rumah yang telah diambil sampahnya.

Status checklist dapat dilihat oleh admin.

---

## 8.4 FR-304 — Laporan Sampah Belum Diambil

Warga dapat membuat laporan apabila sampah di rumahnya belum/tidak diambil.

---

## 8.5 FR-305 — Tindak Lanjut Laporan

Admin dapat melihat dan menindaklanjuti laporan sampah.

---

## 8.6 FR-306 — Rekap Sampah

Sistem dapat menghasilkan rekap bulanan berupa:

- Kepatuhan jadwal.
- Jumlah rumah yang telah dilayani.
- Jumlah komplain.

### Acceptance Criteria

1. Reminder terkirim sesuai jadwal.
2. Checklist rumah dapat dilihat secara real-time oleh admin.
3. Laporan memiliki status:
   - Baru.
   - Diproses.
   - Selesai.

---

# 9. MODUL PENGADUAN WARGA

## 9.1 FR-401 — Membuat Pengaduan

Warga dapat membuat pengaduan mengenai permasalahan lingkungan.

Kategori pengaduan:

1. Infrastruktur.
2. Keamanan.
3. Kebersihan.
4. Lainnya.

Pengaduan dapat dilengkapi:

- Deskripsi.
- Foto/lampiran.

---

## 9.2 FR-402 — Status Pengaduan

Setiap pengaduan harus memiliki status:

**Baru → Diproses → Selesai**

Status dapat dipantau oleh warga yang membuat pengaduan.

---

## 9.3 FR-403 — Notifikasi Pengaduan

Warga menerima notifikasi ketika terjadi perubahan status pengaduan.

---

## 9.4 FR-404 — Pengelolaan Pengaduan

Pengurus RT dapat:

- Melihat pengaduan.
- Memproses pengaduan.
- Mengubah status.
- Menyelesaikan pengaduan.

---

## 9.5 FR-405 — Arsip Pengaduan

Sistem harus menyimpan seluruh pengaduan sehingga dapat dicari dan dilihat kembali.

Pengaduan dapat difilter berdasarkan:

- Kategori.
- Tanggal.

### Acceptance Criteria

1. Pengaduan baru langsung masuk kepada pengurus terkait.
2. Notifikasi diberikan kepada pengurus.
3. Warga dapat melihat status pengaduannya.
4. Riwayat pengaduan dapat difilter berdasarkan kategori/tanggal.

---

# 10. MODUL PENGUMUMAN RT

## 10.1 FR-501 — Membuat Pengumuman

Super Admin/Ketua RT dapat membuat pengumuman resmi.

Data pengumuman minimal:

- Judul.
- Isi pengumuman.
- Tanggal.
- Status publikasi.

---

## 10.2 FR-502 — Publikasi Pengumuman

Pengurus RT dapat mempublikasikan pengumuman kepada seluruh warga.

---

## 10.3 FR-503 — Notifikasi Pengumuman

Sistem harus mengirimkan notifikasi kepada warga ketika terdapat pengumuman baru.

---

## 10.4 FR-504 — Arsip Pengumuman

Sistem harus menyimpan pengumuman yang telah dipublikasikan sehingga dapat dicari dan dilihat kembali.

---

# 11. MODUL NOTIFIKASI

## 11.1 FR-601 — Notifikasi Sistem

Sistem menyediakan notifikasi untuk kejadian penting.

Jenis notifikasi antara lain:

| No  | Kejadian                   | Penerima         |
| --- | -------------------------- | ---------------- |
| 1   | Tagihan baru               | Warga            |
| 2   | Pengingat jatuh tempo      | Warga            |
| 3   | Verifikasi pembayaran      | Warga            |
| 4   | Jadwal sampah              | Warga            |
| 5   | Pengaduan baru             | Pengurus terkait |
| 6   | Perubahan status pengaduan | Warga            |
| 7   | Pengumuman baru            | Seluruh warga    |

---

# 12. HAK AKSES SISTEM

## 12.1 Matriks Hak Akses

| Modul       | Super Admin | Bendahara | Kader Kesehatan | Petugas Kebersihan | Warga                |
| ----------- | ----------- | --------- | --------------- | ------------------ | -------------------- |
| Iuran       | View        | Full      | Tidak           | Tidak              | Data sendiri         |
| Kesehatan   | View        | Tidak     | Full            | Tidak              | Data sendiri         |
| Sampah      | View        | Tidak     | Tidak           | Full               | View + Lapor         |
| Pengaduan   | Full        | Tidak     | Tidak           | Tidak              | Buat + lihat sendiri |
| Pengumuman  | Full        | Tidak     | Tidak           | Tidak              | Lihat                |
| Kelola User | Full        | Tidak     | Tidak           | Tidak              | Tidak                |

---

# 13. KEBUTUHAN NON-FUNGSIONAL

## 13.1 NFR-001 — Keamanan

Sistem harus menerapkan pembatasan akses berdasarkan role.

Pengguna hanya dapat mengakses fungsi dan data sesuai hak aksesnya.

Khusus data kesehatan, sistem harus menerapkan perlindungan tambahan karena data tersebut bersifat sensitif.

---

## 13.2 NFR-002 — Privasi Data

Data kesehatan tidak boleh dapat dilihat oleh warga lain yang tidak memiliki hak akses.

Sebelum data kesehatan dicatat atau dibagikan, harus terdapat mekanisme persetujuan/consent sesuai kebijakan yang ditetapkan.

---

## 13.3 NFR-003 — Responsif

Sistem berbasis web harus dapat digunakan pada:

- Desktop.
- Laptop.
- Tablet.
- Smartphone.

---

## 13.4 NFR-004 — Kemudahan Penggunaan

Antarmuka sistem harus mudah digunakan oleh berbagai kelompok warga, termasuk warga yang kurang terbiasa menggunakan teknologi digital.

Untuk warga yang mengalami kesulitan menggunakan sistem, proses input dapat dibantu oleh kader/petugas.

---

## 13.5 NFR-005 — Ketersediaan Data

Data yang telah dimasukkan ke sistem harus tersimpan dan dapat diakses kembali sesuai hak akses pengguna.

---

## 13.6 NFR-006 — Audit dan Pelacakan

Data transaksi dan perubahan status harus dapat ditelusuri agar aktivitas sistem dapat dipantau oleh pihak yang memiliki hak akses.

---

## 13.7 NFR-007 — Export Data

Sistem harus mendukung export data tertentu untuk kebutuhan pelaporan.

Format yang secara eksplisit ditetapkan:

- PDF.
- Excel.

Untuk data kesehatan, export digunakan dalam bentuk rekap agregat/anonim sesuai kebutuhan pelaporan.

---

# 14. KEBUTUHAN DATA

## 14.1 Data Pengguna

Data pengguna sekurang-kurangnya terdiri dari:

- ID pengguna.
- Nama.
- Akun login.
- Password terenkripsi.
- Role.
- Status akun.

---

## 14.2 Data Warga

Data dasar warga:

- ID warga.
- Nama.
- Nomor KK.
- Alamat.
- Blok.
- Relasi dengan akun pengguna.

---

## 14.3 Data Iuran

Data iuran terdiri dari:

- ID tagihan.
- KK.
- Periode.
- Kategori.
- Nominal.
- Status pembayaran.
- Bukti pembayaran.
- Tanggal pembayaran.
- Status verifikasi.
- Verifikator.

---

## 14.4 Data Kesehatan

Data pemeriksaan terdiri dari:

- ID pemeriksaan.
- ID warga.
- Tanggal pemeriksaan.
- Gula darah.
- Tekanan sistolik.
- Tekanan diastolik.
- Tinggi badan.
- Berat badan.
- IMT/BMI.
- Status alert.
- Kader pemeriksa.

---

## 14.5 Data Sampah

Data pengangkutan terdiri dari:

- ID jadwal.
- Hari.
- Jam.
- Rute.
- Blok.
- Rumah/warga.
- Status pengambilan.
- Petugas.

---

## 14.6 Data Pengaduan

Data pengaduan terdiri dari:

- ID pengaduan.
- Pelapor.
- Kategori.
- Deskripsi.
- Foto/lampiran.
- Tanggal laporan.
- Status.
- Petugas/pengurus yang menangani.
- Riwayat perubahan status.

---

## 14.7 Data Pengumuman

Data pengumuman terdiri dari:

- ID pengumuman.
- Judul.
- Isi.
- Pembuat.
- Tanggal dibuat.
- Tanggal publikasi.
- Status publikasi.

---

# 15. USE CASE SISTEM

## 15.1 Daftar Use Case

| ID     | Use Case                        | Aktor             |
| ------ | ------------------------------- | ----------------- |
| UC-001 | Login                           | Semua pengguna    |
| UC-002 | Kelola pengguna                 | Super Admin       |
| UC-003 | Kelola data warga               | Super Admin       |
| UC-004 | Membuat tagihan                 | Bendahara         |
| UC-005 | Melihat tagihan                 | Warga             |
| UC-006 | Upload bukti pembayaran         | Warga             |
| UC-007 | Verifikasi pembayaran           | Bendahara         |
| UC-008 | Melihat rekap kas               | Super Admin/Warga |
| UC-009 | Input pemeriksaan kesehatan     | Kader             |
| UC-010 | Melihat riwayat kesehatan       | Warga             |
| UC-011 | Melihat grafik kesehatan        | Warga/Kader       |
| UC-012 | Export data kesehatan           | Kader             |
| UC-013 | Mengatur jadwal sampah          | Petugas           |
| UC-014 | Checklist pengambilan sampah    | Petugas           |
| UC-015 | Melaporkan sampah belum diambil | Warga             |
| UC-016 | Membuat pengaduan               | Warga             |
| UC-017 | Memproses pengaduan             | Super Admin       |
| UC-018 | Melihat status pengaduan        | Warga             |
| UC-019 | Membuat pengumuman              | Super Admin       |
| UC-020 | Melihat pengumuman              | Warga             |
| UC-021 | Menerima notifikasi             | Semua pengguna    |

---

# 16. ALUR PROSES UTAMA

## 16.1 Alur Iuran Warga

```text
Bendahara
    ↓
Membuat Tagihan
    ↓
Sistem Menyimpan Tagihan
    ↓
Warga Menerima Notifikasi
    ↓
Warga Melakukan Pembayaran
    ↓
Upload Bukti Pembayaran
    ↓
Bendahara Memeriksa
    ↓
 ┌───────────────┐
 │               │
Disetujui      Ditolak
 │               │
 ↓               ↓
Lunas       Perlu Pembayaran Ulang
```

---

## 16.2 Alur Cek Kesehatan

```text
Kader Kesehatan
       ↓
Pilih Warga
       ↓
Input Data Pemeriksaan
       ↓
Sistem Menghitung IMT
       ↓
Sistem Memeriksa Rentang Normal
       ↓
 ┌───────────────────┐
 │                   │
Normal          Di luar normal
 │                   │
 ↓                   ↓
Simpan            Alert
       ↓
Riwayat Kesehatan
       ↓
Grafik Tren
```

---

## 16.3 Alur Pengangkutan Sampah

```text
Petugas
   ↓
Mengatur Jadwal
   ↓
Sistem Mengirim Reminder
   ↓
Petugas Melakukan Pengangkutan
   ↓
Checklist Rumah
   ↓
Selesai
```

Jika sampah belum diambil:

```text
Warga
  ↓
Membuat Laporan
  ↓
Laporan "Baru"
  ↓
Petugas/Admin Memproses
  ↓
"Diproses"
  ↓
Masalah Ditangani
  ↓
"Selesai"
```

---

## 16.4 Alur Pengaduan

```text
Warga
  ↓
Membuat Pengaduan
  ↓
Sistem Memberikan Status "Baru"
  ↓
Pengurus Menerima Notifikasi
  ↓
Pengurus Memproses
  ↓
Status "Diproses"
  ↓
Masalah Selesai
  ↓
Status "Selesai"
  ↓
Warga Menerima Notifikasi
```

---

# 17. ATURAN BISNIS

## BR-001 — Role Pengguna

Setiap akun pengguna harus memiliki role yang menentukan hak aksesnya.

---

## BR-002 — Iuran

Setiap tagihan iuran memiliki periode pembayaran dan status pembayaran.

Status pembayaran sekurang-kurangnya:

- Belum Lunas.
- Menunggu Verifikasi.
- Lunas.
- Ditolak.

---

## BR-003 — Pengaduan

Status pengaduan harus mengikuti alur:

**Baru → Diproses → Selesai**

---

## BR-004 — Laporan Sampah

Laporan sampah harus memiliki status:

**Baru → Diproses → Selesai**

---

## BR-005 — Data Kesehatan

Data kesehatan hanya boleh diakses oleh pihak yang memiliki hak akses.

---

## BR-006 — Pengumuman

Pengumuman hanya dapat dipublikasikan oleh Super Admin/Ketua RT.

---

## BR-007 — Rekap Kas

Warga dapat melihat laporan kas dalam mode read-only.

---

# 18. KEBUTUHAN ANTARMUKA

## 18.1 Halaman Login

Halaman login minimal menyediakan:

- Username/email.
- Password.
- Tombol Login.

---

## 18.2 Dashboard

Dashboard menampilkan informasi sesuai role pengguna.

### Dashboard Super Admin

Dapat menampilkan:

- Ringkasan warga.
- Ringkasan iuran.
- Ringkasan kesehatan.
- Ringkasan sampah.
- Pengaduan.
- Pengumuman.

### Dashboard Bendahara

Menampilkan:

- Total tagihan.
- Total lunas.
- Total belum lunas.
- Bukti pembayaran yang menunggu verifikasi.
- Rekap kas.

### Dashboard Kader

Menampilkan:

- Jumlah pemeriksaan.
- Data warga yang diperiksa.
- Alert kesehatan.
- Grafik/rekap kesehatan.

### Dashboard Petugas Kebersihan

Menampilkan:

- Jadwal hari ini.
- Rute/blok.
- Checklist rumah.
- Laporan sampah.

### Dashboard Warga

Menampilkan:

- Status iuran.
- Jadwal sampah.
- Riwayat kesehatan.
- Pengaduan.
- Pengumuman.

---

# 19. KEBUTUHAN KEAMANAN DAN PRIVASI

Karena sistem menyimpan data warga dan data kesehatan, keamanan menjadi bagian penting dalam sistem.

Sistem harus menerapkan:

1. Autentikasi pengguna.
2. Otorisasi berdasarkan role.
3. Pembatasan akses data.
4. Perlindungan password.
5. Perlindungan data kesehatan.
6. Consent untuk pencatatan/pembagian data kesehatan.
7. Enkripsi untuk data sensitif sesuai kebutuhan implementasi.
8. Validasi file yang diunggah.
9. Pembatasan akses terhadap dokumen/lampiran.
10. Pencatatan aktivitas penting sistem.

---

# 20. PENANGANAN RISIKO

| Risiko                                    | Persyaratan/Mitigasi Sistem                               |
| ----------------------------------------- | --------------------------------------------------------- |
| Warga lansia kesulitan menggunakan sistem | Menyediakan opsi input manual melalui kader/petugas       |
| Data kesehatan bocor                      | Role-based access, enkripsi dan consent                   |
| Rendahnya adaptasi warga                  | Sosialisasi dan pendampingan                              |
| Ketergantungan pada satu admin            | Mendukung lebih dari satu akun admin dengan role terpisah |

---

# 21. KEBUTUHAN PELAPORAN

Sistem harus menyediakan laporan berdasarkan modul.

## 21.1 Laporan Iuran

Meliputi:

- Rekap pembayaran.
- Lunas/belum lunas.
- Kas masuk.
- Kas keluar.

Format:

- PDF.
- Excel.

---

## 21.2 Laporan Kesehatan

Meliputi:

- Rekap pemeriksaan.
- Rekap agregat.
- Data anonim sesuai kebutuhan pelaporan.

---

## 21.3 Laporan Sampah

Meliputi:

- Rekap pengangkutan.
- Kepatuhan jadwal.
- Jumlah komplain.

---

## 21.4 Laporan Pengaduan

Meliputi:

- Jumlah pengaduan.
- Kategori.
- Status.
- Periode/tanggal.

---

# 22. ACCEPTANCE REQUIREMENTS

Sistem dianggap memenuhi kebutuhan utama apabila:

### Iuran

- Tagihan muncul pada awal bulan.
- Warga dapat melihat status tagihan.
- Warga dapat mengupload bukti pembayaran.
- Bendahara dapat melakukan verifikasi.
- Rekap kas dapat dibuat dan diunduh.

### Kesehatan

- Kader dapat mencatat pemeriksaan.
- IMT dihitung otomatis.
- Alert dapat muncul berdasarkan konfigurasi.
- Riwayat kesehatan tersimpan.
- Grafik tren tersedia.
- Data hanya dapat diakses sesuai hak akses.

### Sampah

- Jadwal dapat dibuat.
- Reminder dapat dikirim.
- Petugas dapat melakukan checklist.
- Warga dapat melaporkan sampah yang belum diambil.
- Status laporan dapat dipantau.

### Pengaduan

- Warga dapat membuat pengaduan.
- Pengaduan dapat dilengkapi foto.
- Status dapat berubah dari Baru → Diproses → Selesai.
- Warga menerima notifikasi perubahan status.

### Pengumuman

- Ketua RT dapat membuat pengumuman.
- Pengumuman dapat dipublikasikan.
- Warga menerima notifikasi.
- Pengumuman dapat dicari kembali.

---

# 23. BATASAN SISTEM

Berdasarkan PRD, terdapat batasan berikut:

1. Sistem versi pertama berbasis web responsif.
2. Tidak terdapat payment gateway.
3. Tidak terdapat aplikasi mobile native.
4. Tidak ada integrasi langsung dengan sistem Puskesmas/Kelurahan.
5. Export laporan menjadi mekanisme pertukaran data dengan pihak eksternal.
6. Notifikasi dapat menggunakan in-app dan/atau WhatsApp/push sesuai implementasi yang dipilih.

---

# 24. MILESTONE IMPLEMENTASI

| Fase   | Modul                              | Estimasi   |
| ------ | ---------------------------------- | ---------- |
| Fase 1 | Manajemen data warga + Iuran Warga | 3–4 minggu |
| Fase 2 | Pengaduan + Pengumuman             | 2–3 minggu |
| Fase 3 | Pembuangan Sampah                  | 2–3 minggu |
| Fase 4 | Cek Kesehatan + kebijakan privasi  | 3–4 minggu |
| Fase 5 | UAT, sosialisasi, peluncuran       | 2 minggu   |

Estimasi tersebut bersifat indikatif sesuai PRD.

---

# 25. TRACEABILITY MATRIX

Traceability Matrix digunakan untuk memastikan setiap kebutuhan pada PRD memiliki representasi kebutuhan sistem.

| PRD    | SRS        | Modul                |
| ------ | ---------- | -------------------- |
| FR-1.1 | FR-101     | Iuran                |
| FR-1.2 | FR-102     | Iuran/Notifikasi     |
| FR-1.3 | FR-103     | Iuran                |
| FR-1.4 | FR-104     | Iuran                |
| FR-1.5 | FR-105     | Iuran                |
| FR-1.6 | FR-106     | Iuran                |
| FR-2.1 | FR-201     | Kesehatan            |
| FR-2.2 | FR-202     | Kesehatan            |
| FR-2.3 | FR-203     | Kesehatan            |
| FR-2.4 | FR-204/205 | Kesehatan            |
| FR-2.5 | FR-206     | Keamanan             |
| FR-2.6 | FR-207     | Kesehatan            |
| FR-3.1 | FR-301     | Sampah               |
| FR-3.2 | FR-302     | Sampah               |
| FR-3.3 | FR-303     | Sampah               |
| FR-3.4 | FR-304     | Sampah               |
| FR-3.5 | FR-305     | Sampah               |
| FR-3.6 | FR-306     | Sampah               |
| FR-4.1 | FR-401     | Pengaduan            |
| FR-4.2 | FR-402     | Pengaduan            |
| FR-4.3 | FR-403     | Pengaduan            |
| FR-4.4 | FR-404/501 | Pengaduan/Pengumuman |
| FR-4.5 | FR-503     | Pengumuman           |
| FR-4.6 | FR-405/504 | Arsip                |

---

# 26. KESIMPULAN

SRS ini mendefinisikan kebutuhan perangkat lunak SIWARGA sebagai sistem informasi warga RT berbasis web responsif.

Sistem terdiri dari lima kelompok pengguna utama:

1. Super Admin/Ketua RT.
2. Bendahara.
3. Kader Kesehatan.
4. Petugas Kebersihan.
5. Warga.

Fungsi utama sistem meliputi:

- Manajemen data warga.
- Iuran warga.
- Cek kesehatan.
- Pembuangan/pengangkutan sampah.
- Pengaduan warga.
- Pengumuman RT.
- Notifikasi.
- Pelaporan.

Pembagian hak akses diterapkan untuk menjaga keamanan dan privasi data, terutama data kesehatan warga. Sistem juga menyediakan mekanisme dokumentasi dan pelacakan status sehingga proses administrasi RT dapat dilakukan secara lebih terstruktur dan terdokumentasi.

Dokumen SRS ini dapat digunakan sebagai dasar untuk tahap berikutnya, yaitu **perancangan Use Case Diagram, Activity Diagram, ERD/database, rancangan UI/UX, dan implementasi sistem SIWARGA**.
