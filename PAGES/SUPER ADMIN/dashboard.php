```php
<?php

/**
 * =====================================================
 * DASHBOARD SUPER ADMIN - SIWARGA
 * =====================================================
 *
 * Lokasi:
 * PAGES/SUPER ADMIN/dashboard.php
 *
 * Akses:
 * Hanya super_admin
 *
 * Auth:
 * Menggunakan CONFIG/auth.php
 * =====================================================
 */

require_once __DIR__ . '/../../CONFIG/auth.php';

/**
 * =====================================================
 * CEK ROLE
 * =====================================================
 */

wajib_role('super_admin');

/**
 * =====================================================
 * DATA SESSION
 * =====================================================
 */

$user_id  = (int)($_SESSION['user_id'] ?? 0);
$username = $_SESSION['username'] ?? 'Super Admin';
$role     = $_SESSION['role'] ?? 'super_admin';

/**
 * =====================================================
 * HELPER
 * =====================================================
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
    return 'Rp ' . number_format(
        (int)$angka,
        0,
        ',',
        '.'
    );
}

function status_class($status): string
{
    return match ($status) {
        'Baru'     => 'badge-new',
        'Diproses' => 'badge-process',
        'Selesai'  => 'badge-done',
        default    => 'badge-new',
    };
}

/**
 * =====================================================
 * DATA DASHBOARD
 *
 * Untuk sementara masih menggunakan data dummy.
 * Nanti dapat kita hubungkan ke database.
 * =====================================================
 */

/**
 * -----------------------------------------------------
 * DATA WARGA
 * -----------------------------------------------------
 */

if (!isset($_SESSION['daftar_warga'])) {

    $_SESSION['daftar_warga'] = [

        [
            'id' => 'WRG-001',
            'nama' => 'Sri Wahyuni',
            'no_kk' => '3204010101250001',
            'alamat' => 'Jl. Mawar No. 12',
            'blok' => 'A',
            'jumlah_anggota' => 4,
            'akun' => true
        ],

        [
            'id' => 'WRG-002',
            'nama' => 'Hendra Saputra',
            'no_kk' => '3204010101250002',
            'alamat' => 'Jl. Mawar No. 14',
            'blok' => 'A',
            'jumlah_anggota' => 3,
            'akun' => true
        ],

        [
            'id' => 'WRG-003',
            'nama' => 'Retno Ambarwati',
            'no_kk' => '3204010101250003',
            'alamat' => 'Jl. Melati No. 5',
            'blok' => 'B',
            'jumlah_anggota' => 5,
            'akun' => false
        ],

        [
            'id' => 'WRG-004',
            'nama' => 'Yusuf Prasetyo',
            'no_kk' => '3204010101250004',
            'alamat' => 'Jl. Melati No. 7',
            'blok' => 'B',
            'jumlah_anggota' => 2,
            'akun' => true
        ],

        [
            'id' => 'WRG-005',
            'nama' => 'Dewi Lestari',
            'no_kk' => '3204010101250005',
            'alamat' => 'Jl. Anggrek No. 3',
            'blok' => 'C',
            'jumlah_anggota' => 4,
            'akun' => false
        ],

        [
            'id' => 'WRG-006',
            'nama' => 'Agus Setiawan',
            'no_kk' => '3204010101250006',
            'alamat' => 'Jl. Anggrek No. 9',
            'blok' => 'C',
            'jumlah_anggota' => 6,
            'akun' => true
        ],

        [
            'id' => 'WRG-007',
            'nama' => 'Nur Aini',
            'no_kk' => '3204010101250007',
            'alamat' => 'Jl. Kenanga No. 2',
            'blok' => 'D',
            'jumlah_anggota' => 3,
            'akun' => true
        ],

        [
            'id' => 'WRG-008',
            'nama' => 'Bambang Wibowo',
            'no_kk' => '3204010101250008',
            'alamat' => 'Jl. Kenanga No. 8',
            'blok' => 'D',
            'jumlah_anggota' => 4,
            'akun' => false
        ],

    ];
}

$daftar_warga_dashboard = $_SESSION['daftar_warga'];

/**
 * -----------------------------------------------------
 * RINGKASAN WARGA
 * -----------------------------------------------------
 */

$ringkasan_warga = [

    'total_kk' => count(
        $daftar_warga_dashboard
    ),

    'total_jiwa' => array_sum(
        array_column(
            $daftar_warga_dashboard,
            'jumlah_anggota'
        )
    ),

    'blok' => count(
        array_unique(
            array_column(
                $daftar_warga_dashboard,
                'blok'
            )
        )
    ),

];

/**
 * -----------------------------------------------------
 * RINGKASAN IURAN
 * -----------------------------------------------------
 */

$ringkasan_iuran = [

    'periode' => 'September 2026',

    'lunas' => 96,

    'belum_lunas' => 32,

    'kas_masuk' => 14400000,

    'kas_keluar' => 3250000,

];

/**
 * -----------------------------------------------------
 * RINGKASAN KESEHATAN
 * -----------------------------------------------------
 */

$ringkasan_kesehatan = [

    'pemeriksaan_bulan_ini' => 54,

    'alert_luar_rentang' => 7,

];

/**
 * -----------------------------------------------------
 * RINGKASAN SAMPAH
 * -----------------------------------------------------
 */

$ringkasan_sampah = [

    'jadwal_hari_ini'
    => '06:30 - Blok A, B, C',

    'rumah_checklist'
    => 84,

    'total_rumah'
    => 128,

    'laporan_belum'
    => 3,

];

/**
 * -----------------------------------------------------
 * PENGADUAN TERBARU
 * -----------------------------------------------------
 */

$pengaduan_terbaru = [

    [
        'id' => 'PGD-0198',
        'warga' => 'Ibu Sri Wahyuni',
        'kategori' => 'Kebersihan',
        'status' => 'Baru',
        'tanggal' => '21 Sep 2026'
    ],

    [
        'id' => 'PGD-0197',
        'warga' => 'Bpk. Hendra S.',
        'kategori' => 'Fasilitas',
        'status' => 'Diproses',
        'tanggal' => '20 Sep 2026'
    ],

    [
        'id' => 'PGD-0196',
        'warga' => 'Ibu Retno A.',
        'kategori' => 'Keamanan',
        'status' => 'Diproses',
        'tanggal' => '19 Sep 2026'
    ],

    [
        'id' => 'PGD-0195',
        'warga' => 'Bpk. Yusuf P.',
        'kategori' => 'Kebersihan',
        'status' => 'Selesai',
        'tanggal' => '17 Sep 2026'
    ],

];

/**
 * -----------------------------------------------------
 * PENGUMUMAN TERBARU
 * -----------------------------------------------------
 */

$pengumuman_terbaru = [

    [
        'judul' => 'Jadwal Kerja Bakti Bulanan',
        'tanggal' => '22 Sep 2026'
    ],

    [
        'judul' => 'Perubahan Jadwal Pengangkutan Sampah',
        'tanggal' => '20 Sep 2026'
    ],

    [
        'judul' => 'Himbauan Pembayaran Iuran Tepat Waktu',
        'tanggal' => '18 Sep 2026'
    ],

];

?>
<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Dashboard Super Admin — SIWARGA
    </title>

    <!-- CSS UTAMA PROJECT -->
    <link
        rel="stylesheet"
        href="../../ASSETS/dashboard.css">

</head>

<body>

    <div class="layout">

        <!-- =================================================
         SIDEBAR
         ================================================= -->

        <aside
            class="sidebar"
            id="sidebar">

            <!-- BRAND -->

            <div class="sidebar-brand">

                <span class="brand-icon">
                    🏘️
                </span>

                <span class="brand-text">
                    SIWARGA
                </span>

            </div>


            <!-- NAVIGATION -->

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


                <!-- DATA WARGA -->

                <a
                    href="data-warga.php"
                    class="nav-item">

                    <span>
                        👪
                    </span>

                    Data Warga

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


                <!-- MANAJEMEN PENGGUNA -->

                <a
                    href="manajemen-pengguna.php"
                    class="nav-item">

                    <span>
                        ⚙️
                    </span>

                    Manajemen Pengguna

                </a>

            </nav>


            <!-- SIDEBAR FOOTER -->

            <div class="sidebar-footer">

                <a
                    href="<?= e(url(LOGOUT_PATH)) ?>"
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


        <!-- =================================================
         MAIN
         ================================================= -->

        <div class="main">


            <!-- =================================================
             TOPBAR
             ================================================= -->

            <header class="topbar">


                <!-- MOBILE MENU -->

                <button
                    class="menu-toggle"
                    id="menuToggle"
                    aria-label="Buka menu">
                    ☰
                </button>


                <!-- TITLE -->

                <div class="topbar-title">

                    <h1>
                        Dashboard
                    </h1>

                    <p>
                        Ringkasan aktivitas RT hari ini
                    </p>

                </div>


                <!-- USER -->

                <div class="topbar-user">

                    <span class="user-role">
                        Super Admin
                    </span>

                    <div class="avatar">

                        <?= e(
                            strtoupper(
                                substr(
                                    $username,
                                    0,
                                    1
                                )
                            )
                        ) ?>

                    </div>

                    <span class="user-name">

                        <?= e($username) ?>

                    </span>

                </div>

            </header>


            <!-- =================================================
             CONTENT
             ================================================= -->

            <main class="content">


                <!-- =================================================
                 STAT CARDS
                 ================================================= -->

                <section class="stats-grid">


                    <!-- TOTAL WARGA -->

                    <div class="stat-card">

                        <div class="stat-icon icon-purple">
                            👪
                        </div>

                        <div class="stat-info">

                            <p class="stat-label">
                                Total Warga
                            </p>

                            <h2 class="stat-value">

                                <?= (int)$ringkasan_warga['total_kk'] ?>

                                KK

                            </h2>

                            <p class="stat-sub">

                                <?= (int)$ringkasan_warga['total_jiwa'] ?>

                                jiwa

                                •

                                <?= (int)$ringkasan_warga['blok'] ?>

                                blok

                            </p>

                        </div>

                    </div>


                    <!-- IURAN -->

                    <div class="stat-card">

                        <div class="stat-icon icon-green">
                            💰
                        </div>

                        <div class="stat-info">

                            <p class="stat-label">

                                Iuran —

                                <?= e(
                                    $ringkasan_iuran['periode']
                                ) ?>

                            </p>

                            <h2 class="stat-value">

                                <?= (int)$ringkasan_iuran['lunas'] ?>

                                Lunas

                            </h2>

                            <p class="stat-sub">

                                <?= (int)$ringkasan_iuran['belum_lunas'] ?>

                                KK belum lunas

                            </p>

                        </div>

                    </div>


                    <!-- KESEHATAN -->

                    <div class="stat-card">

                        <div class="stat-icon icon-pink">
                            🩺
                        </div>

                        <div class="stat-info">

                            <p class="stat-label">
                                Pemeriksaan Bulan Ini
                            </p>

                            <h2 class="stat-value">

                                <?= (int)$ringkasan_kesehatan['pemeriksaan_bulan_ini'] ?>

                            </h2>

                            <p class="stat-sub">

                                <?= (int)$ringkasan_kesehatan['alert_luar_rentang'] ?>

                                di luar rentang normal

                            </p>

                        </div>

                    </div>


                    <!-- SAMPAH -->

                    <div class="stat-card">

                        <div class="stat-icon icon-blue">
                            🗑️
                        </div>

                        <div class="stat-info">

                            <p class="stat-label">
                                Checklist Sampah Hari Ini
                            </p>

                            <h2 class="stat-value">

                                <?= (int)$ringkasan_sampah['rumah_checklist'] ?>

                                /

                                <?= (int)$ringkasan_sampah['total_rumah'] ?>

                            </h2>

                            <p class="stat-sub">

                                <?= (int)$ringkasan_sampah['laporan_belum'] ?>

                                laporan belum diambil

                            </p>

                        </div>

                    </div>

                </section>


                <!-- =================================================
                 CASH SUMMARY
                 ================================================= -->

                <section class="cash-summary">


                    <!-- KAS MASUK -->

                    <div class="cash-box">

                        <p class="cash-label">

                            Kas Masuk —

                            <?= e(
                                $ringkasan_iuran['periode']
                            ) ?>

                        </p>

                        <h3 class="cash-value cash-in">

                            <?= rupiah(
                                $ringkasan_iuran['kas_masuk']
                            ) ?>

                        </h3>

                    </div>


                    <!-- KAS KELUAR -->

                    <div class="cash-box">

                        <p class="cash-label">

                            Kas Keluar —

                            <?= e(
                                $ringkasan_iuran['periode']
                            ) ?>

                        </p>

                        <h3 class="cash-value cash-out">

                            <?= rupiah(
                                $ringkasan_iuran['kas_keluar']
                            ) ?>

                        </h3>

                    </div>


                    <!-- JADWAL SAMPAH -->

                    <div class="cash-box">

                        <p class="cash-label">

                            Jadwal Sampah Hari Ini

                        </p>

                        <h3 class="cash-value">

                            🕡

                            <?= e(
                                $ringkasan_sampah['jadwal_hari_ini']
                            ) ?>

                        </h3>

                    </div>

                </section>


                <!-- =================================================
                 PENGADUAN & PENGUMUMAN
                 ================================================= -->

                <section class="two-col">


                    <!-- =============================================
                     PENGADUAN
                     ============================================= -->

                    <div class="panel">

                        <div class="panel-header">

                            <h3>
                                Pengaduan Terbaru
                            </h3>

                            <a
                                href="#"
                                class="panel-link">
                                Lihat semua →
                            </a>

                        </div>


                        <div class="table-wrap">

                            <table class="data-table">

                                <thead>

                                    <tr>

                                        <th>
                                            ID
                                        </th>

                                        <th>
                                            Warga
                                        </th>

                                        <th>
                                            Kategori
                                        </th>

                                        <th>
                                            Status
                                        </th>

                                        <th>
                                            Tanggal
                                        </th>

                                    </tr>

                                </thead>


                                <tbody>

                                    <?php foreach (
                                        $pengaduan_terbaru
                                        as $p
                                    ): ?>

                                        <tr>

                                            <td>

                                                <?= e(
                                                    $p['id']
                                                ) ?>

                                            </td>


                                            <td>

                                                <?= e(
                                                    $p['warga']
                                                ) ?>

                                            </td>


                                            <td>

                                                <?= e(
                                                    $p['kategori']
                                                ) ?>

                                            </td>


                                            <td>

                                                <span
                                                    class="badge <?= e(
                                                                        status_class(
                                                                            $p['status']
                                                                        )
                                                                    ) ?>">

                                                    <?= e(
                                                        $p['status']
                                                    ) ?>

                                                </span>

                                            </td>


                                            <td>

                                                <?= e(
                                                    $p['tanggal']
                                                ) ?>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                    </div>


                    <!-- =============================================
                     PENGUMUMAN
                     ============================================= -->

                    <div class="panel">

                        <div class="panel-header">

                            <h3>
                                Pengumuman Terbaru
                            </h3>

                            <a
                                href="#"
                                class="panel-link">
                                Kelola →
                            </a>

                        </div>


                        <ul class="announcement-list">

                            <?php foreach (
                                $pengumuman_terbaru
                                as $a
                            ): ?>

                                <li>

                                    <span
                                        class="announcement-dot">
                                        📢
                                    </span>

                                    <div>

                                        <p
                                            class="announcement-title">

                                            <?= e(
                                                $a['judul']
                                            ) ?>

                                        </p>

                                        <p
                                            class="announcement-date">

                                            <?= e(
                                                $a['tanggal']
                                            ) ?>

                                        </p>

                                    </div>

                                </li>

                            <?php endforeach; ?>

                        </ul>

                    </div>

                </section>

            </main>

        </div>

    </div>


    <!-- =========================================================
     JAVASCRIPT SIDEBAR MOBILE
     ========================================================= -->

    <script>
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
```