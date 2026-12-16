<?php

session_start();

require_once __DIR__ . '/../../CONFIG/auth.php';

wajib_role('super_admin', 'admin');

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
HELPER
=========================================================
*/

function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

function rupiah($value): string
{
    return 'Rp ' . number_format(
        (float) $value,
        0,
        ',',
        '.'
    );
}

function format_tanggal($tanggal): string
{
    if (empty($tanggal)) {
        return '-';
    }

    $timestamp = strtotime($tanggal);

    if ($timestamp === false) {
        return '-';
    }

    return date('d/m/Y H:i', $timestamp);
}

function format_periode($periode): string
{
    if (
        !preg_match(
            '/^(\d{4})-(\d{2})$/',
            (string) $periode,
            $matches
        )
    ) {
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

    return ($bulan[$matches[2]] ?? $matches[2])
        . ' '
        . $matches[1];
}


/*
=========================================================
SESSION ADMIN
=========================================================
*/

$username = $_SESSION['username'] ?? 'Admin';
$role     = $_SESSION['role'] ?? 'admin';

$avatar_initial = strtoupper(
    substr(trim($username), 0, 1)
);

if ($avatar_initial === '') {
    $avatar_initial = 'A';
}


/*
=========================================================
URL
=========================================================
*/

$dashboard_url = url(
    DASHBOARD_PATH[$role] ?? '/PAGES/login.php'
);

$logout_url = url(LOGOUT_PATH);

$verifikasi_url = url(
    '/PAGES/ADMIN/verifikasi_pembayaran.php'
);

$data_warga_url = url(
    '/PAGES/ADMIN/data-warga.php'
);

$iuran_url = url(
    '/PAGES/ADMIN/iuran.php'
);

$manajemen_user_url = url(
    '/PAGES/ADMIN/manajemen-pengguna.php'
);


/*
=========================================================
AMBIL ID PEMBAYARAN
=========================================================
*/

$pembayaran_id = isset($_GET['id'])
    ? (int) $_GET['id']
    : 0;

if ($pembayaran_id <= 0) {
    header(
        'Location: ' . $verifikasi_url
    );
    exit;
}


/*
=========================================================
FLASH MESSAGE
=========================================================
*/

$success_message = $_SESSION['verifikasi_success'] ?? '';
$error_message   = $_SESSION['verifikasi_error'] ?? '';

unset(
    $_SESSION['verifikasi_success'],
    $_SESSION['verifikasi_error']
);


/*
=========================================================
PROSES SETUJUI / TOLAK
=========================================================
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        /*
        -------------------------------------------------
        CEK CSRF
        -------------------------------------------------
        */

        $posted_csrf = $_POST['csrf_token'] ?? '';

        if (
            empty($posted_csrf) ||
            !hash_equals(
                $_SESSION['csrf_token'],
                $posted_csrf
            )
        ) {
            throw new Exception(
                'Token keamanan tidak valid.'
            );
        }


        /*
        -------------------------------------------------
        ID PEMBAYARAN
        -------------------------------------------------
        */

        $post_pembayaran_id = isset($_POST['pembayaran_id'])
            ? (int) $_POST['pembayaran_id']
            : 0;

        if ($post_pembayaran_id <= 0) {
            throw new Exception(
                'Data pembayaran tidak valid.'
            );
        }


        /*
        -------------------------------------------------
        AKSI
        -------------------------------------------------
        */

        $aksi = $_POST['aksi'] ?? '';

        if (
            !in_array(
                $aksi,
                ['setujui', 'tolak'],
                true
            )
        ) {
            throw new Exception(
                'Aksi verifikasi tidak valid.'
            );
        }


        /*
        -------------------------------------------------
        CATATAN
        -------------------------------------------------
        */

        $catatan = trim(
            $_POST['catatan'] ?? ''
        );

        if (mb_strlen($catatan) > 500) {
            throw new Exception(
                'Catatan maksimal 500 karakter.'
            );
        }


        /*
        -------------------------------------------------
        CATATAN WAJIB JIKA DITOLAK
        -------------------------------------------------
        */

        if ($aksi === 'tolak' && $catatan === '') {
            throw new Exception(
                'Catatan wajib diisi ketika pembayaran ditolak.'
            );
        }


        /*
        -------------------------------------------------
        USER ID ADMIN
        -------------------------------------------------
        */

        $verifikator_id = isset($_SESSION['user_id'])
            ? (int) $_SESSION['user_id']
            : 0;

        if ($verifikator_id <= 0) {
            throw new Exception(
                'Sesi pengguna tidak valid. Silakan login kembali.'
            );
        }


        /*
        =================================================
        TRANSACTION
        =================================================
        */

        $pdo->beginTransaction();


        /*
        -------------------------------------------------
        LOCK PEMBAYARAN + TAGIHAN
        -------------------------------------------------
        */

        $stmt = $pdo->prepare("
            SELECT
                p.id AS pembayaran_id,
                p.tagihan_id,
                p.user_id,
                p.nominal AS nominal_pembayaran,
                p.status_verifikasi,

                t.nominal AS nominal_tagihan,
                t.status AS status_tagihan

            FROM pembayaran_iuran p

            INNER JOIN tagihan_iuran t
                ON t.id = p.tagihan_id

            WHERE p.id = ?

            LIMIT 1

            FOR UPDATE
        ");

        $stmt->execute([
            $post_pembayaran_id
        ]);

        $payment = $stmt->fetch(
            PDO::FETCH_ASSOC
        );


        /*
        -------------------------------------------------
        CEK PEMBAYARAN
        -------------------------------------------------
        */

        if (!$payment) {
            throw new Exception(
                'Data pembayaran tidak ditemukan.'
            );
        }


        /*
        -------------------------------------------------
        CEK STATUS PEMBAYARAN
        -------------------------------------------------
        */

        if (
            $payment['status_verifikasi']
            !== 'MENUNGGU'
        ) {
            throw new Exception(
                'Pembayaran ini sudah diproses sebelumnya.'
            );
        }


        /*
        -------------------------------------------------
        CEK STATUS TAGIHAN
        -------------------------------------------------
        */

        if (
            $payment['status_tagihan']
            !== 'MENUNGGU_VERIFIKASI'
        ) {
            throw new Exception(
                'Status tagihan tidak sesuai untuk proses verifikasi.'
            );
        }


        /*
        -------------------------------------------------
        CEK NOMINAL
        -------------------------------------------------
        */

        if (
            (float) $payment['nominal_pembayaran']
            !==
            (float) $payment['nominal_tagihan']
        ) {
            throw new Exception(
                'Nominal pembayaran tidak sesuai dengan nominal tagihan.'
            );
        }


        /*
        =================================================
        SETUJUI
        =================================================
        */

        if ($aksi === 'setujui') {

            $stmt = $pdo->prepare("
                UPDATE pembayaran_iuran
                SET
                    status_verifikasi = 'DISETUJUI',
                    diverifikasi_oleh = ?,
                    diverifikasi_at = NOW(),
                    catatan = ?,
                    updated_at = NOW()

                WHERE id = ?
                AND status_verifikasi = 'MENUNGGU'
            ");

            $stmt->execute([
                $verifikator_id,
                $catatan !== '' ? $catatan : null,
                $post_pembayaran_id
            ]);

            if ($stmt->rowCount() !== 1) {
                throw new Exception(
                    'Pembayaran gagal disetujui.'
                );
            }


            $stmt = $pdo->prepare("
                UPDATE tagihan_iuran
                SET
                    status = 'LUNAS',
                    updated_at = NOW()

                WHERE id = ?
                AND status = 'MENUNGGU_VERIFIKASI'
            ");

            $stmt->execute([
                $payment['tagihan_id']
            ]);

            if ($stmt->rowCount() !== 1) {
                throw new Exception(
                    'Status tagihan gagal diperbarui.'
                );
            }


            $pdo->commit();

            $_SESSION['verifikasi_success'] =
                'Pembayaran berhasil disetujui dan tagihan ditandai LUNAS.';

            header(
                'Location: ' . $verifikasi_url
            );

            exit;
        }


        /*
        =================================================
        TOLAK
        =================================================
        */

        if ($aksi === 'tolak') {

            $stmt = $pdo->prepare("
                UPDATE pembayaran_iuran
                SET
                    status_verifikasi = 'DITOLAK',
                    diverifikasi_oleh = ?,
                    diverifikasi_at = NOW(),
                    catatan = ?,
                    updated_at = NOW()

                WHERE id = ?
                AND status_verifikasi = 'MENUNGGU'
            ");

            $stmt->execute([
                $verifikator_id,
                $catatan,
                $post_pembayaran_id
            ]);

            if ($stmt->rowCount() !== 1) {
                throw new Exception(
                    'Pembayaran gagal ditolak.'
                );
            }


            $stmt = $pdo->prepare("
                UPDATE tagihan_iuran
                SET
                    status = 'DITOLAK',
                    updated_at = NOW()

                WHERE id = ?
                AND status = 'MENUNGGU_VERIFIKASI'
            ");

            $stmt->execute([
                $payment['tagihan_id']
            ]);

            if ($stmt->rowCount() !== 1) {
                throw new Exception(
                    'Status tagihan gagal diperbarui.'
                );
            }


            $pdo->commit();

            $_SESSION['verifikasi_success'] =
                'Pembayaran berhasil ditolak.';

            header(
                'Location: ' . $verifikasi_url
            );

            exit;
        }
    } catch (Throwable $e) {

        if (
            isset($pdo) &&
            $pdo->inTransaction()
        ) {
            $pdo->rollBack();
        }

        error_log(
            'VERIFIKASI PEMBAYARAN DETAIL ERROR: '
                . $e->getMessage()
        );

        $error_message = $e->getMessage();
    }
}


/*
=========================================================
AMBIL DETAIL PEMBAYARAN
=========================================================
*/

$stmt = $pdo->prepare("
    SELECT
        p.id AS pembayaran_id,
        p.tagihan_id,
        p.user_id,

        p.nominal AS nominal_pembayaran,
        p.bukti_pembayaran,
        p.tanggal_pembayaran,
        p.status_verifikasi,

        p.diverifikasi_oleh,
        p.diverifikasi_at,
        p.catatan,

        p.created_at AS pembayaran_created_at,

        t.periode,
        t.nominal AS nominal_tagihan,
        t.status AS status_tagihan,

        kk.no_kk,
        kk.alamat,
        kk.blok,

        ji.nama AS jenis_iuran,

        COALESCE(
            (
                SELECT w.nama
                FROM warga w
                WHERE w.user_id = p.user_id
                  AND w.kk_id = kk.id
                ORDER BY w.id ASC
                LIMIT 1
            ),
            (
                SELECT w2.nama
                FROM warga w2
                WHERE w2.kk_id = kk.id
                ORDER BY w2.id ASC
                LIMIT 1
            ),
            u.username
        ) AS nama_warga,

        u.username

    FROM pembayaran_iuran p

    INNER JOIN tagihan_iuran t
        ON t.id = p.tagihan_id

    INNER JOIN kartu_keluarga kk
        ON kk.id = t.kk_id

    INNER JOIN jenis_iuran ji
        ON ji.id = t.jenis_iuran_id

    INNER JOIN users u
        ON u.id = p.user_id

    WHERE p.id = ?

    LIMIT 1
");

$stmt->execute([
    $pembayaran_id
]);

$payment = $stmt->fetch(
    PDO::FETCH_ASSOC
);


/*
=========================================================
CEK DATA
=========================================================
*/

if (!$payment) {

    $_SESSION['verifikasi_error'] =
        'Data pembayaran tidak ditemukan.';

    header(
        'Location: ' . $verifikasi_url
    );

    exit;
}


/*
=========================================================
FORMAT DATA WARGA
=========================================================
*/

$nama_warga = trim(
    (string) ($payment['nama_warga'] ?? '')
);

if ($nama_warga === '') {
    $nama_warga = $payment['username'] ?? 'Warga';
}

$nama_warga_initial = strtoupper(
    substr(
        trim($nama_warga),
        0,
        1
    )
);

if ($nama_warga_initial === '') {
    $nama_warga_initial = '?';
}


/*
=========================================================
FORMAT DATA
=========================================================
*/

$periode_label = format_periode(
    $payment['periode']
);

$tanggal_bayar = format_tanggal(
    $payment['tanggal_pembayaran']
);

$tanggal_upload = format_tanggal(
    $payment['pembayaran_created_at']
);


/*
=========================================================
BUKTI PEMBAYARAN
=========================================================
*/

$bukti_file = '';

if (!empty($payment['bukti_pembayaran'])) {
    $bukti_file = basename(
        $payment['bukti_pembayaran']
    );
}


/*
=========================================================
STATUS
=========================================================
*/

$status_verifikasi =
    $payment['status_verifikasi'];

$status_label = 'Menunggu Verifikasi';

$status_class = 'status-menunggu';

if ($status_verifikasi === 'DISETUJUI') {

    $status_label = 'Disetujui';
    $status_class = 'status-disetujui';
} elseif ($status_verifikasi === 'DITOLAK') {

    $status_label = 'Ditolak';
    $status_class = 'status-ditolak';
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
        Detail Verifikasi Pembayaran - SIWARGA
    </title>

    <link
        rel="stylesheet"
        href="../../ASSETS/dashboard.css">

    <style>
        /*
        =====================================================
        TOPBAR
        =====================================================
        */

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }

        .topbar-left {
            display: flex;
            align-items: center;
            min-width: 0;
        }

        .topbar-user {
            display: flex;
            align-items: center;
            gap: 11px;
            min-width: 0;
            padding: 6px 10px 6px 6px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            background: #ffffff;
            box-sizing: border-box;
        }

        .topbar-user .user-avatar {
            width: 38px;
            height: 38px;
            min-width: 38px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #0f766e;
            color: #ffffff;
            font-size: 14px;
            font-weight: 800;
            line-height: 1;
        }

        .topbar-user .user-info {
            display: flex;
            flex-direction: column;
            justify-content: center;
            min-width: 0;
            line-height: 1.25;
        }

        .topbar-user .user-info strong {
            display: block;
            margin: 0;
            color: #0f172a;
            font-size: 13px;
            font-weight: 700;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .topbar-user .user-info span {
            display: block;
            margin-top: 3px;
            color: #64748b;
            font-size: 11px;
            font-weight: 500;
            white-space: nowrap;
        }


        /*
        =====================================================
        MENU TOGGLE
        =====================================================
        */

        .menu-toggle {
            width: 40px;
            height: 40px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: #ffffff;
            color: #334155;
            font-size: 20px;
            line-height: 1;
            cursor: pointer;
            transition: 0.2s ease;
        }

        .menu-toggle:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
        }


        /*
        =====================================================
        PAGE
        =====================================================
        */

        .verifikasi-detail-page {
            width: 100%;
        }


        /*
        =====================================================
        HEADER
        =====================================================
        */

        .verifikasi-detail-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
            margin-bottom: 24px;
        }

        .verifikasi-detail-header h1 {
            margin: 0 0 6px;
            font-size: 26px;
            color: #0f172a;
        }

        .verifikasi-detail-header p {
            margin: 0;
            color: #64748b;
            font-size: 14px;
        }

        .verifikasi-back {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 42px;
            padding: 0 16px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: #ffffff;
            color: #334155;
            text-decoration: none;
            font-size: 14px;
            font-weight: 700;
            transition: 0.2s ease;
            white-space: nowrap;
        }

        .verifikasi-back:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
        }


        /*
        =====================================================
        ALERT
        =====================================================
        */

        .verifikasi-alert {
            margin-bottom: 20px;
            padding: 14px 16px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
        }

        .verifikasi-alert-success {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        .verifikasi-alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }


        /*
        =====================================================
        DETAIL GRID
        =====================================================
        */

        .verifikasi-detail-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 380px;
            gap: 20px;
            align-items: start;
        }


        /*
        =====================================================
        CARD
        =====================================================
        */

        .verifikasi-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            padding: 22px;
            box-shadow:
                0 4px 14px rgba(15, 23, 42, 0.04);
        }

        .verifikasi-card-title {
            margin: 0 0 20px;
            color: #0f172a;
            font-size: 18px;
            font-weight: 700;
        }


        /*
        =====================================================
        PROFILE
        =====================================================
        */

        .verifikasi-profile {
            display: flex;
            align-items: center;
            gap: 14px;
            padding-bottom: 20px;
            margin-bottom: 20px;
            border-bottom: 1px solid #e5e7eb;
        }

        .verifikasi-avatar {
            width: 56px;
            height: 56px;
            min-width: 56px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #ccfbf1;
            color: #0f766e;
            font-size: 20px;
            font-weight: 800;
        }

        .verifikasi-profile strong {
            display: block;
            color: #0f172a;
            font-size: 17px;
            line-height: 1.3;
        }

        .verifikasi-profile span {
            display: block;
            margin-top: 5px;
            color: #64748b;
            font-size: 13px;
        }


        /*
        =====================================================
        INFO
        =====================================================
        */

        .verifikasi-info {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }

        .verifikasi-info-item {
            padding: 15px;
            border-radius: 12px;
            background: #f8fafc;
            border: 1px solid #f1f5f9;
        }

        .verifikasi-info-label {
            display: block;
            margin-bottom: 7px;
            color: #64748b;
            font-size: 12px;
            font-weight: 600;
        }

        .verifikasi-info-value {
            display: block;
            color: #0f172a;
            font-size: 14px;
            font-weight: 700;
            line-height: 1.5;
            word-break: break-word;
        }


        /*
        =====================================================
        NOMINAL
        =====================================================
        */

        .verifikasi-nominal {
            color: #0f766e;
            font-size: 20px;
            font-weight: 800;
        }


        /*
        =====================================================
        STATUS
        =====================================================
        */

        .verifikasi-status {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 7px 11px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 800;
        }

        .status-menunggu {
            background: #fef3c7;
            color: #92400e;
        }

        .status-disetujui {
            background: #dcfce7;
            color: #166534;
        }

        .status-ditolak {
            background: #fee2e2;
            color: #991b1b;
        }


        /*
        =====================================================
        BUKTI PEMBAYARAN
        =====================================================
        */

        .verifikasi-bukti {
            border: 1px dashed #cbd5e1;
            border-radius: 14px;
            padding: 20px;
            background: #f8fafc;
            text-align: center;
        }

        .verifikasi-bukti-icon {
            width: 58px;
            height: 58px;
            margin: 0 auto 12px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e0f2fe;
            font-size: 28px;
        }

        .verifikasi-bukti-name {
            margin-bottom: 15px;
            color: #334155;
            font-size: 13px;
            font-weight: 600;
            line-height: 1.5;
            word-break: break-all;
        }

        .verifikasi-bukti-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            min-height: 44px;
            box-sizing: border-box;
            padding: 0 16px;
            border-radius: 10px;
            background: #0f766e;
            color: #ffffff;
            text-decoration: none;
            font-size: 14px;
            font-weight: 700;
            transition: 0.2s ease;
        }

        .verifikasi-bukti-button:hover {
            background: #115e59;
        }


        /*
        =====================================================
        FORM
        =====================================================
        */

        .verifikasi-form {
            margin-top: 20px;
        }

        .verifikasi-form label {
            display: block;
            margin-bottom: 8px;
            color: #334155;
            font-size: 13px;
            font-weight: 700;
        }

        .verifikasi-form textarea {
            width: 100%;
            min-height: 115px;
            box-sizing: border-box;
            resize: vertical;
            padding: 12px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            outline: none;
            background: #ffffff;
            color: #0f172a;
            font-family: inherit;
            font-size: 14px;
            line-height: 1.5;
            transition: 0.2s ease;
        }

        .verifikasi-form textarea:focus {
            border-color: #0f766e;
            box-shadow:
                0 0 0 3px rgba(15, 118, 110, 0.10);
        }

        .verifikasi-form textarea::placeholder {
            color: #94a3b8;
        }


        /*
        =====================================================
        ACTION BUTTON
        =====================================================
        */

        .verifikasi-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-top: 12px;
        }

        .verifikasi-btn {
            width: 100%;
            min-height: 44px;
            border: 0;
            border-radius: 10px;
            padding: 0 16px;
            font-family: inherit;
            font-size: 14px;
            font-weight: 800;
            cursor: pointer;
            transition: 0.2s ease;
        }

        .verifikasi-btn-approve {
            background: #0f766e;
            color: #ffffff;
        }

        .verifikasi-btn-approve:hover {
            background: #115e59;
        }

        .verifikasi-btn-reject {
            background: #dc2626;
            color: #ffffff;
        }

        .verifikasi-btn-reject:hover {
            background: #b91c1c;
        }


        /*
        =====================================================
        CATATAN
        =====================================================
        */

        .verifikasi-catatan-lama {
            margin-top: 18px;
            padding: 15px;
            border-radius: 12px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
        }

        .verifikasi-catatan-lama strong {
            display: block;
            margin-bottom: 7px;
            color: #334155;
            font-size: 13px;
        }

        .verifikasi-catatan-lama p {
            margin: 0;
            color: #64748b;
            font-size: 14px;
            line-height: 1.6;
            white-space: pre-wrap;
            word-break: break-word;
        }


        /*
        =====================================================
        STATUS SELESAI
        =====================================================
        */

        .verifikasi-selesai {
            margin-top: 18px;
            padding: 14px;
            border-radius: 12px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
        }

        .verifikasi-selesai-title {
            margin-bottom: 5px;
            color: #334155;
            font-size: 13px;
            font-weight: 800;
        }

        .verifikasi-selesai-text {
            color: #64748b;
            font-size: 13px;
            line-height: 1.5;
        }


        /*
        =====================================================
        RESPONSIVE
        =====================================================
        */

        @media (max-width: 1000px) {

            .verifikasi-detail-grid {
                grid-template-columns: 1fr;
            }

        }


        @media (max-width: 700px) {

            .verifikasi-detail-header {
                flex-direction: column;
                align-items: stretch;
            }

            .verifikasi-back {
                width: 100%;
                box-sizing: border-box;
            }

            .verifikasi-info {
                grid-template-columns: 1fr;
            }

            .verifikasi-actions {
                grid-template-columns: 1fr;
            }

        }


        @media (max-width: 600px) {

            .topbar {
                gap: 10px;
            }

            .topbar-user {
                padding: 4px 7px 4px 4px;
                gap: 8px;
                border-radius: 10px;
            }

            .topbar-user .user-avatar {
                width: 34px;
                height: 34px;
                min-width: 34px;
                font-size: 13px;
            }

            .topbar-user .user-info strong {
                max-width: 110px;
                font-size: 12px;
            }

            .topbar-user .user-info span {
                font-size: 10px;
            }

            .menu-toggle {
                width: 38px;
                height: 38px;
            }

        }


        @media (max-width: 480px) {

            .verifikasi-card {
                padding: 17px;
                border-radius: 13px;
            }

            .verifikasi-detail-header h1 {
                font-size: 22px;
            }

            .verifikasi-profile {
                align-items: flex-start;
            }

            .verifikasi-avatar {
                width: 48px;
                height: 48px;
                min-width: 48px;
            }

        }
    </style>

</head>


<body>


    <div class="layout">


        <!-- =====================================================
         SIDEBAR
         ===================================================== -->

        <aside
            class="sidebar"
            id="sidebar">

            <div class="sidebar-header">

                <div class="brand">
                    🏘️ SIWARGA
                </div>

            </div>


            <nav class="sidebar-nav">

                <a
                    href="<?= e($dashboard_url) ?>"
                    class="nav-item">
                    📊 Dashboard
                </a>


                <a
                    href="<?= e($data_warga_url) ?>"
                    class="nav-item">
                    👪 Data Warga
                </a>


                <a
                    href="<?= e($iuran_url) ?>"
                    class="nav-item active">
                    💰 Iuran Warga
                </a>


                <a
                    href="<?= e($verifikasi_url) ?>"
                    class="nav-item">
                    💳 Verifikasi Pembayaran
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


                <a
                    href="<?= e($manajemen_user_url) ?>"
                    class="nav-item">
                    ⚙️ Manajemen Pengguna
                </a>


                <a
                    href="<?= e($logout_url) ?>"
                    class="nav-item">
                    🚪 Logout
                </a>

            </nav>

        </aside>


        <div
            class="overlay"
            id="overlay"></div>


        <!-- =====================================================
         MAIN
         ===================================================== -->

        <div class="main">


            <!-- =================================================
             TOPBAR
             ================================================= -->

            <header class="topbar">

                <div class="topbar-left">

                    <button
                        type="button"
                        class="menu-toggle"
                        id="menuToggle"
                        aria-label="Buka menu">
                        ☰
                    </button>

                </div>


                <div class="topbar-user">

                    <div class="user-avatar">
                        <?= e($avatar_initial) ?>
                    </div>

                    <div class="user-info">

                        <strong>
                            <?= e($username) ?>
                        </strong>

                        <span>
                            <?= e(
                                ucwords(
                                    str_replace(
                                        '_',
                                        ' ',
                                        $role
                                    )
                                )
                            ) ?>
                        </span>

                    </div>

                </div>

            </header>


            <!-- =================================================
             CONTENT
             ================================================= -->

            <main class="content">

                <div class="verifikasi-detail-page">


                    <div class="verifikasi-detail-header">

                        <div>

                            <h1>
                                Detail Verifikasi Pembayaran
                            </h1>

                            <p>
                                Periksa informasi dan bukti pembayaran warga sebelum melakukan verifikasi.
                            </p>

                        </div>


                        <a
                            href="<?= e($verifikasi_url) ?>"
                            class="verifikasi-back">
                            ← Kembali
                        </a>

                    </div>


                    <?php if ($success_message): ?>

                        <div class="verifikasi-alert verifikasi-alert-success">
                            <?= e($success_message) ?>
                        </div>

                    <?php endif; ?>


                    <?php if ($error_message): ?>

                        <div class="verifikasi-alert verifikasi-alert-error">
                            <?= e($error_message) ?>
                        </div>

                    <?php endif; ?>


                    <div class="verifikasi-detail-grid">


                        <!-- =================================================
                         INFORMASI PEMBAYARAN
                         ================================================= -->

                        <div class="verifikasi-card">

                            <h2 class="verifikasi-card-title">
                                Informasi Pembayaran
                            </h2>


                            <div class="verifikasi-profile">

                                <div class="verifikasi-avatar">
                                    <?= e($nama_warga_initial) ?>
                                </div>


                                <div>

                                    <strong>
                                        <?= e($nama_warga) ?>
                                    </strong>

                                    <span>
                                        No. KK:
                                        <?= e($payment['no_kk'] ?: '-') ?>
                                    </span>

                                </div>

                            </div>


                            <div class="verifikasi-info">


                                <div class="verifikasi-info-item">

                                    <span class="verifikasi-info-label">
                                        Jenis Iuran
                                    </span>

                                    <span class="verifikasi-info-value">
                                        <?= e($payment['jenis_iuran']) ?>
                                    </span>

                                </div>


                                <div class="verifikasi-info-item">

                                    <span class="verifikasi-info-label">
                                        Periode
                                    </span>

                                    <span class="verifikasi-info-value">
                                        <?= e($periode_label) ?>
                                    </span>

                                </div>


                                <div class="verifikasi-info-item">

                                    <span class="verifikasi-info-label">
                                        Nominal Tagihan
                                    </span>

                                    <span class="verifikasi-info-value">
                                        <?= e(
                                            rupiah(
                                                $payment['nominal_tagihan']
                                            )
                                        ) ?>
                                    </span>

                                </div>


                                <div class="verifikasi-info-item">

                                    <span class="verifikasi-info-label">
                                        Nominal Pembayaran
                                    </span>

                                    <span class="verifikasi-info-value verifikasi-nominal">
                                        <?= e(
                                            rupiah(
                                                $payment['nominal_pembayaran']
                                            )
                                        ) ?>
                                    </span>

                                </div>


                                <div class="verifikasi-info-item">

                                    <span class="verifikasi-info-label">
                                        Tanggal Pembayaran
                                    </span>

                                    <span class="verifikasi-info-value">
                                        <?= e($tanggal_bayar) ?>
                                    </span>

                                </div>


                                <div class="verifikasi-info-item">

                                    <span class="verifikasi-info-label">
                                        Tanggal Upload
                                    </span>

                                    <span class="verifikasi-info-value">
                                        <?= e($tanggal_upload) ?>
                                    </span>

                                </div>


                                <div class="verifikasi-info-item">

                                    <span class="verifikasi-info-label">
                                        Alamat
                                    </span>

                                    <span class="verifikasi-info-value">
                                        <?= e(
                                            $payment['alamat']
                                                ?: '-'
                                        ) ?>
                                    </span>

                                </div>


                                <div class="verifikasi-info-item">

                                    <span class="verifikasi-info-label">
                                        Blok
                                    </span>

                                    <span class="verifikasi-info-value">
                                        <?= e(
                                            $payment['blok']
                                                ?: '-'
                                        ) ?>
                                    </span>

                                </div>


                                <div class="verifikasi-info-item">

                                    <span class="verifikasi-info-label">
                                        Status Pembayaran
                                    </span>

                                    <span class="verifikasi-info-value">

                                        <span
                                            class="verifikasi-status <?= e($status_class) ?>">
                                            <?= e($status_label) ?>
                                        </span>

                                    </span>

                                </div>


                            </div>

                        </div>


                        <!-- =================================================
                         KANAN
                         ================================================= -->

                        <div>


                            <div class="verifikasi-card">

                                <h2 class="verifikasi-card-title">
                                    Bukti Pembayaran
                                </h2>


                                <div class="verifikasi-bukti">

                                    <div class="verifikasi-bukti-icon">
                                        📄
                                    </div>


                                    <?php if ($bukti_file): ?>

                                        <div class="verifikasi-bukti-name">
                                            <?= e($bukti_file) ?>
                                        </div>


                                        <a
                                            href="<?= e(
                                                        url(
                                                            '/PAGES/ADMIN/lihat_bukti_pembayaran.php?id='
                                                                . (int) $payment['pembayaran_id']
                                                        )
                                                    ) ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="verifikasi-bukti-button">
                                            👁️ Lihat Bukti Pembayaran
                                        </a>

                                    <?php else: ?>

                                        <div class="verifikasi-bukti-name">
                                            Bukti pembayaran tidak tersedia.
                                        </div>

                                    <?php endif; ?>

                                </div>


                                <?php if (
                                    $payment['status_verifikasi']
                                    === 'MENUNGGU'
                                ): ?>


                                    <form
                                        method="POST"
                                        class="verifikasi-form">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e($csrf_token) ?>">


                                        <input
                                            type="hidden"
                                            name="pembayaran_id"
                                            value="<?= (int) $payment['pembayaran_id'] ?>">


                                        <label for="catatan">
                                            Catatan Verifikasi
                                        </label>


                                        <textarea
                                            name="catatan"
                                            id="catatan"
                                            maxlength="500"
                                            placeholder="Isi catatan jika diperlukan. Jika pembayaran ditolak, catatan wajib diisi."></textarea>


                                        <div class="verifikasi-actions">

                                            <button
                                                type="submit"
                                                name="aksi"
                                                value="setujui"
                                                class="verifikasi-btn verifikasi-btn-approve"
                                                onclick="return confirm('Yakin ingin menyetujui pembayaran ini?');">
                                                ✓ Setujui
                                            </button>


                                            <button
                                                type="submit"
                                                name="aksi"
                                                value="tolak"
                                                class="verifikasi-btn verifikasi-btn-reject"
                                                onclick="return confirm('Yakin ingin menolak pembayaran ini? Catatan penolakan wajib diisi.');">
                                                ✕ Tolak
                                            </button>

                                        </div>

                                    </form>


                                <?php else: ?>


                                    <div class="verifikasi-selesai">

                                        <div class="verifikasi-selesai-title">
                                            Verifikasi Selesai
                                        </div>

                                        <div class="verifikasi-selesai-text">

                                            Pembayaran ini sudah diproses dengan status
                                            <strong>
                                                <?= e($status_label) ?>
                                            </strong>.

                                        </div>

                                    </div>


                                    <?php if (!empty($payment['catatan'])): ?>

                                        <div class="verifikasi-catatan-lama">

                                            <strong>
                                                Catatan Verifikasi
                                            </strong>

                                            <p>
                                                <?= e($payment['catatan']) ?>
                                            </p>

                                        </div>

                                    <?php endif; ?>


                                <?php endif; ?>


                            </div>

                        </div>


                    </div>

                </div>

            </main>

        </div>

    </div>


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
    </script>


</body>

</html>