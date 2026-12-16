<?php

/*
=====================================================
IURAN WARGA - SIWARGA
=====================================================

Lokasi:
PAGES/USER/iuran.php

Akses:
Hanya role warga

Hubungan data:
users.id
    ↓
warga.user_id
    ↓
warga.kk_id
    ↓
kartu_keluarga.id
    ↓
tagihan_iuran

=====================================================
*/

require_once __DIR__ . '/../../CONFIG/auth.php';

/*
=====================================================
CEK ROLE
=====================================================
*/

wajib_role('warga');

/*
=====================================================
AMBIL DATA SESSION
=====================================================
*/

$user_id  = (int)($_SESSION['user_id'] ?? 0);
$username = $_SESSION['username'] ?? 'Warga';
$role     = $_SESSION['role'] ?? 'warga';

/*
=====================================================
VALIDASI SESSION
=====================================================
*/

if ($user_id <= 0) {

    session_unset();
    session_destroy();

    header('Location: ../login.php');
    exit;
}

/*
=====================================================
LOGOUT
=====================================================
*/

if (
    isset($_GET['logout']) &&
    $_GET['logout'] === '1'
) {

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {

        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();

    header('Location: ../login.php');
    exit;
}

/*
=====================================================
AMBIL DATA WARGA YANG LOGIN
=====================================================
*/

$stmt = $pdo->prepare(
    "SELECT
        w.id AS warga_id,
        w.nama,
        w.user_id,
        w.kk_id,
        kk.id AS kartu_keluarga_id,
        kk.no_kk,
        kk.alamat,
        kk.blok
     FROM warga w
     LEFT JOIN kartu_keluarga kk
        ON kk.id = w.kk_id
     WHERE w.user_id = ?
     LIMIT 1"
);

$stmt->execute([$user_id]);

$warga = $stmt->fetch(PDO::FETCH_ASSOC);

/*
=====================================================
STATUS DATA WARGA
=====================================================
*/

$data_warga_tidak_ditemukan = !$warga;

/*
=====================================================
DEFAULT DATA
=====================================================
*/

$tagihan = [];

$total_tagihan = 0;
$total_belum_lunas = 0;
$total_menunggu = 0;
$total_lunas = 0;
$total_ditolak = 0;
$total_nominal = 0;

/*
=====================================================
FILTER
=====================================================
*/

$filter_periode = trim(
    $_GET['periode'] ?? ''
);

$filter_status = trim(
    $_GET['status'] ?? ''
);

/*
=====================================================
JIKA DATA WARGA DITEMUKAN
=====================================================
*/

if (!$data_warga_tidak_ditemukan) {

    /*
    =================================================
    AMBIL TAGIHAN MILIK KK WARGA
    =================================================
    */

    $sql = "
        SELECT
            t.id,
            t.periode,
            t.nominal,
            t.status,
            t.created_at,
            ji.nama AS jenis_iuran,
            kk.no_kk,
            kk.alamat,
            kk.blok
        FROM tagihan_iuran t
        INNER JOIN kartu_keluarga kk
            ON kk.id = t.kk_id
        INNER JOIN jenis_iuran ji
            ON ji.id = t.jenis_iuran_id
        WHERE t.kk_id = ?
    ";

    $params = [
        (int)$warga['kk_id']
    ];

    /*
    =================================================
    FILTER PERIODE
    =================================================
    */

    if ($filter_periode !== '') {

        if (
            preg_match(
                '/^\d{4}-\d{2}$/',
                $filter_periode
            )
        ) {

            $sql .= "
                AND t.periode = ?
            ";

            $params[] = $filter_periode;
        }
    }

    /*
    =================================================
    FILTER STATUS
    =================================================
    */

    $status_valid = [
        'BELUM_LUNAS',
        'MENUNGGU_VERIFIKASI',
        'LUNAS',
        'DITOLAK'
    ];

    if (
        $filter_status !== '' &&
        in_array(
            $filter_status,
            $status_valid,
            true
        )
    ) {

        $sql .= "
            AND t.status = ?
        ";

        $params[] = $filter_status;
    }

    /*
    =================================================
    URUTKAN
    =================================================
    */

    $sql .= "
        ORDER BY
            t.periode DESC,
            t.created_at DESC,
            t.id DESC
    ";

    /*
    =================================================
    EXECUTE
    =================================================
    */

    $stmtTagihan = $pdo->prepare($sql);

    $stmtTagihan->execute($params);

    $tagihan = $stmtTagihan->fetchAll(
        PDO::FETCH_ASSOC
    );

    /*
    =================================================
    HITUNG STATISTIK
    =================================================
    */

    foreach ($tagihan as $item) {

        $nominal =
            (float)$item['nominal'];

        $total_tagihan++;

        $total_nominal += $nominal;

        switch ($item['status']) {

            case 'BELUM_LUNAS':

                $total_belum_lunas++;

                break;

            case 'MENUNGGU_VERIFIKASI':

                $total_menunggu++;

                break;

            case 'LUNAS':

                $total_lunas++;

                break;

            case 'DITOLAK':

                $total_ditolak++;

                break;
        }
    }
}

/*
=====================================================
FUNGSI HELPER
=====================================================
*/

function e($value): string
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

function rupiah($angka): string
{
    return 'Rp ' .
        number_format(
            (float)$angka,
            0,
            ',',
            '.'
        );
}

function inisialNama($nama): string
{
    $nama = trim((string)$nama);

    if ($nama === '') {
        return 'W';
    }

    $kata = preg_split(
        '/\s+/',
        $nama
    );

    $hasil = strtoupper(
        substr(
            $kata[0],
            0,
            1
        )
    );

    if (count($kata) > 1) {

        $hasil .= strtoupper(
            substr(
                end($kata),
                0,
                1
            )
        );
    }

    return $hasil;
}

function labelStatus($status): string
{
    switch ($status) {

        case 'BELUM_LUNAS':

            return 'Belum Lunas';

        case 'MENUNGGU_VERIFIKASI':

            return 'Menunggu Verifikasi';

        case 'LUNAS':

            return 'Lunas';

        case 'DITOLAK':

            return 'Ditolak';

        default:

            return $status ?: '-';
    }
}

function classStatus($status): string
{
    switch ($status) {

        case 'BELUM_LUNAS':

            return 'status-belum';

        case 'MENUNGGU_VERIFIKASI':

            return 'status-menunggu';

        case 'LUNAS':

            return 'status-lunas';

        case 'DITOLAK':

            return 'status-ditolak';

        default:

            return 'status-default';
    }
}

/*
=====================================================
DATA TAMPILAN
=====================================================
*/

$nama_tampilan =
    $warga['nama']
    ?? $username;

$avatar =
    inisialNama(
        $nama_tampilan
    );

?>

<!DOCTYPE html>

<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Iuran Warga — SIWARGA
    </title>

    <!-- CSS UTAMA PROJECT -->

    <link
        rel="stylesheet"
        href="../../ASSETS/dashboard.css">

    <style>
        /*
        =================================================
        IURAN WARGA
        =================================================
        */

        .welcome-card {

            background:
                linear-gradient(135deg,
                    #4f46e5,
                    #6366f1);

            color: #fff;

            border-radius: 16px;

            padding: 25px;

            margin-bottom: 22px;

            box-shadow:
                0 8px 24px rgba(0,
                    0,
                    0,
                    .08);
        }

        .welcome-card h2 {

            margin: 0 0 7px;

            font-size: 24px;
        }

        .welcome-card p {

            margin: 0;

            opacity: .9;

            font-size: 14px;

            line-height: 1.6;
        }

        .welcome-avatar {

            width: 52px;

            height: 52px;

            border-radius: 50%;

            display: flex;

            align-items: center;

            justify-content: center;

            background:
                rgba(255,
                    255,
                    255,
                    .2);

            color: #fff;

            font-size: 18px;

            font-weight: 700;

            margin-bottom: 14px;
        }


        /*
        =================================================
        SUMMARY
        =================================================
        */

        .iuran-summary {

            display: grid;

            grid-template-columns:
                repeat(4,
                    minmax(0, 1fr));

            gap: 16px;

            margin-bottom: 22px;
        }

        .summary-card {

            background: #fff;

            border-radius: 14px;

            padding: 19px;

            border:
                1px solid #edf0f5;

            box-shadow:
                0 4px 14px rgba(0,
                    0,
                    0,
                    .04);
        }

        .summary-icon {

            width: 42px;

            height: 42px;

            border-radius: 10px;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 19px;

            margin-bottom: 12px;
        }

        .summary-label {

            margin: 0 0 5px;

            color: #6b7280;

            font-size: 13px;
        }

        .summary-value {

            margin: 0;

            font-size: 20px;

            font-weight: 700;

            color: #111827;
        }

        .icon-purple {
            background: #f0eaff;
        }

        .icon-orange {
            background: #fff2df;
        }

        .icon-blue {
            background: #e8f1ff;
        }

        .icon-green {
            background: #e8f8ef;
        }


        /*
        =================================================
        PANEL
        =================================================
        */

        .iuran-panel {

            background: #fff;

            border-radius: 14px;

            border:
                1px solid #edf0f5;

            box-shadow:
                0 4px 14px rgba(0,
                    0,
                    0,
                    .04);

            overflow: hidden;
        }

        .iuran-panel-header {

            display: flex;

            justify-content:
                space-between;

            align-items: center;

            gap: 15px;

            padding: 18px 20px;

            border-bottom:
                1px solid #edf0f5;
        }

        .iuran-panel-title h3 {

            margin: 0 0 4px;

            font-size: 17px;

            color: #111827;
        }

        .iuran-panel-title p {

            margin: 0;

            color: #6b7280;

            font-size: 12px;
        }


        /*
        =================================================
        FILTER
        =================================================
        */

        .filter-box {

            display: flex;

            align-items: center;

            gap: 8px;

            flex-wrap: wrap;
        }

        .filter-box select,
        .filter-box input {

            height: 38px;

            padding:
                0 11px;

            border:
                1px solid #dfe3ea;

            border-radius: 8px;

            background: #fff;

            color: #374151;

            font-size: 13px;

            outline: none;
        }

        .filter-box select:focus,
        .filter-box input:focus {

            border-color: #4f46e5;

            box-shadow:
                0 0 0 3px rgba(79,
                    70,
                    229,
                    .1);
        }

        .btn-filter {

            height: 38px;

            padding:
                0 15px;

            border: none;

            border-radius: 8px;

            background: #4f46e5;

            color: #fff;

            font-size: 13px;

            font-weight: 600;

            cursor: pointer;

            text-decoration: none;

            display: inline-flex;

            align-items: center;

            justify-content: center;
        }

        .btn-filter:hover {

            background: #4338ca;
        }

        .btn-reset {

            height: 38px;

            padding:
                0 14px;

            border:
                1px solid #dfe3ea;

            border-radius: 8px;

            background: #fff;

            color: #4b5563;

            font-size: 13px;

            font-weight: 600;

            text-decoration: none;

            display: inline-flex;

            align-items: center;

            justify-content: center;
        }

        .btn-reset:hover {

            background: #f8fafc;
        }


        /*
        =================================================
        TABLE
        =================================================
        */

        .table-wrap {

            width: 100%;

            overflow-x: auto;

            overflow-y: hidden;

            -webkit-overflow-scrolling:
                touch;
        }

        .iuran-table {

            width: 100%;

            border-collapse:
                collapse;

            min-width: 920px;
        }

        .iuran-table th {

            padding:
                13px 16px;

            text-align: left;

            background: #f8fafc;

            color: #64748b;

            font-size: 12px;

            font-weight: 700;

            border-bottom:
                1px solid #edf0f5;

            white-space: nowrap;
        }

        .iuran-table td {

            padding:
                15px 16px;

            border-bottom:
                1px solid #f1f3f6;

            color: #374151;

            font-size: 13px;

            vertical-align: middle;
        }

        .iuran-table tbody tr:hover {

            background: #fafaff;
        }

        .iuran-table tbody tr:last-child td {

            border-bottom: none;
        }

        .jenis-iuran {

            font-weight: 600;

            color: #111827;
        }

        .periode {

            font-weight: 600;

            color: #4f46e5;

            white-space: nowrap;
        }

        .nominal {

            font-weight: 700;

            color: #111827;

            white-space: nowrap;
        }

        .tanggal {

            color: #6b7280;

            white-space: nowrap;
        }


        /*
        =================================================
        STATUS
        =================================================
        */

        .status-badge {

            display: inline-flex;

            align-items: center;

            gap: 5px;

            padding:
                6px 10px;

            border-radius: 20px;

            font-size: 11px;

            font-weight: 700;

            white-space: nowrap;
        }

        .status-lunas {

            background: #e8f8ef;

            color: #16803c;
        }

        .status-belum {

            background: #fff2df;

            color: #a15c00;
        }

        .status-menunggu {

            background: #e8f1ff;

            color: #2563eb;
        }

        .status-ditolak {

            background: #feecec;

            color: #dc2626;
        }

        .status-default {

            background: #f1f5f9;

            color: #64748b;
        }


        /*
        =================================================
        AKSI PEMBAYARAN
        =================================================
        */

        .iuran-action {

            width: 150px;

            min-width: 150px;

            text-align: center !important;

            white-space: nowrap;
        }

        .iuran-action-wrap {

            display: flex;

            align-items: center;

            justify-content: center;

            gap: 6px;

            width: 100%;
        }

        .iuran-action-btn {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            box-sizing: border-box;

            min-width: 82px;

            height: 34px;

            padding:
                0 10px;

            border-radius: 8px;

            border:
                1px solid transparent;

            font-family: inherit;

            font-size: 12px;

            font-weight: 700;

            line-height: 1;

            text-decoration: none !important;

            white-space: nowrap;

            cursor: pointer;

            transition:
                background .15s ease,
                border-color .15s ease,
                transform .15s ease;
        }

        .iuran-action-btn:hover {

            transform:
                translateY(-1px);
        }

        .iuran-action-pay {

            background: #4f46e5;

            border-color: #4f46e5;

            color: #fff !important;
        }

        .iuran-action-pay:hover {

            background: #4338ca;

            border-color: #4338ca;
        }

        .iuran-action-repay {

            background: #fff2df;

            border-color: #fed7aa;

            color: #a15c00 !important;
        }

        .iuran-action-repay:hover {

            background: #ffedd5;

            border-color: #fdba74;
        }

        .iuran-action-waiting {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            box-sizing: border-box;

            min-width: 110px;

            height: 34px;

            padding:
                0 9px;

            border-radius: 8px;

            background: #e8f1ff;

            color: #2563eb;

            font-size: 11px;

            font-weight: 700;

            line-height: 1.2;

            white-space: nowrap;
        }

        .iuran-action-paid {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            min-width: 70px;

            height: 34px;

            padding:
                0 9px;

            box-sizing: border-box;

            border-radius: 8px;

            background: #e8f8ef;

            color: #16803c;

            font-size: 11px;

            font-weight: 700;

            white-space: nowrap;
        }


        /*
        =================================================
        EMPTY
        =================================================
        */

        .empty-data {

            padding: 55px 25px;

            text-align: center;

            color: #6b7280;
        }

        .empty-icon {

            font-size: 42px;

            margin-bottom: 12px;
        }

        .empty-data h3 {

            margin:
                0 0 7px;

            color: #111827;

            font-size: 17px;
        }

        .empty-data p {

            margin: 0;

            line-height: 1.6;

            font-size: 13px;
        }


        /*
        =================================================
        KK INFO
        =================================================
        */

        .kk-info {

            display: flex;

            align-items: center;

            gap: 8px;

            padding:
                12px 20px;

            background: #fafaff;

            border-bottom:
                1px solid #edf0f5;

            color: #64748b;

            font-size: 12px;
        }

        .kk-info strong {

            color: #374151;
        }


        /*
        =================================================
        RESPONSIVE
        =================================================
        */

        @media (max-width: 1100px) {

            .iuran-summary {

                grid-template-columns:
                    repeat(2,
                        minmax(0,
                            1fr));
            }

            .iuran-panel-header {

                align-items:
                    flex-start;

                flex-direction:
                    column;
            }

            .filter-box {

                width: 100%;
            }
        }

        @media (max-width: 600px) {

            .iuran-summary {

                grid-template-columns:
                    1fr;
            }

            .welcome-card {

                padding: 22px;
            }

            .welcome-card h2 {

                font-size: 21px;
            }

            .filter-box {

                flex-direction:
                    column;

                align-items:
                    stretch;
            }

            .filter-box select,
            .filter-box input,
            .btn-filter,
            .btn-reset {

                width: 100%;
            }

            .kk-info {

                flex-direction:
                    column;

                align-items:
                    flex-start;

                gap: 3px;
            }

            /*
            Tabel tetap menggunakan horizontal
            scroll pada HP agar tidak overlap.
            */

            .table-wrap {

                overflow-x: auto;
            }

            .iuran-table {

                min-width: 920px;
            }

            .iuran-action {

                width: 150px;

                min-width: 150px;
            }
        }
    </style>

</head>

<body>

    <div class="layout">

        <!-- =========================================
             SIDEBAR
             ========================================= -->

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

                <!-- DASHBOARD -->

                <a
                    href="dashboard.php"
                    class="nav-item">
                    <span>📊</span>
                    Dashboard
                </a>


                <!-- PROFIL -->

                <a
                    href="profil.php"
                    class="nav-item">
                    <span>👤</span>
                    Profil Saya
                </a>


                <!-- IURAN -->

                <a
                    href="iuran.php"
                    class="nav-item active">
                    <span>💰</span>
                    Iuran Warga
                </a>


                <!-- KESEHATAN -->

                <a
                    href="#"
                    class="nav-item">
                    <span>🩺</span>
                    Cek Kesehatan
                </a>


                <!-- SAMPAH -->

                <a
                    href="#"
                    class="nav-item">
                    <span>🗑️</span>
                    Pembuangan Sampah
                </a>


                <!-- PENGADUAN -->

                <a
                    href="#"
                    class="nav-item">
                    <span>📮</span>
                    Pengaduan
                </a>


                <!-- PENGUMUMAN -->

                <a
                    href="#"
                    class="nav-item">
                    <span>📢</span>
                    Pengumuman
                </a>

            </nav>


            <div class="sidebar-footer">

                <a
                    href="dashboard.php?logout=1"
                    class="nav-item logout">
                    <span>🚪</span>
                    Logout
                </a>

            </div>

        </aside>


        <div
            class="overlay"
            id="overlay"></div>


        <!-- =========================================
             MAIN
             ========================================= -->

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
                        Iuran Warga
                    </h1>

                    <p>
                        Informasi dan tagihan iuran Anda
                    </p>

                </div>


                <div class="topbar-user">

                    <span class="user-role">
                        Warga
                    </span>

                    <div class="avatar">
                        <?= e($avatar) ?>
                    </div>

                    <span class="user-name">
                        <?= e($nama_tampilan) ?>
                    </span>

                </div>

            </header>


            <!-- =====================================
                 CONTENT
                 ===================================== -->

            <main class="content">


                <?php if ($data_warga_tidak_ditemukan): ?>


                    <!-- DATA WARGA BELUM TERHUBUNG -->

                    <section class="iuran-panel">

                        <div class="empty-data">

                            <div class="empty-icon">
                                👤
                            </div>

                            <h3>
                                Data Warga Belum Terhubung
                            </h3>

                            <p>
                                Akun Anda berhasil login,
                                tetapi data akun belum
                                terhubung dengan data warga.
                                Silakan hubungi Admin atau
                                Super Admin untuk pemeriksaan
                                data.
                            </p>

                        </div>

                    </section>


                <?php else: ?>


                    <!-- =================================
                         WELCOME
                         ================================= -->

                    <section class="welcome-card">

                        <div class="welcome-avatar">

                            <?= e($avatar) ?>

                        </div>

                        <h2>
                            Iuran Warga
                        </h2>

                        <p>

                            Halo
                            <?= e($nama_tampilan) ?>,

                            berikut adalah informasi
                            tagihan iuran untuk
                            Kartu Keluarga Anda.

                        </p>

                    </section>


                    <!-- =================================
                         SUMMARY
                         ================================= -->

                    <section class="iuran-summary">


                        <!-- TOTAL -->

                        <div class="summary-card">

                            <div
                                class="summary-icon icon-purple">
                                💰
                            </div>

                            <p class="summary-label">
                                Total Tagihan
                            </p>

                            <p class="summary-value">
                                <?= (int)$total_tagihan ?>
                            </p>

                        </div>


                        <!-- BELUM LUNAS -->

                        <div class="summary-card">

                            <div
                                class="summary-icon icon-orange">
                                ⏳
                            </div>

                            <p class="summary-label">
                                Belum Lunas
                            </p>

                            <p class="summary-value">
                                <?= (int)$total_belum_lunas ?>
                            </p>

                        </div>


                        <!-- MENUNGGU -->

                        <div class="summary-card">

                            <div
                                class="summary-icon icon-blue">
                                🔍
                            </div>

                            <p class="summary-label">
                                Menunggu Verifikasi
                            </p>

                            <p class="summary-value">
                                <?= (int)$total_menunggu ?>
                            </p>

                        </div>


                        <!-- LUNAS -->

                        <div class="summary-card">

                            <div
                                class="summary-icon icon-green">
                                ✅
                            </div>

                            <p class="summary-label">
                                Lunas
                            </p>

                            <p class="summary-value">
                                <?= (int)$total_lunas ?>
                            </p>

                        </div>

                    </section>


                    <!-- =================================
                         DATA IURAN
                         ================================= -->

                    <section class="iuran-panel">


                        <div class="iuran-panel-header">


                            <div class="iuran-panel-title">

                                <h3>
                                    Daftar Iuran
                                </h3>

                                <p>
                                    Riwayat tagihan iuran
                                    Kartu Keluarga Anda
                                </p>

                            </div>


                            <!-- FILTER -->

                            <form
                                method="GET"
                                class="filter-box">

                                <input
                                    type="month"
                                    name="periode"
                                    value="<?= e(
                                                $filter_periode
                                            ) ?>"
                                    aria-label="Periode">


                                <select
                                    name="status"
                                    aria-label="Status">

                                    <option value="">
                                        Semua Status
                                    </option>


                                    <option
                                        value="BELUM_LUNAS"
                                        <?= $filter_status === 'BELUM_LUNAS'
                                            ? 'selected'
                                            : '' ?>>
                                        Belum Lunas
                                    </option>


                                    <option
                                        value="MENUNGGU_VERIFIKASI"
                                        <?= $filter_status === 'MENUNGGU_VERIFIKASI'
                                            ? 'selected'
                                            : '' ?>>
                                        Menunggu Verifikasi
                                    </option>


                                    <option
                                        value="LUNAS"
                                        <?= $filter_status === 'LUNAS'
                                            ? 'selected'
                                            : '' ?>>
                                        Lunas
                                    </option>


                                    <option
                                        value="DITOLAK"
                                        <?= $filter_status === 'DITOLAK'
                                            ? 'selected'
                                            : '' ?>>
                                        Ditolak
                                    </option>

                                </select>


                                <button
                                    type="submit"
                                    class="btn-filter">
                                    🔎 Filter
                                </button>


                                <?php if (
                                    $filter_periode !== '' ||
                                    $filter_status !== ''
                                ): ?>

                                    <a
                                        href="iuran.php"
                                        class="btn-reset">
                                        Reset
                                    </a>

                                <?php endif; ?>


                            </form>

                        </div>


                        <!-- INFO KK -->

                        <div class="kk-info">

                            <span>
                                🪪 Nomor KK:
                            </span>

                            <strong>
                                <?= e(
                                    $warga['no_kk']
                                        ?: '-'
                                ) ?>
                            </strong>

                            <span>
                                ·
                            </span>

                            <span>
                                Blok:
                            </span>

                            <strong>
                                <?= e(
                                    $warga['blok']
                                        ?: '-'
                                ) ?>
                            </strong>

                        </div>


                        <?php if (empty($tagihan)): ?>


                            <div class="empty-data">

                                <div class="empty-icon">
                                    💰
                                </div>

                                <h3>
                                    Belum Ada Tagihan
                                </h3>

                                <p>
                                    Tidak ada data tagihan
                                    iuran yang ditemukan
                                    untuk Kartu Keluarga
                                    Anda.
                                </p>

                            </div>


                        <?php else: ?>


                            <div class="table-wrap">

                                <table class="iuran-table">


                                    <thead>

                                        <tr>

                                            <th>
                                                Periode
                                            </th>

                                            <th>
                                                Jenis Iuran
                                            </th>

                                            <th>
                                                Nominal
                                            </th>

                                            <th>
                                                Status
                                            </th>

                                            <th>
                                                Dibuat
                                            </th>

                                            <!-- AKSI -->

                                            <th class="iuran-action">
                                                Aksi
                                            </th>

                                        </tr>

                                    </thead>


                                    <tbody>


                                        <?php foreach (
                                            $tagihan
                                            as $item
                                        ): ?>


                                            <tr>


                                                <!-- PERIODE -->

                                                <td>

                                                    <span
                                                        class="periode">

                                                        <?= e(
                                                            $item['periode']
                                                        ) ?>

                                                    </span>

                                                </td>


                                                <!-- JENIS -->

                                                <td>

                                                    <span
                                                        class="jenis-iuran">

                                                        <?= e(
                                                            $item['jenis_iuran']
                                                        ) ?>

                                                    </span>

                                                </td>


                                                <!-- NOMINAL -->

                                                <td>

                                                    <span
                                                        class="nominal">

                                                        <?= e(
                                                            rupiah(
                                                                $item['nominal']
                                                            )
                                                        ) ?>

                                                    </span>

                                                </td>


                                                <!-- STATUS -->

                                                <td>

                                                    <span
                                                        class="status-badge <?= e(
                                                                                classStatus(
                                                                                    $item['status']
                                                                                )
                                                                            ) ?>">


                                                        <?php

                                                        switch ($item['status']):

                                                            case 'LUNAS':

                                                                echo '✓';

                                                                break;

                                                            case 'BELUM_LUNAS':

                                                                echo '⏳';

                                                                break;

                                                            case 'MENUNGGU_VERIFIKASI':

                                                                echo '🔍';

                                                                break;

                                                            case 'DITOLAK':

                                                                echo '✕';

                                                                break;

                                                            default:

                                                                echo '•';

                                                                break;

                                                        endswitch;

                                                        ?>


                                                        <?= e(
                                                            labelStatus(
                                                                $item['status']
                                                            )
                                                        ) ?>


                                                    </span>

                                                </td>


                                                <!-- TANGGAL -->

                                                <td>

                                                    <span
                                                        class="tanggal">

                                                        <?= e(
                                                            date(
                                                                'd/m/Y',
                                                                strtotime(
                                                                    $item['created_at']
                                                                )
                                                            )
                                                        ) ?>

                                                    </span>

                                                </td>


                                                <!-- =================================
                                                     AKSI PEMBAYARAN
                                                     ================================= -->

                                                <td class="iuran-action">

                                                    <div class="iuran-action-wrap">


                                                        <?php if (
                                                            $item['status']
                                                            === 'BELUM_LUNAS'
                                                        ): ?>


                                                            <a
                                                                href="pembayaran_iuran.php?id=<?= (int)$item['id'] ?>"
                                                                class="iuran-action-btn iuran-action-pay">
                                                                💳 Bayar
                                                            </a>


                                                        <?php elseif (
                                                            $item['status']
                                                            === 'MENUNGGU_VERIFIKASI'
                                                        ): ?>


                                                            <span
                                                                class="iuran-action-waiting">
                                                                ⏳ Menunggu
                                                            </span>


                                                        <?php elseif (
                                                            $item['status']
                                                            === 'LUNAS'
                                                        ): ?>


                                                            <span
                                                                class="iuran-action-paid">
                                                                ✓ Lunas
                                                            </span>


                                                        <?php elseif (
                                                            $item['status']
                                                            === 'DITOLAK'
                                                        ): ?>


                                                            <a
                                                                href="pembayaran_iuran.php?id=<?= (int)$item['id'] ?>"
                                                                class="iuran-action-btn iuran-action-repay">
                                                                🔄 Bayar Ulang
                                                            </a>


                                                        <?php endif; ?>


                                                    </div>

                                                </td>


                                            </tr>


                                        <?php endforeach; ?>


                                    </tbody>

                                </table>

                            </div>


                        <?php endif; ?>


                    </section>


                <?php endif; ?>


            </main>

        </div>

    </div>


    <script>
        /*
        =====================================================
        SIDEBAR MOBILE
        =====================================================
        */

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