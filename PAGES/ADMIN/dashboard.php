<?php
// =========================================================
// DASHBOARD ADMIN - SIWARGA
// =========================================================
require_once __DIR__ . '/../../CONFIG/auth.php';
wajib_role('admin');

// =========================================================
// DATA SESSION
// =========================================================
$user_id = (int) ($_SESSION['user_id'] ?? 0);
$username = $_SESSION['username'] ?? 'Admin';
$role = $_SESSION['role'] ?? 'admin';

// =========================================================
// HELPER
// =========================================================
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

// =========================================================
// AMBIL DATA USER LOGIN
// =========================================================
$stmtUser = $pdo->prepare("
    SELECT u.id, u.username, u.is_active, r.kode AS role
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
}

$nama_user = $user['username'] ?: $username;
$avatar = inisial($nama_user);

// =========================================================
// STATISTIK DASHBOARD
// =========================================================
$stmt = $pdo->query("SELECT COUNT(*) FROM kartu_keluarga");
$total_kk = (int) $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM warga");
$total_warga = (int) $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM warga WHERE user_id IS NOT NULL");
$warga_berakun = (int) $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM warga WHERE user_id IS NULL");
$warga_belum_akun = (int) $stmt->fetchColumn();

$stmt = $pdo->query("
    SELECT COUNT(DISTINCT blok)
    FROM kartu_keluarga
    WHERE blok IS NOT NULL AND blok <> ''
");
$total_blok = (int) $stmt->fetchColumn();

// =========================================================
// DATA WARGA TERBARU
// =========================================================
$stmt = $pdo->query("
    SELECT w.id, w.nama, w.user_id, kk.no_kk, kk.alamat, kk.blok
    FROM warga w
    LEFT JOIN kartu_keluarga kk ON kk.id = w.kk_id
    ORDER BY w.id DESC
    LIMIT 8
");
$warga_terbaru = $stmt->fetchAll(PDO::FETCH_ASSOC);

// =========================================================
// DATA KARTU KELUARGA TERBARU
// =========================================================
$stmt = $pdo->query("
    SELECT
        kk.id,
        kk.no_kk,
        kk.alamat,
        kk.blok,
        COUNT(w.id) AS jumlah_anggota,
        MAX(w.nama) AS nama_kepala_keluarga
    FROM kartu_keluarga kk
    LEFT JOIN warga w ON w.kk_id = kk.id
    GROUP BY kk.id, kk.no_kk, kk.alamat, kk.blok
    ORDER BY kk.id DESC
    LIMIT 8
");
$kk_terbaru = $stmt->fetchAll(PDO::FETCH_ASSOC);

// =========================================================
// PERSENTASE AKUN
// =========================================================
$persen_akun = 0;

if ($total_warga > 0) {
    $persen_akun = round(($warga_berakun / $total_warga) * 100);
}

$persen_akun = max(0, min(100, $persen_akun));

// =========================================================
// URL MENU
// =========================================================
$dashboard_url = url('/PAGES/ADMIN/dashboard.php');
$data_warga_url = url('/PAGES/ADMIN/data-warga.php');
$manajemen_user_url = url('/PAGES/ADMIN/manajemen-pengguna.php');
$iuran_url = url('/PAGES/ADMIN/iuran.php');
$kesehatan_url = url('/PAGES/ADMIN/kesehatan.php');
$verifikasi_url = url('/PAGES/ADMIN/verifikasi_pembayaran.php');
$logout_url = url(LOGOUT_PATH);

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin — SIWARGA</title>
    <link rel="stylesheet" href="../../ASSETS/dashboard.css">
    <link rel="stylesheet" href="../../ASSETS/ADMIN/CSS/dashboard-admin.css">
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
                <a href="<?= e($dashboard_url) ?>" class="nav-item active"><span>📊</span> Dashboard</a>
                <a href="<?= e($data_warga_url) ?>" class="nav-item"><span>👪</span> Data Warga</a>
                <a href="<?= e($iuran_url) ?>" class="nav-item"><span>💰</span> Iuran Warga</a>
                <a href="<?= e($kesehatan_url) ?>" class="nav-item"><span>🩺</span> Cek Kesehatan</a>
                <a href="#" class="nav-item"><span>🗑️</span> Pembuangan Sampah</a>
                <a href="#" class="nav-item"><span>📮</span> Pengaduan</a>
                <a href="#" class="nav-item"><span>📢</span> Pengumuman</a>
                <a href="manajemen-pengguna.php" class="nav-item"><span>⚙️</span> Manajemen Pengguna</a>
            </nav>

            <div class="sidebar-footer">
                <a href="<?= e($logout_url) ?>" class="nav-item logout"><span>🚪</span> Logout</a>
            </div>
        </aside>

        <div class="overlay" id="overlay"></div>

        <!-- MAIN -->
        <div class="main">

            <!-- TOPBAR -->
            <header class="topbar">
                <button class="menu-toggle" id="menuToggle" aria-label="Buka menu">☰</button>

                <div class="topbar-title">
                    <h1>Dashboard</h1>
                    <p>Ringkasan aktivitas RT hari ini</p>
                </div>

                <div class="topbar-user">
                    <span class="user-role">Admin</span>
                    <div class="avatar"><?= e($avatar) ?></div>
                    <span class="user-name"><?= e($nama_user) ?></span>
                </div>
            </header>

            <!-- CONTENT -->
            <main class="content">

                <!-- STAT CARDS -->
                <section class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon icon-purple">🏠</div>
                        <div class="stat-info">
                            <p class="stat-label">Total Kartu Keluarga</p>
                            <h2 class="stat-value"><?= number_format($total_kk) ?></h2>
                            <p class="stat-sub">KK terdaftar</p>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon icon-green">👪</div>
                        <div class="stat-info">
                            <p class="stat-label">Total Warga</p>
                            <h2 class="stat-value"><?= number_format($total_warga) ?></h2>
                            <p class="stat-sub">jiwa terdaftar</p>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon icon-blue">👤</div>
                        <div class="stat-info">
                            <p class="stat-label">Warga Berakun</p>
                            <h2 class="stat-value"><?= number_format($warga_berakun) ?></h2>
                            <p class="stat-sub"><?= number_format($warga_belum_akun) ?> belum memiliki akun</p>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon icon-pink">🏘️</div>
                        <div class="stat-info">
                            <p class="stat-label">Total Blok</p>
                            <h2 class="stat-value"><?= number_format($total_blok) ?></h2>
                            <p class="stat-sub">wilayah terdaftar</p>
                        </div>
                    </div>
                </section>

                <!-- PROGRESS AKUN -->
                <section class="account-progress">
                    <div class="progress-header">
                        <h3>Aktivasi Akun Warga</h3>
                        <span class="progress-value"><?= $persen_akun ?>%</span>
                    </div>

                    <div class="progress-bar">
                        <div class="progress-fill" style="width:<?= (float) $persen_akun ?>%;"></div>
                    </div>

                    <p style="margin-top:9px;color:#94a3b8;font-size:11px;">
                        <?= number_format($warga_berakun) ?> warga sudah memiliki akun,
                        <?= number_format($warga_belum_akun) ?> warga belum memiliki akun.
                    </p>
                </section>

                <!-- GRID -->
                <section class="two-col">

                    <!-- DATA WARGA TERBARU -->
                    <div class="panel">
                        <div class="panel-header">
                            <h3>Data Warga Terbaru</h3>
                            <a href="<?= e($data_warga_url) ?>" class="panel-link">Lihat semua →</a>
                        </div>

                        <div class="table-wrap">
                            <?php if (!empty($warga_terbaru)): ?>
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Nama</th>
                                            <th>No. KK</th>
                                            <th>Blok</th>
                                            <th>Akun</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($warga_terbaru as $w): ?>
                                            <tr>
                                                <td><?= e($w['nama']) ?></td>
                                                <td><?= e($w['no_kk'] ?: '-') ?></td>
                                                <td><?= e($w['blok'] ?: '-') ?></td>
                                                <td>
                                                    <?php if ($w['user_id'] !== null): ?>
                                                        <span class="badge badge-done">✓ Aktif</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-new">Belum akun</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php else: ?>
                                <div class="empty">👪<br><br>Belum ada data warga.</div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- KARTU KELUARGA -->
                    <div class="panel">
                        <div class="panel-header">
                            <h3>Kartu Keluarga</h3>
                        </div>

                        <div class="panel-body">
                            <?php if (!empty($kk_terbaru)): ?>
                                <div class="kk-list">
                                    <?php foreach ($kk_terbaru as $kk): ?>
                                        <div class="kk-item">
                                            <div class="kk-top">
                                                <span class="kk-number"><?= e($kk['no_kk'] ?: '-') ?></span>
                                                <span class="kk-count"><?= (int) ($kk['jumlah_anggota'] ?? 0) ?> anggota</span>
                                            </div>

                                            <p class="kk-name"><?= e($kk['nama_kepala_keluarga'] ?: 'Kepala Keluarga') ?></p>
                                            <p class="kk-address">
                                                <?= e($kk['alamat'] ?: '-') ?>
                                                <?php if (!empty($kk['blok'])): ?>
                                                    • Blok <?= e($kk['blok']) ?>
                                                <?php endif; ?>
                                            </p>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="empty">🏠<br><br>Belum ada data KK.</div>
                            <?php endif; ?>
                        </div>
                    </div>

                </section>
            </main>
        </div>
    </div>
    <script src="../../ASSETS/ADMIN/JS/dashboard-admin.js"></script>
</body>

</html>