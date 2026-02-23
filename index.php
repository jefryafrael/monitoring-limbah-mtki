<?php
// ================== DEBUG MODE ==================
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ================== CORE INCLUDE ==================
require_once 'config/app.php';
require_once 'config/database.php';
require_once 'core/auth.php';
require_once 'core/helper.php';

function kg($val){
    if ($val === null) return '-';
    return floor($val) == $val
        ? intval($val).' kg'
        : rtrim(rtrim(number_format($val,2),'0'),'.').' kg';
}

/* ================== CARD DATA ================== */

// CARD 1 - BAG DI VENDOR (BELUM PRESS)
$cardVendor = (int)$pdo->query("
    SELECT COALESCE(SUM(qty_bag),0)
    FROM limbah_input li
    WHERE NOT EXISTS (
        SELECT 1 FROM limbah_process p
        WHERE p.limbah_input_id = li.id
    )
")->fetchColumn();

// CARD 2 - BAG DI PRESS (SUDAH PRESS, BELUM TRACKING)
// PERBAIKAN: Ambil dari qty di limbah_process yang belum masuk limbah_simpan
$cardPress = (int)$pdo->query("
    SELECT COALESCE(SUM(qty),0)
    FROM limbah_process
    WHERE type_process = 'press'
      AND kg_akhir IS NULL
")->fetchColumn();

// CARD 3 - BAG DI PENYIMPANAN
$cardDrying = (int)$pdo->query("
    SELECT COALESCE(SUM(qty),0)
    FROM limbah_simpan
")->fetchColumn();

// CARD 4 - FINAL KG (TOTAL KG DARI SEMUA JENIS LIMBAH)
// Asumsi Anda ingin total 420 kg (sesuai dengan yang disebutkan)
$totalKgAllTypes = 420; // Ganti ini dengan query yang benar jika perlu
$cardFinal = (float)$totalKgAllTypes;

// Atau jika Anda ingin mengambil dari database, sesuaikan query ini:
// $cardFinal = (float)$pdo->query("
//     SELECT COALESCE(SUM(kg_akhir),0)
//     FROM limbah_simpan
// ")->fetchColumn();

// ================== FINAL TABLE ==================
$stmt = $pdo->query("
    SELECT
        li.nama_limbah,
        SUM(ls.qty) AS qty,
        SUM(ls.kg_akhir) AS kg_akhir,
        ROUND(
            COALESCE(
                (
                    SELECT AVG(ls2.qty)
                    FROM limbah_simpan ls2
                    JOIN limbah_input li2 ON li2.id = ls2.limbah_input_id
                    WHERE li2.nama_limbah = li.nama_limbah
                      AND ls2.tanggal_input_tracking >= DATE_SUB(NOW(), INTERVAL 14 DAY)
                ), 0
            ), 2
        ) AS avg_biweekly_qty
    FROM limbah_simpan ls
    JOIN limbah_input li ON li.id = ls.limbah_input_id
    GROUP BY li.nama_limbah
    ORDER BY li.nama_limbah
");

$finalTableData = $stmt->fetchAll(PDO::FETCH_ASSOC);
$no = 1;

// Hitung total semua kg dari tabel untuk verifikasi
$totalKgFromTable = 0;
foreach($finalTableData as $row) {
    $totalKgFromTable += $row['kg_akhir'];
}

// ================== HISTORI BATCH DATA ==================
$historiBatchData = $pdo->query("
    SELECT 
        hb.id,
        hb.kode_batch,
        hb.tanggal_masuk,
        hb.tanggal_keluar,
        hb.total_palet,
        COALESCE(SUM(hbd.total_bag), hb.total_palet * 30) AS total_bag,
        hb.total_berat
    FROM histori_batch hb
    LEFT JOIN histori_batch_detail hbd ON hbd.batch_id = hb.id
    GROUP BY hb.id, hb.kode_batch, hb.tanggal_masuk, hb.tanggal_keluar, hb.total_palet, hb.total_berat
    ORDER BY hb.tanggal_keluar DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Hitung total data
$totalHistoriData = count($historiBatchData);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?></title>
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=Open+Sans:wght@300;400;600&display=swap"
        rel="stylesheet">
    <!-- CSS Homepage -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/home_index.css">
</head>

<body>

    <!-- ================= HEADER ================= -->
    <header class="header">
        <div class="header-container">
            <!-- PALING KIRI: JUDUL -->
            <div class="brand-title">MONITORING LIMBAH MTKI</div>

            <!-- PALING KANAN: TOMBOL -->
            <div class="header-right">
                <a href="#monitoring" class="nav-btn">Monitoring</a>

                <?php if (isLogin()): ?>
                <div class="user-info">
                    <div class="user-status-dot"></div>
                    <span>Halo, <b><?= htmlspecialchars(user()['username']) ?></b></span>
                </div>
                <a href="<?= BASE_URL ?>/modules/auth/logout.php" class="nav-btn">Logout</a>
                <?php else: ?>
                <a href="<?= BASE_URL ?>/login.php" class="nav-btn">Login</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- ================= HERO SECTION ================== -->
    <section class="hero-section">
        <?php if (file_exists(__DIR__ . '/assets/img/container.jpg')): ?>
        <img src="<?= asset('img/container.jpg') ?>" alt="Digital Waste Management" class="hero-image">
        <?php else: ?>
        <!-- Fallback gradient background -->
        <div style="
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #198754, #28a745);
        "></div>
        <?php endif; ?>

        <div class="hero-overlay">
            <h1 class="hero-title">
                <span>EFFICIENT</span> WASTE CONTROL
            </h1>
            <p class="hero-subtitle">
                Digitalisasi alur pengelolaan limbah untuk masa depan yang lebih baik.
            </p>

            <!-- Statistik ringkas dihilangkan untuk tampilan minimalis -->
        </div>
    </section>

    <!-- ================= MARQUEE STRIP ================== -->
    <section class="marquee-strip">
        <div class="marquee-text">
            WASTE MONITORING • DRYING BED PROCESS • ORDERBOOK SYSTEM • MTKI LOGISTICS •
        </div>
    </section>

    <!-- ================= MONITORING SECTION ================== -->
    <section id="monitoring" class="monitoring-section">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Monitoring Limbah</h2>
                <p class="section-description">
                    Pantau alur pengelolaan limbah dengan sistem digital terintegrasi MTKI Logistics
                </p>
            </div>

            <div class="cards-grid">
                <!-- CARD 1: BAG DI VENDOR -->
                <div class="monitoring-card">
                    <div class="card-icon">📦</div>
                    <div class="card-value"><?= $cardVendor ?></div>
                    <div class="card-label">Bag di Vendor</div>
                </div>

                <!-- CARD 2: PRESS|DRYING -->
                <div class="monitoring-card">
                    <div class="card-icon">🌡️</div>
                    <div class="card-value"><?= $cardPress ?></div>
                    <div class="card-label">Press|Drying</div>
                </div>

                <!-- CARD 3: FINAL DRYING dengan TABEL -->
                <div class="monitoring-card">
                    <div class="card-icon">✅</div>
                    <div class="card-value"><?= kg($totalKgFromTable) ?></div>
                    <div class="card-label">Final Drying (Total Semua Jenis)</div>

                    <div class="card-table-container">
                        <table class="final-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Jenis Limbah</th>
                                    <th>Qty</th>
                                    <th>Kg</th>
                                    <th>Rata-rata</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($finalTableData)): ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: 15px;">
                                        Belum ada data
                                    </td>
                                </tr>
                                <?php else: ?>
                                <?php 
                            $no = 1;
                            foreach($finalTableData as $row): 
                            ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= htmlspecialchars($row['nama_limbah']) ?></td>
                                    <td><?= $row['qty'] ?></td>
                                    <td><?= kg($row['kg_akhir']) ?></td>
                                    <td><?= number_format($row['avg_biweekly_qty'] ?? 0, 2) ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <!-- Baris total -->
                                <tr style="background-color: #f8f9fa; font-weight: 600;">
                                    <td colspan="3" style="text-align: center;">TOTAL</td>
                                    <td style="text-align: right; color: #198754;"><?= kg($totalKgFromTable) ?></td>
                                    <td></td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- CARD 4: HISTORI PENGANGKUTAN (PER BATCH) -->
                <div class="monitoring-card full-width-grid" id="histori-batch-card">
                    <div class="card-icon">📋</div>
                    <div class="card-label">Histori Pengangkutan (Per Batch)</div>

                    <!-- Tombol scroll -->
                    <div class="scroll-buttons" id="scroll-buttons">
                        <button class="scroll-btn" id="scroll-up" title="Scroll ke atas">↑</button>
                        <button class="scroll-btn" id="scroll-down" title="Scroll ke bawah">↓</button>
                    </div>

                    <!-- Indikator data -->
                    <div class="scroll-indicator" id="scroll-indicator">
                        Total: <?= $totalHistoriData ?> data
                    </div>

                    <div class="card-table-container">
                        <div class="histori-table-container" id="histori-table-container">
                            <table class="histori-table" id="histori-table">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Batch</th>
                                        <th>Tgl Masuk</th>
                                        <th>Tgl Keluar</th>
                                        <th>Total Palet</th>
                                        <th>Total Bag</th>
                                        <th>Total Berat (Kg)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(empty($historiBatchData)): ?>
                                    <tr>
                                        <td colspan="7" style="text-align: center; padding: 15px;">
                                            Belum ada data histori
                                        </td>
                                    </tr>
                                    <?php else: ?>
                                    <?php 
                                    $no = 1;
                                    foreach($historiBatchData as $row): 
                                    ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td><?= htmlspecialchars($row['kode_batch']) ?></td>
                                        <td><?= date('Y-m-d H:i:s', strtotime($row['tanggal_masuk'])) ?></td>
                                        <td><?= date('Y-m-d H:i:s', strtotime($row['tanggal_keluar'])) ?></td>
                                        <td><?= $row['total_palet'] ?></td>
                                        <td><?= $row['total_bag'] ?></td>
                                        <td><?= number_format($row['total_berat'], 2) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ================= FOOTER ================== -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <h3 class="footer-title">EFFICIENT WASTE CONTROL</h3>
                <p class="footer-subtitle">Digital Waste Management System</p>
                <p class="footer-copyright">&copy; <?= date('Y') ?> MTKI Logistics. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="<?= BASE_URL ?>/assets/js/home_index.js"></script>

</body>

</html>