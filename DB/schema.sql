-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: siwarga
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `jenis_iuran`
--

DROP TABLE IF EXISTS `jenis_iuran`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jenis_iuran` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `nominal_default` decimal(12,2) NOT NULL DEFAULT 0.00,
  `keterangan` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_jenis_iuran_active` (`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `kartu_keluarga`
--

DROP TABLE IF EXISTS `kartu_keluarga`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kartu_keluarga` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `no_kk` char(16) NOT NULL,
  `alamat` varchar(255) NOT NULL,
  `blok` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kk_no` (`no_kk`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `kesehatan_pemeriksaan`
--

DROP TABLE IF EXISTS `kesehatan_pemeriksaan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kesehatan_pemeriksaan` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `warga_id` int(10) unsigned NOT NULL,
  `tanggal_pemeriksaan` datetime NOT NULL,
  `gula_darah` decimal(7,2) DEFAULT NULL,
  `gula_darah_jenis` enum('PUASA','SEWAKTU') DEFAULT NULL,
  `tekanan_sistolik` smallint(5) unsigned DEFAULT NULL,
  `tekanan_diastolik` smallint(5) unsigned DEFAULT NULL,
  `tinggi_badan_cm` decimal(5,2) DEFAULT NULL,
  `berat_badan_kg` decimal(6,2) DEFAULT NULL,
  `imt` decimal(5,2) DEFAULT NULL,
  `status_alert` enum('NORMAL','DI_LUAR_RENTANG') NOT NULL DEFAULT 'NORMAL',
  `alert_detail` text DEFAULT NULL,
  `diperiksa_oleh` int(10) unsigned DEFAULT NULL,
  `consent_diberikan` tinyint(1) NOT NULL DEFAULT 0,
  `consent_at` datetime DEFAULT NULL,
  `catatan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_kesehatan_warga` (`warga_id`),
  KEY `idx_kesehatan_tanggal` (`tanggal_pemeriksaan`),
  KEY `idx_kesehatan_alert` (`status_alert`),
  KEY `idx_kesehatan_pemeriksa` (`diperiksa_oleh`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pembayaran_iuran`
--

DROP TABLE IF EXISTS `pembayaran_iuran`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pembayaran_iuran` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tagihan_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `nominal` decimal(12,2) NOT NULL,
  `bukti_pembayaran` varchar(255) NOT NULL,
  `tanggal_pembayaran` datetime NOT NULL,
  `status_verifikasi` enum('MENUNGGU','DISETUJUI','DITOLAK') NOT NULL DEFAULT 'MENUNGGU',
  `diverifikasi_oleh` int(10) unsigned DEFAULT NULL,
  `diverifikasi_at` datetime DEFAULT NULL,
  `catatan` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pembayaran_tagihan` (`tagihan_id`),
  KEY `idx_pembayaran_user` (`user_id`),
  KEY `idx_pembayaran_status` (`status_verifikasi`),
  KEY `idx_pembayaran_verifikator` (`diverifikasi_oleh`),
  CONSTRAINT `fk_pembayaran_tagihan` FOREIGN KEY (`tagihan_id`) REFERENCES `tagihan_iuran` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_pembayaran_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_pembayaran_verifikator` FOREIGN KEY (`diverifikasi_oleh`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `id` tinyint(3) unsigned NOT NULL AUTO_INCREMENT,
  `kode` varchar(20) NOT NULL,
  `nama` varchar(50) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_kode` (`kode`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `spk_ambang`
--

DROP TABLE IF EXISTS `spk_ambang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `spk_ambang` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `konfigurasi_id` int(10) unsigned NOT NULL,
  `batas_sangat_sehat` decimal(5,2) NOT NULL DEFAULT 15.00,
  `batas_sehat` decimal(5,2) NOT NULL DEFAULT 40.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_spk_ambang_config` (`konfigurasi_id`),
  CONSTRAINT `fk_spk_ambang_config` FOREIGN KEY (`konfigurasi_id`) REFERENCES `spk_konfigurasi` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `spk_audit_konfigurasi`
--

DROP TABLE IF EXISTS `spk_audit_konfigurasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `spk_audit_konfigurasi` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `konfigurasi_id` int(10) unsigned DEFAULT NULL,
  `user_id` int(10) unsigned DEFAULT NULL,
  `aksi` varchar(60) NOT NULL,
  `entitas` varchar(100) DEFAULT NULL,
  `entitas_id` bigint(20) unsigned DEFAULT NULL,
  `data_lama` longtext DEFAULT NULL,
  `data_baru` longtext DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_spk_audit_config` (`konfigurasi_id`),
  KEY `idx_spk_audit_user` (`user_id`),
  KEY `idx_spk_audit_created` (`created_at`),
  CONSTRAINT `fk_spk_audit_config` FOREIGN KEY (`konfigurasi_id`) REFERENCES `spk_konfigurasi` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `spk_hasil`
--

DROP TABLE IF EXISTS `spk_hasil`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `spk_hasil` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `pemeriksaan_id` int(10) unsigned NOT NULL,
  `konfigurasi_id` int(10) unsigned NOT NULL,
  `versi_konfigurasi` varchar(30) NOT NULL,
  `skor_total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `skor_maksimum` decimal(10,2) NOT NULL DEFAULT 0.00,
  `skor_persen` decimal(6,2) NOT NULL DEFAULT 0.00,
  `hasil` enum('SANGAT_SEHAT','SEHAT','TINDAK_LANJUT') NOT NULL,
  `override_aktif` tinyint(1) NOT NULL DEFAULT 0,
  `override_id` int(10) unsigned DEFAULT NULL,
  `alasan` text DEFAULT NULL,
  `rekomendasi` text DEFAULT NULL,
  `pernyataan_skrining` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_spk_hasil_pemeriksaan` (`pemeriksaan_id`),
  KEY `idx_spk_hasil_config` (`konfigurasi_id`),
  KEY `idx_spk_hasil_hasil` (`hasil`),
  KEY `idx_spk_hasil_tanggal` (`created_at`),
  KEY `idx_spk_hasil_override` (`override_id`),
  CONSTRAINT `fk_spk_hasil_config` FOREIGN KEY (`konfigurasi_id`) REFERENCES `spk_konfigurasi` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_spk_hasil_override` FOREIGN KEY (`override_id`) REFERENCES `spk_override` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_spk_hasil_pemeriksaan` FOREIGN KEY (`pemeriksaan_id`) REFERENCES `kesehatan_pemeriksaan` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `spk_hasil_detail`
--

DROP TABLE IF EXISTS `spk_hasil_detail`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `spk_hasil_detail` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `hasil_id` bigint(20) unsigned NOT NULL,
  `kriteria_id` int(10) unsigned DEFAULT NULL,
  `kode_kriteria` varchar(60) NOT NULL,
  `nama_kriteria` varchar(150) NOT NULL,
  `nilai_input` varchar(255) DEFAULT NULL,
  `skor` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `bobot` decimal(8,2) NOT NULL DEFAULT 1.00,
  `nilai_terbobot` decimal(10,2) NOT NULL DEFAULT 0.00,
  `alasan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_spk_detail_hasil` (`hasil_id`),
  KEY `idx_spk_detail_kriteria` (`kriteria_id`),
  CONSTRAINT `fk_spk_detail_hasil` FOREIGN KEY (`hasil_id`) REFERENCES `spk_hasil` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_spk_detail_kriteria` FOREIGN KEY (`kriteria_id`) REFERENCES `spk_kriteria` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `spk_jawaban`
--

DROP TABLE IF EXISTS `spk_jawaban`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `spk_jawaban` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `pemeriksaan_id` int(10) unsigned NOT NULL,
  `pertanyaan_id` int(10) unsigned NOT NULL,
  `opsi_id` int(10) unsigned NOT NULL,
  `pertanyaan_snapshot` text NOT NULL,
  `jawaban_snapshot` varchar(255) NOT NULL,
  `skor_snapshot` tinyint(3) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_spk_jawaban` (`pemeriksaan_id`,`pertanyaan_id`),
  KEY `idx_spk_jawaban_pemeriksaan` (`pemeriksaan_id`),
  KEY `idx_spk_jawaban_pertanyaan` (`pertanyaan_id`),
  KEY `idx_spk_jawaban_opsi` (`opsi_id`),
  CONSTRAINT `fk_spk_jawaban_opsi` FOREIGN KEY (`opsi_id`) REFERENCES `spk_opsi_jawaban` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_spk_jawaban_pemeriksaan` FOREIGN KEY (`pemeriksaan_id`) REFERENCES `kesehatan_pemeriksaan` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_spk_jawaban_pertanyaan` FOREIGN KEY (`pertanyaan_id`) REFERENCES `spk_pertanyaan` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `spk_konfigurasi`
--

DROP TABLE IF EXISTS `spk_konfigurasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `spk_konfigurasi` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `versi` varchar(30) NOT NULL,
  `nama` varchar(150) NOT NULL,
  `status` enum('DRAFT','AKTIF','NONAKTIF') NOT NULL DEFAULT 'DRAFT',
  `berlaku_mulai` datetime DEFAULT NULL,
  `berlaku_selesai` datetime DEFAULT NULL,
  `keterangan` varchar(500) DEFAULT NULL,
  `dibuat_oleh` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_spk_konfigurasi_versi` (`versi`),
  KEY `idx_spk_konfigurasi_status` (`status`),
  KEY `idx_spk_konfigurasi_mulai` (`berlaku_mulai`),
  KEY `idx_spk_konfigurasi_user` (`dibuat_oleh`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `spk_kriteria`
--

DROP TABLE IF EXISTS `spk_kriteria`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `spk_kriteria` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `konfigurasi_id` int(10) unsigned NOT NULL,
  `kode` varchar(50) NOT NULL,
  `nama` varchar(150) NOT NULL,
  `tipe` enum('DATA_UKUR','PERTANYAAN') NOT NULL,
  `bobot` decimal(8,2) NOT NULL DEFAULT 1.00,
  `urutan` int(10) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `keterangan` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_spk_kriteria_kode` (`konfigurasi_id`,`kode`),
  KEY `idx_spk_kriteria_config` (`konfigurasi_id`),
  CONSTRAINT `fk_spk_kriteria_config` FOREIGN KEY (`konfigurasi_id`) REFERENCES `spk_konfigurasi` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `spk_opsi_jawaban`
--

DROP TABLE IF EXISTS `spk_opsi_jawaban`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `spk_opsi_jawaban` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pertanyaan_id` int(10) unsigned NOT NULL,
  `kode` varchar(60) DEFAULT NULL,
  `label` varchar(255) NOT NULL,
  `nilai_skor` tinyint(3) unsigned NOT NULL,
  `urutan` int(10) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_spk_opsi_pertanyaan` (`pertanyaan_id`),
  CONSTRAINT `fk_spk_opsi_pertanyaan` FOREIGN KEY (`pertanyaan_id`) REFERENCES `spk_pertanyaan` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `spk_override`
--

DROP TABLE IF EXISTS `spk_override`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `spk_override` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `konfigurasi_id` int(10) unsigned NOT NULL,
  `kode` varchar(60) NOT NULL,
  `nama` varchar(150) NOT NULL,
  `kondisi_json` longtext NOT NULL,
  `hasil` enum('SANGAT_SEHAT','SEHAT','TINDAK_LANJUT') NOT NULL DEFAULT 'TINDAK_LANJUT',
  `alasan` text DEFAULT NULL,
  `urutan` int(10) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_spk_override_kode` (`konfigurasi_id`,`kode`),
  KEY `idx_spk_override_config` (`konfigurasi_id`),
  CONSTRAINT `fk_spk_override_config` FOREIGN KEY (`konfigurasi_id`) REFERENCES `spk_konfigurasi` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `spk_pertanyaan`
--

DROP TABLE IF EXISTS `spk_pertanyaan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `spk_pertanyaan` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `konfigurasi_id` int(10) unsigned NOT NULL,
  `kriteria_id` int(10) unsigned NOT NULL,
  `kode` varchar(60) NOT NULL,
  `pertanyaan` text NOT NULL,
  `wajib` tinyint(1) NOT NULL DEFAULT 1,
  `urutan` int(10) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `keterangan` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_spk_pertanyaan_kode` (`konfigurasi_id`,`kode`),
  KEY `idx_spk_pertanyaan_config` (`konfigurasi_id`),
  KEY `idx_spk_pertanyaan_kriteria` (`kriteria_id`),
  CONSTRAINT `fk_spk_pertanyaan_config` FOREIGN KEY (`konfigurasi_id`) REFERENCES `spk_konfigurasi` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_spk_pertanyaan_kriteria` FOREIGN KEY (`kriteria_id`) REFERENCES `spk_kriteria` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `spk_rentang`
--

DROP TABLE IF EXISTS `spk_rentang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `spk_rentang` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `kriteria_id` int(10) unsigned NOT NULL,
  `kode` varchar(60) NOT NULL,
  `label` varchar(150) NOT NULL,
  `skor` tinyint(3) unsigned NOT NULL,
  `nilai_min` decimal(10,2) DEFAULT NULL,
  `nilai_max` decimal(10,2) DEFAULT NULL,
  `min_inclusive` tinyint(1) NOT NULL DEFAULT 1,
  `max_inclusive` tinyint(1) NOT NULL DEFAULT 1,
  `kondisi_json` longtext DEFAULT NULL,
  `urutan` int(10) unsigned NOT NULL DEFAULT 0,
  `keterangan` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_spk_rentang_kode` (`kriteria_id`,`kode`),
  KEY `idx_spk_rentang_kriteria` (`kriteria_id`),
  CONSTRAINT `fk_spk_rentang_kriteria` FOREIGN KEY (`kriteria_id`) REFERENCES `spk_kriteria` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tagihan_iuran`
--

DROP TABLE IF EXISTS `tagihan_iuran`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tagihan_iuran` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `kk_id` int(10) unsigned NOT NULL,
  `jenis_iuran_id` int(10) unsigned NOT NULL,
  `periode` char(7) NOT NULL,
  `nominal` decimal(12,2) NOT NULL,
  `status` enum('BELUM_LUNAS','MENUNGGU_VERIFIKASI','LUNAS','DITOLAK') NOT NULL DEFAULT 'BELUM_LUNAS',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tagihan_kk_jenis_periode` (`kk_id`,`jenis_iuran_id`,`periode`),
  KEY `idx_tagihan_kk` (`kk_id`),
  KEY `idx_tagihan_periode` (`periode`),
  KEY `idx_tagihan_status` (`status`),
  KEY `fk_tagihan_jenis` (`jenis_iuran_id`),
  CONSTRAINT `fk_tagihan_jenis` FOREIGN KEY (`jenis_iuran_id`) REFERENCES `jenis_iuran` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_tagihan_kk` FOREIGN KEY (`kk_id`) REFERENCES `kartu_keluarga` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role_id` tinyint(3) unsigned NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  KEY `fk_users_role` (`role_id`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `warga`
--

DROP TABLE IF EXISTS `warga`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `warga` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `kk_id` int(10) unsigned NOT NULL,
  `nama` varchar(100) NOT NULL,
  `user_id` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_warga_user` (`user_id`),
  KEY `idx_warga_kk` (`kk_id`),
  CONSTRAINT `fk_warga_kk` FOREIGN KEY (`kk_id`) REFERENCES `kartu_keluarga` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_warga_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-16 17:50:53
