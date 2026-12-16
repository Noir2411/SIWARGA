<?php

// =========================================================
// CEK KESEHATAN - ADMIN SIWARGA
// =========================================================

require_once __DIR__ . '/../../CONFIG/auth.php';

wajib_role('admin');

global $pdo;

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

function skorTekananDarah(float $sistolik, float $diastolik): array
{
    if ($sistolik >= 140 || $diastolik >= 90) {
        return [
            'skor' => 2,
            'status' => 'Bahaya',
            'kode' => 'TD_BAHAYA'
        ];
    }

    if ($sistolik >= 120 || $diastolik >= 80) {
        return [
            'skor' => 1,
            'status' => 'Waspada',
            'kode' => 'TD_WASPADA'
        ];
    }

    return [
        'skor' => 0,
        'status' => 'Normal',
        'kode' => 'TD_NORMAL'
    ];
}

function skorGulaDarah(float $nilai, string $jenis): array
{
    $jenis = strtoupper($jenis);

    if ($jenis === 'PUASA') {
        if ($nilai >= 126) {
            return [
                'skor' => 2,
                'status' => 'Bahaya',
                'kode' => 'GD_PUASA_BAHAYA'
            ];
        }

        if ($nilai >= 100) {
            return [
                'skor' => 1,
                'status' => 'Waspada',
                'kode' => 'GD_PUASA_WASPADA'
            ];
        }

        return [
            'skor' => 0,
            'status' => 'Normal',
            'kode' => 'GD_PUASA_NORMAL'
        ];
    }

    if ($nilai >= 200) {
        return [
            'skor' => 2,
            'status' => 'Bahaya',
            'kode' => 'GD_SEWAKTU_BAHAYA'
        ];
    }

    if ($nilai >= 140) {
        return [
            'skor' => 1,
            'status' => 'Waspada',
            'kode' => 'GD_SEWAKTU_WASPADA'
        ];
    }

    return [
        'skor' => 0,
        'status' => 'Normal',
        'kode' => 'GD_SEWAKTU_NORMAL'
    ];
}

function skorIMT(float $imt): array
{
    if ($imt < 17) {
        return [
            'skor' => 2,
            'status' => 'Bahaya',
            'kode' => 'IMT_BAHAYA_BAWAH'
        ];
    }

    if ($imt < 18.5) {
        return [
            'skor' => 1,
            'status' => 'Waspada',
            'kode' => 'IMT_WASPADA_BAWAH'
        ];
    }

    if ($imt <= 24.99) {
        return [
            'skor' => 0,
            'status' => 'Normal',
            'kode' => 'IMT_NORMAL'
        ];
    }

    if ($imt <= 27) {
        return [
            'skor' => 1,
            'status' => 'Waspada',
            'kode' => 'IMT_WASPADA_ATAS'
        ];
    }

    return [
        'skor' => 2,
        'status' => 'Bahaya',
        'kode' => 'IMT_BAHAYA_ATAS'
    ];
}

// =========================================================
// DATA USER LOGIN
// =========================================================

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
}

$nama_user = $user['username'] ?: $username;

$avatar = 'A';

$nama_avatar = trim((string) $nama_user);

if ($nama_avatar !== '') {
    $kata = preg_split('/\s+/', $nama_avatar);
    $avatar = strtoupper(substr($kata[0], 0, 1));

    if (count($kata) > 1) {
        $terakhir = end($kata);
        $avatar .= strtoupper(substr($terakhir, 0, 1));
    }
}

// =========================================================
// CSRF TOKEN
// =========================================================

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];

// =========================================================
// FLASH MESSAGE
// =========================================================

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// =========================================================
// DEFAULT FORM
// =========================================================

$form = [
    'warga_id' => '',
    'tanggal' => date('Y-m-d\TH:i'),
    'gula_darah' => '',
    'gula_darah_jenis' => '',
    'tekanan_sistolik' => '',
    'tekanan_diastolik' => '',
    'tinggi_badan_cm' => '',
    'berat_badan_kg' => '',
    'consent_diberikan' => 0,
    'catatan' => ''
];

// =========================================================
// PROSES SIMPAN PEMERIKSAAN
// =========================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'simpan_pemeriksaan') {
    try {
        $token = $_POST['csrf_token'] ?? '';

        if (!hash_equals($csrf_token, $token)) {
            throw new RuntimeException('Token keamanan tidak valid.');
        }

        $form['warga_id'] = (int) ($_POST['warga_id'] ?? 0);
        $form['tanggal'] = trim($_POST['tanggal'] ?? '');
        $form['gula_darah'] = trim($_POST['gula_darah'] ?? '');
        $form['gula_darah_jenis'] = strtoupper(trim($_POST['gula_darah_jenis'] ?? ''));
        $form['tekanan_sistolik'] = trim($_POST['tekanan_sistolik'] ?? '');
        $form['tekanan_diastolik'] = trim($_POST['tekanan_diastolik'] ?? '');
        $form['tinggi_badan_cm'] = trim($_POST['tinggi_badan_cm'] ?? '');
        $form['berat_badan_kg'] = trim($_POST['berat_badan_kg'] ?? '');
        $form['consent_diberikan'] = isset($_POST['consent_diberikan']) ? 1 : 0;
        $form['catatan'] = trim($_POST['catatan'] ?? '');

        $errors = [];

        if ($form['warga_id'] <= 0) {
            $errors[] = 'Warga yang diperiksa wajib dipilih.';
        }

        if ($form['tanggal'] === '') {
            $errors[] = 'Tanggal pemeriksaan wajib diisi.';
        }

        if ($form['gula_darah'] === '' || !is_numeric($form['gula_darah'])) {
            $errors[] = 'Nilai gula darah wajib berupa angka.';
        }

        if (!in_array($form['gula_darah_jenis'], ['PUASA', 'SEWAKTU'], true)) {
            $errors[] = 'Jenis gula darah tidak valid.';
        }

        if ($form['tekanan_sistolik'] === '' || !is_numeric($form['tekanan_sistolik'])) {
            $errors[] = 'Tekanan sistolik wajib berupa angka.';
        }

        if ($form['tekanan_diastolik'] === '' || !is_numeric($form['tekanan_diastolik'])) {
            $errors[] = 'Tekanan diastolik wajib berupa angka.';
        }

        if ($form['tinggi_badan_cm'] === '' || !is_numeric($form['tinggi_badan_cm'])) {
            $errors[] = 'Tinggi badan wajib berupa angka.';
        }

        if ($form['berat_badan_kg'] === '' || !is_numeric($form['berat_badan_kg'])) {
            $errors[] = 'Berat badan wajib berupa angka.';
        }

        if ($form['consent_diberikan'] !== 1) {
            $errors[] = 'Persetujuan pencatatan data kesehatan wajib diberikan.';
        }

        if (!empty($errors)) {
            $_SESSION['flash'] = [
                'tipe' => 'error',
                'pesan' => implode(' ', $errors)
            ];

            $_SESSION['health_form'] = $form;

            header('Location: kesehatan.php');
            exit;
        }

        $gula_darah = (float) $form['gula_darah'];
        $sistolik = (float) $form['tekanan_sistolik'];
        $diastolik = (float) $form['tekanan_diastolik'];
        $tinggi_cm = (float) $form['tinggi_badan_cm'];
        $berat_kg = (float) $form['berat_badan_kg'];

        if ($gula_darah < 0 || $gula_darah > 1000) {
            throw new RuntimeException('Nilai gula darah harus berada pada rentang 0–1000 mg/dL.');
        }

        if ($sistolik < 50 || $sistolik > 300) {
            throw new RuntimeException('Tekanan sistolik harus berada pada rentang 50–300 mmHg.');
        }

        if ($diastolik < 30 || $diastolik > 200) {
            throw new RuntimeException('Tekanan diastolik harus berada pada rentang 30–200 mmHg.');
        }

        if ($tinggi_cm < 50 || $tinggi_cm > 250) {
            throw new RuntimeException('Tinggi badan harus berada pada rentang 50–250 cm.');
        }

        if ($berat_kg < 10 || $berat_kg > 300) {
            throw new RuntimeException('Berat badan harus berada pada rentang 10–300 kg.');
        }

        // =====================================================
        // CEK WARGA
        // =====================================================

        $stmt = $pdo->prepare("
            SELECT
                w.id,
                w.nama,
                w.kk_id,
                k.no_kk
            FROM warga w
            LEFT JOIN kartu_keluarga k ON k.id = w.kk_id
            WHERE w.id = ?
            LIMIT 1
        ");
        $stmt->execute([$form['warga_id']]);
        $warga = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$warga) {
            throw new RuntimeException('Data warga tidak ditemukan.');
        }

        // =====================================================
        // HITUNG IMT
        // =====================================================

        $tinggi_meter = $tinggi_cm / 100;
        $imt = round($berat_kg / ($tinggi_meter * $tinggi_meter), 2);

        // =====================================================
        // HITUNG STATUS ALERT
        // =====================================================

        $td_result = skorTekananDarah($sistolik, $diastolik);
        $gd_result = skorGulaDarah($gula_darah, $form['gula_darah_jenis']);
        $imt_result = skorIMT($imt);

        $alert_detail = [];
        $status_alert = 'NORMAL';

        if ($td_result['skor'] > 0) {
            $alert_detail[] = 'Tekanan darah: ' . $td_result['status'];
        }

        if ($gd_result['skor'] > 0) {
            $alert_detail[] = 'Gula darah: ' . $gd_result['status'];
        }

        if ($imt_result['skor'] > 0) {
            $alert_detail[] = 'IMT: ' . $imt_result['status'];
        }

        if (!empty($alert_detail)) {
            $status_alert = 'DI_LUAR_RENTANG';
        }

        $alert_detail_text = implode(' | ', $alert_detail);

        // =====================================================
        // SIMPAN KE DATABASE
        // =====================================================

        $pdo->beginTransaction();

        $stmt = $pdo->prepare("
            INSERT INTO kesehatan_pemeriksaan (
                warga_id,
                tanggal_pemeriksaan,
                gula_darah,
                gula_darah_jenis,
                tekanan_sistolik,
                tekanan_diastolik,
                tinggi_badan_cm,
                berat_badan_kg,
                imt,
                status_alert,
                alert_detail,
                diperiksa_oleh,
                consent_diberikan,
                consent_at,
                catatan
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
            )
        ");

        $stmt->execute([
            $warga['id'],
            date('Y-m-d H:i:s', strtotime($form['tanggal'])),
            $gula_darah,
            $form['gula_darah_jenis'],
            $sistolik,
            $diastolik,
            $tinggi_cm,
            $berat_kg,
            $imt,
            $status_alert,
            $alert_detail_text !== '' ? $alert_detail_text : null,
            $_SESSION['user_id'] ?? null,
            $form['consent_diberikan'],
            $form['consent_diberikan'] === 1 ? date('Y-m-d H:i:s') : null,
            $form['catatan'] !== '' ? $form['catatan'] : null
        ]);

        $pdo->commit();

        $_SESSION['flash'] = [
            'tipe' => 'ok',
            'pesan' => 'Pemeriksaan kesehatan untuk ' . $warga['nama'] . ' berhasil disimpan.'
        ];

        unset($_SESSION['health_form']);

        header('Location: kesehatan.php');
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $_SESSION['flash'] = [
            'tipe' => 'error',
            'pesan' => 'Pemeriksaan gagal disimpan: ' . $e->getMessage()
        ];

        $_SESSION['health_form'] = $form;

        header('Location: kesehatan.php');
        exit;
    }
}

// =========================================================
// RESTORE FORM
// =========================================================

if (!empty($_SESSION['health_form']) && is_array($_SESSION['health_form'])) {
    $form = array_merge($form, $_SESSION['health_form']);
    unset($_SESSION['health_form']);
}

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

$riwayat_url = url('/PAGES/ADMIN/kesehatan_riwayat.php');

// =========================================================
// DATA WARGA
// =========================================================

$stmt = $pdo->query("
    SELECT
        w.id,
        w.nama,
        w.kk_id,
        k.no_kk,
        k.alamat,
        k.blok
    FROM warga w
    LEFT JOIN kartu_keluarga k ON k.id = w.kk_id
    ORDER BY w.nama ASC, w.id ASC
");

$daftar_warga = $stmt->fetchAll(PDO::FETCH_ASSOC);

// =========================================================
// STATISTIK KESEHATAN
// =========================================================

$stmt = $pdo->query("SELECT COUNT(*) FROM kesehatan_pemeriksaan");
$total_pemeriksaan = (int) $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(DISTINCT warga_id) FROM kesehatan_pemeriksaan");
$total_warga_diperiksa = (int) $stmt->fetchColumn();

$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM kesehatan_pemeriksaan
    WHERE status_alert = 'DI_LUAR_RENTANG'
");
$total_alert = (int) $stmt->fetchColumn();

// =========================================================
// PEMERIKSAAN TERBARU
// =========================================================

$stmt = $pdo->query("
    SELECT
        p.id,
        p.tanggal_pemeriksaan,
        p.gula_darah,
        p.gula_darah_jenis,
        p.tekanan_sistolik,
        p.tekanan_diastolik,
        p.tinggi_badan_cm,
        p.berat_badan_kg,
        p.imt,
        p.status_alert,
        w.nama
    FROM kesehatan_pemeriksaan p
    INNER JOIN warga w ON w.id = p.warga_id
    ORDER BY p.tanggal_pemeriksaan DESC, p.id DESC
    LIMIT 10
");

$pemeriksaan_terbaru = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Kesehatan — SIWARGA</title>
    <link rel="stylesheet" href="../../ASSETS/dashboard.css">
    <link rel="stylesheet" href="../../ASSETS/ADMIN/CSS/dashboard-admin.css">
    <link rel="stylesheet" href="../../ASSETS/ADMIN/CSS/kesehatan-admin.css">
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

                <a href="<?= e($iuran_url) ?>" class="nav-item">
                    <span>💰</span> Iuran Warga
                </a>

                <a href="<?= e($kesehatan_url) ?>" class="nav-item active">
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

                <a href="manajemen-pengguna.php" class="nav-item">
                    <span>⚙️</span> Manajemen Pengguna
                </a>
            </nav>

            <div class="sidebar-footer">
                <a href="<?= e($logout_url) ?>" class="nav-item logout">
                    <span>🚪</span> Logout
                </a>
            </div>
        </aside>

        <div class="overlay" id="overlay"></div>

        <!-- MAIN -->
        <div class="main">

            <!-- TOPBAR -->
            <header class="topbar">
                <button class="menu-toggle" id="menuToggle" aria-label="Buka menu">☰</button>

                <div class="topbar-title">
                    <h1>Cek Kesehatan</h1>
                    <p>Pencatatan pemeriksaan kesehatan warga</p>
                </div>

                <div class="topbar-user">
                    <span class="user-role">Admin</span>
                    <div class="avatar"><?= e($avatar) ?></div>
                    <span class="user-name"><?= e($nama_user) ?></span>
                </div>
            </header>

            <!-- CONTENT -->
            <main class="content">

                <?php if ($flash): ?>
                    <div class="alert health-alert <?= $flash['tipe'] === 'ok' ? 'health-alert-success' : 'health-alert-error' ?>">
                        <?= e($flash['pesan'] ?? '') ?>
                    </div>
                <?php endif; ?>

                <!-- STAT CARDS -->
                <section class="stats-grid stats-grid-3">

                    <div class="stat-card">
                        <div class="stat-icon icon-blue">🩺</div>
                        <div class="stat-info">
                            <p class="stat-label">Total Pemeriksaan</p>
                            <h2 class="stat-value"><?= number_format($total_pemeriksaan) ?></h2>
                            <p class="stat-sub">pemeriksaan tersimpan</p>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon icon-green">👪</div>
                        <div class="stat-info">
                            <p class="stat-label">Warga Diperiksa</p>
                            <h2 class="stat-value"><?= number_format($total_warga_diperiksa) ?></h2>
                            <p class="stat-sub">warga sudah diperiksa</p>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon icon-pink">⚠️</div>
                        <div class="stat-info">
                            <p class="stat-label">Di Luar Rentang</p>
                            <h2 class="stat-value"><?= number_format($total_alert) ?></h2>
                            <p class="stat-sub">memerlukan perhatian</p>
                        </div>
                    </div>

                </section>

                <!-- FORM + INFO -->
                <section class="health-grid">

                    <!-- FORM PEMERIKSAAN -->
                    <div class="panel health-form">

                        <div class="panel-header">
                            <div>
                                <h3>Pemeriksaan Kesehatan</h3>
                                <p class="history-meta">Isi data pemeriksaan dengan lengkap dan benar.</p>
                            </div>
                        </div>

                        <form method="POST" action="">

                            <input type="hidden" name="aksi" value="simpan_pemeriksaan">
                            <input type="hidden" name="csrf_token" value="<?= e($csrf_token) ?>">

                            <!-- SECTION 1 -->
                            <div class="form-section">
                                <div class="form-section-title">
                                    <span class="number">1</span>
                                    <div>
                                        <h3>Pilih Warga</h3>
                                        <p>Pilih warga yang akan diperiksa.</p>
                                    </div>
                                </div>

                                <div class="form-grid">
                                    <div class="form-group full">
                                        <label class="form-label" for="warga_id">
                                            Warga <span class="required">*</span>
                                        </label>

                                        <select
                                            name="warga_id"
                                            id="warga_id"
                                            class="form-control"
                                            required>
                                            <option value="">-- Pilih Warga --</option>

                                            <?php foreach ($daftar_warga as $warga): ?>
                                                <option
                                                    value="<?= (int) $warga['id'] ?>"
                                                    data-nama="<?= e($warga['nama']) ?>"
                                                    data-kk="<?= e($warga['no_kk'] ?: '-') ?>"
                                                    data-alamat="<?= e($warga['alamat'] ?: '-') ?>"
                                                    data-blok="<?= e($warga['blok'] ?: '-') ?>"
                                                    <?= (int) $form['warga_id'] === (int) $warga['id'] ? 'selected' : '' ?>>
                                                    <?= e($warga['nama']) ?> — KK <?= e($warga['no_kk'] ?: '-') ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>

                                        <p class="form-help">
                                            Data pemeriksaan akan disimpan atas nama warga yang dipilih.
                                        </p>

                                        <div class="warga-preview" id="wargaPreview">
                                            <div class="warga-preview-title">Informasi Warga</div>
                                            <div class="warga-preview-info">
                                                <strong id="previewNama">-</strong>
                                                <span id="previewKK">KK: -</span>
                                                <span id="previewAlamat">Alamat: -</span>
                                                <span id="previewBlok">Blok: -</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- SECTION 2 -->
                            <div class="form-section">
                                <div class="form-section-title">
                                    <span class="number">2</span>
                                    <div>
                                        <h3>Tanggal Pemeriksaan</h3>
                                        <p>Masukkan waktu pemeriksaan dilakukan.</p>
                                    </div>
                                </div>

                                <div class="form-grid">
                                    <div class="form-group">
                                        <label class="form-label" for="tanggal">
                                            Tanggal & Waktu <span class="required">*</span>
                                        </label>

                                        <input
                                            type="datetime-local"
                                            name="tanggal"
                                            id="tanggal"
                                            class="form-control"
                                            value="<?= e($form['tanggal']) ?>"
                                            required>
                                    </div>
                                </div>
                            </div>

                            <!-- SECTION 3 -->
                            <div class="form-section">
                                <div class="form-section-title">
                                    <span class="number">3</span>
                                    <div>
                                        <h3>Tekanan Darah</h3>
                                        <p>Masukkan hasil pengukuran tekanan darah.</p>
                                    </div>
                                </div>

                                <div class="form-grid">

                                    <div class="form-group">
                                        <label class="form-label" for="tekanan_sistolik">
                                            Sistolik <span class="required">*</span>
                                        </label>

                                        <input
                                            type="number"
                                            name="tekanan_sistolik"
                                            id="tekanan_sistolik"
                                            class="form-control"
                                            min="50"
                                            max="300"
                                            step="1"
                                            placeholder="Contoh: 120"
                                            value="<?= e($form['tekanan_sistolik']) ?>"
                                            required>

                                        <p class="form-help">Satuan: mmHg</p>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label" for="tekanan_diastolik">
                                            Diastolik <span class="required">*</span>
                                        </label>

                                        <input
                                            type="number"
                                            name="tekanan_diastolik"
                                            id="tekanan_diastolik"
                                            class="form-control"
                                            min="30"
                                            max="200"
                                            step="1"
                                            placeholder="Contoh: 80"
                                            value="<?= e($form['tekanan_diastolik']) ?>"
                                            required>

                                        <p class="form-help">Satuan: mmHg</p>
                                    </div>

                                </div>
                            </div>

                            <!-- SECTION 4 -->
                            <div class="form-section">
                                <div class="form-section-title">
                                    <span class="number">4</span>
                                    <div>
                                        <h3>Gula Darah</h3>
                                        <p>Masukkan hasil pengukuran gula darah.</p>
                                    </div>
                                </div>

                                <div class="form-grid">

                                    <div class="form-group">
                                        <label class="form-label" for="gula_darah">
                                            Nilai Gula Darah <span class="required">*</span>
                                        </label>

                                        <input
                                            type="number"
                                            name="gula_darah"
                                            id="gula_darah"
                                            class="form-control"
                                            min="0"
                                            max="1000"
                                            step="0.1"
                                            placeholder="Contoh: 110"
                                            value="<?= e($form['gula_darah']) ?>"
                                            required>

                                        <p class="form-help">Satuan: mg/dL</p>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label" for="gula_darah_jenis">
                                            Jenis Pengukuran <span class="required">*</span>
                                        </label>

                                        <select
                                            name="gula_darah_jenis"
                                            id="gula_darah_jenis"
                                            class="form-control"
                                            required>
                                            <option value="">-- Pilih Jenis --</option>
                                            <option value="PUASA" <?= $form['gula_darah_jenis'] === 'PUASA' ? 'selected' : '' ?>>
                                                Puasa
                                            </option>
                                            <option value="SEWAKTU" <?= $form['gula_darah_jenis'] === 'SEWAKTU' ? 'selected' : '' ?>>
                                                Sewaktu
                                            </option>
                                        </select>
                                    </div>

                                </div>
                            </div>

                            <!-- SECTION 5 -->
                            <div class="form-section">
                                <div class="form-section-title">
                                    <span class="number">5</span>
                                    <div>
                                        <h3>Tinggi & Berat Badan</h3>
                                        <p>IMT akan dihitung otomatis dari data yang dimasukkan.</p>
                                    </div>
                                </div>

                                <div class="form-grid">

                                    <div class="form-group">
                                        <label class="form-label" for="tinggi_badan_cm">
                                            Tinggi Badan <span class="required">*</span>
                                        </label>

                                        <input
                                            type="number"
                                            name="tinggi_badan_cm"
                                            id="tinggi_badan_cm"
                                            class="form-control"
                                            min="50"
                                            max="250"
                                            step="0.1"
                                            placeholder="Contoh: 170"
                                            value="<?= e($form['tinggi_badan_cm']) ?>"
                                            required>

                                        <p class="form-help">Satuan: cm</p>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label" for="berat_badan_kg">
                                            Berat Badan <span class="required">*</span>
                                        </label>

                                        <input
                                            type="number"
                                            name="berat_badan_kg"
                                            id="berat_badan_kg"
                                            class="form-control"
                                            min="10"
                                            max="300"
                                            step="0.1"
                                            placeholder="Contoh: 65"
                                            value="<?= e($form['berat_badan_kg']) ?>"
                                            required>

                                        <p class="form-help">Satuan: kg</p>
                                    </div>

                                    <div class="form-group full">
                                        <div class="imt-preview">
                                            <div class="imt-value" id="imtValue">—</div>
                                            <div class="imt-label" id="imtLabel">Belum dihitung</div>
                                        </div>

                                        <div class="health-status status-normal" id="imtStatus">
                                            Normal
                                        </div>

                                        <div class="alert-preview" id="alertPreview">
                                            <strong>⚠️ Perhatian</strong>
                                            <div id="alertPreviewText"></div>
                                        </div>
                                    </div>

                                </div>
                            </div>

                            <!-- SECTION 6 -->
                            <div class="form-section">
                                <div class="form-section-title">
                                    <span class="number">6</span>
                                    <div>
                                        <h3>Persetujuan Data</h3>
                                        <p>Persetujuan diperlukan sebelum data pemeriksaan disimpan.</p>
                                    </div>
                                </div>

                                <div class="consent-box">
                                    <input
                                        type="checkbox"
                                        name="consent_diberikan"
                                        id="consent_diberikan"
                                        value="1"
                                        <?= (int) $form['consent_diberikan'] === 1 ? 'checked' : '' ?>>

                                    <label for="consent_diberikan">
                                        Saya menyatakan bahwa pencatatan data pemeriksaan kesehatan ini
                                        telah mendapatkan persetujuan dari warga yang diperiksa.
                                    </label>
                                </div>
                            </div>

                            <!-- SECTION 7 -->
                            <div class="form-section">
                                <div class="form-section-title">
                                    <span class="number">7</span>
                                    <div>
                                        <h3>Catatan</h3>
                                        <p>Tambahkan catatan jika diperlukan.</p>
                                    </div>
                                </div>

                                <div class="form-grid">
                                    <div class="form-group full">
                                        <label class="form-label" for="catatan">
                                            Catatan Pemeriksaan
                                        </label>

                                        <textarea
                                            name="catatan"
                                            id="catatan"
                                            class="form-control"
                                            rows="4"
                                            placeholder="Masukkan catatan pemeriksaan jika diperlukan..."><?= e($form['catatan']) ?></textarea>
                                    </div>
                                </div>
                            </div>

                            <!-- ACTION -->
                            <div class="form-actions">
                                <a href="<?= e($riwayat_url) ?>" class="btn-secondary">
                                    🕘 Riwayat Kesehatan
                                </a>

                                <button type="reset" class="btn-secondary" id="btnReset">
                                    ↺ Reset
                                </button>

                                <button type="submit" class="btn-health">
                                    💾 Simpan Pemeriksaan
                                </button>
                            </div>

                        </form>
                    </div>

                    <!-- INFORMASI -->
                    <div class="panel quick-info">
                        <div class="panel-header">
                            <div>
                                <h3>Panduan Pemeriksaan</h3>
                                <p class="quick-info-sub">Panduan singkat membaca hasil pengukuran.</p>
                            </div>
                        </div>

                        <div class="panel-body">

                            <div class="info-item">
                                <div class="info-icon">🩸</div>
                                <div>
                                    <strong>Tekanan Darah</strong>
                                    <span>
                                        Normal di bawah 120/80 mmHg. Sistem memberikan
                                        status waspada atau bahaya berdasarkan nilai yang dimasukkan.
                                    </span>
                                </div>
                            </div>

                            <div class="info-item">
                                <div class="info-icon">🧪</div>
                                <div>
                                    <strong>Gula Darah</strong>
                                    <span>
                                        Nilai dievaluasi berdasarkan jenis pemeriksaan,
                                        yaitu puasa atau sewaktu.
                                    </span>
                                </div>
                            </div>

                            <div class="info-item">
                                <div class="info-icon">⚖️</div>
                                <div>
                                    <strong>IMT</strong>
                                    <span>
                                        IMT dihitung otomatis berdasarkan tinggi dan berat badan.
                                    </span>
                                </div>
                            </div>

                            <div class="info-item">
                                <div class="info-icon">⚠️</div>
                                <div>
                                    <strong>Alert</strong>
                                    <span>
                                        Alert menunjukkan hasil pengukuran berada di luar
                                        rentang yang digunakan sistem.
                                    </span>
                                </div>
                            </div>

                            <div class="medical-notice">
                                <strong>ℹ️ Catatan Penting</strong>
                                <p>
                                    Hasil pada halaman ini merupakan informasi berdasarkan
                                    data pengukuran dan aturan sistem. Hasil tersebut bukan
                                    diagnosis medis dan tidak menggantikan pemeriksaan oleh
                                    tenaga kesehatan.
                                </p>
                            </div>

                        </div>
                    </div>

                </section>

                <!-- PEMERIKSAAN TERBARU -->
                <section class="panel">

                    <div class="panel-header">
                        <div>
                            <h3>Pemeriksaan Terbaru</h3>
                            <span class="history-meta">10 pemeriksaan terakhir</span>
                        </div>
                    </div>

                    <div class="table-wrap">

                        <?php if (!empty($pemeriksaan_terbaru)): ?>

                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Warga</th>
                                        <th>Tekanan Darah</th>
                                        <th>Gula Darah</th>
                                        <th>IMT</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <?php foreach ($pemeriksaan_terbaru as $p): ?>

                                        <tr>
                                            <td>
                                                <?= e(date('d/m/Y H:i', strtotime($p['tanggal_pemeriksaan']))) ?>
                                            </td>

                                            <td>
                                                <strong><?= e($p['nama']) ?></strong>
                                            </td>

                                            <td>
                                                <?= e($p['tekanan_sistolik']) ?>/<?= e($p['tekanan_diastolik']) ?>
                                                <div class="table-subtext">mmHg</div>
                                            </td>

                                            <td>
                                                <?= e($p['gula_darah']) ?> mg/dL
                                                <div class="table-subtext">
                                                    <?= e(ucfirst(strtolower($p['gula_darah_jenis']))) ?>
                                                </div>
                                            </td>

                                            <td>
                                                <?= e(number_format((float) $p['imt'], 2)) ?>
                                            </td>

                                            <td>
                                                <?php if ($p['status_alert'] === 'DI_LUAR_RENTANG'): ?>
                                                    <span class="table-status alert">
                                                        ⚠️ Di Luar Rentang
                                                    </span>
                                                <?php else: ?>
                                                    <span class="table-status normal">
                                                        ✓ Normal
                                                    </span>
                                                <?php endif; ?>
                                            </td>

                                            <td>
                                                <a
                                                    href="<?= e(url('/PAGES/ADMIN/kesehatan_hasil.php?id=' . (int) $p['id'])) ?>"
                                                    class="btn-secondary btn-health-result">
                                                    👁️ Lihat Hasil
                                                </a>
                                            </td>
                                        </tr>

                                    <?php endforeach; ?>
                                </tbody>
                            </table>

                        <?php else: ?>

                            <div class="empty-history">
                                🩺
                                <br>
                                <br>
                                Belum ada pemeriksaan kesehatan.
                            </div>

                        <?php endif; ?>

                    </div>
                </section>

            </main>
        </div>
    </div>

    <!-- JAVASCRIPT SIDEBAR MOBILE -->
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

        // =====================================================
        // PREVIEW WARGA
        // =====================================================

        const wargaSelect = document.getElementById('warga_id');
        const wargaPreview = document.getElementById('wargaPreview');
        const previewNama = document.getElementById('previewNama');
        const previewKK = document.getElementById('previewKK');
        const previewAlamat = document.getElementById('previewAlamat');
        const previewBlok = document.getElementById('previewBlok');

        function updateWargaPreview() {
            if (!wargaSelect || !wargaPreview) {
                return;
            }

            const option = wargaSelect.options[wargaSelect.selectedIndex];

            if (!option || !option.value) {
                wargaPreview.classList.remove('show');
                return;
            }

            previewNama.textContent = option.dataset.nama || '-';
            previewKK.textContent = 'KK: ' + (option.dataset.kk || '-');
            previewAlamat.textContent = 'Alamat: ' + (option.dataset.alamat || '-');
            previewBlok.textContent = 'Blok: ' + (option.dataset.blok || '-');

            wargaPreview.classList.add('show');
        }

        if (wargaSelect) {
            wargaSelect.addEventListener('change', updateWargaPreview);
            updateWargaPreview();
        }

        // =====================================================
        // HITUNG IMT
        // =====================================================

        const tinggiInput = document.getElementById('tinggi_badan_cm');
        const beratInput = document.getElementById('berat_badan_kg');
        const imtValue = document.getElementById('imtValue');
        const imtLabel = document.getElementById('imtLabel');
        const imtStatus = document.getElementById('imtStatus');

        function hitungIMT() {
            if (!tinggiInput || !beratInput) {
                return null;
            }

            const tinggi = parseFloat(tinggiInput.value);
            const berat = parseFloat(beratInput.value);

            if (!tinggi || !berat || tinggi <= 0 || berat <= 0) {
                if (imtValue) {
                    imtValue.textContent = '—';
                }

                if (imtLabel) {
                    imtLabel.textContent = 'Belum dihitung';
                }

                if (imtStatus) {
                    imtStatus.className = 'health-status status-normal';
                    imtStatus.textContent = 'Normal';
                }

                return null;
            }

            const tinggiMeter = tinggi / 100;
            const imt = berat / (tinggiMeter * tinggiMeter);

            let status = 'Normal';
            let statusClass = 'status-normal';

            if (imt < 17) {
                status = 'Bahaya';
                statusClass = 'status-bahaya';
            } else if (imt < 18.5) {
                status = 'Waspada';
                statusClass = 'status-waspada';
            } else if (imt <= 24.99) {
                status = 'Normal';
                statusClass = 'status-normal';
            } else if (imt <= 27) {
                status = 'Waspada';
                statusClass = 'status-waspada';
            } else {
                status = 'Bahaya';
                statusClass = 'status-bahaya';
            }

            if (imtValue) {
                imtValue.textContent = imt.toFixed(2);
            }

            if (imtLabel) {
                imtLabel.textContent = 'Indeks Massa Tubuh';
            }

            if (imtStatus) {
                imtStatus.className = 'health-status ' + statusClass;
                imtStatus.textContent = status;
            }

            return {
                nilai: imt,
                status: status
            };
        }

        if (tinggiInput) {
            tinggiInput.addEventListener('input', updateAlertPreview);
        }

        if (beratInput) {
            beratInput.addEventListener('input', updateAlertPreview);
        }

        // =====================================================
        // ALERT PREVIEW
        // =====================================================

        const sistolikInput = document.getElementById('tekanan_sistolik');
        const diastolikInput = document.getElementById('tekanan_diastolik');
        const gulaInput = document.getElementById('gula_darah');
        const gulaJenisInput = document.getElementById('gula_darah_jenis');
        const alertPreview = document.getElementById('alertPreview');
        const alertPreviewText = document.getElementById('alertPreviewText');

        function updateAlertPreview() {
            const alerts = [];

            const sistolik = parseFloat(sistolikInput?.value);
            const diastolik = parseFloat(diastolikInput?.value);

            if (!isNaN(sistolik) || !isNaN(diastolik)) {
                if ((!isNaN(sistolik) && sistolik >= 140) || (!isNaN(diastolik) && diastolik >= 90)) {
                    alerts.push('Tekanan darah berada pada kategori bahaya.');
                } else if ((!isNaN(sistolik) && sistolik >= 120) || (!isNaN(diastolik) && diastolik >= 80)) {
                    alerts.push('Tekanan darah berada pada kategori waspada.');
                }
            }

            const gula = parseFloat(gulaInput?.value);
            const jenisGula = gulaJenisInput?.value || '';

            if (!isNaN(gula) && jenisGula) {
                if (jenisGula === 'PUASA') {
                    if (gula >= 126) {
                        alerts.push('Gula darah puasa berada pada kategori bahaya.');
                    } else if (gula >= 100) {
                        alerts.push('Gula darah puasa berada pada kategori waspada.');
                    }
                }

                if (jenisGula === 'SEWAKTU') {
                    if (gula >= 200) {
                        alerts.push('Gula darah sewaktu berada pada kategori bahaya.');
                    } else if (gula >= 140) {
                        alerts.push('Gula darah sewaktu berada pada kategori waspada.');
                    }
                }
            }

            const imtResult = hitungIMT();

            if (imtResult) {
                if (imtResult.nilai < 17) {
                    alerts.push('IMT berada pada kategori bahaya.');
                } else if (imtResult.nilai < 18.5) {
                    alerts.push('IMT berada pada kategori waspada.');
                } else if (imtResult.nilai > 24.99) {
                    if (imtResult.nilai <= 27) {
                        alerts.push('IMT berada pada kategori waspada.');
                    } else {
                        alerts.push('IMT berada pada kategori bahaya.');
                    }
                }
            }

            if (!alertPreview || !alertPreviewText) {
                return;
            }

            if (alerts.length === 0) {
                alertPreview.classList.remove('show');
                alertPreviewText.innerHTML = '';
                return;
            }

            alertPreviewText.innerHTML = alerts
                .map(function(alert) {
                    return '<div>• ' + alert + '</div>';
                })
                .join('');

            alertPreview.classList.add('show');
        }

        if (sistolikInput) {
            sistolikInput.addEventListener('input', updateAlertPreview);
        }

        if (diastolikInput) {
            diastolikInput.addEventListener('input', updateAlertPreview);
        }

        if (gulaInput) {
            gulaInput.addEventListener('input', updateAlertPreview);
        }

        if (gulaJenisInput) {
            gulaJenisInput.addEventListener('change', updateAlertPreview);
        }

        // =====================================================
        // RESET FORM
        // =====================================================

        const form = document.querySelector('.health-form form');

        if (form) {
            form.addEventListener('reset', function() {
                setTimeout(function() {
                    if (wargaPreview) {
                        wargaPreview.classList.remove('show');
                    }

                    if (imtValue) {
                        imtValue.textContent = '—';
                    }

                    if (imtLabel) {
                        imtLabel.textContent = 'Belum dihitung';
                    }

                    if (imtStatus) {
                        imtStatus.className = 'health-status status-normal';
                        imtStatus.textContent = 'Normal';
                    }

                    if (alertPreview) {
                        alertPreview.classList.remove('show');
                    }

                    if (alertPreviewText) {
                        alertPreviewText.innerHTML = '';
                    }
                }, 0);
            });
        }

        updateAlertPreview();
    </script>

</body>

</html>