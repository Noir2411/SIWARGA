<?php

session_start();

require_once __DIR__ . '/../../CONFIG/auth.php';

wajib_role('super_admin', 'admin');

global $pdo;


/* IDENTITAS USER */

$nama_user = $_SESSION['username'] ?? 'Admin';
$role_user = $_SESSION['role'] ?? 'admin';

if ($role_user === 'super_admin') {
    $label_role = 'Super Admin';
} else {
    $label_role = 'Admin';
}


/* HELPER */

function e($value): string
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}


/* VALIDASI ID PEMERIKSAAN */

if (
    !isset($_GET['id']) ||
    !ctype_digit((string)$_GET['id']) ||
    (int)$_GET['id'] <= 0
) {
    header('Location: kesehatan.php');
    exit;
}

$pemeriksaan_id = (int)$_GET['id'];


/* AMBIL DATA HASIL PEMERIKSAAN */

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
        kp.diperiksa_oleh,
        kp.consent_diberikan,
        kp.consent_at,
        kp.catatan,
        w.nama AS nama_warga,
        w.kk_id,
        k.no_kk,
        k.alamat,
        k.blok
    FROM kesehatan_pemeriksaan kp
    INNER JOIN warga w
        ON w.id = kp.warga_id
    LEFT JOIN kartu_keluarga k
        ON k.id = w.kk_id
    WHERE kp.id = ?
    LIMIT 1
");

$stmt->execute([
    $pemeriksaan_id
]);

$hasil = $stmt->fetch(PDO::FETCH_ASSOC);


/* JIKA DATA TIDAK DITEMUKAN */

if (!$hasil) {

    $_SESSION['flash'] = [
        'tipe'  => 'err',
        'pesan' => 'Data hasil pemeriksaan tidak ditemukan.'
    ];

    header('Location: kesehatan.php');
    exit;
}


/* FORMAT TANGGAL */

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
        . $bulan[(int)date('n', $timestamp)]
        . ' '
        . date('Y', $timestamp)
        . ' • '
        . date('H:i', $timestamp)
        . ' WIB';
}


/* STATUS PEMERIKSAAN */

$status_alert = $hasil['status_alert'] ?? 'NORMAL';

if ($status_alert === 'DI_LUAR_RENTANG') {

    $status_label = 'Di Luar Rentang';
    $status_class = 'status-alert';
    $status_icon = '⚠️';
} else {

    $status_label = 'Normal';
    $status_class = 'status-normal';
    $status_icon = '✓';
}


/* ANALISIS TEKANAN DARAH */

$sistolik = (float)$hasil['tekanan_sistolik'];
$diastolik = (float)$hasil['tekanan_diastolik'];

if (
    $sistolik >= 140 ||
    $diastolik >= 90
) {

    $td_label = 'Bahaya';
    $td_class = 'status-danger';
} elseif (
    $sistolik >= 120 ||
    $diastolik >= 80
) {

    $td_label = 'Waspada';
    $td_class = 'status-warning';
} else {

    $td_label = 'Normal';
    $td_class = 'status-good';
}


/* ANALISIS GULA DARAH */

$gula = (float)$hasil['gula_darah'];

$jenis_gula = strtoupper(
    (string)$hasil['gula_darah_jenis']
);

if ($jenis_gula === 'PUASA') {

    if ($gula >= 126) {

        $gd_label = 'Bahaya';
        $gd_class = 'status-danger';
    } elseif ($gula >= 100) {

        $gd_label = 'Waspada';
        $gd_class = 'status-warning';
    } else {

        $gd_label = 'Normal';
        $gd_class = 'status-good';
    }
} else {

    if ($gula >= 200) {

        $gd_label = 'Bahaya';
        $gd_class = 'status-danger';
    } elseif ($gula >= 140) {

        $gd_label = 'Waspada';
        $gd_class = 'status-warning';
    } else {

        $gd_label = 'Normal';
        $gd_class = 'status-good';
    }
}


/* ANALISIS IMT */

$imt = (float)$hasil['imt'];

if ($imt < 17) {

    $imt_label = 'Bahaya';
    $imt_class = 'status-danger';
} elseif ($imt < 18.5) {

    $imt_label = 'Waspada';
    $imt_class = 'status-warning';
} elseif ($imt <= 24.99) {

    $imt_label = 'Normal';
    $imt_class = 'status-good';
} elseif ($imt <= 27) {

    $imt_label = 'Waspada';
    $imt_class = 'status-warning';
} else {

    $imt_label = 'Bahaya';
    $imt_class = 'status-danger';
}


/* KESIMPULAN */

$alert_detail = trim(
    (string)($hasil['alert_detail'] ?? '')
);

if ($status_alert === 'DI_LUAR_RENTANG') {

    $kesimpulan_title =
        'Terdapat nilai yang perlu diperhatikan';

    $kesimpulan_text =
        'Hasil pemeriksaan menunjukkan terdapat satu atau lebih '
        . 'parameter yang berada di luar rentang normal berdasarkan '
        . 'aturan skrining SIWARGA.';
} else {

    $kesimpulan_title =
        'Hasil pemeriksaan dalam rentang normal';

    $kesimpulan_text =
        'Parameter pemeriksaan yang dicatat berada dalam rentang '
        . 'normal berdasarkan aturan skrining SIWARGA.';
}


/* STATUS CONSENT */

$consent_status =
    ((int)$hasil['consent_diberikan'] === 1)
    ? 'Persetujuan diberikan'
    : 'Persetujuan tidak tercatat';

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Hasil Pemeriksaan — SIWARGA
    </title>

    <link
        rel="stylesheet"
        href="../../ASSETS/dashboard.css">

    <style>
        /* HEALTH RESULT PAGE */

        .result-page {
            max-width: 1200px;
            margin: 0 auto;
        }


        /* RESULT HERO */

        .result-hero {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            padding: 24px;
            margin-bottom: 20px;
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            box-shadow:
                0 2px 8px rgba(15, 23, 42, .04);
        }

        .result-hero-left {
            display: flex;
            align-items: center;
            gap: 16px;
            min-width: 0;
        }

        .result-icon {
            width: 54px;
            height: 54px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 auto;
            border-radius: 14px;
            background: #eef2ff;
            font-size: 26px;
        }

        .result-hero-title {
            min-width: 0;
        }

        .result-hero-title h2 {
            margin: 0 0 5px;
            font-size: 20px;
            color: #111827;
        }

        .result-hero-title p {
            margin: 0;
            color: #6b7280;
            font-size: 12px;
            line-height: 1.5;
        }

        .result-status {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 9px 14px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .status-normal {
            background: #dcfce7;
            color: #166534;
        }

        .status-alert {
            background: #fee2e2;
            color: #991b1b;
        }


        /* GRID */

        .result-grid {
            display: grid;
            grid-template-columns:
                minmax(0, 1.35fr) minmax(300px, .65fr);
            gap: 20px;
            margin-bottom: 20px;
        }


        /* PANEL */

        .result-panel {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            overflow: hidden;
            box-shadow:
                0 2px 8px rgba(15, 23, 42, .04);
        }

        .result-panel-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            padding: 18px 20px;
            border-bottom: 1px solid #f1f5f9;
        }

        .result-panel-header h3 {
            margin: 0;
            font-size: 15px;
            color: #111827;
        }

        .result-panel-header span {
            color: #6b7280;
            font-size: 11px;
        }

        .result-panel-body {
            padding: 20px;
        }


        /* IDENTITAS */

        .identity-grid {
            display: grid;
            grid-template-columns:
                repeat(2, minmax(0, 1fr));
            gap: 14px;
        }

        .identity-item {
            padding: 13px 14px;
            background: #f8fafc;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
        }

        .identity-item.full {
            grid-column: 1 / -1;
        }

        .identity-label {
            margin-bottom: 5px;
            color: #64748b;
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .03em;
        }

        .identity-value {
            color: #111827;
            font-size: 13px;
            font-weight: 700;
            line-height: 1.5;
            word-break: break-word;
        }


        /* PARAMETER GRID */

        .parameter-grid {
            display: grid;
            grid-template-columns:
                repeat(3, minmax(0, 1fr));
            gap: 14px;
        }

        .parameter-card {
            padding: 17px;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            background: #fff;
        }

        .parameter-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 13px;
        }

        .parameter-icon {
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            background: #f1f5f9;
            font-size: 17px;
        }

        .parameter-label {
            margin: 0;
            color: #64748b;
            font-size: 11px;
            line-height: 1.4;
        }

        .parameter-value {
            margin: 5px 0 0;
            color: #111827;
            font-size: 22px;
            font-weight: 800;
            line-height: 1.2;
        }

        .parameter-unit {
            color: #64748b;
            font-size: 10px;
            font-weight: 500;
        }

        .parameter-status {
            display: inline-flex;
            margin-top: 13px;
            padding: 5px 9px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 700;
        }

        .status-good {
            background: #dcfce7;
            color: #166534;
        }

        .status-warning {
            background: #fef3c7;
            color: #92400e;
        }

        .status-danger {
            background: #fee2e2;
            color: #991b1b;
        }


        /* KESIMPULAN */

        .conclusion {
            padding: 17px;
            border-radius: 11px;
            border: 1px solid #e5e7eb;
            background: #f8fafc;
            margin-bottom: 15px;
        }

        .conclusion.alert {
            background: #fff7ed;
            border-color: #fed7aa;
        }

        .conclusion.normal {
            background: #f0fdf4;
            border-color: #bbf7d0;
        }

        .conclusion-title {
            margin: 0 0 7px;
            font-size: 14px;
            font-weight: 800;
            color: #111827;
        }

        .conclusion-text {
            margin: 0;
            color: #4b5563;
            font-size: 12px;
            line-height: 1.65;
        }


        /* ALERT DETAIL */

        .alert-detail {
            padding: 15px;
            border-radius: 10px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
            font-size: 12px;
            line-height: 1.6;
        }

        .alert-detail strong {
            display: block;
            margin-bottom: 5px;
            font-size: 12px;
        }


        /* CATATAN */

        .note-box {
            padding: 15px;
            border-radius: 10px;
            background: #f8fafc;
            border: 1px solid #e5e7eb;
            color: #4b5563;
            font-size: 12px;
            line-height: 1.65;
            white-space: pre-wrap;
        }


        /* META */

        .meta-list {
            display: flex;
            flex-direction: column;
            gap: 0;
        }

        .meta-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 15px;
            padding: 12px 0;
            border-bottom: 1px solid #f1f5f9;
        }

        .meta-row:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }

        .meta-row:first-child {
            padding-top: 0;
        }

        .meta-label {
            color: #64748b;
            font-size: 11px;
        }

        .meta-value {
            color: #374151;
            font-size: 11px;
            font-weight: 700;
            text-align: right;
        }


        /* NOTICE */

        .medical-notice {
            margin-top: 16px;
            padding: 14px;
            border-radius: 10px;
            background: #fff7ed;
            border: 1px solid #fed7aa;
            color: #9a3412;
            font-size: 11px;
            line-height: 1.6;
        }


        /* ACTION */

        .result-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
        }

        .btn-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 10px 15px;
            border-radius: 9px;
            border: 1px solid #d1d5db;
            background: #fff;
            color: #374151;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }

        .btn-secondary:hover {
            background: #f8fafc;
        }

        .btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 10px 16px;
            border: none;
            border-radius: 9px;
            background: #4f46e5;
            color: #fff;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
        }

        .btn-primary:hover {
            background: #4338ca;
        }


        /* RESPONSIVE */

        @media (max-width: 1000px) {

            .result-grid {
                grid-template-columns: 1fr;
            }

            .parameter-grid {
                grid-template-columns:
                    repeat(3, minmax(0, 1fr));
            }
        }


        @media (max-width: 750px) {

            .result-hero {
                flex-direction: column;
                align-items: flex-start;
            }

            .result-status {
                align-self: flex-start;
            }

            .parameter-grid {
                grid-template-columns: 1fr;
            }

            .identity-grid {
                grid-template-columns: 1fr;
            }

            .identity-item.full {
                grid-column: auto;
            }

            .result-actions {
                flex-direction: column-reverse;
                align-items: stretch;
            }

            .result-actions a,
            .result-actions button {
                width: 100%;
                box-sizing: border-box;
            }
        }


        /* PRINT */

        @media print {

            body {
                background: #fff !important;
            }

            .sidebar,
            .overlay,
            .topbar,
            .result-actions {
                display: none !important;
            }

            .main {
                margin: 0 !important;
                width: 100% !important;
            }

            .content {
                padding: 0 !important;
            }

            .result-page {
                max-width: none;
                margin: 0;
            }

            .result-panel,
            .result-hero {
                box-shadow: none;
                border: 1px solid #d1d5db;
            }

            .result-grid {
                grid-template-columns: 1fr 1fr;
            }
        }
    </style>

</head>


<body>

    <div class="layout">

        <!-- SIDEBAR -->

        <aside
            class="sidebar"
            id="sidebar">

            <div class="sidebar-brand">

                <span class="brand-icon">
                    🏘️
                </span>

                <span class="brand-text">
                    SIWARGA
                </span>

            </div>


            <nav class="sidebar-nav">

                <a
                    href="dashboard.php"
                    class="nav-item">
                    <span>
                        📊
                    </span>
                    Dashboard
                </a>


                <a
                    href="data-warga.php"
                    class="nav-item">
                    <span>
                        👪
                    </span>
                    Data Warga
                </a>


                <a
                    href="iuran.php"
                    class="nav-item">
                    <span>
                        💰
                    </span>
                    Iuran Warga
                </a>


                <a
                    href="kesehatan.php"
                    class="nav-item active">
                    <span>
                        🩺
                    </span>
                    Cek Kesehatan
                </a>


                <a
                    href="#"
                    class="nav-item">
                    <span>
                        🗑️
                    </span>
                    Pembuangan Sampah
                </a>


                <a
                    href="#"
                    class="nav-item">
                    <span>
                        📮
                    </span>
                    Pengaduan
                </a>


                <a
                    href="#"
                    class="nav-item">
                    <span>
                        📢
                    </span>
                    Pengumuman
                </a>


                <a
                    href="manajemen-pengguna.php"
                    class="nav-item">
                    <span>
                        ⚙️
                    </span>
                    Manajemen Pengguna
                </a>

            </nav>


            <div class="sidebar-footer">

                <a
                    href="<?= e(
                                function_exists('url')
                                    ? url(LOGOUT_PATH)
                                    : '../logout.php'
                            ) ?>"
                    class="nav-item logout">
                    <span>
                        🚪
                    </span>
                    Logout
                </a>

            </div>

        </aside>


        <!-- MOBILE OVERLAY -->

        <div
            class="overlay"
            id="overlay"></div>


        <!-- MAIN -->

        <div class="main">


            <!-- TOPBAR -->

            <header class="topbar">

                <button
                    class="menu-toggle"
                    id="menuToggle"
                    aria-label="Buka menu">
                    ☰
                </button>


                <div class="topbar-title">

                    <h1>
                        Hasil Pemeriksaan
                    </h1>

                    <p>
                        Detail hasil pemeriksaan kesehatan warga
                    </p>

                </div>


                <div class="topbar-user">

                    <span class="user-role">
                        <?= e($label_role) ?>
                    </span>


                    <div class="avatar">
                        <?= e(
                            strtoupper(
                                substr(
                                    $nama_user,
                                    0,
                                    1
                                )
                            )
                        ) ?>
                    </div>


                    <span class="user-name">
                        <?= e($nama_user) ?>
                    </span>

                </div>

            </header>


            <!-- CONTENT -->

            <main class="content">

                <div class="result-page">


                    <!-- HERO HASIL -->

                    <section class="result-hero">

                        <div class="result-hero-left">

                            <div class="result-icon">
                                🩺
                            </div>


                            <div class="result-hero-title">

                                <h2>
                                    Hasil Pemeriksaan Kesehatan
                                </h2>

                                <p>

                                    <?= e(
                                        $hasil['nama_warga']
                                    ) ?>

                                    •

                                    <?= e(
                                        formatTanggalIndonesia(
                                            $hasil['tanggal_pemeriksaan']
                                        )
                                    ) ?>

                                </p>

                            </div>

                        </div>


                        <div
                            class="result-status <?= e($status_class) ?>">

                            <?= e($status_icon) ?>

                            <?= e($status_label) ?>

                        </div>

                    </section>


                    <!-- IDENTITAS + META -->

                    <section class="result-grid">


                        <!-- IDENTITAS -->

                        <div class="result-panel">

                            <div class="result-panel-header">

                                <h3>
                                    Identitas Warga
                                </h3>

                                <span>
                                    Data warga yang diperiksa
                                </span>

                            </div>


                            <div class="result-panel-body">

                                <div class="identity-grid">


                                    <div class="identity-item">

                                        <div class="identity-label">
                                            Nama Lengkap
                                        </div>

                                        <div class="identity-value">
                                            <?= e(
                                                $hasil['nama_warga']
                                            ) ?>
                                        </div>

                                    </div>


                                    <div class="identity-item">

                                        <div class="identity-label">
                                            ID Warga
                                        </div>

                                        <div class="identity-value">
                                            #<?= (int)$hasil['warga_id'] ?>
                                        </div>

                                    </div>


                                    <div class="identity-item">

                                        <div class="identity-label">
                                            Nomor KK
                                        </div>

                                        <div class="identity-value">
                                            <?= e(
                                                $hasil['no_kk'] ?? '-'
                                            ) ?>
                                        </div>

                                    </div>


                                    <div class="identity-item">

                                        <div class="identity-label">
                                            Blok
                                        </div>

                                        <div class="identity-value">
                                            <?= e(
                                                $hasil['blok'] ?? '-'
                                            ) ?>
                                        </div>

                                    </div>


                                    <div class="identity-item full">

                                        <div class="identity-label">
                                            Alamat
                                        </div>

                                        <div class="identity-value">
                                            <?= e(
                                                $hasil['alamat'] ?? '-'
                                            ) ?>
                                        </div>

                                    </div>


                                    <div class="identity-item full">

                                        <div class="identity-label">
                                            Tanggal Pemeriksaan
                                        </div>

                                        <div class="identity-value">
                                            <?= e(
                                                formatTanggalIndonesia(
                                                    $hasil['tanggal_pemeriksaan']
                                                )
                                            ) ?>
                                        </div>

                                    </div>

                                </div>

                            </div>

                        </div>


                        <!-- INFORMASI PEMERIKSAAN -->

                        <div class="result-panel">

                            <div class="result-panel-header">

                                <h3>
                                    Informasi Pemeriksaan
                                </h3>

                            </div>


                            <div class="result-panel-body">

                                <div class="meta-list">


                                    <div class="meta-row">

                                        <span class="meta-label">
                                            ID Pemeriksaan
                                        </span>

                                        <span class="meta-value">
                                            #<?= (int)$hasil['id'] ?>
                                        </span>

                                    </div>


                                    <div class="meta-row">

                                        <span class="meta-label">
                                            Diperiksa Oleh
                                        </span>

                                        <span class="meta-value">
                                            <?= e(
                                                $hasil['diperiksa_oleh']
                                                    ?? '-'
                                            ) ?>
                                        </span>

                                    </div>


                                    <div class="meta-row">

                                        <span class="meta-label">
                                            Persetujuan
                                        </span>

                                        <span class="meta-value">
                                            <?= e(
                                                $consent_status
                                            ) ?>
                                        </span>

                                    </div>


                                    <div class="meta-row">

                                        <span class="meta-label">
                                            Waktu Persetujuan
                                        </span>

                                        <span class="meta-value">

                                            <?= e(
                                                $hasil['consent_at']
                                                    ? formatTanggalIndonesia(
                                                        $hasil['consent_at']
                                                    )
                                                    : '-'
                                            ) ?>

                                        </span>

                                    </div>


                                    <div class="meta-row">

                                        <span class="meta-label">
                                            Status
                                        </span>

                                        <span class="meta-value">
                                            <?= e(
                                                $status_label
                                            ) ?>
                                        </span>

                                    </div>


                                </div>


                                <div class="medical-notice">

                                    <strong>
                                        ⚕️ Catatan penting
                                    </strong>

                                    <br><br>

                                    Hasil pemeriksaan dan skrining
                                    SIWARGA merupakan informasi awal
                                    dan bukan diagnosis medis.
                                    Keputusan klinis tetap berada pada
                                    tenaga kesehatan.

                                </div>

                            </div>

                        </div>

                    </section>


                    <!-- PARAMETER PEMERIKSAAN -->

                    <section class="result-panel">

                        <div class="result-panel-header">

                            <h3>
                                Hasil Parameter Pemeriksaan
                            </h3>

                            <span>
                                Ringkasan hasil pengukuran
                            </span>

                        </div>


                        <div class="result-panel-body">

                            <div class="parameter-grid">


                                <!-- TEKANAN DARAH -->

                                <div class="parameter-card">

                                    <div class="parameter-top">

                                        <div>

                                            <p class="parameter-label">
                                                Tekanan Darah
                                            </p>

                                            <div class="parameter-value">

                                                <?= e(
                                                    $hasil['tekanan_sistolik']
                                                ) ?>

                                                /

                                                <?= e(
                                                    $hasil['tekanan_diastolik']
                                                ) ?>

                                                <span class="parameter-unit">
                                                    mmHg
                                                </span>

                                            </div>

                                        </div>


                                        <div class="parameter-icon">
                                            🩸
                                        </div>

                                    </div>


                                    <span
                                        class="parameter-status <?= e($td_class) ?>">
                                        <?= e($td_label) ?>
                                    </span>

                                </div>


                                <!-- GULA DARAH -->

                                <div class="parameter-card">

                                    <div class="parameter-top">

                                        <div>

                                            <p class="parameter-label">
                                                Gula Darah
                                            </p>

                                            <div class="parameter-value">

                                                <?= e(
                                                    $hasil['gula_darah']
                                                ) ?>

                                                <span class="parameter-unit">
                                                    mg/dL
                                                </span>

                                            </div>

                                        </div>


                                        <div class="parameter-icon">
                                            🧪
                                        </div>

                                    </div>


                                    <div
                                        style="
                                            color:#64748b;
                                            font-size:10px;
                                            margin-top:-5px;
                                        ">

                                        <?= e(
                                            $jenis_gula === 'PUASA'
                                                ? 'Gula Darah Puasa'
                                                : 'Gula Darah Sewaktu'
                                        ) ?>

                                    </div>


                                    <span
                                        class="parameter-status <?= e($gd_class) ?>">
                                        <?= e($gd_label) ?>
                                    </span>

                                </div>


                                <!-- IMT -->

                                <div class="parameter-card">

                                    <div class="parameter-top">

                                        <div>

                                            <p class="parameter-label">
                                                IMT / BMI
                                            </p>

                                            <div class="parameter-value">

                                                <?= e(
                                                    number_format(
                                                        $imt,
                                                        2
                                                    )
                                                ) ?>

                                            </div>

                                        </div>


                                        <div class="parameter-icon">
                                            ⚖️
                                        </div>

                                    </div>


                                    <div
                                        style="
                                            color:#64748b;
                                            font-size:10px;
                                            margin-top:-5px;
                                        ">

                                        <?= e(
                                            $hasil['berat_badan_kg']
                                        ) ?>

                                        kg

                                        •

                                        <?= e(
                                            $hasil['tinggi_badan_cm']
                                        ) ?>

                                        cm

                                    </div>


                                    <span
                                        class="parameter-status <?= e($imt_class) ?>">
                                        <?= e($imt_label) ?>
                                    </span>

                                </div>


                            </div>

                        </div>

                    </section>


                    <!-- KESIMPULAN -->

                    <section
                        class="result-panel"
                        style="margin-top:20px;">

                        <div class="result-panel-header">

                            <h3>
                                Kesimpulan Pemeriksaan
                            </h3>

                        </div>


                        <div class="result-panel-body">

                            <div
                                class="conclusion <?= $status_alert === 'DI_LUAR_RENTANG'
                                                        ? 'alert'
                                                        : 'normal'
                                                    ?>">

                                <h4 class="conclusion-title">

                                    <?= e(
                                        $kesimpulan_title
                                    ) ?>

                                </h4>


                                <p class="conclusion-text">

                                    <?= e(
                                        $kesimpulan_text
                                    ) ?>

                                </p>

                            </div>


                            <?php if ($alert_detail !== ''): ?>

                                <div class="alert-detail">

                                    <strong>
                                        ⚠️ Detail perhatian
                                    </strong>

                                    <?= e(
                                        $alert_detail
                                    ) ?>

                                </div>

                            <?php endif; ?>

                        </div>

                    </section>


                    <!-- CATATAN -->

                    <?php if (
                        trim(
                            (string)$hasil['catatan']
                        ) !== ''
                    ): ?>

                        <section
                            class="result-panel"
                            style="margin-top:20px;">

                            <div class="result-panel-header">

                                <h3>
                                    Catatan Pemeriksaan
                                </h3>

                            </div>


                            <div class="result-panel-body">

                                <div class="note-box">

                                    <?= e(
                                        $hasil['catatan']
                                    ) ?>

                                </div>

                            </div>

                        </section>

                    <?php endif; ?>


                    <!-- ACTION -->

                    <div class="result-actions">

                        <a
                            href="kesehatan.php"
                            class="btn-secondary">
                            ←
                            Kembali ke Cek Kesehatan
                        </a>


                        <a
                            href="kesehatan_riwayat.php"
                            class="btn-secondary">
                            📋
                            Riwayat Kesehatan
                        </a>


                        <button
                            type="button"
                            class="btn-primary"
                            onclick="window.print()">
                            🖨️
                            Cetak Hasil
                        </button>

                    </div>


                </div>

            </main>

        </div>

    </div>


    <script>
        /* SIDEBAR MOBILE */

        const menuToggle =
            document.getElementById(
                'menuToggle'
            );

        const sidebar =
            document.getElementById(
                'sidebar'
            );

        const overlay =
            document.getElementById(
                'overlay'
            );


        if (
            menuToggle &&
            sidebar &&
            overlay
        ) {

            menuToggle.addEventListener(
                'click',
                function() {

                    sidebar.classList.toggle(
                        'open'
                    );

                    overlay.classList.toggle(
                        'show'
                    );

                }
            );


            overlay.addEventListener(
                'click',
                function() {

                    sidebar.classList.remove(
                        'open'
                    );

                    overlay.classList.remove(
                        'show'
                    );

                }
            );

        }
    </script>

</body>

</html>