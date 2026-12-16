<?php

require_once __DIR__ . '/../../CONFIG/auth.php';

/*
=====================================================
AKSES HALAMAN
=====================================================
Data Warga hanya boleh diakses oleh:
- Super Admin
- Admin

Warga tidak diperbolehkan mengakses halaman ini.
=====================================================
*/

$role_user = $_SESSION['role'] ?? '';

if (!in_array($role_user, ['super_admin', 'admin'], true)) {
    header('Location: ../login.php');
    exit;
}

$nama_user = $_SESSION['username'] ?? 'User';


/*
=====================================================
CSRF TOKEN
=====================================================
*/

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];


/*
=====================================================
DATA KK & ANGGOTA
=====================================================

kartu_keluarga = 1 baris per KK
warga          = 1 baris per anggota

akun = true jika warga.user_id sudah terisi
(warga sudah memiliki akun)
=====================================================
*/

function muatKk(PDO $pdo): array
{
    $kk = [];

    foreach (
        $pdo->query(
            'SELECT id, no_kk, alamat, blok
             FROM kartu_keluarga
             ORDER BY id'
        ) as $r
    ) {

        $id = (int)$r['id'];

        $kk[$id] = [
            'id'      => $id,
            'no_kk'   => $r['no_kk'],
            'alamat'  => $r['alamat'],
            'blok'    => (string)$r['blok'],
            'anggota' => []
        ];
    }

    foreach (
        $pdo->query(
            'SELECT id, kk_id, nama, user_id
             FROM warga
             ORDER BY id'
        ) as $w
    ) {

        if (isset($kk[(int)$w['kk_id']])) {

            $kk[(int)$w['kk_id']]['anggota'][] = [
                'wid'  => (int)$w['id'],
                'nama' => $w['nama'],
                'akun' => $w['user_id'] !== null,
            ];
        }
    }

    return array_values($kk);
}


/*
=====================================================
MEMBACA ANGGOTA DARI FORM
=====================================================

Status akun diambil dari database lama
berdasarkan nomor urut asli.

Tidak mengambil status akun dari form
agar tidak bisa dipalsukan.
=====================================================
*/

function bacaAnggota(array $post, array $lama): array
{
    $hasil = [];

    foreach ((array)($post['anggota'] ?? []) as $i => $nama) {

        $nama = trim((string)$nama);

        if ($nama === '') {
            continue;
        }

        $idx = (string)($post['idx'][$i] ?? '');

        $hasil[] = [
            'nama' => $nama,
            'idx'  => $idx,
            'akun' => $idx !== '' && !empty($lama[(int)$idx]['akun']),
        ];
    }

    return $hasil;
}


/*
=====================================================
DATA KK UNTUK TOMBOL EDIT
=====================================================

Dibaca oleh JavaScript.
=====================================================
*/

function payloadKk(array $k): string
{
    $k['aksi'] = 'edit';

    $k['anggota'] = array_map(
        fn($a, $i) => [
            'nama' => $a['nama'],
            'idx'  => (string)$i,
            'akun' => $a['akun']
        ],
        $k['anggota'],
        array_keys($k['anggota'])
    );

    return htmlspecialchars(
        json_encode($k),
        ENT_QUOTES,
        'UTF-8'
    );
}


$error = '';
$old   = null;


/*
=====================================================
PROSES CRUD
=====================================================
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /*
    =================================================
    VALIDASI CSRF
    =================================================
    */

    $token_post = $_POST['csrf_token'] ?? '';

    if (
        empty($token_post) ||
        empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $token_post)
    ) {

        $_SESSION['flash'] = [
            'tipe'  => 'err',
            'pesan' => 'Permintaan tidak valid atau sesi keamanan telah berubah.'
        ];

        header('Location: data-warga.php');
        exit;
    }


    $aksi = $_POST['aksi'] ?? '';
    $id   = (int)($_POST['id'] ?? 0);


    /*
    =================================================
    HAPUS KK BESERTA ANGGOTA
    =================================================
    */

    if ($aksi === 'hapus') {

        $st = $pdo->prepare(
            'SELECT COUNT(*)
             FROM warga
             WHERE kk_id = ?
             AND user_id IS NOT NULL'
        );

        $st->execute([$id]);

        if ($st->fetchColumn() > 0) {

            $_SESSION['flash'] = [
                'tipe'  => 'err',
                'pesan' => 'KK tidak dapat dihapus karena ada anggota yang sudah punya akun.'
            ];
        } else {

            $pdo
                ->prepare('DELETE FROM kartu_keluarga WHERE id = ?')
                ->execute([$id]);

            $_SESSION['flash'] = [
                'tipe'  => 'ok',
                'pesan' => 'Data KK berhasil dihapus.'
            ];
        }

        header('Location: data-warga.php');
        exit;
    }


    /*
    =================================================
    TAMBAH / EDIT
    =================================================
    */

    if ($aksi === 'tambah' || $aksi === 'edit') {

        $no_kk  = trim($_POST['no_kk'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');
        $blok   = strtoupper(trim($_POST['blok'] ?? ''));


        /*
        ---------------------------------------------
        AMBIL DATA LAMA SAAT EDIT
        ---------------------------------------------
        */

        $lama      = [];
        $ditemukan = false;

        if ($aksi === 'edit') {

            foreach (muatKk($pdo) as $k) {

                if ($k['id'] === $id) {

                    $lama      = $k['anggota'];
                    $ditemukan = true;

                    break;
                }
            }
        }


        /*
        ---------------------------------------------
        BACA ANGGOTA
        ---------------------------------------------
        */

        $anggota = bacaAnggota($_POST, $lama);

        $akun_lama = count(
            array_filter(
                $lama,
                fn($x) => $x['akun']
            )
        );

        $akun_baru = count(
            array_filter(
                $anggota,
                fn($x) => $x['akun']
            )
        );


        /*
        ---------------------------------------------
        CEK NOMOR KK DUPLIKAT
        ---------------------------------------------
        */

        $st = $pdo->prepare(
            'SELECT COUNT(*)
             FROM kartu_keluarga
             WHERE no_kk = ?
             AND id <> ?'
        );

        $st->execute([
            $no_kk,
            $id
        ]);

        $kembar = $st->fetchColumn() > 0;


        /*
        ---------------------------------------------
        VALIDASI
        ---------------------------------------------
        */

        if ($aksi === 'edit' && !$ditemukan) {

            $error = 'Data KK tidak ditemukan.';
        } elseif (
            $no_kk === '' ||
            $alamat === '' ||
            $blok === ''
        ) {

            $error = 'Nomor KK, alamat, dan blok wajib diisi.';
        } elseif (!preg_match('/^\d{16}$/', $no_kk)) {

            $error = 'Nomor KK harus 16 digit angka.';
        } elseif ($kembar) {

            $error = 'Nomor KK sudah terdaftar.';
        } elseif (!$anggota) {

            $error = 'Minimal harus ada 1 anggota keluarga.';
        } elseif ($akun_baru < $akun_lama) {

            $error = 'Anggota yang sudah punya akun tidak dapat dihapus.';
        } else {

            try {

                $pdo->beginTransaction();


                /*
                -------------------------------------
                UPDATE / INSERT KK
                -------------------------------------
                */

                if ($aksi === 'edit') {

                    $pdo
                        ->prepare(
                            'UPDATE kartu_keluarga
                             SET no_kk = ?, alamat = ?, blok = ?
                             WHERE id = ?'
                        )
                        ->execute([
                            $no_kk,
                            $alamat,
                            $blok,
                            $id
                        ]);
                } else {

                    $pdo
                        ->prepare(
                            'INSERT INTO kartu_keluarga
                             (no_kk, alamat, blok)
                             VALUES (?, ?, ?)'
                        )
                        ->execute([
                            $no_kk,
                            $alamat,
                            $blok
                        ]);

                    $id = (int)$pdo->lastInsertId();
                }


                /*
                -------------------------------------
                ANGGOTA
                -------------------------------------
                */

                $dipakai = [];


                $upd = $pdo->prepare(
                    'UPDATE warga
                     SET nama = ?
                     WHERE id = ?
                     AND kk_id = ?'
                );


                $ins = $pdo->prepare(
                    'INSERT INTO warga
                     (kk_id, nama)
                     VALUES (?, ?)'
                );


                foreach ($anggota as $x) {

                    if (
                        $x['idx'] !== '' &&
                        isset($lama[(int)$x['idx']])
                    ) {

                        $wid = $lama[(int)$x['idx']]['wid'];

                        $upd->execute([
                            $x['nama'],
                            $wid,
                            $id
                        ]);

                        $dipakai[] = $wid;
                    } else {

                        $ins->execute([
                            $id,
                            $x['nama']
                        ]);
                    }
                }


                /*
                -------------------------------------
                HAPUS ANGGOTA YANG TIDAK DIPAKAI
                -------------------------------------

                Hanya warga yang belum mempunyai akun
                yang boleh dihapus.
                -------------------------------------
                */

                $del = $pdo->prepare(
                    'DELETE FROM warga
                     WHERE id = ?
                     AND kk_id = ?
                     AND user_id IS NULL'
                );


                foreach ($lama as $l) {

                    if (
                        !in_array(
                            $l['wid'],
                            $dipakai,
                            true
                        )
                    ) {

                        $del->execute([
                            $l['wid'],
                            $id
                        ]);
                    }
                }


                $pdo->commit();


                $_SESSION['flash'] = [
                    'tipe'  => 'ok',
                    'pesan' => 'Data KK berhasil disimpan.'
                ];


                header('Location: data-warga.php');
                exit;
            } catch (PDOException $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log(
                    'Simpan KK gagal: ' .
                        $e->getMessage()
                );


                $error =
                    $e->getCode() === '23000'
                    ? 'Nomor KK sudah terdaftar.'
                    : 'Gagal menyimpan data. Silakan coba lagi.';
            }
        }


        /*
        ---------------------------------------------
        JIKA VALIDASI GAGAL
        ---------------------------------------------
        */

        $old = [
            'aksi'    => $aksi,
            'id'      => $id,
            'no_kk'   => $no_kk,
            'alamat'  => $alamat,
            'blok'    => $blok,
            'anggota' => $anggota
        ];
    }
}


/*
=====================================================
FLASH MESSAGE
=====================================================
*/

$flash = $_SESSION['flash'] ?? null;

unset($_SESSION['flash']);


/*
=====================================================
LOAD DATA
=====================================================
*/

$daftar_kk = muatKk($pdo);

$total_kk = count($daftar_kk);

$total_jiwa = array_sum(
    array_map(
        fn($k) => count($k['anggota']),
        $daftar_kk
    )
);

$total_blok = count(
    array_unique(
        array_column(
            $daftar_kk,
            'blok'
        )
    )
);


/*
=====================================================
INISIAL NAMA
=====================================================
*/

function inisial($nama)
{
    $kata = explode(
        ' ',
        trim($nama)
    );

    $huruf = strtoupper(
        substr(
            $kata[0],
            0,
            1
        )
    );

    if (count($kata) > 1) {

        $huruf .= strtoupper(
            substr(
                end($kata),
                0,
                1
            )
        );
    }

    return $huruf;
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>Data Warga — SIWARGA</title>

    <link
        rel="stylesheet"
        href="../../ASSETS/dashboard.css">

    <style>
        .anggota-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
            max-height: 220px;
            overflow-y: auto;
            margin-bottom: 10px;
        }

        .anggota-row {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .anggota-row input[type=text] {
            flex: 1;
        }

        .anggota-row .icon-btn:disabled {
            opacity: .4;
            cursor: not-allowed;
        }

        .form-hint {
            font-size: 12px;
            opacity: .7;
            margin: 0 0 8px;
        }
    </style>

</head>


<body>

    <div class="layout">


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

                <a
                    href="dashboard.php"
                    class="nav-item">
                    <span>📊</span>
                    Dashboard
                </a>


                <a
                    href="data-warga.php"
                    class="nav-item active">
                    <span>👪</span>
                    Data Warga
                </a>


                <a
                    href="iuran.php"
                    class="nav-item">
                    <span>💰</span>
                    Iuran Warga
                </a>


                <a
                    href="#"
                    class="nav-item">
                    <span>🩺</span>
                    Cek Kesehatan
                </a>


                <a
                    href="#"
                    class="nav-item">
                    <span>🗑️</span>
                    Pembuangan Sampah
                </a>


                <a
                    href="#"
                    class="nav-item">
                    <span>📮</span>
                    Pengaduan
                </a>


                <a
                    href="#"
                    class="nav-item">
                    <span>📢</span>
                    Pengumuman
                </a>


                <a
                    href="manajemen-pengguna.php"
                    class="nav-item">
                    <span>⚙️</span>
                    Manajemen Pengguna
                </a>

            </nav>


            <div class="sidebar-footer">

                <a
                    href="../logout.php"
                    class="nav-item logout">
                    <span>🚪</span>
                    Logout
                </a>

            </div>

        </aside>


        <div
            class="overlay"
            id="overlay"></div>


        <!-- =========================================
         MAIN CONTENT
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
                        Data Warga
                    </h1>

                    <p>
                        Kelola data dasar warga RT
                    </p>

                </div>


                <div class="topbar-user">


                    <!-- ROLE DINAMIS -->

                    <span class="user-role">

                        <?=
                        $role_user === 'super_admin'
                            ? 'Super Admin'
                            : 'Admin'
                        ?>

                    </span>


                    <div class="avatar">

                        <?= strtoupper(
                            substr(
                                $nama_user,
                                0,
                                1
                            )
                        ) ?>

                    </div>


                    <span class="user-name">

                        <?= htmlspecialchars(
                            $nama_user,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                    </span>

                </div>

            </header>


            <!-- =====================================
             CONTENT
             ===================================== -->

            <main class="content">


                <?php if ($flash): ?>

                    <div
                        class="alert"
                        style="<?= $flash['tipe'] === 'ok'
                                    ? 'background:#e6f7ec;color:#1e7e34;border-color:#b7e4c7;'
                                    : ''
                                ?>">

                        <?= htmlspecialchars(
                            $flash['pesan'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                    </div>

                <?php endif; ?>


                <!-- =================================
                 RINGKASAN
                 ================================= -->

                <section class="stats-grid stats-grid-3">


                    <div class="stat-card">

                        <div class="stat-icon icon-purple">
                            👪
                        </div>

                        <div class="stat-info">

                            <p class="stat-label">
                                Total KK
                            </p>

                            <h2 class="stat-value">
                                <?= $total_kk ?> KK
                            </h2>

                        </div>

                    </div>


                    <div class="stat-card">

                        <div class="stat-icon icon-green">
                            🧍
                        </div>

                        <div class="stat-info">

                            <p class="stat-label">
                                Total Jiwa
                            </p>

                            <h2 class="stat-value">
                                <?= $total_jiwa ?> jiwa
                            </h2>

                        </div>

                    </div>


                    <div class="stat-card">

                        <div class="stat-icon icon-blue">
                            🗺️
                        </div>

                        <div class="stat-info">

                            <p class="stat-label">
                                Jumlah Blok
                            </p>

                            <h2 class="stat-value">
                                <?= $total_blok ?> blok
                            </h2>

                        </div>

                    </div>


                </section>


                <!-- =================================
                 PANEL TABEL WARGA
                 ================================= -->

                <section class="panel">


                    <div class="panel-header">

                        <h3>
                            Daftar Warga
                        </h3>

                    </div>


                    <div class="toolbar">


                        <div class="search-box">

                            <span>
                                🔍
                            </span>

                            <input
                                type="text"
                                id="searchWarga"
                                placeholder="Cari nama, no. KK, atau alamat...">

                        </div>


                        <select
                            class="select-filter"
                            id="filterBlok">

                            <option value="">
                                Semua Blok
                            </option>


                            <?php foreach (
                                array_unique(
                                    array_column(
                                        $daftar_kk,
                                        'blok'
                                    )
                                ) as $b
                            ): ?>

                                <option
                                    value="<?= htmlspecialchars(
                                                $b,
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>">

                                    Blok
                                    <?= htmlspecialchars(
                                        $b,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>


                        <button
                            type="button"
                            class="btn-primary"
                            id="btnTambah">
                            + Tambah Warga
                        </button>


                    </div>


                    <!-- TABEL -->

                    <div class="table-wrap">

                        <table
                            class="data-table"
                            id="tabelWarga">

                            <thead>

                                <tr>

                                    <th>
                                        Kepala Keluarga
                                    </th>

                                    <th>
                                        No. KK
                                    </th>

                                    <th>
                                        Alamat
                                    </th>

                                    <th>
                                        Blok
                                    </th>

                                    <th>
                                        Anggota
                                    </th>

                                    <th>
                                        Akun
                                    </th>

                                    <th>
                                        Aksi
                                    </th>

                                </tr>

                            </thead>


                            <tbody>


                                <?php foreach (
                                    $daftar_kk as $k
                                ):

                                    $namaAnggota =
                                        array_column(
                                            $k['anggota'],
                                            'nama'
                                        );

                                    $kepala =
                                        $namaAnggota[0]
                                        ?? '(belum ada anggota)';

                                    $lainnya =
                                        array_slice(
                                            $namaAnggota,
                                            1
                                        );

                                    $punyaAkun =
                                        count(
                                            array_filter(
                                                $k['anggota'],
                                                fn($x) =>
                                                $x['akun']
                                            )
                                        );

                                    $jumlah =
                                        count(
                                            $k['anggota']
                                        );

                                ?>


                                    <tr
                                        data-blok="<?= htmlspecialchars(
                                                        $k['blok'],
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ) ?>"

                                        data-search="<?= htmlspecialchars(
                                                            strtolower(
                                                                $k['no_kk']
                                                                    . ' '
                                                                    . $k['alamat']
                                                                    . ' '
                                                                    . implode(
                                                                        ' ',
                                                                        $namaAnggota
                                                                    )
                                                            ),
                                                            ENT_QUOTES,
                                                            'UTF-8'
                                                        ) ?>">


                                        <!-- KEPALA KELUARGA -->

                                        <td>

                                            <div class="warga-cell">

                                                <div class="warga-avatar">

                                                    <?= inisial(
                                                        $kepala
                                                    ) ?>

                                                </div>


                                                <div>

                                                    <p class="warga-nama">

                                                        <?= htmlspecialchars(
                                                            $kepala,
                                                            ENT_QUOTES,
                                                            'UTF-8'
                                                        ) ?>

                                                    </p>


                                                    <p class="warga-id">

                                                        KK-<?= str_pad(
                                                                $k['id'],
                                                                3,
                                                                '0',
                                                                STR_PAD_LEFT
                                                            ) ?>

                                                    </p>

                                                </div>

                                            </div>

                                        </td>


                                        <!-- NO KK -->

                                        <td>

                                            <?= htmlspecialchars(
                                                $k['no_kk'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>

                                        </td>


                                        <!-- ALAMAT -->

                                        <td>

                                            <?= htmlspecialchars(
                                                $k['alamat'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>

                                        </td>


                                        <!-- BLOK -->

                                        <td>

                                            Blok
                                            <?= htmlspecialchars(
                                                $k['blok'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>

                                        </td>


                                        <!-- ANGGOTA -->

                                        <td>

                                            <?= $jumlah ?>
                                            orang


                                            <?php if ($lainnya): ?>

                                                <p class="warga-id">

                                                    <?= htmlspecialchars(
                                                        implode(
                                                            ', ',
                                                            $lainnya
                                                        ),
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ) ?>

                                                </p>

                                            <?php endif; ?>

                                        </td>


                                        <!-- AKUN -->

                                        <td>

                                            <span
                                                class="badge <?= $punyaAkun === $jumlah
                                                                    ? 'badge-done'
                                                                    : 'badge-process'
                                                                ?>">

                                                <?= $punyaAkun ?>
                                                /
                                                <?= $jumlah ?>
                                                akun

                                            </span>

                                        </td>


                                        <!-- AKSI -->

                                        <td>

                                            <div class="action-btns">


                                                <button
                                                    type="button"
                                                    class="icon-btn icon-edit btn-edit-warga"
                                                    title="Edit"

                                                    data-kk="<?= payloadKk(
                                                                    $k
                                                                ) ?>">
                                                    ✏️
                                                </button>


                                                <button
                                                    type="button"
                                                    class="icon-btn icon-delete btn-hapus-warga"
                                                    title="Hapus"

                                                    data-id="<?= htmlspecialchars(
                                                                    $k['id'],
                                                                    ENT_QUOTES,
                                                                    'UTF-8'
                                                                ) ?>"

                                                    data-nama="<?= htmlspecialchars(
                                                                    $kepala,
                                                                    ENT_QUOTES,
                                                                    'UTF-8'
                                                                ) ?>"

                                                    data-jumlah="<?= $jumlah ?>">
                                                    🗑️
                                                </button>


                                            </div>

                                        </td>


                                    </tr>


                                <?php endforeach; ?>


                            </tbody>

                        </table>


                        <p
                            class="empty-state"
                            id="emptyState"
                            style="display:none;">
                            Tidak ada warga yang cocok dengan pencarian.
                        </p>


                    </div>

                </section>

            </main>

        </div>

    </div>



    <!-- =========================================
     MODAL TAMBAH / EDIT
     ========================================= -->

    <div
        class="modal-overlay"
        id="modalOverlay">

        <div class="modal-card">


            <div class="modal-header">

                <h3 id="modalTitle">
                    Tambah Warga
                </h3>


                <button
                    type="button"
                    class="modal-close"
                    id="modalClose">
                    ✕
                </button>

            </div>


            <?php if ($error): ?>

                <div class="alert">

                    <?= htmlspecialchars(
                        $error,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </div>

            <?php endif; ?>


            <form
                method="POST"
                action=""
                id="formWarga">


                <!-- CSRF -->

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(
                                $csrf_token,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>">


                <input
                    type="hidden"
                    name="aksi"
                    id="fAksi"
                    value="tambah">


                <input
                    type="hidden"
                    name="id"
                    id="fId"
                    value="">


                <!-- NOMOR KK + BLOK -->

                <div class="form-row">


                    <div class="form-group">

                        <label for="fNoKk">
                            Nomor KK
                        </label>

                        <input
                            type="text"
                            id="fNoKk"
                            name="no_kk"
                            placeholder="16 digit nomor KK"
                            inputmode="numeric"
                            maxlength="16"
                            pattern="\d{16}"
                            required>

                    </div>


                    <div class="form-group">

                        <label for="fBlok">
                            Blok
                        </label>

                        <input
                            type="text"
                            id="fBlok"
                            name="blok"
                            placeholder="A"
                            maxlength="3"
                            required>

                    </div>


                </div>


                <!-- ALAMAT -->

                <div class="form-group">

                    <label for="fAlamat">
                        Alamat
                    </label>

                    <input
                        type="text"
                        id="fAlamat"
                        name="alamat"
                        placeholder="Contoh: Jl. Mawar No. 1"
                        required>

                </div>


                <!-- ANGGOTA -->

                <div class="form-group">

                    <label>
                        Anggota Keluarga
                    </label>


                    <p class="form-hint">

                        Urutan pertama dianggap kepala keluarga.
                        Anggota yang sudah punya akun tidak dapat dihapus.

                    </p>


                    <div
                        class="anggota-list"
                        id="anggotaList"></div>


                    <button
                        type="button"
                        class="btn-secondary"
                        id="btnTambahAnggota">
                        + Tambah Anggota
                    </button>

                </div>


                <!-- ACTION -->

                <div class="modal-actions">


                    <button
                        type="button"
                        class="btn-secondary"
                        id="btnBatal">
                        Batal
                    </button>


                    <button
                        type="submit"
                        class="btn-primary">
                        Simpan
                    </button>


                </div>


            </form>

        </div>

    </div>



    <!-- =========================================
     FORM TERSEMBUNYI UNTUK HAPUS
     ========================================= -->

    <form
        method="POST"
        action=""
        id="formHapus"
        style="display:none;">


        <!-- CSRF -->

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars(
                        $csrf_token,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>">


        <input
            type="hidden"
            name="aksi"
            value="hapus">


        <input
            type="hidden"
            name="id"
            id="hapusId"
            value="">

    </form>



    <script>
        /*
=====================================================
SIDEBAR MOBILE
=====================================================
*/

        const menuToggle =
            document.getElementById('menuToggle');

        const sidebar =
            document.getElementById('sidebar');

        const overlay =
            document.getElementById('overlay');


        menuToggle.addEventListener(
            'click',
            () => {

                sidebar.classList.toggle('open');

                overlay.classList.toggle('show');

            }
        );


        overlay.addEventListener(
            'click',
            () => {

                sidebar.classList.remove('open');

                overlay.classList.remove('show');

            }
        );



        /*
        =====================================================
        FILTER PENCARIAN & BLOK
        =====================================================
        */

        const searchInput =
            document.getElementById('searchWarga');

        const filterBlok =
            document.getElementById('filterBlok');

        const rows =
            document.querySelectorAll(
                '#tabelWarga tbody tr'
            );

        const emptyState =
            document.getElementById('emptyState');


        function applyFilter() {

            const keyword =
                searchInput.value.toLowerCase();

            const blok =
                filterBlok.value;

            let visibleCount = 0;


            rows.forEach(
                row => {

                    const show =
                        row.dataset.search.includes(
                            keyword
                        ) &&
                        (
                            !blok ||
                            row.dataset.blok === blok
                        );


                    row.style.display =
                        show ?
                        '' :
                        'none';


                    if (show) {
                        visibleCount++;
                    }

                }
            );


            emptyState.style.display =
                visibleCount === 0 ?
                'block' :
                'none';
        }


        searchInput.addEventListener(
            'input',
            applyFilter
        );


        filterBlok.addEventListener(
            'change',
            applyFilter
        );



        /*
        =====================================================
        MODAL TAMBAH / EDIT
        =====================================================
        */

        const modalOverlay =
            document.getElementById(
                'modalOverlay'
            );

        const modalTitle =
            document.getElementById(
                'modalTitle'
            );

        const fAksi =
            document.getElementById(
                'fAksi'
            );

        const fId =
            document.getElementById(
                'fId'
            );

        const fNoKk =
            document.getElementById(
                'fNoKk'
            );

        const fAlamat =
            document.getElementById(
                'fAlamat'
            );

        const fBlok =
            document.getElementById(
                'fBlok'
            );

        const anggotaList =
            document.getElementById(
                'anggotaList'
            );


        function openModal() {

            modalOverlay.classList.add(
                'show'
            );

        }


        function closeModal() {

            modalOverlay.classList.remove(
                'show'
            );

        }



        /*
        =====================================================
        TAMBAH BARIS ANGGOTA
        =====================================================
        */

        function tambahAnggota(
            nama = '',
            idx = '',
            akun = false
        ) {

            const row =
                document.createElement(
                    'div'
                );

            row.className =
                'anggota-row';


            /*
            -----------------------------------------------
            INPUT NAMA
            -----------------------------------------------
            */

            const input =
                document.createElement(
                    'input'
                );

            input.type =
                'text';

            input.name =
                'anggota[]';

            input.value =
                nama;

            input.placeholder =
                'Nama lengkap anggota';


            /*
            -----------------------------------------------
            HIDDEN INDEX
            -----------------------------------------------
            */

            const hidden =
                document.createElement(
                    'input'
                );

            hidden.type =
                'hidden';

            hidden.name =
                'idx[]';

            hidden.value =
                idx;


            /*
            -----------------------------------------------
            TOMBOL HAPUS
            -----------------------------------------------
            */

            const btn =
                document.createElement(
                    'button'
                );

            btn.type =
                'button';

            btn.className =
                'icon-btn icon-delete';

            btn.textContent =
                '✕';


            /*
            -----------------------------------------------
            JIKA SUDAH PUNYA AKUN
            -----------------------------------------------
            */

            if (akun) {

                btn.disabled =
                    true;

                btn.title =
                    'Sudah punya akun, tidak dapat dihapus';

            } else {

                btn.title =
                    'Hapus anggota';


                btn.addEventListener(
                    'click',
                    () => {

                        if (
                            anggotaList.children.length > 1
                        ) {

                            row.remove();

                        }

                    }
                );

            }


            row.append(
                input,
                hidden,
                btn
            );


            anggotaList.appendChild(
                row
            );


            return input;
        }



        /*
        =====================================================
        ISI FORM
        =====================================================
        */

        function isiForm(d) {

            fAksi.value =
                d.aksi || 'tambah';

            fId.value =
                d.id || '';

            fNoKk.value =
                d.no_kk || '';

            fBlok.value =
                d.blok || '';

            fAlamat.value =
                d.alamat || '';


            anggotaList.innerHTML =
                '';


            (
                d.anggota &&
                d.anggota.length ?
                d.anggota : [{}]
            ).forEach(
                a =>
                tambahAnggota(
                    a.nama,
                    a.idx,
                    a.akun
                )
            );


            modalTitle.textContent =
                fAksi.value === 'edit' ?
                'Edit Data KK & Anggota' :
                'Tambah Warga';


            openModal();
        }



        /*
        =====================================================
        TOMBOL TAMBAH
        =====================================================
        */

        document
            .getElementById('btnTambah')
            .addEventListener(
                'click',
                () => isiForm({})
            );



        /*
        =====================================================
        TAMBAH ANGGOTA
        =====================================================
        */

        document
            .getElementById(
                'btnTambahAnggota'
            )
            .addEventListener(
                'click',
                () => {

                    const input =
                        tambahAnggota();

                    input.focus();

                    anggotaList.scrollTop =
                        anggotaList.scrollHeight;

                }
            );



        /*
        =====================================================
        CLOSE MODAL
        =====================================================
        */

        document
            .getElementById(
                'modalClose'
            )
            .addEventListener(
                'click',
                closeModal
            );


        document
            .getElementById(
                'btnBatal'
            )
            .addEventListener(
                'click',
                closeModal
            );


        modalOverlay.addEventListener(
            'click',
            (e) => {

                if (
                    e.target === modalOverlay
                ) {

                    closeModal();

                }

            }
        );



        /*
        =====================================================
        TOMBOL EDIT
        =====================================================
        */

        document
            .querySelectorAll(
                '.btn-edit-warga'
            )
            .forEach(
                btn => {

                    btn.addEventListener(
                        'click',
                        () => {

                            isiForm(
                                JSON.parse(
                                    btn.dataset.kk
                                )
                            );

                        }
                    );

                }
            );



        /*
        =====================================================
        BUKA MODAL KEMBALI JIKA VALIDASI GAGAL
        =====================================================
        */

        <?php if ($old): ?>

            isiForm(
                <?= json_encode(
                    $old,
                    JSON_HEX_TAG |
                        JSON_HEX_AMP |
                        JSON_HEX_APOS |
                        JSON_HEX_QUOT
                ) ?>
            );

        <?php endif; ?>



        /*
        =====================================================
        HAPUS KK
        =====================================================
        */

        const formHapus =
            document.getElementById(
                'formHapus'
            );

        const hapusId =
            document.getElementById(
                'hapusId'
            );


        document
            .querySelectorAll(
                '.btn-hapus-warga'
            )
            .forEach(
                btn => {

                    btn.addEventListener(
                        'click',
                        () => {


                            const pesan =
                                'Hapus KK "' +
                                btn.dataset.nama +
                                '" beserta ' +
                                btn.dataset.jumlah +
                                ' anggotanya? Tindakan ini tidak dapat dibatalkan.';


                            if (
                                confirm(pesan)
                            ) {

                                hapusId.value =
                                    btn.dataset.id;

                                formHapus.submit();

                            }

                        }
                    );

                }
            );
    </script>


</body>

</html>