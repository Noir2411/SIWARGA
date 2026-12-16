# SOFTWARE REQUIREMENTS SPECIFICATION (SRS)

## SIWARGA — Sistem Informasi Warga RT

|                   |                                                                |
| ----------------- | -------------------------------------------------------------- |
| **Versi**         | 1.2                                                            |
| **Status**        | Draft                                                          |
| **Tanggal**       | 30 September 2026                                              |
| **Dokumen Acuan** | Product Requirements Document (PRD) SIWARGA, 13 September 2026 |

### Riwayat Revisi

| Versi | Tanggal     | Perubahan                                                                                                                                                                                                                                                |
| ----- | ----------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1.0   | 15 Sep 2026 | Draft awal berdasarkan PRD.                                                                                                                                                                                                                              |
| 1.1   | 30 Sep 2026 | Peran disatukan menjadi 3 role (Super Admin, Admin, Warga). Ditambahkan registrasi warga. Login menggunakan username. Modul Cek Kesehatan ditambah SPK skrining kesehatan (FR-208 s.d. FR-213). Struktur dokumen dirapikan. |
| 1.2   | 30 Sep 2026 | Menyesuaikan SRS dengan implementasi aktual Modul Cek Kesehatan: SPK dihapus dari alur implementasi, pemeriksaan menggunakan data ukur langsung, IMT otomatis, status alert, halaman hasil, riwayat kesehatan keluarga berbasis KK, pembatasan akses berdasarkan `kk_id`, consent, dan catatan pemeriksaan. Memperbarui use case, alur proses, kebutuhan data, keamanan, acceptance requirements, milestone, traceability, dan kesimpulan. |

---

# 1. PENDAHULUAN

## 1.1 Tujuan Dokumen

Dokumen ini mendeskripsikan kebutuhan perangkat lunak sistem **SIWARGA (Sistem Informasi Warga RT)** dan digunakan sebagai acuan untuk:

1. Analisis dan perancangan sistem.
2. Pengembangan perangkat lunak.
3. Perancangan database.
4. Perancangan antarmuka pengguna.
5. Pengujian sistem.
6. Implementasi dan penerimaan sistem oleh pengguna.

SRS ini diturunkan dari kebutuhan pada PRD SIWARGA dan disesuaikan dengan implementasi aktual yang sedang dikembangkan. Perubahan implementasi yang berbeda dari rancangan awal dicatat pada versi revisi ini.

## 1.2 Latar Belakang

Administrasi RT pada kondisi awal umumnya dilakukan dengan catatan manual, kertas, atau grup WhatsApp. Kondisi ini menimbulkan masalah berikut:

- Data iuran warga sulit dipantau dan rawan salah catat.
- Data kesehatan warga tidak terdokumentasi secara terstruktur, dan penilaian kondisi warga tidak memiliki standar yang seragam.
- Jadwal pembuangan atau pengangkutan sampah dapat terlewat.
- Komplain warga sulit ditelusuri karena bercampur dengan percakapan lain.
- Tidak ada status tindak lanjut yang jelas atas pengaduan.

SIWARGA dikembangkan sebagai satu sistem terintegrasi bagi warga dan pengurus RT.

## 1.3 Tujuan Sistem

SIWARGA adalah sistem informasi berbasis web responsif yang mendigitalisasi administrasi RT agar informasi dan aktivitas warga lebih terstruktur, transparan, terdokumentasi, dan mudah diakses. Tujuan utamanya:

1. Mempermudah pengelolaan dan pemantauan iuran warga.
2. Mendukung pencatatan dan pemantauan hasil pemeriksaan kesehatan warga secara terstruktur, termasuk riwayat pemeriksaan keluarga berdasarkan KK.
3. Membantu pengelolaan jadwal pembuangan dan pengangkutan sampah.
4. Menyediakan kanal resmi pengaduan warga.
5. Menyediakan media pengumuman resmi pengurus RT.
6. Menyediakan manajemen pengguna dan data dasar warga.
7. Menyediakan sistem notifikasi kepada pengguna.

## 1.4 Definisi dan Istilah

| Istilah | Penjelasan |
| --- | --- |
| RBAC | Role-Based Access Control, hak akses berdasarkan role pengguna. |
| KK | Kartu Keluarga. Digunakan sebagai batas hubungan keluarga dalam akses data kesehatan. |
| IMT/BMI | Indeks Massa Tubuh yang dihitung dari berat badan dan tinggi badan. |
| Pemeriksaan kesehatan | Proses pencatatan hasil pengukuran kesehatan warga oleh Admin. |
| Status alert | Status yang menunjukkan apakah hasil pemeriksaan berada di luar rentang yang digunakan sistem. |
| Consent | Persetujuan warga terkait pencatatan data pemeriksaan kesehatan. |
| Riwayat kesehatan keluarga | Daftar pemeriksaan kesehatan anggota yang memiliki `kk_id` yang sama. |
| Halaman hasil | Halaman yang menampilkan detail satu pemeriksaan kesehatan secara lengkap. |

# 2. RUANG LINGKUP SISTEM

## 2.1 Dalam Ruang Lingkup

1. Manajemen data warga.
2. Autentikasi, registrasi, dan manajemen pengguna.
3. Iuran warga.
4. Cek kesehatan dan penyimpanan hasil pemeriksaan.
5. Riwayat pemeriksaan kesehatan keluarga berdasarkan KK.
6. Pengelolaan pembuangan/pengangkutan sampah.
7. Pengaduan warga.
8. Pengumuman RT.
9. Notifikasi.
10. Pelaporan dan rekapitulasi.

## 2.2 Di Luar Ruang Lingkup (Versi 1)

1. Integrasi pembayaran online/payment gateway.
2. Aplikasi mobile native.
3. Integrasi langsung dengan sistem Puskesmas atau Kelurahan. Sistem hanya menyediakan export laporan jika fitur tersebut diimplementasikan.
4. Diagnosis medis, resep, atau saran pengobatan.
5. Sistem Pendukung Keputusan (SPK) dengan bank pertanyaan, pembobotan, skor, aturan override, atau klasifikasi hasil kesehatan otomatis.
6. Penetapan diagnosis berdasarkan hasil pemeriksaan.

# 3. DESKRIPSI UMUM SISTEM

## 3.1 Jenis Sistem

SIWARGA adalah aplikasi **web responsif** yang dapat digunakan pada browser desktop maupun mobile. Sistem menerapkan **RBAC** sehingga setiap pengguna mendapat hak akses sesuai rolenya.

## 3.2 Aktor Sistem

Sistem memiliki **tiga role**:

| No | Aktor | Deskripsi |
| --- | --- | --- |
| 1 | Super Admin (Ketua RT) | Mengelola sistem, pengguna, data warga, pengaduan, dan pengumuman. Dapat melihat modul sesuai matriks hak akses. |
| 2 | Admin | Mengelola iuran dan pembayaran, mencatat pemeriksaan kesehatan warga, serta mengelola jadwal dan checklist sampah. |
| 3 | Warga | Mengakses informasi dan layanan yang berkaitan dengan dirinya serta hasil kesehatan anggota KK yang sama sesuai aturan akses. |

Ketentuan akun:

- Akun Super Admin dan Admin dibuat oleh sistem/Super Admin sesuai mekanisme aplikasi.
- Akun Warga dibuat melalui registrasi mandiri (FR-004).

## 3.3 Asumsi dan Batasan Umum

1. Data warga minimal memuat nama dan relasi ke KK melalui `kk_id`; data KK memuat nomor KK dan informasi alamat/blok sesuai struktur database.
2. Setiap data warga dapat memiliki paling banyak satu akun Warga.
3. Satu KK dapat memiliki lebih dari satu anggota warga.
4. Akses hasil kesehatan Warga dibatasi pada anggota yang memiliki `kk_id` sama dengan akun Warga yang sedang login.
5. Implementasi Modul Cek Kesehatan saat ini tidak menggunakan SPK, bank pertanyaan, skor, atau aturan override.
6. Hasil pemeriksaan merupakan informasi hasil pengukuran dan alert sistem, bukan diagnosis medis.

---
# 4. KEBUTUHAN FUNGSIONAL

## 4.1 Modul Autentikasi dan Manajemen Pengguna

### FR-001 — Login Pengguna

**Aktor:** Semua pengguna.

**Input:** Username, password.

**Proses:**

1. Pengguna memasukkan kredensial.
2. Sistem memvalidasi kredensial dan status akun.
3. Sistem memeriksa role pengguna.
4. Sistem mengarahkan pengguna ke dashboard sesuai role.

**Output:** Pengguna masuk ke dashboard sesuai role. Jika gagal, sistem menampilkan pesan kesalahan tanpa menyebutkan bagian mana yang salah.

### FR-002 — Manajemen Data Pengguna

**Aktor:** Super Admin.

**Fungsi:**

- Menambah pengguna (Admin/Super Admin).
- Mengubah data pengguna.
- Mengatur role.
- Mengaktifkan/menonaktifkan akun.

### FR-003 — Manajemen Data Warga

**Aktor:** Super Admin.

Sistem menyediakan pengelolaan data dasar warga yang minimal mencakup:

- Nama.
- Nomor KK.
- Alamat/blok.

Satu KK dapat memiliki lebih dari satu anggota keluarga. Data ini menjadi dasar fitur iuran, kesehatan, dan sampah.

### FR-004 — Registrasi Warga (tambahan)

**Aktor:** Warga.

**Input:** Nomor KK, nama, username, password.

**Proses:**

1. Warga mengisi formulir registrasi.
2. Sistem mencocokkan Nomor KK dan nama dengan data warga yang sudah diinput Super Admin.
3. Jika cocok dan data tersebut belum memiliki akun, sistem membuat akun dengan role Warga dan menghubungkannya ke data warga tersebut.
4. Jika tidak cocok atau sudah terdaftar, sistem menolak dan menampilkan pesan yang sesuai.

**Aturan:** Satu data warga hanya dapat memiliki satu akun. Username harus unik.

---

## 4.2 Modul Iuran Warga

### FR-101 — Pembuatan Tagihan

**Aktor:** Admin.

Sistem membuat tagihan iuran bulanan berdasarkan KK. Nominal dapat berbeda menurut kategori KK.

**Input:** Periode iuran, Nomor KK, kategori, nominal.
**Output:** Tagihan tersimpan dan dapat dilihat oleh warga yang bersangkutan.

### FR-102 — Notifikasi Tagihan

Sistem mengirim notifikasi kepada warga untuk: tagihan baru, jatuh tempo, dan pengingat pembayaran.

### FR-103 — Upload Bukti Pembayaran

**Aktor:** Warga.

Warga mengunggah bukti pembayaran (file/gambar). Data pembayaran minimal: warga/KK, periode, nominal, bukti pembayaran, status verifikasi.

### FR-104 — Verifikasi Pembayaran

**Aktor:** Admin.

Admin dapat melihat bukti, menyetujui, atau menolak pembayaran. Status pembayaran diperbarui setelah verifikasi.

### FR-105 — Rekap Iuran

Rekap bulanan meliputi: jumlah KK lunas, jumlah KK belum lunas, total kas masuk, total kas keluar.

### FR-106 — Laporan Kas

Laporan kas dapat dilihat seluruh warga dalam mode **read-only** dan diunduh dalam format PDF dan Excel.

### Kriteria Penerimaan Modul Iuran

1. Tagihan otomatis tersedia pada akun warga setiap awal bulan.
2. Status pembayaran diperbarui maksimal 1 × 24 jam setelah diverifikasi Admin.
3. Rekap kas dapat diunduh dalam format PDF/Excel.

---

## 4.3 Modul Cek Kesehatan

Modul Cek Kesehatan digunakan untuk mencatat, menyimpan, menampilkan, dan memantau hasil pemeriksaan kesehatan warga. Implementasi saat ini **tidak menggunakan SPK** dan tidak menghasilkan diagnosis medis.

### 4.3.1 Pencatatan Pemeriksaan

#### FR-201 — Input Pemeriksaan Kesehatan

**Aktor:** Admin.

Admin dapat mencatat pemeriksaan warga dengan data:

- Warga yang diperiksa.
- Tanggal pemeriksaan.
- Gula darah.
- Jenis gula darah: puasa atau sewaktu.
- Tekanan sistolik.
- Tekanan diastolik.
- Tinggi badan (cm).
- Berat badan (kg).
- Consent pemeriksaan.
- Catatan pemeriksaan.

Sistem menyimpan pemeriksaan pada entitas `kesehatan_pemeriksaan` dan menghubungkannya dengan `warga_id`.

#### FR-202 — Perhitungan IMT/BMI

Sistem menghitung IMT secara otomatis dari tinggi dan berat badan.

`IMT = berat badan (kg) / (tinggi badan (m))²`

Nilai IMT disimpan bersama data pemeriksaan.

#### FR-203 — Penentuan Status Alert

Sistem mengevaluasi data pemeriksaan berdasarkan aturan rentang yang digunakan aplikasi dan menyimpan status pemeriksaan.

Status utama yang digunakan database adalah:

- `NORMAL`
- `DI_LUAR_RENTANG`

Jika ditemukan kondisi di luar rentang, sistem dapat menyimpan penjelasan pada `alert_detail`.

#### FR-204 — Riwayat Pemeriksaan Kesehatan

Sistem menyimpan riwayat pemeriksaan setiap warga.

Pada sisi Warga, halaman kesehatan menampilkan riwayat pemeriksaan seluruh anggota KK yang sama, bukan hanya akun Warga yang sedang login.

#### FR-205 — Halaman Detail Hasil Pemeriksaan

Sistem menyediakan halaman hasil pemeriksaan yang menampilkan:

- Nama warga yang diperiksa.
- Nomor KK dan informasi alamat/blok yang tersedia.
- Tanggal dan waktu pemeriksaan.
- Petugas pemeriksa.
- Gula darah dan jenis pengukuran.
- Tekanan sistolik dan diastolik.
- Tinggi badan.
- Berat badan.
- IMT.
- Status pemeriksaan.
- Detail alert jika ada.
- Catatan pemeriksaan jika ada.
- Informasi consent.

Halaman hasil dapat digunakan untuk melihat kembali hasil pemeriksaan dan menyediakan tampilan cetak.

#### FR-206 — Pembatasan Akses Data Kesehatan

Data kesehatan hanya dapat diakses oleh pihak yang memiliki hak akses.

Untuk Warga, sistem mengambil `kk_id` dari data warga yang sedang login dan hanya mengizinkan hasil pemeriksaan jika warga yang diperiksa memiliki `kk_id` yang sama.

Dengan demikian, perubahan parameter URL `id` tidak boleh memberikan akses ke hasil pemeriksaan dari KK lain.

Admin dapat melihat dan mencatat pemeriksaan sesuai kewenangannya. Super Admin mengikuti matriks hak akses sistem.

#### FR-207 — Riwayat Kesehatan Keluarga

Sistem menampilkan ringkasan kesehatan keluarga yang sekurang-kurangnya mencakup:

- Total pemeriksaan keluarga.
- Jumlah anggota keluarga yang sudah diperiksa.
- Jumlah pemeriksaan yang memerlukan perhatian.
- Tanggal pemeriksaan terakhir.
- Daftar anggota keluarga.
- Riwayat pemeriksaan masing-masing anggota keluarga.

### 4.3.2 Detail Status Parameter

#### FR-208 — Status Tekanan Darah

Sistem dapat menampilkan status parameter tekanan darah berdasarkan nilai sistolik dan diastolik untuk membantu pengguna memahami hasil pengukuran.

Status tampilan dapat berupa normal, waspada, atau bahaya/rendah sesuai aturan implementasi aplikasi. Status tampilan parameter tidak menggantikan diagnosis medis.

#### FR-209 — Status Gula Darah

Sistem membedakan jenis pemeriksaan gula darah antara puasa dan sewaktu. Status tampilan dihitung berdasarkan jenis pengukuran yang dipilih.

#### FR-210 — Status IMT

Sistem menampilkan kategori IMT dari nilai yang telah dihitung. Informasi ini bersifat informatif dan bukan diagnosis medis.

#### FR-211 — Consent Pemeriksaan

Sistem menyimpan:

- `consent_diberikan`
- `consent_at`

Data tersebut menjadi bagian dari rekam pemeriksaan dan dapat ditampilkan pada detail hasil.

#### FR-212 — Catatan Pemeriksaan

Admin dapat menyimpan catatan tambahan pada pemeriksaan. Catatan ditampilkan pada halaman hasil jika tersedia.

#### FR-213 — Pernyataan Informasi Kesehatan

Halaman hasil harus menjelaskan bahwa data yang ditampilkan merupakan hasil pengukuran dan alert sistem serta tidak menggantikan pemeriksaan atau diagnosis tenaga medis.

### Kriteria Penerimaan Modul Kesehatan

1. Admin dapat memilih warga dan menyimpan pemeriksaan kesehatan.
2. IMT dihitung otomatis dari tinggi dan berat badan.
3. Status alert tersimpan bersama pemeriksaan.
4. Detail alert dapat ditampilkan pada halaman hasil apabila tersedia.
5. Riwayat pemeriksaan tersimpan dan dapat ditampilkan kembali.
6. Warga dapat melihat pemeriksaan anggota KK yang sama.
7. Warga tidak dapat melihat pemeriksaan dari KK lain hanya dengan mengubah ID pada URL.
8. Halaman hasil menampilkan data pemeriksaan secara lengkap.
9. Consent dan waktu consent dapat disimpan.
10. Catatan pemeriksaan dapat disimpan dan ditampilkan.
11. Hasil pemeriksaan tidak dinyatakan sebagai diagnosis medis.
12. Tidak ada ketergantungan terhadap SPK, bank pertanyaan, skor, atau konfigurasi override.

## 4.4 Modul Pembuangan Sampah

### FR-301 — Pengaturan Jadwal

**Aktor:** Admin.

Jadwal pengangkutan diatur berdasarkan hari, jam, rute, dan blok.

### FR-302 — Reminder Pengangkutan

Sistem mengirim reminder kepada warga sebelum jadwal, yaitu pada H-1 dan pada pagi hari sesuai jadwal.

### FR-303 — Checklist Pengambilan Sampah

Admin dapat mencentang rumah yang telah diambil sampahnya. Status checklist dapat dilihat Super Admin.

### FR-304 — Laporan Sampah Belum Diambil

Warga dapat membuat laporan bila sampah di rumahnya belum/tidak diambil.

### FR-305 — Tindak Lanjut Laporan

Admin dapat melihat dan menindaklanjuti laporan sampah.

### FR-306 — Rekap Sampah

Rekap bulanan: kepatuhan jadwal, jumlah rumah yang dilayani, jumlah komplain.

### Kriteria Penerimaan Modul Sampah

1. Reminder terkirim sesuai jadwal.
2. Checklist rumah dapat dilihat secara real-time.
3. Laporan memiliki status: Baru → Diproses → Selesai.

---

## 4.5 Modul Pengaduan Warga

### FR-401 — Membuat Pengaduan

**Aktor:** Warga.

Kategori: Infrastruktur, Keamanan, Kebersihan, Lainnya. Pengaduan dapat dilengkapi deskripsi dan foto/lampiran.

### FR-402 — Status Pengaduan

Status: **Baru → Diproses → Selesai**. Warga dapat memantau status pengaduannya.

### FR-403 — Notifikasi Pengaduan

Warga menerima notifikasi saat status pengaduan berubah.

### FR-404 — Pengelolaan Pengaduan

**Aktor:** Super Admin.

Melihat pengaduan, memproses, mengubah status, dan menyelesaikan pengaduan.

### FR-405 — Arsip Pengaduan

Seluruh pengaduan tersimpan dan dapat dicari, difilter berdasarkan kategori dan tanggal.

### Kriteria Penerimaan Modul Pengaduan

1. Pengaduan baru langsung masuk ke Super Admin dan Super Admin menerima notifikasi.
2. Warga dapat melihat status pengaduannya.
3. Riwayat pengaduan dapat difilter berdasarkan kategori/tanggal.

---

## 4.6 Modul Pengumuman RT

### FR-501 — Membuat Pengumuman

**Aktor:** Super Admin.

Data minimal: judul, isi, tanggal, status publikasi.

### FR-502 — Publikasi Pengumuman

Super Admin mempublikasikan pengumuman kepada seluruh warga.

### FR-503 — Notifikasi Pengumuman

Sistem mengirim notifikasi kepada warga saat ada pengumuman baru.

### FR-504 — Arsip Pengumuman

Pengumuman yang telah dipublikasikan tersimpan dan dapat dicari kembali.

---

## 4.7 Modul Notifikasi

### FR-601 — Notifikasi Sistem

| No  | Kejadian                   | Penerima      |
| --- | -------------------------- | ------------- |
| 1   | Tagihan baru               | Warga         |
| 2   | Pengingat jatuh tempo      | Warga         |
| 3   | Verifikasi pembayaran      | Warga         |
| 4   | Jadwal sampah              | Warga         |
| 5   | Pengaduan baru             | Super Admin   |
| 6   | Perubahan status pengaduan | Warga         |
| 7   | Pengumuman baru            | Seluruh warga |

---

# 5. HAK AKSES SISTEM

## 5.1 Matriks Hak Akses

| Modul | Super Admin | Admin | Warga |
| --- | --- | --- | --- |
| Kelola pengguna | Full | Tidak | Tidak |
| Data warga | Full | View sesuai kewenangan | Data sendiri |
| Iuran | View | Full | Data sendiri + laporan kas read-only |
| Cek kesehatan - pemeriksaan | View | Full | View hasil anggota KK yang sama |
| Cek kesehatan - hasil | View sesuai hak akses | Full | Hanya `kk_id` yang sama |
| Cek kesehatan - riwayat keluarga | View sesuai hak akses | Full | KK sendiri |
| Sampah | View | Full | View + Lapor |
| Pengaduan | Full | Tidak | Buat + lihat sendiri |
| Pengumuman | Full | Lihat | Lihat |

**Aturan penting data kesehatan Warga:** akses tidak ditentukan hanya oleh ID pemeriksaan. Sistem wajib memeriksa hubungan `warga.kk_id` dengan `kk_id` Warga yang sedang login.

# 6. KEBUTUHAN NON-FUNGSIONAL

| ID | Kebutuhan | Deskripsi |
| --- | --- | --- |
| NFR-001 | Keamanan | Pembatasan akses berdasarkan role. Pengguna hanya dapat mengakses fungsi dan data sesuai hak aksesnya. |
| NFR-002 | Privasi data | Data kesehatan tidak boleh dilihat warga dari KK lain. Akses kesehatan Warga harus diverifikasi berdasarkan `kk_id`. Consent pemeriksaan disimpan. |
| NFR-003 | Responsif | Dapat digunakan pada desktop, laptop, tablet, dan smartphone. |
| NFR-004 | Kemudahan penggunaan | Antarmuka mudah digunakan. Form pemeriksaan dan halaman hasil harus jelas dan dapat digunakan pada perangkat mobile. |
| NFR-005 | Ketersediaan data | Data pemeriksaan yang telah disimpan dapat diakses kembali sesuai hak akses. |
| NFR-006 | Audit dan pelacakan | Data pemeriksaan mencatat waktu pemeriksaan dan petugas pemeriksa. Perubahan penting sistem harus dapat ditelusuri sesuai kemampuan implementasi. |
| NFR-007 | Export data | Sistem dapat dikembangkan untuk export laporan. Data kesehatan yang diekspor harus mengikuti pembatasan akses dan kebijakan privasi. |
| NFR-008 | Integritas akses | Manipulasi parameter URL tidak boleh melewati pemeriksaan `kk_id` pada akses Warga. |
| NFR-009 | Konsistensi hasil | Data masukan yang sama harus menghasilkan perhitungan IMT dan status tampilan parameter yang konsisten berdasarkan aturan implementasi yang sama. |

# 7. ATURAN BISNIS

| ID | Aturan |
| --- | --- |
| BR-001 | Setiap akun harus memiliki role yang menentukan hak aksesnya. |
| BR-002 | Status pembayaran iuran minimal: Belum Lunas, Menunggu Verifikasi, Lunas, Ditolak. |
| BR-003 | Status pengaduan mengikuti alur Baru → Diproses → Selesai. |
| BR-004 | Status laporan sampah mengikuti alur Baru → Diproses → Selesai. |
| BR-005 | Data kesehatan hanya boleh diakses pihak yang memiliki hak akses. |
| BR-006 | Pengumuman hanya dapat dipublikasikan oleh Super Admin. |
| BR-007 | Warga dapat melihat laporan kas dalam mode read-only. |
| BR-008 | Satu data warga hanya dapat memiliki satu akun. |
| BR-009 | Satu KK dapat memiliki lebih dari satu anggota warga. |
| BR-010 | Warga hanya dapat melihat hasil kesehatan anggota yang memiliki `kk_id` sama dengan akun Warga yang sedang login. |
| BR-011 | ID pemeriksaan dari URL tidak cukup untuk memberikan akses data kesehatan Warga; sistem wajib memvalidasi `kk_id`. |
| BR-012 | IMT dihitung otomatis dari tinggi dan berat badan yang dimasukkan pada pemeriksaan. |
| BR-013 | Status pemeriksaan utama menggunakan status alert yang disimpan pada pemeriksaan. |
| BR-014 | Consent pemeriksaan disimpan bersama data pemeriksaan. |
| BR-015 | Hasil pemeriksaan kesehatan bukan diagnosis medis. |
| BR-016 | Implementasi Modul Cek Kesehatan tidak menggunakan SPK, bank pertanyaan, pembobotan skor, atau aturan override. |

# 8. KEBUTUHAN DATA

## 8.1 Data Pengguna

ID pengguna, nama, username, password terenkripsi (hash), role, status akun.

## 8.2 Data Warga

ID warga, nama, nomor KK, alamat, blok, relasi dengan akun pengguna (satu warga satu akun).

## 8.3 Data Iuran

ID tagihan, KK, periode, kategori, nominal, status pembayaran, bukti pembayaran, tanggal pembayaran, status verifikasi, verifikator.

## 8.4 Data Kesehatan

Data utama disimpan pada entitas **`kesehatan_pemeriksaan`**.

| Atribut | Keterangan |
| --- | --- |
| `id` | ID pemeriksaan. |
| `warga_id` | Relasi ke warga yang diperiksa. |
| `tanggal_pemeriksaan` | Tanggal/waktu pemeriksaan. |
| `gula_darah` | Nilai gula darah. |
| `gula_darah_jenis` | Jenis pengukuran: puasa atau sewaktu. |
| `tekanan_sistolik` | Nilai tekanan sistolik. |
| `tekanan_diastolik` | Nilai tekanan diastolik. |
| `tinggi_badan_cm` | Tinggi badan dalam cm. |
| `berat_badan_kg` | Berat badan dalam kg. |
| `imt` | IMT hasil perhitungan otomatis. |
| `status_alert` | Status utama pemeriksaan. |
| `alert_detail` | Detail kondisi yang memicu alert jika tersedia. |
| `diperiksa_oleh` | Identitas petugas pemeriksa. |
| `consent_diberikan` | Status consent. |
| `consent_at` | Waktu consent diberikan. |
| `catatan` | Catatan pemeriksaan. |

Relasi akses keluarga menggunakan:

`kesehatan_pemeriksaan.warga_id → warga.id → warga.kk_id`

Tidak ada entitas/tabel SPK yang menjadi ketergantungan Modul Cek Kesehatan pada implementasi versi 1.2.

## 8.5 Data Sampah

ID jadwal, hari, jam, rute, blok, rumah/warga, status pengambilan, petugas (Admin).

## 8.6 Data Pengaduan

ID pengaduan, pelapor, kategori, deskripsi, foto/lampiran, tanggal laporan, status, penanganan, riwayat perubahan status.

## 8.7 Data Pengumuman

ID pengumuman, judul, isi, pembuat, tanggal dibuat, tanggal publikasi, status publikasi.

---

# 9. USE CASE SISTEM

| ID | Use Case | Aktor |
| --- | --- | --- |
| UC-001 | Login | Semua pengguna |
| UC-002 | Kelola pengguna | Super Admin |
| UC-003 | Kelola data warga | Super Admin |
| UC-004 | Membuat tagihan | Admin |
| UC-005 | Melihat tagihan | Warga |
| UC-006 | Upload bukti pembayaran | Warga |
| UC-007 | Verifikasi pembayaran | Admin |
| UC-008 | Melihat rekap kas | Super Admin, Admin, Warga |
| UC-009 | Input pemeriksaan kesehatan | Admin |
| UC-010 | Melihat riwayat kesehatan keluarga | Warga |
| UC-011 | Melihat hasil pemeriksaan kesehatan | Warga, Admin, Super Admin sesuai hak akses |
| UC-012 | Melihat statistik kesehatan keluarga | Warga |
| UC-013 | Export data kesehatan | Admin sesuai implementasi |
| UC-014 | Mengatur jadwal sampah | Admin |
| UC-015 | Checklist pengambilan sampah | Admin |
| UC-016 | Melaporkan sampah belum diambil | Warga |
| UC-017 | Membuat pengaduan | Warga |
| UC-018 | Memproses pengaduan | Super Admin |
| UC-019 | Melihat status pengaduan | Warga |
| UC-020 | Membuat pengumuman | Super Admin |
| UC-021 | Melihat pengumuman | Warga, Admin |
| UC-022 | Menerima notifikasi | Semua pengguna |
| UC-023 | Registrasi warga | Warga |

# 10. ALUR PROSES UTAMA

## 10.1 Alur Registrasi Warga

```text
Warga
  ↓
Isi No. KK, Nama, Username, Password
  ↓
Sistem mencocokkan dengan data warga
  ↓
 ┌──────────────────────┐
 │                      │
Cocok & belum terdaftar  Tidak cocok / sudah terdaftar
 │                      │
 ↓                      ↓
Akun Warga dibuat       Registrasi ditolak
```

## 10.2 Alur Iuran Warga

```text
Admin
  ↓
Membuat Tagihan
  ↓
Sistem Menyimpan Tagihan
  ↓
Warga Menerima Notifikasi
  ↓
Warga Membayar dan Upload Bukti
  ↓
Admin Memeriksa
  ↓
 ┌───────────────┐
 │               │
Disetujui      Ditolak
 │               │
 ↓               ↓
Lunas       Perlu Pembayaran Ulang
```

## 10.3 Alur Cek Kesehatan

```text
Admin
  ↓
Pilih Warga
  ↓
Input Tanggal Pemeriksaan
  ↓
Input Gula Darah + Jenis Pengukuran
  ↓
Input Tekanan Darah
  ↓
Input Tinggi Badan + Berat Badan
  ↓
Sistem Menghitung IMT
  ↓
Sistem Mengevaluasi Status Alert
  ↓
Admin Mengisi Consent + Catatan
  ↓
Sistem Menyimpan Pemeriksaan
  ↓
Redirect ke Halaman Hasil
  ↓
Hasil dapat dilihat kembali dari Riwayat
```

### Alur Akses Hasil oleh Warga

```text
Warga Login
  ↓
Sistem menemukan data warga berdasarkan user_id
  ↓
Ambil kk_id warga yang login
  ↓
Warga memilih hasil pemeriksaan
  ↓
Sistem mencari pemeriksaan berdasarkan ID + kk_id
  ↓
 ┌──────────────────────┐
 │                      │
KK sama              KK berbeda / tidak ditemukan
 │                      │
 ↓                      ↓
Tampilkan hasil       Tolak akses / kembali ke halaman kesehatan
```

Dengan alur tersebut, anggota dalam satu KK dapat melihat hasil pemeriksaan anggota KK lainnya, sedangkan hasil dari KK lain tidak dapat diakses.

## 10.4 Alur Pengangkutan Sampah

```text
Admin → Mengatur Jadwal → Sistem Mengirim Reminder
     → Pengangkutan → Checklist Rumah → Selesai
```

Jika sampah belum diambil:

```text
Warga → Membuat Laporan ("Baru") → Admin Memproses ("Diproses")
      → Masalah Ditangani → "Selesai"
```

## 10.5 Alur Pengaduan

```text
Warga → Membuat Pengaduan (status "Baru")
      → Super Admin Menerima Notifikasi
      → Super Admin Memproses ("Diproses")
      → Masalah Selesai ("Selesai")
      → Warga Menerima Notifikasi
```

---

# 11. KEBUTUHAN ANTARMUKA

## 11.1 Halaman Login

Username, password, dan tombol Login, serta tautan ke halaman registrasi.

## 11.2 Halaman Registrasi

Nomor KK, nama, username, password, konfirmasi password, dan tombol Daftar.

## 11.3 Dashboard

| Role | Isi Dashboard |
| --- | --- |
| Super Admin | Ringkasan warga, iuran, kesehatan, sampah; pengaduan; pengumuman. |
| Admin | Ringkasan tagihan, pembayaran, rekap kas, pemeriksaan kesehatan, warga yang diperiksa, alert kesehatan, jadwal sampah, checklist, dan laporan sampah. |
| Warga | Status iuran, jadwal sampah, ringkasan kesehatan keluarga, riwayat pemeriksaan dan hasil kesehatan anggota KK yang sama, pengaduan, dan pengumuman. |

## 11.4 Antarmuka Cek Kesehatan

1. **Formulir pemeriksaan:** pemilihan warga, tanggal pemeriksaan, gula darah, jenis gula darah, tekanan darah, tinggi badan, berat badan, consent, dan catatan.
2. **Perhitungan IMT:** sistem menghitung IMT otomatis setelah tinggi dan berat badan tersedia.
3. **Riwayat kesehatan keluarga:** menampilkan anggota keluarga, total pemeriksaan, anggota yang sudah diperiksa, alert, dan riwayat pemeriksaan.
4. **Halaman hasil:** menampilkan identitas warga, tanggal pemeriksaan, petugas, parameter pemeriksaan, status, alert detail, catatan, consent, dan tombol kembali/cetak.
5. **Pembatasan akses:** halaman hasil Warga hanya dapat dibuka jika `kk_id` pemeriksaan sama dengan `kk_id` warga yang login.

---

# 12. KEBUTUHAN KEAMANAN DAN PRIVASI

Karena sistem menyimpan data warga dan data kesehatan, sistem harus menerapkan:

1. Autentikasi pengguna.
2. Otorisasi berdasarkan role.
3. Pembatasan akses data kesehatan berdasarkan hubungan Warga dengan KK.
4. Validasi `user_id` → `warga.id` → `warga.kk_id` sebelum menampilkan hasil kesehatan Warga.
5. Pemeriksaan `pemeriksaan_id` dan `kk_id` secara bersamaan pada query hasil kesehatan Warga.
6. Perlindungan password menggunakan hashing.
7. Consent untuk pencatatan pemeriksaan kesehatan.
8. Validasi input dan penggunaan prepared statement untuk mencegah SQL injection.
9. Perlindungan terhadap XSS dan CSRF pada form yang relevan.
10. Pembatasan akses terhadap dokumen/lampiran jika fitur tersebut digunakan.
11. Data kesehatan tidak boleh ditampilkan kepada warga dari KK lain.
12. Halaman hasil tidak boleh menganggap ID URL sebagai bukti kepemilikan data.
13. Sistem tidak boleh menyebut hasil pengukuran sebagai diagnosis medis.

# 13. PENANGANAN RISIKO

| Risiko | Persyaratan/Mitigasi |
| --- | --- |
| Warga lansia kesulitan menggunakan sistem | Input manual dapat dibantu Admin dan antarmuka dibuat responsif. |
| Data kesehatan bocor | RBAC, pembatasan berbasis `kk_id`, prepared statement, CSRF, dan validasi akses pada halaman hasil. |
| Warga mengubah ID pada URL untuk melihat data warga lain | Query hasil Warga harus memeriksa ID pemeriksaan sekaligus `kk_id` yang berasal dari akun login. |
| Data pemeriksaan salah input | Validasi tipe, rentang input, dan konfirmasi sebelum penyimpanan. |
| Hasil kesehatan dianggap sebagai diagnosis | Halaman hasil wajib menyatakan bahwa data merupakan hasil pengukuran/alert sistem dan bukan diagnosis medis. |
| Akses keluarga tidak sesuai kebijakan | Aturan akses harus menggunakan relasi `warga.kk_id` dan tidak boleh hanya berdasarkan nama atau ID pemeriksaan. |
| Ketergantungan pada satu Admin | Mendukung lebih dari satu akun Admin sesuai kebutuhan pengelola RT. |

# 14. KEBUTUHAN PELAPORAN

| Laporan | Isi | Format |
| --- | --- | --- |
| Iuran | Rekap pembayaran, lunas/belum lunas, kas masuk, kas keluar | PDF, Excel |
| Kesehatan | Rekap pemeriksaan, jumlah pemeriksaan, anggota yang diperiksa, dan status alert sesuai hak akses | PDF, Excel jika diimplementasikan |
| Sampah | Rekap pengangkutan, kepatuhan jadwal, jumlah komplain | PDF, Excel |
| Pengaduan | Jumlah, kategori, status, periode | PDF, Excel |

Data kesehatan yang diekspor harus mengikuti kebijakan privasi dan tidak boleh membuka data individual kepada pihak yang tidak berwenang.

# 15. ACCEPTANCE REQUIREMENTS

Sistem dianggap memenuhi kebutuhan utama apabila:

**Akun dan Data Warga**

- Super Admin dapat mengelola data warga dan pengguna.
- Warga dapat registrasi hanya sekali menggunakan data yang cocok.
- Login mengarahkan ke dashboard sesuai role.

**Iuran**

- Tagihan muncul pada awal bulan dan status dapat dilihat warga.
- Warga dapat mengupload bukti pembayaran dan Admin dapat memverifikasi.
- Rekap kas dapat dibuat dan diunduh.

**Kesehatan**

- Admin dapat memilih warga dan mencatat pemeriksaan kesehatan.
- IMT dihitung otomatis dari tinggi dan berat badan.
- Status alert tersimpan bersama pemeriksaan.
- Riwayat pemeriksaan dapat dilihat kembali.
- Halaman hasil menampilkan detail pemeriksaan secara lengkap.
- Warga dapat melihat hasil anggota KK yang sama.
- Warga tidak dapat melihat hasil pemeriksaan dari KK lain dengan mengganti parameter URL.
- Consent dan waktu consent dapat tersimpan.
- Catatan pemeriksaan dapat tersimpan.
- Hasil kesehatan tidak disebut sebagai diagnosis medis.
- Modul kesehatan tidak bergantung pada SPK atau bank pertanyaan.

**Sampah**

- Jadwal dapat dibuat, reminder dikirim, checklist dilakukan.
- Warga dapat melapor dan memantau status laporan.

**Pengaduan**

- Warga dapat membuat pengaduan dengan foto dan memantau statusnya (Baru → Diproses → Selesai).
- Warga menerima notifikasi perubahan status.

**Pengumuman**

- Super Admin dapat membuat dan mempublikasikan pengumuman.
- Warga menerima notifikasi dan pengumuman dapat dicari kembali.

# 16. BATASAN SISTEM

1. Versi pertama berbasis web responsif.
2. Tidak ada payment gateway.
3. Tidak ada aplikasi mobile native.
4. Tidak ada integrasi langsung dengan sistem Puskesmas/Kelurahan; export laporan menjadi mekanisme pertukaran data jika diperlukan.
5. Notifikasi dapat berupa in-app dan/atau WhatsApp/push sesuai implementasi yang dipilih.
6. Modul Cek Kesehatan versi 1.2 tidak menggunakan SPK berbasis skor, bank pertanyaan, atau aturan override.
7. Sistem hanya menyimpan dan menampilkan hasil pengukuran serta alert yang ditentukan oleh aplikasi.
8. Sistem tidak menggantikan diagnosis atau pemeriksaan tenaga medis.
9. Akses kesehatan Warga pada versi ini berbasis kesamaan `kk_id`; belum ada field khusus untuk menunjuk satu "perwakilan KK".
10. Dengan aturan akses saat ini, akun Warga yang sah dalam satu KK dapat melihat hasil kesehatan anggota KK lainnya.

# 17. MILESTONE IMPLEMENTASI

| Fase | Modul | Estimasi |
| --- | --- | --- |
| Fase 1 | Autentikasi, registrasi, manajemen pengguna, data warga + Iuran | 3–4 minggu |
| Fase 2 | Pengaduan + Pengumuman | 2–3 minggu |
| Fase 3 | Pembuangan Sampah | 2–3 minggu |
| Fase 4 | Cek Kesehatan + riwayat keluarga + keamanan/privasi data kesehatan | 4–5 minggu |
| Fase 5 | UAT, sosialisasi, peluncuran | 2 minggu |

Estimasi bersifat indikatif. Implementasi Modul Cek Kesehatan pada versi ini berfokus pada pencatatan pemeriksaan, perhitungan IMT, status alert, riwayat keluarga, halaman hasil, consent, dan pembatasan akses berbasis KK.

# 18. TRACEABILITY MATRIX

| PRD | SRS | Modul |
| --- | --- | --- |
| FR-1.1 | FR-101 | Iuran |
| FR-1.2 | FR-102 | Iuran/Notifikasi |
| FR-1.3 | FR-103 | Iuran |
| FR-1.4 | FR-104 | Iuran |
| FR-1.5 | FR-105 | Iuran |
| FR-1.6 | FR-106 | Iuran |
| FR-2.1 | FR-201 | Kesehatan |
| FR-2.2 | FR-202 | Kesehatan |
| FR-2.3 | FR-203 | Kesehatan |
| FR-2.4 | FR-204, FR-205, FR-207 | Kesehatan |
| FR-2.5 | FR-206 | Keamanan/Kesehatan |
| FR-2.6 | FR-207 | Kesehatan |
| FR-3.1 | FR-301 | Sampah |
| FR-3.2 | FR-302 | Sampah |
| FR-3.3 | FR-303 | Sampah |
| FR-3.4 | FR-304 | Sampah |
| FR-3.5 | FR-305 | Sampah |
| FR-3.6 | FR-306 | Sampah |
| FR-4.1 | FR-401 | Pengaduan |
| FR-4.2 | FR-402 | Pengaduan |
| FR-4.3 | FR-403 | Pengaduan |
| FR-4.4 | FR-404, FR-501 | Pengaduan/Pengumuman |
| FR-4.5 | FR-503 | Pengumuman |
| FR-4.6 | FR-405, FR-504 | Arsip |
| — (tambahan) | FR-004 | Registrasi warga |
| — (implementasi) | FR-205, FR-206, FR-207 | Halaman hasil dan akses kesehatan berbasis KK |

# 19. KESIMPULAN

SRS versi 1.2 mendefinisikan kebutuhan SIWARGA sebagai sistem informasi warga RT berbasis web responsif dengan tiga role pengguna: **Super Admin (Ketua RT), Admin, dan Warga**.

Fungsi utama sistem:

- Manajemen data warga, registrasi, dan pengguna.
- Iuran warga.
- Cek kesehatan dengan pencatatan pemeriksaan, perhitungan IMT, status alert, riwayat kesehatan, dan halaman hasil pemeriksaan.
- Akses hasil kesehatan keluarga berdasarkan hubungan `kk_id` dengan perlindungan terhadap akses lintas KK.
- Pembuangan/pengangkutan sampah.
- Pengaduan warga.
- Pengumuman RT.
- Notifikasi dan pelaporan.

Pada versi 1.2, rancangan SPK skrining kesehatan dari SRS versi 1.1 tidak lagi menjadi bagian dari implementasi Modul Cek Kesehatan. Sistem berhenti pada proses input dan penyimpanan data pemeriksaan, perhitungan IMT, penentuan status alert, serta penyajian hasil pemeriksaan.

Data kesehatan tetap diperlakukan sebagai data sensitif. Akses Warga terhadap hasil pemeriksaan anggota keluarga menggunakan batas `kk_id`, sehingga anggota dalam KK yang sama dapat melihat hasil kesehatan keluarga sesuai aturan sistem, sedangkan data dari KK lain tidak dapat diakses.

Dokumen ini menjadi dasar untuk pengembangan dan pengujian berikutnya, termasuk Use Case Diagram, Activity Diagram, ERD/database, UI/UX, pengujian keamanan akses data kesehatan, dan implementasi modul lainnya.
