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
    'charts' => [],
    'timestamp' => time()
];

// Helper function
function safeInt($value) {
    return intval($value ?? 0);
}

function safeFloat($value) {
    return floatval($value ?? 0);
}

// ================== 1. TRACKING DATA ==================
$sql_tracking = "SELECT 
                    COUNT(ls.id) as total_tracking,
                    SUM(CASE WHEN DATEDIFF(CURDATE(), ls.tanggal_input_tracking) >= 5 THEN 1 ELSE 0 END) as tracking_terlambat,
                    AVG(DATEDIFF(CURDATE(), ls.tanggal_input_tracking)) as rata_hari_tracking,
                    SUM(ls.kg_akhir) as total_berat_tracking
                 FROM limbah_simpan ls";
$result_tracking = $conn->query($sql_tracking);
$tracking_stats = $result_tracking ? $result_tracking->fetch_assoc() : [];

$response['data']['tracking_total'] = safeInt($tracking_stats['total_tracking']);
$response['data']['tracking_terlambat'] = safeInt($tracking_stats['tracking_terlambat']);
$response['data']['rata_hari_tracking'] = round(safeFloat($tracking_stats['rata_hari_tracking']), 1);
$response['data']['total_berat_tracking'] = safeFloat($tracking_stats['total_berat_tracking']);

// Recent tracking data (last 5)
$sql_recent_tracking = "SELECT 
                            li.nama_limbah,
                            ls.qty,
                            ls.kg_akhir,
                            ls.tanggal_input_tracking,
                            DATEDIFF(CURDATE(), ls.tanggal_input_tracking) AS hari
                        FROM limbah_simpan ls
                        JOIN limbah_input li ON li.id = ls.limbah_input_id
                        ORDER BY ls.tanggal_input_tracking DESC
                        LIMIT 5";
$result_recent_tracking = $conn->query($sql_recent_tracking);

$recent_tracking = [];
if ($result_recent_tracking && $result_recent_tracking->num_rows > 0) {
    while($row = $result_recent_tracking->fetch_assoc()) {
        $recent_tracking[] = [
            'nama_limbah' => $row['nama_limbah'],
            'qty' => safeInt($row['qty']),
            'kg_akhir' => safeFloat($row['kg_akhir']),
            'tanggal_input_tracking' => $row['tanggal_input_tracking'],
            'hari' => safeInt($row['hari'])
        ];
    }
}
$response['data']['recent_tracking'] = $recent_tracking;

// ================== 2. PRODUKSI DATA ==================
$sql_produksi = "SELECT 
                    COUNT(*) as produksi_aktif,
                    SUM(sisa_bag) as sisa_bag_total,
                    SUM(berat_akhir) as berat_produksi_total,
                    SUM(CASE WHEN sisa_bag = 0 THEN 1 ELSE 0 END) as produksi_selesai
                 FROM limbah_produksi";
$result_produksi = $conn->query($sql_produksi);
$produksi_stats = $result_produksi ? $result_produksi->fetch_assoc() : [];

$response['data']['produksi_aktif'] = safeInt($produksi_stats['produksi_aktif']);
$response['data']['sisa_bag_total'] = safeInt($produksi_stats['sisa_bag_total']);
$response['data']['berat_produksi'] = safeFloat($produksi_stats['berat_produksi_total']);
$response['data']['produksi_selesai'] = safeInt($produksi_stats['produksi_selesai']);

// ================== 3. GUDANG DATA ==================
$sql_gudang = "SELECT 
                    COUNT(*) as total_palet_all,
                    SUM(CASE WHEN status_lokasi = 'Dalam Gudang' THEN 1 ELSE 0 END) as palet_di_gudang,
                    SUM(CASE WHEN status_angkut = 'Siap Angkut' THEN 1 ELSE 0 END) as palet_siap_angkut,
                    SUM(CASE WHEN status_lokasi = 'Area Tunggu' THEN 1 ELSE 0 END) as palet_area_tunggu,
                    SUM(CASE WHEN status_angkut = 'Email Dikirim' THEN 1 ELSE 0 END) as email_dikirim,
                    SUM(CASE WHEN status_angkut = 'Menunggu' THEN 1 ELSE 0 END) as palet_menunggu,
                    SUM(total_berat) as total_berat_palet,
                    SUM(total_bag) as total_bag_palet
               FROM gudang_palet";
$result_gudang = $conn->query($sql_gudang);
$gudang_stats = $result_gudang ? $result_gudang->fetch_assoc() : [];

$response['data']['total_palet_all'] = safeInt($gudang_stats['total_palet_all']);
$response['data']['palet_di_gudang'] = safeInt($gudang_stats['palet_di_gudang']);
$response['data']['palet_siap_angkut'] = safeInt($gudang_stats['palet_siap_angkut']);
$response['data']['palet_area_tunggu'] = safeInt($gudang_stats['palet_area_tunggu']);
$response['data']['email_dikirim'] = safeInt($gudang_stats['email_dikirim']);
$response['data']['palet_menunggu'] = safeInt($gudang_stats['palet_menunggu']);
$response['data']['total_berat_palet'] = safeFloat($gudang_stats['total_berat_palet']);
$response['data']['total_bag_palet'] = safeInt($gudang_stats['total_bag_palet']);

// ================== 4. CHARTS DATA ==================

// 4.1 Entry Tracking Chart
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
                        'Dalam Proses' as label,
                        COUNT(*) as value
                    FROM limbah_simpan ls
                    WHERE NOT EXISTS (
                        SELECT 1 FROM limbah_produksi lp 
                        WHERE lp.limbah_simpan_id = ls.id
                    )
                    UNION ALL
                    SELECT 
                        'Sudah Diproses' as label,
                        COUNT(DISTINCT lp.limbah_simpan_id) as value
                    FROM limbah_produksi lp";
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
        'backgroundColor' => ['#3b82f6', '#dc2626', '#f59e0b', '#059669']
    ]]
];

// 4.2 Palet Status Chart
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
        'backgroundColor' => ['#3b82f6', '#059669', '#f59e0b', '#8b5cf6', '#ec4899']
    ]]
];

// 4.3 Produksi Chart
$sql_produksi_chart = "SELECT 
                            'Aktif' as label,
                            COUNT(*) as value
                        FROM limbah_produksi
                        WHERE sisa_bag > 0
                        UNION ALL
                        SELECT 
                            'Selesai' as label,
                            COUNT(*) as value
                        FROM limbah_produksi
                        WHERE sisa_bag = 0";
$result_produksi_chart = $conn->query($sql_produksi_chart);

$produksi_labels = [];
$produksi_data = [];
if ($result_produksi_chart && $result_produksi_chart->num_rows > 0) {
    while($row = $result_produksi_chart->fetch_assoc()) {
        $produksi_labels[] = $row['label'];
        $produksi_data[] = safeInt($row['value']);
    }
}

$response['charts']['produksi'] = [
    'labels' => $produksi_labels,
    'datasets' => [[
        'label' => 'Status Produksi',
        'data' => $produksi_data,
        'backgroundColor' => ['#f59e0b', '#059669']
    ]]
];

// 4.4 Trend Chart (Last 6 months)
$sql_trend = "SELECT 
                DATE_FORMAT(ls.tanggal_input_tracking, '%Y-%m') as bulan,
                COUNT(ls.id) as jumlah_tracking,
                SUM(ls.kg_akhir) as total_berat
              FROM limbah_simpan ls
              WHERE ls.tanggal_input_tracking >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
              GROUP BY DATE_FORMAT(ls.tanggal_input_tracking, '%Y-%m')
              ORDER BY bulan";
$result_trend = $conn->query($sql_trend);

$trend_labels = [];
$trend_tracking = [];
$trend_berat = [];
if ($result_trend && $result_trend->num_rows > 0) {
    while($row = $result_trend->fetch_assoc()) {
        $trend_labels[] = date('M Y', strtotime($row['bulan'] . '-01'));
        $trend_tracking[] = safeInt($row['jumlah_tracking']);
        $trend_berat[] = safeFloat($row['total_berat']);
    }
} else {
    $trend_labels = ['No Data'];
    $trend_tracking = [0];
    $trend_berat = [0];
}

$response['charts']['trend'] = [
    'labels' => $trend_labels,
    'datasets' => [
        [
            'label' => 'Jumlah Tracking',
            'data' => $trend_tracking,
            'borderColor' => '#3b82f6',
            'backgroundColor' => 'rgba(59, 130, 246, 0.1)',
            'borderWidth' => 2,
            'fill' => true,
            'tension' => 0.4
        ],
        [
            'label' => 'Total Berat (Kg)',
            'data' => $trend_berat,
            'borderColor' => '#059669',
            'backgroundColor' => 'rgba(5, 150, 105, 0.1)',
            'borderWidth' => 2,
            'fill' => true,
            'tension' => 0.4
        ]
    ]
];

$conn->close();

// Cache headers
header('Content-Type: application/json');
header('Cache-Control: max-age=30'); // Cache for 30 seconds for real-time data
header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');

echo json_encode($response);
exit;