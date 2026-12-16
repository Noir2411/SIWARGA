<?php
// Letakkan di folder PAGES
require_once __DIR__ . '/../CONFIG/auth.php';

// Sudah login: tidak perlu daftar lagi
if (!empty($_SESSION['logged_in']) && isset(DASHBOARD_PATH[$_SESSION['role'] ?? ''])) {
    redirect(DASHBOARD_PATH[$_SESSION['role']]);
}

const MAKS_GAGAL    = 5;   // batas pencarian data yang gagal
const TUNGGU_DETIK  = 300; // lama menunggu setelah batas tercapai (5 menit)

$error    = '';
$success  = false;
$no_kk    = '';
$nama     = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $no_kk      = trim($_POST['no_kk'] ?? '');
    $nama       = trim(preg_replace('/\s+/', ' ', $_POST['nama'] ?? ''));
    $username   = trim($_POST['username'] ?? '');
    $password   = $_POST['password'] ?? '';
    $konfirmasi = $_POST['confirm_password'] ?? '';

    // Pembatasan percobaan: mempersulit orang menebak No. KK + nama warga lain
    if (($_SESSION['reg_gagal'] ?? 0) >= MAKS_GAGAL && time() - ($_SESSION['reg_waktu'] ?? 0) >= TUNGGU_DETIK) {
        $_SESSION['reg_gagal'] = 0;
    }

    $st = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
    $st->execute([$username]);
    $username_dipakai = $st->fetchColumn() > 0;

    if (($_SESSION['reg_gagal'] ?? 0) >= MAKS_GAGAL) {
        $error = 'Terlalu banyak percobaan gagal. Silakan coba lagi beberapa menit lagi.';
    } elseif ($no_kk === '' || $nama === '' || $username === '' || $password === '' || $konfirmasi === '') {
        $error = 'Semua field wajib diisi.';
    } elseif (!preg_match('/^\d{16}$/', $no_kk)) {
        $error = 'Nomor KK harus 16 digit angka.';
    } elseif (!preg_match('/^[A-Za-z0-9_]{4,20}$/', $username)) {
        $error = 'Username 4-20 karakter, hanya huruf, angka, dan underscore.';
    } elseif ($username_dipakai) {
        $error = 'Username sudah dipakai. Silakan pilih username lain.';
    } elseif (strlen($password) < 8) {
        $error = 'Password minimal 8 karakter.';
    } elseif ($password !== $konfirmasi) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        // Cari data warga yang cocok dan belum punya akun
        $st = $pdo->prepare(
            'SELECT w.id
             FROM warga w
             JOIN kartu_keluarga k ON k.id = w.kk_id
             WHERE k.no_kk = ? AND w.nama = ? AND w.user_id IS NULL
             ORDER BY w.id
             LIMIT 1'
        );
        $st->execute([$no_kk, $nama]);
        $wid = $st->fetchColumn();

        if (!$wid) {
            $_SESSION['reg_gagal'] = ($_SESSION['reg_gagal'] ?? 0) + 1;
            $_SESSION['reg_waktu'] = time();
            $error = 'Data warga tidak ditemukan atau sudah memiliki akun. Pastikan No. KK dan nama sesuai data RT, atau hubungi pengurus RT.';
        } else {
            try {
                $pdo->beginTransaction();

                $pdo->prepare(
                    'INSERT INTO users (username, password_hash, role_id)
                     VALUES (?, ?, (SELECT id FROM roles WHERE kode = ?))'
                )->execute([$username, password_hash($password, PASSWORD_DEFAULT), 'warga']);
                $user_id = (int)$pdo->lastInsertId();

                // "AND user_id IS NULL" memastikan 1 data warga hanya bisa diklaim 1x,
                // walaupun ada dua pendaftaran bersamaan
                $up = $pdo->prepare('UPDATE warga SET user_id = ? WHERE id = ? AND user_id IS NULL');
                $up->execute([$user_id, $wid]);
                if ($up->rowCount() !== 1) {
                    throw new RuntimeException('Data warga sudah diklaim.');
                }

                $pdo->commit();
                $success = true;
                unset($_SESSION['reg_gagal'], $_SESSION['reg_waktu']);
            } catch (PDOException | RuntimeException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('Register gagal: ' . $e->getMessage());
                $error = 'Pendaftaran gagal. Username atau data warga ini mungkin baru saja terdaftar. Silakan coba lagi.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar</title>
    <link rel="stylesheet" href="../ASSETS/Login.css">
</head>

<body>

    <div class="login-card">
        <div class="login-header">
            <div class="icon">📝</div>
            <h1>SIWARGA</h1>
            <p>Sistem Informasi Dan Administrasi Warga</p>
        </div>

        <?php if ($error): ?>
            <div class="alert"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert" style="background:#e6f7ec;color:#1e7e34;border-color:#b7e4c7;">
                Pendaftaran berhasil! Silakan login dengan username Anda.
            </div>
            <a href="login.php" class="btn-login" style="display:block;text-align:center;text-decoration:none;">Ke Halaman Login</a>
        <?php else: ?>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="no_kk">Nomor KK</label>
                    <div class="input-wrap">
                        <span class="input-icon">🪪</span>
                        <input type="text" id="no_kk" name="no_kk" placeholder="16 digit nomor KK" inputmode="numeric"
                            maxlength="16" pattern="\d{16}" value="<?= htmlspecialchars($no_kk) ?>" required autofocus>
                    </div>
                </div>

                <div class="form-group">
                    <label for="nama">Nama Lengkap</label>
                    <div class="input-wrap">
                        <span class="input-icon">👪</span>
                        <input type="text" id="nama" name="nama" placeholder="Sesuai data KK di RT"
                            value="<?= htmlspecialchars($nama) ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="username">Username</label>
                    <div class="input-wrap">
                        <span class="input-icon">👤</span>
                        <input type="text" id="username" name="username" placeholder="Buat username"
                            value="<?= htmlspecialchars($username) ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrap">
                        <span class="input-icon">🔑</span>
                        <input type="password" id="password" name="password" placeholder="Minimal 8 karakter" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Konfirmasi Password</label>
                    <div class="input-wrap">
                        <span class="input-icon">🔑</span>
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Ulangi password" required>
                    </div>
                </div>

                <button type="submit" class="btn-login">Daftar</button>
            </form>

            <div class="divider">ATAU</div>

            <p class="signup-text">Sudah punya akun? <a href="login.php">Masuk di sini</a></p>
        <?php endif; ?>
    </div>

</body>

</html>