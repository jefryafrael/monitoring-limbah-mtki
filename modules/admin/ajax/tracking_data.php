<?php
session_start();

// Include path
$root = dirname(dirname(dirname(__DIR__)));
require_once $root . '/core/session.php';
require_once $root . '/core/auth.php';

// Check auth
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'error' => 'Access denied'
    ]);
    exit;
}

// Database config
$db_config = [
    'host' => 'localhost:3306',
    'username' => 'root',
    'password' => '',
    'database' => 'monitoring_limbah_final'
];

try {
    $conn = new mysqli(
        $db_config['host'],
        $db_config['username'],
        $db_config['password'],
        $db_config['database']
    );
    
    if ($conn->connect_error) {
        throw new Exception("Database connection failed");
    }
    
    $conn->set_charset("utf8mb4");
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
    exit;
}

// Response structure
$response = [
    'success' => true,
    'data' => [],
    'charts' => []
];

// Helper function
function safeInt($value) {
    return intval($value ?? 0);
}

// 1. TRACKING DATA
$sql_tracking = "SELECT 
                    COUNT(ls.id) as total_tracking,
                    SUM(CASE WHEN DATEDIFF(CURDATE(), ls.tanggal_input_tracking) >= 5 THEN 1 ELSE 0 END) as tracking_terlambat
                 FROM limbah_simpan ls";
$result_tracking = $conn->query($sql_tracking);
$tracking_stats = $result_tracking ? $result_tracking->fetch_assoc() : [];

$response['data']['tracking_total'] = safeInt($tracking_stats['total_tracking']);
$response['data']['tracking_terlambat'] = safeInt($tracking_stats['tracking_terlambat']);

// 2. PRODUKSI DATA
$sql_produksi = "SELECT 
                    COUNT(*) as produksi_aktif,
                    SUM(sisa_bag) as sisa_bag_total
                 FROM limbah_produksi
                 WHERE sisa_bag > 0";
$result_produksi = $conn->query($sql_produksi);
$produksi_stats = $result_produksi ? $result_produksi->fetch_assoc() : [];

$response['data']['produksi_aktif'] = safeInt($produksi_stats['produksi_aktif']);
$response['data']['sisa_bag_total'] = safeInt($produksi_stats['sisa_bag_total']);

// 3. GUDANG DATA
$sql_gudang = "SELECT 
                    SUM(CASE WHEN status_lokasi = 'Dalam Gudang' THEN 1 ELSE 0 END) as palet_di_gudang,
                    SUM(CASE WHEN status_angkut = 'Siap Angkut' THEN 1 ELSE 0 END) as palet_siap_angkut
               FROM gudang_palet";
$result_gudang = $conn->query($sql_gudang);
$gudang_stats = $result_gudang ? $result_gudang->fetch_assoc() : [];

$response['data']['palet_di_gudang'] = safeInt($gudang_stats['palet_di_gudang']);
$response['data']['palet_siap_angkut'] = safeInt($gudang_stats['palet_siap_angkut']);

// 4. ENTRY TRACKING CHART
$sql_entry_chart = "SELECT 
                        'Total Tracking' as label,
                        COUNT(*) as value
                    FROM limbah_simpan
                    UNION ALL
                    SELECT 
                        'Tracking Terlambat' as label,
                        SUM(CASE WHEN DATEDIFF(CURDATE(), tanggal_input_tracking) >= 5 THEN 1 ELSE 0 END) as value
                    FROM limbah_simpan
                    UNION ALL
                    SELECT 
                        'Produksi Aktif' as label,
                        COUNT(*) as value
                    FROM limbah_produksi
                    WHERE sisa_bag > 0";
$result_entry_chart = $conn->query($sql_entry_chart);

$entry_labels = [];
$entry_data = [];
if ($result_entry_chart && $result_entry_chart->num_rows > 0) {
    while($row = $result_entry_chart->fetch_assoc()) {
        $entry_labels[] = $row['label'];
        $entry_data[] = safeInt($row['value']);
    }
}

$response['charts']['entry_tracking'] = [
    'labels' => $entry_labels,
    'datasets' => [[
        'label' => 'Jumlah',
        'data' => $entry_data,
        'backgroundColor' => ['#3b82f6', '#dc2626', '#f59e0b', '#059669', '#8b5cf6']
    ]]
];

// 5. PALET STATUS CHART
$sql_palet_chart = "SELECT 
                        status_lokasi as label,
                        COUNT(*) as value
                    FROM gudang_palet
                    GROUP BY status_lokasi";
$result_palet_chart = $conn->query($sql_palet_chart);

$palet_labels = [];
$palet_data = [];
if ($result_palet_chart && $result_palet_chart->num_rows > 0) {
    while($row = $result_palet_chart->fetch_assoc()) {
        $palet_labels[] = $row['label'];
        $palet_data[] = safeInt($row['value']);
    }
}

$response['charts']['palet_status'] = [
    'labels' => $palet_labels,
    'datasets' => [[
        'label' => 'Jumlah Palet',
        'data' => $palet_data,
        'backgroundColor' => ['#3b82f6', '#059669', '#f59e0b', '#dc2626', '#8b5cf6']
    ]]
];

$conn->close();

// Output JSON
header('Content-Type: application/json');
echo json_encode($response);
exit;