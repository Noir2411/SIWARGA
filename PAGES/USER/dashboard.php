<?php

/*
=====================================================
DASHBOARD WARGA - SIWARGA
=====================================================
Lokasi:
PAGES/USER/dashboard.php

Akses:
- Hanya role warga

Data warga dihubungkan melalui:
users.id
    ↓
warga.user_id
    ↓
warga.kk_id
    ↓
kartu_keluarga.id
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

Logout dilakukan melalui:
dashboard.php?logout=1
=====================================================
*/

if (isset($_GET['logout']) && $_GET['logout'] === '1') {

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

PENTING:
Tidak menggunakan $_GET['id'].

Data dicari berdasarkan:
warga.user_id = session user_id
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
JIKA DATA WARGA TIDAK DITEMUKAN
=====================================================
*/

if (!$warga) {

    /*
    Jangan langsung menghapus session.
    Tampilkan halaman informasi agar mudah
    mengetahui jika hubungan akun-warga belum ada.
    */

    $data_warga_tidak_ditemukan = true;
} else {

    $data_warga_tidak_ditemukan = false;


    /*
    ================================================
    AMBIL SEMUA ANGGOTA KELUARGA
    ================================================
    */

    $stmtAnggota = $pdo->prepare(
        "SELECT
            id,
            nama,
            user_id

         FROM warga

         WHERE kk_id = ?

         ORDER BY id ASC"
    );

    $stmtAnggota->execute([
        (int)$warga['kk_id']
    ]);

    $anggota_keluarga =
        $stmtAnggota->fetchAll(PDO::FETCH_ASSOC);


    /*
    ================================================
    HITUNG JUMLAH ANGGOTA
    ================================================
    */

    $jumlah_anggota =
        count($anggota_keluarga);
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

    $hasil =
        strtoupper(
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

    ```
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Dashboard Warga — SIWARGA
    </title>


    <!-- CSS UTAMA PROJECT -->

    <link
        rel="stylesheet"
        href="../../ASSETS/dashboard.css">


    <style>
        /*
    =================================================
    TAMBAHAN STYLE DASHBOARD WARGA
    =================================================
    */

        .welcome-card {

            background:
                linear-gradient(135deg,
                    #4f46e5,
                    #6366f1);

            color: #fff;

            border-radius: 16px;

            padding: 28px;

            margin-bottom: 22px;

            box-shadow:
                0 8px 24px rgba(0, 0, 0, .08);

        }


        .welcome-card h2 {

            margin: 0 0 8px;

            font-size: 25px;

        }


        .welcome-card p {

            margin: 0;

            opacity: .9;

        }


        .welcome-avatar {

            width: 58px;

            height: 58px;

            border-radius: 50%;

            display: flex;

            align-items: center;

            justify-content: center;

            background: rgba(255, 255, 255, .2);

            color: #fff;

            font-size: 20px;

            font-weight: 700;

            margin-bottom: 15px;

        }


        .profile-summary {

            display: grid;

            grid-template-columns:
                repeat(4,
                    minmax(0,
                        1fr));

            gap: 16px;

            margin-bottom: 22px;

        }


        .summary-card {

            background: #fff;

            border-radius: 14px;

            padding: 20px;

            border: 1px solid #edf0f5;

            box-shadow:
                0 4px 14px rgba(0, 0, 0, .04);

        }


        .summary-icon {

            width: 42px;

            height: 42px;

            border-radius: 10px;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 20px;

            margin-bottom: 12px;

        }


        .summary-label {

            margin: 0 0 5px;

            color: #6b7280;

            font-size: 13px;

        }


        .summary-value {

            margin: 0;

            font-size: 18px;

            font-weight: 700;

            color: #111827;

            word-break: break-word;

        }


        .icon-purple {

            background: #f0eaff;

        }


        .icon-blue {

            background: #e8f1ff;

        }


        .icon-green {

            background: #e8f8ef;

        }


        .icon-orange {

            background: #fff2df;

        }


        .dashboard-grid {

            display: grid;

            grid-template-columns:
                minmax(0,
                    1.4fr) minmax(0,
                    1fr);

            gap: 20px;

        }


        .dashboard-panel {

            background: #fff;

            border-radius: 14px;

            border: 1px solid #edf0f5;

            box-shadow:
                0 4px 14px rgba(0, 0, 0, .04);

            overflow: hidden;

        }


        .dashboard-panel-header {

            display: flex;

            justify-content: space-between;

            align-items: center;

            padding: 18px 20px;

            border-bottom:
                1px solid #edf0f5;

        }


        .dashboard-panel-header h3 {

            margin: 0;

            font-size: 17px;

        }


        .dashboard-panel-body {

            padding: 20px;

        }


        .info-row {

            display: flex;

            justify-content: space-between;

            gap: 20px;

            padding: 13px 0;

            border-bottom:
                1px solid #f1f3f6;

        }


        .info-row:last-child {

            border-bottom: none;

        }


        .info-label {

            color: #6b7280;

            font-size: 14px;

        }


        .info-value {

            color: #111827;

            font-size: 14px;

            font-weight: 600;

            text-align: right;

        }


        .member-list {

            display: flex;

            flex-direction: column;

            gap: 12px;

        }


        .member-item {

            display: flex;

            align-items: center;

            gap: 12px;

            padding: 12px;

            background: #f8fafc;

            border-radius: 10px;

        }


        .member-avatar {

            width: 40px;

            height: 40px;

            border-radius: 50%;

            background: #eef2ff;

            color: #4f46e5;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 13px;

            font-weight: 700;

            flex-shrink: 0;

        }


        .member-info {

            min-width: 0;

            flex: 1;

        }


        .member-name {

            margin: 0;

            color: #111827;

            font-size: 14px;

            font-weight: 600;

        }


        .member-status {

            margin: 3px 0 0;

            color: #6b7280;

            font-size: 12px;

        }


        .status-badge {

            display: inline-flex;

            align-items: center;

            gap: 5px;

            padding: 5px 9px;

            border-radius: 20px;

            background: #e8f8ef;

            color: #16803c;

            font-size: 11px;

            font-weight: 600;

        }


        .status-badge.no-account {

            background: #fff4e5;

            color: #a15c00;

        }


        .quick-menu {

            display: grid;

            grid-template-columns:
                repeat(2,
                    minmax(0,
                        1fr));

            gap: 12px;

        }


        .quick-item {

            display: flex;

            align-items: center;

            gap: 10px;

            padding: 14px;

            border:
                1px solid #edf0f5;

            border-radius: 10px;

            text-decoration: none;

            color: #111827;

            transition: .2s;

            background: #fff;

        }


        .quick-item:hover {

            transform: translateY(-1px);

            border-color: #d9defa;

            background: #fafaff;

        }


        .quick-icon {

            width: 36px;

            height: 36px;

            border-radius: 9px;

            display: flex;

            align-items: center;

            justify-content: center;

            background: #f0f2ff;

            flex-shrink: 0;

        }


        .quick-text {

            font-size: 13px;

            font-weight: 600;

        }


        .notice-box {

            padding: 15px;

            border-radius: 10px;

            background: #f8fafc;

            color: #64748b;

            font-size: 13px;

            line-height: 1.6;

        }


        .empty-data {

            padding: 25px;

            text-align: center;

            color: #6b7280;

        }


        @media (max-width: 1000px) {

            .profile-summary {

                grid-template-columns:
                    repeat(2,
                        minmax(0,
                            1fr));

            }

            .dashboard-grid {

                grid-template-columns: 1fr;

            }

        }


        @media (max-width: 600px) {

            .profile-summary {

                grid-template-columns: 1fr;

            }

            .welcome-card {

                padding: 22px;

            }

            .welcome-card h2 {

                font-size: 21px;

            }

            .info-row {

                flex-direction: column;

                gap: 5px;

            }

            .info-value {

                text-align: left;

            }

        }
    </style>
    ```

</head>

<body>

    <div class="layout">

        ```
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
                    class="nav-item active">

                    <span>
                        📊
                    </span>

                    Dashboard

                </a>


                <!-- PROFIL -->

                <a
                    href="profil.php"
                    class="nav-item">

                    <span>
                        👤
                    </span>

                    Profil Saya

                </a>


                <!-- IURAN -->

                <a
                    href="iuran.php"
                    class="nav-item">

                    <span>
                        💰
                    </span>

                    Iuran Warga

                </a>


                <!-- KESEHATAN -->

                <a
                    href="kesehatan.php"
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


            </nav>


            <div class="sidebar-footer">


                <a
                    href="dashboard.php?logout=1"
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
                        Dashboard
                    </h1>

                    <p>
                        Portal Warga SIWARGA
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


                <?php if (
                    $data_warga_tidak_ditemukan
                ): ?>


                    <!-- =================================
                 DATA BELUM TERHUBUNG
                 ================================= -->

                    <section
                        class="dashboard-panel"
                        style="margin-bottom:20px;">

                        <div
                            class="dashboard-panel-body">

                            <div class="empty-data">

                                <div
                                    style="
                                font-size:42px;
                                margin-bottom:12px;
                            ">
                                    👤
                                </div>


                                <h3
                                    style="
                                margin:0 0 8px;
                                color:#111827;
                            ">
                                    Data Warga Belum Terhubung
                                </h3>


                                <p
                                    style="
                                margin:0;
                                line-height:1.6;
                            ">
                                    Akun Anda berhasil login,
                                    tetapi data akun belum
                                    terhubung dengan data warga.
                                    Silakan hubungi Admin atau
                                    Super Admin untuk pemeriksaan
                                    data.
                                </p>

                            </div>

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

                            Selamat datang,
                            <?= e($nama_tampilan) ?> 👋

                        </h2>


                        <p>

                            Selamat datang di
                            portal warga SIWARGA.
                            Anda dapat melihat informasi
                            keluarga dan layanan warga
                            dari halaman ini.

                        </p>


                    </section>


                    <!-- =================================
                 SUMMARY
                 ================================= -->

                    <section class="profile-summary">


                        <!-- NOMOR KK -->

                        <div class="summary-card">


                            <div
                                class="summary-icon icon-purple">
                                🪪
                            </div>


                            <p class="summary-label">
                                Nomor KK
                            </p>


                            <p class="summary-value">

                                <?= e(
                                    $warga['no_kk']
                                        ?: '-'
                                ) ?>

                            </p>


                        </div>


                        <!-- BLOK -->

                        <div class="summary-card">


                            <div
                                class="summary-icon icon-blue">
                                🏠
                            </div>


                            <p class="summary-label">
                                Blok
                            </p>


                            <p class="summary-value">

                                <?= e(
                                    $warga['blok']
                                        ?: '-'
                                ) ?>

                            </p>


                        </div>


                        <!-- JUMLAH KELUARGA -->

                        <div class="summary-card">


                            <div
                                class="summary-icon icon-green">
                                👨‍👩‍👧‍👦
                            </div>


                            <p class="summary-label">
                                Anggota Keluarga
                            </p>


                            <p class="summary-value">

                                <?= (int)$jumlah_anggota ?>
                                orang

                            </p>


                        </div>


                        <!-- STATUS -->

                        <div class="summary-card">


                            <div
                                class="summary-icon icon-orange">
                                ✅
                            </div>


                            <p class="summary-label">
                                Status Akun
                            </p>


                            <p class="summary-value">

                                Aktif

                            </p>


                        </div>


                    </section>


                    <!-- =================================
                 GRID
                 ================================= -->

                    <section class="dashboard-grid">


                        <!-- =================================
                     DATA KELUARGA
                     ================================= -->

                        <div class="dashboard-panel">


                            <div
                                class="dashboard-panel-header">

                                <h3>
                                    Data Keluarga
                                </h3>

                            </div>


                            <div
                                class="dashboard-panel-body">


                                <div class="info-row">

                                    <span
                                        class="info-label">
                                        Nama
                                    </span>


                                    <span
                                        class="info-value">

                                        <?= e(
                                            $warga['nama']
                                        ) ?>

                                    </span>

                                </div>


                                <div class="info-row">

                                    <span
                                        class="info-label">
                                        Nomor KK
                                    </span>


                                    <span
                                        class="info-value">

                                        <?= e(
                                            $warga['no_kk']
                                                ?: '-'
                                        ) ?>

                                    </span>

                                </div>


                                <div class="info-row">

                                    <span
                                        class="info-label">
                                        Alamat
                                    </span>


                                    <span
                                        class="info-value">

                                        <?= e(
                                            $warga['alamat']
                                                ?: '-'
                                        ) ?>

                                    </span>

                                </div>


                                <div class="info-row">

                                    <span
                                        class="info-label">
                                        Blok
                                    </span>


                                    <span
                                        class="info-value">

                                        <?= e(
                                            $warga['blok']
                                                ?: '-'
                                        ) ?>

                                    </span>

                                </div>


                                <div class="info-row">

                                    <span
                                        class="info-label">
                                        Jumlah anggota
                                    </span>


                                    <span
                                        class="info-value">

                                        <?= (int)$jumlah_anggota ?>
                                        orang

                                    </span>

                                </div>


                            </div>

                        </div>


                        <!-- =================================
                     ANGGOTA KELUARGA
                     ================================= -->

                        <div class="dashboard-panel">


                            <div
                                class="dashboard-panel-header">

                                <h3>
                                    Anggota Keluarga
                                </h3>

                            </div>


                            <div
                                class="dashboard-panel-body">


                                <div class="member-list">


                                    <?php foreach (
                                        $anggota_keluarga
                                        as $anggota
                                    ): ?>


                                        <div
                                            class="member-item">


                                            <div
                                                class="member-avatar">

                                                <?= e(
                                                    inisialNama(
                                                        $anggota['nama']
                                                    )
                                                ) ?>

                                            </div>


                                            <div
                                                class="member-info">

                                                <p
                                                    class="member-name">

                                                    <?= e(
                                                        $anggota['nama']
                                                    ) ?>

                                                </p>


                                                <p
                                                    class="member-status">

                                                    <?= (
                                                        (int)$anggota['id']
                                                        ===
                                                        (int)$warga['warga_id']
                                                    )
                                                        ? 'Akun Anda'
                                                        : 'Anggota keluarga'
                                                    ?>

                                                </p>

                                            </div>


                                            <?php if (
                                                $anggota['user_id']
                                                !== null
                                            ): ?>


                                                <span
                                                    class="status-badge">

                                                    ✓ Akun

                                                </span>


                                            <?php else: ?>


                                                <span
                                                    class="status-badge no-account">

                                                    Belum akun

                                                </span>


                                            <?php endif; ?>


                                        </div>


                                    <?php endforeach; ?>


                                </div>


                            </div>

                        </div>


                        <!-- =================================
                     MENU CEPAT
                     ================================= -->

                        <div class="dashboard-panel">


                            <div
                                class="dashboard-panel-header">

                                <h3>
                                    Menu Warga
                                </h3>

                            </div>


                            <div
                                class="dashboard-panel-body">


                                <div class="quick-menu">


                                    <a
                                        href="profil.php"
                                        class="quick-item">

                                        <span
                                            class="quick-icon">
                                            👤
                                        </span>

                                        <span
                                            class="quick-text">
                                            Profil Saya
                                        </span>

                                    </a>


                                    <a
                                        href="iuran.php"
                                        class="quick-item">

                                        <span
                                            class="quick-icon">
                                            💰
                                        </span>

                                        <span
                                            class="quick-text">
                                            Iuran Warga
                                        </span>

                                    </a>


                                    <a
                                        href="#"
                                        class="quick-item">

                                        <span
                                            class="quick-icon">
                                            🩺
                                        </span>

                                        <span
                                            class="quick-text">
                                            Cek Kesehatan
                                        </span>

                                    </a>


                                    <a
                                        href="#"
                                        class="quick-item">

                                        <span
                                            class="quick-icon">
                                            📮
                                        </span>

                                        <span
                                            class="quick-text">
                                            Pengaduan
                                        </span>

                                    </a>


                                </div>


                            </div>

                        </div>


                        <!-- =================================
                     INFORMASI
                     ================================= -->

                        <div class="dashboard-panel">


                            <div
                                class="dashboard-panel-header">

                                <h3>
                                    Informasi
                                </h3>

                            </div>


                            <div
                                class="dashboard-panel-body">

                                <div
                                    class="notice-box">

                                    📢
                                    Informasi dan pengumuman
                                    dari pengurus RT akan
                                    ditampilkan di bagian ini.

                                    <br><br>

                                    Fitur pengumuman akan kita
                                    aktifkan pada tahap
                                    berikutnya.

                                </div>


                            </div>

                        </div>


                    </section>


                <?php endif; ?>


            </main>


        </div>
        ```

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