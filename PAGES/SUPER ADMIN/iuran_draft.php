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


/*
============================================================
DATA SESSION
============================================================
*/

$username = $_SESSION['username'] ?? 'Admin';
$role     = $_SESSION['role'] ?? 'admin';


/*
============================================================
NAMA USER
============================================================
*/

$nama_user = $username;

$avatar = 'A';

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
PESAN
============================================================
*/

$success = '';
$error   = '';


/*
============================================================
TAMBAH TAGIHAN
============================================================
*/

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['tambah_tagihan'])
) {

    if (
        !isset($_POST['csrf_token'])
        || !hash_equals(
            $_SESSION['csrf_token'],
            $_POST['csrf_token']
        )
    ) {

        $error = 'Token keamanan tidak valid.';
    } else {

        $kk_id = (int) ($_POST['kk_id'] ?? 0);

        $jenis_iuran_id = (int) (
            $_POST['jenis_iuran_id'] ?? 0
        );

        $periode = trim(
            $_POST['periode'] ?? ''
        );

        $nominal = (float) (
            $_POST['nominal'] ?? 0
        );


        /*
        --------------------------------------------
        VALIDASI
        --------------------------------------------
        */

        if (
            $kk_id <= 0
            || $jenis_iuran_id <= 0
        ) {

            $error = 'Kartu keluarga dan jenis iuran wajib dipilih.';
        } elseif (
            !preg_match(
                '/^\d{4}-\d{2}$/',
                $periode
            )
        ) {

            $error = 'Periode iuran tidak valid.';
        } elseif ($nominal <= 0) {

            $error = 'Nominal iuran harus lebih dari 0.';
        } else {

            /*
            ----------------------------------------
            CEK KK
            ----------------------------------------
            */

            $stmt = $pdo->prepare("
                SELECT id
                FROM kartu_keluarga
                WHERE id = ?
                LIMIT 1
            ");

            $stmt->execute([
                $kk_id
            ]);

            $kk_exists = $stmt->fetchColumn();


            if (!$kk_exists) {

                $error = 'Kartu keluarga tidak ditemukan.';
            } else {

                /*
                ------------------------------------
                CEK JENIS IURAN
                ------------------------------------
                */

                $stmt = $pdo->prepare("
                    SELECT
                        id,
                        nominal_default
                    FROM jenis_iuran
                    WHERE id = ?
                      AND is_active = 1
                    LIMIT 1
                ");

                $stmt->execute([
                    $jenis_iuran_id
                ]);

                $jenis_exists = $stmt->fetch(
                    PDO::FETCH_ASSOC
                );


                if (!$jenis_exists) {

                    $error = 'Jenis iuran tidak ditemukan atau sudah tidak aktif.';
                } else {

                    /*
                    --------------------------------
                    CEK DUPLIKAT
                    --------------------------------
                    */

                    $stmt = $pdo->prepare("
                        SELECT id
                        FROM tagihan_iuran
                        WHERE kk_id = ?
                          AND jenis_iuran_id = ?
                          AND periode = ?
                        LIMIT 1
                    ");

                    $stmt->execute([
                        $kk_id,
                        $jenis_iuran_id,
                        $periode
                    ]);

                    $duplicate = $stmt->fetchColumn();


                    if ($duplicate) {

                        $error = 'Tagihan untuk KK, jenis iuran, dan periode tersebut sudah ada.';
                    } else {

                        /*
                        ----------------------------
                        INSERT TAGIHAN
                        ----------------------------
                        */

                        try {

                            $stmt = $pdo->prepare("
                                INSERT INTO tagihan_iuran
                                (
                                    kk_id,
                                    jenis_iuran_id,
                                    periode,
                                    nominal,
                                    status
                                )
                                VALUES
                                (
                                    ?,
                                    ?,
                                    ?,
                                    ?,
                                    'BELUM_LUNAS'
                                )
                            ");

                            $stmt->execute([
                                $kk_id,
                                $jenis_iuran_id,
                                $periode,
                                $nominal
                            ]);

                            $success = 'Tagihan berhasil dibuat.';
                        } catch (PDOException $e) {

                            if (
                                isset($e->errorInfo[1])
                                && (int) $e->errorInfo[1] === 1062
                            ) {

                                $error = 'Tagihan tersebut sudah ada.';
                            } else {

                                $error = 'Terjadi kesalahan saat membuat tagihan.';
                            }
                        }
                    }
                }
            }
        }
    }
}


/*
============================================================
HAPUS TAGIHAN
============================================================
*/

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['hapus_tagihan'])
) {

    if (
        !isset($_POST['csrf_token'])
        || !hash_equals(
            $_SESSION['csrf_token'],
            $_POST['csrf_token']
        )
    ) {

        $error = 'Token keamanan tidak valid.';
    } else {

        $tagihan_id = (int) (
            $_POST['tagihan_id'] ?? 0
        );

        if ($tagihan_id <= 0) {

            $error = 'ID tagihan tidak valid.';
        } else {

            /*
            ----------------------------------------
            CEK PEMBAYARAN
            ----------------------------------------
            */

            $stmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM pembayaran_iuran
                WHERE tagihan_id = ?
            ");

            $stmt->execute([
                $tagihan_id
            ]);

            $jumlah_pembayaran = (int) (
                $stmt->fetchColumn()
            );


            if ($jumlah_pembayaran > 0) {

                $error = 'Tagihan tidak dapat dihapus karena sudah memiliki data pembayaran.';
            } else {

                /*
                ------------------------------------
                HAPUS
                ------------------------------------
                */

                $stmt = $pdo->prepare("
                    DELETE FROM tagihan_iuran
                    WHERE id = ?
                ");

                $stmt->execute([
                    $tagihan_id
                ]);

                if ($stmt->rowCount() > 0) {

                    $success = 'Tagihan berhasil dihapus.';
                } else {

                    $error = 'Tagihan tidak ditemukan.';
                }
            }
        }
    }
}


/*
============================================================
DATA KARTU KELUARGA
============================================================
*/

$stmt = $pdo->query("
    SELECT
        kk.id,
        kk.no_kk,
        kk.alamat,
        kk.blok,
        (
            SELECT GROUP_CONCAT(
                w.nama
                ORDER BY w.nama
                SEPARATOR ', '
            )
            FROM warga w
            WHERE w.kk_id = kk.id
        ) AS nama_warga
    FROM kartu_keluarga kk
    ORDER BY kk.no_kk ASC
");

$kartu_keluarga = $stmt->fetchAll(
    PDO::FETCH_ASSOC
);


/*
============================================================
JENIS IURAN AKTIF
============================================================
*/

$stmt = $pdo->query("
    SELECT
        id,
        nama,
        nominal_default
    FROM jenis_iuran
    WHERE is_active = 1
    ORDER BY nama ASC
");

$jenis_iuran = $stmt->fetchAll(
    PDO::FETCH_ASSOC
);


/*
============================================================
FILTER
============================================================
*/

$filter_periode = trim(
    $_GET['periode'] ?? ''
);

$filter_status = trim(
    $_GET['status'] ?? ''
);


/*
============================================================
DATA TAGIHAN
============================================================
*/

$sql = "
    SELECT
        t.id,
        t.periode,
        t.nominal,
        t.status,
        t.created_at,

        kk.no_kk,
        kk.alamat,
        kk.blok,

        ji.nama AS jenis_iuran,

        (
            SELECT GROUP_CONCAT(
                w.nama
                ORDER BY w.nama
                SEPARATOR ', '
            )
            FROM warga w
            WHERE w.kk_id = kk.id
        ) AS nama_warga

    FROM tagihan_iuran t

    INNER JOIN kartu_keluarga kk
        ON kk.id = t.kk_id

    INNER JOIN jenis_iuran ji
        ON ji.id = t.jenis_iuran_id

    WHERE 1 = 1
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
FILTER STATUS
============================================================
*/

if ($filter_status !== '') {

    $sql .= "
        AND t.status = ?
    ";

    $params[] = $filter_status;
}


/*
============================================================
ORDER
============================================================
*/

$sql .= "
    ORDER BY
        t.periode DESC,
        kk.no_kk ASC
";


$stmt = $pdo->prepare($sql);

$stmt->execute($params);

$tagihan = $stmt->fetchAll(
    PDO::FETCH_ASSOC
);


/*
============================================================
STATISTIK
============================================================
*/

$total_tagihan       = count($tagihan);
$total_belum_lunas   = 0;
$total_menunggu      = 0;
$total_lunas         = 0;
$total_ditolak       = 0;
$total_nominal       = 0;


foreach ($tagihan as $item) {

    $total_nominal += (float) $item['nominal'];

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

$manajemen_user_url = url(
    '/PAGES/ADMIN/manajemen-pengguna.php'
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
        Kelola Iuran Warga — SIWARGA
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
        PANEL TAMBAHAN
        ====================================================
        */

        .form-panel {
            margin-bottom: 20px;
        }


        /*
        ====================================================
        FORM IURAN
        ====================================================
        */

        .iuran-form-grid {

            display: grid;

            grid-template-columns:
                repeat(4, minmax(0, 1fr));

            gap: 16px;

        }


        .form-group {

            display: flex;

            flex-direction: column;

            gap: 7px;

        }


        .form-group label {

            font-size: 12px;

            font-weight: 600;

            color: #374151;

        }


        .form-group input,
        .form-group select {

            width: 100%;

            box-sizing: border-box;

            padding: 10px 12px;

            border: 1px solid #e2e8f0;

            border-radius: 9px;

            background: #fff;

            color: #1f2937;

            font-size: 13px;

            outline: none;

            transition: .2s ease;

        }


        .form-group input:focus,
        .form-group select:focus {

            border-color: #4f46e5;

            box-shadow:
                0 0 0 3px rgba(79, 70, 229, .08);

        }


        .form-action {

            display: flex;

            align-items: flex-end;

        }


        .btn-primary {

            width: 100%;

            border: 0;

            border-radius: 9px;

            padding: 11px 15px;

            background: #4f46e5;

            color: #fff;

            font-size: 13px;

            font-weight: 600;

            cursor: pointer;

            transition: .2s ease;

        }


        .btn-primary:hover {

            background: #4338ca;

        }


        /*
        ====================================================
        FILTER
        ====================================================
        */

        .filter-box {

            display: grid;

            grid-template-columns:
                1fr 1fr auto auto;

            gap: 12px;

            align-items: end;

            padding: 18px;

            background: #f8fafc;

            border-radius: 12px;

            margin-bottom: 18px;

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
        STAT CARD
        ====================================================
        */

        .stat-card {

            min-width: 0;

        }


        /*
        ====================================================
        STATUS BADGE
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


        .badge-belum {

            background: #fff7ed;

            color: #c2410c;

        }


        .badge-menunggu {

            background: #eff6ff;

            color: #2563eb;

        }


        .badge-lunas {

            background: #ecfdf5;

            color: #059669;

        }


        .badge-ditolak {

            background: #fef2f2;

            color: #dc2626;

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
        PERIODE
        ====================================================
        */

        .periode {

            font-weight: 600;

            color: #374151;

            white-space: nowrap;

        }


        /*
        ====================================================
        KK
        ====================================================
        */

        .kk-number {

            font-weight: 700;

            color: #111827;

        }


        .kk-name {

            margin-top: 3px;

            color: #64748b;

            font-size: 11px;

            line-height: 1.4;

        }


        /*
        ====================================================
        ACTION
        ====================================================
        */

        .action-delete {

            border: 0;

            background: #fef2f2;

            color: #dc2626;

            border-radius: 8px;

            padding: 7px 10px;

            font-size: 11px;

            font-weight: 600;

            cursor: pointer;

            transition: .2s ease;

        }


        .action-delete:hover {

            background: #fee2e2;

        }


        .action-disabled {

            color: #94a3b8;

            font-size: 11px;

        }


        /*
        ====================================================
        ALERT
        ====================================================
        */

        .iuran-alert {

            padding: 12px 15px;

            border-radius: 10px;

            margin-bottom: 18px;

            font-size: 12px;

            font-weight: 500;

        }


        .iuran-alert.success {

            background: #ecfdf5;

            border: 1px solid #a7f3d0;

            color: #047857;

        }


        .iuran-alert.error {

            background: #fef2f2;

            border: 1px solid #fecaca;

            color: #b91c1c;

        }


        /*
        ====================================================
        EMPTY
        ====================================================
        */

        .empty {

            padding: 45px 20px;

            text-align: center;

            color: #94a3b8;

            font-size: 12px;

        }


        /*
        ====================================================
        MOBILE
        ====================================================
        */

        @media (max-width: 1100px) {

            .iuran-form-grid {

                grid-template-columns:
                    repeat(2, minmax(0, 1fr));

            }

            .filter-box {

                grid-template-columns:
                    1fr 1fr;

            }

            .filter-actions {

                grid-column: 1 / -1;

            }

        }


        @media (max-width: 768px) {

            .iuran-form-grid {

                grid-template-columns: 1fr;

            }


            .filter-box {

                grid-template-columns: 1fr;

            }


            .filter-actions {

                grid-column: auto;

                width: 100%;

            }


            .btn-filter,
            .btn-reset {

                flex: 1;

            }


            .table-wrap {

                overflow-x: auto;

            }


            .data-table {

                min-width: 900px;

            }

        }
    </style>

</head>


<body>


    <div class="layout">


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
                    href="#"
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


            <!--
        ====================================================
        TOPBAR
        ====================================================
        -->

            <header class="topbar">


                <button
                    class="menu-toggle"
                    id="menuToggle"
                    aria-label="Buka menu">

                    ☰

                </button>


                <div class="topbar-title">

                    <h1>
                        Kelola Iuran Warga
                    </h1>

                    <p>
                        Membuat dan mengelola tagihan iuran warga
                    </p>

                </div>


                <div class="topbar-user">

                    <span class="user-role">
                        <?= e(ucwords(str_replace('_', ' ', $role))) ?>
                    </span>

                    <div class="avatar">
                        <?= e($avatar) ?>
                    </div>

                    <span class="user-name">
                        <?= e($nama_user) ?>
                    </span>

                </div>


            </header>


            <!--
        ====================================================
        CONTENT
        ====================================================
        -->

            <main class="content">


                <!--
            =================================================
            ALERT
            =================================================
            -->

                <?php if ($success !== ''): ?>

                    <div class="iuran-alert success">

                        ✓

                        <?= e($success) ?>

                    </div>

                <?php endif; ?>


                <?php if ($error !== ''): ?>

                    <div class="iuran-alert error">

                        ⚠

                        <?= e($error) ?>

                    </div>

                <?php endif; ?>


                <!--
            =================================================
            STAT CARDS
            =================================================
            -->

                <section class="stats-grid">


                    <!-- TOTAL -->

                    <div class="stat-card">

                        <div class="stat-icon icon-purple">
                            💰
                        </div>

                        <div class="stat-info">

                            <p class="stat-label">
                                Total Tagihan
                            </p>

                            <h2 class="stat-value">
                                <?= number_format($total_tagihan) ?>
                            </h2>

                            <p class="stat-sub">
                                tagihan tercatat
                            </p>

                        </div>

                    </div>


                    <!-- BELUM LUNAS -->

                    <div class="stat-card">

                        <div class="stat-icon icon-pink">
                            ⚠️
                        </div>

                        <div class="stat-info">

                            <p class="stat-label">
                                Belum Lunas
                            </p>

                            <h2 class="stat-value">
                                <?= number_format($total_belum_lunas) ?>
                            </h2>

                            <p class="stat-sub">
                                menunggu pembayaran
                            </p>

                        </div>

                    </div>


                    <!-- MENUNGGU -->

                    <div class="stat-card">

                        <div class="stat-icon icon-blue">
                            🔄
                        </div>

                        <div class="stat-info">

                            <p class="stat-label">
                                Menunggu Verifikasi
                            </p>

                            <h2 class="stat-value">
                                <?= number_format($total_menunggu) ?>
                            </h2>

                            <p class="stat-sub">
                                pembayaran
                            </p>

                        </div>

                    </div>


                    <!-- LUNAS -->

                    <div class="stat-card">

                        <div class="stat-icon icon-green">
                            ✓
                        </div>

                        <div class="stat-info">

                            <p class="stat-label">
                                Lunas
                            </p>

                            <h2 class="stat-value">
                                <?= number_format($total_lunas) ?>
                            </h2>

                            <p class="stat-sub">
                                tagihan selesai
                            </p>

                        </div>

                    </div>


                </section>


                <!--
            =================================================
            TOTAL NOMINAL
            =================================================
            -->

                <section
                    class="account-progress"
                    style="margin-bottom:20px;">

                    <div class="progress-header">

                        <h3>
                            Total Nominal Tagihan
                        </h3>

                        <span class="progress-value">
                            <?= e(rupiah($total_nominal)) ?>
                        </span>

                    </div>

                    <p
                        style="
                        margin:0;
                        color:#94a3b8;
                        font-size:11px;
                    ">

                        Total nominal berdasarkan data tagihan
                        yang sedang ditampilkan.

                    </p>

                </section>


                <!--
            =================================================
            BUAT TAGIHAN
            =================================================
            -->

                <section class="panel form-panel">


                    <div class="panel-header">

                        <h3>
                            Buat Tagihan Baru
                        </h3>

                    </div>


                    <div class="panel-body">


                        <form
                            method="POST"
                            action="">


                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= e($csrf_token) ?>">


                            <div class="iuran-form-grid">


                                <!-- KK -->

                                <div class="form-group">

                                    <label for="kk_id">
                                        Kartu Keluarga
                                    </label>

                                    <select
                                        name="kk_id"
                                        id="kk_id"
                                        required>

                                        <option value="">
                                            -- Pilih KK --
                                        </option>

                                        <?php foreach (
                                            $kartu_keluarga
                                            as $kk
                                        ): ?>

                                            <option
                                                value="<?= (int) $kk['id'] ?>">

                                                <?= e($kk['no_kk']) ?>

                                                —

                                                <?= e(
                                                    $kk['nama_warga']
                                                        ?: 'Belum ada nama warga'
                                                ) ?>

                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                </div>


                                <!-- JENIS IURAN -->

                                <div class="form-group">

                                    <label for="jenis_iuran_id">
                                        Jenis Iuran
                                    </label>

                                    <select
                                        name="jenis_iuran_id"
                                        id="jenis_iuran_id"
                                        required>

                                        <option value="">
                                            -- Pilih Jenis Iuran --
                                        </option>

                                        <?php foreach (
                                            $jenis_iuran
                                            as $jenis
                                        ): ?>

                                            <option
                                                value="<?= (int) $jenis['id'] ?>"
                                                data-nominal="<?= e($jenis['nominal_default']) ?>">

                                                <?= e($jenis['nama']) ?>

                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                </div>


                                <!-- PERIODE -->

                                <div class="form-group">

                                    <label for="periode">
                                        Periode
                                    </label>

                                    <input
                                        type="month"
                                        name="periode"
                                        id="periode"
                                        value="<?= e(
                                                    $_POST['periode']
                                                        ?? date('Y-m')
                                                ) ?>"
                                        required>

                                </div>


                                <!-- NOMINAL -->

                                <div class="form-group">

                                    <label for="nominal">
                                        Nominal
                                    </label>

                                    <input
                                        type="number"
                                        name="nominal"
                                        id="nominal"
                                        min="1"
                                        step="1"
                                        value="<?= e(
                                                    $_POST['nominal']
                                                        ?? ''
                                                ) ?>"
                                        placeholder="Masukkan nominal"
                                        required>

                                </div>


                                <!-- BUTTON -->

                                <div class="form-action">

                                    <button
                                        type="submit"
                                        name="tambah_tagihan"
                                        class="btn-primary">

                                        + Buat Tagihan

                                    </button>

                                </div>


                            </div>


                        </form>


                    </div>


                </section>


                <!--
            =================================================
            DATA TAGIHAN
            =================================================
            -->

                <section class="panel">


                    <div class="panel-header">

                        <h3>
                            Daftar Tagihan
                        </h3>

                    </div>


                    <div class="panel-body">


                        <!--
                    ==========================================
                    FILTER
                    ==========================================
                    -->

                        <form
                            method="GET"
                            action=""
                            class="filter-box">


                            <div class="form-group">

                                <label for="filter_periode">
                                    Periode
                                </label>

                                <input
                                    type="month"
                                    name="periode"
                                    id="filter_periode"
                                    value="<?= e(
                                                $filter_periode
                                            ) ?>">

                            </div>


                            <div class="form-group">

                                <label for="filter_status">
                                    Status
                                </label>

                                <select
                                    name="status"
                                    id="filter_status">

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

                            </div>


                            <div class="filter-actions">

                                <button
                                    type="submit"
                                    class="btn-filter">

                                    Tampilkan

                                </button>


                                <a
                                    href="<?= e(
                                                $_SERVER['PHP_SELF']
                                            ) ?>"
                                    class="btn-reset">

                                    Reset

                                </a>

                            </div>


                        </form>


                        <!--
                    ==========================================
                    TABLE
                    ==========================================
                    -->

                        <div class="table-wrap">


                            <?php if (!empty($tagihan)): ?>


                                <table class="data-table">


                                    <thead>

                                        <tr>

                                            <th>
                                                No
                                            </th>

                                            <th>
                                                Periode
                                            </th>

                                            <th>
                                                KK
                                            </th>

                                            <th>
                                                Nama Warga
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
                                            $tagihan
                                            as $item
                                        ): ?>


                                            <tr>


                                                <!-- NO -->

                                                <td>

                                                    <?= $no++ ?>

                                                </td>


                                                <!-- PERIODE -->

                                                <td>

                                                    <span class="periode">

                                                        <?= e(
                                                            date(
                                                                'm/Y',
                                                                strtotime(
                                                                    $item['periode'] . '-01'
                                                                )
                                                            )
                                                        ) ?>

                                                    </span>

                                                </td>


                                                <!-- KK -->

                                                <td>

                                                    <div class="kk-number">

                                                        <?= e(
                                                            $item['no_kk']
                                                        ) ?>

                                                    </div>

                                                </td>


                                                <!-- WARGA -->

                                                <td>

                                                    <div class="kk-name">

                                                        <?= e(
                                                            $item['nama_warga']
                                                                ?: '-'
                                                        ) ?>

                                                    </div>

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
                                                                $item['nominal']
                                                            )
                                                        ) ?>

                                                    </span>

                                                </td>


                                                <!-- STATUS -->

                                                <td>


                                                    <?php

                                                    switch ($item['status']):

                                                        case 'BELUM_LUNAS':

                                                    ?>

                                                            <span
                                                                class="badge badge-belum">

                                                                Belum Lunas

                                                            </span>

                                                        <?php

                                                            break;

                                                        case 'MENUNGGU_VERIFIKASI':

                                                        ?>

                                                            <span
                                                                class="badge badge-menunggu">

                                                                Menunggu Verifikasi

                                                            </span>

                                                        <?php

                                                            break;

                                                        case 'LUNAS':

                                                        ?>

                                                            <span
                                                                class="badge badge-lunas">

                                                                Lunas

                                                            </span>

                                                        <?php

                                                            break;

                                                        case 'DITOLAK':

                                                        ?>

                                                            <span
                                                                class="badge badge-ditolak">

                                                                Ditolak

                                                            </span>

                                                        <?php

                                                            break;

                                                        default:

                                                        ?>

                                                            <span
                                                                class="badge">

                                                                <?= e(
                                                                    $item['status']
                                                                ) ?>

                                                            </span>

                                                    <?php

                                                    endswitch;

                                                    ?>


                                                </td>


                                                <!-- DIBUAT -->

                                                <td>

                                                    <span
                                                        style="
                                                        font-size:11px;
                                                        color:#64748b;
                                                        white-space:nowrap;
                                                    ">

                                                        <?= e(
                                                            date(
                                                                'd/m/Y H:i',
                                                                strtotime(
                                                                    $item['created_at']
                                                                )
                                                            )
                                                        ) ?>

                                                    </span>

                                                </td>


                                                <!-- AKSI -->

                                                <td>


                                                    <form
                                                        method="POST"
                                                        action=""
                                                        onsubmit="
                                                        return confirm(
                                                            'Hapus tagihan ini?'
                                                        );
                                                    ">


                                                        <input
                                                            type="hidden"
                                                            name="csrf_token"
                                                            value="<?= e(
                                                                        $csrf_token
                                                                    ) ?>">


                                                        <input
                                                            type="hidden"
                                                            name="tagihan_id"
                                                            value="<?= (int) $item['id'] ?>">


                                                        <?php
                                                        /*
                                                    Hanya tampilkan
                                                    tombol hapus apabila
                                                    belum ada pembayaran.
                                                    */
                                                        ?>

                                                        <?php

                                                        $stmtPembayaran = $pdo->prepare("
                                                        SELECT COUNT(*)
                                                        FROM pembayaran_iuran
                                                        WHERE tagihan_id = ?
                                                    ");

                                                        $stmtPembayaran->execute([
                                                            $item['id']
                                                        ]);

                                                        $adaPembayaran = (
                                                            (int) $stmtPembayaran->fetchColumn()
                                                        ) > 0;

                                                        ?>


                                                        <?php if (!$adaPembayaran): ?>

                                                            <button
                                                                type="submit"
                                                                name="hapus_tagihan"
                                                                class="action-delete">

                                                                Hapus

                                                            </button>

                                                        <?php else: ?>

                                                            <span class="action-disabled">

                                                                Sudah dibayar

                                                            </span>

                                                        <?php endif; ?>


                                                    </form>


                                                </td>


                                            </tr>


                                        <?php endforeach; ?>


                                    </tbody>


                                </table>


                            <?php else: ?>


                                <div class="empty">

                                    💰

                                    <br>
                                    <br>

                                    Belum ada data tagihan.

                                </div>


                            <?php endif; ?>


                        </div>


                    </div>


                </section>


            </main>


        </div>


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


        /*
        ============================================================
        AUTO NOMINAL JENIS IURAN
        ============================================================
        */

        const jenisSelect =
            document.getElementById(
                'jenis_iuran_id'
            );

        const nominalInput =
            document.getElementById(
                'nominal'
            );


        if (
            jenisSelect &&
            nominalInput
        ) {

            jenisSelect.addEventListener(
                'change',
                function() {

                    const selected =
                        this.options[
                            this.selectedIndex
                        ];

                    const nominal =
                        selected.getAttribute(
                            'data-nominal'
                        );


                    if (nominal) {

                        nominalInput.value =
                            Math.round(
                                parseFloat(nominal)
                            );

                    }

                }
            );

        }
    </script>


</body>

</html>