<?php
// PAGES/SUPER ADMIN/manajemen-pengguna.php
require_once __DIR__ . '/../../CONFIG/auth.php'; // menyediakan $pdo dan session
wajib_role('super_admin', 'admin');

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf'];
$self = (int)($_SESSION['user_id'] ?? 0);
$namaSaya = $_SESSION['username'] ?? 'Super Admin';

function flash(string $type, string $msg): void
{
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit;
}

function ambil_user(PDO $pdo, int $id): ?array
{
    $st = $pdo->prepare(
        'SELECT u.id, u.username, r.kode AS role, u.is_active
         FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?'
    );
    $st->execute([$id]);
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, $_POST['csrf'] ?? '')) {
        flash('error', 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.');
    }
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah_admin') {
        $username = trim($_POST['username'] ?? '');
        $pass     = $_POST['password'] ?? '';
        if (!preg_match('/^[A-Za-z0-9_]{4,20}$/', $username)) {
            flash('error', 'Username harus 4-20 karakter: huruf, angka, atau underscore.');
        }
        if (strlen($pass) < 8) {
            flash('error', 'Password minimal 8 karakter.');
        }
        if ($pass !== ($_POST['konfirmasi'] ?? '')) {
            flash('error', 'Konfirmasi password tidak sama.');
        }
        try {
            $pdo->prepare(
                "INSERT INTO users (username, password_hash, role_id, is_active)
                 VALUES (?, ?, (SELECT id FROM roles WHERE kode = 'admin'), 1)"
            )->execute([$username, password_hash($pass, PASSWORD_DEFAULT)]);
        } catch (PDOException $e) {
            flash('error', $e->getCode() === '23000' ? 'Username sudah dipakai.' : 'Gagal menyimpan akun. Coba lagi.');
        }
        flash('ok', "Akun admin \"$username\" berhasil dibuat.");
    }

    if ($aksi === 'toggle' || $aksi === 'reset') {
        $id = (int)($_POST['id'] ?? 0);
        $u  = ambil_user($pdo, $id);
        if (!$u) {
            flash('error', 'Akun tidak ditemukan.');
        }
        if ($u['role'] === 'super_admin') {
            flash('error', 'Akun Super Admin tidak bisa diubah dari halaman ini.');
        }
        if ($aksi === 'toggle') {
            if ($id === $self) {
                flash('error', 'Anda tidak bisa menonaktifkan akun sendiri.');
            }
            $baru = $u['is_active'] ? 0 : 1;
            $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?')->execute([$baru, $id]);
            flash('ok', 'Akun "' . $u['username'] . '" ' . ($baru ? 'diaktifkan.' : 'dinonaktifkan.'));
        }
        $pass = $_POST['password_baru'] ?? '';
        if (strlen($pass) < 8) {
            flash('error', 'Password baru minimal 8 karakter.');
        }
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($pass, PASSWORD_DEFAULT), $id]);
        flash('ok', 'Password akun "' . $u['username'] . '" berhasil direset.');
    }
    flash('error', 'Aksi tidak dikenali.');
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$users = $pdo->query(
    'SELECT u.id, u.username, r.kode AS role, u.is_active, u.last_login
     FROM users u JOIN roles r ON r.id = u.role_id
     ORDER BY u.role_id, u.username'
)->fetchAll(PDO::FETCH_ASSOC);

$hitung = ['super_admin' => 0, 'admin' => 0, 'warga' => 0];
foreach ($users as $u) {
    $hitung[$u['role']] = ($hitung[$u['role']] ?? 0) + 1;
}
$labelRole = ['super_admin' => 'Super Admin', 'admin' => 'Admin', 'warga' => 'Warga'];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pengguna — SIWARGA</title>
    <link rel="stylesheet" href="../../ASSETS/dashboard.css">
    <link rel="stylesheet" href="../../ASSETS/manajemen-pengguna.css">
</head>

<body>
    <div class="layout">
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-brand">
                <span class="brand-icon">🏘️</span>
                <span class="brand-text">SIWARGA</span>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-item"><span>📊</span> Dashboard</a>
                <a href="data-warga.php" class="nav-item"><span>👪</span> Data Warga</a>
                <a href="#" class="nav-item"><span>💰</span> Iuran Warga</a>
                <a href="#" class="nav-item"><span>🩺</span> Cek Kesehatan</a>
                <a href="#" class="nav-item"><span>🗑️</span> Pembuangan Sampah</a>
                <a href="#" class="nav-item"><span>📮</span> Pengaduan</a>
                <a href="#" class="nav-item"><span>📢</span> Pengumuman</a>
                <a href="manajemen-pengguna.php" class="nav-item active"><span>⚙️</span> Manajemen Pengguna</a>
            </nav>
            <div class="sidebar-footer">
                <a href="../logout.php" class="nav-item logout"><span>🚪</span> Logout</a>
            </div>
        </aside>
        <div class="overlay" id="overlay"></div>

        <div class="main">
            <header class="topbar">
                <button class="menu-toggle" id="menuToggle" aria-label="Buka menu">☰</button>
                <div class="topbar-title">
                    <h1>Manajemen Pengguna</h1>
                    <p>Kelola akun admin dan warga</p>
                </div>
                <div class="topbar-user">
                    <span class="user-role">Admin</span>
                    <div class="avatar"><?= htmlspecialchars(strtoupper(substr($namaSaya, 0, 1))) ?></div>
                    <span class="user-name"><?= htmlspecialchars($namaSaya) ?></span>
                </div>
            </header>

            <main class="content">
                <?php if ($flash): ?>
                    <div class="alert <?= $flash['type'] === 'ok' ? 'alert-success' : '' ?>" role="status"><?= htmlspecialchars($flash['msg']) ?></div>
                <?php endif; ?>

                <div class="stats-grid stats-grid-3">
                    <div class="stat-card">
                        <div class="stat-icon icon-purple">👤</div>
                        <div>
                            <div class="stat-label">Total akun</div>
                            <div class="stat-value"><?= count($users) ?></div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon icon-blue">🛡️</div>
                        <div>
                            <div class="stat-label">Admin</div>
                            <div class="stat-value"><?= $hitung['admin'] ?></div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon icon-green">🏠</div>
                        <div>
                            <div class="stat-label">Warga</div>
                            <div class="stat-value"><?= $hitung['warga'] ?></div>
                        </div>
                    </div>
                </div>

                <div class="panel">
                    <div class="toolbar">
                        <div class="search-box">🔍 <input type="text" id="cari" placeholder="Cari username..."></div>
                        <select class="select-filter" id="filterRole">
                            <option value="">Semua role</option>
                            <?php foreach ($labelRole as $k => $v): ?>
                                <option value="<?= $k ?>"><?= $v ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="button" class="btn-primary btn-tambah" id="btnTambah">+ Tambah Admin</button>
                    </div>

                    <div class="table-wrap">
                        <table class="data-table" id="tabel">
                            <thead>
                                <tr>
                                    <th>Pengguna</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Login terakhir</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $u): ?>
                                    <tr data-role="<?= htmlspecialchars($u['role']) ?>" data-nama="<?= htmlspecialchars(strtolower($u['username'])) ?>">
                                        <td>
                                            <div class="warga-cell">
                                                <div class="warga-avatar"><?= htmlspecialchars(strtoupper(substr($u['username'], 0, 2))) ?></div>
                                                <div>
                                                    <div class="warga-nama"><?= htmlspecialchars($u['username']) ?><?= (int)$u['id'] === $self ? ' (Anda)' : '' ?></div>
                                                    <div class="warga-id">ID <?= (int)$u['id'] ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td><span class="badge badge-role"><?= $labelRole[$u['role']] ?? htmlspecialchars($u['role']) ?></span></td>
                                        <td><span class="badge <?= $u['is_active'] ? 'badge-done' : 'badge-new' ?>"><?= $u['is_active'] ? 'Aktif' : 'Nonaktif' ?></span></td>
                                        <td><?= $u['last_login'] ? htmlspecialchars($u['last_login']) : 'Belum pernah' ?></td>
                                        <td>
                                            <?php if ($u['role'] === 'super_admin'): ?>
                                                -
                                            <?php else: ?>
                                                <div class="action-btns">
                                                    <form method="POST" class="form-inline" onsubmit="return confirm('Ubah status akun ini?')">
                                                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                                                        <input type="hidden" name="aksi" value="toggle">
                                                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                                        <button type="submit" class="btn-sm <?= $u['is_active'] ? 'btn-danger' : 'btn-ok' ?>"><?= $u['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                                                    </form>
                                                    <button type="button" class="btn-sm btn-secondary btn-reset" data-id="<?= (int)$u['id'] ?>" data-nama="<?= htmlspecialchars($u['username']) ?>">Reset password</button>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr id="kosong" hidden>
                                    <td colspan="5" class="empty-state">Tidak ada akun yang cocok.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Modal tambah admin -->
    <div class="modal-overlay" id="modalTambah">
        <div class="modal-card">
            <div class="modal-header">
                <h3>Tambah Admin</h3>
                <button type="button" class="modal-close" data-tutup aria-label="Tutup">✕</button>
            </div>
            <form method="POST" autocomplete="off">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                <input type="hidden" name="aksi" value="tambah_admin">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required minlength="4" maxlength="20">
                    <div class="hint">4-20 karakter: huruf, angka, atau underscore.</div>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required minlength="8">
                </div>
                <div class="form-group">
                    <label for="konfirmasi">Ulangi password</label>
                    <input type="password" id="konfirmasi" name="konfirmasi" required minlength="8">
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn-secondary" data-tutup>Batal</button>
                    <button type="submit" class="btn-primary">Buat akun</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal reset password -->
    <div class="modal-overlay" id="modalReset">
        <div class="modal-card">
            <div class="modal-header">
                <h3>Reset Password</h3>
                <button type="button" class="modal-close" data-tutup aria-label="Tutup">✕</button>
            </div>
            <form method="POST" autocomplete="off">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                <input type="hidden" name="aksi" value="reset">
                <input type="hidden" name="id" id="resetId">
                <p class="modal-akun">Akun: <strong id="resetNama"></strong></p>
                <div class="form-group">
                    <label for="password_baru">Password baru</label>
                    <input type="password" id="password_baru" name="password_baru" required minlength="8">
                    <div class="hint">Minimal 8 karakter.</div>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn-secondary" data-tutup>Batal</button>
                    <button type="submit" class="btn-primary">Simpan password</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const $ = (s) => document.querySelector(s);
        const sidebar = $('#sidebar'),
            overlay = $('#overlay');
        $('#menuToggle').onclick = () => {
            sidebar.classList.toggle('open');
            overlay.classList.toggle('show');
        };
        overlay.onclick = () => {
            sidebar.classList.remove('open');
            overlay.classList.remove('show');
        };

        const buka = (m) => m.classList.add('show');
        const tutup = () => document.querySelectorAll('.modal-overlay').forEach(m => m.classList.remove('show'));
        document.querySelectorAll('[data-tutup]').forEach(b => b.onclick = tutup);
        document.querySelectorAll('.modal-overlay').forEach(m => m.onclick = (e) => {
            if (e.target === m) tutup();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') tutup();
        });

        $('#btnTambah').onclick = () => {
            buka($('#modalTambah'));
            $('#username').focus();
        };
        document.querySelectorAll('.btn-reset').forEach(b => b.onclick = () => {
            $('#resetId').value = b.dataset.id;
            $('#resetNama').textContent = b.dataset.nama;
            $('#password_baru').value = '';
            buka($('#modalReset'));
            $('#password_baru').focus();
        });

        function saring() {
            const q = $('#cari').value.trim().toLowerCase(),
                r = $('#filterRole').value;
            let n = 0;
            document.querySelectorAll('#tabel tbody tr[data-role]').forEach(tr => {
                const ok = tr.dataset.nama.includes(q) && (r === '' || tr.dataset.role === r);
                tr.hidden = !ok;
                if (ok) n++;
            });
            $('#kosong').hidden = n > 0;
        }
        $('#cari').oninput = saring;
        $('#filterRole').onchange = saring;
    </script>
</body>

</html>