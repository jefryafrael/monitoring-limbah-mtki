<?php
session_start();
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/middleware.php';

requireLogin();

if ($_SESSION['user']['role'] !== 'ga') {
    die('Akses ditolak');
}

// Get distinct vendors for dropdown
$vendors = $pdo->query("
    SELECT DISTINCT u.id, u.username, u.vendor_type 
    FROM users u 
    JOIN limbah_input li ON li.vendor_id = u.id 
    WHERE u.role = 'vendor' 
    ORDER BY u.username
")->fetchAll(PDO::FETCH_ASSOC);

// Get distinct limbah names for dropdown
$limbah_list = $pdo->query("
    SELECT DISTINCT nama_limbah 
    FROM limbah_input 
    WHERE nama_limbah IS NOT NULL AND nama_limbah != '' 
    ORDER BY nama_limbah
")->fetchAll(PDO::FETCH_COLUMN);

// Filter parameters
$vendor_filter = isset($_GET['vendor']) ? $_GET['vendor'] : '';
$limbah_filter = isset($_GET['limbah']) ? $_GET['limbah'] : '';
$tgl_mulai = isset($_GET['tgl_mulai']) ? $_GET['tgl_mulai'] : '';
$tgl_selesai = isset($_GET['tgl_selesai']) ? $_GET['tgl_selesai'] : '';

// Build query with filters
$query = "
SELECT
    li.id AS limbah_id,
    li.status_tracking,
    li.is_confirmed_ga,
    li.nama_limbah,
    li.qty_bag,
    li.foto,
    li.created_at AS tgl_input,

    u.username AS vendor,
    u.vendor_type,

    p.id AS press_id,
    p.qty AS press_qty,
    p.kg_awal AS press_kg_awal,
    p.foto_kg_awal AS press_foto_awal,
    p.kg_akhir AS press_kg_akhir,
    p.foto_kg_akhir AS press_foto_akhir,
    p.created_at AS tgl_press

FROM limbah_input li
JOIN users u ON u.id = li.vendor_id
LEFT JOIN limbah_process p 
    ON p.limbah_input_id = li.id 
    AND p.type_process = 'press'
WHERE 1=1
";

$params = [];

if (!empty($vendor_filter)) {
    $query .= " AND u.id = ?";
    $params[] = $vendor_filter;
}

if (!empty($limbah_filter)) {
    $query .= " AND li.nama_limbah = ?";
    $params[] = $limbah_filter;
}

if (!empty($tgl_mulai)) {
    $query .= " AND DATE(li.created_at) >= ?";
    $params[] = $tgl_mulai;
}

if (!empty($tgl_selesai)) {
    $query .= " AND DATE(li.created_at) <= ?";
    $params[] = $tgl_selesai;
}

$query .= " ORDER BY li.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Hitung statistik berdasarkan data yang difilter
$total_data = count($data);
$belum_confirm = 0;
$belum_press = 0;
$belum_drying = 0;
$belum_tracking = 0;

foreach ($data as $row) {
    if ($row['is_confirmed_ga'] == 0) {
        $belum_confirm++;
    } elseif (!$row['press_id']) {
        $belum_press++;
    } elseif ($row['press_id'] && !$row['press_kg_akhir']) {
        $belum_drying++;
    } elseif ($row['status_tracking'] == 0) {
        $belum_tracking++;
    }
}

function kg($v){
    if ($v === null) return '-';
    return rtrim(rtrim(number_format($v,2),'0'),'.').' kg';
}

function formatDateTime($datetime) {
    if (!$datetime) return '-';
    return date('d/m/Y H:i', strtotime($datetime));
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard GA - <?= APP_NAME ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;600;700&display=swap" rel="stylesheet">
    <!-- CSS GA Dashboard -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/ga_dashboard.css">
</head>

<body>

    <!-- ================= HEADER ================= -->
    <header class="header">
        <div class="header-container">
            <div class="brand"><?= APP_NAME ?> - GA</div>
            <div class="nav-container">
                <a href="<?= BASE_URL ?>/modules/ga/entry_tracking.php" class="nav-btn">Entry Tracking</a>
                <a href="<?= BASE_URL ?>/modules/ga/histori_batch.php" class="nav-btn">Histori Batch</a>
                <a href="<?= BASE_URL ?>/modules/auth/logout.php" class="nav-btn">Logout</a>
            </div>
        </div>
    </header>

    <!-- ================= MAIN CONTENT ================= -->
    <main class="main-content">
        <!-- FILTER CARD (WITH STATS ON TOP AND FILTER BELOW) -->
        <div class="filter-card">
            <!-- STATS CARDS (TOP SECTION) -->
            <div class="stats-section">
                <div class="stats-title">Status Pending</div>
                <div class="stats-grid">
                    <!-- Card 1: Belum Konfirmasi -->
                    <div class="stat-card urgent" onclick="scrollToFirstUnconfirmed()">
                        <div class="stat-header">
                            <div class="stat-icon urgent">⚠️</div>
                            <div class="stat-badge badge-urgent"><?= $belum_confirm ?></div>
                        </div>
                        <div class="stat-content">
                            <h3>Belum Konfirmasi</h3>
                            <div class="stat-number"><?= $belum_confirm ?></div>
                            <div class="stat-subtitle">Perlu validasi</div>
                        </div>
                    </div>

                    <!-- Card 2: Belum Input Press -->
                    <div class="stat-card warning" onclick="scrollToFirstUnpressed()">
                        <div class="stat-header">
                            <div class="stat-icon warning">⏳</div>
                            <div class="stat-badge badge-warning"><?= $belum_press ?></div>
                        </div>
                        <div class="stat-content">
                            <h3>Belum Press</h3>
                            <div class="stat-number"><?= $belum_press ?></div>
                            <div class="stat-subtitle">Menunggu proses</div>
                        </div>
                    </div>

                    <!-- Card 3: Belum Drying -->
                    <div class="stat-card info" onclick="scrollToFirstUndried()">
                        <div class="stat-header">
                            <div class="stat-icon info">🔥</div>
                            <div class="stat-badge badge-info"><?= $belum_drying ?></div>
                        </div>
                        <div class="stat-content">
                            <h3>Belum Drying</h3>
                            <div class="stat-number"><?= $belum_drying ?></div>
                            <div class="stat-subtitle">Perlu pengeringan</div>
                        </div>
                    </div>

                    <!-- Card 4: Belum Tracking -->
                    <div class="stat-card success" onclick="scrollToFirstUntracked()">
                        <div class="stat-header">
                            <div class="stat-icon success">📋</div>
                            <div class="stat-badge badge-success"><?= $belum_tracking ?></div>
                        </div>
                        <div class="stat-content">
                            <h3>Belum Tracking</h3>
                            <div class="stat-number"><?= $belum_tracking ?></div>
                            <div class="stat-subtitle">Perlu entry tracking</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- FILTER FORM (BOTTOM SECTION) -->
            <div class="filter-section">
                <div class="card-title">Filter Data</div>
                <form method="GET" action="" class="filter-form">
                    <div class="form-group">
                        <label class="form-label">Pilih Vendor</label>
                        <select name="vendor" class="form-select">
                            <option value="">Semua Vendor</option>
                            <?php foreach ($vendors as $vendor): ?>
                            <option value="<?= $vendor['id'] ?>"
                                <?= $vendor_filter == $vendor['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($vendor['username']) ?>
                                (<?= htmlspecialchars($vendor['vendor_type']) ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Pilih Limbah</label>
                        <select name="limbah" class="form-select">
                            <option value="">Semua Limbah</option>
                            <?php foreach ($limbah_list as $limbah): ?>
                            <option value="<?= htmlspecialchars($limbah) ?>"
                                <?= $limbah_filter == $limbah ? 'selected' : '' ?>>
                                <?= htmlspecialchars($limbah) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Tanggal Mulai</label>
                        <input type="date" name="tgl_mulai" class="form-input"
                            value="<?= htmlspecialchars($tgl_mulai) ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Tanggal Selesai</label>
                        <input type="date" name="tgl_selesai" class="form-input"
                            value="<?= htmlspecialchars($tgl_selesai) ?>">
                    </div>

                    <div class="filter-actions">
                        <button type="submit" class="btn-filter">Terapkan Filter</button>
                        <a href="dashboard.php" class="btn-reset">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- DATA TABLE CONTAINER -->
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="col-no">No</th>
                        <th class="col-vendor">Vendor</th>
                        <th class="col-limbah">Limbah</th>
                        <th class="col-qty">Qty</th>
                        <th class="col-foto">Foto</th>
                        <th class="col-tgl">Tgl Input</th>

                        <!-- Press Header -->
                        <th colspan="6" style="text-align: center;">Press</th>

                        <!-- Drying Header -->
                        <th colspan="4" style="text-align: center;">Drying</th>

                        <th class="col-aksi">Aksi</th>
                    </tr>
                    <tr class="table-header-group">
                        <th></th>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th></th>

                        <!-- Press Sub-Headers -->
                        <th class="col-status">Status</th>
                        <th class="col-qty">Qty</th>
                        <th class="col-kg">Kg Awal</th>
                        <th class="col-foto">Foto</th>
                        <th class="col-kg">Kg Akhir</th>
                        <th class="col-tgl">Tgl Press</th>

                        <!-- Drying Sub-Headers -->
                        <th class="col-status">Status</th>
                        <th class="col-kg">Kg</th>
                        <th class="col-foto">Foto</th>
                        <th class="col-tgl">Tgl Drying</th>

                        <th></th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (empty($data)): ?>
                    <tr>
                        <td colspan="17" style="text-align: center; padding: 40px; color: #666;">
                            <div class="no-data">
                                <div class="no-data-icon">📊</div>
                                <div class="no-data-text">
                                    <?php if (!empty($vendor_filter) || !empty($limbah_filter) || !empty($tgl_mulai) || !empty($tgl_selesai)): ?>
                                    Tidak ada data ditemukan untuk filter yang dipilih.
                                    <?php else: ?>
                                    Belum ada data limbah.
                                    <?php endif; ?>
                                </div>
                                <div class="no-data-subtext">
                                    <?php if (!empty($vendor_filter) || !empty($limbah_filter) || !empty($tgl_mulai) || !empty($tgl_selesai)): ?>
                                    Coba atur filter yang berbeda
                                    <?php else: ?>
                                    Vendor belum melakukan input limbah
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php $no=1; foreach($data as $d): ?>
                    <tr
                        data-status="<?= $d['is_confirmed_ga'] == 0 ? 'unconfirmed' : ($d['press_id'] ? ($d['press_kg_akhir'] ? ($d['status_tracking'] == 0 ? 'untracked' : 'complete') : 'undried') : 'unpressed') ?>">
                        <td><?= $no++ ?></td>
                        <td>
                            <div class="vendor-info">
                                <?= htmlspecialchars($d['vendor']) ?>
                                <div class="vendor-type"><?= htmlspecialchars($d['vendor_type']) ?></div>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($d['nama_limbah']) ?></td>
                        <td style="text-align: center;"><?= $d['qty_bag'] ?></td>

                        <td style="text-align: center;">
                            <?php if($d['foto']): ?>
                            <button class="btn-view"
                                onclick="openImage('<?= BASE_URL ?>/uploads/limbah/<?= $d['foto'] ?>')">View</button>
                            <?php else: ?>-<?php endif; ?>
                        </td>

                        <td class="date-time-value">
                            <span class="date"><?= date('d/m/Y', strtotime($d['tgl_input'])) ?></span>
                            <span class="time"><?= date('H:i', strtotime($d['tgl_input'])) ?></span>
                        </td>

                        <!-- PRESS -->
                        <td style="text-align: center;">
                            <span class="status-badge <?= $d['press_id'] ? 'badge-yes' : 'badge-no' ?>">
                                <?= $d['press_id'] ? '✓' : '-' ?>
                            </span>
                        </td>
                        <td style="text-align: center;"><?= $d['press_qty'] ?? '-' ?></td>
                        <td style="text-align: center;"><span class="kg-value"><?= kg($d['press_kg_awal']) ?></span>
                        </td>

                        <td style="text-align: center;">
                            <?php if(!empty($d['press_foto_awal'])): ?>
                            <button class="btn-view"
                                onclick="openImage('<?= BASE_URL ?>/uploads/press/<?= $d['press_foto_awal'] ?>')">View</button>
                            <?php else: ?>-<?php endif; ?>
                        </td>

                        <td style="text-align: center;"><span class="kg-value"><?= kg($d['press_kg_akhir']) ?></span>
                        </td>
                        <td class="date-time-value" style="text-align: center;">
                            <?php if($d['tgl_press']): ?>
                            <span class="date"><?= date('d/m/Y', strtotime($d['tgl_press'])) ?></span>
                            <span class="time"><?= date('H:i', strtotime($d['tgl_press'])) ?></span>
                            <?php else: ?>-<?php endif; ?>
                        </td>

                        <!-- DRYING -->
                        <td style="text-align: center;">
                            <span class="status-badge <?= $d['press_kg_akhir'] ? 'badge-yes' : 'badge-no' ?>">
                                <?= $d['press_kg_akhir'] ? '✓' : '-' ?>
                            </span>
                        </td>
                        <td style="text-align: center;">
                            <?php if($d['press_kg_akhir']): ?>
                            <span class="kg-value"><?= kg($d['press_kg_akhir']) ?></span>
                            <?php else: ?>-<?php endif; ?>
                        </td>

                        <td style="text-align: center;">
                            <?php if(!empty($d['press_foto_akhir'])): ?>
                            <button class="btn-view"
                                onclick="openImage('<?= BASE_URL ?>/uploads/press/<?= $d['press_foto_akhir'] ?>')">View</button>
                            <?php else: ?>-<?php endif; ?>
                        </td>

                        <td class="date-time-value" style="text-align: center;">
                            <?php if($d['press_kg_akhir']): ?>
                            <span class="date"><?= date('d/m/Y', strtotime($d['tgl_press'])) ?></span>
                            <span class="time"><?= date('H:i', strtotime($d['tgl_press'])) ?></span>
                            <?php else: ?>-<?php endif; ?>
                        </td>

                        <!-- AKSI -->
                        <td style="text-align: center;">
                            <?php if ($d['is_confirmed_ga'] == 0): ?>

                            <form method="post" action="confirm_limbah.php" style="margin:0; display:inline;">
                                <input type="hidden" name="id" value="<?= $d['limbah_id'] ?>">
                                <button type="submit" class="btn-action btn-confirm">Konfirmasi</button>
                            </form>

                            <?php elseif (!$d['press_id']): ?>

                            <button onclick="openPressAwal(<?= $d['limbah_id'] ?>)" class="btn-action btn-input">Input
                                Press</button>

                            <?php elseif ($d['press_id'] && !$d['press_kg_akhir']): ?>

                            <button onclick="openPressAkhir(<?= $d['press_id'] ?>)" class="btn-action btn-input">Kg
                                Akhir</button>

                            <?php elseif ($d['status_tracking'] == 0): ?>

                            <form method="post" action="<?= BASE_URL ?>/modules/ga/submit_tracking.php"
                                style="margin:0; display:inline;">
                                <input type="hidden" name="limbah_id" value="<?= $d['limbah_id'] ?>">
                                <button type="submit" class="btn-action btn-tracking">Submit Tracking</button>
                            </form>

                            <?php elseif ($d['status_tracking'] == 1): ?>

                            <a href="<?= BASE_URL ?>/modules/ga/entry_tracking.php?limbah_id=<?= $d['limbah_id'] ?>"
                                style="text-decoration:none;">
                                <button class="btn-action btn-tracking">Entry Tracking</button>
                            </a>

                            <?php else: ?>

                            <button class="btn-action btn-disabled">Selesai</button>

                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <!-- MODAL FOTO -->
    <div class="modal-overlay" id="imageModal">
        <div class="modal-card">
            <div class="modal-header">
                <div class="modal-title">Preview Foto</div>
                <button class="modal-close" onclick="closeImage()">×</button>
            </div>
            <div class="modal-body">
                <img id="previewImage" class="image-preview">
            </div>
        </div>
    </div>

    <!-- MODAL PRESS AWAL -->
    <div class="modal-overlay" id="modalPressAwal">
        <div class="modal-card">
            <div class="modal-header">
                <div class="modal-title">Input Press Awal</div>
                <button class="modal-close" onclick="closePressAwal()">×</button>
            </div>
            <div class="modal-body">
                <form method="post" action="press_store_awal.php" enctype="multipart/form-data" class="modal-form">
                    <input type="hidden" name="limbah_id" id="pressAwalId">

                    <div class="form-group">
                        <label class="form-label">Qty (Bag)</label>
                        <input type="number" name="qty" class="form-input" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Kg Awal</label>
                        <input type="number" step="0.01" name="kg_awal" class="form-input" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Foto Kg Awal</label>
                        <input type="file" name="foto_kg_awal" class="form-input" accept="image/*" required>
                    </div>

                    <div class="form-actions">
                        <button type="button" onclick="closePressAwal()" class="btn-cancel">Batal</button>
                        <button type="submit" class="btn-submit">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL PRESS AKHIR -->
    <div class="modal-overlay" id="modalPressAkhir">
        <div class="modal-card">
            <div class="modal-header">
                <div class="modal-title">Input Kg Akhir</div>
                <button class="modal-close" onclick="closePressAkhir()">×</button>
            </div>
            <div class="modal-body">
                <form method="post" action="press_store_akhir.php" enctype="multipart/form-data" class="modal-form">
                    <input type="hidden" name="press_id" id="pressAkhirId">

                    <div class="form-group">
                        <label class="form-label">Kg Akhir</label>
                        <input type="number" step="0.01" name="kg_akhir" class="form-input" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Foto Kg Akhir</label>
                        <input type="file" name="foto_kg_akhir" class="form-input" accept="image/*" required>
                    </div>

                    <div class="form-actions">
                        <button type="button" onclick="closePressAkhir()" class="btn-cancel">Batal</button>
                        <button type="submit" class="btn-submit">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="<?= BASE_URL ?>/assets/js/ga_dashboard.js"></script>

</body>

</html>