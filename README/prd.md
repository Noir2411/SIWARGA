**SIWARGA PRD'S**

# Product Requirements Document (PRD)

# SIWARGA — Sistem Informasi Warga RT

**Tanggal:** 13 September 2026
**Status:** Draft

---

## 1. Latar Belakang

Pengelolaan administrasi RT saat ini umumnya masih dilakukan secara manual (catatan buku, grup WhatsApp, kertas). Hal ini menyebabkan beberapa masalah:

- Iuran warga sulit dipantau — data pembayaran tercecer, rawan salah catat.
- Data kesehatan warga (khususnya lansia dan warga rentan) tidak terdokumentasi dan tidak bisa dipantau tren-nya dari waktu ke waktu.
- Jadwal pembuangan sampah sering terlewat karena tidak ada pengingat, dan komplain warga tidak terekam dengan baik.
- Informasi dan pengaduan warga tenggelam di grup chat, sulit dicari kembali, dan tidak ada status tindak lanjut yang jelas.

SIWARGA dibuat untuk mendigitalisasi proses-proses ini agar lebih transparan, terdokumentasi, dan mudah diakses oleh warga maupun pengurus RT.

---

## 2. Tujuan Produk

1. Mempermudah pengelolaan dan pemantauan iuran warga secara transparan.
2. Mendukung pemantauan kesehatan warga secara berkala dan terhistori.
3. Meningkatkan kepatuhan jadwal pembuangan sampah dan mempercepat penanganan komplain terkait.
4. Menyediakan satu kanal resmi untuk pengaduan dan pengumuman warga yang terdokumentasi dan bisa dilacak statusnya.

---

## 3. Target Pengguna

| Peran | Deskripsi  
| **Warga** | Kepala keluarga / anggota keluarga yang tinggal di lingkungan RT
| **Pengurus RT (Ketua RT)** | Mengelola pengumuman, memantau seluruh fitur, approval tingkat RT
| **Bendahara** | Mengelola iuran warga, verifikasi pembayaran
| **Kader Kesehatan / Petugas Posyandu** | Input dan memantau data cek kesehatan warga
| **Petugas Kebersihan** | Mengelola jadwal dan checklist pengangkutan sampah

---

## 4. Ruang Lingkup (Scope)

### Termasuk dalam scope

- Fitur Iuran Warga
- Fitur Cek Kesehatan
- Fitur Pembuangan Sampah
- Fitur Pengaduan & Pengumuman Warga
- Manajemen pengguna & data warga dasar (nama, KK, alamat/blok)
- Notifikasi (in-app dan/atau WhatsApp/push)

### Di luar scope

- Pembayaran online terintegrasi payment gateway
- Aplikasi mobile native (v1 berbasis web responsif)
- Integrasi langsung dengan sistem Puskesmas/Kelurahan (baru sebatas export laporan)

---

## 5. Fitur & Functional Requirements

### 5.1 Iuran Warga

**Tujuan:** Mempermudah pencatatan, pembayaran, dan pelaporan iuran bulanan warga secara transparan.

**User Stories:**

- Sebagai bendahara, saya ingin membuat tagihan iuran bulanan per KK agar penagihan lebih terstruktur.
- Sebagai warga, saya ingin menerima notifikasi tagihan dan melihat status pembayaran saya.
- Sebagai warga, saya ingin mengunggah bukti transfer agar pembayaran saya tercatat.
- Sebagai bendahara, saya ingin memverifikasi pembayaran agar data akurat.
- Sebagai pengurus RT, saya ingin melihat rekap kas agar transparan ke warga.

**Functional Requirements:**

- FR-1.1: Sistem dapat membuat tagihan iuran per KK dengan nominal yang dapat berbeda per kategori.
- FR-1.2: Sistem mengirim notifikasi tagihan dan pengingat jatuh tempo.
- FR-1.3: Warga dapat mengunggah bukti pembayaran.
- FR-1.4: Bendahara dapat memverifikasi/menolak bukti pembayaran.
- FR-1.5: Sistem menghasilkan rekap bulanan (lunas/belum lunas, total kas masuk & keluar).
- FR-1.6: Laporan kas dapat diakses (read-only) oleh seluruh warga.

**Acceptance Criteria:**

- Tagihan otomatis muncul di akun warga setiap awal bulan.
- Status pembayaran ter-update maksimal 1x24 jam setelah verifikasi bendahara.
- Rekap kas dapat diunduh dalam format PDF/Excel.

---

### 5.2 Cek Kesehatan

**Tujuan:** Mendokumentasikan dan memantau data kesehatan dasar warga secara berkala (mirip Posyandu/Posbindu).

**User Stories:**

- Sebagai kader kesehatan, saya ingin mencatat hasil cek kesehatan warga (gula darah, tensi, TB, BB) agar terdokumentasi.
- Sebagai warga, saya ingin melihat riwayat dan tren kesehatan saya sendiri.
- Sebagai kader, saya ingin mendapat peringatan jika hasil cek warga di luar batas normal.

**Functional Requirements:**

- FR-2.1: Sistem dapat mencatat data: gula darah, tensi (sistol/diastol), tinggi badan, berat badan, per warga per sesi pemeriksaan.
- FR-2.2: Sistem menghitung otomatis IMT (BMI) dari TB & BB.
- FR-2.3: Sistem memberi alert visual jika nilai di luar rentang normal (mis. gula darah/tensi tinggi).
- FR-2.4: Sistem menyimpan riwayat per warga dan menampilkan dalam bentuk grafik tren.
- FR-2.5: Data kesehatan hanya dapat diakses oleh warga bersangkutan, keluarga (jika diizinkan), dan kader kesehatan — tidak untuk warga lain.
- FR-2.6: Kader dapat mengekspor rekap agregat (anonim/sesuai kebutuhan pelaporan) untuk dilaporkan ke Puskesmas/Kelurahan.

**Acceptance Criteria:**

- Data kesehatan baru langsung muncul di riwayat warga setelah input.
- Alert muncul otomatis berdasarkan rentang normal yang dapat dikonfigurasi.
- Akses data kesehatan dibatasi sesuai hak akses (privasi terjaga).

> **Catatan privasi:** Data kesehatan bersifat sensitif. Perlu kebijakan akses yang ketat dan persetujuan warga (consent) sebelum data dicatat/dibagikan.

---

### 5.3 Pembuangan Sampah

**Tujuan:** Meningkatkan kepatuhan jadwal pengangkutan sampah dan mempercepat penanganan komplain.

**User Stories:**

- Sebagai petugas kebersihan, saya ingin mengatur jadwal pengangkutan per blok/rute.
- Sebagai warga, saya ingin mendapat pengingat sebelum jadwal pengangkutan.
- Sebagai petugas, saya ingin mencatat rumah mana saja yang sudah diambil sampahnya.
- Sebagai warga, saya ingin melapor jika sampah saya belum diambil.

**Functional Requirements:**

- FR-3.1: Admin dapat mengatur jadwal pengangkutan (hari, jam, rute/blok).
- FR-3.2: Sistem mengirim reminder ke warga sebelum jadwal (H-1 atau pagi hari).
- FR-3.3: Petugas dapat melakukan checklist rumah yang sudah diambil sampahnya.
- FR-3.4: Warga dapat membuat laporan jika sampah tidak/belum diambil.
- FR-3.5: Admin dapat memantau dan menindaklanjuti laporan.
- FR-3.6: Sistem menghasilkan rekap bulanan (kepatuhan jadwal, jumlah komplain).

**Acceptance Criteria:**

- Reminder terkirim otomatis sesuai jadwal yang diatur.
- Status checklist per rumah terlihat real-time oleh admin.
- Laporan warga memiliki status (Baru/Diproses/Selesai) yang dapat dipantau.

---

### 5.4 Pengaduan & Pengumuman Warga

**Tujuan:** Menyediakan kanal resmi dan terdokumentasi untuk pengaduan warga dan pengumuman RT.

**User Stories:**

- Sebagai warga, saya ingin melaporkan masalah lingkungan (jalan rusak, keamanan, dll) lengkap dengan foto.
- Sebagai warga, saya ingin memantau status tindak lanjut laporan saya.
- Sebagai pengurus RT, saya ingin membuat pengumuman resmi yang diterima semua warga.

**Functional Requirements:**

- FR-4.1: Warga dapat membuat pengaduan dengan kategori (infrastruktur, keamanan, kebersihan, lainnya), deskripsi, dan lampiran foto.
- FR-4.2: Pengaduan memiliki status: Baru → Diproses → Selesai.
- FR-4.3: Warga menerima notifikasi setiap perubahan status pengaduannya.
- FR-4.4: Pengurus RT dapat membuat & mempublikasikan pengumuman ke seluruh warga.
- FR-4.5: Seluruh warga menerima notifikasi saat ada pengumuman baru.
- FR-4.6: Arsip pengaduan dan pengumuman dapat dicari dan dilihat kembali kapan saja.

**Acceptance Criteria:**

- Pengaduan baru langsung terkirim ke pengurus terkait dengan notifikasi.
- Riwayat pengaduan & pengumuman dapat difilter berdasarkan kategori/tanggal.

---

## 6. Role & Hak Akses

Sistem membutuhkan **5 peran akses (role)**:

1. **Super Admin / Ketua RT** — akses penuh: kelola pengguna, buat & publikasikan pengumuman, lihat & tindak lanjuti semua pengaduan, serta melihat rekap seluruh modul (iuran, kesehatan, sampah).
2. **Bendahara** — khusus modul Iuran Warga: buat tagihan per KK, verifikasi/tolak bukti pembayaran, generate & publikasikan rekap kas.
3. **Kader Kesehatan** — khusus modul Cek Kesehatan: input data pemeriksaan, lihat riwayat & tren kesehatan warga yang ditangani, export rekap agregat untuk Puskesmas/Kelurahan. Tidak memiliki akses ke modul iuran atau data warga di luar kesehatan.
4. **Petugas Kebersihan** — khusus modul Pembuangan Sampah: atur/lihat jadwal pengangkutan per rute/blok, checklist rumah yang sudah diambil sampahnya, tindak lanjuti laporan sampah belum diambil.
5. **Warga** — akses terbatas ke data milik sendiri: lihat tagihan & status pembayaran sendiri (upload bukti transfer), lihat riwayat kesehatan milik sendiri, lihat jadwal sampah & buat laporan, buat pengaduan & lihat status pengaduan sendiri, lihat pengumuman RT.

**Matrix Akses:**

| Fitur                  | Super Admin | Bendahara | Kader Kesehatan | Petugas Kebersihan |           Warga           |
| ---------------------- | :---------: | :-------: | :-------------: | :----------------: | :-----------------------: |
| Iuran Warga            |  ✅ (view)  | ✅ (full) |       ❌        |         ❌         |     ✅ (data sendiri)     |
| Cek Kesehatan          |  ✅ (view)  |    ❌     |    ✅ (full)    |         ❌         |     ✅ (data sendiri)     |
| Sampah                 |  ✅ (view)  |    ❌     |       ❌        |     ✅ (full)      |     ✅ (view + lapor)     |
| Pengaduan & Pengumuman |  ✅ (full)  |    ❌     |       ❌        |         ❌         | ✅ (buat & lihat sendiri) |
| Kelola User            |     ✅      |    ❌     |       ❌        |         ❌         |            ❌             |

> **Catatan:** Peran Bendahara, Kader Kesehatan, dan Petugas Kebersihan dapat dirangkap oleh 1 orang pada RT berukuran kecil. Namun secara sistem role tetap dipisah agar mudah di-assign ulang ketika ada pergantian pengurus atau RT berkembang.

---

## 7. Risiko & Mitigasi

| Risiko                                                       | Mitigasi                                                                                       |
| ------------------------------------------------------------ | ---------------------------------------------------------------------------------------------- |
| Warga (terutama lansia) kesulitan menggunakan sistem digital | Sediakan opsi input manual oleh kader/petugas untuk warga yang belum melek digital             |
| Data kesehatan bocor/disalahgunakan                          | Terapkan role-based access, enkripsi, dan consent eksplisit dari warga                         |
| Rendahnya adaptasi warga                                     | Sosialisasi & pendampingan di awal peluncuran, integrasi notifikasi via WhatsApp yang familiar |
| Ketergantungan pada 1 admin/bendahara                        | Sediakan lebih dari 1 akun admin dengan role terpisah                                          |

---

## 8. Milestone (Usulan)

| Fase   | Fitur                                    | Estimasi   |
| ------ | ---------------------------------------- | ---------- |
| Fase 1 | Manajemen data warga + Iuran Warga       | 3–4 minggu |
| Fase 2 | Pengaduan & Pengumuman                   | 2–3 minggu |
| Fase 3 | Pembuangan Sampah                        | 2–3 minggu |
| Fase 4 | Cek Kesehatan (+ kebijakan privasi data) | 3–4 minggu |
| Fase 5 | UAT, sosialisasi, dan peluncuran         | 2 minggu   |

_Estimasi bersifat indikatif._

---
