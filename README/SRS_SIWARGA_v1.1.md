# SOFTWARE REQUIREMENTS SPECIFICATION (SRS)

## SIWARGA — Sistem Informasi Warga RT

|                   |                                                                |
| ----------------- | -------------------------------------------------------------- |
| **Versi**         | 1.1                                                            |
| **Status**        | Draft                                                          |
| **Tanggal**       | 30 September 2026                                              |
| **Dokumen Acuan** | Product Requirements Document (PRD) SIWARGA, 13 September 2026 |

### Riwayat Revisi

| Versi | Tanggal     | Perubahan                                                                                                                                                                                                                                                |
| ----- | ----------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1.0   | 15 Sep 2026 | Draft awal berdasarkan PRD.                                                                                                                                                                                                                              |
| 1.1   | 30 Sep 2026 | Peran disatukan menjadi 3 role (Super Admin, Admin, Warga). Ditambahkan registrasi warga. Login menggunakan username. Modul Cek Kesehatan ditambah Sistem Pendukung Keputusan (SPK) skrining kesehatan (FR-208 s.d. FR-213). Struktur dokumen dirapikan. |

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

SRS ini diturunkan dari kebutuhan pada PRD SIWARGA. Kebutuhan yang tidak berasal dari PRD (misalnya SPK skrining kesehatan) ditandai sebagai **tambahan**.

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
2. Mendukung pencatatan dan pemantauan kesehatan warga secara berkala, termasuk skrining awal berbasis SPK.
3. Membantu pengelolaan jadwal pembuangan dan pengangkutan sampah.
4. Menyediakan kanal resmi pengaduan warga.
5. Menyediakan media pengumuman resmi pengurus RT.
6. Menyediakan manajemen pengguna dan data dasar warga.
7. Menyediakan sistem notifikasi kepada pengguna.

## 1.4 Definisi dan Istilah

| Istilah         | Penjelasan                                                                                               |
| --------------- | -------------------------------------------------------------------------------------------------------- |
| RBAC            | Role-Based Access Control, hak akses berdasarkan role.                                                   |
| KK              | Kartu Keluarga.                                                                                          |
| IMT/BMI         | Indeks Massa Tubuh, dihitung dari tinggi dan berat badan.                                                |
| SPK             | Sistem Pendukung Keputusan. Pada SIWARGA digunakan untuk membantu kader menilai kondisi kesehatan warga. |
| Skrining        | Penilaian awal kondisi kesehatan. Bukan diagnosis medis.                                                 |
| Faskes 1        | Fasilitas kesehatan tingkat pertama (Puskesmas, klinik pratama, dokter praktik perorangan).              |
| Bank pertanyaan | Kumpulan pertanyaan skrining yang dikelola di dalam sistem.                                              |
| Override        | Aturan yang langsung menetapkan hasil "Perlu Tindak Lanjut" tanpa memperhatikan skor total.              |

---

# 2. RUANG LINGKUP SISTEM

## 2.1 Dalam Ruang Lingkup

1. Manajemen data warga.
2. Autentikasi, registrasi, dan manajemen pengguna.
3. Iuran warga.
4. Cek kesehatan, termasuk SPK skrining kesehatan.
5. Pengelolaan pembuangan/pengangkutan sampah.
6. Pengaduan warga.
7. Pengumuman RT.
8. Notifikasi.
9. Pelaporan dan rekapitulasi.

## 2.2 Di Luar Ruang Lingkup (Versi 1)

1. Integrasi pembayaran online/payment gateway.
2. Aplikasi mobile native.
3. Integrasi langsung dengan sistem Puskesmas atau Kelurahan. Sistem hanya menyediakan export laporan.
4. Diagnosis medis, resep, atau saran pengobatan. SPK hanya memberikan hasil skrining awal.

---

# 3. DESKRIPSI UMUM SISTEM

## 3.1 Jenis Sistem

SIWARGA adalah aplikasi **web responsif** yang dapat digunakan pada browser desktop maupun mobile. Sistem menerapkan **RBAC** sehingga setiap pengguna mendapat hak akses sesuai rolenya.

## 3.2 Aktor Sistem

Sistem memiliki **tiga role**:

| No  | Aktor                  | Deskripsi                                                                                                    |
| --- | ---------------------- | ------------------------------------------------------------------------------------------------------------ |
| 1   | Super Admin (Ketua RT) | Mengelola sistem, pengguna, data warga, pengaduan, dan pengumuman. Dapat melihat seluruh modul.              |
| 2   | Admin                  | Mengelola iuran dan pembayaran, pemeriksaan dan skrining kesehatan warga, serta jadwal dan checklist sampah. |
| 3   | Warga                  | Mengakses informasi dan layanan yang berkaitan dengan dirinya.                                               |

Ketentuan akun:

- Akun Super Admin dan Admin dibuat oleh sistem/Super Admin (akun awal preset).
- Akun Warga dibuat melalui registrasi mandiri (FR-004).

## 3.3 Asumsi dan Batasan Umum

1. Data warga (nama, No. KK, alamat/blok) diinput dan dikelola oleh Super Admin sebelum warga melakukan registrasi.
2. Warga yang kesulitan menggunakan sistem dapat dibantu oleh Admin dalam proses input.
3. SPK skrining kesehatan pada versi 1 ditujukan untuk **warga dewasa (usia 18 tahun ke atas)**. Pemeriksaan warga di bawah 18 tahun tetap dapat dicatat tanpa hasil SPK, atau menggunakan rentang khusus jika dikonfigurasi.
4. Nilai ambang, bobot, dan pertanyaan SPK pada dokumen ini adalah **nilai awal** yang wajib divalidasi tenaga kesehatan sebelum sistem dipakai secara nyata.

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

Modul ini terdiri dari dua bagian: **pencatatan pemeriksaan** (FR-201 s.d. FR-207) dan **SPK skrining kesehatan** (FR-208 s.d. FR-213, tambahan).

### 4.3.1 Pencatatan Pemeriksaan

#### FR-201 — Input Pemeriksaan Kesehatan

**Aktor:** Admin.

Data pemeriksaan:

- Tanggal/sesi pemeriksaan.
- Gula darah beserta jenis pengukuran (puasa atau sewaktu).
- Tekanan darah sistolik dan diastolik.
- Tinggi badan.
- Berat badan.

#### FR-202 — Perhitungan IMT/BMI

Sistem menghitung IMT otomatis dari tinggi dan berat badan setelah keduanya dimasukkan.

`IMT = berat badan (kg) / (tinggi badan (m))²`

#### FR-203 — Alert Kondisi di Luar Rentang

Sistem menampilkan alert visual bila hasil pemeriksaan berada di luar rentang normal. Rentang normal dapat dikonfigurasi (lihat FR-209).

#### FR-204 — Riwayat Kesehatan

Sistem menyimpan riwayat pemeriksaan setiap warga. Warga dapat melihat riwayat miliknya sendiri.

#### FR-205 — Grafik Tren Kesehatan

Sistem menampilkan riwayat dalam bentuk grafik tren agar perubahan data dari waktu ke waktu dapat dipantau.

#### FR-206 — Pembatasan Akses Data Kesehatan

Data kesehatan hanya dapat diakses oleh:

1. Warga yang bersangkutan.
2. Keluarga, apabila diizinkan.
3. Admin yang memiliki hak akses (bertugas sebagai kader kesehatan).

Super Admin dapat melihat data sesuai matriks hak akses. Warga lain tidak boleh mengakses data kesehatan tersebut.

#### FR-207 — Export Data Kesehatan

Admin dapat mengekspor data kesehatan dalam bentuk **rekap agregat/anonim** untuk kebutuhan pelaporan kepada Puskesmas/Kelurahan.

### 4.3.2 SPK Skrining Kesehatan (tambahan)

Saat memeriksa warga, Admin menjawab pertanyaan skrining yang disediakan sistem. Sistem menggabungkan jawaban tersebut dengan data ukur, lalu menghasilkan salah satu dari tiga hasil:

| Hasil                               | Arti                                                                                       |
| ----------------------------------- | ------------------------------------------------------------------------------------------ |
| **Sangat Sehat**                    | Seluruh data ukur normal dan tidak ada faktor risiko berarti.                              |
| **Sehat**                           | Kondisi umum baik, mungkin ada faktor risiko ringan yang perlu dijaga.                     |
| **Perlu Tindak Lanjut ke Faskes 1** | Ada kondisi yang perlu dievaluasi tenaga kesehatan di fasilitas kesehatan tingkat pertama. |

#### FR-208 — Bank Pertanyaan Skrining

**Aktor:** Admin.

Sistem menyediakan bank pertanyaan skrining yang dapat dikelola (tambah, ubah, aktif/nonaktif). Setiap pertanyaan memiliki:

- Teks pertanyaan.
- Kriteria/kategori (gejala, riwayat penyakit, gaya hidup).
- Pilihan jawaban beserta skor 0, 1, atau 2.
- Bobot kriteria.

Sistem menampilkan pertanyaan aktif secara otomatis pada formulir pemeriksaan.

#### FR-209 — Konfigurasi Aturan dan Rentang

**Aktor:** Admin.

Sistem menyediakan pengaturan yang dapat diubah tanpa mengubah kode program:

- Rentang skor untuk data ukur (tekanan darah, gula darah, IMT).
- Bobot setiap kriteria.
- Ambang persentase skor untuk penentuan hasil.
- Aturan override.

Setiap perubahan konfigurasi tercatat (siapa dan kapan).

#### FR-210 — Pengisian Skrining oleh Kader

**Aktor:** Admin.

1. Admin memilih warga.
2. Admin menginput data ukur (FR-201).
3. Admin menjawab seluruh pertanyaan skrining aktif.
4. Sistem memvalidasi bahwa seluruh pertanyaan wajib telah dijawab sebelum hasil dihitung.

#### FR-211 — Perhitungan Skor dan Penentuan Hasil

Sistem menghitung hasil dengan tahapan berikut.

**Langkah 1 — Skor per kriteria.** Setiap kriteria diberi skor:

| Skor | Arti                   |
| ---- | ---------------------- |
| 0    | Normal/aman            |
| 1    | Waspada                |
| 2    | Bahaya/berisiko tinggi |

**Langkah 2 — Skor total.**

`Skor% = Σ(bobot × skor kriteria) / Σ(bobot × 2) × 100`

**Langkah 3 — Cek override.** Jika salah satu aturan override terpenuhi, hasil langsung **Perlu Tindak Lanjut ke Faskes 1**.

**Langkah 4 — Tentukan hasil dari Skor%:**

| Kondisi                                                       | Hasil                           |
| ------------------------------------------------------------- | ------------------------------- |
| Skor% ≤ 15 **dan** seluruh kriteria data ukur bernilai skor 0 | Sangat Sehat                    |
| Skor% ≤ 40 (tidak memenuhi syarat Sangat Sehat)               | Sehat                           |
| Skor% > 40                                                    | Perlu Tindak Lanjut ke Faskes 1 |

**Kriteria dan nilai awal (wajib divalidasi tenaga kesehatan):**

| Kriteria                      | Bobot | Skor 0               | Skor 1                   | Skor 2                |
| ----------------------------- | ----- | -------------------- | ------------------------ | --------------------- |
| Tekanan darah                 | 3     | < 120 dan < 80 mmHg  | 120–139 atau 80–89 mmHg  | ≥ 140 atau ≥ 90 mmHg  |
| Gula darah puasa              | 3     | < 100 mg/dL          | 100–125 mg/dL            | ≥ 126 mg/dL           |
| Gula darah sewaktu            | 3     | < 140 mg/dL          | 140–199 mg/dL            | ≥ 200 mg/dL           |
| IMT                           | 2     | 18,5–24,9            | 17,0–18,4 atau 25,0–27,0 | < 17,0 atau > 27,0    |
| Gejala (pertanyaan)           | 3     | Tidak ada            | Ringan/sesekali          | Berat/berulang        |
| Riwayat penyakit (pertanyaan) | 2     | Tidak ada            | Ada, terkontrol          | Ada, tidak terkontrol |
| Gaya hidup (pertanyaan)       | 1     | Aktif, tidak merokok | Sebagian                 | Berisiko              |

Untuk gula darah, hanya satu jenis (puasa atau sewaktu) yang digunakan sesuai jenis pengukuran yang dipilih.

**Aturan override awal:**

1. Tekanan darah atau gula darah bernilai skor 2.
2. Jawaban nyeri dada atau sesak napas bernilai ya.
3. Gejala berat yang berulang.

**Contoh perhitungan:** Tekanan darah 125/82 (skor 1 × bobot 3 = 3), gula darah normal (0), IMT 26 (1 × 2 = 2), tanpa gejala (0), tanpa riwayat penyakit (0), gaya hidup sebagian (1 × 1 = 1). Total = 6. Maksimum = 2 × (3+3+2+3+2+1) = 28. Skor% = 6/28 × 100 ≈ 21,4%. Tidak ada override, sehingga hasilnya **Sehat**.

#### FR-212 — Penjelasan Hasil dan Rekomendasi

Halaman hasil menampilkan:

- Hasil skrining (Sangat Sehat / Sehat / Perlu Tindak Lanjut ke Faskes 1).
- Skor% dan rincian skor per kriteria.
- **Alasan hasil**, misalnya "Tekanan darah 160/100 mmHg termasuk kategori bahaya".
- Saran umum sesuai hasil (menjaga pola hidup, atau segera memeriksakan diri ke Faskes 1).
- Pernyataan: _"Hasil ini merupakan skrining awal dan tidak menggantikan pemeriksaan atau diagnosis tenaga medis."_

#### FR-213 — Penyimpanan Hasil dan Riwayat Skrining

Sistem menyimpan hasil skrining, jawaban, skor, dan versi konfigurasi yang digunakan, sehingga hasil lama tetap dapat ditelusuri meskipun konfigurasi berubah. Hasil muncul pada riwayat kesehatan warga (FR-204), ikut ditampilkan pada grafik tren (FR-205), dan tunduk pada pembatasan akses FR-206. Rekap agregat hasil skrining (jumlah per kategori) dapat diekspor secara anonim (FR-207).

### Kriteria Penerimaan Modul Kesehatan

1. Data pemeriksaan yang baru dimasukkan langsung muncul pada riwayat warga.
2. IMT dihitung otomatis.
3. Alert muncul otomatis berdasarkan rentang yang dikonfigurasi.
4. Pertanyaan skrining tampil otomatis dari bank pertanyaan aktif.
5. Sistem menghasilkan tepat satu dari tiga hasil skrining untuk setiap pemeriksaan.
6. Aturan override menghasilkan "Perlu Tindak Lanjut ke Faskes 1" walaupun skor total rendah.
7. Halaman hasil menampilkan alasan hasil dan pernyataan bahwa hasil bukan diagnosis.
8. Perubahan bobot/ambang oleh Admin berlaku untuk pemeriksaan berikutnya tanpa mengubah hasil lama.
9. Hak akses data kesehatan diterapkan sesuai role.

---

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

| Modul                                       | Super Admin | Admin | Warga                                  |
| ------------------------------------------- | ----------- | ----- | -------------------------------------- |
| Kelola pengguna                             | Full        | Tidak | Tidak                                  |
| Data warga                                  | Full        | View  | Data sendiri                           |
| Iuran                                       | View        | Full  | Data sendiri + laporan kas (read-only) |
| Cek kesehatan (pemeriksaan)                 | View        | Full  | Data sendiri                           |
| SPK skrining (isi, hasil)                   | View        | Full  | Hasil sendiri                          |
| SPK konfigurasi (pertanyaan, bobot, ambang) | View        | Full  | Tidak                                  |
| Sampah                                      | View        | Full  | View + Lapor                           |
| Pengaduan                                   | Full        | Tidak | Buat + lihat sendiri                   |
| Pengumuman                                  | Full        | Lihat | Lihat                                  |

Keterangan: akses keluarga terhadap data kesehatan mengikuti FR-206 (hanya jika diizinkan).

---

# 6. KEBUTUHAN NON-FUNGSIONAL

| ID      | Kebutuhan                   | Deskripsi                                                                                                                                                                             |
| ------- | --------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| NFR-001 | Keamanan                    | Pembatasan akses berdasarkan role. Pengguna hanya dapat mengakses fungsi dan data sesuai hak aksesnya. Data kesehatan mendapat perlindungan tambahan karena bersifat sensitif.        |
| NFR-002 | Privasi data                | Data kesehatan tidak boleh dilihat warga lain yang tidak berhak. Sebelum data kesehatan dicatat atau dibagikan harus ada mekanisme persetujuan (consent) sesuai kebijakan.            |
| NFR-003 | Responsif                   | Dapat digunakan pada desktop, laptop, tablet, dan smartphone.                                                                                                                         |
| NFR-004 | Kemudahan penggunaan        | Antarmuka mudah digunakan, termasuk oleh warga yang kurang terbiasa dengan teknologi. Input dapat dibantu Admin.                                                                      |
| NFR-005 | Ketersediaan data           | Data yang telah dimasukkan tersimpan dan dapat diakses kembali sesuai hak akses.                                                                                                      |
| NFR-006 | Audit dan pelacakan         | Transaksi dan perubahan status dapat ditelusuri oleh pihak berwenang, termasuk perubahan konfigurasi SPK.                                                                             |
| NFR-007 | Export data                 | Mendukung export PDF dan Excel. Untuk data kesehatan, export berbentuk rekap agregat/anonim.                                                                                          |
| NFR-008 | Keterjelasan SPK (tambahan) | Setiap hasil SPK harus dapat dijelaskan (alasan dan rincian skor ditampilkan) dan konsisten: data masukan yang sama dengan konfigurasi yang sama selalu menghasilkan hasil yang sama. |
| NFR-009 | Performa SPK (tambahan)     | Perhitungan hasil skrining ditampilkan maksimal 3 detik setelah data dikirim pada kondisi jaringan normal.                                                                            |

---

# 7. ATURAN BISNIS

| ID     | Aturan                                                                                     |
| ------ | ------------------------------------------------------------------------------------------ |
| BR-001 | Setiap akun harus memiliki role yang menentukan hak aksesnya.                              |
| BR-002 | Status pembayaran iuran minimal: Belum Lunas, Menunggu Verifikasi, Lunas, Ditolak.         |
| BR-003 | Status pengaduan mengikuti alur Baru → Diproses → Selesai.                                 |
| BR-004 | Status laporan sampah mengikuti alur Baru → Diproses → Selesai.                            |
| BR-005 | Data kesehatan hanya boleh diakses pihak yang memiliki hak akses.                          |
| BR-006 | Pengumuman hanya dapat dipublikasikan oleh Super Admin.                                    |
| BR-007 | Warga dapat melihat laporan kas dalam mode read-only.                                      |
| BR-008 | Satu data warga hanya dapat memiliki satu akun.                                            |
| BR-009 | Hasil SPK hanya terdiri dari: Sangat Sehat, Sehat, Perlu Tindak Lanjut ke Faskes 1.        |
| BR-010 | Aturan override selalu dievaluasi sebelum skor total dan mengalahkan skor total.           |
| BR-011 | Hasil "Sangat Sehat" hanya diberikan jika seluruh kriteria data ukur bernilai skor 0.      |
| BR-012 | Hasil SPK bersifat skrining awal, bukan diagnosis, dan wajib disertai pernyataan tersebut. |
| BR-013 | Perubahan konfigurasi SPK tidak mengubah hasil pemeriksaan yang sudah tersimpan.           |

---

# 8. KEBUTUHAN DATA

## 8.1 Data Pengguna

ID pengguna, nama, username, password terenkripsi (hash), role, status akun.

## 8.2 Data Warga

ID warga, nama, nomor KK, alamat, blok, relasi dengan akun pengguna (satu warga satu akun).

## 8.3 Data Iuran

ID tagihan, KK, periode, kategori, nominal, status pembayaran, bukti pembayaran, tanggal pembayaran, status verifikasi, verifikator.

## 8.4 Data Kesehatan

**Pemeriksaan:** ID pemeriksaan, ID warga, tanggal, gula darah, jenis gula darah (puasa/sewaktu), tekanan sistolik, tekanan diastolik, tinggi badan, berat badan, IMT, status alert, pemeriksa (Admin).

**SPK (tambahan):**

| Entitas             | Atribut utama                                                            |
| ------------------- | ------------------------------------------------------------------------ |
| Pertanyaan skrining | ID, teks, kriteria, bobot, status aktif                                  |
| Opsi jawaban        | ID, ID pertanyaan, label, skor (0/1/2)                                   |
| Aturan rentang      | ID, kriteria, batas minimum, batas maksimum, skor                        |
| Aturan override     | ID, kondisi, status aktif                                                |
| Pengaturan ambang   | Batas Sangat Sehat, batas Sehat, versi, tanggal berlaku                  |
| Jawaban skrining    | ID pemeriksaan, ID pertanyaan, ID opsi                                   |
| Hasil skrining      | ID pemeriksaan, skor total, persentase, hasil, alasan, versi konfigurasi |

## 8.5 Data Sampah

ID jadwal, hari, jam, rute, blok, rumah/warga, status pengambilan, petugas (Admin).

## 8.6 Data Pengaduan

ID pengaduan, pelapor, kategori, deskripsi, foto/lampiran, tanggal laporan, status, penanganan, riwayat perubahan status.

## 8.7 Data Pengumuman

ID pengumuman, judul, isi, pembuat, tanggal dibuat, tanggal publikasi, status publikasi.

---

# 9. USE CASE SISTEM

| ID     | Use Case                                   | Aktor                     |
| ------ | ------------------------------------------ | ------------------------- |
| UC-001 | Login                                      | Semua pengguna            |
| UC-002 | Kelola pengguna                            | Super Admin               |
| UC-003 | Kelola data warga                          | Super Admin               |
| UC-004 | Membuat tagihan                            | Admin                     |
| UC-005 | Melihat tagihan                            | Warga                     |
| UC-006 | Upload bukti pembayaran                    | Warga                     |
| UC-007 | Verifikasi pembayaran                      | Admin                     |
| UC-008 | Melihat rekap kas                          | Super Admin, Admin, Warga |
| UC-009 | Input pemeriksaan kesehatan                | Admin                     |
| UC-010 | Melihat riwayat kesehatan                  | Warga                     |
| UC-011 | Melihat grafik kesehatan                   | Warga, Admin              |
| UC-012 | Export data kesehatan                      | Admin                     |
| UC-013 | Mengatur jadwal sampah                     | Admin                     |
| UC-014 | Checklist pengambilan sampah               | Admin                     |
| UC-015 | Melaporkan sampah belum diambil            | Warga                     |
| UC-016 | Membuat pengaduan                          | Warga                     |
| UC-017 | Memproses pengaduan                        | Super Admin               |
| UC-018 | Melihat status pengaduan                   | Warga                     |
| UC-019 | Membuat pengumuman                         | Super Admin               |
| UC-020 | Melihat pengumuman                         | Warga, Admin              |
| UC-021 | Menerima notifikasi                        | Semua pengguna            |
| UC-022 | Registrasi warga                           | Warga                     |
| UC-023 | Kelola bank pertanyaan dan konfigurasi SPK | Admin                     |
| UC-024 | Menjalankan skrining kesehatan (SPK)       | Admin                     |
| UC-025 | Melihat hasil skrining kesehatan           | Warga, Admin              |

---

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

## 10.3 Alur Cek Kesehatan dengan SPK

```text
Admin (Kader)
     ↓
Pilih Warga
     ↓
Input Data Ukur (TD, Gula Darah, TB, BB)
     ↓
Sistem Menghitung IMT
     ↓
Sistem Menampilkan Pertanyaan Skrining
     ↓
Admin Menjawab Pertanyaan
     ↓
Sistem Menghitung Skor per Kriteria
     ↓
Cek Aturan Override
     ↓
 ┌─────────────────────────────┐
 │                             │
Override terpenuhi          Tidak ada override
 │                             ↓
 │                    Hitung Skor% dan Tentukan Hasil
 │                             ↓
 │                 ┌───────────┴───────────┐
 │                 │           │           │
 │            Sangat Sehat    Sehat    Skor% > 40
 ↓                 ↓           ↓           ↓
Perlu Tindak Lanjut ke Faskes 1 ← ─ ─ ─ ─ ─ ┘
     ↓                 ↓           ↓
     └──────── Tampilkan Hasil + Alasan ────────┘
                       ↓
              Simpan ke Riwayat Kesehatan
                       ↓
                 Grafik Tren
```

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

| Role        | Isi Dashboard                                                                                                                                                                                                                                                  |
| ----------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Super Admin | Ringkasan warga, iuran, kesehatan, sampah; pengaduan; pengumuman.                                                                                                                                                                                              |
| Admin       | Total tagihan, lunas, belum lunas, bukti menunggu verifikasi, rekap kas; jumlah pemeriksaan, warga yang diperiksa, alert dan hasil skrining "Perlu Tindak Lanjut", grafik/rekap kesehatan; jadwal sampah hari ini, rute/blok, checklist rumah, laporan sampah. |
| Warga       | Status iuran, jadwal sampah, riwayat kesehatan dan hasil skrining, pengaduan, pengumuman.                                                                                                                                                                      |

## 11.4 Antarmuka Skrining Kesehatan (tambahan)

1. **Formulir pemeriksaan:** data ukur dan pertanyaan skrining dalam satu alur bertahap, dengan indikator progres, cocok untuk penggunaan di ponsel.
2. **Halaman hasil:** label hasil berwarna (hijau untuk Sangat Sehat, kuning untuk Sehat, merah untuk Perlu Tindak Lanjut), skor, alasan, saran, dan pernyataan bukan diagnosis.
3. **Halaman konfigurasi (Admin):** daftar pertanyaan, bobot, rentang, ambang, dan aturan override.

---

# 12. KEBUTUHAN KEAMANAN DAN PRIVASI

Karena sistem menyimpan data warga dan data kesehatan, sistem harus menerapkan:

1. Autentikasi pengguna.
2. Otorisasi berdasarkan role.
3. Pembatasan akses data.
4. Perlindungan password (hashing).
5. Perlindungan data kesehatan, termasuk hasil skrining SPK.
6. Consent untuk pencatatan/pembagian data kesehatan.
7. Enkripsi data sensitif sesuai kebutuhan implementasi.
8. Validasi file yang diunggah.
9. Pembatasan akses terhadap dokumen/lampiran.
10. Pencatatan aktivitas penting, termasuk perubahan konfigurasi SPK.
11. Perlindungan terhadap serangan umum aplikasi web (misalnya SQL injection, XSS, CSRF).

---

# 13. PENANGANAN RISIKO

| Risiko                                                 | Persyaratan/Mitigasi                                                                                                                |
| ------------------------------------------------------ | ----------------------------------------------------------------------------------------------------------------------------------- |
| Warga lansia kesulitan menggunakan sistem              | Input manual dibantu Admin.                                                                                                         |
| Data kesehatan bocor                                   | RBAC, enkripsi, dan consent.                                                                                                        |
| Rendahnya adaptasi warga                               | Sosialisasi dan pendampingan.                                                                                                       |
| Ketergantungan pada satu admin                         | Mendukung lebih dari satu akun Admin.                                                                                               |
| Hasil SPK salah atau menyesatkan (tambahan)            | Ambang dan bobot divalidasi tenaga kesehatan, hasil dilengkapi alasan dan pernyataan bukan diagnosis, konfigurasi dapat diperbarui. |
| Warga menganggap SPK sebagai diagnosis (tambahan)      | Pernyataan wajib pada halaman hasil dan sosialisasi bahwa keputusan akhir ada pada tenaga medis.                                    |
| Hasil ke-"Sehat"-an memberi rasa aman palsu (tambahan) | Aturan override, syarat ketat "Sangat Sehat", dan saran untuk tetap memeriksakan diri bila ada keluhan.                             |

---

# 14. KEBUTUHAN PELAPORAN

| Laporan   | Isi                                                                                                                         | Format                      |
| --------- | --------------------------------------------------------------------------------------------------------------------------- | --------------------------- |
| Iuran     | Rekap pembayaran, lunas/belum lunas, kas masuk, kas keluar                                                                  | PDF, Excel                  |
| Kesehatan | Rekap pemeriksaan, rekap agregat, data anonim, jumlah warga per hasil skrining (Sangat Sehat / Sehat / Perlu Tindak Lanjut) | PDF, Excel (agregat/anonim) |
| Sampah    | Rekap pengangkutan, kepatuhan jadwal, jumlah komplain                                                                       | PDF, Excel                  |
| Pengaduan | Jumlah, kategori, status, periode                                                                                           | PDF, Excel                  |

---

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

- Admin dapat mencatat pemeriksaan dan IMT dihitung otomatis.
- Alert muncul berdasarkan konfigurasi.
- Riwayat dan grafik tren tersedia.
- Admin dapat menjawab pertanyaan skrining dan sistem menghasilkan hasil Sangat Sehat, Sehat, atau Perlu Tindak Lanjut ke Faskes 1 beserta alasannya.
- Aturan override berfungsi dan hasil lama tidak berubah saat konfigurasi diubah.
- Data hanya dapat diakses sesuai hak akses.

**Sampah**

- Jadwal dapat dibuat, reminder dikirim, checklist dilakukan.
- Warga dapat melapor dan memantau status laporan.

**Pengaduan**

- Warga dapat membuat pengaduan dengan foto dan memantau statusnya (Baru → Diproses → Selesai).
- Warga menerima notifikasi perubahan status.

**Pengumuman**

- Super Admin dapat membuat dan mempublikasikan pengumuman.
- Warga menerima notifikasi dan pengumuman dapat dicari kembali.

---

# 16. BATASAN SISTEM

1. Versi pertama berbasis web responsif.
2. Tidak ada payment gateway.
3. Tidak ada aplikasi mobile native.
4. Tidak ada integrasi langsung dengan sistem Puskesmas/Kelurahan; export laporan menjadi mekanisme pertukaran data.
5. Notifikasi dapat berupa in-app dan/atau WhatsApp/push sesuai implementasi yang dipilih.
6. SPK berbasis aturan dan skor (rule-based scoring), bukan model pembelajaran mesin, dan bukan alat diagnosis.
7. SPK versi 1 ditujukan untuk warga dewasa.

---

# 17. MILESTONE IMPLEMENTASI

| Fase   | Modul                                                           | Estimasi   |
| ------ | --------------------------------------------------------------- | ---------- |
| Fase 1 | Autentikasi, registrasi, manajemen pengguna, data warga + Iuran | 3–4 minggu |
| Fase 2 | Pengaduan + Pengumuman                                          | 2–3 minggu |
| Fase 3 | Pembuangan Sampah                                               | 2–3 minggu |
| Fase 4 | Cek Kesehatan + SPK skrining + kebijakan privasi                | 4–5 minggu |
| Fase 5 | UAT, sosialisasi, peluncuran                                    | 2 minggu   |

Estimasi bersifat indikatif. Fase 4 memasukkan waktu untuk validasi ambang dan pertanyaan SPK bersama tenaga kesehatan.

---

# 18. TRACEABILITY MATRIX

| PRD          | SRS                | Modul                  |
| ------------ | ------------------ | ---------------------- |
| FR-1.1       | FR-101             | Iuran                  |
| FR-1.2       | FR-102             | Iuran/Notifikasi       |
| FR-1.3       | FR-103             | Iuran                  |
| FR-1.4       | FR-104             | Iuran                  |
| FR-1.5       | FR-105             | Iuran                  |
| FR-1.6       | FR-106             | Iuran                  |
| FR-2.1       | FR-201             | Kesehatan              |
| FR-2.2       | FR-202             | Kesehatan              |
| FR-2.3       | FR-203             | Kesehatan              |
| FR-2.4       | FR-204, FR-205     | Kesehatan              |
| FR-2.5       | FR-206             | Keamanan               |
| FR-2.6       | FR-207             | Kesehatan              |
| FR-3.1       | FR-301             | Sampah                 |
| FR-3.2       | FR-302             | Sampah                 |
| FR-3.3       | FR-303             | Sampah                 |
| FR-3.4       | FR-304             | Sampah                 |
| FR-3.5       | FR-305             | Sampah                 |
| FR-3.6       | FR-306             | Sampah                 |
| FR-4.1       | FR-401             | Pengaduan              |
| FR-4.2       | FR-402             | Pengaduan              |
| FR-4.3       | FR-403             | Pengaduan              |
| FR-4.4       | FR-404, FR-501     | Pengaduan/Pengumuman   |
| FR-4.5       | FR-503             | Pengumuman             |
| FR-4.6       | FR-405, FR-504     | Arsip                  |
| — (tambahan) | FR-004             | Registrasi warga       |
| — (tambahan) | FR-208 s.d. FR-213 | SPK skrining kesehatan |

---

# 19. KESIMPULAN

SRS ini mendefinisikan kebutuhan SIWARGA sebagai sistem informasi warga RT berbasis web responsif dengan tiga role pengguna: **Super Admin (Ketua RT), Admin, dan Warga**.

Fungsi utama sistem:

- Manajemen data warga, registrasi, dan pengguna.
- Iuran warga.
- Cek kesehatan dengan **SPK skrining** yang menghasilkan penilaian Sangat Sehat, Sehat, atau Perlu Tindak Lanjut ke Faskes 1.
- Pembuangan/pengangkutan sampah.
- Pengaduan warga.
- Pengumuman RT.
- Notifikasi dan pelaporan.

Pembagian hak akses diterapkan untuk menjaga keamanan dan privasi data, terutama data kesehatan. Dokumen ini menjadi dasar untuk tahap berikutnya: perancangan Use Case Diagram, Activity Diagram, ERD/database, UI/UX, dan implementasi sistem.
