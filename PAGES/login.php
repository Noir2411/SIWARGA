<?php
// =========================================================
// LOGIN - SIWARGA
// =========================================================

require_once __DIR__ . '/../CONFIG/auth.php';

// =========================================================
// SUDAH LOGIN
// =========================================================
if (!empty($_SESSION['logged_in']) && isset(DASHBOARD_PATH[$_SESSION['role'] ?? ''])) {
    redirect(DASHBOARD_PATH[$_SESSION['role']]);
}

// =========================================================
// VARIABEL
// =========================================================
$error = '';
$username = '';

// =========================================================
// PROSES LOGIN
// =========================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $pdo->prepare("
            SELECT
                u.id,
                u.username,
                u.password_hash,
                u.is_active,
                r.kode AS role
            FROM users u
            JOIN roles r ON r.id = u.role_id
            WHERE u.username = ?
            LIMIT 1
        ");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        // password_verify tetap dijalankan meskipun username tidak ditemukan
        // untuk membantu mencegah perbedaan waktu respons berdasarkan username
        $hash = $user['password_hash'] ?? password_hash('dummy', PASSWORD_DEFAULT);

        if (!$user || !password_verify($password, $hash)) {
            $error = 'Username atau password salah.';
        } elseif (!$user['is_active']) {
            $error = 'Akun Anda dinonaktifkan. Silakan hubungi pengurus RT.';
        } else {
            // Cegah session fixation
            session_regenerate_id(true);

            $_SESSION['logged_in'] = true;
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            $pdo->prepare("
                UPDATE users
                SET last_login = NOW()
                WHERE id = ?
            ")->execute([$user['id']]);

            redirect(DASHBOARD_PATH[$user['role']] ?? LOGIN_PATH);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — SIWARGA</title>
    <link rel="stylesheet" href="../ASSETS/Login.css">
</head>

<body>

    <div class="login-card">

        <!-- HEADER -->
        <div class="login-header">
            <div class="icon">🔒</div>
            <h1>SIWARGA</h1>
            <p>Sistem Informasi Dan Administrasi Warga</p>
        </div>

        <!-- ALERT -->
        <?php if ($error): ?>
            <div class="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <!-- FORM LOGIN -->
        <form method="POST" action="">

            <!-- USERNAME -->
            <div class="form-group">
                <label for="username">Username</label>

                <div class="input-wrap">
                    <span class="input-icon">👤</span>

                    <input
                        type="text"
                        id="username"
                        name="username"
                        placeholder="Masukkan username"
                        value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>"
                        required
                        autofocus>
                </div>
            </div>

            <!-- PASSWORD -->
            <div class="form-group">
                <label for="password">Password</label>

                <div class="input-wrap password-wrap">
                    <span class="input-icon">🔑</span>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Masukkan password"
                        required>

                    <button
                        type="button"
                        class="toggle-password"
                        id="togglePassword"
                        aria-label="Tampilkan password"
                        title="Tampilkan password">👁️</button>
                </div>
            </div>

            <!-- OPTIONS -->
            <div class="options-row">
                <label>
                    <input type="checkbox" name="remember">
                    Ingat saya
                </label>

                <a href="#">Lupa password?</a>
            </div>

            <!-- LOGIN BUTTON -->
            <button type="submit" class="btn-login">
                Masuk
            </button>

        </form>

        <!-- DIVIDER -->
        <div class="divider">ATAU</div>

        <!-- REGISTER -->
        <p class="signup-text">
            Belum punya akun?
            <a href="register.php">Daftar sekarang</a>
        </p>

    </div>

    <!-- PASSWORD TOGGLE -->
    <script>
        const passwordInput = document.getElementById('password');
        const togglePassword = document.getElementById('togglePassword');

        if (passwordInput && togglePassword) {
            togglePassword.addEventListener('click', function() {
                const isPassword = passwordInput.type === 'password';

                passwordInput.type = isPassword ? 'text' : 'password';
                this.textContent = isPassword ? '🙈' : '👁️';
                this.setAttribute(
                    'aria-label',
                    isPassword ? 'Sembunyikan password' : 'Tampilkan password'
                );
                this.setAttribute(
                    'title',
                    isPassword ? 'Sembunyikan password' : 'Tampilkan password'
                );

                passwordInput.focus();
            });
        }
    </script>

</body>

</html>