<?php
/*
============================================================
PEMBUANGAN SAMPAH WARGA - SIWARGA
============================================================
Lokasi:
PAGES/ADMIN/sampah.php

Role:
admin, super_admin
============================================================
*/

require_once __DIR__ . '/../../CONFIG/auth.php';

wajib_role('super_admin', 'admin');

global $pdo;

/*
============================================================
SESSION
============================================================
*/
$user_id = (int) ($_SESSION['user_id'] ?? 0);
$username = $_SESSION['username'] ?? 'Admin';
$role = $_SESSION['role'] ?? 'admin';

/*
============================================================
HELPER
============================================================
*/
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function inisial($nama): string
{
    $nama = trim((string) $nama);

    if ($nama === '') {
        return 'A';
    }

    $kata = preg_split('/\s+/', $nama);
    $hasil = strtoupper(substr($kata[0], 0, 1));

    if (count($kata) > 1) {
        $terakhir = end($kata);
        $hasil .= strtoupper(substr($terakhir, 0, 1));
    }

    return $hasil;
}

function rupiah($nominal): string
{
    return 'Rp ' . number_format((float) $nominal, 0, ',', '.');
}

function format_periode($periode): string
{
    if (!preg_match('/^(\d{4})-(\d{2})$/', (string) $periode, $match)) {
        return (string) $periode;
    }

    $bulan = [
        '01' => 'Januari',
        '02' => 'Februari',
        '03' => 'Maret',
        '04' => 'April',
        '05' => 'Mei',
        '06' => 'Juni',
        '07' => 'Juli',
        '08' => 'Agustus',
        '09' => 'September',
        '10' => 'Oktober',
        '11' => 'November',
        '12' => 'Desember'
    ];

    return ($bulan[$match[2]] ?? $match[2]) . ' ' . $match[1];
}

/*
============================================================
AMBIL DATA USER LOGIN
============================================================
*/
$stmtUser = $pdo->prepare("
    SELECT
        u.id,
        u.username,
        u.is_active,
        r.kode AS role
    FROM users u
    INNER JOIN roles r ON r.id = u.role_id
    WHERE u.id = ?
    LIMIT 1
");

$stmtUser->execute([$user_id]);
$user = $stmtUser->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    keluar();
    redirect(LOGIN_PATH);
    exit;
}

$nama_user = $user['username'] ?: $username;
$avatar = inisial($nama_user);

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
FLASH MESSAGE
============================================================
*/
$flash_success = $_SESSION['flash_success'] ?? '';
$flash_error = $_SESSION['flash_error'] ?? '';

unset(
    $_SESSION['flash_success'],
    $_SESSION['flash_error']
);

/*
============================================================
URL
============================================================
*/
$dashboard_url = url('/PAGES/ADMIN/dashboard.php');
$data_warga_url = url('/PAGES/ADMIN/data-warga.php');
$manajemen_user_url = url('/PAGES/ADMIN/manajemen-pengguna.php');
$iuran_url = url('/PAGES/ADMIN/iuran.php');
$kesehatan_url = url('/PAGES/ADMIN/kesehatan.php');
$verifikasi_url = url('/PAGES/ADMIN/verifikasi_pembayaran.php');
$logout_url = url(LOGOUT_PATH);

/*
============================================================
POST ACTION
============================================================
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_post = $_POST['csrf_token'] ?? '';

    if (
        empty($csrf_post) ||
        !hash_equals($_SESSION['csrf_token'], $csrf_post)
    ) {
        $_SESSION['flash_error'] = 'Token keamanan tidak valid. Silakan coba lagi.';
        header('Location: ' . $iuran_url);
        exit;
    }

    $aksi = $_POST['aksi'] ?? '';

    /*
    ========================================================
    TAMBAH TAGIHAN
    ========================================================
    */
    if ($aksi === 'tambah_tagihan') {
        $kk_id = (int) ($_POST['kk_id'] ?? 0);
        $jenis_iuran_id = (int) ($_POST['jenis_iuran_id'] ?? 0);
        $periode = trim($_POST['periode'] ?? '');
        $nominal_raw = trim($_POST['nominal'] ?? '');

        if ($kk_id <= 0) {
            $_SESSION['flash_error'] = 'Kartu Keluarga wajib dipilih.';
            header('Location: ' . $iuran_url);
            exit;
        }

        if ($jenis_iuran_id <= 0) {
            $_SESSION['flash_error'] = 'Jenis iuran wajib dipilih.';
            header('Location: ' . $iuran_url);
            exit;
        }

        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode)) {
            $_SESSION['flash_error'] = 'Periode iuran tidak valid.';
            header('Location: ' . $iuran_url);
            exit;
        }

        if ($nominal_raw === '' || !is_numeric($nominal_raw)) {
            $_SESSION['flash_error'] = 'Nominal iuran tidak valid.';
            header('Location: ' . $iuran_url);
            exit;
        }

        $nominal = (float) $nominal_raw;

        if ($nominal <= 0) {
            $_SESSION['flash_error'] = 'Nominal iuran harus lebih dari Rp 0.';
            header('Location: ' . $iuran_url);
            exit;
        }

        /*
        ----------------------------------------------------
        CEK KK
        ----------------------------------------------------
        */
        $stmtKK = $pdo->prepare("
            SELECT id
            FROM kartu_keluarga
            WHERE id = ?
            LIMIT 1
        ");

        $stmtKK->execute([$kk_id]);

        if (!$stmtKK->fetchColumn()) {
            $_SESSION['flash_error'] = 'Data Kartu Keluarga tidak ditemukan.';
            header('Location: ' . $iuran_url);
            exit;
        }

        /*
        ----------------------------------------------------
        CEK JENIS IURAN AKTIF
        ----------------------------------------------------
        */
        $stmtJenis = $pdo->prepare("
            SELECT
                id,
                nominal_default
            FROM jenis_iuran
            WHERE id = ?
              AND is_active = 1
            LIMIT 1
        ");

        $stmtJenis->execute([$jenis_iuran_id]);
        $jenis = $stmtJenis->fetch(PDO::FETCH_ASSOC);

        if (!$jenis) {
            $_SESSION['flash_error'] = 'Jenis iuran tidak ditemukan atau sudah tidak aktif.';
            header('Location: ' . $iuran_url);
            exit;
        }

        /*
        ----------------------------------------------------
        CEK DUPLIKAT
        ----------------------------------------------------
        */
        $stmtDuplicate = $pdo->prepare("
            SELECT id
            FROM tagihan_iuran
            WHERE kk_id = ?
              AND jenis_iuran_id = ?
              AND periode = ?
            LIMIT 1
        ");

        $stmtDuplicate->execute([
            $kk_id,
            $jenis_iuran_id,
            $periode
        ]);

        if ($stmtDuplicate->fetchColumn()) {
            $_SESSION['flash_error'] = 'Tagihan untuk KK, jenis iuran, dan periode tersebut sudah ada.';
            header('Location: ' . $iuran_url);
            exit;
        }

        /*
        ----------------------------------------------------
        INSERT JADWAL PEMBUANGAN SAMPAH
        ----------------------------------------------------
        */
        try {
            $stmtInsert = $pdo->prepare("
                INSERT INTO tagihan_iuran
                (
                    kk_id,
                    jenis_iuran_id,
                    periode,
                    nominal,
                    status,
                    created_at,
                    updated_at
                )
                VALUES
                (
                    ?,
                    ?,
                    ?,
                    ?,
                    'BELUM_LUNAS',
                    NOW(),
                    NOW()
                )
            ");

            $stmtInsert->execute([
                $kk_id,
                $jenis_iuran_id,
                $periode,
                $nominal
            ]);

            $_SESSION['flash_success'] = 'Tagihan iuran berhasil ditambahkan.';
        } catch (PDOException $e) {
            $_SESSION['flash_error'] = 'Tagihan gagal ditambahkan. Silakan coba lagi.';
        }

        header('Location: ' . $iuran_url);
        exit;
    }

    /*
    ========================================================
    HAPUS TAGIHAN
    ========================================================
    */
    if ($aksi === 'hapus_tagihan') {
        $tagihan_id = (int) ($_POST['tagihan_id'] ?? 0);

        if ($tagihan_id <= 0) {
            $_SESSION['flash_error'] = 'ID tagihan tidak valid.';
            header('Location: ' . $iuran_url);
            exit;
        }

        /*
        ----------------------------------------------------
        CEK PEMBAYARAN
        ----------------------------------------------------
        */
        $stmtPayment = $pdo->prepare("
            SELECT COUNT(*)
            FROM pembayaran_iuran
            WHERE tagihan_id = ?
        ");

        $stmtPayment->execute([$tagihan_id]);
        $jumlah_payment = (int) $stmtPayment->fetchColumn();

        if ($jumlah_payment > 0) {
            $_SESSION['flash_error'] = 'Tagihan tidak dapat dihapus karena sudah memiliki data pembayaran.';
            header('Location: ' . $iuran_url);
            exit;
        }

        /*
        ----------------------------------------------------
        HAPUS
        ----------------------------------------------------
        */
        try {
            $stmtDelete = $pdo->prepare("
                DELETE FROM tagihan_iuran
                WHERE id = ?
                LIMIT 1
            ");

            $stmtDelete->execute([$tagihan_id]);

            if ($stmtDelete->rowCount() > 0) {
                $_SESSION['flash_success'] = 'Tagihan berhasil dihapus.';
            } else {
                $_SESSION['flash_error'] = 'Tagihan tidak ditemukan.';
            }
        } catch (PDOException $e) {
            $_SESSION['flash_error'] = 'Tagihan gagal dihapus.';
        }

        header('Location: ' . $iuran_url);
        exit;
    }
}

/*
============================================================
AMBIL DATA KARTU KELUARGA
============================================================
*/
$stmtKKList = $pdo->query("
    SELECT
        id,
        no_kk,
        alamat,
        blok
    FROM kartu_keluarga
    ORDER BY no_kk ASC
");

$data_kk = $stmtKKList->fetchAll(PDO::FETCH_ASSOC);

/*
============================================================
AMBIL JENIS IURAN AKTIF
============================================================
*/
$stmtJenisList = $pdo->query("
    SELECT
        id,
        nama,
        nominal_default
    FROM jenis_iuran
    WHERE is_active = 1
    ORDER BY nama ASC
");

$jenis_iuran = $stmtJenisList->fetchAll(PDO::FETCH_ASSOC);

/*
============================================================
FILTER
============================================================
*/
$periode_filter = trim($_GET['periode'] ?? '');

if (
    $periode_filter !== '' &&
    !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode_filter)
) {
    $periode_filter = '';
}

$status_filter = trim($_GET['status'] ?? '');

$status_valid = [
    '',
    'BELUM_LUNAS',
    'MENUNGGU_VERIFIKASI',
    'LUNAS',
    'DITOLAK'
];

if (!in_array($status_filter, $status_valid, true)) {
    $status_filter = '';
}

/*
============================================================
QUERY TAGIHAN
============================================================
*/
$sql = "
    SELECT
        t.id AS tagihan_id,
        t.periode,
        t.nominal,
        t.status,
        kk.no_kk,
        kk.alamat,
        kk.blok,
        ji.nama AS jenis_iuran,
        COALESCE(
            (
                SELECT w2.nama
                FROM warga w2
                WHERE w2.kk_id = kk.id
                ORDER BY w2.id ASC
                LIMIT 1
            ),
            '-'
        ) AS nama_warga
    FROM tagihan_iuran t
    INNER JOIN kartu_keluarga kk ON kk.id = t.kk_id
    INNER JOIN jenis_iuran ji ON ji.id = t.jenis_iuran_id
    WHERE 1 = 1
";

$params = [];

if ($periode_filter !== '') {
    $sql .= " AND t.periode = ?";
    $params[] = $periode_filter;
}

if ($status_filter !== '') {
    $sql .= " AND t.status = ?";
    $params[] = $status_filter;
}

$sql .= "
    ORDER BY
        t.periode DESC,
        t.id DESC
";

$stmtTagihan = $pdo->prepare($sql);
$stmtTagihan->execute($params);
$data_tagihan = $stmtTagihan->fetchAll(PDO::FETCH_ASSOC);

/*
============================================================
STATISTIK
============================================================
*/
$total_tagihan = count($data_tagihan);
$total_nominal = 0;

$jumlah_belum_lunas = 0;
$nominal_belum_lunas = 0;

$jumlah_menunggu = 0;
$nominal_menunggu = 0;

$jumlah_lunas = 0;
$nominal_lunas = 0;

$jumlah_ditolak = 0;
$nominal_ditolak = 0;

foreach ($data_tagihan as $item) {
    $nominal_item = (float) $item['nominal'];
    $total_nominal += $nominal_item;

    switch ($item['status']) {
        case 'BELUM_LUNAS':
            $jumlah_belum_lunas++;
            $nominal_belum_lunas += $nominal_item;
            break;

        case 'MENUNGGU_VERIFIKASI':
            $jumlah_menunggu++;
            $nominal_menunggu += $nominal_item;
            break;

        case 'LUNAS':
            $jumlah_lunas++;
            $nominal_lunas += $nominal_item;
            break;

        case 'DITOLAK':
            $jumlah_ditolak++;
            $nominal_ditolak += $nominal_item;
            break;
    }
}

/*
============================================================
JUMLAH PEMBAYARAN MENUNGGU GLOBAL
============================================================
*/
$stmtPending = $pdo->query("
    SELECT
        COUNT(*) AS jumlah,
        COALESCE(SUM(nominal), 0) AS total_nominal
    FROM pembayaran_iuran
    WHERE status_verifikasi = 'MENUNGGU'
");

$pending = $stmtPending->fetch(PDO::FETCH_ASSOC);

$pending_count = (int) ($pending['jumlah'] ?? 0);
$pending_total = (float) ($pending['total_nominal'] ?? 0);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iuran Warga — SIWARGA</title>
    <link rel="stylesheet" href="../../ASSETS/dashboard.css">
    <link rel="stylesheet" href="../../ASSETS/ADMIN/CSS/iuran-admin.css">
</head>

<body>
    <div class="layout">

        <!-- SIDEBAR -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-brand">
                <span class="brand-icon">🏘️</span>
                <span class="brand-text">SIWARGA</span>
            </div>

            <nav class="sidebar-nav">
                <a href="<?= e($dashboard_url) ?>" class="nav-item">
                    <span>📊</span> Dashboard
                </a>

                <a href="<?= e($data_warga_url) ?>" class="nav-item">
                    <span>👪</span> Data Warga
                </a>

                <a href="<?= e($iuran_url) ?>" class="nav-item active">
                    <span>💰</span> Iuran Warga
                </a>

                <a href="<?= e($kesehatan_url) ?>" class="nav-item">
                    <span>🩺</span> Cek Kesehatan
                </a>

                <a href="#" class="nav-item">
                    <span>🗑️</span> Pembuangan Sampah
                </a>

                <a href="#" class="nav-item">
                    <span>📮</span> Pengaduan
                </a>

                <a href="#" class="nav-item">
                    <span>📢</span> Pengumuman
                </a>

                <a href="<?= e($manajemen_user_url) ?>" class="nav-item">
                    <span>⚙️</span> Manajemen Pengguna
                </a>
            </nav>

            <div class="sidebar-footer">
                <a href="<?= e($logout_url) ?>" class="nav-item logout">
                    <span>🚪</span> Logout
                </a>
            </div>
        </aside>

        <!-- MOBILE OVERLAY -->
        <div class="overlay" id="overlay"></div>

        <!-- MAIN -->
        <div class="main">

            <!-- TOPBAR -->
            <header class="topbar">
                <button class="menu-toggle" id="menuToggle" aria-label="Buka menu">☰</button>

                <div class="topbar-title">
                    <h1>Pembuangan Sampah</h1>
                    <p>Kelola jadwal pembuangan sampah warga</p>
                </div>

                <div class="topbar-user">
                    <span class="user-role">
                        <?= $role === 'super_admin' ? 'Super Admin' : 'Admin' ?>
                    </span>
                    <div class="avatar"><?= e($avatar) ?></div>
                    <span class="user-name"><?= e($nama_user) ?></span>
                </div>
            </header>

            <!-- CONTENT -->
            <main class="content">
                <div class="iuran-page">

                    <!-- FLASH MESSAGE -->
                    <?php if ($flash_success !== ''): ?>
                        <div class="iuran-alert iuran-alert-success">
                            ✓ <?= e($flash_success) ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($flash_error !== ''): ?>
                        <div class="iuran-alert iuran-alert-error">
                            ⚠ <?= e($flash_error) ?>
                        </div>
                    <?php endif; ?>

                    <!-- STATISTIK -->
                    <section class="iuran-stats-grid">

                        <div class="iuran-stat-card">
                            <div class="iuran-stat-icon iuran-icon-purple">💰</div>
                            <div class="iuran-stat-info">
                                <p class="iuran-stat-label">Total Tagihan</p>
                                <h2 class="iuran-stat-value"><?= number_format($total_tagihan) ?></h2>
                                <p class="iuran-stat-sub"><?= rupiah($total_nominal) ?></p>
                            </div>
                        </div>

                        <div class="iuran-stat-card">
                            <div class="iuran-stat-icon iuran-icon-yellow">⏳</div>
                            <div class="iuran-stat-info">
                                <p class="iuran-stat-label">Belum Lunas</p>
                                <h2 class="iuran-stat-value"><?= number_format($jumlah_belum_lunas) ?></h2>
                                <p class="iuran-stat-sub"><?= rupiah($nominal_belum_lunas) ?></p>
                            </div>
                        </div>

                        <div class="iuran-stat-card">
                            <div class="iuran-stat-icon iuran-icon-blue">🔎</div>
                            <div class="iuran-stat-info">
                                <p class="iuran-stat-label">Menunggu Verifikasi</p>
                                <h2 class="iuran-stat-value"><?= number_format($jumlah_menunggu) ?></h2>
                                <p class="iuran-stat-sub"><?= rupiah($nominal_menunggu) ?></p>
                            </div>
                        </div>

                        <div class="iuran-stat-card">
                            <div class="iuran-stat-icon iuran-icon-green">✓</div>
                            <div class="iuran-stat-info">
                                <p class="iuran-stat-label">Lunas</p>
                                <h2 class="iuran-stat-value"><?= number_format($jumlah_lunas) ?></h2>
                                <p class="iuran-stat-sub"><?= rupiah($nominal_lunas) ?></p>
                            </div>
                        </div>

                    </section>

                    <!-- FORM + VERIFIKASI -->
                    <section class="iuran-top-grid">

                        <!-- TAMBAH TAGIHAN -->
                        <div class="iuran-panel">
                            <div class="iuran-panel-header">
                                <div>
                                    <h3>Tambah Tagihan Iuran</h3>
                                    <p>Buat tagihan baru untuk warga.</p>
                                </div>
                            </div>

                            <div class="iuran-panel-body">
                                <form method="POST" action="<?= e($iuran_url) ?>">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrf_token) ?>">
                                    <input type="hidden" name="aksi" value="tambah_tagihan">

                                    <div class="iuran-form-group">
                                        <label class="iuran-form-label" for="kk_id">Kartu Keluarga</label>

                                        <select class="iuran-form-control" name="kk_id" id="kk_id" required>
                                            <option value="">-- Pilih Kartu Keluarga --</option>

                                            <?php foreach ($data_kk as $kk): ?>
                                                <option value="<?= (int) $kk['id'] ?>">
                                                    <?= e($kk['no_kk']) ?> — <?= e($kk['alamat'] ?: '-') ?>
                                                    <?php if (!empty($kk['blok'])): ?>
                                                        — Blok <?= e($kk['blok']) ?>
                                                    <?php endif; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="iuran-form-row">

                                        <div class="iuran-form-group">
                                            <label class="iuran-form-label" for="jenis_iuran_id">Jenis Iuran</label>

                                            <select class="iuran-form-control" name="jenis_iuran_id" id="jenis_iuran_id" required>
                                                <option value="">-- Pilih Jenis --</option>

                                                <?php foreach ($jenis_iuran as $jenis): ?>
                                                    <option
                                                        value="<?= (int) $jenis['id'] ?>"
                                                        data-nominal="<?= e($jenis['nominal_default']) ?>">
                                                        <?= e($jenis['nama']) ?> — <?= rupiah($jenis['nominal_default']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>

                                        <div class="iuran-form-group">
                                            <label class="iuran-form-label" for="periode">Periode</label>

                                            <input
                                                type="month"
                                                class="iuran-form-control"
                                                name="periode"
                                                id="periode"
                                                value="<?= e(date('Y-m')) ?>"
                                                required>
                                        </div>

                                    </div>

                                    <div class="iuran-form-group">
                                        <label class="iuran-form-label" for="nominal">Nominal</label>

                                        <input
                                            type="number"
                                            class="iuran-form-control"
                                            name="nominal"
                                            id="nominal"
                                            min="1"
                                            step="0.01"
                                            placeholder="Contoh: 50000"
                                            required>
                                    </div>

                                    <button type="submit" class="iuran-button iuran-button-primary">
                                        + Tambah Tagihan
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- VERIFIKASI PEMBAYARAN -->
                        <div class="iuran-panel">
                            <div class="iuran-panel-header">
                                <div>
                                    <h3>Verifikasi Pembayaran</h3>
                                    <p>Periksa pembayaran yang dikirim warga.</p>
                                </div>

                                <a href="<?= e($verifikasi_url) ?>" class="iuran-verifikasi-link">
                                    🔎 Periksa

                                    <?php if ($pending_count > 0): ?>
                                        <span class="iuran-pending-badge">
                                            <?= number_format($pending_count) ?>
                                        </span>
                                    <?php endif; ?>
                                </a>
                            </div>

                            <div class="iuran-panel-body">

                                <div class="iuran-pending-grid">
                                    <div class="iuran-pending-card">
                                        <div class="iuran-pending-label">Pembayaran Menunggu</div>
                                        <div class="iuran-pending-count">
                                            <?= number_format($pending_count) ?>
                                        </div>
                                    </div>

                                    <div class="iuran-pending-card">
                                        <div class="iuran-pending-label">Total Nominal</div>
                                        <div class="iuran-pending-total">
                                            <?= rupiah($pending_total) ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="iuran-verifikasi-info">
                                    Pembayaran warga yang telah mengunggah bukti pembayaran akan masuk ke daftar verifikasi.
                                    Setelah diperiksa, admin dapat menyetujui atau menolak pembayaran.
                                </div>

                            </div>
                        </div>

                    </section>

                    <!-- FILTER -->
                    <section class="iuran-panel iuran-filter-panel">
                        <div class="iuran-panel-header">
                            <div>
                                <h3>Filter Tagihan</h3>
                                <p>Tampilkan tagihan berdasarkan periode dan status.</p>
                            </div>
                        </div>

                        <div class="iuran-panel-body">
                            <form method="GET" action="<?= e($iuran_url) ?>" class="iuran-filter">

                                <div>
                                    <label class="iuran-form-label" for="filter_periode">Periode</label>

                                    <input
                                        type="month"
                                        class="iuran-form-control"
                                        name="periode"
                                        id="filter_periode"
                                        value="<?= e($periode_filter) ?>">
                                </div>

                                <div>
                                    <label class="iuran-form-label" for="filter_status">Status</label>

                                    <select class="iuran-form-control" name="status" id="filter_status">
                                        <option value="">Semua Status</option>

                                        <option
                                            value="BELUM_LUNAS"
                                            <?= $status_filter === 'BELUM_LUNAS' ? 'selected' : '' ?>>
                                            Belum Lunas
                                        </option>

                                        <option
                                            value="MENUNGGU_VERIFIKASI"
                                            <?= $status_filter === 'MENUNGGU_VERIFIKASI' ? 'selected' : '' ?>>
                                            Menunggu Verifikasi
                                        </option>

                                        <option
                                            value="LUNAS"
                                            <?= $status_filter === 'LUNAS' ? 'selected' : '' ?>>
                                            Lunas
                                        </option>

                                        <option
                                            value="DITOLAK"
                                            <?= $status_filter === 'DITOLAK' ? 'selected' : '' ?>>
                                            Ditolak
                                        </option>
                                    </select>
                                </div>

                                <div class="iuran-filter-buttons">
                                    <button type="submit" class="iuran-button iuran-button-primary">
                                        🔎 Terapkan
                                    </button>

                                    <a href="<?= e($iuran_url) ?>" class="iuran-button iuran-button-secondary">
                                        Reset
                                    </a>
                                </div>

                            </form>
                        </div>
                    </section>

                    <!-- DATA TAGIHAN -->
                    <section class="iuran-panel">
                        <div class="iuran-panel-header">
                            <div>
                                <h3>Data Tagihan Iuran</h3>
                                <p><?= number_format($total_tagihan) ?> tagihan ditampilkan.</p>
                            </div>

                            <?php if ($jumlah_ditolak > 0): ?>
                                <span class="iuran-status iuran-status-ditolak">
                                    <?= number_format($jumlah_ditolak) ?> Ditolak
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="iuran-table-wrap">

                            <?php if (!empty($data_tagihan)): ?>

                                <table class="iuran-table">
                                    <thead>
                                        <tr>
                                            <th class="iuran-table-no">No</th>
                                            <th>Warga / KK</th>
                                            <th>Jenis Iuran</th>
                                            <th>Periode</th>
                                            <th>Nominal</th>
                                            <th>Status</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        <?php $nomor = 1; ?>

                                        <?php foreach ($data_tagihan as $item): ?>
                                            <tr>

                                                <td class="iuran-table-no">
                                                    <?= $nomor++ ?>
                                                </td>

                                                <td>
                                                    <div class="iuran-warga-name">
                                                        <?= e($item['nama_warga']) ?>
                                                    </div>

                                                    <div class="iuran-warga-kk">
                                                        KK: <?= e($item['no_kk']) ?>

                                                        <?php if (!empty($item['blok'])): ?>
                                                            • Blok <?= e($item['blok']) ?>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>

                                                <td>
                                                    <?= e($item['jenis_iuran']) ?>
                                                </td>

                                                <td>
                                                    <span class="iuran-periode">
                                                        <?= e(format_periode($item['periode'])) ?>
                                                    </span>
                                                </td>

                                                <td>
                                                    <span class="iuran-nominal">
                                                        <?= rupiah($item['nominal']) ?>
                                                    </span>
                                                </td>

                                                <td>
                                                    <?php if ($item['status'] === 'BELUM_LUNAS'): ?>

                                                        <span class="iuran-status iuran-status-belum">
                                                            Belum Lunas
                                                        </span>

                                                    <?php elseif ($item['status'] === 'MENUNGGU_VERIFIKASI'): ?>

                                                        <span class="iuran-status iuran-status-menunggu">
                                                            Menunggu Verifikasi
                                                        </span>

                                                    <?php elseif ($item['status'] === 'LUNAS'): ?>

                                                        <span class="iuran-status iuran-status-lunas">
                                                            Lunas
                                                        </span>

                                                    <?php elseif ($item['status'] === 'DITOLAK'): ?>

                                                        <span class="iuran-status iuran-status-ditolak">
                                                            Ditolak
                                                        </span>

                                                    <?php else: ?>

                                                        <span class="iuran-status">
                                                            <?= e($item['status']) ?>
                                                        </span>

                                                    <?php endif; ?>
                                                </td>

                                                <td>
                                                    <div class="iuran-actions">

                                                        <?php if ($item['status'] === 'MENUNGGU_VERIFIKASI'): ?>

                                                            <a
                                                                href="<?= e($verifikasi_url) ?>"
                                                                class="iuran-action iuran-action-check">
                                                                🔎 Periksa
                                                            </a>

                                                        <?php else: ?>

                                                            <form
                                                                method="POST"
                                                                action="<?= e($iuran_url) ?>"
                                                                onsubmit="return confirm('Yakin ingin menghapus tagihan ini?');">

                                                                <input
                                                                    type="hidden"
                                                                    name="csrf_token"
                                                                    value="<?= e($csrf_token) ?>">

                                                                <input
                                                                    type="hidden"
                                                                    name="aksi"
                                                                    value="hapus_tagihan">

                                                                <input
                                                                    type="hidden"
                                                                    name="tagihan_id"
                                                                    value="<?= (int) $item['tagihan_id'] ?>">

                                                                <button
                                                                    type="submit"
                                                                    class="iuran-action iuran-action-delete">
                                                                    🗑️ Hapus
                                                                </button>
                                                            </form>

                                                        <?php endif; ?>

                                                    </div>
                                                </td>

                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>

                            <?php else: ?>

                                <div class="iuran-empty">
                                    <div class="iuran-empty-icon">💰</div>

                                    Belum ada data tagihan iuran.

                                    <?php if ($periode_filter !== '' || $status_filter !== ''): ?>
                                        <div class="iuran-empty-filter-info">
                                            Coba ubah filter atau tekan tombol Reset.
                                        </div>
                                    <?php endif; ?>
                                </div>

                            <?php endif; ?>

                        </div>
                    </section>

                </div>
            </main>

        </div>
    </div>

    <script>
        const menuToggle = document.getElementById('menuToggle');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('overlay');

        if (menuToggle && sidebar && overlay) {
            menuToggle.addEventListener('click', function() {
                sidebar.classList.toggle('open');
                overlay.classList.toggle('show');
            });

            overlay.addEventListener('click', function() {
                sidebar.classList.remove('open');
                overlay.classList.remove('show');
            });
        }

        /* ============================================================
           AUTO ISI NOMINAL DEFAULT
           ============================================================ */
        const jenisSelect = document.getElementById('jenis_iuran_id');
        const nominalInput = document.getElementById('nominal');

        if (jenisSelect && nominalInput) {
            jenisSelect.addEventListener('change', function() {
                const option = this.options[this.selectedIndex];

                if (option && option.dataset.nominal) {
                    nominalInput.value = option.dataset.nominal;
                }
            });
        }
    </script>

</body>

</html>