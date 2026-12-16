<?php

// =====================================================
// PROFIL WARGA
// =====================================================

require_once __DIR__ . '/../../CONFIG/auth.php';

wajib_role('warga');


// =====================================================
// AMBIL USER ID DARI SESSION
// =====================================================

$user_id = (int)($_SESSION['user_id'] ?? 0);

if ($user_id <= 0) {
    redirect(LOGIN_PATH);
}


// =====================================================
// HELPER ESCAPE
// =====================================================

function e($value): string
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}


// =====================================================
// CSRF TOKEN
// =====================================================

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(
        random_bytes(32)
    );
}

$csrf_token = $_SESSION['csrf_token'];


// =====================================================
// PESAN
// =====================================================

$success = '';
$error   = '';


// =====================================================
// PROSES FORM
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $posted_token = $_POST['csrf_token'] ?? '';

    if (
        !hash_equals(
            $_SESSION['csrf_token'],
            $posted_token
        )
    ) {

        $error = 'Permintaan tidak valid. Silakan coba lagi.';
    } else {

        $action = $_POST['action'] ?? '';


        // =================================================
        // UBAH NAMA
        // =================================================

        if ($action === 'ubah_nama') {

            $nama_baru = trim(
                $_POST['nama'] ?? ''
            );

            if ($nama_baru === '') {

                $error = 'Nama tidak boleh kosong.';
            } elseif (mb_strlen($nama_baru) > 100) {

                $error = 'Nama maksimal 100 karakter.';
            } else {

                try {

                    $stmt = $pdo->prepare(
                        "UPDATE warga
                         SET nama = ?
                         WHERE user_id = ?
                         LIMIT 1"
                    );

                    $stmt->execute([
                        $nama_baru,
                        $user_id
                    ]);

                    $success = 'Nama berhasil diperbarui.';
                } catch (Throwable $e) {

                    $error = 'Gagal memperbarui nama.';
                }
            }
        }


        // =================================================
        // GANTI PASSWORD
        // =================================================

        elseif ($action === 'ubah_password') {

            $password_lama =
                $_POST['password_lama'] ?? '';

            $password_baru =
                $_POST['password_baru'] ?? '';

            $password_konfirmasi =
                $_POST['password_konfirmasi'] ?? '';


            if ($password_lama === '') {

                $error =
                    'Password lama wajib diisi.';
            } elseif (strlen($password_baru) < 8) {

                $error =
                    'Password baru minimal 8 karakter.';
            } elseif (
                $password_baru !==
                $password_konfirmasi
            ) {

                $error =
                    'Konfirmasi password tidak sesuai.';
            } else {

                // Ambil password hash milik user
                $stmt = $pdo->prepare(
                    "SELECT password_hash
                     FROM users
                     WHERE id = ?
                     LIMIT 1"
                );

                $stmt->execute([
                    $user_id
                ]);

                $user = $stmt->fetch(
                    PDO::FETCH_ASSOC
                );


                if (
                    !$user ||
                    !password_verify(
                        $password_lama,
                        $user['password_hash']
                    )
                ) {

                    $error =
                        'Password lama tidak sesuai.';
                } elseif (
                    password_verify(
                        $password_baru,
                        $user['password_hash']
                    )
                ) {

                    $error =
                        'Password baru harus berbeda dari password lama.';
                } else {

                    $password_hash =
                        password_hash(
                            $password_baru,
                            PASSWORD_DEFAULT
                        );

                    try {

                        $stmt = $pdo->prepare(
                            "UPDATE users
                             SET password_hash = ?
                             WHERE id = ?
                             LIMIT 1"
                        );

                        $stmt->execute([
                            $password_hash,
                            $user_id
                        ]);

                        $success =
                            'Password berhasil diubah.';
                    } catch (Throwable $e) {

                        $error =
                            'Gagal mengubah password.';
                    }
                }
            }
        }
    }
}


// =====================================================
// AMBIL DATA PROFIL WARGA
// =====================================================

$stmt = $pdo->prepare(
    "SELECT
        u.id AS user_id,
        u.username,
        u.is_active,
        u.last_login,
        u.created_at AS user_created_at,

        w.id AS warga_id,
        w.kk_id,
        w.nama,
        w.created_at AS warga_created_at,

        kk.id AS kk_id_database,
        kk.no_kk,
        kk.alamat,
        kk.blok

     FROM users u

     INNER JOIN warga w
        ON w.user_id = u.id

     LEFT JOIN kartu_keluarga kk
        ON kk.id = w.kk_id

     WHERE u.id = ?

     LIMIT 1"
);

$stmt->execute([
    $user_id
]);

$profil = $stmt->fetch(
    PDO::FETCH_ASSOC
);


// =====================================================
// JIKA DATA WARGA TIDAK DITEMUKAN
// =====================================================

if (!$profil) {

?>

    <!DOCTYPE html>
    <html lang="id">

    <head>

        <meta charset="UTF-8">

        <meta
            name="viewport"
            content="width=device-width, initial-scale=1.0">

        <title>
            Profil Warga
        </title>

        <link
            rel="stylesheet"
            href="../../ASSETS/dashboard.css">

    </head>

    <body>

        <main class="content">

            <div class="card">

                <h2>
                    Data warga tidak ditemukan
                </h2>

                <p>
                    Akun Anda belum terhubung dengan data warga.
                </p>

                <a
                    href="dashboard.php"
                    class="btn btn-primary">
                    Kembali ke Dashboard
                </a>

            </div>

        </main>

    </body>

    </html>

<?php

    exit;
}


// =====================================================
// DATA
// =====================================================

$nama =
    $profil['nama'];

$username =
    $profil['username'];

$no_kk =
    $profil['no_kk'] ?? '';

$alamat =
    $profil['alamat'] ?? '';

$blok =
    $profil['blok'] ?? '';

$is_active =
    (int)$profil['is_active'] === 1;


// =====================================================
// ANGGOTA KELUARGA
// =====================================================

$stmt = $pdo->prepare(
    "SELECT
        id,
        nama,
        user_id

     FROM warga

     WHERE kk_id = ?

     ORDER BY id ASC"
);

$stmt->execute([
    (int)$profil['kk_id']
]);

$anggota_keluarga =
    $stmt->fetchAll(
        PDO::FETCH_ASSOC
    );


// =====================================================
// INISIAL
// =====================================================

$nama_parts =
    preg_split(
        '/\s+/',
        trim($nama)
    );

$initial =
    strtoupper(
        substr(
            $nama_parts[0] ?? 'W',
            0,
            1
        )
    );

if (count($nama_parts) > 1) {

    $last =
        end($nama_parts);

    $initial .=
        strtoupper(
            substr(
                $last,
                0,
                1
            )
        );
}

?>

<!DOCTYPE html>

<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Profil Saya - SIWARGA
    </title>


    <!-- CSS UTAMA YANG SAMA DENGAN DASHBOARD -->

    <link
        rel="stylesheet"
        href="../../ASSETS/dashboard.css">


    <style>
        .profile-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .profile-card {
            background: #fff;
            border-radius: 14px;
            padding: 24px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, .05);
            margin-bottom: 20px;
        }

        .profile-card h2 {
            margin: 0 0 6px;
            font-size: 20px;
        }

        .profile-card h3 {
            margin: 0 0 18px;
            font-size: 17px;
        }

        .profile-card p.description {
            margin: 0 0 20px;
            color: #6b7280;
            font-size: 13px;
        }

        .profile-head {
            display: flex;
            align-items: center;
            gap: 18px;
            margin-bottom: 25px;
        }

        .profile-avatar {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #eef2ff;
            color: #4f46e5;
            font-size: 22px;
            font-weight: 700;
            flex-shrink: 0;
        }

        .profile-name {
            margin: 0;
            font-size: 22px;
        }

        .profile-username {
            margin-top: 5px;
            color: #6b7280;
            font-size: 13px;
        }

        .info-list {
            display: flex;
            flex-direction: column;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            gap: 20px;
            padding: 13px 0;
            border-bottom: 1px solid #edf0f3;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            color: #6b7280;
            font-size: 13px;
        }

        .info-value {
            color: #111827;
            font-size: 13px;
            font-weight: 600;
            text-align: right;
        }

        .status-active {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            background: #eaf8ef;
            color: #16803c;
            font-size: 11px;
        }

        .status-inactive {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            background: #feecec;
            color: #b42318;
            font-size: 11px;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-group label {
            display: block;
            margin-bottom: 7px;
            font-size: 13px;
            font-weight: 600;
            color: #374151;
        }

        .form-control {
            width: 100%;
            box-sizing: border-box;
            padding: 11px 12px;
            border: 1px solid #d9dee7;
            border-radius: 8px;
            outline: none;
            font-family: inherit;
            font-size: 13px;
        }

        .form-control:focus {
            border-color: #6366f1;
        }

        .btn-profile {
            border: none;
            border-radius: 8px;
            padding: 11px 16px;
            cursor: pointer;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
        }

        .btn-primary-profile {
            background: #4f46e5;
            color: #fff;
        }

        .btn-primary-profile:hover {
            background: #4338ca;
        }

        .alert-profile {
            padding: 13px 16px;
            border-radius: 9px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .alert-success-profile {
            background: #eaf8ef;
            color: #176b35;
        }

        .alert-error-profile {
            background: #fff0f0;
            color: #a61b1b;
        }

        .member-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .member-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px;
            border-radius: 9px;
            background: #f8fafc;
        }

        .member-name {
            font-size: 13px;
            font-weight: 600;
            color: #111827;
        }

        .member-status {
            font-size: 11px;
            color: #6b7280;
            margin-top: 3px;
        }

        .member-you {
            padding: 5px 9px;
            border-radius: 20px;
            background: #eef2ff;
            color: #4f46e5;
            font-size: 10px;
            font-weight: 600;
        }

        .security-note {
            padding: 13px;
            background: #f8fafc;
            border-radius: 9px;
            color: #64748b;
            font-size: 12px;
            line-height: 1.6;
        }

        @media (max-width: 850px) {

            .profile-grid {
                grid-template-columns: 1fr;
            }

        }

        @media (max-width: 600px) {

            .profile-head {
                align-items: flex-start;
            }

            .profile-avatar {
                width: 58px;
                height: 58px;
                font-size: 18px;
            }

            .profile-name {
                font-size: 18px;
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

</head>


<body>


    <!-- =================================================
     LAYOUT
     ================================================= -->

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
                    href="profil.php"
                    class="nav-item active">

                    <span>
                        👤
                    </span>

                    Profil Saya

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
                    href="#"
                    class="nav-item">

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


            </nav>


            <div class="sidebar-footer">

                <a
                    href="../logout.php"
                    class="nav-item logout">

                    <span>
                        🚪
                    </span>

                    Logout

                </a>

            </div>


        </aside>


        <!-- =================================================
         OVERLAY
         ================================================= -->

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


                <button
                    class="menu-toggle"
                    id="menuToggle"
                    type="button">
                    ☰
                </button>


                <div class="topbar-title">

                    <h1>
                        Profil Saya
                    </h1>

                    <p>
                        Informasi akun dan data warga
                    </p>

                </div>


                <div class="topbar-user">

                    <span class="user-role">
                        Warga
                    </span>

                    <div class="avatar">
                        <?= e($initial) ?>
                    </div>

                    <span class="user-name">
                        <?= e($nama) ?>
                    </span>

                </div>


            </header>


            <!-- =================================================
             CONTENT
             ================================================= -->

            <main class="content">


                <!-- =================================================
                 PESAN
                 ================================================= -->

                <?php if ($success !== ''): ?>

                    <div
                        class="alert-profile alert-success-profile">

                        ✓
                        <?= e($success) ?>

                    </div>

                <?php endif; ?>


                <?php if ($error !== ''): ?>

                    <div
                        class="alert-profile alert-error-profile">

                        ⚠
                        <?= e($error) ?>

                    </div>

                <?php endif; ?>


                <!-- =================================================
                 HEADER PROFIL
                 ================================================= -->

                <div class="profile-card">


                    <div class="profile-head">


                        <div class="profile-avatar">

                            <?= e($initial) ?>

                        </div>


                        <div>

                            <h2 class="profile-name">

                                <?= e($nama) ?>

                            </h2>


                            <div class="profile-username">

                                @<?= e($username) ?>

                            </div>

                        </div>


                    </div>


                    <div class="info-list">


                        <div class="info-row">

                            <span class="info-label">
                                Status Akun
                            </span>

                            <span class="info-value">

                                <?php if ($is_active): ?>

                                    <span class="status-active">
                                        Aktif
                                    </span>

                                <?php else: ?>

                                    <span class="status-inactive">
                                        Nonaktif
                                    </span>

                                <?php endif; ?>

                            </span>

                        </div>


                        <div class="info-row">

                            <span class="info-label">
                                Username
                            </span>

                            <span class="info-value">
                                <?= e($username) ?>
                            </span>

                        </div>


                        <div class="info-row">

                            <span class="info-label">
                                Akun dibuat
                            </span>

                            <span class="info-value">

                                <?= e(
                                    date(
                                        'd-m-Y',
                                        strtotime(
                                            $profil['user_created_at']
                                        )
                                    )
                                ) ?>

                            </span>

                        </div>


                        <div class="info-row">

                            <span class="info-label">
                                Login terakhir
                            </span>

                            <span class="info-value">

                                <?php if (
                                    !empty($profil['last_login'])
                                ): ?>

                                    <?= e(
                                        date(
                                            'd-m-Y H:i',
                                            strtotime(
                                                $profil['last_login']
                                            )
                                        )
                                    ) ?>

                                <?php else: ?>

                                    Belum tersedia

                                <?php endif; ?>

                            </span>

                        </div>


                    </div>


                </div>


                <!-- =================================================
                 GRID
                 ================================================= -->

                <div class="profile-grid">


                    <!-- =================================================
                     KOLOM KIRI
                     ================================================= -->

                    <div>


                        <!-- DATA KK -->

                        <div class="profile-card">

                            <h3>
                                Data Kartu Keluarga
                            </h3>

                            <p class="description">
                                Data KK yang terhubung dengan
                                akun warga Anda.
                            </p>


                            <div class="info-list">


                                <div class="info-row">

                                    <span class="info-label">
                                        Nomor KK
                                    </span>

                                    <span class="info-value">
                                        <?= e(
                                            $no_kk ?: '-'
                                        ) ?>
                                    </span>

                                </div>


                                <div class="info-row">

                                    <span class="info-label">
                                        Alamat
                                    </span>

                                    <span class="info-value">
                                        <?= e(
                                            $alamat ?: '-'
                                        ) ?>
                                    </span>

                                </div>


                                <div class="info-row">

                                    <span class="info-label">
                                        Blok
                                    </span>

                                    <span class="info-value">
                                        <?= e(
                                            $blok ?: '-'
                                        ) ?>
                                    </span>

                                </div>


                            </div>

                        </div>


                        <!-- ANGGOTA KELUARGA -->

                        <div class="profile-card">

                            <h3>
                                Anggota Keluarga
                            </h3>

                            <p class="description">
                                Daftar warga yang berada
                                dalam KK yang sama.
                            </p>


                            <div class="member-list">


                                <?php if (
                                    empty($anggota_keluarga)
                                ): ?>

                                    <div class="security-note">
                                        Belum ada anggota keluarga.
                                    </div>

                                <?php else: ?>


                                    <?php foreach (
                                        $anggota_keluarga
                                        as $anggota
                                    ): ?>


                                        <div class="member-item">


                                            <div>

                                                <div class="member-name">

                                                    <?= e(
                                                        $anggota['nama']
                                                    ) ?>

                                                </div>


                                                <div class="member-status">

                                                    <?php if (
                                                        (int)$anggota['id'] ===
                                                        (int)$profil['warga_id']
                                                    ): ?>

                                                        Data Anda

                                                    <?php elseif (
                                                        !empty($anggota['user_id'])
                                                    ): ?>

                                                        Memiliki akun

                                                    <?php else: ?>

                                                        Belum memiliki akun

                                                    <?php endif; ?>

                                                </div>

                                            </div>


                                            <?php if (
                                                (int)$anggota['id'] ===
                                                (int)$profil['warga_id']
                                            ): ?>

                                                <span class="member-you">
                                                    Anda
                                                </span>

                                            <?php endif; ?>


                                        </div>


                                    <?php endforeach; ?>


                                <?php endif; ?>


                            </div>

                        </div>


                    </div>


                    <!-- =================================================
                     KOLOM KANAN
                     ================================================= -->

                    <div>


                        <!-- UBAH NAMA -->

                        <div class="profile-card">

                            <h3>
                                Ubah Nama
                            </h3>

                            <p class="description">
                                Anda dapat memperbarui nama
                                yang tersimpan pada data warga.
                            </p>


                            <form
                                method="POST"
                                action="profil.php">


                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= e($csrf_token) ?>">


                                <input
                                    type="hidden"
                                    name="action"
                                    value="ubah_nama">


                                <div class="form-group">

                                    <label
                                        for="nama">
                                        Nama
                                    </label>


                                    <input
                                        type="text"
                                        id="nama"
                                        name="nama"
                                        class="form-control"
                                        value="<?= e($nama) ?>"
                                        maxlength="100"
                                        required>

                                </div>


                                <div class="form-group">

                                    <label>
                                        Username
                                    </label>


                                    <input
                                        type="text"
                                        class="form-control"
                                        value="<?= e($username) ?>"
                                        disabled>

                                </div>


                                <button
                                    type="submit"
                                    class="btn-profile btn-primary-profile">

                                    Simpan Nama

                                </button>


                            </form>

                        </div>


                        <!-- GANTI PASSWORD -->

                        <div class="profile-card">

                            <h3>
                                Ganti Password
                            </h3>

                            <p class="description">
                                Gunakan minimal 8 karakter
                                untuk password baru.
                            </p>


                            <form
                                method="POST"
                                action="profil.php">


                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= e($csrf_token) ?>">


                                <input
                                    type="hidden"
                                    name="action"
                                    value="ubah_password">


                                <div class="form-group">

                                    <label
                                        for="password_lama">
                                        Password Lama
                                    </label>


                                    <input
                                        type="password"
                                        id="password_lama"
                                        name="password_lama"
                                        class="form-control"
                                        autocomplete="current-password"
                                        required>

                                </div>


                                <div class="form-group">

                                    <label
                                        for="password_baru">
                                        Password Baru
                                    </label>


                                    <input
                                        type="password"
                                        id="password_baru"
                                        name="password_baru"
                                        class="form-control"
                                        minlength="8"
                                        autocomplete="new-password"
                                        required>

                                </div>


                                <div class="form-group">

                                    <label
                                        for="password_konfirmasi">
                                        Konfirmasi Password Baru
                                    </label>


                                    <input
                                        type="password"
                                        id="password_konfirmasi"
                                        name="password_konfirmasi"
                                        class="form-control"
                                        minlength="8"
                                        autocomplete="new-password"
                                        required>

                                </div>


                                <button
                                    type="submit"
                                    class="btn-profile btn-primary-profile">

                                    Ubah Password

                                </button>


                            </form>

                        </div>


                        <!-- CATATAN -->

                        <div class="profile-card">

                            <div class="security-note">

                                <strong>
                                    🔒 Keamanan akun
                                </strong>

                                <br><br>

                                Username, nomor KK, hubungan
                                akun warga, role, dan status
                                akun tidak dapat diubah melalui
                                halaman ini.

                                <br><br>

                                Jika ada perubahan data KK,
                                silakan hubungi Admin atau
                                Super Admin.

                            </div>

                        </div>


                    </div>


                </div>


            </main>


        </div>


    </div>


    <!-- =================================================
     JAVASCRIPT SIDEBAR
     ================================================= -->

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

                    sidebar.classList.toggle('open');

                    overlay.classList.toggle('show');

                }
            );


            overlay.addEventListener(
                'click',
                function() {

                    sidebar.classList.remove('open');

                    overlay.classList.remove('show');

                }
            );

        }


        // =====================================================
        // VALIDASI PASSWORD DI BROWSER
        // =====================================================

        const passwordBaru =
            document.getElementById(
                'password_baru'
            );

        const passwordKonfirmasi =
            document.getElementById(
                'password_konfirmasi'
            );


        function cekPassword() {

            if (
                !passwordBaru ||
                !passwordKonfirmasi
            ) {

                return;

            }


            if (
                passwordKonfirmasi.value !==
                passwordBaru.value
            ) {

                passwordKonfirmasi.setCustomValidity(
                    'Konfirmasi password tidak sama.'
                );

            } else {

                passwordKonfirmasi.setCustomValidity(
                    ''
                );

            }

        }


        if (passwordBaru) {

            passwordBaru.addEventListener(
                'input',
                cekPassword
            );

        }


        if (passwordKonfirmasi) {

            passwordKonfirmasi.addEventListener(
                'input',
                cekPassword
            );

        }
    </script>


</body>

</html>