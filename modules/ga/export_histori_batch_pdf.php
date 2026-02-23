<?php
session_start();

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/middleware.php';
requireLogin();

$batch_id = $_GET['id'] ?? 0;

/* ===== DATA BATCH ===== */
$stmt = $pdo->prepare("SELECT * FROM histori_batch WHERE id = ?");
$stmt->execute([$batch_id]);
$batch = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$batch) {
    die('Batch tidak ditemukan');
}

/* ===== DETAIL PALET ===== */
$detailStmt = $pdo->prepare("
    SELECT id_palet, nama_limbah, total_bag, total_berat
    FROM histori_batch_detail
    WHERE batch_id = ?
    ORDER BY id ASC
");
$detailStmt->execute([$batch_id]);
$detail = $detailStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Laporan Limbah Container</title>

    <style>
    @page {
        margin: 15mm;
    }

    /* ===== PRINT CLEAN ===== */
    @media print {
        .no-print {
            display: none !important;
        }
    }

    /* ===== BASE ===== */
    body {
        font-family: Arial, Helvetica, sans-serif;
        padding: 20px;
        color: #000;
    }

    /* ===== ACTION BAR ===== */
    .action-bar {
        display: flex;
        justify-content: flex-end;
        margin-bottom: 15px;
    }

    .print-btn {
        background: #d32f2f;
        color: #fff;
        border: none;
        padding: 8px 18px;
        font-size: 13px;
        cursor: pointer;
    }

    .print-btn:hover {
        background: #b71c1c;
    }

    /* ===== HEADER + INFO ===== */
    .report-info {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 20px;
        font-size: 13px;
    }

    .report-info th,
    .report-info td {
        border: 1px solid #000;
        padding: 6px;
    }

    .logo-cell {
        width: 180px;
        text-align: center;
        vertical-align: middle;
    }

    .logo-cell img {
        width: 220px;
    }

    .report-title {
        text-align: center;
    }

    .report-title h2 {
        margin: 0;
        font-size: 18px;
        letter-spacing: 1px;
    }

    .report-title h4 {
        margin: 4px 0 0;
        font-size: 12px;
        font-weight: normal;
    }

    .report-info th {
        background: #f2f2f2;
        width: 30%;
        text-align: left;
    }

    /* ===== DETAIL TABLE ===== */
    .detail {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }

    .detail th,
    .detail td {
        border: 1px solid #000;
        padding: 6px;
        text-align: center;
    }

    .detail th {
        background: #eee;
    }

    tfoot td {
        font-weight: bold;
    }

    /* ===== FOOTER ===== */
    .footer-action {
        margin-top: 20px;
    }

    .footer-action a {
        background: #555;
        color: #fff;
        padding: 8px 20px;
        text-decoration: none;
    }
    </style>
</head>

<body>

    <!-- ACTION (TIDAK IKUT KE PRINT) -->
    <div class="action-bar no-print">
        <button class="print-btn" onclick="window.print()">
            Cetak / Simpan PDF
        </button>
    </div>

    <!-- HEADER + INFO -->
    <table class="report-info">
        <tr>
            <td class="logo-cell" rowspan="7">
                <img src="../../assets/img/logo-samudera.png" alt="Logo Samudera">
            </td>
            <td colspan="2" class="report-title">
                <h2>LAPORAN LIMBAH CONTAINER</h2>
                <h4>PT. MASAJI TATANAN CONTAINER INDONESIA</h4>
            </td>
        </tr>
        <tr>
            <th>Kode Batch</th>
            <td><?= htmlspecialchars($batch['kode_batch']) ?></td>
        </tr>
        <tr>
            <th>Tanggal Masuk</th>
            <td><?= $batch['tanggal_masuk'] ?></td>
        </tr>
        <tr>
            <th>Tanggal Keluar</th>
            <td><?= $batch['tanggal_keluar'] ?></td>
        </tr>
        <tr>
            <th>Total Palet</th>
            <td><?= $batch['total_palet'] ?></td>
        </tr>
        <tr>
            <th>Total Berat (Kg)</th>
            <td><?= number_format($batch['total_berat'],2) ?></td>
        </tr>
    </table>

    <!-- DETAIL -->
    <table class="detail">
        <thead>
            <tr>
                <th>No</th>
                <th>ID Palet</th>
                <th>Nama Limbah</th>
                <th>Total Bag</th>
                <th>Total Berat (Kg)</th>
            </tr>
        </thead>
        <tbody>
            <?php
$no = 1;
$totalBerat = 0;
foreach ($detail as $d):
$totalBerat += $d['total_berat'];
?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= htmlspecialchars($d['id_palet']) ?></td>
                <td><?= htmlspecialchars($d['nama_limbah']) ?></td>
                <td><?= $d['total_bag'] ?></td>
                <td><?= number_format($d['total_berat'],2) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4">TOTAL</td>
                <td><?= number_format($totalBerat,2) ?></td>
            </tr>
        </tfoot>
    </table>

    <!-- FOOTER (TIDAK IKUT PRINT) -->
    <div class="footer-action no-print">
        <a href="histori_batch_detail.php?id=<?= $batch_id ?>">← Kembali</a>
    </div>

</body>

</html>