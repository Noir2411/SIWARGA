<?php

session_start();

require_once __DIR__ . '/../../CONFIG/auth.php';

wajib_role('super_admin', 'admin');

global $pdo;


/*
============================================================
CSRF TOKEN
============================================================
*/

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];


/*
============================================================
HELPER
============================================================
*/

function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

function rupiah($angka): string
{
    return 'Rp ' . number_format(
        (float) $angka,
        0,
        ',',
        '.'
    );
}

function format_tanggal($tanggal): string
{
    if (empty($tanggal)) {
        return '-';
    }

    $timestamp = strtotime($tanggal);

    if ($timestamp === false) {
        return '-';
    }

    return date('d/m/Y H:i', $timestamp);
}


/*
============================================================
DATA SESSION
============================================================
*/

$username = $_SESSION['username'] ?? 'Admin';
$role     = $_SESSION['role'] ?? 'admin';


/*
============================================================
NAMA USER & AVATAR
============================================================
*/

$nama_user = $username;
$avatar    = 'A';

if (trim($nama_user) !== '') {

    $kata = preg_split(
        '/\s+/',
        trim($nama_user)
    );

    $avatar = strtoupper(
        substr($kata[0], 0, 1)
    );

    if (count($kata) > 1) {

        $terakhir = end($kata);

        $avatar .= strtoupper(
            substr($terakhir, 0, 1)
        );
    }
}


/*
============================================================
FILTER PERIODE
============================================================
*/

$filter_periode = trim(
    $_GET['periode'] ?? ''
);


/*
============================================================
VALIDASI FILTER PERIODE
============================================================
*/

if (
    $filter_periode !== ''
    && !preg_match(
        '/^\d{4}-\d{2}$/',
        $filter_periode
    )
) {
    $filter_periode = '';
}


/*
============================================================
DATA PEMBAYARAN MENUNGGU
============================================================
*/

$sql = "
    SELECT
        p.id AS pembayaran_id,

        p.user_id,

        p.nominal AS nominal_pembayaran,

        p.bukti_pembayaran,

        p.tanggal_pembayaran,

        p.status_verifikasi,

        p.created_at AS pembayaran_created_at,

        t.id AS tagihan_id,

        t.periode,

        t.nominal AS nominal_tagihan,

        t.status AS status_tagihan,

        kk.id AS kk_id,

        kk.no_kk,

        kk.alamat,

        kk.blok,

        ji.nama AS jenis_iuran,

        u.username,

        COALESCE(
            (
                SELECT w.nama
                FROM warga w
                WHERE w.user_id = p.user_id
                  AND w.kk_id = kk.id
                ORDER BY w.id ASC
                LIMIT 1
            ),
            (
                SELECT w2.nama
                FROM warga w2
                WHERE w2.kk_id = kk.id
                ORDER BY w2.id ASC
                LIMIT 1
            ),
            u.username
        ) AS nama_warga

    FROM pembayaran_iuran p

    INNER JOIN tagihan_iuran t
        ON t.id = p.tagihan_id

    INNER JOIN kartu_keluarga kk
        ON kk.id = t.kk_id

    INNER JOIN jenis_iuran ji
        ON ji.id = t.jenis_iuran_id

    INNER JOIN users u
        ON u.id = p.user_id

    WHERE p.status_verifikasi = 'MENUNGGU'
";


$params = [];


/*
============================================================
FILTER PERIODE
============================================================
*/

if ($filter_periode !== '') {

    $sql .= "
        AND t.periode = ?
    ";

    $params[] = $filter_periode;
}


/*
============================================================
ORDER
============================================================
*/

$sql .= "
    ORDER BY
        p.tanggal_pembayaran DESC,
        p.id DESC
";


$stmt = $pdo->prepare($sql);

$stmt->execute($params);

$pembayaran = $stmt->fetchAll(
    PDO::FETCH_ASSOC
);


/*
============================================================
STATISTIK
============================================================
*/

$total_menunggu = count($pembayaran);

$total_nominal = 0;

foreach ($pembayaran as $item) {

    $total_nominal += (float) $item['nominal_pembayaran'];
}


/*
============================================================
TOTAL MENUNGGU GLOBAL
============================================================
*/

$stmt = $pdo->query("
    SELECT
        COUNT(*) AS jumlah,
        COALESCE(SUM(nominal), 0) AS nominal
    FROM pembayaran_iuran
    WHERE status_verifikasi = 'MENUNGGU'
");

$stat_global = $stmt->fetch(
    PDO::FETCH_ASSOC
);

$total_global_menunggu = (int) (
    $stat_global['jumlah'] ?? 0
);

$total_global_nominal = (float) (
    $stat_global['nominal'] ?? 0
);


/*
============================================================
URL
============================================================
*/

$dashboard_url = url(
    DASHBOARD_PATH[$role]
        ?? '/PAGES/login.php'
);

$logout_url = url(
    LOGOUT_PATH
);

$data_warga_url = url(
    '/PAGES/ADMIN/data-warga.php'
);

$iuran_url = url(
    '/PAGES/ADMIN/iuran.php'
);

$manajemen_user_url = url(
    '/PAGES/ADMIN/manajemen-pengguna.php'
);

$verifikasi_url = url(
    '/PAGES/ADMIN/verifikasi_pembayaran.php'
);

?>

<!DOCTYPE html>

<html lang="id">

<head>

    ```
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Verifikasi Pembayaran — SIWARGA
    </title>


    <!--
========================================================
CSS DASHBOARD UTAMA
========================================================
-->

    <link
        rel="stylesheet"
        href="../../ASSETS/dashboard.css">


    <style>
        /*
    ====================================================
    HEADER
    ====================================================
    */

        .verification-intro {
            margin-bottom: 20px;
        }

        .verification-intro h2 {
            margin: 0 0 6px;
            font-size: 20px;
            color: #111827;
        }

        .verification-intro p {
            margin: 0;
            color: #64748b;
            font-size: 12px;
        }


        /*
    ====================================================
    STAT
    ====================================================
    */

        .verification-stat {
            display: grid;
            grid-template-columns:
                repeat(3, minmax(0, 1fr));

            gap: 16px;

            margin-bottom: 20px;
        }


        .verification-stat-card {
            background: #fff;

            border: 1px solid #eef2f7;

            border-radius: 14px;

            padding: 18px;

            display: flex;

            align-items: center;

            gap: 14px;

            box-shadow:
                0 4px 14px rgba(15, 23, 42, .04);
        }


        .verification-stat-icon {
            width: 44px;
            height: 44px;

            border-radius: 12px;

            display: flex;

            align-items: center;
            justify-content: center;

            font-size: 20px;

            flex-shrink: 0;
        }


        .verification-stat-icon.blue {
            background: #eff6ff;
        }

        .verification-stat-icon.orange {
            background: #fff7ed;
        }

        .verification-stat-icon.green {
            background: #ecfdf5;
        }


        .verification-stat-label {
            margin: 0 0 4px;

            font-size: 11px;

            color: #64748b;
        }


        .verification-stat-value {
            margin: 0;

            font-size: 20px;

            color: #111827;

            font-weight: 700;
        }


        .verification-stat-sub {
            margin: 3px 0 0;

            font-size: 10px;

            color: #94a3b8;
        }


        /*
    ====================================================
    FILTER
    ====================================================
    */

        .verification-filter {
            display: flex;

            align-items: flex-end;

            gap: 12px;

            padding: 18px;

            background: #f8fafc;

            border-radius: 12px;

            margin-bottom: 18px;
        }


        .verification-filter .form-group {
            display: flex;

            flex-direction: column;

            gap: 7px;

            min-width: 220px;
        }


        .verification-filter label {
            font-size: 12px;

            font-weight: 600;

            color: #374151;
        }


        .verification-filter input {
            width: 100%;

            box-sizing: border-box;

            padding: 10px 12px;

            border: 1px solid #e2e8f0;

            border-radius: 9px;

            background: #fff;

            color: #1f2937;

            font-size: 13px;

            outline: none;
        }


        .verification-filter input:focus {
            border-color: #4f46e5;

            box-shadow:
                0 0 0 3px rgba(79, 70, 229, .08);
        }


        .filter-actions {
            display: flex;

            gap: 8px;
        }


        .btn-filter,
        .btn-reset {
            display: inline-flex;

            align-items: center;
            justify-content: center;

            padding: 10px 15px;

            border-radius: 9px;

            font-size: 12px;

            font-weight: 600;

            text-decoration: none;

            cursor: pointer;

            white-space: nowrap;
        }


        .btn-filter {
            border: 0;

            background: #4f46e5;

            color: #fff;
        }


        .btn-filter:hover {
            background: #4338ca;
        }


        .btn-reset {
            background: #fff;

            color: #475569;

            border: 1px solid #e2e8f0;
        }


        .btn-reset:hover {
            background: #f1f5f9;
        }


        /*
    ====================================================
    TABLE
    ====================================================
    */

        .table-wrap {
            width: 100%;

            overflow-x: auto;
        }


        .verification-table {
            width: 100%;

            border-collapse: collapse;

            min-width: 1050px;
        }


        .verification-table th {
            padding: 12px 14px;

            text-align: left;

            font-size: 10px;

            font-weight: 700;

            color: #64748b;

            background: #f8fafc;

            border-bottom: 1px solid #e2e8f0;

            white-space: nowrap;
        }


        .verification-table td {
            padding: 14px;

            font-size: 12px;

            color: #374151;

            border-bottom: 1px solid #f1f5f9;

            vertical-align: middle;
        }


        .verification-table tbody tr:hover {
            background: #fafafa;
        }


        /*
    ====================================================
    WARGA
    ====================================================
    */

        .warga-name {
            font-weight: 700;

            color: #111827;

            margin-bottom: 3px;
        }


        .warga-username {
            font-size: 10px;

            color: #94a3b8;
        }


        .kk-number {
            font-weight: 700;

            color: #111827;
        }


        .kk-detail {
            margin-top: 3px;

            font-size: 10px;

            color: #94a3b8;

            line-height: 1.4;
        }


        /*
    ====================================================
    PERIODE
    ====================================================
    */

        .periode {
            font-weight: 700;

            color: #374151;

            white-space: nowrap;
        }


        /*
    ====================================================
    NOMINAL
    ====================================================
    */

        .nominal {
            font-weight: 700;

            color: #111827;

            white-space: nowrap;
        }


        /*
    ====================================================
    STATUS
    ====================================================
    */

        .badge {
            display: inline-flex;

            align-items: center;
            justify-content: center;

            padding: 5px 9px;

            border-radius: 999px;

            font-size: 10px;

            font-weight: 700;

            white-space: nowrap;
        }


        .badge-menunggu {
            background: #eff6ff;

            color: #2563eb;
        }


        /*
    ====================================================
    BUTTON PERIKSA
    ====================================================
    */

        .verifikasi-action {
            display: inline-flex;

            align-items: center;

            justify-content: center;

            padding: 8px 12px;

            border-radius: 8px;

            background: #4f46e5;

            color: #fff;

            text-decoration: none;

            font-size: 11px;

            font-weight: 600;

            white-space: nowrap;

            transition: .2s ease;
        }


        .verifikasi-action:hover {
            background: #4338ca;
        }


        /*
    ====================================================
    EMPTY
    ====================================================
    */

        .empty {
            padding: 55px 20px;

            text-align: center;

            color: #94a3b8;

            font-size: 12px;
        }


        .empty-icon {
            font-size: 34px;

            margin-bottom: 12px;
        }


        .empty-title {
            color: #475569;

            font-weight: 700;

            margin-bottom: 5px;
        }


        /*
    ====================================================
    MOBILE
    ====================================================
    */

        @media (max-width: 1000px) {

            .verification-stat {
                grid-template-columns:
                    repeat(2, minmax(0, 1fr));
            }

        }


        @media (max-width: 768px) {

            .verification-stat {
                grid-template-columns: 1fr;
            }


            .verification-filter {
                flex-direction: column;

                align-items: stretch;
            }


            .verification-filter .form-group {
                min-width: 0;
            }


            .filter-actions {
                width: 100%;
            }


            .btn-filter,
            .btn-reset {
                flex: 1;
            }

        }
    </style>
    ```

</head>

<body>

    <div class="layout">

        ```
        <!--
========================================================
SIDEBAR
========================================================
-->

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
                    href="<?= e($dashboard_url) ?>"
                    class="nav-item">

                    <span>
                        📊
                    </span>

                    Dashboard

                </a>


                <!-- DATA WARGA -->

                <a
                    href="<?= e($data_warga_url) ?>"
                    class="nav-item">

                    <span>
                        👪
                    </span>

                    Data Warga

                </a>


                <!-- IURAN -->

                <a
                    href="<?= e($iuran_url) ?>"
                    class="nav-item active">

                    <span>
                        💰
                    </span>

                    Iuran Warga

                </a>


                <!-- KESEHATAN -->

                <a
                    href="#"
                    class="nav-item">

                    <span>
                        🩺
                    </span>

                    Cek Kesehatan

                </a>


                <!-- SAMPAH -->

                <a
                    href="#"
                    class="nav-item">

                    <span>
                        🗑️
                    </span>

                    Pembuangan Sampah

                </a>


                <!-- PENGADUAN -->

                <a
                    href="#"
                    class="nav-item">

                    <span>
                        📮
                    </span>

                    Pengaduan

                </a>


                <!-- PENGUMUMAN -->

                <a
                    href="#"
                    class="nav-item">

                    <span>
                        📢
                    </span>

                    Pengumuman

                </a>


                <!-- MANAJEMEN USER -->

                <a
                    href="<?= e($manajemen_user_url) ?>"
                    class="nav-item">

                    <span>
                        ⚙️
                    </span>

                    Manajemen Pengguna

                </a>


            </nav>


            <!-- LOGOUT -->

            <div class="sidebar-footer">

                <a
                    href="<?= e($logout_url) ?>"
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
            id="overlay">
        </div>


        <!--
========================================================
MAIN
========================================================
-->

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
                        Verifikasi Pembayaran
                    </h1>

                    <p>
                        Periksa pembayaran iuran warga
                    </p>

                </div>


                <div class="topbar-user">

                    <span class="user-role">

                        <?= e(
                            ucwords(
                                str_replace(
                                    '_',
                                    ' ',
                                    $role
                                )
                            )
                        ) ?>

                    </span>


                    <div class="avatar">

                        <?= e($avatar) ?>

                    </div>


                    <span class="user-name">

                        <?= e($nama_user) ?>

                    </span>

                </div>


            </header>


            <!-- CONTENT -->

            <main class="content">


                <!-- INTRO -->

                <section class="verification-intro">

                    <h2>
                        Pembayaran Menunggu Verifikasi
                    </h2>

                    <p>
                        Periksa bukti pembayaran warga sebelum
                        menyetujui atau menolak pembayaran.
                    </p>

                </section>


                <!--
        =================================================
        STATISTIK
        =================================================
        -->

                <section class="verification-stat">


                    <!-- MENUNGGU GLOBAL -->

                    <div class="verification-stat-card">

                        <div class="verification-stat-icon blue">
                            🔄
                        </div>

                        <div>

                            <p class="verification-stat-label">
                                Total Menunggu
                            </p>

                            <h3 class="verification-stat-value">

                                <?= number_format(
                                    $total_global_menunggu
                                ) ?>

                            </h3>

                            <p class="verification-stat-sub">
                                seluruh pembayaran
                            </p>

                        </div>

                    </div>


                    <!-- NOMINAL GLOBAL -->

                    <div class="verification-stat-card">

                        <div class="verification-stat-icon orange">
                            💰
                        </div>

                        <div>

                            <p class="verification-stat-label">
                                Total Nominal
                            </p>

                            <h3 class="verification-stat-value">

                                <?= e(
                                    rupiah(
                                        $total_global_nominal
                                    )
                                ) ?>

                            </h3>

                            <p class="verification-stat-sub">
                                seluruh pembayaran menunggu
                            </p>

                        </div>

                    </div>


                    <!-- FILTER RESULT -->

                    <div class="verification-stat-card">

                        <div class="verification-stat-icon green">
                            📋
                        </div>

                        <div>

                            <p class="verification-stat-label">
                                Ditampilkan
                            </p>

                            <h3 class="verification-stat-value">

                                <?= number_format(
                                    $total_menunggu
                                ) ?>

                            </h3>

                            <p class="verification-stat-sub">
                                sesuai filter
                            </p>

                        </div>

                    </div>


                </section>


                <!--
        =================================================
        FILTER
        =================================================
        -->

                <section class="panel">


                    <div class="panel-header">

                        <h3>
                            Filter Pembayaran
                        </h3>

                    </div>


                    <div class="panel-body">


                        <form
                            method="GET"
                            action=""
                            class="verification-filter">


                            <div class="form-group">

                                <label for="periode">
                                    Periode
                                </label>

                                <input
                                    type="month"
                                    name="periode"
                                    id="periode"
                                    value="<?= e(
                                                $filter_periode
                                            ) ?>">

                            </div>


                            <div class="filter-actions">

                                <button
                                    type="submit"
                                    class="btn-filter">

                                    Tampilkan

                                </button>


                                <a
                                    href="<?= e(
                                                $verifikasi_url
                                            ) ?>"
                                    class="btn-reset">

                                    Reset

                                </a>

                            </div>


                        </form>


                    </div>

                </section>


                <!--
        =================================================
        DATA PEMBAYARAN
        =================================================
        -->

                <section class="panel">


                    <div class="panel-header">

                        <h3>
                            Daftar Pembayaran
                        </h3>

                    </div>


                    <div class="panel-body">


                        <div class="table-wrap">


                            <?php if (!empty($pembayaran)): ?>


                                <table class="verification-table">


                                    <thead>

                                        <tr>

                                            <th>
                                                No
                                            </th>

                                            <th>
                                                Warga
                                            </th>

                                            <th>
                                                KK
                                            </th>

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
                                                Tanggal Bayar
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


                                        <?php
                                        $no = 1;
                                        ?>


                                        <?php foreach (
                                            $pembayaran
                                            as $item
                                        ): ?>


                                            <tr>


                                                <!-- NO -->

                                                <td>
                                                    <?= $no++ ?>
                                                </td>


                                                <!-- WARGA -->

                                                <td>

                                                    <div class="warga-name">

                                                        <?= e(
                                                            $item['nama_warga']
                                                                ?: '-'
                                                        ) ?>

                                                    </div>

                                                    <div class="warga-username">

                                                        @<?= e(
                                                                $item['username']
                                                            ) ?>

                                                    </div>

                                                </td>


                                                <!-- KK -->

                                                <td>

                                                    <div class="kk-number">

                                                        <?= e(
                                                            $item['no_kk']
                                                        ) ?>

                                                    </div>

                                                    <div class="kk-detail">

                                                        <?= e(
                                                            $item['blok']
                                                                ?: '-'
                                                        ) ?>

                                                    </div>

                                                </td>


                                                <!-- PERIODE -->

                                                <td>

                                                    <span class="periode">

                                                        <?=
                                                        e(
                                                            date(
                                                                'm/Y',
                                                                strtotime(
                                                                    $item['periode']
                                                                        . '-01'
                                                                )
                                                            )
                                                        )
                                                        ?>

                                                    </span>

                                                </td>


                                                <!-- JENIS -->

                                                <td>

                                                    <?= e(
                                                        $item['jenis_iuran']
                                                    ) ?>

                                                </td>


                                                <!-- NOMINAL -->

                                                <td>

                                                    <span class="nominal">

                                                        <?= e(
                                                            rupiah(
                                                                $item['nominal_pembayaran']
                                                            )
                                                        ) ?>

                                                    </span>

                                                </td>


                                                <!-- TANGGAL BAYAR -->

                                                <td>

                                                    <span
                                                        style="
                                                    font-size:11px;
                                                    color:#64748b;
                                                    white-space:nowrap;
                                                ">

                                                        <?= e(
                                                            format_tanggal(
                                                                $item['tanggal_pembayaran']
                                                            )
                                                        ) ?>

                                                    </span>

                                                </td>


                                                <!-- STATUS -->

                                                <td>

                                                    <span
                                                        class="badge badge-menunggu">

                                                        Menunggu

                                                    </span>

                                                </td>


                                                <!-- AKSI -->

                                                <td>

                                                    <a
                                                        href="<?= e(
                                                                    url(
                                                                        '/PAGES/ADMIN/verifikasi_pembayaran_detail.php?id='
                                                                            . (int) $item['pembayaran_id']
                                                                    )
                                                                ) ?>"
                                                        class="verifikasi-action">

                                                        Periksa

                                                    </a>

                                                </td>


                                            </tr>


                                        <?php endforeach; ?>


                                    </tbody>


                                </table>


                            <?php else: ?>


                                <div class="empty">

                                    <div class="empty-icon">
                                        ✓
                                    </div>

                                    <div class="empty-title">
                                        Tidak ada pembayaran menunggu
                                    </div>

                                    <div>
                                        Semua pembayaran saat ini
                                        sudah diproses.
                                    </div>

                                </div>


                            <?php endif; ?>


                        </div>


                    </div>


                </section>


            </main>


        </div>
        ```

    </div>

    <!--
============================================================
JAVASCRIPT SIDEBAR MOBILE
============================================================
-->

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