<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/middleware.php';

requireLogin();
requireRole('ga');

// Get parameters with defaults
$period = isset($_GET['period']) ? intval($_GET['period']) : 6;
$jenis_limbah = isset($_GET['jenis_limbah']) ? $_GET['jenis_limbah'] : 'all';
$data_type = isset($_GET['data_type']) ? $_GET['data_type'] : 'count';
$group_by = isset($_GET['group_by']) ? $_GET['group_by'] : 'month';

// Validate inputs
if (!in_array($period, [1, 3, 6, 12, 0])) $period = 6;
if (!in_array($data_type, ['count', 'bag', 'weight', 'volume'])) $data_type = 'count';
if (!in_array($group_by, ['month', 'week', 'day', 'category'])) $group_by = 'month';

// Response array
$response = [
    'success' => true,
    'data' => [],
    'stats' => [],
    'timestamp' => date('Y-m-d H:i:s')
];

try {
    // Build date condition
    $date_condition = '';
    if ($period > 0) {
        $date_condition = "AND created_at >= DATE_SUB(NOW(), INTERVAL $period MONTH)";
    }
    
    // 1. TREND DATA - Proses GA Bulanan
    $sql_trend = "
        SELECT 
            DATE_FORMAT(created_at, '%Y-%m') as bulan,
            COUNT(*) as total_tracking,
            COALESCE(SUM(qty), 0) as total_bag_tracking,
            COALESCE(SUM(kg_akhir), 0) as total_kg_tracking
        FROM limbah_simpan
        WHERE 1=1 $date_condition
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY bulan DESC
        LIMIT 12
    ";
    
    $stmt = $pdo->query($sql_trend);
    $trend_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $trend_labels = [];
    $trend_tracking = [];
    $trend_produksi = [];
    
    // Get produksi data for same period
    $sql_produksi_trend = "
        SELECT 
            DATE_FORMAT(tanggal_input, '%Y-%m') as bulan,
            COUNT(*) as total_produksi,
            COALESCE(SUM(berat_akhir), 0) as total_berat_produksi
        FROM limbah_produksi
        WHERE 1=1 $date_condition
        GROUP BY DATE_FORMAT(tanggal_input, '%Y-%m')
        ORDER BY bulan DESC
        LIMIT 12
    ";
    
    $stmt_produksi = $pdo->query($sql_produksi_trend);
    $produksi_trend = $stmt_produksi->fetchAll(PDO::FETCH_ASSOC);
    
    // Process trend data
    $trend_months = [];
    $trend_tracking_map = [];
    $trend_produksi_map = [];
    
    // Map tracking data
    foreach ($trend_data as $row) {
        $trend_months[] = $row['bulan'];
        $trend_tracking_map[$row['bulan']] = [
            'count' => $row['total_tracking'],
            'bag' => $row['total_bag_tracking'],
            'weight' => $row['total_kg_tracking']
        ];
    }
    
    // Map produksi data
    foreach ($produksi_trend as $row) {
        $trend_produksi_map[$row['bulan']] = [
            'count' => $row['total_produksi'],
            'weight' => $row['total_berat_produksi']
        ];
    }
    
    // Sort months and prepare data
    sort($trend_months);
    foreach ($trend_months as $month) {
        $label = date('M Y', strtotime($month . '-01'));
        $trend_labels[] = $label;
        
        // Get tracking value based on data_type
        $tracking_val = 0;
        if (isset($trend_tracking_map[$month])) {
            switch ($data_type) {
                case 'bag': $tracking_val = $trend_tracking_map[$month]['bag']; break;
                case 'weight': $tracking_val = $trend_tracking_map[$month]['weight']; break;
                default: $tracking_val = $trend_tracking_map[$month]['count']; break;
            }
        }
        $trend_tracking[] = $tracking_val;
        
        // Get produksi value
        $produksi_val = 0;
        if (isset($trend_produksi_map[$month])) {
            switch ($data_type) {
                case 'weight': $produksi_val = $trend_produksi_map[$month]['weight']; break;
                default: $produksi_val = $trend_produksi_map[$month]['count']; break;
            }
        }
        $trend_produksi[] = $produksi_val;
    }
    
    $response['data']['trend'] = [
        'labels' => $trend_labels,
        'datasets' => [
            [
                'label' => 'Tracking Limbah',
                'data' => $trend_tracking,
                'borderColor' => '#3b82f6',
                'backgroundColor' => 'rgba(59, 130, 246, 0.1)',
                'borderWidth' => 3,
                'tension' => 0.4,
                'fill' => true
            ],
            [
                'label' => 'Produksi',
                'data' => $trend_produksi,
                'borderColor' => '#059669',
                'backgroundColor' => 'rgba(5, 150, 105, 0.1)',
                'borderWidth' => 3,
                'tension' => 0.4,
                'fill' => true
            ]
        ]
    ];
    
    // 2. STATUS DISTRIBUTION - All processes
    $sql_status = "
        SELECT 
            'Tracking' as process,
            COUNT(*) as total,
            SUM(qty) as total_bag,
            SUM(kg_akhir) as total_kg
        FROM limbah_simpan
        WHERE status_proses = 0
        
        UNION ALL
        
        SELECT 
            'Produksi',
            COUNT(*),
            SUM(sisa_bag),
            SUM(berat_akhir)
        FROM limbah_produksi
        WHERE sisa_bag > 0
        
        UNION ALL
        
        SELECT 
            'Gudang',
            COUNT(*),
            SUM(total_bag),
            SUM(total_berat)
        FROM gudang_palet
        
        UNION ALL
        
        SELECT 
            'Press',
            COUNT(*),
            SUM(qty),
            SUM(kg_akhir)
        FROM limbah_process
        WHERE type_process = 'press'
    ";
    
    $stmt_status = $pdo->query($sql_status);
    $status_data = $stmt_status->fetchAll(PDO::FETCH_ASSOC);
    
    $status_labels = [];
    $status_values = [];
    $status_colors = ['#3b82f6', '#059669', '#f59e0b', '#8b5cf6'];
    
    foreach ($status_data as $i => $row) {
        $status_labels[] = $row['process'];
        
        switch ($data_type) {
            case 'bag': $value = $row['total_bag']; break;
            case 'weight': $value = $row['total_kg']; break;
            default: $value = $row['total']; break;
        }
        
        $status_values[] = floatval($value);
    }
    
    $response['data']['status'] = [
        'labels' => $status_labels,
        'datasets' => [[
            'label' => 'Jumlah Proses',
            'data' => $status_values,
            'backgroundColor' => $status_colors,
            'borderColor' => '#ffffff',
            'borderWidth' => 2
        ]]
    ];
    
    // 3. GUDANG PERFORMANCE - Palet status
    $sql_gudang = "
        SELECT 
            status_angkut,
            COUNT(*) as total_palet,
            SUM(total_bag) as total_bag,
            SUM(total_berat) as total_berat
        FROM gudang_palet
        GROUP BY status_angkut
        ORDER BY total_palet DESC
    ";
    
    $stmt_gudang = $pdo->query($sql_gudang);
    $gudang_data = $stmt_gudang->fetchAll(PDO::FETCH_ASSOC);
    
    $gudang_labels = [];
    $gudang_values = [];
    
    foreach ($gudang_data as $row) {
        $gudang_labels[] = $row['status_angkut'] ?: 'Unknown';
        
        switch ($data_type) {
            case 'bag': $value = $row['total_bag']; break;
            case 'weight': $value = $row['total_berat']; break;
            default: $value = $row['total_palet']; break;
        }
        
        $gudang_values[] = floatval($value);
    }
    
    $response['data']['gudang'] = [
        'labels' => $gudang_labels,
        'datasets' => [[
            'label' => 'Status Palet',
            'data' => $gudang_values,
            'backgroundColor' => ['#059669', '#f59e0b', '#3b82f6', '#8b5cf6'],
            'borderColor' => '#ffffff',
            'borderWidth' => 2
        ]]
    ];
    
    // 4. JENIS LIMBAH - Active waste types
    $sql_jenis = "
        SELECT 
            COALESCE(l.nama_limbah, 'Unknown') as jenis,
            COUNT(ls.id) as total_tracking,
            SUM(ls.qty) as total_bag,
            SUM(ls.kg_akhir) as total_kg
        FROM limbah_simpan ls
        LEFT JOIN limbah_input l ON l.id = ls.limbah_input_id
        WHERE 1=1 $date_condition
        " . ($jenis_limbah !== 'all' ? " AND l.nama_limbah = :jenis_limbah" : "") . "
        GROUP BY l.nama_limbah
        ORDER BY total_tracking DESC
        LIMIT 8
    ";
    
    $stmt_jenis = $pdo->prepare($sql_jenis);
    if ($jenis_limbah !== 'all') {
        $stmt_jenis->bindParam(':jenis_limbah', $jenis_limbah);
    }
    $stmt_jenis->execute();
    $jenis_data = $stmt_jenis->fetchAll(PDO::FETCH_ASSOC);
    
    $jenis_labels = [];
    $jenis_values = [];
    $jenis_colors = ['#3b82f6', '#059669', '#f59e0b', '#8b5cf6', '#ec4899', '#06b6d4', '#f97316', '#6366f1'];
    
    foreach ($jenis_data as $i => $row) {
        $jenis_labels[] = substr($row['jenis'], 0, 15) . (strlen($row['jenis']) > 15 ? '...' : '');
        
        switch ($data_type) {
            case 'bag': $value = $row['total_bag']; break;
            case 'weight': $value = $row['total_kg']; break;
            default: $value = $row['total_tracking']; break;
        }
        
        $jenis_values[] = floatval($value);
    }
    
    $response['data']['jenis'] = [
        'labels' => $jenis_labels,
        'datasets' => [[
            'label' => 'Jenis Limbah',
            'data' => $jenis_values,
            'backgroundColor' => array_slice($jenis_colors, 0, count($jenis_labels)),
            'borderColor' => '#ffffff',
            'borderWidth' => 2
        ]]
    ];
    
    // 5. REAL-TIME STATS
    $sql_realtime = "
        -- Tracking Stats
        SELECT 
            'tracking' as type,
            COUNT(*) as total,
            COALESCE(SUM(qty), 0) as bag,
            COALESCE(SUM(kg_akhir), 0) as weight,
            AVG(DATEDIFF(CURDATE(), tanggal_input_tracking)) as avg_days
        FROM limbah_simpan
        WHERE status_proses = 0
        
        UNION ALL
        
        -- Produksi Stats
        SELECT 
            'produksi',
            COUNT(*),
            SUM(sisa_bag),
            SUM(berat_akhir),
            0
        FROM limbah_produksi
        WHERE sisa_bag > 0
        
        UNION ALL
        
        -- Gudang Stats
        SELECT 
            'gudang',
            COUNT(*),
            SUM(total_bag),
            SUM(total_berat),
            0
        FROM gudang_palet
        WHERE status_lokasi = 'Dalam Gudang'
        
        UNION ALL
        
        -- Process Stats
        SELECT 
            'process',
            COUNT(*),
            SUM(qty),
            SUM(kg_akhir),
            0
        FROM limbah_process
        WHERE type_process = 'press'
    ";
    
    $stmt_realtime = $pdo->query($sql_realtime);
    $realtime_data = $stmt_realtime->fetchAll(PDO::FETCH_ASSOC);
    
    $response['stats'] = [];
    foreach ($realtime_data as $row) {
        $response['stats'][$row['type']] = [
            'total' => intval($row['total']),
            'bag' => intval($row['bag']),
            'weight' => floatval($row['weight']),
            'avg_days' => floatval($row['avg_days'])
        ];
    }
    
} catch (Exception $e) {
    $response['success'] = false;
    $response['error'] = $e->getMessage();
    $response['trace'] = $e->getTraceAsString();
}

// Set headers
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: max-age=30'); // Cache for 30 seconds
header('X-Content-Type-Options: nosniff');

echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);