<?php

/*
============================================================
IURAN WARGA - SIWARGA
============================================================
Lokasi:
PAGES/ADMIN/iuran.php

Role:
admin, super_admin

CATATAN:
- Desain mengikuti Dashboard Admin.
- Icon menggunakan emoji seperti dashboard.php.
- Menggunakan ../../ASSETS/dashboard.css
- Backend tagihan dipertahankan.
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

$user_id  = (int) ($_SESSION['user_id'] ?? 0);
$username = $_SESSION['username'] ?? 'Admin';
$role     = $_SESSION['role'] ?? 'admin';


/*
============================================================
HELPER
============================================================
*/

function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


function inisial($nama): string
{
    $nama = trim((string) $nama);

    if ($nama === '') {
        return 'A';
    }

    $kata = preg_split('/\s+/', $nama);

    $hasil = strtoupper(
        substr($kata[0], 0, 1)
    );

    if (count($kata) > 1) {

        $terakhir = end($kata);

        $hasil .= strtoupper(
            substr($terakhir, 0, 1)
        );
    }

    return $hasil;
}


function rupiah($nominal): string
{
    return 'Rp ' . number_format(
        (float) $nominal,
        0,
        ',',
        '.'
    );
}


function format_periode($periode): string
{
    if (
        !preg_match(
            '/^(\d{4})-(\d{2})$/',
            (string) $periode,
            $match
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

    return ($bulan[$match[2]] ?? $match[2])
        . ' '
        . $match[1];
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
    INNER JOIN roles r
        ON r.id = u.role_id
    WHERE u.id = ?
    LIMIT 1
");

$stmtUser->execute([
    $user_id
]);

$user = $stmtUser->fetch(
    PDO::FETCH_ASSOC
);


if (!$user) {

    keluar();

    redirect(LOGIN_PATH);

    exit;
}


$nama_user = $user['username']
    ?: $username;

$avatar = inisial(
    $nama_user
);


/*
============================================================
CSRF TOKEN
============================================================
*/

if (
    empty($_SESSION['csrf_token'])
) {

    $_SESSION['csrf_token'] =
        bin2hex(
            random_bytes(32)
        );
}

$csrf_token =
    $_SESSION['csrf_token'];


/*
============================================================
FLASH MESSAGE
============================================================
*/

$flash_success =
    $_SESSION['flash_success']
    ?? '';

$flash_error =
    $_SESSION['flash_error']
    ?? '';

unset(
    $_SESSION['flash_success'],
    $_SESSION['flash_error']
);


/*
============================================================
URL
============================================================
*/

$dashboard_url = url(
    '/PAGES/ADMIN/dashboard.php'
);

$data_warga_url = url(
    '/PAGES/ADMIN/data-warga.php'
);

$manajemen_user_url = url(
    '/PAGES/ADMIN/manajemen-pengguna.php'
);

$iuran_url = url(
    '/PAGES/ADMIN/iuran.php'
);

$verifikasi_url = url(
    '/PAGES/ADMIN/verifikasi_pembayaran.php'
);

$logout_url = url(
    LOGOUT_PATH
);


/*
============================================================
POST ACTION
============================================================
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /*
    ========================================================
    CEK CSRF
    ========================================================
    */

    $csrf_post =
        $_POST['csrf_token']
        ?? '';

    if (
        empty($csrf_post) ||
        !hash_equals(
            $_SESSION['csrf_token'],
            $csrf_post
        )
    ) {

        $_SESSION['flash_error'] =
            'Token keamanan tidak valid. Silakan coba lagi.';

        header(
            'Location: ' . $iuran_url
        );

        exit;
    }


    $aksi =
        $_POST['aksi']
        ?? '';


    /*
    ========================================================
    TAMBAH TAGIHAN
    ========================================================
    */

    if (
        $aksi === 'tambah_tagihan'
    ) {

        $kk_id =
            (int) (
                $_POST['kk_id']
                ?? 0
            );

        $jenis_iuran_id =
            (int) (
                $_POST['jenis_iuran_id']
                ?? 0
            );

        $periode =
            trim(
                $_POST['periode']
                    ?? ''
            );

        $nominal_raw =
            trim(
                $_POST['nominal']
                    ?? ''
            );


        /*
        ----------------------------------------------------
        VALIDASI DASAR
        ----------------------------------------------------
        */

        if ($kk_id <= 0) {

            $_SESSION['flash_error'] =
                'Kartu Keluarga wajib dipilih.';

            header(
                'Location: ' . $iuran_url
            );

            exit;
        }


        if ($jenis_iuran_id <= 0) {

            $_SESSION['flash_error'] =
                'Jenis iuran wajib dipilih.';

            header(
                'Location: ' . $iuran_url
            );

            exit;
        }


        if (
            !preg_match(
                '/^\d{4}-(0[1-9]|1[0-2])$/',
                $periode
            )
        ) {

            $_SESSION['flash_error'] =
                'Periode iuran tidak valid.';

            header(
                'Location: ' . $iuran_url
            );

            exit;
        }


        if (
            $nominal_raw === '' ||
            !is_numeric($nominal_raw)
        ) {

            $_SESSION['flash_error'] =
                'Nominal iuran tidak valid.';

            header(
                'Location: ' . $iuran_url
            );

            exit;
        }


        $nominal =
            (float) $nominal_raw;


        if ($nominal <= 0) {

            $_SESSION['flash_error'] =
                'Nominal iuran harus lebih dari Rp 0.';

            header(
                'Location: ' . $iuran_url
            );

            exit;
        }


        /*
        ----------------------------------------------------
        CEK KK
        ----------------------------------------------------
        */

        $stmtKK =
            $pdo->prepare("
                SELECT id
                FROM kartu_keluarga
                WHERE id = ?
                LIMIT 1
            ");

        $stmtKK->execute([
            $kk_id
        ]);

        if (!$stmtKK->fetchColumn()) {

            $_SESSION['flash_error'] =
                'Data Kartu Keluarga tidak ditemukan.';

            header(
                'Location: ' . $iuran_url
            );

            exit;
        }


        /*
        ----------------------------------------------------
        CEK JENIS IURAN AKTIF
        ----------------------------------------------------
        */

        $stmtJenis =
            $pdo->prepare("
                SELECT
                    id,
                    nominal_default
                FROM jenis_iuran
                WHERE id = ?
                  AND is_active = 1
                LIMIT 1
            ");

        $stmtJenis->execute([
            $jenis_iuran_id
        ]);

        $jenis =
            $stmtJenis->fetch(
                PDO::FETCH_ASSOC
            );


        if (!$jenis) {

            $_SESSION['flash_error'] =
                'Jenis iuran tidak ditemukan atau sudah tidak aktif.';

            header(
                'Location: ' . $iuran_url
            );

            exit;
        }


        /*
        ----------------------------------------------------
        CEK DUPLIKAT
        ----------------------------------------------------
        */

        $stmtDuplicate =
            $pdo->prepare("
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

            $_SESSION['flash_error'] =
                'Tagihan untuk KK, jenis iuran, dan periode tersebut sudah ada.';

            header(
                'Location: ' . $iuran_url
            );

            exit;
        }


        /*
        ----------------------------------------------------
        INSERT TAGIHAN
        ----------------------------------------------------
        */

        try {

            $stmtInsert =
                $pdo->prepare("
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


            $_SESSION['flash_success'] =
                'Tagihan iuran berhasil ditambahkan.';
        } catch (
            PDOException $e
        ) {

            $_SESSION['flash_error'] =
                'Tagihan gagal ditambahkan. Silakan coba lagi.';
        }


        header(
            'Location: ' . $iuran_url
        );

        exit;
    }


    /*
    ========================================================
    HAPUS TAGIHAN
    ========================================================
    */

    if (
        $aksi === 'hapus_tagihan'
    ) {

        $tagihan_id =
            (int) (
                $_POST['tagihan_id']
                ?? 0
            );


        if ($tagihan_id <= 0) {

            $_SESSION['flash_error'] =
                'ID tagihan tidak valid.';

            header(
                'Location: ' . $iuran_url
            );

            exit;
        }


        /*
        ----------------------------------------------------
        CEK PEMBAYARAN
        ----------------------------------------------------
        */

        $stmtPayment =
            $pdo->prepare("
                SELECT COUNT(*)
                FROM pembayaran_iuran
                WHERE tagihan_id = ?
            ");

        $stmtPayment->execute([
            $tagihan_id
        ]);

        $jumlah_payment =
            (int) $stmtPayment->fetchColumn();


        if ($jumlah_payment > 0) {

            $_SESSION['flash_error'] =
                'Tagihan tidak dapat dihapus karena sudah memiliki data pembayaran.';

            header(
                'Location: ' . $iuran_url
            );

            exit;
        }


        /*
        ----------------------------------------------------
        HAPUS
        ----------------------------------------------------
        */

        try {

            $stmtDelete =
                $pdo->prepare("
                    DELETE FROM tagihan_iuran
                    WHERE id = ?
                    LIMIT 1
                ");

            $stmtDelete->execute([
                $tagihan_id
            ]);


            if (
                $stmtDelete->rowCount() > 0
            ) {

                $_SESSION['flash_success'] =
                    'Tagihan berhasil dihapus.';
            } else {

                $_SESSION['flash_error'] =
                    'Tagihan tidak ditemukan.';
            }
        } catch (
            PDOException $e
        ) {

            $_SESSION['flash_error'] =
                'Tagihan gagal dihapus.';
        }


        header(
            'Location: ' . $iuran_url
        );

        exit;
    }
}


/*
============================================================
AMBIL DATA KARTU KELUARGA
============================================================
*/

$stmtKKList =
    $pdo->query("
        SELECT
            id,
            no_kk,
            alamat,
            blok
        FROM kartu_keluarga
        ORDER BY no_kk ASC
    ");

$data_kk =
    $stmtKKList->fetchAll(
        PDO::FETCH_ASSOC
    );


/*
============================================================
AMBIL JENIS IURAN AKTIF
============================================================
*/

$stmtJenisList =
    $pdo->query("
        SELECT
            id,
            nama,
            nominal_default
        FROM jenis_iuran
        WHERE is_active = 1
        ORDER BY nama ASC
    ");

$jenis_iuran =
    $stmtJenisList->fetchAll(
        PDO::FETCH_ASSOC
    );


/*
============================================================
FILTER
============================================================
*/

$periode_filter =
    trim(
        $_GET['periode']
            ?? ''
    );


if (
    $periode_filter !== '' &&
    !preg_match(
        '/^\d{4}-(0[1-9]|1[0-2])$/',
        $periode_filter
    )
) {

    $periode_filter = '';
}


$status_filter =
    trim(
        $_GET['status']
            ?? ''
    );


$status_valid = [
    '',
    'BELUM_LUNAS',
    'MENUNGGU_VERIFIKASI',
    'LUNAS',
    'DITOLAK'
];


if (
    !in_array(
        $status_filter,
        $status_valid,
        true
    )
) {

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

    INNER JOIN kartu_keluarga kk
        ON kk.id = t.kk_id

    INNER JOIN jenis_iuran ji
        ON ji.id = t.jenis_iuran_id

    WHERE 1 = 1
";


$params = [];


if (
    $periode_filter !== ''
) {

    $sql .= "
        AND t.periode = ?
    ";

    $params[] =
        $periode_filter;
}


if (
    $status_filter !== ''
) {

    $sql .= "
        AND t.status = ?
    ";

    $params[] =
        $status_filter;
}


$sql .= "
    ORDER BY
        t.periode DESC,
        t.id DESC
";


$stmtTagihan =
    $pdo->prepare($sql);

$stmtTagihan->execute(
    $params
);


$data_tagihan =
    $stmtTagihan->fetchAll(
        PDO::FETCH_ASSOC
    );


/*
============================================================
STATISTIK
============================================================
*/

$total_tagihan =
    count($data_tagihan);

$total_nominal =
    0;

$jumlah_belum_lunas =
    0;

$nominal_belum_lunas =
    0;

$jumlah_menunggu =
    0;

$nominal_menunggu =
    0;

$jumlah_lunas =
    0;

$nominal_lunas =
    0;

$jumlah_ditolak =
    0;

$nominal_ditolak =
    0;


foreach (
    $data_tagihan
    as $item
) {

    $nominal_item =
        (float) $item['nominal'];

    $total_nominal +=
        $nominal_item;


    switch ($item['status']) {

        case 'BELUM_LUNAS':

            $jumlah_belum_lunas++;

            $nominal_belum_lunas +=
                $nominal_item;

            break;


        case 'MENUNGGU_VERIFIKASI':

            $jumlah_menunggu++;

            $nominal_menunggu +=
                $nominal_item;

            break;


        case 'LUNAS':

            $jumlah_lunas++;

            $nominal_lunas +=
                $nominal_item;

            break;


        case 'DITOLAK':

            $jumlah_ditolak++;

            $nominal_ditolak +=
                $nominal_item;

            break;
    }
}


/*
============================================================
JUMLAH PEMBAYARAN MENUNGGU GLOBAL
Untuk badge notifikasi admin.
============================================================
*/

$stmtPending =
    $pdo->query("
        SELECT
            COUNT(*) AS jumlah,
            COALESCE(
                SUM(nominal),
                0
            ) AS total_nominal
        FROM pembayaran_iuran
        WHERE status_verifikasi = 'MENUNGGU'
    ");

$pending =
    $stmtPending->fetch(
        PDO::FETCH_ASSOC
    );


$pending_count =
    (int) (
        $pending['jumlah']
        ?? 0
    );


$pending_total =
    (float) (
        $pending['total_nominal']
        ?? 0
    );

?>
<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Iuran Warga — SIWARGA
    </title>


    <!-- CSS DASHBOARD UTAMA -->

    <link
        rel="stylesheet"
        href="../../ASSETS/dashboard.css">


    <style>
        /*
        ====================================================
        IURAN PAGE
        ====================================================
        */

        .iuran-page {
            width: 100%;
        }


        /*
        ====================================================
        FLASH
        ====================================================
        */

        .iuran-alert {
            padding: 13px 16px;
            border-radius: 10px;
            margin-bottom: 18px;
            font-size: 13px;
            font-weight: 600;
        }

        .iuran-alert-success {
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
        }

        .iuran-alert-error {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }


        /*
        ====================================================
        STAT GRID
        ====================================================
        */

        .iuran-stats-grid {
            display: grid;
            grid-template-columns:
                repeat(4, minmax(0, 1fr));

            gap: 16px;

            margin-bottom: 20px;
        }


        .iuran-stat-card {
            background: #fff;

            border: 1px solid #e8ebf0;

            border-radius: 14px;

            padding: 18px;

            display: flex;

            align-items: flex-start;

            gap: 13px;
        }


        .iuran-stat-icon {
            width: 42px;
            height: 42px;

            min-width: 42px;

            border-radius: 11px;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 20px;
        }


        .iuran-icon-purple {
            background: #f3e8ff;
        }

        .iuran-icon-yellow {
            background: #fef3c7;
        }

        .iuran-icon-blue {
            background: #dbeafe;
        }

        .iuran-icon-green {
            background: #dcfce7;
        }


        .iuran-icon-red {
            background: #fee2e2;
        }


        .iuran-stat-info {
            min-width: 0;
        }


        .iuran-stat-label {
            margin: 0 0 5px;

            font-size: 12px;

            color: #64748b;
        }


        .iuran-stat-value {
            margin: 0;

            font-size: 22px;

            line-height: 1.2;

            color: #111827;
        }


        .iuran-stat-sub {
            margin: 5px 0 0;

            font-size: 11px;

            color: #94a3b8;
        }


        /*
        ====================================================
        TWO COLUMN FORM
        ====================================================
        */

        .iuran-top-grid {
            display: grid;

            grid-template-columns:
                minmax(0, 1fr) minmax(0, 1fr);

            gap: 20px;

            margin-bottom: 20px;
        }


        .iuran-panel {
            background: #fff;

            border: 1px solid #e8ebf0;

            border-radius: 14px;

            overflow: hidden;
        }


        .iuran-panel-header {
            padding: 17px 20px;

            border-bottom: 1px solid #eef0f4;

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 10px;
        }


        .iuran-panel-header h3 {
            margin: 0;

            font-size: 15px;

            color: #111827;
        }


        .iuran-panel-header p {
            margin: 4px 0 0;

            font-size: 11px;

            color: #94a3b8;
        }


        .iuran-panel-body {
            padding: 20px;
        }


        /*
        ====================================================
        FORM
        ====================================================
        */

        .iuran-form-group {
            margin-bottom: 15px;
        }


        .iuran-form-group:last-child {
            margin-bottom: 0;
        }


        .iuran-form-label {
            display: block;

            margin-bottom: 7px;

            font-size: 12px;

            font-weight: 600;

            color: #374151;
        }


        .iuran-form-control {
            width: 100%;

            box-sizing: border-box;

            padding: 10px 12px;

            border: 1px solid #dbe0e7;

            border-radius: 9px;

            background: #fff;

            color: #111827;

            font-size: 13px;

            outline: none;
        }


        .iuran-form-control:focus {
            border-color: #4f46e5;

            box-shadow:
                0 0 0 3px rgba(79, 70, 229, .08);
        }


        .iuran-form-row {
            display: grid;

            grid-template-columns:
                1fr 1fr;

            gap: 12px;
        }


        .iuran-button {
            display: inline-flex;

            align-items: center;

            justify-content: center;

            gap: 7px;

            border: 0;

            border-radius: 9px;

            padding: 10px 15px;

            font-size: 12px;

            font-weight: 700;

            cursor: pointer;

            text-decoration: none;
        }


        .iuran-button-primary {
            background: #4f46e5;

            color: #fff;
        }


        .iuran-button-primary:hover {
            background: #4338ca;
        }


        .iuran-button-secondary {
            background: #f1f5f9;

            color: #475569;

            border: 1px solid #e2e8f0;
        }


        .iuran-button-secondary:hover {
            background: #e2e8f0;
        }


        .iuran-button-danger {
            background: #fef2f2;

            color: #dc2626;

            border: 1px solid #fecaca;
        }


        .iuran-button-danger:hover {
            background: #fee2e2;
        }


        /*
        ====================================================
        FILTER
        ====================================================
        */

        .iuran-filter {
            display: grid;

            grid-template-columns:
                180px 220px auto;

            gap: 10px;

            align-items: end;
        }


        .iuran-filter-buttons {
            display: flex;

            gap: 8px;
        }


        /*
        ====================================================
        VERIFIKASI BUTTON
        ====================================================
        */

        .iuran-verifikasi-link {
            position: relative;

            display: inline-flex;

            align-items: center;

            gap: 7px;

            padding: 9px 13px;

            border-radius: 9px;

            background: #fff7ed;

            color: #c2410c;

            border: 1px solid #fed7aa;

            text-decoration: none;

            font-size: 12px;

            font-weight: 700;
        }


        .iuran-verifikasi-link:hover {
            background: #ffedd5;
        }


        .iuran-pending-badge {
            display: inline-flex;

            align-items: center;

            justify-content: center;

            min-width: 19px;

            height: 19px;

            padding: 0 5px;

            border-radius: 20px;

            background: #dc2626;

            color: #fff;

            font-size: 10px;

            font-weight: 700;
        }


        /*
        ====================================================
        TABLE
        ====================================================
        */

        .iuran-table-wrap {
            width: 100%;

            overflow-x: auto;
        }


        .iuran-table {
            width: 100%;

            border-collapse: collapse;

            min-width: 850px;
        }


        .iuran-table th {
            padding: 12px 14px;

            text-align: left;

            font-size: 11px;

            font-weight: 700;

            color: #64748b;

            background: #f8fafc;

            border-bottom: 1px solid #e5e7eb;

            white-space: nowrap;
        }


        .iuran-table td {
            padding: 13px 14px;

            font-size: 12px;

            color: #374151;

            border-bottom: 1px solid #eef0f4;

            vertical-align: middle;
        }


        .iuran-table tbody tr:hover {
            background: #fafbff;
        }


        .iuran-table-no {
            width: 45px;

            text-align: center;
        }


        .iuran-warga-name {
            font-weight: 700;

            color: #111827;

            margin-bottom: 3px;
        }


        .iuran-warga-kk {
            font-size: 10px;

            color: #94a3b8;
        }


        .iuran-nominal {
            font-weight: 700;

            color: #111827;

            white-space: nowrap;
        }


        .iuran-periode {
            font-weight: 600;

            color: #475569;

            white-space: nowrap;
        }


        /*
        ====================================================
        STATUS
        ====================================================
        */

        .iuran-status {
            display: inline-flex;

            align-items: center;

            padding: 5px 9px;

            border-radius: 20px;

            font-size: 10px;

            font-weight: 700;

            white-space: nowrap;
        }


        .iuran-status-belum {
            background: #fef3c7;

            color: #92400e;
        }


        .iuran-status-menunggu {
            background: #dbeafe;

            color: #1d4ed8;
        }


        .iuran-status-lunas {
            background: #dcfce7;

            color: #166534;
        }


        .iuran-status-ditolak {
            background: #fee2e2;

            color: #b91c1c;
        }


        /*
        ====================================================
        ACTION
        ====================================================
        */

        .iuran-actions {
            display: flex;

            align-items: center;

            gap: 6px;

            flex-wrap: wrap;
        }


        .iuran-action {
            display: inline-flex;

            align-items: center;

            justify-content: center;

            padding: 6px 9px;

            border-radius: 7px;

            text-decoration: none;

            font-size: 10px;

            font-weight: 700;
        }


        .iuran-action-check {
            background: #eef2ff;

            color: #4338ca;

            border: 1px solid #c7d2fe;
        }


        .iuran-action-check:hover {
            background: #e0e7ff;
        }


        .iuran-action-delete {
            background: #fef2f2;

            color: #dc2626;

            border: 1px solid #fecaca;

            cursor: pointer;
        }


        .iuran-action-delete:hover {
            background: #fee2e2;
        }


        /*
        ====================================================
        EMPTY
        ====================================================
        */

        .iuran-empty {
            padding: 45px 20px;

            text-align: center;

            color: #94a3b8;

            font-size: 13px;
        }


        .iuran-empty-icon {
            font-size: 30px;

            margin-bottom: 10px;
        }


        /*
        ====================================================
        RESPONSIVE
        ====================================================
        */

        @media (max-width: 1100px) {

            .iuran-stats-grid {
                grid-template-columns:
                    repeat(2, minmax(0, 1fr));
            }

            .iuran-top-grid {
                grid-template-columns: 1fr;
            }

        }


        @media (max-width: 768px) {

            .iuran-stats-grid {
                grid-template-columns: 1fr;
            }


            .iuran-filter {
                grid-template-columns: 1fr;
            }


            .iuran-filter-buttons {
                width: 100%;
            }


            .iuran-filter-buttons .iuran-button {
                flex: 1;
            }


            .iuran-form-row {
                grid-template-columns: 1fr;
            }


            .iuran-panel-header {
                align-items: flex-start;

                flex-direction: column;
            }

        }
    </style>

</head>


<body>

    <div class="layout">


        <!-- ====================================================
         SIDEBAR
         ==================================================== -->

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


                <!-- DASHBOARD -->

                <a
                    href="<?= e($dashboard_url) ?>"
                    class="nav-item">

                    <span>
                        📊
                    </span>

                    Dashboard

                </a>


                <!-- DATA WARGA -->

                <a
                    href="<?= e($data_warga_url) ?>"
                    class="nav-item">

                    <span>
                        👪
                    </span>

                    Data Warga

                </a>


                <!-- IURAN -->

                <a
                    href="<?= e($iuran_url) ?>"
                    class="nav-item active">

                    <span>
                        💰
                    </span>

                    Iuran Warga

                </a>


                <!-- KESEHATAN -->

                <a
                    href="#"
                    class="nav-item">

                    <span>
                        🩺
                    </span>

                    Cek Kesehatan

                </a>


                <!-- SAMPAH -->

                <a
                    href="#"
                    class="nav-item">

                    <span>
                        🗑️
                    </span>

                    Pembuangan Sampah

                </a>


                <!-- PENGADUAN -->

                <a
                    href="#"
                    class="nav-item">

                    <span>
                        📮
                    </span>

                    Pengaduan

                </a>


                <!-- PENGUMUMAN -->

                <a
                    href="#"
                    class="nav-item">

                    <span>
                        📢
                    </span>

                    Pengumuman

                </a>


                <!-- MANAJEMEN USER -->

                <a
                    href="<?= e($manajemen_user_url) ?>"
                    class="nav-item">

                    <span>
                        ⚙️
                    </span>

                    Manajemen Pengguna

                </a>


            </nav>


            <!-- LOGOUT -->

            <div class="sidebar-footer">

                <a
                    href="<?= e($logout_url) ?>"
                    class="nav-item logout">

                    <span>
                        🚪
                    </span>

                    Logout

                </a>

            </div>


        </aside>


        <!-- MOBILE OVERLAY -->

        <div
            class="overlay"
            id="overlay">
        </div>


        <!-- ====================================================
         MAIN
         ==================================================== -->

        <div class="main">


            <!-- ==================================================
             TOPBAR
             ================================================== -->

            <header class="topbar">


                <button
                    class="menu-toggle"
                    id="menuToggle"
                    aria-label="Buka menu">

                    ☰

                </button>


                <div class="topbar-title">

                    <h1>
                        Iuran Warga
                    </h1>

                    <p>
                        Kelola tagihan dan pembayaran iuran warga
                    </p>

                </div>


                <div class="topbar-user">

                    <span class="user-role">
                        <?= $role === 'super_admin'
                            ? 'Super Admin'
                            : 'Admin'
                        ?>
                    </span>


                    <div class="avatar">
                        <?= e($avatar) ?>
                    </div>


                    <span class="user-name">
                        <?= e($nama_user) ?>
                    </span>

                </div>


            </header>


            <!-- ==================================================
             CONTENT
             ================================================== -->

            <main class="content">


                <div class="iuran-page">


                    <!-- ==================================================
                     FLASH MESSAGE
                     ================================================== -->

                    <?php if ($flash_success !== ''): ?>

                        <div
                            class="iuran-alert iuran-alert-success">

                            ✓
                            <?= e($flash_success) ?>

                        </div>

                    <?php endif; ?>


                    <?php if ($flash_error !== ''): ?>

                        <div
                            class="iuran-alert iuran-alert-error">

                            ⚠
                            <?= e($flash_error) ?>

                        </div>

                    <?php endif; ?>


                    <!-- ==================================================
                     STATISTIK
                     ================================================== -->

                    <section class="iuran-stats-grid">


                        <!-- TOTAL TAGIHAN -->

                        <div class="iuran-stat-card">

                            <div
                                class="iuran-stat-icon iuran-icon-purple">

                                💰

                            </div>


                            <div class="iuran-stat-info">

                                <p class="iuran-stat-label">
                                    Total Tagihan
                                </p>

                                <h2 class="iuran-stat-value">
                                    <?= number_format(
                                        $total_tagihan
                                    ) ?>
                                </h2>

                                <p class="iuran-stat-sub">
                                    <?= rupiah(
                                        $total_nominal
                                    ) ?>
                                </p>

                            </div>

                        </div>


                        <!-- BELUM LUNAS -->

                        <div class="iuran-stat-card">

                            <div
                                class="iuran-stat-icon iuran-icon-yellow">

                                ⏳

                            </div>


                            <div class="iuran-stat-info">

                                <p class="iuran-stat-label">
                                    Belum Lunas
                                </p>

                                <h2 class="iuran-stat-value">
                                    <?= number_format(
                                        $jumlah_belum_lunas
                                    ) ?>
                                </h2>

                                <p class="iuran-stat-sub">
                                    <?= rupiah(
                                        $nominal_belum_lunas
                                    ) ?>
                                </p>

                            </div>

                        </div>


                        <!-- MENUNGGU -->

                        <div class="iuran-stat-card">

                            <div
                                class="iuran-stat-icon iuran-icon-blue">

                                🔎

                            </div>


                            <div class="iuran-stat-info">

                                <p class="iuran-stat-label">
                                    Menunggu Verifikasi
                                </p>

                                <h2 class="iuran-stat-value">
                                    <?= number_format(
                                        $jumlah_menunggu
                                    ) ?>
                                </h2>

                                <p class="iuran-stat-sub">
                                    <?= rupiah(
                                        $nominal_menunggu
                                    ) ?>
                                </p>

                            </div>

                        </div>


                        <!-- LUNAS -->

                        <div class="iuran-stat-card">

                            <div
                                class="iuran-stat-icon iuran-icon-green">

                                ✓

                            </div>


                            <div class="iuran-stat-info">

                                <p class="iuran-stat-label">
                                    Lunas
                                </p>

                                <h2 class="iuran-stat-value">
                                    <?= number_format(
                                        $jumlah_lunas
                                    ) ?>
                                </h2>

                                <p class="iuran-stat-sub">
                                    <?= rupiah(
                                        $nominal_lunas
                                    ) ?>
                                </p>

                            </div>

                        </div>


                    </section>


                    <!-- ==================================================
                     FORM + VERIFIKASI
                     ================================================== -->

                    <section class="iuran-top-grid">


                        <!-- TAMBAH TAGIHAN -->

                        <div class="iuran-panel">


                            <div class="iuran-panel-header">

                                <div>

                                    <h3>
                                        Tambah Tagihan Iuran
                                    </h3>

                                    <p>
                                        Buat tagihan baru untuk warga.
                                    </p>

                                </div>

                            </div>


                            <div class="iuran-panel-body">


                                <form
                                    method="POST"
                                    action="<?= e($iuran_url) ?>">


                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= e($csrf_token) ?>">


                                    <input
                                        type="hidden"
                                        name="aksi"
                                        value="tambah_tagihan">


                                    <!-- KK -->

                                    <div class="iuran-form-group">

                                        <label
                                            class="iuran-form-label"
                                            for="kk_id">

                                            Kartu Keluarga

                                        </label>


                                        <select
                                            class="iuran-form-control"
                                            name="kk_id"
                                            id="kk_id"
                                            required>

                                            <option
                                                value="">

                                                -- Pilih Kartu Keluarga --

                                            </option>


                                            <?php foreach (
                                                $data_kk
                                                as $kk
                                            ): ?>

                                                <option
                                                    value="<?= (int) $kk['id'] ?>">

                                                    <?= e(
                                                        $kk['no_kk']
                                                    ) ?>

                                                    —
                                                    <?= e(
                                                        $kk['alamat']
                                                            ?: '-'
                                                    ) ?>

                                                    <?php if (
                                                        !empty($kk['blok'])
                                                    ): ?>

                                                        —
                                                        Blok
                                                        <?= e(
                                                            $kk['blok']
                                                        ) ?>

                                                    <?php endif; ?>

                                                </option>

                                            <?php endforeach; ?>


                                        </select>

                                    </div>


                                    <!-- JENIS + PERIODE -->

                                    <div class="iuran-form-row">


                                        <div
                                            class="iuran-form-group">

                                            <label
                                                class="iuran-form-label"
                                                for="jenis_iuran_id">

                                                Jenis Iuran

                                            </label>


                                            <select
                                                class="iuran-form-control"
                                                name="jenis_iuran_id"
                                                id="jenis_iuran_id"
                                                required>

                                                <option
                                                    value="">

                                                    -- Pilih Jenis --

                                                </option>


                                                <?php foreach (
                                                    $jenis_iuran
                                                    as $jenis
                                                ): ?>

                                                    <option
                                                        value="<?= (int) $jenis['id'] ?>"
                                                        data-nominal="<?= e(
                                                                            $jenis['nominal_default']
                                                                        ) ?>">

                                                        <?= e(
                                                            $jenis['nama']
                                                        ) ?>

                                                        —
                                                        <?= rupiah(
                                                            $jenis['nominal_default']
                                                        ) ?>

                                                    </option>

                                                <?php endforeach; ?>

                                            </select>

                                        </div>


                                        <div
                                            class="iuran-form-group">

                                            <label
                                                class="iuran-form-label"
                                                for="periode">

                                                Periode

                                            </label>


                                            <input
                                                type="month"
                                                class="iuran-form-control"
                                                name="periode"
                                                id="periode"
                                                value="<?= e(
                                                            date('Y-m')
                                                        ) ?>"
                                                required>

                                        </div>


                                    </div>


                                    <!-- NOMINAL -->

                                    <div
                                        class="iuran-form-group">

                                        <label
                                            class="iuran-form-label"
                                            for="nominal">

                                            Nominal

                                        </label>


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


                                    <!-- BUTTON -->

                                    <button
                                        type="submit"
                                        class="iuran-button iuran-button-primary">

                                        + Tambah Tagihan

                                    </button>


                                </form>


                            </div>

                        </div>


                        <!-- VERIFIKASI PEMBAYARAN -->

                        <div class="iuran-panel">


                            <div class="iuran-panel-header">

                                <div>

                                    <h3>
                                        Verifikasi Pembayaran
                                    </h3>

                                    <p>
                                        Periksa pembayaran yang dikirim warga.
                                    </p>

                                </div>


                                <a
                                    href="<?= e($verifikasi_url) ?>"
                                    class="iuran-verifikasi-link">

                                    🔎

                                    Periksa

                                    <?php if (
                                        $pending_count > 0
                                    ): ?>

                                        <span
                                            class="iuran-pending-badge">

                                            <?= number_format(
                                                $pending_count
                                            ) ?>

                                        </span>

                                    <?php endif; ?>

                                </a>

                            </div>


                            <div class="iuran-panel-body">


                                <div
                                    style="
                                    display:grid;
                                    grid-template-columns:
                                        repeat(2,minmax(0,1fr));
                                    gap:12px;
                                    margin-bottom:18px;
                                ">


                                    <div
                                        style="
                                        background:#f8fafc;
                                        border-radius:10px;
                                        padding:15px;
                                    ">

                                        <div
                                            style="
                                            font-size:11px;
                                            color:#94a3b8;
                                            margin-bottom:5px;
                                        ">

                                            Pembayaran Menunggu

                                        </div>


                                        <div
                                            style="
                                            font-size:22px;
                                            font-weight:700;
                                            color:#111827;
                                        ">

                                            <?= number_format(
                                                $pending_count
                                            ) ?>

                                        </div>

                                    </div>


                                    <div
                                        style="
                                        background:#f8fafc;
                                        border-radius:10px;
                                        padding:15px;
                                    ">

                                        <div
                                            style="
                                            font-size:11px;
                                            color:#94a3b8;
                                            margin-bottom:5px;
                                        ">

                                            Total Nominal

                                        </div>


                                        <div
                                            style="
                                            font-size:18px;
                                            font-weight:700;
                                            color:#111827;
                                        ">

                                            <?= rupiah(
                                                $pending_total
                                            ) ?>

                                        </div>

                                    </div>


                                </div>


                                <div
                                    style="
                                    background:#f8fafc;
                                    border-radius:10px;
                                    padding:15px;
                                    font-size:12px;
                                    line-height:1.7;
                                    color:#64748b;
                                ">

                                    Pembayaran warga yang telah mengunggah
                                    bukti pembayaran akan masuk ke daftar
                                    verifikasi. Setelah diperiksa, admin
                                    dapat menyetujui atau menolak pembayaran.

                                </div>


                            </div>

                        </div>


                    </section>


                    <!-- ==================================================
                     FILTER
                     ================================================== -->

                    <section
                        class="iuran-panel"
                        style="margin-bottom:20px;">


                        <div class="iuran-panel-header">

                            <div>

                                <h3>
                                    Filter Tagihan
                                </h3>

                                <p>
                                    Tampilkan tagihan berdasarkan periode dan status.
                                </p>

                            </div>

                        </div>


                        <div class="iuran-panel-body">


                            <form
                                method="GET"
                                action="<?= e($iuran_url) ?>"
                                class="iuran-filter">


                                <div>

                                    <label
                                        class="iuran-form-label"
                                        for="filter_periode">

                                        Periode

                                    </label>


                                    <input
                                        type="month"
                                        class="iuran-form-control"
                                        name="periode"
                                        id="filter_periode"
                                        value="<?= e(
                                                    $periode_filter
                                                ) ?>">

                                </div>


                                <div>

                                    <label
                                        class="iuran-form-label"
                                        for="filter_status">

                                        Status

                                    </label>


                                    <select
                                        class="iuran-form-control"
                                        name="status"
                                        id="filter_status">

                                        <option
                                            value="">

                                            Semua Status

                                        </option>


                                        <option
                                            value="BELUM_LUNAS"
                                            <?= $status_filter === 'BELUM_LUNAS'
                                                ? 'selected'
                                                : ''
                                            ?>>

                                            Belum Lunas

                                        </option>


                                        <option
                                            value="MENUNGGU_VERIFIKASI"
                                            <?= $status_filter === 'MENUNGGU_VERIFIKASI'
                                                ? 'selected'
                                                : ''
                                            ?>>

                                            Menunggu Verifikasi

                                        </option>


                                        <option
                                            value="LUNAS"
                                            <?= $status_filter === 'LUNAS'
                                                ? 'selected'
                                                : ''
                                            ?>>

                                            Lunas

                                        </option>


                                        <option
                                            value="DITOLAK"
                                            <?= $status_filter === 'DITOLAK'
                                                ? 'selected'
                                                : ''
                                            ?>>

                                            Ditolak

                                        </option>

                                    </select>

                                </div>


                                <div class="iuran-filter-buttons">


                                    <button
                                        type="submit"
                                        class="iuran-button iuran-button-primary">

                                        🔎 Terapkan

                                    </button>


                                    <a
                                        href="<?= e($iuran_url) ?>"
                                        class="iuran-button iuran-button-secondary">

                                        Reset

                                    </a>


                                </div>


                            </form>


                        </div>

                    </section>


                    <!-- ==================================================
                     DATA TAGIHAN
                     ================================================== -->

                    <section class="iuran-panel">


                        <div class="iuran-panel-header">

                            <div>

                                <h3>
                                    Data Tagihan Iuran
                                </h3>

                                <p>

                                    <?= number_format(
                                        $total_tagihan
                                    ) ?>

                                    tagihan ditampilkan.

                                </p>

                            </div>


                            <?php if (
                                $jumlah_ditolak > 0
                            ): ?>

                                <span
                                    class="iuran-status iuran-status-ditolak">

                                    <?= number_format(
                                        $jumlah_ditolak
                                    ) ?>

                                    Ditolak

                                </span>

                            <?php endif; ?>

                        </div>


                        <div class="iuran-table-wrap">


                            <?php if (
                                !empty($data_tagihan)
                            ): ?>


                                <table class="iuran-table">


                                    <thead>

                                        <tr>

                                            <th
                                                class="iuran-table-no">

                                                No

                                            </th>


                                            <th>
                                                Warga / KK
                                            </th>


                                            <th>
                                                Jenis Iuran
                                            </th>


                                            <th>
                                                Periode
                                            </th>


                                            <th>
                                                Nominal
                                            </th>


                                            <th>
                                                Status
                                            </th>


                                            <th>
                                                Aksi
                                            </th>

                                        </tr>

                                    </thead>


                                    <tbody>


                                        <?php
                                        $nomor = 1;
                                        ?>


                                        <?php foreach (
                                            $data_tagihan
                                            as $item
                                        ): ?>


                                            <tr>


                                                <!-- NO -->

                                                <td
                                                    class="iuran-table-no">

                                                    <?= $nomor++ ?>

                                                </td>


                                                <!-- WARGA -->

                                                <td>

                                                    <div
                                                        class="iuran-warga-name">

                                                        <?= e(
                                                            $item['nama_warga']
                                                        ) ?>

                                                    </div>


                                                    <div
                                                        class="iuran-warga-kk">

                                                        KK:
                                                        <?= e(
                                                            $item['no_kk']
                                                        ) ?>

                                                        <?php if (
                                                            !empty($item['blok'])
                                                        ): ?>

                                                            • Blok
                                                            <?= e(
                                                                $item['blok']
                                                            ) ?>

                                                        <?php endif; ?>

                                                    </div>

                                                </td>


                                                <!-- JENIS -->

                                                <td>

                                                    <?= e(
                                                        $item['jenis_iuran']
                                                    ) ?>

                                                </td>


                                                <!-- PERIODE -->

                                                <td>

                                                    <span
                                                        class="iuran-periode">

                                                        <?= e(
                                                            format_periode(
                                                                $item['periode']
                                                            )
                                                        ) ?>

                                                    </span>

                                                </td>


                                                <!-- NOMINAL -->

                                                <td>

                                                    <span
                                                        class="iuran-nominal">

                                                        <?= rupiah(
                                                            $item['nominal']
                                                        ) ?>

                                                    </span>

                                                </td>


                                                <!-- STATUS -->

                                                <td>


                                                    <?php if (
                                                        $item['status']
                                                        === 'BELUM_LUNAS'
                                                    ): ?>

                                                        <span
                                                            class="
                                                            iuran-status
                                                            iuran-status-belum
                                                        ">

                                                            Belum Lunas

                                                        </span>


                                                    <?php elseif (
                                                        $item['status']
                                                        === 'MENUNGGU_VERIFIKASI'
                                                    ): ?>

                                                        <span
                                                            class="
                                                            iuran-status
                                                            iuran-status-menunggu
                                                        ">

                                                            Menunggu Verifikasi

                                                        </span>


                                                    <?php elseif (
                                                        $item['status']
                                                        === 'LUNAS'
                                                    ): ?>

                                                        <span
                                                            class="
                                                            iuran-status
                                                            iuran-status-lunas
                                                        ">

                                                            Lunas

                                                        </span>


                                                    <?php elseif (
                                                        $item['status']
                                                        === 'DITOLAK'
                                                    ): ?>

                                                        <span
                                                            class="
                                                            iuran-status
                                                            iuran-status-ditolak
                                                        ">

                                                            Ditolak

                                                        </span>


                                                    <?php else: ?>

                                                        <span
                                                            class="iuran-status">

                                                            <?= e(
                                                                $item['status']
                                                            ) ?>

                                                        </span>

                                                    <?php endif; ?>


                                                </td>


                                                <!-- AKSI -->

                                                <td>


                                                    <div
                                                        class="iuran-actions">


                                                        <?php if (
                                                            $item['status']
                                                            === 'MENUNGGU_VERIFIKASI'
                                                        ): ?>


                                                            <a
                                                                href="<?= e(
                                                                            $verifikasi_url
                                                                        ) ?>"
                                                                class="
                                                                iuran-action
                                                                iuran-action-check
                                                            ">

                                                                🔎
                                                                Periksa

                                                            </a>


                                                        <?php else: ?>


                                                            <form
                                                                method="POST"
                                                                action="<?= e(
                                                                            $iuran_url
                                                                        ) ?>"
                                                                onsubmit="
                                                                return confirm(
                                                                    'Yakin ingin menghapus tagihan ini?'
                                                                );
                                                            ">


                                                                <input
                                                                    type="hidden"
                                                                    name="csrf_token"
                                                                    value="<?= e(
                                                                                $csrf_token
                                                                            ) ?>">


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
                                                                    class="
                                                                    iuran-action
                                                                    iuran-action-delete
                                                                ">

                                                                    🗑️
                                                                    Hapus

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


                                    <div class="iuran-empty-icon">
                                        💰
                                    </div>


                                    Belum ada data tagihan iuran.


                                    <?php if (
                                        $periode_filter !== '' ||
                                        $status_filter !== ''
                                    ): ?>

                                        <div
                                            style="
                                            margin-top:7px;
                                            font-size:11px;
                                        ">

                                            Coba ubah filter atau tekan
                                            tombol Reset.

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


    <!-- ========================================================
     JAVASCRIPT SIDEBAR MOBILE
     ======================================================== -->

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

                    sidebar.classList.toggle(
                        'open'
                    );

                    overlay.classList.toggle(
                        'show'
                    );

                }
            );


            overlay.addEventListener(
                'click',
                function() {

                    sidebar.classList.remove(
                        'open'
                    );

                    overlay.classList.remove(
                        'show'
                    );

                }
            );

        }


        /*
        ============================================================
        AUTO ISI NOMINAL DEFAULT
        ============================================================
        */

        const jenisSelect =
            document.getElementById(
                'jenis_iuran_id'
            );

        const nominalInput =
            document.getElementById(
                'nominal'
            );


        if (
            jenisSelect &&
            nominalInput
        ) {

            jenisSelect.addEventListener(
                'change',
                function() {

                    const option =
                        this.options[
                            this.selectedIndex
                        ];


                    if (
                        option &&
                        option.dataset.nominal
                    ) {

                        nominalInput.value =
                            option.dataset.nominal;

                    }

                }
            );

        }
    </script>


</body>

</html>