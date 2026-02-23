<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../../config/app.php';
require_once '../../config/database.php';
require_once '../../core/auth.php';
require_once '../../core/helper.php';

// ================== AUTH ==================
if (!isLogin() || user()['role'] !== 'ga') {
    header('Location: ' . BASE_URL);
    exit;
}

// ================== QUERY REKAP ==================
$sql = "
    SELECT 
        DATE(p.created_at) AS periode,
        v._vendor,
        v.kode_vendor,
        SUM(p.kg_akhir) AS total_qty
    FROM limbah_process p
    JOIN limbah_input i ON i.id = p.limbah_input_id
    JOIN limbah_vendor v ON v.id = i.limbah_vendor_id
    WHERE p.type_process = 'drying'
    GROUP BY DATE(p.created_at), v.id
    ORDER BY periode ASC
";

$data = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

// ================== GENERATE BATCH ==================
$batchCounter = [];

foreach ($data as &$row) {
    $vendor = $row['kode_vendor']; // devo1 / devo2

    if (!isset($batchCounter[$vendor])) {
        $batchCounter[$vendor] = 1;
    }

    $prefix = ($vendor === 'devo1') ? 'D1' : 'D2';

    $row['batch'] = $prefix . '-' . str_pad($batchCounter[$vendor], 2, '0', STR_PAD_LEFT);
    $batchCounter[$vendor]++;
}
unset($row);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Periode - GA</title>
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<body>

<header class="header">
    <div class="logo">Rekap Periode Limbah</div>
    <div class="menu">
        <a href="<?= BASE_URL ?>/modules/ga/dashboard.php">Dashboard</a>
        <a href="<?= BASE_URL ?>/modules/auth/logout.php">Logout</a>
    </div>
</header>

<section class="monitoring">
    <h2>Rekap Produksi Per Periode</h2>

    <table border="1" cellpadding="10" cellspacing="0" width="100%">
        <thead>
            <tr>
                <th>Batch</th>
                <th>Vendor</th>
                <th>Qty (Kg)</th>
                <th>Periode</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($data) === 0): ?>
                <tr>
                    <td colspan="4" align="center">Data belum tersedia</td>
                </tr>
            <?php else: ?>
                <?php foreach ($data as $row): ?>
                    <tr>
                        <td><?= $row['batch'] ?></td>
                        <td><?= htmlspecialchars($row['nama_vendor']) ?></td>
                        <td><?= number_format($row['total_qty'], 2) ?></td>
                        <td><?= $row['periode'] ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</section>

</body>
</html>
