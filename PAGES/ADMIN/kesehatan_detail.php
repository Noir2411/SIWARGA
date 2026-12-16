<?php

session_start();

require_once __DIR__ . '/../../CONFIG/auth.php';

wajib_role('super_admin', 'admin');

global $pdo;


/*
=========================================================
HELPER
=========================================================
*/

function e($value): string
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}


/*
=========================================================
USER LOGIN
=========================================================
*/

$nama_user =
    $_SESSION['username'] ?? 'Admin';

$role_user =
    $_SESSION['role'] ?? 'admin';

$label_role =
    $role_user === 'super_admin'
    ? 'Super Admin'
    : 'Admin';


/*
=========================================================
CEK ID PEMERIKSAAN
=========================================================
*/

$id =
    isset($_GET['id'])
    ? (int)$_GET['id']
    : 0;


if ($id <= 0) {

    header(
        'Location: kesehatan_riwayat.php'
    );

    exit;
}


/*
=========================================================
AMBIL DATA PEMERIKSAAN
=========================================================
*/

$sql = "
    SELECT

        p.id,

        p.warga_id,

        p.tanggal_pemeriksaan,

        p.gula_darah,

        p.gula_darah_jenis,

        p.tekanan_sistolik,

        p.tekanan_diastolik,

        p.tinggi_badan_cm,

        p.berat_badan_kg,

        p.imt,

        p.status_alert,

        p.alert_detail,

        p.consent_diberikan,

        p.consent_at,

        p.catatan,

        w.nama,

        w.kk_id,

        k.no_kk,

        k.alamat,

        k.blok

    FROM kesehatan_pemeriksaan p

    INNER JOIN warga w
        ON w.id = p.warga_id

    LEFT JOIN kartu_keluarga k
        ON k.id = w.kk_id

    WHERE
        p.id = ?

    LIMIT 1
";


$stmt =
    $pdo->prepare($sql);

$stmt->execute([
    $id
]);


$pemeriksaan =
    $stmt->fetch(
        PDO::FETCH_ASSOC
    );


/*
=========================================================
DATA TIDAK DITEMUKAN
=========================================================
*/

if (!$pemeriksaan) {

    $_SESSION['flash'] = [
        'type' => 'error',
        'message' =>
        'Data pemeriksaan tidak ditemukan.'
    ];


    header(
        'Location: kesehatan_riwayat.php'
    );

    exit;
}


/*
=========================================================
PERHITUNGAN TAMBAHAN
=========================================================
*/

$tinggi =
    (float)(
        $pemeriksaan['tinggi_badan_cm'] ?? 0
    );

$berat =
    (float)(
        $pemeriksaan['berat_badan_kg'] ?? 0
    );

$imt =
    (float)(
        $pemeriksaan['imt'] ?? 0
    );


/*
---------------------------------------------------------
KATEGORI IMT
---------------------------------------------------------
*/

$kategori_imt = 'Belum tersedia';

if ($imt > 0) {

    if ($imt < 18.5) {

        $kategori_imt =
            'Berat badan kurang';
    } elseif ($imt < 25) {

        $kategori_imt =
            'Normal';
    } elseif ($imt < 30) {

        $kategori_imt =
            'Berat badan berlebih';
    } else {

        $kategori_imt =
            'Obesitas';
    }
}


/*
---------------------------------------------------------
TEKANAN DARAH
---------------------------------------------------------
*/

$sistolik =
    (float)(
        $pemeriksaan['tekanan_sistolik'] ?? 0
    );

$diastolik =
    (float)(
        $pemeriksaan['tekanan_diastolik'] ?? 0
    );


/*
---------------------------------------------------------
STATUS TEKANAN DARAH
---------------------------------------------------------
*/

$status_tekanan =
    'Belum tersedia';

if (
    $sistolik > 0 &&
    $diastolik > 0
) {

    if (
        $sistolik < 120 &&
        $diastolik < 80
    ) {

        $status_tekanan =
            'Dalam batas normal';
    } elseif (
        $sistolik < 140 &&
        $diastolik < 90
    ) {

        $status_tekanan =
            'Perlu diperhatikan';
    } else {

        $status_tekanan =
            'Di atas batas normal';
    }
}


/*
---------------------------------------------------------
GULA DARAH
---------------------------------------------------------
*/

$gula_darah =
    (float)(
        $pemeriksaan['gula_darah'] ?? 0
    );


/*
---------------------------------------------------------
STATUS ALERT
---------------------------------------------------------
*/

$is_alert =
    strtoupper(
        (string)(
            $pemeriksaan['status_alert'] ?? ''
        )
    ) === 'DI_LUAR_RENTANG';


/*
---------------------------------------------------------
CONSENT
---------------------------------------------------------
*/

$consent =
    (int)(
        $pemeriksaan['consent_diberikan'] ?? 0
    );


/*
=========================================================
FLASH MESSAGE
=========================================================
*/

$flash =
    $_SESSION['flash'] ?? null;

unset(
    $_SESSION['flash']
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
        Detail Pemeriksaan — SIWARGA
    </title>


    <link
        rel="stylesheet"
        href="../../ASSETS/dashboard.css">


    <style>
        /*
        =====================================================
        DETAIL HEALTH
        =====================================================
        */

        .detail-page-header {

            display: flex;

            align-items: flex-start;

            justify-content: space-between;

            gap: 20px;

            margin-bottom: 20px;
        }


        .detail-title h2 {

            margin: 0;

            font-size: 21px;

            color: #111827;
        }


        .detail-title p {

            margin:
                5px 0 0;

            color: #64748b;

            font-size: 12px;
        }


        .detail-actions {

            display: flex;

            align-items: center;

            gap: 8px;

            flex-wrap: wrap;
        }


        .detail-btn {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            gap: 7px;

            min-height: 38px;

            padding:
                0 13px;

            border-radius: 9px;

            border:
                1px solid #d1d5db;

            background: #fff;

            color: #374151;

            text-decoration: none;

            font-size: 12px;

            font-weight: 700;

            box-sizing: border-box;
        }


        .detail-btn:hover {

            background:
                #f8fafc;
        }


        .detail-btn-primary {

            border-color:
                #4f46e5;

            background:
                #4f46e5;

            color: #fff;
        }


        .detail-btn-primary:hover {

            background:
                #4338ca;

            border-color:
                #4338ca;
        }


        /*
        =====================================================
        WARGA CARD
        =====================================================
        */

        .resident-card {

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 20px;

            padding: 20px;

            margin-bottom: 20px;

            border:
                1px solid #e5e7eb;

            border-radius: 14px;

            background:
                linear-gradient(135deg,
                    #eef2ff,
                    #ffffff);
        }


        .resident-main {

            display: flex;

            align-items: center;

            gap: 15px;
        }


        .resident-avatar {

            width: 58px;

            height: 58px;

            display: flex;

            align-items: center;

            justify-content: center;

            flex-shrink: 0;

            border-radius: 50%;

            background:
                #4f46e5;

            color: #fff;

            font-size: 20px;

            font-weight: 800;
        }


        .resident-name {

            font-size: 18px;

            font-weight: 800;

            color: #111827;

            margin-bottom: 5px;
        }


        .resident-meta {

            font-size: 12px;

            line-height: 1.7;

            color: #64748b;
        }


        .resident-meta strong {

            color: #374151;
        }


        .exam-date-box {

            text-align: right;
        }


        .exam-date-label {

            color: #64748b;

            font-size: 10px;

            margin-bottom: 4px;
        }


        .exam-date {

            color: #111827;

            font-size: 14px;

            font-weight: 800;
        }


        /*
        =====================================================
        STATUS
        =====================================================
        */

        .status-banner {

            display: flex;

            align-items: center;

            gap: 14px;

            padding: 16px 18px;

            margin-bottom: 20px;

            border-radius: 12px;
        }


        .status-banner.normal {

            background:
                #ecfdf5;

            border:
                1px solid #bbf7d0;

            color:
                #166534;
        }


        .status-banner.alert {

            background:
                #fef2f2;

            border:
                1px solid #fecaca;

            color:
                #991b1b;
        }


        .status-icon {

            width: 38px;

            height: 38px;

            display: flex;

            align-items: center;

            justify-content: center;

            flex-shrink: 0;

            border-radius: 50%;

            background: rgba(255,
                    255,
                    255,
                    .7);

            font-size: 17px;
        }


        .status-content strong {

            display: block;

            font-size: 13px;

            margin-bottom: 3px;
        }


        .status-content span {

            display: block;

            font-size: 11px;

            line-height: 1.6;
        }


        /*
        =====================================================
        SECTION
        =====================================================
        */

        .detail-grid {

            display: grid;

            grid-template-columns:
                repeat(2, minmax(0, 1fr));

            gap: 20px;

            margin-bottom: 20px;
        }


        .detail-panel {

            padding: 20px;
        }


        .detail-panel.full {

            grid-column:
                1 / -1;
        }


        .detail-panel-header {

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 10px;

            margin-bottom: 18px;

            padding-bottom: 12px;

            border-bottom:
                1px solid #eef2f7;
        }


        .detail-panel-header h3 {

            margin: 0;

            font-size: 14px;

            color: #111827;
        }


        .detail-panel-header span {

            font-size: 11px;

            color: #94a3b8;
        }


        /*
        =====================================================
        MEASUREMENT CARDS
        =====================================================
        */

        .measurement-grid {

            display: grid;

            grid-template-columns:
                repeat(2, minmax(0, 1fr));

            gap: 12px;
        }


        .measurement-card {

            padding: 15px;

            border:
                1px solid #e5e7eb;

            border-radius: 11px;

            background: #f8fafc;
        }


        .measurement-label {

            color: #64748b;

            font-size: 10px;

            margin-bottom: 7px;

            text-transform:
                uppercase;

            letter-spacing:
                .02em;
        }


        .measurement-value {

            color: #111827;

            font-size: 21px;

            font-weight: 800;
        }


        .measurement-unit {

            color: #64748b;

            font-size: 10px;

            font-weight: 500;
        }


        .measurement-note {

            margin-top: 5px;

            color: #64748b;

            font-size: 10px;

            line-height: 1.5;
        }


        /*
        =====================================================
        IMT
        =====================================================
        */

        .imt-box {

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 20px;

            padding: 18px;

            border:
                1px solid #e5e7eb;

            border-radius: 11px;

            background: #f8fafc;
        }


        .imt-value {

            font-size: 30px;

            font-weight: 800;

            color: #111827;
        }


        .imt-label {

            color: #64748b;

            font-size: 11px;

            margin-top: 3px;
        }


        .imt-category {

            padding:
                7px 11px;

            border-radius: 999px;

            background:
                #eef2ff;

            color:
                #4338ca;

            font-size: 11px;

            font-weight: 700;
        }


        /*
        =====================================================
        INFO ROW
        =====================================================
        */

        .info-list {

            display: flex;

            flex-direction: column;

            gap: 0;
        }


        .info-row {

            display: grid;

            grid-template-columns:
                170px 1fr;

            gap: 15px;

            padding:
                11px 0;

            border-bottom:
                1px solid #f1f5f9;
        }


        .info-row:last-child {

            border-bottom: none;
        }


        .info-label {

            color: #64748b;

            font-size: 11px;

            font-weight: 600;
        }


        .info-value {

            color: #111827;

            font-size: 12px;

            font-weight: 600;

            word-break: break-word;
        }


        /*
        =====================================================
        ALERT DETAIL
        =====================================================
        */

        .alert-detail-box {

            margin-top: 15px;

            padding: 14px;

            border-radius: 10px;

            background:
                #fff7ed;

            border:
                1px solid #fed7aa;

            color:
                #9a3412;

            font-size: 11px;

            line-height: 1.7;
        }


        .alert-detail-box strong {

            display: block;

            margin-bottom: 4px;

            font-size: 12px;
        }


        /*
        =====================================================
        CONSENT
        =====================================================
        */

        .consent-box {

            padding: 14px;

            border-radius: 10px;

            background:
                #f8fafc;

            border:
                1px solid #e2e8f0;
        }


        .consent-status {

            display: inline-flex;

            align-items: center;

            gap: 6px;

            padding:
                6px 10px;

            border-radius: 999px;

            font-size: 10px;

            font-weight: 700;
        }


        .consent-yes {

            background:
                #dcfce7;

            color:
                #166534;
        }


        .consent-no {

            background:
                #fee2e2;

            color:
                #991b1b;
        }


        .consent-date {

            margin-top: 9px;

            color: #64748b;

            font-size: 10px;
        }


        /*
        =====================================================
        NOTE
        =====================================================
        */

        .note-box {

            min-height: 70px;

            padding: 14px;

            border-radius: 10px;

            background:
                #f8fafc;

            border:
                1px solid #e2e8f0;

            color: #374151;

            font-size: 12px;

            line-height: 1.7;

            white-space: pre-wrap;
        }


        .empty-note {

            color:
                #94a3b8;

            font-style: italic;
        }


        /*
        =====================================================
        FLASH
        =====================================================
        */

        .flash {

            padding:
                12px 15px;

            margin-bottom: 20px;

            border-radius: 9px;

            font-size: 12px;
        }


        .flash-error {

            background:
                #fef2f2;

            border:
                1px solid #fecaca;

            color:
                #991b1b;
        }


        /*
        =====================================================
        RESPONSIVE
        =====================================================
        */

        @media (max-width: 850px) {

            .detail-grid {

                grid-template-columns:
                    1fr;
            }


            .detail-panel.full {

                grid-column:
                    auto;
            }


            .resident-card {

                align-items:
                    flex-start;

                flex-direction:
                    column;
            }


            .exam-date-box {

                text-align:
                    left;
            }

        }


        @media (max-width: 650px) {

            .detail-page-header {

                flex-direction:
                    column;
            }


            .detail-actions {

                width: 100%;
            }


            .detail-btn {

                flex: 1;
            }


            .measurement-grid {

                grid-template-columns:
                    1fr;
            }


            .info-row {

                grid-template-columns:
                    1fr;

                gap: 4px;
            }


            .imt-box {

                align-items:
                    flex-start;

                flex-direction:
                    column;
            }

        }
    </style>

</head>


<body>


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
                    href="data-warga.php"
                    class="nav-item">

                    <span>
                        👪
                    </span>

                    Data Warga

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
                    href="kesehatan.php"
                    class="nav-item active">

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


                <a
                    href="manajemen-pengguna.php"
                    class="nav-item">

                    <span>
                        ⚙️
                    </span>

                    Manajemen Pengguna

                </a>


            </nav>


            <div class="sidebar-footer">

                <a
                    href="<?= e(
                                function_exists('url')
                                    ? url(LOGOUT_PATH)
                                    : '../logout.php'
                            ) ?>"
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
            id="overlay">
        </div>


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
                    aria-label="Buka menu">

                    ☰

                </button>


                <div class="topbar-title">

                    <h1>
                        Detail Pemeriksaan
                    </h1>

                    <p>
                        Informasi lengkap pemeriksaan kesehatan warga
                    </p>

                </div>


                <div class="topbar-user">

                    <span class="user-role">

                        <?= e(
                            $label_role
                        ) ?>

                    </span>


                    <div class="avatar">

                        <?= e(
                            strtoupper(
                                substr(
                                    $nama_user,
                                    0,
                                    1
                                )
                            )
                        ) ?>

                    </div>


                    <span class="user-name">

                        <?= e(
                            $nama_user
                        ) ?>

                    </span>

                </div>


            </header>


            <!-- =================================================
             CONTENT
             ================================================= -->

            <main class="content">


                <!-- HEADER -->

                <div class="detail-page-header">


                    <div class="detail-title">

                        <h2>
                            Detail Pemeriksaan Kesehatan
                        </h2>

                        <p>
                            ID Pemeriksaan #
                            <?= e(
                                $pemeriksaan['id']
                            ) ?>
                        </p>

                    </div>


                    <div class="detail-actions">


                        <a
                            href="kesehatan_riwayat.php?warga_id=<?= (int)$pemeriksaan['warga_id'] ?>"
                            class="detail-btn">

                            ← Riwayat

                        </a>


                        <a
                            href="kesehatan.php"
                            class="detail-btn detail-btn-primary">

                            + Pemeriksaan Baru

                        </a>


                    </div>


                </div>


                <!-- FLASH -->

                <?php if ($flash): ?>

                    <div
                        class="flash flash-<?= e(
                                                $flash['type'] ?? 'error'
                                            ) ?>">

                        <?= e(
                            $flash['message'] ?? ''
                        ) ?>

                    </div>

                <?php endif; ?>


                <!-- =================================================
                 WARGA
                 ================================================= -->

                <section
                    class="resident-card">


                    <div
                        class="resident-main">


                        <div
                            class="resident-avatar">

                            <?= e(
                                strtoupper(
                                    substr(
                                        $pemeriksaan['nama'],
                                        0,
                                        1
                                    )
                                )
                            ) ?>

                        </div>


                        <div>

                            <div
                                class="resident-name">

                                <?= e(
                                    $pemeriksaan['nama']
                                ) ?>

                            </div>


                            <div
                                class="resident-meta">

                                No. KK:
                                <strong>
                                    <?= e(
                                        $pemeriksaan['no_kk']
                                            ?? '-'
                                    ) ?>
                                </strong>

                                &nbsp;•&nbsp;

                                Blok:
                                <strong>
                                    <?= e(
                                        $pemeriksaan['blok']
                                            ?? '-'
                                    ) ?>
                                </strong>

                                <br>

                                <?= e(
                                    $pemeriksaan['alamat']
                                        ?? '-'
                                ) ?>

                            </div>

                        </div>


                    </div>


                    <div
                        class="exam-date-box">


                        <div
                            class="exam-date-label">

                            TANGGAL PEMERIKSAAN

                        </div>


                        <div
                            class="exam-date">

                            <?= e(
                                date(
                                    'd F Y',
                                    strtotime(
                                        $pemeriksaan['tanggal_pemeriksaan']
                                    )
                                )
                            ) ?>

                        </div>


                        <div
                            style="
                            margin-top:4px;
                            font-size:10px;
                            color:#64748b;
                        ">

                            <?= e(
                                date(
                                    'H:i',
                                    strtotime(
                                        $pemeriksaan['tanggal_pemeriksaan']
                                    )
                                )
                            ) ?>

                            WIB

                        </div>


                    </div>


                </section>


                <!-- =================================================
                 STATUS ALERT
                 ================================================= -->

                <?php if ($is_alert): ?>


                    <section
                        class="status-banner alert">


                        <div class="status-icon">

                            ⚠️

                        </div>


                        <div
                            class="status-content">

                            <strong>
                                Hasil berada di luar rentang
                            </strong>

                            <span>

                                Terdapat satu atau lebih hasil
                                pemeriksaan yang berada di luar
                                rentang yang dikonfigurasi.

                            </span>

                        </div>


                    </section>


                <?php else: ?>


                    <section
                        class="status-banner normal">


                        <div class="status-icon">

                            ✓

                        </div>


                        <div
                            class="status-content">

                            <strong>
                                Tidak terdapat alert
                            </strong>

                            <span>

                                Tidak terdapat penanda kondisi
                                di luar rentang pada pemeriksaan ini.

                            </span>

                        </div>


                    </section>


                <?php endif; ?>


                <!-- =================================================
                 DATA PEMERIKSAAN
                 ================================================= -->

                <section class="detail-grid">


                    <!-- =================================================
                     TEKANAN DARAH
                     ================================================= -->

                    <div
                        class="panel detail-panel">


                        <div
                            class="detail-panel-header">

                            <h3>
                                🩸 Tekanan Darah
                            </h3>

                            <span>
                                mmHg
                            </span>

                        </div>


                        <div
                            class="measurement-grid">


                            <div
                                class="measurement-card">


                                <div
                                    class="measurement-label">

                                    Sistolik

                                </div>


                                <div
                                    class="measurement-value">

                                    <?= e(
                                        number_format(
                                            $sistolik,
                                            0
                                        )
                                    ) ?>

                                    <span
                                        class="measurement-unit">

                                        mmHg

                                    </span>

                                </div>


                                <div
                                    class="measurement-note">

                                    Tekanan saat jantung
                                    memompa darah.

                                </div>


                            </div>


                            <div
                                class="measurement-card">


                                <div
                                    class="measurement-label">

                                    Diastolik

                                </div>


                                <div
                                    class="measurement-value">

                                    <?= e(
                                        number_format(
                                            $diastolik,
                                            0
                                        )
                                    ) ?>

                                    <span
                                        class="measurement-unit">

                                        mmHg

                                    </span>

                                </div>


                                <div
                                    class="measurement-note">

                                    Tekanan saat jantung
                                    beristirahat.

                                </div>


                            </div>


                        </div>


                        <div
                            style="
                            margin-top:13px;
                            padding:10px 12px;
                            border-radius:9px;
                            background:#f8fafc;
                            color:#475569;
                            font-size:11px;
                        ">

                            Status:

                            <strong>
                                <?= e(
                                    $status_tekanan
                                ) ?>
                            </strong>

                        </div>


                    </div>


                    <!-- =================================================
                     GULA DARAH
                     ================================================= -->

                    <div
                        class="panel detail-panel">


                        <div
                            class="detail-panel-header">

                            <h3>
                                🧪 Gula Darah
                            </h3>

                            <span>
                                mg/dL
                            </span>

                        </div>


                        <div
                            class="measurement-card">


                            <div
                                class="measurement-label">

                                Nilai Pemeriksaan

                            </div>


                            <div
                                class="measurement-value">

                                <?= e(
                                    number_format(
                                        $gula_darah,
                                        0
                                    )
                                ) ?>

                                <span
                                    class="measurement-unit">

                                    mg/dL

                                </span>

                            </div>


                            <div
                                class="measurement-note">

                                Jenis pengukuran:

                                <strong>

                                    <?= e(
                                        $pemeriksaan['gula_darah_jenis'] ?? '-'
                                    ) ?>

                                </strong>

                            </div>


                        </div>


                    </div>


                    <!-- =================================================
                     TINGGI BERAT IMT
                     ================================================= -->

                    <div
                        class="panel detail-panel">


                        <div
                            class="detail-panel-header">

                            <h3>
                                ⚖️ Tinggi & Berat Badan
                            </h3>

                            <span>
                                Data antropometri
                            </span>

                        </div>


                        <div
                            class="measurement-grid">


                            <div
                                class="measurement-card">


                                <div
                                    class="measurement-label">

                                    Tinggi Badan

                                </div>


                                <div
                                    class="measurement-value">

                                    <?= e(
                                        number_format(
                                            $tinggi,
                                            1
                                        )
                                    ) ?>

                                    <span
                                        class="measurement-unit">

                                        cm

                                    </span>

                                </div>


                            </div>


                            <div
                                class="measurement-card">


                                <div
                                    class="measurement-label">

                                    Berat Badan

                                </div>


                                <div
                                    class="measurement-value">

                                    <?= e(
                                        number_format(
                                            $berat,
                                            1
                                        )
                                    ) ?>

                                    <span
                                        class="measurement-unit">

                                        kg

                                    </span>

                                </div>


                            </div>


                        </div>


                    </div>


                    <!-- =================================================
                     IMT
                     ================================================= -->

                    <div
                        class="panel detail-panel">


                        <div
                            class="detail-panel-header">

                            <h3>
                                📊 Indeks Massa Tubuh
                            </h3>

                            <span>
                                IMT / BMI
                            </span>

                        </div>


                        <div
                            class="imt-box">


                            <div>

                                <div
                                    class="imt-value">

                                    <?= e(
                                        number_format(
                                            $imt,
                                            2
                                        )
                                    ) ?>

                                </div>


                                <div
                                    class="imt-label">

                                    Nilai IMT hasil perhitungan

                                </div>

                            </div>


                            <div
                                class="imt-category">

                                <?= e(
                                    $kategori_imt
                                ) ?>

                            </div>


                        </div>


                    </div>


                    <!-- =================================================
                     ALERT DETAIL
                     ================================================= -->

                    <?php if (
                        $is_alert &&
                        !empty($pemeriksaan['alert_detail'])
                    ): ?>


                        <div
                            class="panel detail-panel full">


                            <div
                                class="detail-panel-header">

                                <h3>
                                    ⚠️ Detail Alert
                                </h3>

                                <span>
                                    Pemeriksaan
                                </span>

                            </div>


                            <div
                                class="alert-detail-box">


                                <strong>
                                    Kondisi yang terdeteksi
                                </strong>


                                <?= nl2br(
                                    e(
                                        $pemeriksaan['alert_detail']
                                    )
                                ) ?>


                            </div>


                        </div>


                    <?php endif; ?>


                    <!-- =================================================
                     INFORMASI PEMERIKSAAN
                     ================================================= -->

                    <div
                        class="panel detail-panel">


                        <div
                            class="detail-panel-header">

                            <h3>
                                ℹ️ Informasi Pemeriksaan
                            </h3>

                        </div>


                        <div class="info-list">


                            <div
                                class="info-row">

                                <div
                                    class="info-label">

                                    ID Pemeriksaan

                                </div>


                                <div
                                    class="info-value">

                                    #
                                    <?= e(
                                        $pemeriksaan['id']
                                    ) ?>

                                </div>

                            </div>


                            <div
                                class="info-row">

                                <div
                                    class="info-label">

                                    ID Warga

                                </div>


                                <div
                                    class="info-value">

                                    <?= e(
                                        $pemeriksaan['warga_id']
                                    ) ?>

                                </div>

                            </div>


                            <div
                                class="info-row">

                                <div
                                    class="info-label">

                                    Waktu Pemeriksaan

                                </div>


                                <div
                                    class="info-value">

                                    <?= e(
                                        date(
                                            'd/m/Y H:i',
                                            strtotime(
                                                $pemeriksaan['tanggal_pemeriksaan']
                                            )
                                        )
                                    ) ?>

                                    WIB

                                </div>

                            </div>


                            <div
                                class="info-row">

                                <div
                                    class="info-label">

                                    Status Alert

                                </div>


                                <div
                                    class="info-value">

                                    <?php if (
                                        $is_alert
                                    ): ?>

                                        <span
                                            style="
                                            color:#991b1b;
                                            font-weight:800;
                                        ">

                                            Di luar rentang

                                        </span>

                                    <?php else: ?>

                                        <span
                                            style="
                                            color:#166534;
                                            font-weight:800;
                                        ">

                                            Tidak ada alert

                                        </span>

                                    <?php endif; ?>

                                </div>

                            </div>


                        </div>


                    </div>


                    <!-- =================================================
                     CONSENT
                     ================================================= -->

                    <div
                        class="panel detail-panel">


                        <div
                            class="detail-panel-header">

                            <h3>
                                🔐 Persetujuan Data
                            </h3>

                            <span>
                                Consent
                            </span>

                        </div>


                        <div
                            class="consent-box">


                            <?php if ($consent): ?>


                                <span
                                    class="
                                    consent-status
                                    consent-yes
                                ">

                                    ✓
                                    Persetujuan diberikan

                                </span>


                                <?php if (
                                    !empty($pemeriksaan['consent_at'])
                                ): ?>


                                    <div
                                        class="consent-date">

                                        Dicatat pada:

                                        <?= e(
                                            date(
                                                'd/m/Y H:i',
                                                strtotime(
                                                    $pemeriksaan['consent_at']
                                                )
                                            )
                                        ) ?>

                                        WIB

                                    </div>


                                <?php endif; ?>


                            <?php else: ?>


                                <span
                                    class="
                                    consent-status
                                    consent-no
                                ">

                                    ✕
                                    Persetujuan belum tercatat

                                </span>


                            <?php endif; ?>


                        </div>


                    </div>


                    <!-- =================================================
                     CATATAN
                     ================================================= -->

                    <div
                        class="panel detail-panel full">


                        <div
                            class="detail-panel-header">

                            <h3>
                                📝 Catatan Pemeriksaan
                            </h3>

                            <span>
                                Catatan Admin
                            </span>

                        </div>


                        <div class="note-box">


                            <?php if (
                                trim(
                                    (string)(
                                        $pemeriksaan['catatan'] ?? ''
                                    )
                                ) !== ''
                            ): ?>


                                <?= nl2br(
                                    e(
                                        $pemeriksaan['catatan']
                                    )
                                ) ?>


                            <?php else: ?>


                                <span
                                    class="empty-note">

                                    Tidak ada catatan pada pemeriksaan ini.

                                </span>


                            <?php endif; ?>


                        </div>


                    </div>


                </section>


                <!-- =================================================
                 NAVIGATION BOTTOM
                 ================================================= -->

                <section
                    style="
                    display:flex;
                    justify-content:flex-end;
                    gap:9px;
                    margin-top:5px;
                ">


                    <a
                        href="kesehatan_riwayat.php?warga_id=<?= (int)$pemeriksaan['warga_id'] ?>"
                        class="detail-btn">

                        ← Kembali ke Riwayat

                    </a>


                    <a
                        href="kesehatan.php"
                        class="detail-btn detail-btn-primary">

                        🩺 Pemeriksaan Baru

                    </a>


                </section>


            </main>


        </div>


    </div>


    <script>
        /*
=========================================================
SIDEBAR MOBILE
=========================================================
*/

        const menuToggle =
            document.getElementById(
                'menuToggle'
            );

        const sidebar =
            document.getElementById(
                'sidebar'
            );

        const overlay =
            document.getElementById(
                'overlay'
            );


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
    </script>


</body>

</html>