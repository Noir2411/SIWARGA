**SIWARGA APPS**

Features : 
**- Iuran Warga**
**- Screening Kesehatan**
**- Pembuangan Sampah**
**- Pengaduan Keluhan & Pengumuman Warga**

Workflow FUNCTIONAL FEATURE :

1.  Iuran Warga :
    - Admin input tagihan bulanan per KK
    - Sistem kirim info tagihan ke warga ybs
    - Warga Bayar {
      Cash Feature :
      Ketika warga pilih pembayaran via cash, notif akan masuk ke admin --> admin datang ke tempat warga yang ingin bayar cash
      Transfer Feature :
      Warga bayar via transfer bank / e-wallet
      --> Bukti Transfer Di Upload warga ke sistem
      }
    - Admin verifikasi status menjadi lunas setelah warganya bayar
    - Sistem generate rekap bulanan (siapa yang belum bayar, total kas masuk)
    - Laporan Kas RT bisa diakses semua warga

2.  Screening Kesehatan :
    - Admin / Petugas Login --> pilih warga yang akan diperiksa
    - Admin input data : gula darah dll
    - Sistem otomatis hitung IMT dari TB & BB
    - Sistem cek hasil {
      Di luar normal = beri alert
      }
    - Data tersimpan sebagai riwayat per warga
    - Data transparan, bisa dilihat oleh warga ybs
    - Admin bisa ekspor rekap untuk dilapor ke puskesmas

3.  Pembuangan Sampah :
    - Admin/petugas atur jadwal pengangkutan (hari, jam, rute/blok)
    - Sistem kirim reminder ke warga sebelum jadwal (misal H-1)
    - Petugas sampah checklist rumah yang sudah diambil sampahnya
    - Warga bisa lapor kalau sampah belum diambil / terlewat
    - Admin memantau laporan & menindaklanjuti
    - Rekap bulanan: kepatuhan jadwal, jumlah komplain, evaluasi rute

4.  Pengaduan Keluhan & Pengumuman Warga :
    - Pengaduan: Warga buat laporan (kategori: infrastruktur, keamanan, kebersihan, lainnya) + foto/deskripsi
    - Laporan masuk ke RT/petugas terkait, status: Baru → Diproses → Selesai
    - Warga dapat notifikasi update status pengaduannya
    - Pengumuman: RT/pengurus posting info (rapat, kerja bakti, kematian, info penting lain)
    - Semua warga menerima notifikasi pengumuman
    - Arsip pengumuman & pengaduan bisa dicari/dilihat kembali
