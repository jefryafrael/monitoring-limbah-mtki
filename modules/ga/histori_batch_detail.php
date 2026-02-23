<?php
require_once __DIR__ . '/../../config/database.php';

$batch_id = $_GET['id'] ?? 0;

/* ===== DATA BATCH ===== */
$stmt = $pdo->prepare("SELECT * FROM histori_batch WHERE id = ?");
$stmt->execute([$batch_id]);
$batch = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$batch) {
    die("Batch tidak ditemukan");
}

/* ===== DETAIL PALET ===== */
$detailStmt = $pdo->prepare("
    SELECT 
        id_palet,
        nama_limbah,
        total_bag,
        total_berat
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
    <title>Detail Batch</title>

    <style>
    body {
        font-family: Arial, Helvetica, sans-serif;
        background: #f4f6f8;
        padding: 20px;
    }

    /* ===== WRAPPER ===== */
    .wrapper {
        width: 100%;
    }

    /* ===== HEADER ===== */
    .header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
    }

    h2 {
        margin: 0;
    }

    /* ===== BUTTON ===== */
    .export-btn {
        background: #d32f2f;
        color: #fff;
        text-decoration: none;
        padding: 8px 16px;
        font-size: 13px;
        font-weight: bold;
        border-radius: 0;
    }

    .export-btn:hover {
        background: #b71c1c;
    }

    .back-btn {
        background: #555;
        color: #fff;
        border: none;
        padding: 8px 16px;
        font-size: 13px;
        cursor: pointer;
    }

    .back-btn:hover {
        background: #333;
    }

    /* ===== TABLE ===== */
    table {
        width: 100%;
        border-collapse: collapse;
        background: #fff;
        margin-bottom: 20px;
    }

    th,
    td {
        border: 1px solid #ccc;
        padding: 8px;
        text-align: center;
    }

    th {
        background: #eeeeee;
    }

    .info th {
        background: #f0f0f0;
        text-align: left;
        width: 30%;
    }

    /* ===== FOOTER ===== */
    .footer-action {
        margin-top: 10px;
    }
    </style>
</head>

<body>

    <div class="wrapper">

        <!-- HEADER -->
        <div class="header">
            <h2>DETAIL BATCH - <?= htmlspecialchars($batch['kode_batch']) ?></h2>

            <a class="export-btn" href="export_histori_batch_pdf.php?id=<?= $batch_id ?>" target="_blank">
                EXPORT PDF
            </a>
        </div>

        <!-- INFO BATCH -->
        <table class="info">
            <tr>
                <th>Kode Batch</th>
                <td><?= $batch['kode_batch'] ?></td>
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
                <td><?= number_format($batch['total_berat'], 2) ?></td>
            </tr>
        </table>

        <!-- DETAIL PALET -->
        <table>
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
                <?php if ($detail): ?>
                <?php $no = 1; foreach ($detail as $d): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= htmlspecialchars($d['id_palet']) ?></td>
                    <td><?= htmlspecialchars($d['nama_limbah']) ?></td>
                    <td><?= $d['total_bag'] ?></td>
                    <td><?= number_format($d['total_berat'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php else: ?>
                <tr>
                    <td colspan="5">Tidak ada detail palet</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- FOOTER BUTTON -->
        <div class="footer-action">
            <a href="histori_batch.php">
                <button class="back-btn">← Kembali</button>
            </a>
        </div>

    </div>

</body>

</html>