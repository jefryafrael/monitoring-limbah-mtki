<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/middleware.php';
require_once __DIR__ . '/../../config/app.php';

requireLogin();
requireRole('ga');

$data = $pdo->query("
    SELECT 
        hb.id,
        hb.kode_batch,
        hb.tanggal_masuk,
        hb.tanggal_keluar,
        hb.total_palet,
        SUM(hbd.total_bag) AS total_bag,
        hb.total_berat
    FROM histori_batch hb
    LEFT JOIN histori_batch_detail hbd ON hbd.batch_id = hb.id
    GROUP BY hb.id
    ORDER BY hb.tanggal_keluar DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Histori Pengangkutan - <?= APP_NAME ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;600;700&display=swap" rel="stylesheet">
    <!-- CSS GA Histori Batch -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/ga_histori_batch.css">
</head>

<body>

    <!-- ================= HEADER (SAMA PERSIS DENGAN ENTRY) ================= -->
    <header class="header">
        <div class="header-container">
            <div class="brand"><?= APP_NAME ?> - Entry Tracking</div>
            <div class="nav-buttons">
                <a href="<?= BASE_URL ?>/modules/ga/dashboard.php" class="nav-btn">← Dashboard</a>
                <!-- INI BEDANYA: Di entry tracking link ke "Histori Batch", di sini link ke "Entry Tracking" -->
                <a href="<?= BASE_URL ?>/modules/ga/entry_tracking.php" class="nav-btn">← Entry Tracking</a>
                <a href="<?= BASE_URL ?>/modules/auth/logout.php" class="nav-btn">Logout</a>
            </div>
        </div>
    </header>

    <!-- ================= MAIN CONTENT ================= -->
    <main class="main-content">

        <div class="content-section">
            <div class="section-title">📋 HISTORI PENGANGKUTAN (PER BATCH)</div>

            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Batch</th>
                            <th>Tgl Masuk</th>
                            <th>Tgl Keluar</th>
                            <th class="text-center">Total Palet</th>
                            <th class="text-center">Total Bag</th>
                            <th class="text-center">Total Berat (Kg)</th>
                            <th class="action-column">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (!$data): ?>
                        <tr>
                            <td colspan="8">
                                <div class="no-data">
                                    <div class="no-data-icon">📊</div>
                                    <div class="no-data-text">Belum ada histori pengangkutan</div>
                                    <div class="no-data-subtext">Data akan muncul setelah konfirmasi pengangkutan
                                        dilakukan</div>
                                </div>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php $no = 1; foreach($data as $row): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td>
                                <span class="batch-code"><?= htmlspecialchars($row['kode_batch']) ?></span>
                            </td>
                            <td class="date-cell"><?= $row['tanggal_masuk'] ?></td>
                            <td class="date-cell"><?= $row['tanggal_keluar'] ?></td>
                            <td class="text-center"><?= $row['total_palet'] ?></td>
                            <td class="text-center"><?= $row['total_bag'] ?? 0 ?></td>
                            <td class="text-center weight-cell"><?= number_format($row['total_berat'], 2) ?></td>
                            <td class="action-column">
                                <!-- Menggunakan button style yang sama dengan entry tracking -->
                                <a href="histori_batch_detail.php?id=<?= $row['id'] ?>" class="btn-table">
                                    Lihat Detail
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="back-button-container">
            <a href="<?= BASE_URL ?>/modules/ga/entry_tracking.php" class="btn-back">
                ← Kembali ke Entry Tracking
            </a>
        </div>

    </main>

    <script src="<?= BASE_URL ?>/assets/js/ga_histori_batch.js"></script>

</body>

</html>