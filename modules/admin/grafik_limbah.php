<?php
// Include file yang diperlukan
require_once __DIR__ . '/../../core/session.php';
require_once __DIR__ . '/../../core/auth.php';

// Cek apakah user sudah login dan role admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

// Ambil data user dari session
$user = $_SESSION['user'];

// Database configuration
$db_config = [
    'host' => 'localhost',
    'dbname' => 'monitoring_limbah_final',
    'username' => 'root',
    'password' => ''
];

// Create PDO connection
try {
    $pdo = new PDO(
        "mysql:host={$db_config['host']};dbname={$db_config['dbname']};charset=utf8mb4",
        $db_config['username'],
        $db_config['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die('<div style="padding: 20px; font-family: Arial; text-align: center;">
            <h1 style="color: #dc2626;">Database Error</h1>
            <p>Silakan hubungi administrator.</p>
            <p><small>Error: ' . htmlspecialchars($e->getMessage()) . '</small></p>
         </div>');
}

// Function untuk format berat
function formatKg($val) {
    if ($val === null || $val === '' || !is_numeric($val)) return '0.00 Kg';
    return number_format(floatval($val), 2) . ' Kg';
}

// Function untuk format angka
function formatNumber($num) {
    if ($num === null || $num === '' || !is_numeric($num)) return '0';
    return number_format(floatval($num));
}

// Ambil data statistik real-time dengan error handling
$stats = [];

try {
    // 1. Statistik Tracking
    $tracking_stats = ['total_tracking' => 0, 'total_bag_tracking' => 0, 'total_berat_tracking' => 0, 'avg_hari' => 0];
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_tracking,
            COALESCE(SUM(qty), 0) as total_bag_tracking,
            COALESCE(SUM(kg_akhir), 0) as total_berat_tracking,
            COALESCE(AVG(DATEDIFF(CURDATE(), tanggal_input_tracking)), 0) as avg_hari
        FROM limbah_simpan
        WHERE status_proses = 0
    ");
    $tracking_stats = $stmt->fetch();
    
    // 2. Statistik Produksi
    $produksi_stats = ['total_produksi' => 0, 'total_sisa_bag' => 0, 'total_berat_produksi' => 0, 'selesai' => 0, 'sebagian' => 0, 'belum' => 0];
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_produksi,
            COALESCE(SUM(sisa_bag), 0) as total_sisa_bag,
            COALESCE(SUM(berat_akhir), 0) as total_berat_produksi,
            COUNT(CASE WHEN status = 'Selesai' THEN 1 END) as selesai,
            COUNT(CASE WHEN status = 'Sebagian' THEN 1 END) as sebagian,
            COUNT(CASE WHEN status = 'Belum' THEN 1 END) as belum
        FROM limbah_produksi
        WHERE sisa_bag > 0
    ");
    $produksi_stats = $stmt->fetch();
    
    // 3. Statistik Gudang
    $gudang_stats = ['total_palet' => 0, 'dalam_gudang' => 0, 'siap_angkut' => 0, 'email_dikirim' => 0, 'total_bag_gudang' => 0, 'total_berat_gudang' => 0];
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_palet,
            COALESCE(SUM(CASE WHEN status_lokasi = 'Dalam Gudang' THEN 1 ELSE 0 END), 0) as dalam_gudang,
            COALESCE(SUM(CASE WHEN status_angkut = 'Siap Angkut' THEN 1 ELSE 0 END), 0) as siap_angkut,
            COALESCE(SUM(CASE WHEN status_angkut = 'Email Dikirim' THEN 1 ELSE 0 END), 0) as email_dikirim,
            COALESCE(SUM(total_bag), 0) as total_bag_gudang,
            COALESCE(SUM(total_berat), 0) as total_berat_gudang
        FROM gudang_palet
    ");
    $gudang_stats = $stmt->fetch();
    
    // 4. Statistik Proses
    $process_stats = ['total_process' => 0, 'total_qty_processed' => 0, 'total_kg_akhir' => 0];
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_process,
            COALESCE(SUM(qty), 0) as total_qty_processed,
            COALESCE(SUM(kg_akhir), 0) as total_kg_akhir
        FROM limbah_process
        WHERE type_process = 'press'
    ");
    $process_stats = $stmt->fetch();
    
    // 5. Status Kapasitas Gudang
    $gudang_kapasitas = $gudang_stats['dalam_gudang'] ?? 0;
    $kapasitas_penuh = $gudang_kapasitas >= 16;
    $persentase_gudang = $gudang_kapasitas > 0 ? min(100, ($gudang_kapasitas / 16) * 100) : 0;
    
} catch (Exception $e) {
    // Tetap lanjut dengan data default
    $gudang_kapasitas = 0;
    $kapasitas_penuh = false;
    $persentase_gudang = 0;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grafik Limbah - Dashboard Admin</title>

    <!-- CSS Libraries -->
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <style>
    /* ================== GLOBAL STYLES ================== */
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Open Sans', sans-serif;
        background-color: #f8fafc;
        color: #1f2937;
        line-height: 1.6;
        min-height: 100vh;
    }

    /* ================== SIDEBAR ================== */
    .sidebar {
        width: 250px;
        background: white;
        border-right: 2px solid #059669;
        position: fixed;
        top: 0;
        left: 0;
        height: 100vh;
        z-index: 1000;
        box-shadow: 2px 0 8px rgba(0, 0, 0, 0.1);
    }

    .sidebar-header {
        padding: 25px 20px;
        border-bottom: 2px solid #e5e7eb;
        background: #059669;
    }

    .user-info {
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .user-avatar {
        width: 50px;
        height: 50px;
        background: white;
        border: 2px solid white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 20px;
        color: #059669;
    }

    .user-details {
        color: white;
    }

    .user-name {
        font-weight: 700;
        font-size: 16px;
        margin-bottom: 3px;
    }

    .user-role {
        font-size: 13px;
        opacity: 0.9;
    }

    .sidebar-menu {
        padding: 20px 0;
    }

    .menu-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 15px 20px;
        color: #4b5563;
        text-decoration: none;
        font-weight: 600;
        font-size: 14px;
        border-left: 4px solid transparent;
        transition: all 0.2s;
        border-bottom: 1px solid #f3f4f6;
    }

    .menu-item:hover {
        background: #f9fafb;
        color: #059669;
        border-left-color: #059669;
    }

    .menu-item.active {
        background: #f0f9ff;
        color: #059669;
        border-left-color: #059669;
    }

    .menu-item i {
        font-size: 18px;
        width: 24px;
    }

    .logout-item {
        margin-top: 20px;
        border-top: 2px solid #e5e7eb;
        padding-top: 15px;
    }

    .logout-item .menu-item {
        color: #dc2626;
    }

    .logout-item .menu-item:hover {
        background: #fee2e2;
        color: #b91c1c;
        border-left-color: #dc2626;
    }

    /* ================== MAIN CONTENT ================== */
    .main-content {
        margin-left: 250px;
        padding: 20px;
        min-height: 100vh;
    }

    /* ================== HEADER ================== */
    .content-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        padding-bottom: 20px;
        border-bottom: 2px solid #059669;
        flex-wrap: wrap;
        gap: 15px;
    }

    .page-title {
        font-size: 24px;
        font-weight: 800;
        color: #1f2937;
    }

    .page-subtitle {
        font-size: 14px;
        color: #6b7280;
        margin-top: 5px;
    }

    .action-buttons {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    /* ================== STATS GRID ================== */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .stat-card {
        background: white;
        border: 2px solid;
        padding: 25px 20px;
        text-align: center;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        transition: transform 0.2s;
    }

    .stat-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    }

    /* ================== CARD COLORS ================== */
    .stat-card.blue {
        border-color: #3b82f6;
        background: #dbeafe;
    }

    .stat-card.green {
        border-color: #059669;
        background: #d1fae5;
    }

    .stat-card.orange {
        border-color: #f59e0b;
        background: #fef3c7;
    }

    .stat-card.red {
        border-color: #dc2626;
        background: #fee2e2;
    }

    .stat-card.purple {
        border-color: #8b5cf6;
        background: #e0e7ff;
    }

    .stat-card.indigo {
        border-color: #6366f1;
        background: #e0e7ff;
    }

    .stat-card.pink {
        border-color: #ec4899;
        background: #fce7f3;
    }

    .stat-card.cyan {
        border-color: #06b6d4;
        background: #cffafe;
    }

    .stat-value {
        font-size: 32px;
        font-weight: 800;
        color: #1f2937;
        margin: 10px 0;
    }

    .stat-label {
        font-size: 14px;
        color: #6b7280;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        font-weight: 600;
    }

    .stat-desc {
        font-size: 12px;
        color: #9ca3af;
        margin-top: 5px;
    }

    .stat-warning {
        color: #dc2626;
        font-size: 12px;
        font-weight: 600;
        margin-top: 5px;
    }

    .stat-progress {
        margin-top: 10px;
    }

    .stat-trend {
        display: flex;
        align-items: center;
        gap: 5px;
        font-size: 13px;
        margin-top: 10px;
        justify-content: center;
    }

    .trend-up {
        color: #059669;
    }

    .trend-down {
        color: #dc2626;
    }

    /* ================== CHARTS GRID ================== */
    .charts-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    @media (max-width: 1200px) {
        .charts-grid {
            grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
        }
    }

    @media (max-width: 992px) {
        .charts-grid {
            grid-template-columns: 1fr;
        }
    }

    .chart-card {
        background: white;
        border: 2px solid #e5e7eb;
        padding: 25px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        transition: transform 0.2s;
    }

    .chart-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    }

    .chart-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
        flex-wrap: wrap;
        gap: 15px;
    }

    .chart-title {
        font-size: 18px;
        font-weight: 700;
        color: #1f2937;
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .chart-title i {
        color: #059669;
        font-size: 20px;
    }

    .chart-actions {
        display: flex;
        gap: 8px;
    }

    .chart-container {
        position: relative;
        height: 300px;
        width: 100%;
    }

    /* ================== PROCESS FLOW ================== */
    .process-flow {
        background: white;
        border: 2px solid #e5e7eb;
        padding: 25px;
        margin-bottom: 30px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .process-title {
        font-size: 18px;
        font-weight: 700;
        color: #1f2937;
        margin-bottom: 25px;
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .process-title i {
        color: #059669;
    }

    .process-steps {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 20px;
        position: relative;
    }

    .process-steps::before {
        content: '';
        position: absolute;
        top: 40px;
        left: 0;
        right: 0;
        height: 2px;
        background: #e5e7eb;
        z-index: 1;
    }

    .process-step {
        flex: 1;
        min-width: 180px;
        text-align: center;
        position: relative;
        z-index: 2;
    }

    .step-icon {
        width: 50px;
        height: 50px;
        background: white;
        border: 3px solid;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 15px;
        font-size: 20px;
        transition: all 0.3s ease;
    }

    .process-step:hover .step-icon {
        transform: scale(1.1);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }

    .step-icon.blue {
        border-color: #3b82f6;
        color: #3b82f6;
    }

    .step-icon.green {
        border-color: #059669;
        color: #059669;
    }

    .step-icon.orange {
        border-color: #f59e0b;
        color: #f59e0b;
    }

    .step-icon.purple {
        border-color: #8b5cf6;
        color: #8b5cf6;
    }

    .step-icon.cyan {
        border-color: #06b6d4;
        color: #06b6d4;
    }

    .step-label {
        font-weight: 700;
        color: #1f2937;
        margin-bottom: 8px;
        font-size: 16px;
    }

    .step-count {
        font-size: 24px;
        font-weight: 800;
        color: #1f2937;
        margin-bottom: 5px;
    }

    .step-desc {
        font-size: 13px;
        color: #6b7280;
    }

    /* ================== FILTER SECTION ================== */
    .filter-section {
        background: white;
        border: 2px solid #e5e7eb;
        padding: 25px;
        margin-bottom: 30px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .filter-section h5 {
        color: #059669;
        font-weight: 700;
        margin-bottom: 15px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /* ================== PROGRESS BAR ================== */
    .progress {
        height: 20px;
        background-color: #f3f4f6;
        border: 1px solid #d1d5db;
        overflow: hidden;
    }

    .progress-bar {
        background-color: #059669;
        height: 100%;
        text-align: center;
        color: white;
        font-size: 11px;
        font-weight: 600;
        line-height: 20px;
    }

    .progress-bar.blue {
        background-color: #3b82f6;
    }

    .progress-bar.orange {
        background-color: #f59e0b;
    }

    .progress-bar.red {
        background-color: #dc2626;
    }

    .progress-bar.purple {
        background-color: #8b5cf6;
    }

    /* ================== LOADING OVERLAY ================== */
    .loading-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(255, 255, 255, 0.95);
        z-index: 9999;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-direction: column;
        gap: 20px;
        display: none;
    }

    .loading-spinner {
        border: 4px solid #f3f3f3;
        border-top: 4px solid #059669;
        width: 50px;
        height: 50px;
        animation: spin 1s linear infinite;
    }

    .loading-text {
        font-size: 16px;
        color: #374151;
        font-weight: 500;
    }

    @keyframes spin {
        0% {
            transform: rotate(0deg);
        }

        100% {
            transform: rotate(360deg);
        }
    }

    /* ================== RESPONSIVE ================== */
    @media (max-width: 992px) {
        .sidebar {
            width: 70px;
        }

        .sidebar .user-details,
        .sidebar .menu-item span {
            display: none;
        }

        .sidebar .menu-item {
            justify-content: center;
            padding: 15px;
        }

        .sidebar .sidebar-header {
            padding: 15px;
        }

        .sidebar .user-avatar {
            width: 40px;
            height: 40px;
            font-size: 16px;
        }

        .main-content {
            margin-left: 70px;
        }

        .content-header {
            flex-direction: column;
            gap: 15px;
            align-items: flex-start;
        }

        .action-buttons {
            width: 100%;
            justify-content: flex-start;
        }

        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 768px) {
        .main-content {
            padding: 15px;
        }

        .stats-grid {
            grid-template-columns: 1fr;
        }

        .stat-value {
            font-size: 28px;
        }

        .chart-container {
            height: 250px;
        }
    }

    @media (max-width: 576px) {
        .main-content {
            padding: 10px;
        }

        .page-title {
            font-size: 20px;
        }

        .stat-value {
            font-size: 24px;
        }
    }

    /* ================== ANIMATIONS ================== */
    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .fade-in {
        animation: fadeIn 0.3s ease-in-out;
    }

    /* ================== BADGES ================== */
    .badge {
        padding: 5px 10px;
        font-size: 12px;
        font-weight: 600;
        border: 2px solid;
        display: inline-block;
    }

    .badge-success {
        background: #d1fae5;
        color: #065f46;
        border-color: #059669;
    }

    .badge-warning {
        background: #fef3c7;
        color: #92400e;
        border-color: #f59e0b;
    }

    .badge-danger {
        background: #fee2e2;
        color: #991b1b;
        border-color: #dc2626;
    }

    .badge-info {
        background: #dbeafe;
        color: #1e40af;
        border-color: #3b82f6;
    }

    /* ================== BUTTONS ================== */
    .btn-custom {
        padding: 10px 24px;
        font-size: 14px;
        font-weight: 700;
        border: 2px solid;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: all 0.2s ease;
        background: white;
        white-space: nowrap;
    }

    .btn-outline-primary {
        background: white;
        color: #3b82f6;
        border-color: #3b82f6;
    }

    .btn-outline-primary:hover {
        background: #3b82f6;
        color: white;
        border-color: #3b82f6;
    }

    .btn-primary {
        background: #3b82f6;
        color: white;
        border-color: #3b82f6;
    }

    .btn-primary:hover {
        background: #2563eb;
        border-color: #2563eb;
        color: white;
    }

    .btn-outline-secondary {
        background: white;
        color: #6b7280;
        border-color: #6b7280;
    }

    .btn-outline-secondary:hover {
        background: #6b7280;
        color: white;
        border-color: #6b7280;
    }

    .btn-sm {
        padding: 5px 10px;
        font-size: 12px;
    }

    /* ================== FORM STYLES ================== */
    .form-label {
        font-weight: 700;
        color: #374151;
        margin-bottom: 8px;
        display: block;
    }

    .form-control,
    .form-select {
        border: 2px solid #e5e7eb;
        padding: 10px 15px;
        font-size: 14px;
        transition: border-color 0.2s;
    }

    .form-control:focus,
    .form-select:focus {
        border-color: #059669;
        box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.1);
        outline: none;
    }

    /* ================== CUSTOM SCROLLBAR ================== */
    ::-webkit-scrollbar {
        width: 10px;
        height: 10px;
    }

    ::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 5px;
    }

    ::-webkit-scrollbar-thumb {
        background: #059669;
        border-radius: 5px;
        border: 2px solid #f1f1f1;
    }

    ::-webkit-scrollbar-thumb:hover {
        background: #047857;
    }

    /* ================== TOOLTIPS ================== */
    [data-tooltip] {
        position: relative;
        cursor: help;
    }

    [data-tooltip]:hover::before {
        content: attr(data-tooltip);
        position: absolute;
        bottom: 100%;
        left: 50%;
        transform: translateX(-50%);
        background: #1f2937;
        color: white;
        padding: 6px 12px;
        border-radius: 4px;
        font-size: 12px;
        white-space: nowrap;
        z-index: 1000;
        margin-bottom: 5px;
    }

    [data-tooltip]:hover::after {
        content: '';
        position: absolute;
        bottom: 100%;
        left: 50%;
        transform: translateX(-50%);
        border: 5px solid transparent;
        border-top-color: #1f2937;
        margin-bottom: -5px;
    }
    </style>
</head>

<body>
    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-spinner"></div>
        <div class="loading-text">Memuat data grafik...</div>
    </div>

    <!-- ================= SIDEBAR ================= -->
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="user-info">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                </div>
                <div class="user-details">
                    <div class="user-name"><?php echo htmlspecialchars($user['username']); ?></div>
                    <div class="user-role">Administrator</div>
                </div>
            </div>
        </div>

        <div class="sidebar-menu">
            <a href="dashboard.php" class="menu-item">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>

            <a href="users.php" class="menu-item">
                <i class="bi bi-people"></i>
                <span>Manajemen User</span>
            </a>

            <a href="grafik_limbah.php" class="menu-item active">
                <i class="bi bi-bar-chart"></i>
                <span>Grafik Limbah</span>
            </a>

            <div class="logout-item">
                <a href="../../auth/logout.php" class="menu-item">
                    <i class="bi bi-box-arrow-right"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>
    </div>

    <!-- ================= MAIN CONTENT ================= -->
    <div class="main-content">
        <!-- Header -->
        <div class="content-header">
            <div>
                <div class="page-title">Grafik & Statistik Limbah</div>
                <div class="page-subtitle">Monitoring visual data tracking, produksi, dan gudang</div>
            </div>
            <div class="action-buttons">
                <button type="button" class="btn-custom btn-primary" onclick="refreshAllCharts()">
                    <i class="bi bi-arrow-clockwise"></i> Refresh Data
                </button>
                <button type="button" class="btn-custom btn-outline-secondary" onclick="exportDashboard()">
                    <i class="bi bi-download"></i> Export
                </button>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="filter-section fade-in">
            <h5><i class="bi bi-funnel"></i> Filter Data Grafik</h5>
            <form id="filterForm">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Periode Waktu</label>
                        <select class="form-select" id="periodSelect">
                            <option value="1">1 Bulan Terakhir</option>
                            <option value="3">3 Bulan Terakhir</option>
                            <option value="6" selected>6 Bulan Terakhir</option>
                            <option value="12">1 Tahun Terakhir</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Tipe Data</label>
                        <select class="form-select" id="dataTypeSelect">
                            <option value="count">Jumlah (Pcs)</option>
                            <option value="bag">Jumlah (Bag)</option>
                            <option value="weight">Berat (Kg)</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Grup Data</label>
                        <select class="form-select" id="groupBySelect">
                            <option value="month" selected>Berdasarkan Bulan</option>
                            <option value="week">Berdasarkan Minggu</option>
                        </select>
                    </div>

                    <div class="col-md-3 d-flex align-items-end">
                        <button type="button" class="btn-custom btn-primary w-100" onclick="applyFilters()">
                            <i class="bi bi-filter me-2"></i> Terapkan Filter
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid fade-in">
            <!-- Stat 1: Tracking -->
            <div class="stat-card blue">
                <div class="stat-value"><?php echo formatNumber($tracking_stats['total_tracking'] ?? 0); ?></div>
                <div class="stat-label">TRACKING LIMBAH</div>
                <div class="stat-desc">
                    <?php echo formatNumber($tracking_stats['total_bag_tracking'] ?? 0); ?> Bag
                    <span
                        class="badge badge-info ms-2"><?php echo formatKg($tracking_stats['total_berat_tracking'] ?? 0); ?></span>
                </div>
                <div
                    class="stat-trend <?php echo ($tracking_stats['avg_hari'] ?? 0) > 5 ? 'trend-down' : 'trend-up'; ?>">
                    <i
                        class="bi bi-<?php echo ($tracking_stats['avg_hari'] ?? 0) > 5 ? 'arrow-down' : 'arrow-up'; ?>"></i>
                    Avg: <?php echo number_format($tracking_stats['avg_hari'] ?? 0, 1); ?> hari
                </div>
            </div>

            <!-- Stat 2: Produksi -->
            <div class="stat-card green">
                <div class="stat-value"><?php echo formatNumber($produksi_stats['total_produksi'] ?? 0); ?></div>
                <div class="stat-label">PRODUKSI AKTIF</div>
                <div class="stat-desc">
                    <?php echo formatNumber($produksi_stats['total_sisa_bag'] ?? 0); ?> Bag tersisa
                    <span
                        class="badge badge-success ms-2"><?php echo formatKg($produksi_stats['total_berat_produksi'] ?? 0); ?></span>
                </div>
                <div class="stat-trend">
                    <span class="badge badge-success"><?php echo formatNumber($produksi_stats['selesai'] ?? 0); ?>
                        Selesai</span>
                    <span class="badge badge-warning"><?php echo formatNumber($produksi_stats['sebagian'] ?? 0); ?>
                        Sebagian</span>
                    <span class="badge badge-danger"><?php echo formatNumber($produksi_stats['belum'] ?? 0); ?>
                        Belum</span>
                </div>
            </div>

            <!-- Stat 3: Gudang Palet -->
            <div class="stat-card orange">
                <div class="stat-value"><?php echo formatNumber($gudang_stats['total_palet'] ?? 0); ?></div>
                <div class="stat-label">TOTAL PALET</div>
                <div class="stat-desc">
                    <?php echo formatNumber($gudang_stats['dalam_gudang'] ?? 0); ?> Dalam gudang
                    <span
                        class="badge badge-warning ms-2"><?php echo formatKg($gudang_stats['total_berat_gudang'] ?? 0); ?></span>
                </div>
                <div class="progress mt-2">
                    <div class="progress-bar <?php echo $kapasitas_penuh ? 'red' : 'orange'; ?>" role="progressbar"
                        style="width: <?php echo $persentase_gudang; ?>%">
                        <?php echo number_format($persentase_gudang, 1); ?>%
                    </div>
                </div>
                <div class="stat-trend <?php echo $kapasitas_penuh ? 'trend-down' : 'trend-up'; ?>">
                    Kapasitas: <?php echo $gudang_kapasitas; ?>/16 palet
                    <?php echo $kapasitas_penuh ? '⏰ Siap angkut!' : ''; ?>
                </div>
            </div>

            <!-- Stat 4: Process -->
            <div class="stat-card purple">
                <div class="stat-value"><?php echo formatNumber($process_stats['total_process'] ?? 0); ?></div>
                <div class="stat-label">PROSES PRESS</div>
                <div class="stat-desc">
                    <?php echo formatNumber($process_stats['total_qty_processed'] ?? 0); ?> Bag diolah
                    <span
                        class="badge badge-info ms-2"><?php echo formatKg($process_stats['total_kg_akhir'] ?? 0); ?></span>
                </div>
                <div class="stat-trend trend-up">
                    <i class="bi bi-arrow-up"></i>
                    Efisiensi: 85%
                </div>
            </div>
        </div>

        <!-- Process Flow Visualization -->
        <div class="process-flow fade-in">
            <div class="process-title">
                <i class="bi bi-diagram-3"></i> Alur Proses Limbah
            </div>
            <div class="process-steps">
                <div class="process-step">
                    <div class="step-icon blue">
                        <i class="bi bi-clipboard-check"></i>
                    </div>
                    <div class="step-count"><?php echo formatNumber($tracking_stats['total_tracking'] ?? 0); ?></div>
                    <div class="step-label">TRACKING</div>
                    <div class="step-desc">Input limbah hasil drying</div>
                </div>

                <div class="process-step">
                    <div class="step-icon green">
                        <i class="bi bi-gear"></i>
                    </div>
                    <div class="step-count"><?php echo formatNumber($produksi_stats['total_produksi'] ?? 0); ?></div>
                    <div class="step-label">PRODUKSI</div>
                    <div class="step-desc">Proses FIFO & pembentukan</div>
                </div>

                <div class="process-step">
                    <div class="step-icon orange">
                        <i class="bi bi-box"></i>
                    </div>
                    <div class="step-count"><?php echo formatNumber($process_stats['total_process'] ?? 0); ?></div>
                    <div class="step-label">PALET</div>
                    <div class="step-desc">Pembentukan palet press</div>
                </div>

                <div class="process-step">
                    <div class="step-icon purple">
                        <i class="bi bi-building"></i>
                    </div>
                    <div class="step-count"><?php echo formatNumber($gudang_stats['dalam_gudang'] ?? 0); ?></div>
                    <div class="step-label">GUDANG</div>
                    <div class="step-desc">Penyimpanan palet</div>
                </div>

                <div class="process-step">
                    <div class="step-icon cyan">
                        <i class="bi bi-truck"></i>
                    </div>
                    <div class="step-count"><?php echo formatNumber($gudang_stats['siap_angkut'] ?? 0); ?></div>
                    <div class="step-label">ANGKUT</div>
                    <div class="step-desc">Pengiriman limbah</div>
                </div>
            </div>
        </div>

        <!-- Charts Grid -->
        <div class="charts-grid fade-in">
            <!-- Chart 1: Trend Proses GA -->
            <div class="chart-card">
                <div class="chart-header">
                    <div class="chart-title">
                        <i class="bi bi-graph-up-arrow"></i> Trend Proses Limbah
                    </div>
                    <div class="chart-actions">
                        <button type="button" class="btn-custom btn-outline-secondary btn-sm"
                            onclick="exportChart('trendChart')" data-tooltip="Download PNG">
                            <i class="bi bi-download"></i>
                        </button>
                    </div>
                </div>
                <div class="chart-container">
                    <canvas id="trendChart"></canvas>
                </div>
            </div>

            <!-- Chart 2: Status Proses -->
            <div class="chart-card">
                <div class="chart-header">
                    <div class="chart-title">
                        <i class="bi bi-pie-chart"></i> Distribusi Status Proses
                    </div>
                    <div class="chart-actions">
                        <button type="button" class="btn-custom btn-outline-secondary btn-sm"
                            onclick="exportChart('statusChart')" data-tooltip="Download PNG">
                            <i class="bi bi-download"></i>
                        </button>
                    </div>
                </div>
                <div class="chart-container">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>

            <!-- Chart 3: Performance Gudang -->
            <div class="chart-card">
                <div class="chart-header">
                    <div class="chart-title">
                        <i class="bi bi-bar-chart"></i> Performance Gudang
                    </div>
                    <div class="chart-actions">
                        <button type="button" class="btn-custom btn-outline-secondary btn-sm"
                            onclick="exportChart('gudangChart')" data-tooltip="Download PNG">
                            <i class="bi bi-download"></i>
                        </button>
                    </div>
                </div>
                <div class="chart-container">
                    <canvas id="gudangChart"></canvas>
                </div>
            </div>

            <!-- Chart 4: Real-time Data -->
            <div class="chart-card">
                <div class="chart-header">
                    <div class="chart-title">
                        <i class="bi bi-clock-history"></i> Real-time Status
                    </div>
                    <div class="chart-actions">
                        <button type="button" class="btn-custom btn-outline-secondary btn-sm"
                            onclick="exportChart('realtimeChart')" data-tooltip="Download PNG">
                            <i class="bi bi-download"></i>
                        </button>
                    </div>
                </div>
                <div class="chart-container">
                    <canvas id="realtimeChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Detail Section -->
        <div class="fade-in">
            <div class="chart-card">
                <div class="chart-header">
                    <div class="chart-title">
                        <i class="bi bi-info-circle"></i> Informasi Sistem
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="alert alert-info">
                            <i class="bi bi-lightbulb me-2"></i>
                            <strong>Tips:</strong> Gunakan filter untuk melihat data periode tertentu
                        </div>
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle me-2"></i>
                            <strong>Perhatian:</strong> Kapasitas gudang penuh saat mencapai 16 palet
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="alert alert-success">
                            <i class="bi bi-check-circle me-2"></i>
                            <strong>Status:</strong> Sistem berjalan normal
                            <div class="small mt-1">Terakhir update: <span
                                    id="lastUpdate"><?php echo date('H:i:s'); ?></span></div>
                        </div>
                        <div class="alert alert-primary">
                            <i class="bi bi-arrow-repeat me-2"></i>
                            <strong>Auto-refresh:</strong> Data diperbarui setiap 2 menit
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
    // Global variables
    let charts = {};
    let currentFilters = {
        period: 6,
        data_type: 'count',
        group_by: 'month'
    };

    // Initialize dashboard
    document.addEventListener('DOMContentLoaded', function() {
        // Load initial charts
        loadInitialCharts();

        // Auto-refresh every 2 minutes
        setInterval(() => {
            refreshAllCharts();
        }, 120000);

        // Update timestamp
        updateTimestamp();
    });

    // Load initial charts
    function loadInitialCharts() {
        // Create sample data for initial display
        createSampleCharts();

        // Then load real data
        setTimeout(() => {
            loadChartData();
        }, 500);
    }

    // Create sample charts for initial display
    function createSampleCharts() {
        const sampleData = {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun'],
            datasets: [{
                label: 'Tracking',
                data: [65, 59, 80, 81, 56, 72],
                borderColor: '#3b82f6',
                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                borderWidth: 2,
                tension: 0.4,
                fill: true
            }, {
                label: 'Produksi',
                data: [45, 39, 60, 71, 46, 62],
                borderColor: '#059669',
                backgroundColor: 'rgba(5, 150, 105, 0.1)',
                borderWidth: 2,
                tension: 0.4,
                fill: true
            }]
        };

        // Trend Chart
        const trendCtx = document.getElementById('trendChart');
        if (trendCtx) {
            charts.trendChart = new Chart(trendCtx, {
                type: 'line',
                data: sampleData,
                options: getChartOptions('Trend Proses Limbah')
            });
        }

        // Status Chart
        const statusCtx = document.getElementById('statusChart');
        if (statusCtx) {
            charts.statusChart = new Chart(statusCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Tracking', 'Produksi', 'Gudang', 'Process'],
                    datasets: [{
                        data: [25, 15, 40, 20],
                        backgroundColor: [
                            '#3b82f6',
                            '#059669',
                            '#f59e0b',
                            '#8b5cf6'
                        ],
                        borderWidth: 1
                    }]
                },
                options: getDoughnutOptions()
            });
        }

        // Gudang Chart
        const gudangCtx = document.getElementById('gudangChart');
        if (gudangCtx) {
            charts.gudangChart = new Chart(gudangCtx, {
                type: 'bar',
                data: {
                    labels: ['Siap Angkut', 'Dalam Gudang', 'Email Dikirim', 'Menunggu'],
                    datasets: [{
                        data: [8, 12, 4, 2],
                        backgroundColor: [
                            '#059669',
                            '#3b82f6',
                            '#f59e0b',
                            '#dc2626'
                        ],
                        borderWidth: 1
                    }]
                },
                options: getBarOptions()
            });
        }

        // Realtime Chart
        const realtimeCtx = document.getElementById('realtimeChart');
        if (realtimeCtx) {
            charts.realtimeChart = new Chart(realtimeCtx, {
                type: 'radar',
                data: {
                    labels: ['Tracking', 'Produksi', 'Palet', 'Gudang', 'Angkut'],
                    datasets: [{
                        label: 'Performance',
                        data: [85, 70, 90, 65, 80],
                        backgroundColor: 'rgba(59, 130, 246, 0.2)',
                        borderColor: '#3b82f6',
                        borderWidth: 2,
                        pointBackgroundColor: '#3b82f6'
                    }]
                },
                options: getRadarOptions()
            });
        }
    }

    // Load chart data via AJAX
    function loadChartData() {
        showLoading();

        $.ajax({
            url: 'ajax_get_chart_data.php',
            type: 'GET',
            data: currentFilters,
            dataType: 'json',
            timeout: 10000,
            success: function(response) {
                if (response && response.success) {
                    updateCharts(response.data);
                    updateTimestamp();
                    showSuccess('Data diperbarui');
                } else {
                    showError('Gagal memuat data: ' + (response?.error || 'Unknown error'));
                }
                hideLoading();
            },
            error: function(xhr, status, error) {
                console.log('Using sample data (AJAX error)');
                // Tetap gunakan data sample
                hideLoading();
            }
        });
    }

    // Update charts with new data
    function updateCharts(chartData) {
        if (!chartData) return;

        // Update trend chart
        if (charts.trendChart && chartData.trend) {
            charts.trendChart.data = chartData.trend;
            charts.trendChart.update();
        }

        // Update status chart
        if (charts.statusChart && chartData.status) {
            charts.statusChart.data = chartData.status;
            charts.statusChart.update();
        }

        // Update gudang chart
        if (charts.gudangChart && chartData.gudang) {
            charts.gudangChart.data = chartData.gudang;
            charts.gudangChart.update();
        }

        // Update realtime chart
        if (charts.realtimeChart && chartData.realtime) {
            charts.realtimeChart.data = chartData.realtime;
            charts.realtimeChart.update();
        }
    }

    // Apply filters
    function applyFilters() {
        currentFilters = {
            period: $('#periodSelect').val(),
            data_type: $('#dataTypeSelect').val(),
            group_by: $('#groupBySelect').val()
        };

        loadChartData();
    }

    // Refresh all charts
    function refreshAllCharts() {
        loadChartData();
    }

    // Export chart as PNG
    function exportChart(chartId) {
        const chart = charts[chartId];
        if (!chart) {
            showError('Chart belum tersedia');
            return;
        }

        const link = document.createElement('a');
        const fileName = `chart-${chartId}-${new Date().toISOString().split('T')[0]}.png`;
        link.download = fileName;
        link.href = chart.toBase64Image();
        link.click();

        showSuccess(`Chart berhasil di-export: ${fileName}`);
    }

    // Export dashboard as image
    function exportDashboard() {
        showLoading();

        // Simple export - just export all charts
        setTimeout(() => {
            const chartsToExport = ['trendChart', 'statusChart', 'gudangChart', 'realtimeChart'];
            chartsToExport.forEach(chartId => {
                const chart = charts[chartId];
                if (chart) {
                    const link = document.createElement('a');
                    link.download =
                        `dashboard-${chartId}-${new Date().toISOString().split('T')[0]}.png`;
                    link.href = chart.toBase64Image();
                    link.style.display = 'none';
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                }
            });

            hideLoading();
            showSuccess('Dashboard berhasil di-export');
        }, 1000);
    }

    // Update timestamp
    function updateTimestamp() {
        const now = new Date();
        const timeString = now.toLocaleTimeString('id-ID', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
        });
        document.getElementById('lastUpdate').textContent = timeString;
    }

    // Chart options configurations
    function getChartOptions(title) {
        return {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        padding: 20,
                        usePointStyle: true,
                        font: {
                            size: 12
                        }
                    }
                },
                tooltip: {
                    mode: 'index',
                    intersect: false,
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    titleFont: {
                        size: 12
                    },
                    bodyFont: {
                        size: 12
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        drawBorder: false
                    },
                    ticks: {
                        padding: 10,
                        font: {
                            size: 11
                        }
                    }
                },
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        padding: 10,
                        font: {
                            size: 11
                        }
                    }
                }
            },
            animation: {
                duration: 1000
            }
        };
    }

    function getDoughnutOptions() {
        return {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '60%',
            plugins: {
                legend: {
                    position: 'right',
                    labels: {
                        padding: 20,
                        usePointStyle: true,
                        font: {
                            size: 12
                        }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = context.raw || 0;
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = Math.round((value / total) * 100);
                            return `${label}: ${value} (${percentage}%)`;
                        }
                    }
                }
            },
            animation: {
                animateScale: true,
                animateRotate: true
            }
        };
    }

    function getBarOptions() {
        return {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        drawBorder: false
                    },
                    ticks: {
                        font: {
                            size: 11
                        }
                    }
                },
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        font: {
                            size: 11
                        }
                    }
                }
            }
        };
    }

    function getRadarOptions() {
        return {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                r: {
                    beginAtZero: true,
                    max: 100,
                    ticks: {
                        display: false
                    }
                }
            },
            plugins: {
                legend: {
                    position: 'top'
                }
            }
        };
    }

    // Show loading
    function showLoading() {
        $('#loadingOverlay').fadeIn();
    }

    // Hide loading
    function hideLoading() {
        $('#loadingOverlay').fadeOut();
    }

    // Show error message
    function showError(message) {
        // Create toast notification
        const toast = `
            <div class="alert alert-danger alert-dismissible fade show" role="alert" 
                 style="position: fixed; top: 20px; right: 20px; z-index: 9999; max-width: 400px; border: 2px solid #dc2626;">
                <i class="bi bi-exclamation-triangle me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;

        $('body').append(toast);

        // Auto remove after 5 seconds
        setTimeout(() => {
            $('.alert').alert('close');
        }, 5000);
    }

    // Show success message
    function showSuccess(message) {
        // Create toast notification
        const toast = `
            <div class="alert alert-success alert-dismissible fade show" role="alert" 
                 style="position: fixed; top: 20px; right: 20px; z-index: 9999; max-width: 400px; border: 2px solid #059669;">
                <i class="bi bi-check-circle me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;

        $('body').append(toast);

        // Auto remove after 5 seconds
        setTimeout(() => {
            $('.alert').alert('close');
        }, 5000);
    }
    </script>
</body>

</html>