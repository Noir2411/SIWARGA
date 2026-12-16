<?php

session_start();

require_once __DIR__ . '/../../CONFIG/auth.php';

wajib_role('warga');

global $pdo;


/*
=========================================================
HELPER
=========================================================
*/

function e(mixed $value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


function inisialNama(?string $nama): string
{
    $nama = trim((string) $nama);

    if ($nama === '') {
        return 'W';
    }

    $parts = preg_split('/\s+/', $nama);

    $inisial = '';

    foreach ($parts as $part) {

        if ($part === '') {
            continue;
        }

        $inisial .= strtoupper(
            substr($part, 0, 1)
        );

        if (strlen($inisial) >= 2) {
            break;
        }
    }

    return $inisial !== '' ? $inisial : 'W';
}


function formatTanggalIndonesia(?string $tanggal): string
{
    if (!$tanggal) {
        return '-';
    }

    $timestamp = strtotime($tanggal);

    if (!$timestamp) {
        return '-';
    }

    $bulan = [
        1  => 'Januari',
        2  => 'Februari',
        3  => 'Maret',
        4  => 'April',
        5  => 'Mei',
        6  => 'Juni',
        7  => 'Juli',
        8  => 'Agustus',
        9  => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember'
    ];

    return date('d', $timestamp)
        . ' '
        . $bulan[(int) date('n', $timestamp)]
        . ' '
        . date('Y', $timestamp);
}


function formatWaktuIndonesia(?string $tanggal): string
{
    if (!$tanggal) {
        return '-';
    }

    $timestamp = strtotime($tanggal);

    if (!$timestamp) {
        return '-';
    }

    return date('H:i', $timestamp) . ' WIB';
}


function labelStatusPemeriksaan(?string $status): string
{
    if ($status === 'DI_LUAR_RENTANG') {
        return 'Perlu Perhatian';
    }

    return 'Normal';
}


function classStatusPemeriksaan(?string $status): string
{
    if ($status === 'DI_LUAR_RENTANG') {
        return 'status-warning';
    }

    return 'status-normal';
}


/*
=========================================================
IDENTITAS WARGA YANG LOGIN
=========================================================
*/

$user_id = (int) ($_SESSION['user_id'] ?? 0);

if ($user_id <= 0) {
    header('Location: ../../LOGIN/login.php');
    exit;
}


/*
=========================================================
AMBIL DATA WARGA + KK
=========================================================
*/

$stmt = $pdo->prepare("
    SELECT
        w.id,
        w.nama,
        w.kk_id,
        w.user_id,
        k.no_kk,
        k.alamat,
        k.blok
    FROM warga w
    LEFT JOIN kartu_keluarga k
        ON k.id = w.kk_id
    WHERE w.user_id = ?
    LIMIT 1
");

$stmt->execute([$user_id]);

$warga = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$warga) {
    session_destroy();

    header('Location: ../../LOGIN/login.php');
    exit;
}


$warga_id = (int) $warga['id'];
$kk_id    = (int) $warga['kk_id'];

$nama_warga = $warga['nama'] ?? 'Warga';
$inisial    = inisialNama($nama_warga);


/*
=========================================================
AMBIL ANGGOTA KELUARGA DALAM KK YANG SAMA
=========================================================
*/

$stmt = $pdo->prepare("
    SELECT
        id,
        nama,
        user_id
    FROM warga
    WHERE kk_id = ?
    ORDER BY id ASC
");

$stmt->execute([$kk_id]);

$anggota_keluarga = $stmt->fetchAll(PDO::FETCH_ASSOC);


/*
=========================================================
STATISTIK KESEHATAN KELUARGA
=========================================================
*/

$stmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total_pemeriksaan,

        COUNT(DISTINCT warga_id)
            AS anggota_diperiksa,

        MAX(tanggal_pemeriksaan)
            AS pemeriksaan_terakhir,

        SUM(
            CASE
                WHEN status_alert = 'DI_LUAR_RENTANG'
                THEN 1
                ELSE 0
            END
        ) AS total_alert

    FROM kesehatan_pemeriksaan
    WHERE warga_id IN (
        SELECT id
        FROM warga
        WHERE kk_id = ?
    )
");

$stmt->execute([$kk_id]);

$statistik = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

$total_pemeriksaan =
    (int) ($statistik['total_pemeriksaan'] ?? 0);

$anggota_diperiksa =
    (int) ($statistik['anggota_diperiksa'] ?? 0);

$total_alert =
    (int) ($statistik['total_alert'] ?? 0);

$pemeriksaan_terakhir =
    $statistik['pemeriksaan_terakhir'] ?? null;


/*
=========================================================
RIWAYAT PEMERIKSAAN SELURUH ANGGOTA KK
=========================================================
*/

$stmt = $pdo->prepare("
    SELECT
        kp.id,
        kp.warga_id,
        kp.tanggal_pemeriksaan,
        kp.gula_darah,
        kp.gula_darah_jenis,
        kp.tekanan_sistolik,
        kp.tekanan_diastolik,
        kp.tinggi_badan_cm,
        kp.berat_badan_kg,
        kp.imt,
        kp.status_alert,
        kp.alert_detail,
        kp.catatan,
        w.nama AS nama_warga

    FROM kesehatan_pemeriksaan kp

    INNER JOIN warga w
        ON w.id = kp.warga_id

    WHERE w.kk_id = ?

    ORDER BY
        kp.tanggal_pemeriksaan DESC,
        kp.id DESC

    LIMIT 50
");

$stmt->execute([$kk_id]);

$riwayat = $stmt->fetchAll(PDO::FETCH_ASSOC);


/*
=========================================================
HITUNG ANGGOTA KELUARGA
=========================================================
*/

$total_anggota = count($anggota_keluarga);


/*
=========================================================
DATA USER TOPBAR
=========================================================
*/

$nama_user = $_SESSION['username'] ?? $nama_warga;

$role_user = $_SESSION['role'] ?? 'warga';

$label_role = 'Warga';

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>Cek Kesehatan - SIWARGA</title>

    <link
        rel="stylesheet"
        href="../../ASSETS/dashboard.css">

    <style>
        /*
        =====================================================
        HEALTH PAGE
        =====================================================
        */

        .health-header {
            margin-bottom: 22px;
        }

        .health-header h1 {
            margin: 0 0 6px;
            font-size: 24px;
            font-weight: 700;
            color: #1f2937;
        }

        .health-header p {
            margin: 0;
            color: #6b7280;
            font-size: 14px;
        }


        /*
        =====================================================
        DATA WARGA
        =====================================================
        */

        .health-profile {
            display: flex;
            align-items: center;
            gap: 16px;
            background: #ffffff;
            border-radius: 14px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, .05);
            border: 1px solid #eef0f4;
        }

        .health-profile-avatar {
            width: 56px;
            height: 56px;
            min-width: 56px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #eef2ff;
            color: #4f46e5;
            font-size: 19px;
            font-weight: 700;
        }

        .health-profile-info {
            min-width: 0;
            flex: 1;
        }

        .health-profile-name {
            font-size: 16px;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 4px;
        }

        .health-profile-meta {
            color: #6b7280;
            font-size: 13px;
            line-height: 1.6;
        }

        .health-family-badge {
            padding: 7px 11px;
            border-radius: 20px;
            background: #f0fdf4;
            color: #15803d;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }


        /*
        =====================================================
        INFO BOX
        =====================================================
        */

        .health-info-box {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 15px 17px;
            margin-bottom: 20px;
            border-radius: 12px;
            background: #eff6ff;
            border: 1px solid #dbeafe;
            color: #1e40af;
        }

        .health-info-icon {
            width: 30px;
            height: 30px;
            min-width: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #dbeafe;
            font-size: 15px;
        }

        .health-info-text {
            font-size: 13px;
            line-height: 1.6;
        }

        .health-info-text strong {
            display: block;
            margin-bottom: 2px;
        }


        /*
        =====================================================
        STAT CARDS
        =====================================================
        */

        .health-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 20px;
        }

        .health-stat-card {
            background: #ffffff;
            border-radius: 14px;
            padding: 18px;
            display: flex;
            align-items: center;
            gap: 14px;
            border: 1px solid #eef0f4;
            box-shadow: 0 2px 10px rgba(0, 0, 0, .04);
        }

        .health-stat-icon {
            width: 46px;
            height: 46px;
            min-width: 46px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            font-size: 20px;
        }

        .health-stat-icon.blue {
            background: #eff6ff;
        }

        .health-stat-icon.green {
            background: #f0fdf4;
        }

        .health-stat-icon.orange {
            background: #fff7ed;
        }

        .health-stat-label {
            color: #6b7280;
            font-size: 12px;
            margin-bottom: 4px;
        }

        .health-stat-value {
            color: #1f2937;
            font-size: 19px;
            font-weight: 700;
        }

        .health-stat-small {
            color: #9ca3af;
            font-size: 11px;
            margin-top: 2px;
        }


        /*
        =====================================================
        FAMILY MEMBERS
        =====================================================
        */

        .family-panel {
            background: #ffffff;
            border-radius: 14px;
            border: 1px solid #eef0f4;
            box-shadow: 0 2px 10px rgba(0, 0, 0, .04);
            margin-bottom: 20px;
            overflow: hidden;
        }

        .family-panel-header {
            padding: 17px 20px;
            border-bottom: 1px solid #f0f1f4;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .family-panel-title {
            font-size: 15px;
            font-weight: 700;
            color: #1f2937;
        }

        .family-panel-subtitle {
            font-size: 12px;
            color: #9ca3af;
            margin-top: 3px;
        }

        .family-count {
            background: #f3f4f6;
            color: #4b5563;
            border-radius: 20px;
            padding: 6px 10px;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }

        .family-members {
            padding: 8px 20px 16px;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 8px 20px;
        }

        .family-member {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 4px;
        }

        .family-member-avatar {
            width: 36px;
            height: 36px;
            min-width: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f3f4f6;
            color: #4b5563;
            font-size: 12px;
            font-weight: 700;
        }

        .family-member-name {
            color: #374151;
            font-size: 13px;
            font-weight: 600;
        }

        .family-member-status {
            color: #9ca3af;
            font-size: 11px;
            margin-top: 2px;
        }

        .family-member-status.active {
            color: #16a34a;
        }


        /*
        =====================================================
        HISTORY PANEL
        =====================================================
        */

        .health-history-panel {
            background: #ffffff;
            border-radius: 14px;
            border: 1px solid #eef0f4;
            box-shadow: 0 2px 10px rgba(0, 0, 0, .04);
            overflow: hidden;
        }

        .health-history-header {
            padding: 18px 20px;
            border-bottom: 1px solid #f0f1f4;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .health-history-title {
            font-size: 15px;
            font-weight: 700;
            color: #1f2937;
        }

        .health-history-subtitle {
            margin-top: 3px;
            color: #9ca3af;
            font-size: 12px;
        }

        .health-table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .health-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 980px;
        }

        .health-table th {
            padding: 12px 14px;
            background: #f9fafb;
            color: #6b7280;
            font-size: 11px;
            font-weight: 700;
            text-align: left;
            white-space: nowrap;
            border-bottom: 1px solid #eef0f4;
        }

        .health-table td {
            padding: 14px;
            color: #374151;
            font-size: 12px;
            border-bottom: 1px solid #f1f2f4;
            vertical-align: middle;
        }

        .health-table tbody tr:last-child td {
            border-bottom: none;
        }

        .health-table tbody tr:hover {
            background: #fafafa;
        }

        .health-member {
            display: flex;
            align-items: center;
            gap: 9px;
            min-width: 150px;
        }

        .health-member-avatar {
            width: 34px;
            height: 34px;
            min-width: 34px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #eef2ff;
            color: #4f46e5;
            font-size: 11px;
            font-weight: 700;
        }

        .health-member-name {
            font-weight: 600;
            color: #374151;
        }

        .health-date {
            white-space: nowrap;
        }

        .health-value {
            white-space: nowrap;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 5px 9px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
            white-space: nowrap;
        }

        .status-normal {
            background: #dcfce7;
            color: #15803d;
        }

        .status-warning {
            background: #fef3c7;
            color: #b45309;
        }

        .btn-health {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            padding: 7px 11px;
            border-radius: 8px;
            background: #eef2ff;
            color: #4f46e5;
            text-decoration: none;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
            transition: .2s ease;
        }

        .btn-health:hover {
            background: #e0e7ff;
        }


        /*
        =====================================================
        EMPTY DATA
        =====================================================
        */

        .health-empty {
            padding: 45px 20px;
            text-align: center;
            color: #9ca3af;
        }

        .health-empty-icon {
            font-size: 36px;
            margin-bottom: 10px;
        }

        .health-empty-title {
            color: #4b5563;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .health-empty-text {
            font-size: 12px;
        }


        /*
        =====================================================
        RESPONSIVE
        =====================================================
        */

        @media (max-width: 1000px) {

            .health-stats {
                grid-template-columns: repeat(3, 1fr);
            }

            .family-members {
                grid-template-columns: 1fr;
            }

        }


        @media (max-width: 700px) {

            .health-stats {
                grid-template-columns: 1fr;
            }

            .health-profile {
                align-items: flex-start;
            }

            .health-family-badge {
                display: none;
            }

            .health-history-header {
                align-items: flex-start;
            }

        }


        @media (max-width: 600px) {

            .health-header h1 {
                font-size: 21px;
            }

            .health-profile {
                padding: 16px;
            }

            .health-profile-avatar {
                width: 48px;
                height: 48px;
                min-width: 48px;
            }

            .health-info-box {
                padding: 13px;
            }

            .health-stat-card {
                padding: 15px;
            }

            .family-panel-header,
            .health-history-header {
                padding: 15px;
            }

            .family-members {
                padding-left: 15px;
                padding-right: 15px;
            }

        }
    </style>

</head>

<body>


    <div class="layout">


        <!-- =====================================================
         SIDEBAR
         ===================================================== -->

        <aside
            class="sidebar"
            id="sidebar">

            <div class="sidebar-brand">

                <div class="brand-icon">
                    🏘️
                </div>

                <div class="brand-text">
                    SIWARGA
                </div>

            </div>


            <nav class="sidebar-nav">

                <a
                    href="dashboard.php"
                    class="nav-item">
                    <span class="nav-icon">🏠</span>
                    <span>Dashboard</span>
                </a>


                <a
                    href="profil.php"
                    class="nav-item">
                    <span class="nav-icon">👤</span>
                    <span>Profil Saya</span>
                </a>


                <a
                    href="iuran.php"
                    class="nav-item">
                    <span class="nav-icon">💰</span>
                    <span>Iuran Warga</span>
                </a>


                <a
                    href="kesehatan.php"
                    class="nav-item active">
                    <span class="nav-icon">🩺</span>
                    <span>Cek Kesehatan</span>
                </a>


                <a
                    href="#"
                    class="nav-item">
                    <span class="nav-icon">🗑️</span>
                    <span>Pembuangan Sampah</span>
                </a>


                <a
                    href="#"
                    class="nav-item">
                    <span class="nav-icon">📢</span>
                    <span>Pengaduan</span>
                </a>


                <a
                    href="#"
                    class="nav-item">
                    <span class="nav-icon">📣</span>
                    <span>Pengumuman</span>
                </a>

            </nav>


            <div class="sidebar-footer">

                <a
                    href="dashboard.php?logout=1"
                    class="nav-item">
                    <span class="nav-icon">🚪</span>
                    <span>Logout</span>
                </a>

            </div>

        </aside>


        <!-- =====================================================
         OVERLAY MOBILE
         ===================================================== -->

        <div
            class="overlay"
            id="overlay"></div>


        <!-- =====================================================
         MAIN
         ===================================================== -->

        <main class="main">


            <!-- =================================================
             TOPBAR
             ================================================= -->

            <header class="topbar">

                <button
                    type="button"
                    class="menu-toggle"
                    id="menuToggle"
                    aria-label="Buka menu">
                    ☰
                </button>


                <div class="topbar-title">

                    <h1>
                        Cek Kesehatan
                    </h1>

                    <p>
                        Riwayat pemeriksaan kesehatan keluarga Anda
                    </p>

                </div>


                <div class="topbar-user">

                    <div class="user-role">
                        <?= e($label_role) ?>
                    </div>

                    <div class="avatar">
                        <?= e(inisialNama($nama_user)) ?>
                    </div>

                    <div class="user-name">
                        <?= e($nama_user) ?>
                    </div>

                </div>

            </header>


            <!-- =================================================
             CONTENT
             ================================================= -->

            <div class="content">


                <!-- =================================================
                 HEADER
                 ================================================= -->

                <div class="health-header">

                    <h1>
                        Cek Kesehatan
                    </h1>

                    <p>
                        Pantau hasil pemeriksaan kesehatan anggota
                        keluarga dalam satu Kartu Keluarga.
                    </p>

                </div>


                <!-- =================================================
                 DATA WARGA / KK
                 ================================================= -->

                <div class="health-profile">

                    <div class="health-profile-avatar">
                        <?= e($inisial) ?>
                    </div>


                    <div class="health-profile-info">

                        <div class="health-profile-name">
                            <?= e($nama_warga) ?>
                        </div>

                        <div class="health-profile-meta">

                            No. KK:
                            <strong>
                                <?= e($warga['no_kk'] ?? '-') ?>
                            </strong>

                            &nbsp; • &nbsp;

                            <?= $total_anggota ?>
                            anggota keluarga

                            <?php if (!empty($warga['blok'])): ?>

                                &nbsp; • &nbsp;

                                Blok <?= e($warga['blok']) ?>

                            <?php endif; ?>

                        </div>

                    </div>


                    <div class="health-family-badge">
                        👨‍👩‍👧‍👦 Data Keluarga
                    </div>

                </div>


                <!-- =================================================
                 INFORMATION
                 ================================================= -->

                <div class="health-info-box">

                    <div class="health-info-icon">
                        ℹ️
                    </div>

                    <div class="health-info-text">

                        <strong>
                            Pemeriksaan kesehatan keluarga
                        </strong>

                        Hasil pemeriksaan kesehatan yang tampil di
                        halaman ini mencakup seluruh anggota keluarga
                        yang terdaftar dalam Kartu Keluarga yang sama.
                        Anda hanya dapat melihat data kesehatan dari
                        anggota keluarga dalam KK Anda.

                    </div>

                </div>


                <!-- =================================================
                 STATISTIK
                 ================================================= -->

                <div class="health-stats">


                    <div class="health-stat-card">

                        <div class="health-stat-icon blue">
                            🩺
                        </div>

                        <div>

                            <div class="health-stat-label">
                                Total Pemeriksaan Keluarga
                            </div>

                            <div class="health-stat-value">
                                <?= number_format($total_pemeriksaan) ?>
                            </div>

                            <div class="health-stat-small">
                                seluruh anggota KK
                            </div>

                        </div>

                    </div>


                    <div class="health-stat-card">

                        <div class="health-stat-icon green">
                            👨‍👩‍👧‍👦
                        </div>

                        <div>

                            <div class="health-stat-label">
                                Anggota Sudah Diperiksa
                            </div>

                            <div class="health-stat-value">
                                <?= number_format($anggota_diperiksa) ?>
                            </div>

                            <div class="health-stat-small">
                                dari <?= number_format($total_anggota) ?>
                                anggota keluarga
                            </div>

                        </div>

                    </div>


                    <div class="health-stat-card">

                        <div class="health-stat-icon orange">
                            ⚠️
                        </div>

                        <div>

                            <div class="health-stat-label">
                                Perlu Perhatian
                            </div>

                            <div class="health-stat-value">
                                <?= number_format($total_alert) ?>
                            </div>

                            <div class="health-stat-small">

                                <?php if ($pemeriksaan_terakhir): ?>

                                    Terakhir:
                                    <?= e(
                                        formatTanggalIndonesia(
                                            $pemeriksaan_terakhir
                                        )
                                    ) ?>

                                <?php else: ?>

                                    Belum ada pemeriksaan

                                <?php endif; ?>

                            </div>

                        </div>

                    </div>


                </div>


                <!-- =================================================
                 ANGGOTA KELUARGA
                 ================================================= -->

                <div class="family-panel">

                    <div class="family-panel-header">

                        <div>

                            <div class="family-panel-title">
                                Anggota Keluarga
                            </div>

                            <div class="family-panel-subtitle">
                                Anggota KK yang dapat ditampilkan
                                hasil pemeriksaannya
                            </div>

                        </div>

                        <div class="family-count">
                            <?= number_format($total_anggota) ?>
                            Anggota
                        </div>

                    </div>


                    <?php if (!empty($anggota_keluarga)): ?>

                        <div class="family-members">

                            <?php foreach ($anggota_keluarga as $anggota): ?>

                                <?php

                                $anggota_id =
                                    (int) $anggota['id'];

                                $anggota_nama =
                                    $anggota['nama'] ?? 'Warga';

                                $punya_akun =
                                    !empty($anggota['user_id']);

                                ?>

                                <div class="family-member">

                                    <div class="family-member-avatar">
                                        <?= e(
                                            inisialNama(
                                                $anggota_nama
                                            )
                                        ) ?>
                                    </div>

                                    <div>

                                        <div class="family-member-name">
                                            <?= e($anggota_nama) ?>

                                            <?php if (
                                                $anggota_id === $warga_id
                                            ): ?>

                                                <span
                                                    style="
                                                    color:#6366f1;
                                                    font-size:10px;
                                                    font-weight:600;
                                                ">
                                                    (Anda)
                                                </span>

                                            <?php endif; ?>

                                        </div>

                                        <div
                                            class="
                                            family-member-status
                                            <?= $punya_akun
                                                ? 'active'
                                                : ''
                                            ?>
                                        ">

                                            <?= $punya_akun
                                                ? 'Akun warga aktif'
                                                : 'Belum memiliki akun'
                                            ?>

                                        </div>

                                    </div>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <div class="health-empty">

                            <div class="health-empty-icon">
                                👨‍👩‍👧‍👦
                            </div>

                            <div class="health-empty-title">
                                Belum ada anggota keluarga
                            </div>

                            <div class="health-empty-text">
                                Data anggota keluarga belum tersedia.
                            </div>

                        </div>

                    <?php endif; ?>

                </div>


                <!-- =================================================
                 RIWAYAT PEMERIKSAAN
                 ================================================= -->

                <div class="health-history-panel">


                    <div class="health-history-header">

                        <div>

                            <div class="health-history-title">
                                Riwayat Pemeriksaan Keluarga
                            </div>

                            <div class="health-history-subtitle">
                                Maksimal 50 pemeriksaan terbaru
                            </div>

                        </div>

                    </div>


                    <?php if (!empty($riwayat)): ?>


                        <div class="health-table-wrap">

                            <table class="health-table">

                                <thead>

                                    <tr>

                                        <th>
                                            Warga
                                        </th>

                                        <th>
                                            Tanggal
                                        </th>

                                        <th>
                                            Gula Darah
                                        </th>

                                        <th>
                                            Tekanan Darah
                                        </th>

                                        <th>
                                            Tinggi
                                        </th>

                                        <th>
                                            Berat
                                        </th>

                                        <th>
                                            IMT
                                        </th>

                                        <th>
                                            Status
                                        </th>

                                        <th>
                                            Aksi
                                        </th>

                                    </tr>

                                </thead>


                                <tbody>

                                    <?php foreach ($riwayat as $r): ?>

                                        <tr>


                                            <!-- WARGA -->

                                            <td>

                                                <div class="health-member">

                                                    <div
                                                        class="
                                                        health-member-avatar
                                                    ">
                                                        <?= e(
                                                            inisialNama(
                                                                $r['nama_warga']
                                                            )
                                                        ) ?>
                                                    </div>

                                                    <div
                                                        class="
                                                        health-member-name
                                                    ">
                                                        <?= e(
                                                            $r['nama_warga']
                                                        ) ?>
                                                    </div>

                                                </div>

                                            </td>


                                            <!-- TANGGAL -->

                                            <td>

                                                <div class="health-date">

                                                    <?= e(
                                                        formatTanggalIndonesia(
                                                            $r['tanggal_pemeriksaan']
                                                        )
                                                    ) ?>

                                                </div>

                                                <div
                                                    style="
                                                    color:#9ca3af;
                                                    font-size:10px;
                                                    margin-top:3px;
                                                ">
                                                    <?= e(
                                                        formatWaktuIndonesia(
                                                            $r['tanggal_pemeriksaan']
                                                        )
                                                    ) ?>
                                                </div>

                                            </td>


                                            <!-- GULA DARAH -->

                                            <td>

                                                <div class="health-value">

                                                    <?= e(
                                                        $r['gula_darah']
                                                    ) ?>

                                                    mg/dL

                                                </div>

                                                <div
                                                    style="
                                                    color:#9ca3af;
                                                    font-size:10px;
                                                    margin-top:3px;
                                                ">
                                                    <?= e(
                                                        $r['gula_darah_jenis']
                                                    ) ?>
                                                </div>

                                            </td>


                                            <!-- TEKANAN DARAH -->

                                            <td>

                                                <div class="health-value">

                                                    <?= e(
                                                        $r['tekanan_sistolik']
                                                    ) ?>

                                                    /

                                                    <?= e(
                                                        $r['tekanan_diastolik']
                                                    ) ?>

                                                    mmHg

                                                </div>

                                            </td>


                                            <!-- TINGGI -->

                                            <td>

                                                <?= e(
                                                    $r['tinggi_badan_cm']
                                                ) ?>

                                                cm

                                            </td>


                                            <!-- BERAT -->

                                            <td>

                                                <?= e(
                                                    $r['berat_badan_kg']
                                                ) ?>

                                                kg

                                            </td>


                                            <!-- IMT -->

                                            <td>

                                                <?php

                                                $imt =
                                                    $r['imt'];

                                                if (
                                                    $imt !== null &&
                                                    $imt !== ''
                                                ) {

                                                    echo e(
                                                        number_format(
                                                            (float) $imt,
                                                            1,
                                                            ',',
                                                            '.'
                                                        )
                                                    );
                                                } else {

                                                    echo '-';
                                                }

                                                ?>

                                            </td>


                                            <!-- STATUS -->

                                            <td>

                                                <span
                                                    class="
                                                    status-badge
                                                    <?= e(
                                                        classStatusPemeriksaan(
                                                            $r['status_alert']
                                                        )
                                                    ) ?>
                                                ">

                                                    <?= e(
                                                        labelStatusPemeriksaan(
                                                            $r['status_alert']
                                                        )
                                                    ) ?>

                                                </span>

                                            </td>


                                            <!-- AKSI -->

                                            <td>

                                                <a
                                                    href="
                                                    kesehatan_hasil.php?id=<?= (int) $r['id'] ?>
                                                "
                                                    class="btn-health">
                                                    👁️
                                                    <span>
                                                        Lihat Hasil
                                                    </span>
                                                </a>

                                            </td>


                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>


                    <?php else: ?>


                        <div class="health-empty">

                            <div class="health-empty-icon">
                                🩺
                            </div>

                            <div class="health-empty-title">
                                Belum ada pemeriksaan kesehatan
                            </div>

                            <div class="health-empty-text">
                                Belum terdapat riwayat pemeriksaan
                                kesehatan untuk anggota keluarga ini.
                            </div>

                        </div>


                    <?php endif; ?>


                </div>


            </div>

        </main>

    </div>


    <!-- =========================================================
     MOBILE SIDEBAR
     ========================================================= -->

    <script>
        const menuToggle =
            document.getElementById('menuToggle');

        const sidebar =
            document.getElementById('sidebar');

        const overlay =
            document.getElementById('overlay');


        if (
            menuToggle &&
            sidebar &&
            overlay
        ) {

            menuToggle.addEventListener(
                'click',
                function() {

                    sidebar.classList.toggle('open');

                    overlay.classList.toggle('show');

                }
            );


            overlay.addEventListener(
                'click',
                function() {

                    sidebar.classList.remove('open');

                    overlay.classList.remove('show');

                }
            );

        }
    </script>


</body>

</html>