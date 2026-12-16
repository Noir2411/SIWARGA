<?php

session_start();

require_once __DIR__ . '/../../CONFIG/auth.php';

wajib_role('super_admin', 'admin');

global $pdo;


/*
=========================================================
HELPER
=========================================================
*/

function e($value): string
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}


/*
=========================================================
USER
=========================================================
*/

$nama_user =
    $_SESSION['username'] ?? 'Admin';

$role_user =
    $_SESSION['role'] ?? 'admin';

$label_role =
    $role_user === 'super_admin'
    ? 'Super Admin'
    : 'Admin';


/*
=========================================================
CSRF
=========================================================
*/

if (
    empty($_SESSION['csrf_token'])
) {

    $_SESSION['csrf_token'] =
        bin2hex(
            random_bytes(32)
        );
}

$csrf_token =
    $_SESSION['csrf_token'];


/*
=========================================================
FILTER
=========================================================
*/

$warga_id =
    isset($_GET['warga_id'])
    ? (int)$_GET['warga_id']
    : 0;

$tanggal_mulai =
    trim(
        $_GET['tanggal_mulai'] ?? ''
    );

$tanggal_selesai =
    trim(
        $_GET['tanggal_selesai'] ?? ''
    );

$cari =
    trim(
        $_GET['cari'] ?? ''
    );


/*
=========================================================
DAFTAR WARGA
=========================================================
*/

$stmt = $pdo->query("
    SELECT
        w.id,
        w.nama,
        w.kk_id,
        k.no_kk,
        k.alamat,
        k.blok
    FROM warga w
    LEFT JOIN kartu_keluarga k
        ON k.id = w.kk_id
    ORDER BY
        w.nama ASC
");

$daftar_warga =
    $stmt->fetchAll(
        PDO::FETCH_ASSOC
    );


/*
=========================================================
QUERY RIWAYAT
=========================================================
*/

$where = [];

$params = [];


/*
---------------------------------------------------------
FILTER WARGA
---------------------------------------------------------
*/

if ($warga_id > 0) {

    $where[] =
        "p.warga_id = ?";

    $params[] =
        $warga_id;
}


/*
---------------------------------------------------------
SEARCH NAMA
---------------------------------------------------------
*/

if ($cari !== '') {

    $where[] =
        "w.nama LIKE ?";

    $params[] =
        '%' . $cari . '%';
}


/*
---------------------------------------------------------
FILTER TANGGAL
---------------------------------------------------------
*/

if ($tanggal_mulai !== '') {

    $where[] =
        "DATE(p.tanggal_pemeriksaan) >= ?";

    $params[] =
        $tanggal_mulai;
}


if ($tanggal_selesai !== '') {

    $where[] =
        "DATE(p.tanggal_pemeriksaan) <= ?";

    $params[] =
        $tanggal_selesai;
}


$where_sql = '';

if (!empty($where)) {

    $where_sql =
        'WHERE ' .
        implode(
            ' AND ',
            $where
        );
}


/*
=========================================================
AMBIL RIWAYAT
=========================================================
*/

$sql = "
    SELECT
        p.id,
        p.warga_id,
        p.tanggal_pemeriksaan,

        p.gula_darah,
        p.gula_darah_jenis,

        p.tekanan_sistolik,
        p.tekanan_diastolik,

        p.tinggi_badan_cm,
        p.berat_badan_kg,

        p.imt,

        p.status_alert,
        p.alert_detail,

        p.consent_diberikan,
        p.consent_at,

        p.catatan,

        w.nama,

        k.no_kk,
        k.alamat,
        k.blok

    FROM kesehatan_pemeriksaan p

    INNER JOIN warga w
        ON w.id = p.warga_id

    LEFT JOIN kartu_keluarga k
        ON k.id = w.kk_id

    $where_sql

    ORDER BY
        p.tanggal_pemeriksaan DESC,
        p.id DESC
";


$stmt =
    $pdo->prepare($sql);

$stmt->execute(
    $params
);

$riwayat =
    $stmt->fetchAll(
        PDO::FETCH_ASSOC
    );


/*
=========================================================
DATA GRAFIK
=========================================================
*/

$chart_data = [];


/*
---------------------------------------------------------
Jika warga dipilih
---------------------------------------------------------
*/

if ($warga_id > 0) {

    $stmt =
        $pdo->prepare("
            SELECT

                p.id,

                p.tanggal_pemeriksaan,

                p.tekanan_sistolik,

                p.tekanan_diastolik,

                p.gula_darah,

                p.imt

            FROM kesehatan_pemeriksaan p

            WHERE
                p.warga_id = ?

            ORDER BY
                p.tanggal_pemeriksaan ASC,
                p.id ASC

            LIMIT 50
        ");

    $stmt->execute([
        $warga_id
    ]);

    $chart_data =
        $stmt->fetchAll(
            PDO::FETCH_ASSOC
        );
}


/*
=========================================================
WARGA TERPILIH
=========================================================
*/

$warga_terpilih = null;

if ($warga_id > 0) {

    $stmt =
        $pdo->prepare("
            SELECT
                w.id,
                w.nama,
                w.kk_id,
                k.no_kk,
                k.alamat,
                k.blok
            FROM warga w
            LEFT JOIN kartu_keluarga k
                ON k.id = w.kk_id
            WHERE w.id = ?
            LIMIT 1
        ");

    $stmt->execute([
        $warga_id
    ]);

    $warga_terpilih =
        $stmt->fetch(
            PDO::FETCH_ASSOC
        );
}


/*
=========================================================
STATISTIK
=========================================================
*/

if ($warga_id > 0) {

    $stmt =
        $pdo->prepare("
            SELECT
                COUNT(*)
            FROM kesehatan_pemeriksaan
            WHERE warga_id = ?
        ");

    $stmt->execute([
        $warga_id
    ]);

    $total_pemeriksaan =
        (int)$stmt->fetchColumn();
} else {

    $total_pemeriksaan =
        (int)$pdo->query("
            SELECT COUNT(*)
            FROM kesehatan_pemeriksaan
        ")->fetchColumn();
}


if ($warga_id > 0) {

    $stmt =
        $pdo->prepare("
            SELECT
                COUNT(*)
            FROM kesehatan_pemeriksaan
            WHERE
                warga_id = ?
                AND status_alert = 'DI_LUAR_RENTANG'
        ");

    $stmt->execute([
        $warga_id
    ]);

    $total_alert =
        (int)$stmt->fetchColumn();
} else {

    $total_alert =
        (int)$pdo->query("
            SELECT COUNT(*)
            FROM kesehatan_pemeriksaan
            WHERE status_alert = 'DI_LUAR_RENTANG'
        ")->fetchColumn();
}


/*
=========================================================
PEMERIKSAAN TERAKHIR
=========================================================
*/

$terakhir =
    $riwayat[0] ?? null;

?>
<!DOCTYPE html>

<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Riwayat Kesehatan — SIWARGA
    </title>


    <link
        rel="stylesheet"
        href="../../ASSETS/dashboard.css">


    <!-- Chart.js -->

    <script
        src="https://cdn.jsdelivr.net/npm/chart.js">
    </script>


    <style>
        /*
        =====================================================
        HEALTH HISTORY
        =====================================================
        */

        .page-actions {

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 15px;

            margin-bottom: 20px;
        }


        .back-button {

            display: inline-flex;

            align-items: center;

            gap: 7px;

            padding:
                9px 14px;

            border:
                1px solid #d1d5db;

            border-radius: 9px;

            background: #fff;

            color: #374151;

            text-decoration: none;

            font-size: 13px;

            font-weight: 600;
        }


        .back-button:hover {

            background: #f8fafc;
        }


        .filter-panel {

            padding: 20px;

            margin-bottom: 20px;
        }


        .filter-grid {

            display: grid;

            grid-template-columns:
                1.5fr 1fr 1fr auto;

            gap: 12px;

            align-items: end;
        }


        .filter-group {

            display: flex;

            flex-direction: column;

            gap: 6px;
        }


        .filter-label {

            font-size: 12px;

            font-weight: 700;

            color: #374151;
        }


        .filter-control {

            width: 100%;

            box-sizing: border-box;

            padding:
                10px 12px;

            border:
                1px solid #d1d5db;

            border-radius: 9px;

            background: #fff;

            font-size: 13px;

            color: #111827;

            outline: none;
        }


        .filter-control:focus {

            border-color:
                #6366f1;

            box-shadow:
                0 0 0 3px rgba(99,
                    102,
                    241,
                    .10);
        }


        .btn-filter {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            gap: 7px;

            min-height: 40px;

            padding:
                0 17px;

            border: none;

            border-radius: 9px;

            background:
                #4f46e5;

            color: #fff;

            font-size: 13px;

            font-weight: 700;

            cursor: pointer;
        }


        .btn-filter:hover {

            background:
                #4338ca;
        }


        .selected-warga {

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 20px;

            padding: 18px;

            margin-bottom: 20px;

            border-radius: 12px;

            background:
                linear-gradient(135deg,
                    #eef2ff,
                    #f8fafc);

            border:
                1px solid #e0e7ff;
        }


        .selected-warga-main {

            display: flex;

            align-items: center;

            gap: 13px;
        }


        .selected-avatar {

            width: 48px;

            height: 48px;

            display: flex;

            align-items: center;

            justify-content: center;

            border-radius: 50%;

            background:
                #4f46e5;

            color: #fff;

            font-weight: 800;

            font-size: 17px;
        }


        .selected-warga-name {

            font-size: 16px;

            font-weight: 800;

            color: #111827;

            margin-bottom: 4px;
        }


        .selected-warga-meta {

            font-size: 12px;

            color: #64748b;

            line-height: 1.6;
        }


        .selected-warga-meta strong {

            color: #475569;
        }


        .stats-history {

            display: grid;

            grid-template-columns:
                repeat(3, minmax(0, 1fr));

            gap: 15px;

            margin-bottom: 20px;
        }


        .history-stat {

            padding: 18px;

            border-radius: 12px;

            background: #fff;

            border:
                1px solid #e5e7eb;
        }


        .history-stat-label {

            color: #64748b;

            font-size: 11px;

            margin-bottom: 7px;
        }


        .history-stat-value {

            color: #111827;

            font-size: 22px;

            font-weight: 800;
        }


        .history-stat-sub {

            color: #94a3b8;

            font-size: 10px;

            margin-top: 4px;
        }


        .chart-grid {

            display: grid;

            grid-template-columns:
                repeat(2, minmax(0, 1fr));

            gap: 20px;

            margin-bottom: 20px;
        }


        .chart-card {

            padding: 20px;

            min-height: 350px;
        }


        .chart-header {

            display: flex;

            align-items: flex-start;

            justify-content: space-between;

            gap: 15px;

            margin-bottom: 18px;
        }


        .chart-header h3 {

            margin: 0;

            font-size: 15px;

            color: #111827;
        }


        .chart-header p {

            margin:
                4px 0 0;

            color: #64748b;

            font-size: 11px;
        }


        .chart-container {

            position: relative;

            height: 270px;

            width: 100%;
        }


        .chart-empty {

            height: 270px;

            display: flex;

            align-items: center;

            justify-content: center;

            text-align: center;

            color: #94a3b8;

            font-size: 13px;
        }


        .detail-button {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            padding:
                7px 10px;

            border-radius: 8px;

            background: #eef2ff;

            color: #4338ca;

            text-decoration: none;

            font-size: 11px;

            font-weight: 700;
        }


        .detail-button:hover {

            background: #e0e7ff;
        }


        .status-pill {

            display: inline-flex;

            align-items: center;

            padding:
                5px 9px;

            border-radius: 999px;

            font-size: 10px;

            font-weight: 700;

            white-space: nowrap;
        }


        .status-normal {

            background:
                #dcfce7;

            color:
                #166534;
        }


        .status-alert {

            background:
                #fee2e2;

            color:
                #991b1b;
        }


        .table-number {

            font-weight: 700;

            color: #111827;
        }


        .table-muted {

            color: #64748b;

            font-size: 11px;
        }


        .empty-history {

            padding:
                55px 20px;

            text-align: center;

            color: #64748b;

            font-size: 13px;
        }


        .empty-history-icon {

            font-size: 35px;

            margin-bottom: 12px;
        }


        .alert-info {

            padding: 13px 15px;

            margin-bottom: 20px;

            border-radius: 10px;

            background:
                #eff6ff;

            border:
                1px solid #bfdbfe;

            color:
                #1e40af;

            font-size: 12px;

            line-height: 1.6;
        }


        @media (max-width: 1000px) {

            .filter-grid {

                grid-template-columns:
                    repeat(2, 1fr);
            }


            .chart-grid {

                grid-template-columns:
                    1fr;
            }

        }


        @media (max-width: 700px) {

            .filter-grid {

                grid-template-columns:
                    1fr;
            }


            .stats-history {

                grid-template-columns:
                    1fr;
            }


            .selected-warga {

                align-items:
                    flex-start;

                flex-direction:
                    column;
            }


            .page-actions {

                align-items:
                    stretch;

                flex-direction:
                    column;
            }

        }
    </style>

</head>


<body>


    <div class="layout">


        <!-- =================================================
         SIDEBAR
         ================================================= -->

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


        <div
            class="overlay"
            id="overlay">
        </div>


        <!-- =================================================
         MAIN
         ================================================= -->

        <div class="main">


            <!-- =================================================
             TOPBAR
             ================================================= -->

            <header class="topbar">


                <button
                    class="menu-toggle"
                    id="menuToggle"
                    aria-label="Buka menu">

                    ☰

                </button>


                <div class="topbar-title">

                    <h1>
                        Riwayat Kesehatan
                    </h1>

                    <p>
                        Riwayat dan tren pemeriksaan kesehatan warga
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


            <!-- =================================================
             CONTENT
             ================================================= -->

            <main class="content">


                <div class="page-actions">

                    <div>

                        <h2
                            style="
                            margin:0;
                            font-size:20px;
                            color:#111827;
                        ">

                            Riwayat Pemeriksaan

                        </h2>

                        <p
                            style="
                            margin:5px 0 0;
                            font-size:12px;
                            color:#64748b;
                        ">

                            Pantau perubahan hasil pemeriksaan
                            dari waktu ke waktu.

                        </p>

                    </div>


                    <div
                        style="
                        display:flex;
                        gap:9px;
                    ">

                        <a
                            href="kesehatan.php"
                            class="back-button">

                            ← Pemeriksaan Baru

                        </a>

                        <a
                            href="dashboard.php"
                            class="back-button">

                            Dashboard

                        </a>

                    </div>

                </div>


                <?php if (!$warga_id): ?>

                    <div class="alert-info">

                        💡
                        Pilih warga terlebih dahulu untuk melihat
                        grafik tren kesehatan secara khusus.
                        Tanpa memilih warga, sistem tetap menampilkan
                        seluruh riwayat pemeriksaan.

                    </div>

                <?php endif; ?>


                <!-- =================================================
                 FILTER
                 ================================================= -->

                <section class="panel filter-panel">


                    <form
                        method="GET"
                        action="kesehatan_riwayat.php">


                        <div class="filter-grid">


                            <div class="filter-group">

                                <label
                                    class="filter-label">

                                    Warga

                                </label>


                                <select
                                    name="warga_id"
                                    class="filter-control">

                                    <option value="">

                                        Semua Warga

                                    </option>


                                    <?php foreach (
                                        $daftar_warga
                                        as $w
                                    ): ?>

                                        <option
                                            value="<?= (int)$w['id'] ?>"
                                            <?= $warga_id ===
                                                (int)$w['id']
                                                ? 'selected'
                                                : ''
                                            ?>>

                                            <?= e(
                                                $w['nama']
                                            ) ?>

                                            —

                                            <?= e(
                                                $w['no_kk'] ?? '-'
                                            ) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>


                            <div class="filter-group">

                                <label
                                    class="filter-label">

                                    Dari Tanggal

                                </label>


                                <input
                                    type="date"
                                    name="tanggal_mulai"
                                    class="filter-control"
                                    value="<?= e(
                                                $tanggal_mulai
                                            ) ?>">

                            </div>


                            <div class="filter-group">

                                <label
                                    class="filter-label">

                                    Sampai Tanggal

                                </label>


                                <input
                                    type="date"
                                    name="tanggal_selesai"
                                    class="filter-control"
                                    value="<?= e(
                                                $tanggal_selesai
                                            ) ?>">

                            </div>


                            <div class="filter-group">

                                <label
                                    class="filter-label">

                                    &nbsp;

                                </label>


                                <button
                                    type="submit"
                                    class="btn-filter">

                                    🔎
                                    Tampilkan

                                </button>

                            </div>


                        </div>


                    </form>


                </section>


                <!-- =================================================
                 WARGA TERPILIH
                 ================================================= -->

                <?php if ($warga_terpilih): ?>


                    <section
                        class="selected-warga">


                        <div
                            class="selected-warga-main">


                            <div class="selected-avatar">

                                <?= e(
                                    strtoupper(
                                        substr(
                                            $warga_terpilih['nama'],
                                            0,
                                            1
                                        )
                                    )
                                ) ?>

                            </div>


                            <div>

                                <div
                                    class="selected-warga-name">

                                    <?= e(
                                        $warga_terpilih['nama']
                                    ) ?>

                                </div>


                                <div
                                    class="selected-warga-meta">

                                    No. KK:
                                    <strong>
                                        <?= e(
                                            $warga_terpilih['no_kk']
                                                ?? '-'
                                        ) ?>
                                    </strong>

                                    &nbsp;•&nbsp;

                                    Blok:
                                    <strong>
                                        <?= e(
                                            $warga_terpilih['blok']
                                                ?? '-'
                                        ) ?>
                                    </strong>

                                    <br>

                                    <?= e(
                                        $warga_terpilih['alamat']
                                            ?? '-'
                                    ) ?>

                                </div>

                            </div>


                        </div>


                        <a
                            href="kesehatan_riwayat.php"
                            class="back-button">

                            ✕
                            Tampilkan Semua

                        </a>


                    </section>


                <?php endif; ?>


                <!-- =================================================
                 STATISTIK
                 ================================================= -->

                <section
                    class="stats-history">


                    <div class="history-stat">

                        <div class="history-stat-label">

                            TOTAL PEMERIKSAAN

                        </div>

                        <div class="history-stat-value">

                            <?= number_format(
                                $total_pemeriksaan
                            ) ?>

                        </div>

                        <div class="history-stat-sub">

                            Data tersimpan

                        </div>

                    </div>


                    <div class="history-stat">

                        <div class="history-stat-label">

                            DI LUAR RENTANG

                        </div>

                        <div
                            class="history-stat-value">

                            <?= number_format(
                                $total_alert
                            ) ?>

                        </div>

                        <div class="history-stat-sub">

                            Perlu diperhatikan

                        </div>

                    </div>


                    <div class="history-stat">

                        <div class="history-stat-label">

                            PEMERIKSAAN TERAKHIR

                        </div>


                        <div
                            class="history-stat-value"
                            style="
                            font-size:16px;
                        ">

                            <?php if (
                                $terakhir
                            ): ?>

                                <?= e(
                                    date(
                                        'd/m/Y',
                                        strtotime(
                                            $terakhir['tanggal_pemeriksaan']
                                        )
                                    )
                                ) ?>

                            <?php else: ?>

                                —

                            <?php endif; ?>

                        </div>


                        <div class="history-stat-sub">

                            <?php if (
                                $terakhir
                            ): ?>

                                <?= e(
                                    $terakhir['nama']
                                ) ?>

                            <?php else: ?>

                                Belum ada data

                            <?php endif; ?>

                        </div>

                    </div>


                </section>


                <!-- =================================================
                 GRAFIK
                 ================================================= -->

                <?php if (
                    $warga_id > 0 &&
                    count($chart_data) > 0
                ): ?>


                    <section class="chart-grid">


                        <!-- TEKANAN DARAH -->

                        <div
                            class="panel chart-card">


                            <div class="chart-header">

                                <div>

                                    <h3>
                                        Tren Tekanan Darah
                                    </h3>

                                    <p>
                                        Sistolik dan diastolik
                                    </p>

                                </div>

                            </div>


                            <div class="chart-container">

                                <canvas
                                    id="bloodPressureChart">
                                </canvas>

                            </div>


                        </div>


                        <!-- GULA DARAH -->

                        <div
                            class="panel chart-card">


                            <div class="chart-header">

                                <div>

                                    <h3>
                                        Tren Gula Darah
                                    </h3>

                                    <p>
                                        Berdasarkan pemeriksaan
                                    </p>

                                </div>

                            </div>


                            <div class="chart-container">

                                <canvas
                                    id="bloodSugarChart">
                                </canvas>

                            </div>


                        </div>


                        <!-- IMT -->

                        <div
                            class="panel chart-card">


                            <div class="chart-header">

                                <div>

                                    <h3>
                                        Tren IMT
                                    </h3>

                                    <p>
                                        Indeks Massa Tubuh
                                    </p>

                                </div>

                            </div>


                            <div class="chart-container">

                                <canvas
                                    id="bmiChart">
                                </canvas>

                            </div>


                        </div>


                    </section>


                <?php elseif (
                    $warga_id > 0
                ): ?>


                    <section class="panel">

                        <div
                            class="empty-history">

                            <div
                                class="empty-history-icon">

                                📈

                            </div>

                            Belum terdapat cukup data pemeriksaan
                            untuk menampilkan grafik.

                        </div>

                    </section>


                <?php endif; ?>


                <!-- =================================================
                 TABEL RIWAYAT
                 ================================================= -->

                <section class="panel">


                    <div class="panel-header">

                        <div>

                            <h3>
                                Daftar Riwayat Pemeriksaan
                            </h3>

                        </div>


                        <span
                            style="
                            font-size:11px;
                            color:#64748b;
                        ">

                            <?= number_format(
                                count($riwayat)
                            ) ?>

                            data

                        </span>

                    </div>


                    <div class="table-wrap">


                        <?php if (
                            empty($riwayat)
                        ): ?>


                            <div class="empty-history">

                                <div
                                    class="empty-history-icon">

                                    🩺

                                </div>

                                Tidak ada riwayat pemeriksaan
                                yang sesuai dengan filter.

                            </div>


                        <?php else: ?>


                            <table class="data-table">


                                <thead>

                                    <tr>

                                        <th>
                                            Tanggal
                                        </th>

                                        <th>
                                            Warga
                                        </th>

                                        <th>
                                            Tekanan Darah
                                        </th>

                                        <th>
                                            Gula Darah
                                        </th>

                                        <th>
                                            Tinggi / Berat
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


                                    <?php foreach (
                                        $riwayat
                                        as $r
                                    ): ?>


                                        <tr>


                                            <td>

                                                <div
                                                    class="table-number">

                                                    <?= e(
                                                        date(
                                                            'd/m/Y',
                                                            strtotime(
                                                                $r['tanggal_pemeriksaan']
                                                            )
                                                        )
                                                    ) ?>

                                                </div>


                                                <div
                                                    class="table-muted">

                                                    <?= e(
                                                        date(
                                                            'H:i',
                                                            strtotime(
                                                                $r['tanggal_pemeriksaan']
                                                            )
                                                        )
                                                    ) ?>

                                                </div>

                                            </td>


                                            <td>

                                                <div
                                                    class="table-number">

                                                    <?= e(
                                                        $r['nama']
                                                    ) ?>

                                                </div>


                                                <div
                                                    class="table-muted">

                                                    KK:
                                                    <?= e(
                                                        $r['no_kk']
                                                            ?? '-'
                                                    ) ?>

                                                </div>

                                            </td>


                                            <td>

                                                <?= e(
                                                    $r['tekanan_sistolik']
                                                ) ?>

                                                /

                                                <?= e(
                                                    $r['tekanan_diastolik']
                                                ) ?>

                                                <span
                                                    class="table-muted">

                                                    mmHg

                                                </span>

                                            </td>


                                            <td>

                                                <?= e(
                                                    $r['gula_darah']
                                                ) ?>

                                                <span
                                                    class="table-muted">

                                                    mg/dL

                                                </span>

                                                <br>

                                                <span
                                                    class="table-muted">

                                                    <?= e(
                                                        $r['gula_darah_jenis']
                                                    ) ?>

                                                </span>

                                            </td>


                                            <td>

                                                <?= e(
                                                    number_format(
                                                        (float)
                                                        $r['tinggi_badan_cm'],
                                                        1
                                                    )
                                                ) ?>

                                                cm

                                                <br>

                                                <?= e(
                                                    number_format(
                                                        (float)
                                                        $r['berat_badan_kg'],
                                                        1
                                                    )
                                                ) ?>

                                                kg

                                            </td>


                                            <td>

                                                <strong>

                                                    <?= e(
                                                        number_format(
                                                            (float)
                                                            $r['imt'],
                                                            2
                                                        )
                                                    ) ?>

                                                </strong>

                                            </td>


                                            <td>


                                                <?php if (
                                                    $r['status_alert']
                                                    ===
                                                    'DI_LUAR_RENTANG'
                                                ): ?>


                                                    <span
                                                        class="status-pill status-alert">

                                                        ⚠️
                                                        Di luar rentang

                                                    </span>


                                                <?php else: ?>


                                                    <span
                                                        class="status-pill status-normal">

                                                        ✓
                                                        Normal

                                                    </span>


                                                <?php endif; ?>


                                            </td>


                                            <td>

                                                <a
                                                    href="kesehatan_detail.php?id=<?= (int)$r['id'] ?>"
                                                    class="detail-button">

                                                    Detail

                                                </a>

                                            </td>


                                        </tr>


                                    <?php endforeach; ?>


                                </tbody>


                            </table>


                        <?php endif; ?>


                    </div>


                </section>


            </main>


        </div>


    </div>


    <script>
        /*
=========================================================
SIDEBAR
=========================================================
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


        /*
        =========================================================
        DATA GRAFIK
        =========================================================
        */

        const chartData =
            <?= json_encode(
                $chart_data,
                JSON_UNESCAPED_UNICODE |
                    JSON_UNESCAPED_SLASHES
            ) ?>;


        const labels =
            chartData.map(
                function(item) {

                    const date =
                        new Date(
                            item.tanggal_pemeriksaan
                            .replace(' ', 'T')
                        );

                    return date.toLocaleDateString(
                        'id-ID', {
                            day: '2-digit',
                            month: '2-digit',
                            year: 'numeric'
                        }
                    );

                }
            );


        /*
        =========================================================
        TEKANAN DARAH
        =========================================================
        */

        const bloodPressureCanvas =
            document.getElementById(
                'bloodPressureChart'
            );


        if (
            bloodPressureCanvas &&
            chartData.length
        ) {

            new Chart(
                bloodPressureCanvas, {

                    type: 'line',

                    data: {

                        labels: labels,

                        datasets: [

                            {

                                label: 'Sistolik',

                                data: chartData.map(
                                    function(item) {

                                        return parseFloat(
                                            item.tekanan_sistolik
                                        );

                                    }
                                ),

                                tension: .35,

                                borderWidth: 2,

                                pointRadius: 3,

                                fill: false

                            },

                            {

                                label: 'Diastolik',

                                data: chartData.map(
                                    function(item) {

                                        return parseFloat(
                                            item.tekanan_diastolik
                                        );

                                    }
                                ),

                                tension: .35,

                                borderWidth: 2,

                                pointRadius: 3,

                                fill: false

                            }

                        ]

                    },

                    options: {

                        responsive: true,

                        maintainAspectRatio: false,

                        interaction: {

                            mode: 'index',

                            intersect: false

                        },

                        plugins: {

                            legend: {

                                position: 'bottom'

                            }

                        },

                        scales: {

                            y: {

                                beginAtZero: false,

                                title: {

                                    display: true,

                                    text: 'mmHg'

                                }

                            }

                        }

                    }

                }
            );

        }


        /*
        =========================================================
        GULA DARAH
        =========================================================
        */

        const bloodSugarCanvas =
            document.getElementById(
                'bloodSugarChart'
            );


        if (
            bloodSugarCanvas &&
            chartData.length
        ) {

            new Chart(
                bloodSugarCanvas, {

                    type: 'line',

                    data: {

                        labels: labels,

                        datasets: [

                            {

                                label: 'Gula Darah',

                                data: chartData.map(
                                    function(item) {

                                        return parseFloat(
                                            item.gula_darah
                                        );

                                    }
                                ),

                                tension: .35,

                                borderWidth: 2,

                                pointRadius: 3,

                                fill: false

                            }

                        ]

                    },

                    options: {

                        responsive: true,

                        maintainAspectRatio: false,

                        plugins: {

                            legend: {

                                position: 'bottom'

                            }

                        },

                        scales: {

                            y: {

                                beginAtZero: false,

                                title: {

                                    display: true,

                                    text: 'mg/dL'

                                }

                            }

                        }

                    }

                }
            );

        }


        /*
        =========================================================
        IMT
        =========================================================
        */

        const bmiCanvas =
            document.getElementById(
                'bmiChart'
            );


        if (
            bmiCanvas &&
            chartData.length
        ) {

            new Chart(
                bmiCanvas, {

                    type: 'line',

                    data: {

                        labels: labels,

                        datasets: [

                            {

                                label: 'IMT',

                                data: chartData.map(
                                    function(item) {

                                        return parseFloat(
                                            item.imt
                                        );

                                    }
                                ),

                                tension: .35,

                                borderWidth: 2,

                                pointRadius: 3,

                                fill: false

                            }

                        ]

                    },

                    options: {

                        responsive: true,

                        maintainAspectRatio: false,

                        plugins: {

                            legend: {

                                position: 'bottom'

                            }

                        },

                        scales: {

                            y: {

                                beginAtZero: false,

                                title: {

                                    display: true,

                                    text: 'IMT'

                                }

                            }

                        }

                    }

                }
            );

        }
    </script>


</body>

</html>