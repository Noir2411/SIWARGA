<?php

session_start();

require_once __DIR__ . '/../../CONFIG/auth.php';

wajib_role('warga');

global $pdo;

/*
=========================================================
CSRF TOKEN
=========================================================
*/

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];

/*
=========================================================
SESSION USER
=========================================================
*/

$user_id  = (int)($_SESSION['user_id'] ?? 0);
$username = $_SESSION['username'] ?? 'Warga';

if ($user_id <= 0) {
    session_unset();
    session_destroy();

    header('Location: ../login.php');
    exit;
}

/*
=========================================================
HELPER
=========================================================
*/

function pembayaran_e($value): string
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

function pembayaran_rupiah($angka): string
{
    return 'Rp ' . number_format(
        (float)$angka,
        0,
        ',',
        '.'
    );
}

/*
=========================================================
AMBIL ID TAGIHAN
=========================================================
*/

$tagihan_id = (int)($_GET['id'] ?? 0);

if ($tagihan_id <= 0) {
    header('Location: iuran.php');
    exit;
}

/*
=========================================================
AMBIL DATA WARGA + TAGIHAN
=========================================================
*/

$stmt = $pdo->prepare("
    SELECT
        w.id AS warga_id,
        w.nama,
        w.user_id,
        w.kk_id,

        kk.id AS kartu_keluarga_id,
        kk.no_kk,
        kk.alamat,
        kk.blok,

        t.id AS tagihan_id,
        t.periode,
        t.nominal,
        t.status AS status_tagihan,
        t.created_at AS tagihan_created_at,

        ji.nama AS jenis_iuran

    FROM warga w

    INNER JOIN kartu_keluarga kk
        ON kk.id = w.kk_id

    INNER JOIN tagihan_iuran t
        ON t.kk_id = kk.id

    INNER JOIN jenis_iuran ji
        ON ji.id = t.jenis_iuran_id

    WHERE w.user_id = ?
      AND t.id = ?

    LIMIT 1
");

$stmt->execute([
    $user_id,
    $tagihan_id
]);

$tagihan = $stmt->fetch(PDO::FETCH_ASSOC);

/*
=========================================================
TAGIHAN TIDAK DITEMUKAN
=========================================================
*/

if (!$tagihan) {

    $_SESSION['flash_error'] =
        'Tagihan tidak ditemukan atau bukan milik Anda.';

    header('Location: iuran.php');
    exit;
}

/*
=========================================================
CEK PEMBAYARAN TERAKHIR
=========================================================
*/

$stmt = $pdo->prepare("
    SELECT
        id,
        nominal,
        bukti_pembayaran,
        tanggal_pembayaran,
        status_verifikasi,
        diverifikasi_at,
        catatan,
        created_at

    FROM pembayaran_iuran

    WHERE tagihan_id = ?
      AND user_id = ?

    ORDER BY id DESC

    LIMIT 1
");

$stmt->execute([
    $tagihan_id,
    $user_id
]);

$pembayaran_terakhir = $stmt->fetch(PDO::FETCH_ASSOC);

/*
=========================================================
VALIDASI STATUS TAGIHAN
=========================================================
*/

if ($tagihan['status_tagihan'] === 'LUNAS') {

    $_SESSION['flash_error'] =
        'Tagihan ini sudah lunas.';

    header('Location: iuran.php');
    exit;
}

if ($tagihan['status_tagihan'] === 'MENUNGGU_VERIFIKASI') {

    $_SESSION['flash_error'] =
        'Pembayaran untuk tagihan ini sedang menunggu verifikasi Admin.';

    header('Location: iuran.php');
    exit;
}

/*
=========================================================
VALIDASI PEMBAYARAN MENUNGGU
=========================================================
*/

if (
    $pembayaran_terakhir &&
    $pembayaran_terakhir['status_verifikasi'] === 'MENUNGGU'
) {

    $_SESSION['flash_error'] =
        'Pembayaran untuk tagihan ini sedang menunggu verifikasi Admin.';

    header('Location: iuran.php');
    exit;
}

/*
=========================================================
STATUS UNTUK TAMPILAN
=========================================================
*/

$status_ditolak = (
    $tagihan['status_tagihan'] === 'DITOLAK'
);

/*
=========================================================
FLASH / ERROR
=========================================================
*/

$error_message = '';

/*
=========================================================
PROSES PEMBAYARAN
=========================================================
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /*
    -----------------------------------------------------
    CEK CSRF
    -----------------------------------------------------
    */

    $csrf_post = $_POST['csrf_token'] ?? '';

    if (
        empty($csrf_post) ||
        !hash_equals($csrf_token, $csrf_post)
    ) {

        $error_message =
            'Permintaan tidak valid. Silakan muat ulang halaman.';
    }

    /*
    -----------------------------------------------------
    CEK ULANG TAGIHAN MILIK USER
    -----------------------------------------------------
    */

    if ($error_message === '') {

        $stmt = $pdo->prepare("
            SELECT
                t.id,
                t.kk_id,
                t.nominal,
                t.status

            FROM tagihan_iuran t

            INNER JOIN warga w
                ON w.kk_id = t.kk_id

            WHERE t.id = ?
              AND w.user_id = ?

            LIMIT 1
        ");

        $stmt->execute([
            $tagihan_id,
            $user_id
        ]);

        $tagihan_terbaru = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$tagihan_terbaru) {

            $error_message =
                'Tagihan tidak ditemukan atau bukan milik Anda.';
        } elseif (
            $tagihan_terbaru['status'] !== 'BELUM_LUNAS' &&
            $tagihan_terbaru['status'] !== 'DITOLAK'
        ) {

            $error_message =
                'Tagihan ini tidak dapat dibayar pada saat ini.';
        }
    }

    /*
    -----------------------------------------------------
    CEK PEMBAYARAN MENUNGGU
    -----------------------------------------------------
    */

    if ($error_message === '') {

        $stmt = $pdo->prepare("
            SELECT id

            FROM pembayaran_iuran

            WHERE tagihan_id = ?
              AND user_id = ?
              AND status_verifikasi = 'MENUNGGU'

            LIMIT 1
        ");

        $stmt->execute([
            $tagihan_id,
            $user_id
        ]);

        $pembayaran_menunggu =
            $stmt->fetchColumn();

        if ($pembayaran_menunggu) {

            $error_message =
                'Pembayaran untuk tagihan ini sedang menunggu verifikasi Admin.';
        }
    }

    /*
    -----------------------------------------------------
    CEK FILE
    -----------------------------------------------------
    */

    if ($error_message === '') {

        if (
            !isset($_FILES['bukti_pembayaran']) ||
            $_FILES['bukti_pembayaran']['error'] !== UPLOAD_ERR_OK
        ) {

            $error_message =
                'Silakan pilih bukti pembayaran terlebih dahulu.';
        }
    }

    /*
    -----------------------------------------------------
    VALIDASI FILE
    -----------------------------------------------------
    */

    $upload_dir  = null;
    $destination = null;
    $nama_file   = null;

    if ($error_message === '') {

        $file = $_FILES['bukti_pembayaran'];

        /*
        Maksimal 5 MB
        */

        $max_size = 5 * 1024 * 1024;

        if ((int)$file['size'] > $max_size) {

            $error_message =
                'Ukuran bukti pembayaran maksimal 5 MB.';
        }

        /*
        Pastikan file benar-benar upload
        */

        if (
            $error_message === '' &&
            !is_uploaded_file($file['tmp_name'])
        ) {

            $error_message =
                'File pembayaran tidak valid.';
        }
    }

    /*
    -----------------------------------------------------
    VALIDASI MIME
    -----------------------------------------------------
    */

    $allowed_mime = [
        'image/jpeg'       => 'jpg',
        'image/png'        => 'png',
        'application/pdf'  => 'pdf'
    ];

    $extension = '';

    if ($error_message === '') {

        $file = $_FILES['bukti_pembayaran'];

        $finfo = new finfo(FILEINFO_MIME_TYPE);

        $mime_type = $finfo->file(
            $file['tmp_name']
        );

        if (!isset($allowed_mime[$mime_type])) {

            $error_message =
                'Format file harus JPG, JPEG, PNG, atau PDF.';
        } else {

            $extension =
                $allowed_mime[$mime_type];
        }
    }

    /*
    -----------------------------------------------------
    BUAT FOLDER UPLOAD
    -----------------------------------------------------
    */

    if ($error_message === '') {

        $upload_dir =
            __DIR__ . '/../../uploads/pembayaran/';

        if (!is_dir($upload_dir)) {

            if (!mkdir($upload_dir, 0755, true)) {

                $error_message =
                    'Folder upload pembayaran tidak dapat dibuat.';
            }
        }
    }

    /*
    -----------------------------------------------------
    NAMA FILE RANDOM
    -----------------------------------------------------
    */

    if ($error_message === '') {

        try {

            $nama_file =
                'bukti_' .
                $user_id .
                '_' .
                $tagihan_id .
                '_' .
                bin2hex(random_bytes(12)) .
                '.' .
                $extension;
        } catch (Throwable $e) {

            $error_message =
                'Gagal membuat nama file pembayaran.';
        }
    }

    /*
    -----------------------------------------------------
    PINDAHKAN FILE
    -----------------------------------------------------
    */

    if ($error_message === '') {

        $destination =
            $upload_dir . $nama_file;

        if (
            !move_uploaded_file(
                $_FILES['bukti_pembayaran']['tmp_name'],
                $destination
            )
        ) {

            $error_message =
                'Bukti pembayaran gagal diupload.';
        }
    }

    /*
    -----------------------------------------------------
    SIMPAN DATABASE
    -----------------------------------------------------
    */

    if ($error_message === '') {

        try {

            $pdo->beginTransaction();

            /*
            ---------------------------------------------
            CEK ULANG TAGIHAN
            ---------------------------------------------
            */

            $stmt = $pdo->prepare("
                SELECT
                    id,
                    kk_id,
                    nominal,
                    status

                FROM tagihan_iuran

                WHERE id = ?

                LIMIT 1

                FOR UPDATE
            ");

            $stmt->execute([
                $tagihan_id
            ]);

            $tagihan_db =
                $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$tagihan_db) {

                throw new Exception(
                    'Tagihan tidak ditemukan.'
                );
            }

            /*
            Pastikan tagihan milik user
            */

            $stmt = $pdo->prepare("
                SELECT id

                FROM warga

                WHERE user_id = ?
                  AND kk_id = ?

                LIMIT 1
            ");

            $stmt->execute([
                $user_id,
                $tagihan_db['kk_id']
            ]);

            $pemilik_tagihan =
                $stmt->fetchColumn();

            if (!$pemilik_tagihan) {

                throw new Exception(
                    'Anda tidak memiliki akses ke tagihan ini.'
                );
            }

            /*
            ---------------------------------------------
            CEK STATUS TAGIHAN
            ---------------------------------------------
            */

            if (
                $tagihan_db['status'] !== 'BELUM_LUNAS' &&
                $tagihan_db['status'] !== 'DITOLAK'
            ) {

                throw new Exception(
                    'Tagihan ini tidak dapat dibayar pada saat ini.'
                );
            }

            /*
            ---------------------------------------------
            CEK PEMBAYARAN MENUNGGU
            ---------------------------------------------
            */

            $stmt = $pdo->prepare("
                SELECT id

                FROM pembayaran_iuran

                WHERE tagihan_id = ?
                  AND user_id = ?
                  AND status_verifikasi = 'MENUNGGU'

                LIMIT 1
            ");

            $stmt->execute([
                $tagihan_id,
                $user_id
            ]);

            if ($stmt->fetchColumn()) {

                throw new Exception(
                    'Pembayaran untuk tagihan ini sedang menunggu verifikasi Admin.'
                );
            }

            /*
            ---------------------------------------------
            NOMINAL DARI DATABASE
            ---------------------------------------------
            */

            $nominal =
                (float)$tagihan_db['nominal'];

            /*
            ---------------------------------------------
            INSERT PEMBAYARAN
            ---------------------------------------------
            */

            $stmt = $pdo->prepare("
                INSERT INTO pembayaran_iuran (
                    tagihan_id,
                    user_id,
                    nominal,
                    bukti_pembayaran,
                    tanggal_pembayaran,
                    status_verifikasi,
                    diverifikasi_oleh,
                    diverifikasi_at,
                    catatan
                )

                VALUES (
                    ?,
                    ?,
                    ?,
                    ?,
                    NOW(),
                    'MENUNGGU',
                    NULL,
                    NULL,
                    NULL
                )
            ");

            $stmt->execute([
                $tagihan_id,
                $user_id,
                $nominal,
                $nama_file
            ]);

            /*
            ---------------------------------------------
            UPDATE STATUS TAGIHAN
            ---------------------------------------------
            */

            $stmt = $pdo->prepare("
                UPDATE tagihan_iuran

                SET status = 'MENUNGGU_VERIFIKASI'

                WHERE id = ?
            ");

            $stmt->execute([
                $tagihan_id
            ]);

            /*
            ---------------------------------------------
            COMMIT
            ---------------------------------------------
            */

            $pdo->commit();

            $_SESSION['flash_success'] =
                'Bukti pembayaran berhasil dikirim dan sedang menunggu verifikasi Admin.';

            header('Location: iuran.php');
            exit;
        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            /*
            Hapus file jika database gagal
            */

            if (
                $destination &&
                file_exists($destination)
            ) {

                @unlink($destination);
            }

            $error_message =
                $e->getMessage();
        }
    }
}

/*
=========================================================
DATA TAMPILAN
=========================================================
*/

$nama_warga =
    !empty($tagihan['nama'])
    ? $tagihan['nama']
    : $username;

/*
=========================================================
INITIAL
=========================================================
*/

$initials = 'W';

$kata_nama = preg_split(
    '/\s+/',
    trim($nama_warga)
);

if (!empty($kata_nama[0])) {

    $initials =
        strtoupper(
            substr(
                $kata_nama[0],
                0,
                1
            )
        );

    if (count($kata_nama) > 1) {

        $kata_terakhir =
            end($kata_nama);

        $initials .=
            strtoupper(
                substr(
                    $kata_terakhir,
                    0,
                    1
                )
            );
    }
}

?>
<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>Pembayaran Iuran - SIWARGA</title>

    <link
        rel="stylesheet"
        href="../../ASSETS/dashboard.css">

    <style>
        /*
        =================================================
        PEMBAYARAN PAGE
        Semua class dibuat khusus agar tidak bentrok
        dengan dashboard.css
        =================================================
        */

        .pembayaran-page {
            width: 100%;
            max-width: 1180px;
            margin: 0 auto;
            padding: 0;
            box-sizing: border-box;
            min-width: 0;
        }

        .pembayaran-header {
            width: 100%;
            box-sizing: border-box;
            background: linear-gradient(135deg,
                    #4f46e5,
                    #6366f1);
            border-radius: 16px;
            padding: 24px;
            margin: 0 0 20px 0;
            color: #ffffff;
            box-shadow:
                0 8px 24px rgba(79, 70, 229, .14);
        }

        .pembayaran-header-inner {
            display: flex;
            align-items: center;
            gap: 15px;
            min-width: 0;
        }

        .pembayaran-header-icon {
            width: 52px;
            height: 52px;
            min-width: 52px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, .18);
            font-size: 24px;
        }

        .pembayaran-header-text {
            min-width: 0;
        }

        .pembayaran-header-title {
            margin: 0;
            padding: 0;
            color: #ffffff;
            font-size: 22px;
            line-height: 1.3;
            font-weight: 700;
        }

        .pembayaran-header-subtitle {
            margin: 5px 0 0 0;
            padding: 0;
            color: rgba(255, 255, 255, .9);
            font-size: 13px;
            line-height: 1.5;
        }

        /*
        =================================================
        ALERT
        =================================================
        */

        .pembayaran-alert {
            width: 100%;
            box-sizing: border-box;
            margin: 0 0 20px 0;
            padding: 13px 15px;
            border-radius: 10px;
            font-size: 13px;
            line-height: 1.5;
        }

        .pembayaran-alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
        }

        /*
        =================================================
        GRID
        =================================================
        */

        .pembayaran-grid {
            width: 100%;
            min-width: 0;
            display: grid;
            grid-template-columns:
                minmax(0, 1fr) minmax(320px, 380px);
            gap: 20px;
            align-items: start;
        }

        /*
        =================================================
        CARD
        =================================================
        */

        .pembayaran-card {
            width: 100%;
            min-width: 0;
            box-sizing: border-box;
            background: #ffffff;
            border: 1px solid #e8ebf1;
            border-radius: 14px;
            overflow: hidden;
            box-shadow:
                0 5px 18px rgba(15, 23, 42, .05);
        }

        .pembayaran-card-header {
            padding: 19px 21px;
            border-bottom: 1px solid #edf0f4;
            box-sizing: border-box;
        }

        .pembayaran-card-title {
            margin: 0;
            padding: 0;
            color: #1f2937;
            font-size: 16px;
            line-height: 1.4;
            font-weight: 700;
        }

        .pembayaran-card-description {
            margin: 5px 0 0 0;
            padding: 0;
            color: #6b7280;
            font-size: 12px;
            line-height: 1.5;
        }

        .pembayaran-card-body {
            padding: 21px;
            box-sizing: border-box;
            min-width: 0;
        }

        /*
        =================================================
        DETAIL
        =================================================
        */

        .pembayaran-detail {
            width: 100%;
            min-width: 0;
        }

        .pembayaran-detail-row {
            width: 100%;
            min-width: 0;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
            padding: 12px 0;
            border-bottom: 1px solid #f0f2f5;
            box-sizing: border-box;
        }

        .pembayaran-detail-row:first-child {
            padding-top: 0;
        }

        .pembayaran-detail-row:last-child {
            padding-bottom: 0;
            border-bottom: none;
        }

        .pembayaran-detail-label {
            flex: 0 0 auto;
            color: #6b7280;
            font-size: 13px;
            line-height: 1.5;
        }

        .pembayaran-detail-value {
            min-width: 0;
            color: #111827;
            font-size: 13px;
            line-height: 1.5;
            font-weight: 600;
            text-align: right;
            overflow-wrap: anywhere;
        }

        /*
        =================================================
        NOMINAL
        =================================================
        */

        .pembayaran-nominal {
            width: 100%;
            box-sizing: border-box;
            margin-top: 20px;
            padding: 18px;
            border-radius: 12px;
            background: #f5f3ff;
            border: 1px solid #ddd6fe;
            text-align: center;
        }

        .pembayaran-nominal-label {
            margin: 0 0 6px 0;
            color: #6b7280;
            font-size: 12px;
        }

        .pembayaran-nominal-value {
            margin: 0;
            color: #4f46e5;
            font-size: 25px;
            line-height: 1.3;
            font-weight: 800;
            overflow-wrap: anywhere;
        }

        /*
        =================================================
        STATUS DITOLAK
        =================================================
        */

        .pembayaran-ditolak {
            width: 100%;
            box-sizing: border-box;
            margin-top: 18px;
            padding: 13px 14px;
            border-radius: 10px;
            background: #fff7ed;
            border: 1px solid #fed7aa;
            color: #9a3412;
            font-size: 12px;
            line-height: 1.6;
        }

        .pembayaran-ditolak-title {
            display: block;
            margin-bottom: 4px;
            font-weight: 700;
        }

        /*
        =================================================
        FORM
        =================================================
        */

        .pembayaran-form-group {
            width: 100%;
            min-width: 0;
            margin: 0;
        }

        .pembayaran-form-label {
            display: block;
            margin: 0 0 8px 0;
            color: #374151;
            font-size: 13px;
            line-height: 1.4;
            font-weight: 700;
        }

        .pembayaran-file {
            display: block;
            width: 100%;
            max-width: 100%;
            box-sizing: border-box;
            padding: 10px;
            border: 1px solid #dfe3ea;
            border-radius: 9px;
            background: #fafbfc;
            color: #374151;
            font-size: 12px;
        }

        .pembayaran-file:focus {
            outline: none;
            border-color: #6366f1;
            box-shadow:
                0 0 0 3px rgba(99, 102, 241, .10);
        }

        .pembayaran-help {
            margin: 8px 0 0 0;
            color: #6b7280;
            font-size: 11px;
            line-height: 1.6;
        }

        .pembayaran-warning {
            width: 100%;
            box-sizing: border-box;
            margin-top: 18px;
            padding: 12px 14px;
            border-radius: 9px;
            background: #fffbeb;
            border: 1px solid #fde68a;
            color: #92400e;
            font-size: 11px;
            line-height: 1.6;
        }

        /*
        =================================================
        BUTTON
        =================================================
        */

        .pembayaran-submit {
            display: block;
            width: 100%;
            box-sizing: border-box;
            margin-top: 18px;
            padding: 12px 16px;
            border: 0;
            border-radius: 9px;
            background: #4f46e5;
            color: #ffffff;
            font-family: inherit;
            font-size: 13px;
            line-height: 1.4;
            font-weight: 700;
            cursor: pointer;
            text-align: center;
            transition:
                background .2s ease,
                transform .2s ease;
        }

        .pembayaran-submit:hover {
            background: #4338ca;
        }

        .pembayaran-submit:active {
            transform: translateY(1px);
        }

        .pembayaran-back {
            display: block;
            width: 100%;
            box-sizing: border-box;
            margin-top: 9px;
            padding: 11px 16px;
            border: 1px solid #dfe3ea;
            border-radius: 9px;
            background: #ffffff;
            color: #374151;
            text-decoration: none;
            font-size: 13px;
            line-height: 1.4;
            font-weight: 600;
            text-align: center;
            transition: background .2s ease;
        }

        .pembayaran-back:hover {
            background: #f8fafc;
        }

        /*
        =================================================
        RESPONSIVE
        =================================================
        */

        @media (max-width: 900px) {

            .pembayaran-grid {
                grid-template-columns: 1fr;
            }

        }

        @media (max-width: 700px) {

            .pembayaran-page {
                max-width: 100%;
            }

            .pembayaran-header {
                padding: 19px;
                border-radius: 13px;
            }

            .pembayaran-header-icon {
                width: 45px;
                height: 45px;
                min-width: 45px;
                font-size: 21px;
            }

            .pembayaran-header-title {
                font-size: 19px;
            }

            .pembayaran-grid {
                gap: 15px;
            }

            .pembayaran-card-body {
                padding: 18px;
            }

        }

        @media (max-width: 520px) {

            .pembayaran-header-inner {
                align-items: flex-start;
            }

            .pembayaran-header-subtitle {
                font-size: 11px;
            }

            .pembayaran-detail-row {
                display: block;
            }

            .pembayaran-detail-label {
                display: block;
                margin-bottom: 3px;
            }

            .pembayaran-detail-value {
                display: block;
                text-align: left;
            }

            .pembayaran-nominal-value {
                font-size: 21px;
            }

        }
    </style>

</head>

<body>

    <div class="dashboard-layout">

        <!-- =========================================
             SIDEBAR
        ========================================== -->

        <aside
            class="sidebar"
            id="sidebar">

            <div class="sidebar-brand">

                <span class="brand-icon">🏘️</span>

                <span class="brand-text">
                    SIWARGA
                </span>

            </div>

            <nav class="sidebar-nav">

                <a
                    href="dashboard.php"
                    class="nav-item">
                    📊 Dashboard
                </a>

                <a
                    href="profil.php"
                    class="nav-item">
                    👤 Profil Saya
                </a>

                <a
                    href="iuran.php"
                    class="nav-item active">
                    💰 Iuran Warga
                </a>

                <a
                    href="#"
                    class="nav-item">
                    🩺 Cek Kesehatan
                </a>

                <a
                    href="#"
                    class="nav-item">
                    🗑️ Pembuangan Sampah
                </a>

                <a
                    href="#"
                    class="nav-item">
                    📮 Pengaduan
                </a>

                <a
                    href="#"
                    class="nav-item">
                    📢 Pengumuman
                </a>

            </nav>

            <div class="sidebar-footer">

                <a
                    href="dashboard.php?logout=1"
                    class="nav-item logout">
                    🚪 Logout
                </a>

            </div>

        </aside>

        <!-- =========================================
             MOBILE OVERLAY
        ========================================== -->

        <div
            class="sidebar-overlay"
            id="overlay"></div>

        <!-- =========================================
             MAIN CONTENT
        ========================================== -->

        <div class="main-content">

            <!-- TOPBAR -->

            <header class="topbar">

                <div class="topbar-left">

                    <button
                        class="menu-toggle"
                        id="menuToggle"
                        type="button">
                        ☰
                    </button>

                    <div>

                        <h1>
                            Pembayaran Iuran
                        </h1>

                        <p>
                            Upload bukti pembayaran iuran warga
                        </p>

                    </div>

                </div>

                <div class="topbar-user">

                    <div class="user-info">

                        <strong>
                            <?= pembayaran_e($nama_warga) ?>
                        </strong>

                        <span>
                            Warga
                        </span>

                    </div>

                    <div class="user-avatar">

                        <?= pembayaran_e($initials) ?>

                    </div>

                </div>

            </header>

            <!-- CONTENT -->

            <main class="content">

                <div class="pembayaran-page">

                    <!-- HEADER -->

                    <section class="pembayaran-header">

                        <div class="pembayaran-header-inner">

                            <div class="pembayaran-header-icon">
                                💰
                            </div>

                            <div class="pembayaran-header-text">

                                <h2 class="pembayaran-header-title">
                                    Pembayaran Iuran
                                </h2>

                                <p class="pembayaran-header-subtitle">
                                    Silakan upload bukti pembayaran
                                    untuk tagihan Anda.
                                </p>

                            </div>

                        </div>

                    </section>

                    <!-- ERROR -->

                    <?php if ($error_message !== ''): ?>

                        <div class="pembayaran-alert pembayaran-alert-error">

                            ⚠️

                            <?= pembayaran_e($error_message) ?>

                        </div>

                    <?php endif; ?>

                    <!-- GRID -->

                    <div class="pembayaran-grid">

                        <!-- =================================
                             DETAIL TAGIHAN
                        ================================== -->

                        <section class="pembayaran-card">

                            <div class="pembayaran-card-header">

                                <h3 class="pembayaran-card-title">
                                    📋 Detail Tagihan
                                </h3>

                                <p class="pembayaran-card-description">
                                    Periksa informasi tagihan
                                    sebelum melakukan pembayaran.
                                </p>

                            </div>

                            <div class="pembayaran-card-body">

                                <div class="pembayaran-detail">

                                    <div class="pembayaran-detail-row">

                                        <span class="pembayaran-detail-label">
                                            Nama Warga
                                        </span>

                                        <span class="pembayaran-detail-value">
                                            <?= pembayaran_e($tagihan['nama']) ?>
                                        </span>

                                    </div>

                                    <div class="pembayaran-detail-row">

                                        <span class="pembayaran-detail-label">
                                            Nomor KK
                                        </span>

                                        <span class="pembayaran-detail-value">
                                            <?= pembayaran_e($tagihan['no_kk']) ?>
                                        </span>

                                    </div>

                                    <div class="pembayaran-detail-row">

                                        <span class="pembayaran-detail-label">
                                            Blok
                                        </span>

                                        <span class="pembayaran-detail-value">
                                            <?= pembayaran_e(
                                                $tagihan['blok'] ?: '-'
                                            ) ?>
                                        </span>

                                    </div>

                                    <div class="pembayaran-detail-row">

                                        <span class="pembayaran-detail-label">
                                            Alamat
                                        </span>

                                        <span class="pembayaran-detail-value">
                                            <?= pembayaran_e(
                                                $tagihan['alamat'] ?: '-'
                                            ) ?>
                                        </span>

                                    </div>

                                    <div class="pembayaran-detail-row">

                                        <span class="pembayaran-detail-label">
                                            Periode
                                        </span>

                                        <span class="pembayaran-detail-value">
                                            <?= pembayaran_e(
                                                $tagihan['periode']
                                            ) ?>
                                        </span>

                                    </div>

                                    <div class="pembayaran-detail-row">

                                        <span class="pembayaran-detail-label">
                                            Jenis Iuran
                                        </span>

                                        <span class="pembayaran-detail-value">
                                            <?= pembayaran_e(
                                                $tagihan['jenis_iuran']
                                            ) ?>
                                        </span>

                                    </div>

                                </div>

                                <div class="pembayaran-nominal">

                                    <div class="pembayaran-nominal-label">
                                        Total yang harus dibayar
                                    </div>

                                    <div class="pembayaran-nominal-value">
                                        <?= pembayaran_rupiah(
                                            $tagihan['nominal']
                                        ) ?>
                                    </div>

                                </div>

                                <?php if ($status_ditolak): ?>

                                    <div class="pembayaran-ditolak">

                                        <span class="pembayaran-ditolak-title">
                                            ⚠️ Pembayaran sebelumnya ditolak
                                        </span>

                                        Silakan upload kembali bukti
                                        pembayaran yang benar.

                                        <?php if (
                                            !empty($pembayaran_terakhir['catatan'])
                                        ): ?>

                                            <br><br>

                                            <strong>
                                                Catatan Admin:
                                            </strong>

                                            <?= pembayaran_e(
                                                $pembayaran_terakhir['catatan']
                                            ) ?>

                                        <?php endif; ?>

                                    </div>

                                <?php endif; ?>

                            </div>

                        </section>

                        <!-- =================================
                             FORM PEMBAYARAN
                        ================================== -->

                        <section class="pembayaran-card">

                            <div class="pembayaran-card-header">

                                <h3 class="pembayaran-card-title">
                                    📤 Kirim Bukti Pembayaran
                                </h3>

                                <p class="pembayaran-card-description">
                                    Upload bukti transfer atau
                                    pembayaran Anda.
                                </p>

                            </div>

                            <div class="pembayaran-card-body">

                                <form
                                    method="POST"
                                    enctype="multipart/form-data">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= pembayaran_e(
                                                    $csrf_token
                                                ) ?>">

                                    <div class="pembayaran-form-group">

                                        <label
                                            class="pembayaran-form-label"
                                            for="bukti_pembayaran">
                                            Bukti Pembayaran
                                        </label>

                                        <input
                                            type="file"
                                            name="bukti_pembayaran"
                                            id="bukti_pembayaran"
                                            class="pembayaran-file"
                                            accept=".jpg,.jpeg,.png,.pdf"
                                            required>

                                        <div class="pembayaran-help">

                                            Format:
                                            JPG, JPEG, PNG, atau PDF.

                                            <br>

                                            Ukuran maksimal:
                                            <strong>5 MB</strong>.

                                        </div>

                                    </div>

                                    <div class="pembayaran-warning">

                                        ⚠️ Pastikan bukti pembayaran
                                        terlihat jelas dan nominal
                                        pembayaran sesuai dengan tagihan.

                                    </div>

                                    <button
                                        type="submit"
                                        class="pembayaran-submit">
                                        📤 Kirim Bukti Pembayaran
                                    </button>

                                    <a
                                        href="iuran.php"
                                        class="pembayaran-back">
                                        ← Kembali ke Iuran
                                    </a>

                                </form>

                            </div>

                        </section>

                    </div>

                </div>

            </main>

        </div>

    </div>

    <script>
        /*
        =================================================
        MOBILE SIDEBAR
        =================================================
        */

        const pembayaranMenuToggle =
            document.getElementById('menuToggle');

        const pembayaranSidebar =
            document.getElementById('sidebar');

        const pembayaranOverlay =
            document.getElementById('overlay');

        if (
            pembayaranMenuToggle &&
            pembayaranSidebar &&
            pembayaranOverlay
        ) {

            pembayaranMenuToggle.addEventListener(
                'click',
                function() {

                    pembayaranSidebar.classList.toggle('open');

                    pembayaranOverlay.classList.toggle('show');

                }
            );

            pembayaranOverlay.addEventListener(
                'click',
                function() {

                    pembayaranSidebar.classList.remove('open');

                    pembayaranOverlay.classList.remove('show');

                }
            );

        }
    </script>

</body>

</html>