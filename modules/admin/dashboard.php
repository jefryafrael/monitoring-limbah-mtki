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
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin</title>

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

    /* ================== DASHBOARD GRID ================== */
    .dashboard-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    /* ================== STATS GRID ================== */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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

    /* ================== PROGRESS BAR ================== */
    .progress {
        height: 20px;
        background-color: #f3f4f6;
        border: 1px solid #d1d5db;
        overflow: hidden;
        margin-top: 10px;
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

    /* ================== CHARTS ================== */
    .chart-container {
        position: relative;
        height: 250px;
        width: 100%;
    }

    /* ================== TABLES ================== */
    .data-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 14px;
    }

    .data-table th {
        background-color: #059669;
        color: white;
        font-weight: 700;
        padding: 12px;
        text-align: left;
        white-space: nowrap;
        border-right: 1px solid rgba(255, 255, 255, 0.2);
    }

    .data-table th:last-child {
        border-right: none;
    }

    .data-table td {
        padding: 12px;
        color: #4b5563;
        border-bottom: 1px solid #f3f4f6;
        border-right: 1px solid #f3f4f6;
    }

    .data-table td:last-child {
        border-right: none;
    }

    .data-table tbody tr:nth-child(odd) {
        background-color: white;
    }

    .data-table tbody tr:nth-child(even) {
        background-color: #f9fafb;
    }

    .data-table tbody tr:hover {
        background-color: #f3f4f6 !important;
    }

    /* ================== LOADING ================== */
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

        .dashboard-grid {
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

        .dashboard-grid {
            grid-template-columns: 1fr;
        }

        .stat-value {
            font-size: 28px;
        }

        .chart-container {
            height: 200px;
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
    </style>
</head>

<body>
    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-spinner"></div>
        <div class="loading-text">Memuat dashboard...</div>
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
            <a href="dashboard.php" class="menu-item active">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>

            <a href="users.php" class="menu-item">
                <i class="bi bi-people"></i>
                <span>Manajemen User</span>
            </a>

            <a href="grafik_limbah.php" class="menu-item">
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
                <div class="page-title">Dashboard Admin</div>
                <div class="page-subtitle">Monitoring sistem pengelolaan limbah</div>
            </div>
            <div class="action-buttons">
                <button type="button" class="btn-custom btn-primary" onclick="loadDashboardData()">
                    <i class="bi bi-arrow-clockwise"></i> Refresh
                </button>
                <button type="button" class="btn-custom btn-outline-secondary" onclick="toggleFullscreen()">
                    <i class="bi bi-arrows-fullscreen"></i> Fullscreen
                </button>
            </div>
        </div>

        <!-- Dashboard Content -->
        <div id="dashboardContent">
            <!-- Content akan di-load via AJAX -->
            <div class="text-center py-5">
                <div class="loading-spinner" style="margin: 0 auto 20px;"></div>
                <p>Memuat dashboard...</p>
            </div>
        </div>
    </div>

    <!-- Bootstrap Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
    // Global variables
    let dashboardData = null;
    let charts = {};
    let autoRefreshInterval = null;

    // Initialize dashboard
    document.addEventListener('DOMContentLoaded', function() {
        // Load initial data
        loadDashboardData();

        // Setup auto-refresh every 2 minutes
        setupAutoRefresh();
    });

    // Load dashboard data via AJAX
    function loadDashboardData(showLoading = true) {
        if (showLoading) {
            showLoadingOverlay();
        }

        $.ajax({
            url: 'ajax/dashboard_data.php',
            type: 'GET',
            dataType: 'json',
            timeout: 15000,
            success: function(response) {
                if (response.success) {
                    dashboardData = response.data;
                    renderDashboard(response.data);
                } else {
                    showError('Gagal memuat data: ' + (response.error || 'Unknown error'));
                }
                hideLoadingOverlay();
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', error);
                showError('Gagal memuat data dashboard. Silahkan refresh halaman.');
                hideLoadingOverlay();

                // Fallback: Show empty state
                renderEmptyState();
            }
        });
    }

    // Render dashboard content
    function renderDashboard(data) {
        const container = $('#dashboardContent');

        // Clear existing content
        container.empty();

        // 1. STATS UTAMA
        const mainStatsHtml = `
            <div class="stats-grid fade-in">
                <div class="stat-card blue">
                    <div class="stat-value">${data.total_limbah || 0}</div>
                    <div class="stat-label">Total Limbah</div>
                    <div class="stat-desc">Input hari ini</div>
                </div>
                
                <div class="stat-card green">
                    <div class="stat-value">${data.total_bag || 0}</div>
                    <div class="stat-label">Total Bag</div>
                    <div class="stat-desc">Quantity keseluruhan</div>
                </div>
                
                <div class="stat-card orange">
                    <div class="stat-value">${data.vendor_aktif || 0}</div>
                    <div class="stat-label">Vendor Aktif</div>
                    <div class="stat-desc">Aktivitas hari ini</div>
                </div>
                
                <div class="stat-card red">
                    <div class="stat-value">${data.pending_confirm || 0}</div>
                    <div class="stat-label">Pending</div>
                    <div class="stat-desc">Perlu konfirmasi</div>
                </div>
            </div>
        `;

        container.append(mainStatsHtml);

        // 2. TRACKING & PRODUKSI SECTION
        const trackingSection = `
            <div style="margin: 30px 0;">
                <h3 style="font-size: 18px; font-weight: 700; color: #1f2937; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 2px solid #059669;">
                    <i class="bi bi-truck"></i> Entry Tracking & Produksi
                </h3>
                
                <div class="dashboard-grid fade-in">
                    <!-- Card 1: Total Tracking -->
                    <div class="stat-card indigo">
                        <div class="stat-value">${data.tracking_total || 0}</div>
                        <div class="stat-label">Total Tracking</div>
                        <div class="stat-desc">Semua tracking aktif</div>
                    </div>
                    
                    <!-- Card 2: Tracking Terlambat -->
                    <div class="stat-card red">
                        <div class="stat-value">${data.tracking_terlambat || 0}</div>
                        <div class="stat-label">Tracking Terlambat</div>
                        <div class="stat-desc">> 5 hari</div>
                        ${data.tracking_terlambat > 0 ? `
                            <div class="stat-warning">
                                <i class="bi bi-exclamation-triangle"></i> Perlu tindakan
                            </div>
                        ` : ''}
                    </div>
                    
                    <!-- Card 3: Produksi Aktif -->
                    <div class="stat-card orange">
                        <div class="stat-value">${data.produksi_aktif || 0}</div>
                        <div class="stat-label">Produksi Aktif</div>
                        <div class="stat-desc">Dalam proses FIFO</div>
                    </div>
                    
                    <!-- Card 4: Sisa Bag Produksi -->
                    <div class="stat-card purple">
                        <div class="stat-value">${data.sisa_bag_total || 0}</div>
                        <div class="stat-label">Sisa Bag Total</div>
                        <div class="stat-desc">Dari semua produksi</div>
                    </div>
                    
                    <!-- Card 5: Total Berat Produksi -->
                    <div class="stat-card cyan">
                        <div class="stat-value">${data.berat_produksi ? formatNumber(data.berat_produksi) + ' Kg' : '0 Kg'}</div>
                        <div class="stat-label">Berat Produksi</div>
                        <div class="stat-desc">Total berat akhir</div>
                    </div>
                    
                    <!-- Card 6: Produksi Selesai -->
                    <div class="stat-card green">
                        <div class="stat-value">${data.produksi_selesai || 0}</div>
                        <div class="stat-label">Produksi Selesai</div>
                        <div class="stat-desc">Sudah diproses</div>
                    </div>
                </div>
            </div>
        `;

        container.append(trackingSection);

        // 3. GUDANG SECTION
        const gudangSection = `
            <div style="margin: 30px 0;">
                <h3 style="font-size: 18px; font-weight: 700; color: #1f2937; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 2px solid #059669;">
                    <i class="bi bi-box"></i> Gudang Palet
                </h3>
                
                <div class="dashboard-grid fade-in">
                    <!-- Card 1: Palet di Gudang -->
                    <div class="stat-card blue">
                        <div class="stat-value">${data.palet_di_gudang || 0}/16</div>
                        <div class="stat-label">Palet di Gudang</div>
                        <div class="stat-desc">Progress: ${data.palet_di_gudang || 0}/16</div>
                        <div class="stat-progress">
                            <div class="progress">
                                <div class="progress-bar ${(data.palet_di_gudang || 0) >= 16 ? 'red' : 'blue'}" 
                                     role="progressbar" 
                                     style="width: ${Math.min(100, ((data.palet_di_gudang || 0) / 16) * 100)}%">
                                    ${Math.min(100, ((data.palet_di_gudang || 0) / 16) * 100).toFixed(1)}%
                                </div>
                            </div>
                        </div>
                        ${(data.palet_di_gudang || 0) >= 16 ? `
                            <div class="stat-warning">
                                <i class="bi bi-check-circle"></i> Siap angkut!
                            </div>
                        ` : ''}
                    </div>
                    
                    <!-- Card 2: Palet Siap Angkut -->
                    <div class="stat-card green">
                        <div class="stat-value">${data.palet_siap_angkut || 0}</div>
                        <div class="stat-label">Siap Angkut</div>
                        <div class="stat-desc">Status ready</div>
                        ${(data.palet_siap_angkut || 0) > 0 ? `
                            <div class="stat-warning" style="color: #059669;">
                                <i class="bi bi-truck"></i> Ready for pickup
                            </div>
                        ` : ''}
                    </div>
                    
                    <!-- Card 3: Palet Area Tunggu -->
                    <div class="stat-card orange">
                        <div class="stat-value">${data.palet_area_tunggu || 0}</div>
                        <div class="stat-label">Area Tunggu</div>
                        <div class="stat-desc">Menunggu proses</div>
                    </div>
                    
                    <!-- Card 4: Total Palet All -->
                    <div class="stat-card purple">
                        <div class="stat-value">${data.total_palet_all || 0}</div>
                        <div class="stat-label">Total Palet</div>
                        <div class="stat-desc">Semua status</div>
                    </div>
                    <!-- Card 5: Menunggu -->
                    <div class="stat-card pink">
                        <div class="stat-value">${data.palet_menunggu || 0}</div>
                        <div class="stat-label">Menunggu</div>
                        <div class="stat-desc">Status pending</div>
                    </div>
                </div>
            </div>
        `;

        container.append(gudangSection);

        // 4. RECENT ACTIVITY
        if (data.recent_activity && data.recent_activity.length > 0) {
            const activityHtml = `
                <div class="fade-in" style="margin-top: 30px;">
                    <h3 style="font-size: 18px; font-weight: 700; color: #1f2937; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 2px solid #059669;">
                        <i class="bi bi-clock-history"></i> Aktivitas Terbaru
                    </h3>
                    <div style="background: white; border: 2px solid #e5e7eb; overflow-x: auto;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Waktu</th>
                                    <th>Aktivitas</th>
                                    <th>User</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${data.recent_activity.map(item => `
                                    <tr>
                                        <td>${item.time || ''}</td>
                                        <td>${item.activity || ''}</td>
                                        <td>${item.user || ''}</td>
                                        <td><span class="badge ${getStatusClass(item.status)}">${item.status || ''}</span></td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                </div>
            `;

            container.append(activityHtml);
        }

        // 5. CHARTS SECTION
        if (data.charts && Object.keys(data.charts).length > 0) {
            const chartsHtml = `
                <div class="fade-in" style="margin-top: 30px;">
                    <h3 style="font-size: 18px; font-weight: 700; color: #1f2937; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 2px solid #059669;">
                        <i class="bi bi-bar-chart"></i> Statistik Visual
                    </h3>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 20px;">
                        <div style="background: white; border: 2px solid #e5e7eb; padding: 20px;">
                            <div style="font-size: 16px; font-weight: 700; color: #1f2937; margin-bottom: 15px; display: flex; align-items: center; gap: 8px;">
                                <i class="bi bi-graph-up"></i> Statistik Harian
                            </div>
                            <div class="chart-container">
                                <canvas id="dailyChart"></canvas>
                            </div>
                        </div>
                        
                        <div style="background: white; border: 2px solid #e5e7eb; padding: 20px;">
                            <div style="font-size: 16px; font-weight: 700; color: #1f2937; margin-bottom: 15px; display: flex; align-items: center; gap: 8px;">
                                <i class="bi bi-pie-chart"></i> Distribusi Limbah
                            </div>
                            <div class="chart-container">
                                <canvas id="distributionChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            `;

            container.append(chartsHtml);

            // Initialize charts after DOM is updated
            setTimeout(() => {
                initCharts(data.charts);
            }, 100);
        }

        // Add animation
        setTimeout(() => {
            $('.fade-in').css('opacity', '1');
        }, 100);
    }

    // Initialize charts
    function initCharts(chartData) {
        // Destroy existing charts
        Object.values(charts).forEach(chart => {
            if (chart) chart.destroy();
        });

        // Daily Chart
        const dailyCtx = document.getElementById('dailyChart');
        if (dailyCtx && chartData.daily) {
            charts.daily = new Chart(dailyCtx, {
                type: 'line',
                data: {
                    labels: chartData.daily.labels || [],
                    datasets: [{
                        label: 'Input Limbah',
                        data: chartData.daily.data || [],
                        borderColor: '#3b82f6',
                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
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
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });
        }

        // Distribution Chart
        const distCtx = document.getElementById('distributionChart');
        if (distCtx && chartData.distribution) {
            charts.distribution = new Chart(distCtx, {
                type: 'doughnut',
                data: {
                    labels: chartData.distribution.labels || [],
                    datasets: [{
                        data: chartData.distribution.data || [],
                        backgroundColor: ['#3b82f6', '#059669', '#f59e0b', '#dc2626', '#8b5cf6'],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '60%',
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
        }
    }

    // Get status CSS class
    function getStatusClass(status) {
        switch (status) {
            case 'Success':
                return 'badge-success';
            case 'Warning':
                return 'badge-warning';
            case 'Error':
                return 'badge-danger';
            default:
                return 'badge-info';
        }
    }

    // Format number with commas
    function formatNumber(num) {
        return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
    }

    // Show loading overlay
    function showLoadingOverlay() {
        $('#loadingOverlay').fadeIn();
    }

    // Hide loading overlay
    function hideLoadingOverlay() {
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

    // Render empty state
    function renderEmptyState() {
        const container = $('#dashboardContent');
        container.html(`
            <div class="text-center py-5 fade-in">
                <div style="font-size: 64px; color: #9ca3af; margin-bottom: 20px;">
                    <i class="bi bi-exclamation-circle"></i>
                </div>
                <h4 style="color: #6b7280; margin-bottom: 10px;">Tidak dapat memuat data</h4>
                <p style="color: #9ca3af; margin-bottom: 20px;">Silahkan coba refresh halaman atau hubungi administrator.</p>
                <button type="button" class="btn-custom btn-primary" onclick="loadDashboardData()">
                    <i class="bi bi-arrow-clockwise"></i> Coba Lagi
                </button>
            </div>
        `);
    }

    // Setup auto-refresh
    function setupAutoRefresh() {
        // Clear existing interval
        if (autoRefreshInterval) {
            clearInterval(autoRefreshInterval);
        }

        // Set new interval (2 minutes)
        autoRefreshInterval = setInterval(() => {
            console.log('Auto-refreshing dashboard data...');
            loadDashboardData(false); // Don't show loading overlay for auto-refresh
        }, 120000); // 2 minutes
    }

    // Toggle fullscreen
    function toggleFullscreen() {
        const elem = document.documentElement;

        if (!document.fullscreenElement) {
            if (elem.requestFullscreen) {
                elem.requestFullscreen();
            } else if (elem.webkitRequestFullscreen) {
                elem.webkitRequestFullscreen();
            } else if (elem.msRequestFullscreen) {
                elem.msRequestFullscreen();
            }
        } else {
            if (document.exitFullscreen) {
                document.exitFullscreen();
            } else if (document.webkitExitFullscreen) {
                document.webkitExitFullscreen();
            } else if (document.msExitFullscreen) {
                document.msExitFullscreen();
            }
        }
    }

    // Cleanup on page unload
    window.addEventListener('beforeunload', function() {
        if (autoRefreshInterval) {
            clearInterval(autoRefreshInterval);
        }
    });
    </script>
</body>

</html>