<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/middleware.php';
require_once __DIR__ . '/../../config/app.php';

requireLogin();
requireRole('ga');

function kg($val)
{
    return number_format($val, 2) . ' Kg';
}

/* ===============================
   HITUNG STATUS PALET
================================ */

$paletDalamGudang = (int) $pdo->query("
    SELECT COUNT(*) 
    FROM gudang_palet
    WHERE status_lokasi = 'Dalam Gudang'
")->fetchColumn();

$totalPalet = (int) $pdo->query("
    SELECT COUNT(*) 
    FROM gudang_palet
")->fetchColumn();

// Check for email notification
$email_success = isset($_SESSION['email_success']) ? $_SESSION['email_success'] : null;
$email_message = isset($_SESSION['email_message']) ? $_SESSION['email_message'] : '';
unset($_SESSION['email_success'], $_SESSION['email_message']);

// Cek untuk notifikasi
$success_message = isset($_SESSION['success']) ? $_SESSION['success'] : null;
$error_message = isset($_SESSION['error']) ? $_SESSION['error'] : null;
unset($_SESSION['success'], $_SESSION['error']);


?>



<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entry Tracking Limbah - <?= APP_NAME ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
    /* ================== GLOBAL RESET ================== */
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    /* ================== BODY STYLES ================== */
    body {
        font-family: 'Open Sans', sans-serif;
        background-color: #f8fafc;
        color: #1f2937;
        line-height: 1.6;
        min-height: 100vh;
        overflow-x: hidden;
    }

    /* ================== HEADER ================== */
    .header {
        background-color: white;
        border-bottom: 2px solid #059669;
        padding: 16px 0;
        width: 100%;
        position: sticky;
        top: 0;
        z-index: 1000;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .header-container {
        width: 100%;
        margin: 0 auto;
        padding: 0 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .brand {
        font-size: 22px;
        font-weight: 700;
        color: #059669;
        white-space: nowrap;
    }

    .nav-buttons {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        justify-content: flex-end;
    }

    .nav-btn {
        color: #059669;
        text-decoration: none;
        font-weight: 600;
        font-size: 14px;
        padding: 8px 20px;
        border: 2px solid #059669;
        transition: all 0.2s ease;
        background: white;
        white-space: nowrap;
    }

    .nav-btn:hover {
        background-color: #059669;
        color: white;
    }

    .nav-btn.active {
        background-color: #059669;
        color: white;
    }

    /* ================== RESPONSIVE ================== */
    @media (max-width: 992px) {
        .header-container {
            flex-direction: column;
            gap: 15px;
            padding: 10px 15px;
        }

        .nav-btn {
            padding: 7px 14px;
            font-size: 13px;
        }

        .brand {
            text-align: center;
            width: 100%;
        }

        .nav-buttons {
            justify-content: center;
            width: 100%;
        }
    }

    @media (max-width: 768px) {
        .nav-btn {
            padding: 6px 12px;
            font-size: 12px;
            min-width: 120px;
        }

        .nav-buttons {
            flex-wrap: wrap;
            justify-content: center;
        }
    }

    @media (max-width: 576px) {
        .header-container {
            padding: 8px 10px;
        }

        .brand {
            font-size: 18px;
        }

        .nav-btn {
            padding: 6px 10px;
            font-size: 11px;
            min-width: 100px;
            flex: 1;
            text-align: center;
        }

        .nav-buttons {
            gap: 6px;
        }
    }

    /* ================== MAIN CONTENT ================== */
    .main-content {
        width: 100%;
        padding: 20px;
    }

    /* ================== SECTION HEADERS ================== */
    .section-title {
        font-size: 20px;
        font-weight: 700;
        color: #1f2937;
        margin-bottom: 15px;
        padding: 15px 0;
        border-bottom: 2px solid #059669;
        background: white;
        padding: 15px;
        border: 1px solid #e5e7eb;
        margin-bottom: 20px;
        width: 100%;
    }

    /* ================== TABLES ================== */
    .table-container {
        background: white;
        border: 1px solid #e5e7eb;
        overflow: auto;
        width: 100%;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        margin-bottom: 30px;
    }

    .data-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
        min-width: 1000px;
    }

    .data-table thead {
        background-color: #f9fafb;
        position: sticky;
        top: 0;
        z-index: 10;
    }

    .data-table th {
        color: #374151;
        font-weight: 700;
        font-size: 13px;
        padding: 14px 12px;
        text-align: left;
        border-bottom: 2px solid #e5e7eb;
        border-right: 1px solid #e5e7eb;
        white-space: nowrap;
        background-color: #f9fafb;
    }

    .data-table th:last-child {
        border-right: none;
    }

    .data-table td {
        padding: 12px 12px;
        font-size: 13px;
        color: #4b5563;
        border-bottom: 1px solid #f3f4f6;
        border-right: 1px solid #f3f4f6;
        vertical-align: middle;
    }

    .data-table td:last-child {
        border-right: none;
    }

    /* ================== ZEBRA STRIPING ================== */
    .data-table tbody tr:nth-child(odd) {
        background-color: white;
    }

    .data-table tbody tr:nth-child(even) {
        background-color: #f9fafb;
    }

    .data-table tbody tr:hover {
        background-color: #f3f4f6 !important;
    }

    /* ================== STATUS COLORS ================== */
    .red {
        color: #dc2626;
        font-weight: bold;
    }

    .orange {
        color: #d97706;
        font-weight: bold;
    }

    /* ================== ACTION BOX ================== */
    .action-box {
        background: white;
        border: 1px solid #e5e7eb;
        padding: 20px;
        margin-bottom: 20px;
        display: flex;
        gap: 20px;
        align-items: center;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        width: 100%;
        flex-wrap: wrap;
    }

    .badge {
        padding: 8px 16px;
        font-size: 14px;
        font-weight: bold;
        border: 2px solid;
        white-space: nowrap;
    }

    .badge-ready {
        background: #059669;
        color: #fff;
        border-color: #047857;
    }

    .badge-wait {
        background: #f59e0b;
        color: #fff;
        border-color: #d97706;
    }

    .info {
        background: #f3f4f6;
        padding: 10px 16px;
        border: 1px solid #e5e7eb;
        font-size: 14px;
        white-space: nowrap;
    }

    /* ================== BUTTONS ================== */
    .btn {
        padding: 10px 20px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        border: 2px solid;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: all 0.2s ease;
        background: white;
        white-space: nowrap;
    }

    .btn-blue {
        background: #3b82f6;
        color: white;
        border-color: #3b82f6;
    }

    .btn-blue:hover {
        background: #2563eb;
        border-color: #2563eb;
    }

    .btn-green {
        background: #059669;
        color: white;
        border-color: #059669;
    }

    .btn-green:hover {
        background: #047857;
        border-color: #047857;
    }

    .btn-gray {
        background: #f3f4f6;
        color: #6b7280;
        border-color: #e5e7eb;
        cursor: default;
    }

    .btn-gray:hover {
        background: #f3f4f6;
        color: #6b7280;
        border-color: #e5e7eb;
    }

    .btn-table {
        padding: 8px 16px;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        border: 1px solid;
        background: white;
        min-width: 100px;
    }

    .btn-confirm {
        background: #d1fae5;
        color: #059669;
        border-color: #059669;
    }

    .btn-confirm:hover {
        background: #059669;
        color: white;
        border-color: #059669;
    }

    .btn-palet {
        background: #fef3c7;
        color: #d97706;
        border-color: #d97706;
    }

    .btn-palet:hover {
        background: #d97706;
        color: white;
        border-color: #d97706;
    }

    .btn-back {
        background: #f3f4f6;
        color: #4b5563;
        border: 1px solid #d1d5db;
        padding: 12px 24px;
        font-size: 14px;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin-top: 10px;
    }

    .btn-back:hover {
        background: #e5e7eb;
    }

    /* ================== NO DATA STATE ================== */
    .no-data {
        text-align: center;
        padding: 60px 20px;
        color: #6b7280;
        width: 100%;
    }

    .no-data-icon {
        font-size: 48px;
        margin-bottom: 20px;
        opacity: 0.5;
    }

    .no-data-text {
        font-size: 18px;
        margin-bottom: 10px;
        font-weight: 600;
    }

    .no-data-subtext {
        font-size: 14px;
        color: #9ca3af;
    }

    /* ================== MODAL STYLES ================== */
    .modal-overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
        z-index: 2000;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }

    .modal-card {
        background: white;
        border: 2px solid #059669;
        width: 100%;
        max-width: 400px;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
    }

    .modal-header {
        background: #059669;
        color: white;
        padding: 20px;
        border-bottom: 2px solid #047857;
        position: relative;
    }

    .modal-title {
        font-size: 18px;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .modal-close {
        position: absolute;
        top: 15px;
        right: 15px;
        background: none;
        border: none;
        color: white;
        font-size: 24px;
        cursor: pointer;
        font-weight: bold;
        line-height: 1;
        width: 32px;
        height: 32px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .modal-close:hover {
        background: rgba(255, 255, 255, 0.2);
    }

    .modal-body {
        padding: 24px;
        text-align: center;
    }

    .modal-icon {
        font-size: 48px;
        margin-bottom: 20px;
    }

    .modal-message {
        font-size: 16px;
        color: #374151;
        margin-bottom: 20px;
        line-height: 1.5;
    }

    .modal-actions {
        display: flex;
        gap: 12px;
        justify-content: center;
    }

    .btn-ok {
        background: #059669;
        color: white;
        border: 2px solid #059669;
        padding: 10px 24px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
        min-width: 120px;
    }

    .btn-ok:hover {
        background: #047857;
        border-color: #047857;
    }

    /* ================== FORM STYLING IN MODAL ================== */
    .modal-body input[type="number"],
    .modal-body input[type="text"],
    .modal-body input[type="email"],
    .modal-body select,
    .modal-body textarea {
        width: 100%;
        padding: 10px 15px;
        border: 2px solid #e5e7eb;
        border-radius: 4px;
        font-size: 16px;
        transition: border-color 0.2s;
        font-family: 'Open Sans', sans-serif;
    }

    .modal-body input:focus,
    .modal-body select:focus,
    .modal-body textarea:focus {
        outline: none;
        border-color: #059669;
        box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.1);
    }

    /* ================== SCROLLBAR STYLING ================== */
    .table-container::-webkit-scrollbar {
        height: 10px;
        width: 10px;
    }

    .table-container::-webkit-scrollbar-track {
        background: #f1f1f1;
    }

    .table-container::-webkit-scrollbar-thumb {
        background: #059669;
        border: 2px solid #f1f1f1;
    }

    .table-container::-webkit-scrollbar-thumb:hover {
        background: #047857;
    }

    /* ================== RESPONSIVE ================== */
    @media (max-width: 992px) {
        .header-container {
            padding: 10px 15px;
            flex-direction: column;
            gap: 15px;
        }

        .nav-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            justify-content: center;
            width: 100%;
        }

        .nav-btn {
            padding: 7px 14px;
            font-size: 13px;
        }

        .main-content {
            padding: 15px;
        }

        .action-box {
            flex-direction: column;
            align-items: flex-start;
            gap: 15px;
        }

        .btn,
        .badge,
        .info {
            width: 100%;
            text-align: center;
        }
    }

    @media (max-width: 768px) {
        .main-content {
            padding: 10px;
        }

        .data-table {
            min-width: 1200px;
        }

        .data-table th,
        .data-table td {
            padding: 10px 8px;
            font-size: 12px;
        }

        .btn-table {
            min-width: 80px;
            padding: 6px 10px;
            font-size: 11px;
        }

        .modal-card {
            width: 95%;
            margin: 0;
        }

        .section-title {
            font-size: 18px;
            padding: 12px;
        }

        .nav-buttons {
            flex-wrap: wrap;
            justify-content: center;
        }

        .nav-btn {
            padding: 6px 12px;
            font-size: 12px;
            min-width: 120px;
        }
    }

    @media (max-width: 576px) {
        .header-container {
            padding: 8px 10px;
        }

        .brand {
            font-size: 18px;
        }

        .main-content {
            padding: 8px;
        }

        .section-title {
            font-size: 16px;
            padding: 10px;
        }

        .nav-btn {
            padding: 6px 10px;
            font-size: 11px;
            min-width: 100px;
        }
    }

    /* ================== FORM STYLES IN TABLE ================== */
    form {
        margin: 0;
        padding: 0;
        display: inline;
    }

    form button {
        margin: 0;
    }

    /* ================== GRID LAYOUT ================== */
    .content-section {
        margin-bottom: 30px;
        width: 100%;
    }

    /* ============== STYLES KHUSUS UNTUK EMAIL MODAL ============== */
    /* Animations */
    @keyframes spin {
        0% {
            transform: rotate(0deg);
        }

        100% {
            transform: rotate(360deg);
        }
    }

    @keyframes scaleIn {
        from {
            transform: scale(0);
            opacity: 0;
        }

        to {
            transform: scale(1);
            opacity: 1;
        }
    }

    /* Email Modal Styles */
    .modal-icon {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        margin: 0 auto 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
    }

    .modal-icon.success {
        background: #f0fdf4;
        border: 2px solid #bbf7d0;
    }

    .modal-icon.error {
        background: #fef2f2;
        border: 2px solid #fecaca;
    }

    .spinner {
        border: 3px solid rgba(0, 0, 0, 0.1);
        border-radius: 50%;
        border-top-color: #059669;
        width: 40px;
        height: 40px;
        animation: spin 1s linear infinite;
    }

    .modal-icon.error .spinner {
        border-top-color: #dc2626;
    }

    .checkmark,
    .cross {
        font-size: 40px;
        font-weight: bold;
        animation: scaleIn 0.3s ease;
        display: none;
    }

    .checkmark {
        color: #059669;
    }

    .cross {
        color: #dc2626;
    }

    /* Loading overlay untuk email */
    .email-loading-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(255, 255, 255, 0.9);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 9998;
        flex-direction: column;
        gap: 20px;
        display: none;
    }

    .email-loading-spinner {
        border: 4px solid #f3f3f3;
        border-top: 4px solid #059669;
        border-radius: 50%;
        width: 50px;
        height: 50px;
        animation: spin 1s linear infinite;
    }

    .email-loading-text {
        font-size: 16px;
        color: #374151;
        font-weight: 500;
    }
    </style>
</head>

<body>

    <!-- ================= HEADER ================= -->
    <header class="header">
        <div class="header-container">
            <div class="brand"><?= APP_NAME ?> - Entry Tracking</div>
            <div class="nav-buttons">
                <a href="<?= BASE_URL ?>/modules/ga/dashboard.php" class="nav-btn">← Dashboard</a>
                <a href="<?= BASE_URL ?>/modules/ga/histori_batch.php" class="nav-btn">Histori Batch</a>
                <a href="<?= BASE_URL ?>/modules/auth/logout.php" class="nav-btn">Logout</a>
            </div>
        </div>
    </header>

    <!-- ================= MAIN CONTENT ================= -->
    <main class="main-content">

        <!-- ===================== 1 TRACKING ===================== -->
        <div class="content-section">
            <div class="section-title">1️⃣ Tracking Limbah (Hasil Drying)</div>

            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Limbah</th>
                            <th>Bag</th>
                            <th>Berat</th>
                            <th>Tanggal</th>
                            <th>Hari</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php
                        $tracking = $pdo->query("
                            SELECT 
                                ls.id,
                                li.nama_limbah,
                                ls.qty,
                                ls.kg_akhir,
                                ls.tanggal_input_tracking,
                                DATEDIFF(CURDATE(), ls.tanggal_input_tracking) AS hari
                            FROM limbah_simpan ls
                            JOIN limbah_input li ON li.id = ls.limbah_input_id
                            ORDER BY ls.tanggal_input_tracking ASC
                        ")->fetchAll(PDO::FETCH_ASSOC);

                        if (!$tracking):
                        ?>
                        <tr>
                            <td colspan="7">
                                <div class="no-data">
                                    <div class="no-data-icon">📊</div>
                                    <div class="no-data-text">Kosong</div>
                                </div>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php $no = 1; foreach($tracking as $t): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= htmlspecialchars($t['nama_limbah']) ?></td>
                            <td style="text-align: center;"><?= $t['qty'] ?></td>
                            <td style="text-align: center;"><?= kg($t['kg_akhir']) ?></td>
                            <td><?= $t['tanggal_input_tracking'] ?></td>
                            <td style="text-align: center;" class="<?= $t['hari'] >= 5 ? 'red' : 'orange' ?>">
                                <?= max(0, $t['hari']) ?> hari
                            </td>
                            <td style="text-align: center;">
                                <form action="process_to_produksi.php" method="POST">
                                    <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                    <button type="submit" class="btn-table btn-confirm">Konfirmasi</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ===================== 2 PRODUKSI ===================== -->
        <div class="content-section">
            <div class="section-title">2️⃣ Produksi Limbah (FIFO)</div>

            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>ID Produksi</th>
                            <th>Nama Limbah</th>
                            <th>Bag Awal</th>
                            <th>Sisa Bag</th>
                            <th>Berat</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php
                        $produksi = $pdo->query("
                            SELECT *
                            FROM limbah_produksi
                            WHERE sisa_bag > 0
                            ORDER BY tanggal_input ASC
                        ")->fetchAll(PDO::FETCH_ASSOC);

                        if (!$produksi):
                        ?>
                        <tr>
                            <td colspan="9">
                                <div class="no-data">
                                    <div class="no-data-icon">🏭</div>
                                    <div class="no-data-text">Belum ada</div>
                                </div>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php $no = 1; foreach($produksi as $p): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= $p['id_produksi'] ?></td>
                            <td><?= htmlspecialchars($p['nama_limbah']) ?></td>
                            <td style="text-align: center;"><?= $p['qty_bag_awal'] ?></td>
                            <td style="text-align: center;"><?= $p['sisa_bag'] ?></td>
                            <td style="text-align: center;"><?= kg($p['berat_akhir']) ?></td>
                            <td><?= $p['tanggal_input'] ?></td>
                            <td style="text-align: center;"><?= $p['status'] ?></td>
                            <td style="text-align: center;">
                                <button type="button" class="btn-table btn-palet"
                                    onclick="showBeratModal('<?= htmlspecialchars($p['nama_limbah']) ?>')">
                                    Bentuk Palet
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ===================== 3 GUDANG PALET ===================== -->
        <div class="content-section">
            <div class="section-title">3️⃣ Gudang Palet</div>

            <div class="action-box">
                <?php if ($paletDalamGudang === 16): ?>

                <form action="process_kirim_email.php" method="POST">
                    <button type="submit" class="btn btn-blue">
                        📧 Kirim Email Pengangkutan (16 Palet)
                    </button>
                </form>

                <form action="process_konfirmasi_pengangkutan.php" method="POST">
                    <button type="submit" class="btn btn-green"
                        onclick="return confirm('Konfirmasi pengangkutan 16 palet?')">
                        🚛 Konfirmasi Pengangkutan
                    </button>
                </form>

                <span class="badge badge-ready">16 Palet Siap Angkut</span>

                <?php else: ?>

                <span class="badge badge-wait">
                    Menunggu Palet Lengkap (<?= $paletDalamGudang ?>/16)
                </span>

                <?php endif; ?>

                <div class="info">
                    📦 Total Palet Fisik: <b><?= $totalPalet ?></b>
                </div>
            </div>

            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>ID Palet</th>
                            <th>Nama Limbah</th>
                            <th>Tanggal Masuk</th>
                            <th>Total Bag</th>
                            <th>Total Berat</th>
                            <th>Lokasi</th>
                            <th>Status Angkut</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php
                        $gudang = $pdo->query("
                            SELECT *
                            FROM gudang_palet
                            ORDER BY tanggal_masuk ASC
                        ")->fetchAll(PDO::FETCH_ASSOC);

                        if (!$gudang):
                        ?>
                        <tr>
                            <td colspan="8">
                                <div class="no-data">
                                    <div class="no-data-icon">📦</div>
                                    <div class="no-data-text">Kosong</div>
                                </div>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php $no = 1; foreach($gudang as $g): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= $g['id_palet'] ?></td>
                            <td><b><?= htmlspecialchars($g['nama_limbah']) ?></b></td>
                            <td><?= $g['tanggal_masuk'] ?></td>
                            <td style="text-align: center;"><?= $g['total_bag'] ?></td>
                            <td style="text-align: center;"><?= kg($g['total_berat']) ?></td>
                            <td style="text-align: center;"><?= $g['status_lokasi'] ?></td>
                            <td style="text-align: center;"><?= $g['status_angkut'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div style="width: 100%; text-align: left; padding: 10px 0;">
            <a href="<?= BASE_URL ?>/modules/ga/dashboard.php" class="btn-back">
                ← Kembali ke Dashboard
            </a>
        </div>

    </main>

    <!-- MODAL INPUT BERAT PALET -->
    <div class="modal-overlay" id="beratModal">
        <div class="modal-card">
            <div class="modal-header">
                <div class="modal-title">
                    ⚖️ Input Berat Palet
                </div>
                <button class="modal-close" onclick="closeBeratModal()">×</button>
            </div>
            <div class="modal-body">
                <form id="formBeratPalet" method="POST" action="process_bentuk_palet.php">
                    <input type="hidden" name="nama_limbah" id="modalNamaLimbah">

                    <div style="margin-bottom: 20px; text-align: left;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #374151;">
                            Nama Limbah:
                        </label>
                        <div id="displayNamaLimbah" style="
                            background: #f3f4f6;
                            padding: 10px 15px;
                            border-radius: 4px;
                            font-weight: 500;
                            margin-bottom: 20px;
                        "></div>

                        <label for="berat_palet"
                            style="display: block; margin-bottom: 8px; font-weight: 600; color: #374151;">
                            Berat Palet (Kg):
                        </label>
                        <input type="number" id="berat_palet" name="berat_palet" step="0.01" min="0.01" required style="
                                width: 100%;
                                padding: 10px 15px;
                                border: 2px solid #e5e7eb;
                                border-radius: 4px;
                                font-size: 16px;
                                transition: border-color 0.2s;
                            " placeholder="Contoh: 500.25" onfocus="this.style.borderColor='#059669'"
                            onblur="this.style.borderColor='#e5e7eb'">
                        <small style="display: block; margin-top: 5px; color: #6b7280;">
                            Masukkan berat palet dalam satuan kilogram
                        </small>
                    </div>

                    <div class="modal-actions">
                        <button type="button" class="btn-ok" style="background: #6b7280;" onclick="closeBeratModal()">
                            Batal
                        </button>
                        <button type="submit" class="btn-ok">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- NOTIFIKASI SUCCESS/ERROR -->
    <div class="modal-overlay" id="notificationModal"
        style="<?= ($success_message || $error_message) ? 'display: flex;' : '' ?>">
        <div class="modal-card">
            <div class="modal-header" style="<?= $error_message ? 'background: #dc2626;' : '' ?>">
                <div class="modal-title">
                    <?= $error_message ? '❌ Error' : '✅ Berhasil' ?>
                </div>
                <button class="modal-close" onclick="closeNotificationModal()">×</button>
            </div>
            <div class="modal-body">
                <div class="modal-icon <?= $error_message ? 'error' : 'success' ?>">
                    <?php if ($error_message): ?>
                    <div class="cross">✗</div>
                    <?php else: ?>
                    <div class="checkmark">✓</div>
                    <?php endif; ?>
                </div>
                <div class="modal-message">
                    <?= $error_message ? htmlspecialchars($error_message) : htmlspecialchars($success_message) ?>
                </div>
                <div class="modal-actions">
                    <button class="btn-ok" onclick="closeNotificationModal()">OK</button>
                </div>
            </div>
        </div>
    </div>

    <!-- EMAIL NOTIFICATION MODAL -->
    <div class="modal-overlay" id="emailModal" style="<?= $email_success !== null ? 'display: flex;' : '' ?>">
        <div class="modal-card">
            <div class="modal-header">
                <div class="modal-title">
                    Notifikasi Email
                </div>
                <button class="modal-close" onclick="closeEmailModal()">×</button>
            </div>
            <div class="modal-body">
                <?php if ($email_success): ?>
                <!-- Success State -->
                <div class="modal-icon success">
                    <div class="spinner" id="emailSpinner"></div>
                    <div class="checkmark" id="emailCheckmark" style="display: none;">✓</div>
                </div>
                <div class="modal-message">
                    Email pengangkutan berhasil dikirim!
                </div>
                <?php else: ?>
                <!-- Error State -->
                <div class="modal-icon error">
                    <div class="spinner" id="errorSpinner"></div>
                    <div class="cross" id="errorCross" style="display: none;">✗</div>
                </div>
                <div class="modal-message">
                    Gagal mengirim email: <?= htmlspecialchars($email_message) ?>
                </div>
                <?php endif; ?>
                <div class="modal-actions">
                    <button class="btn-ok" onclick="closeEmailModal()">OK</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Loading overlay untuk email -->
    <div class="email-loading-overlay" id="emailLoadingOverlay">
        <div class="email-loading-spinner"></div>
        <div class="email-loading-text">Mengirim email...</div>
    </div>

    <script>
    // Fungsi untuk menampilkan modal input berat
    function showBeratModal(namaLimbah) {
        // Set nilai ke form
        document.getElementById('modalNamaLimbah').value = namaLimbah;
        document.getElementById('displayNamaLimbah').textContent = namaLimbah;
        document.getElementById('berat_palet').value = '';
        document.getElementById('berat_palet').focus();

        // Tampilkan modal
        const modal = document.getElementById('beratModal');
        modal.style.display = 'flex';
    }

    // Fungsi untuk menutup modal berat
    function closeBeratModal() {
        const modal = document.getElementById('beratModal');
        modal.style.display = 'none';
    }

    // Fungsi untuk menutup modal notifikasi
    function closeNotificationModal() {
        const modal = document.getElementById('notificationModal');
        if (modal) {
            modal.style.display = 'none';
        }
    }

    // Fungsi untuk menutup modal email
    function closeEmailModal() {
        const modal = document.getElementById('emailModal');
        if (modal) {
            modal.style.display = 'none';
        }
    }

    // Fungsi untuk menampilkan loading overlay
    function showEmailLoading() {
        const overlay = document.getElementById('emailLoadingOverlay');
        if (overlay) {
            overlay.style.display = 'flex';
        }
    }

    // Fungsi untuk menyembunyikan loading overlay
    function hideEmailLoading() {
        const overlay = document.getElementById('emailLoadingOverlay');
        if (overlay) {
            overlay.style.display = 'none';
        }
    }

    // Fungsi untuk memulai animasi spinner -> checkmark/cross
    function startEmailAnimation(isSuccess) {
        const spinnerId = isSuccess ? 'emailSpinner' : 'errorSpinner';
        const resultId = isSuccess ? 'emailCheckmark' : 'errorCross';

        const spinner = document.getElementById(spinnerId);
        const resultIcon = document.getElementById(resultId);

        if (spinner && resultIcon) {
            // Spinner berputar selama 2 detik, lalu muncul centang/cross
            setTimeout(() => {
                spinner.style.display = 'none';
                resultIcon.style.display = 'block';
            }, 2000);

            // Auto close setelah 7 detik untuk success
            if (isSuccess) {
                setTimeout(() => {
                    closeEmailModal();
                }, 7000); // 2 detik animasi + 5 detik tampil
            }
        }
    }

    // Handler untuk semua form dan modal
    document.addEventListener('DOMContentLoaded', function() {
        // Validasi form berat palet sebelum submit
        const beratForm = document.getElementById('formBeratPalet');
        if (beratForm) {
            beratForm.addEventListener('submit', function(e) {
                const berat = document.getElementById('berat_palet').value;
                if (!berat || parseFloat(berat) <= 0) {
                    e.preventDefault();
                    alert('Harap masukkan berat palet yang valid (lebih dari 0 Kg)');
                    document.getElementById('berat_palet').focus();
                }
            });
        }

        // Tangani form kirim email
        const emailForm = document.querySelector('form[action="process_kirim_email.php"]');
        if (emailForm) {
            emailForm.addEventListener('submit', function(e) {
                if (!confirm('Kirim email notifikasi gudang penuh?')) {
                    e.preventDefault();
                    return;
                }

                // Tampilkan loading
                showEmailLoading();
            });
        }

        // Jika modal email sedang ditampilkan, mulai animasi
        const emailModal = document.getElementById('emailModal');
        if (emailModal && emailModal.style.display === 'flex') {
            const isSuccess = <?= $email_success === true ? 'true' : 'false' ?>;
            startEmailAnimation(isSuccess);
        }

        // Auto close notifikasi setelah 3 detik
        const notificationModal = document.getElementById('notificationModal');
        if (notificationModal && notificationModal.style.display === 'flex') {
            setTimeout(() => {
                closeNotificationModal();
            }, 3000);
        }

        // Event listener untuk modal berat
        const beratModal = document.getElementById('beratModal');
        beratModal.addEventListener('click', function(e) {
            if (e.target === beratModal) {
                closeBeratModal();
            }
        });

        // Event listener untuk modal notifikasi
        notificationModal.addEventListener('click', function(e) {
            if (e.target === notificationModal) {
                closeNotificationModal();
            }
        });

        // Event listener untuk modal email
        emailModal.addEventListener('click', function(e) {
            if (e.target === emailModal) {
                closeEmailModal();
            }
        });

        // Close semua modal dengan ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                if (beratModal.style.display === 'flex') {
                    closeBeratModal();
                }
                if (notificationModal.style.display === 'flex') {
                    closeNotificationModal();
                }
                if (emailModal.style.display === 'flex') {
                    closeEmailModal();
                }
            }
        });

        // Sembunyikan loading jika halaman selesai load
        hideEmailLoading();

        // Button hover effects
        const buttons = document.querySelectorAll('.btn, .btn-table, .btn-back, .btn-ok, .nav-btn');

        buttons.forEach(btn => {
            btn.addEventListener('mousedown', function() {
                this.style.transform = 'translateY(2px)';
            });

            btn.addEventListener('mouseup', function() {
                this.style.transform = 'translateY(0)';
            });

            btn.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });
    });
    </script>

</body>

</html>