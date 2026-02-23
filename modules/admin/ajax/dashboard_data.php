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
    'data' => []
];

// Helper function
function safeInt($value) {
    return intval($value ?? 0);
}

// Helper function for float
function safeFloat($value) {
    return floatval($value ?? 0);
}

// 1. TODAY'S STATISTICS
$today = date('Y-m-d');
$sql_today = "SELECT 
                COUNT(*) as total_limbah,
                SUM(qty_bag) as total_bag,
                COUNT(DISTINCT vendor_id) as vendor_aktif
              FROM limbah_input 
              WHERE DATE(created_at) = '$today'";
$result_today = $conn->query($sql_today);
$today_stats = $result_today ? $result_today->fetch_assoc() : [];

$response['data']['total_limbah'] = safeInt($today_stats['total_limbah']);
$response['data']['total_bag'] = safeInt($today_stats['total_bag']);
$response['data']['vendor_aktif'] = safeInt($today_stats['vendor_aktif']);

// 2. PENDING CONFIRMATIONS
$sql_pending = "SELECT COUNT(*) as pending_confirm 
                FROM limbah_input 
                WHERE is_confirmed_ga = 0 
                AND DATE(created_at) >= DATE_SUB('$today', INTERVAL 7 DAY)";
$result_pending = $conn->query($sql_pending);
$pending_stats = $result_pending ? $result_pending->fetch_assoc() : [];
$response['data']['pending_confirm'] = safeInt($pending_stats['pending_confirm']);

// ================== ENTRY TRACKING DATA ==================

// 3. TRACKING DATA (Dari limbah_simpan)
$sql_tracking = "SELECT 
                    COUNT(ls.id) as total_tracking,
                    SUM(CASE WHEN DATEDIFF(CURDATE(), ls.tanggal_input_tracking) >= 5 THEN 1 ELSE 0 END) as tracking_terlambat
                 FROM limbah_simpan ls";
$result_tracking = $conn->query($sql_tracking);
$tracking_stats = $result_tracking ? $result_tracking->fetch_assoc() : [];

$response['data']['tracking_total'] = safeInt($tracking_stats['total_tracking']);
$response['data']['tracking_terlambat'] = safeInt($tracking_stats['tracking_terlambat']);

// 4. PRODUKSI DATA (Dari limbah_produksi)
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

// 5. GUDANG DATA (Dari gudang_palet)
$sql_gudang = "SELECT 
                    COUNT(*) as total_palet_all,
                    SUM(CASE WHEN status_lokasi = 'Dalam Gudang' THEN 1 ELSE 0 END) as palet_di_gudang,
                    SUM(CASE WHEN status_angkut = 'Siap Angkut' THEN 1 ELSE 0 END) as palet_siap_angkut,
                    SUM(CASE WHEN status_lokasi = 'Area Tunggu' THEN 1 ELSE 0 END) as palet_area_tunggu,
                    SUM(CASE WHEN status_angkut = 'Email Dikirim' THEN 1 ELSE 0 END) as email_dikirim,
                    SUM(CASE WHEN status_angkut = 'Menunggu' THEN 1 ELSE 0 END) as palet_menunggu
               FROM gudang_palet";
$result_gudang = $conn->query($sql_gudang);
$gudang_stats = $result_gudang ? $result_gudang->fetch_assoc() : [];

$response['data']['total_palet_all'] = safeInt($gudang_stats['total_palet_all']);
$response['data']['palet_di_gudang'] = safeInt($gudang_stats['palet_di_gudang']);
$response['data']['palet_siap_angkut'] = safeInt($gudang_stats['palet_siap_angkut']);
$response['data']['palet_area_tunggu'] = safeInt($gudang_stats['palet_area_tunggu']);
$response['data']['email_dikirim'] = safeInt($gudang_stats['email_dikirim']);
$response['data']['palet_menunggu'] = safeInt($gudang_stats['palet_menunggu']);

// 6. RECENT ACTIVITY (Last 10 entries)
$sql_recent = "SELECT 
                li.id,
                li.nama_limbah,
                li.qty_bag,
                u.username as vendor,
                DATE_FORMAT(li.created_at, '%H:%i') as waktu,
                CASE 
                    WHEN li.is_confirmed_ga = 0 THEN 'Pending'
                    WHEN li.status_tracking = 1 THEN 'Tracking'
                    WHEN li.status_selesai_tracking = 1 THEN 'Selesai'
                    ELSE 'Diproses'
                END as status
              FROM limbah_input li
              LEFT JOIN users u ON li.vendor_id = u.id
              WHERE DATE(li.created_at) = '$today'
              ORDER BY li.created_at DESC
              LIMIT 10";
$result_recent = $conn->query($sql_recent);

$recent_activity = [];
if ($result_recent && $result_recent->num_rows > 0) {
    while($row = $result_recent->fetch_assoc()) {
        $recent_activity[] = [
            'time' => $row['waktu'],
            'activity' => "Input {$row['nama_limbah']} ({$row['qty_bag']} bag)",
            'user' => $row['vendor'] ?? 'Unknown',
            'status' => $row['status']
        ];
    }
}
$response['data']['recent_activity'] = $recent_activity;

// 7. DAILY CHART DATA (Last 7 days)
$sql_daily = "SELECT 
                DATE(created_at) as tanggal,
                COUNT(*) as total
              FROM limbah_input 
              WHERE created_at >= DATE_SUB('$today', INTERVAL 7 DAY)
              GROUP BY DATE(created_at)
              ORDER BY tanggal";
$result_daily = $conn->query($sql_daily);

$daily_labels = [];
$daily_data = [];
if ($result_daily && $result_daily->num_rows > 0) {
    while($row = $result_daily->fetch_assoc()) {
        $daily_labels[] = date('d M', strtotime($row['tanggal']));
        $daily_data[] = safeInt($row['total']);
    }
} else {
    // Generate empty data for last 7 days
    for ($i = 6; $i >= 0; $i--) {
        $date = date('d M', strtotime("-$i days"));
        $daily_labels[] = $date;
        $daily_data[] = 0;
    }
}

$response['data']['charts']['daily'] = [
    'labels' => $daily_labels,
    'data' => $daily_data
];

// 8. DISTRIBUTION DATA
$sql_dist = "SELECT 
                nama_limbah,
                COUNT(*) as total
              FROM limbah_input 
              WHERE created_at >= DATE_SUB('$today', INTERVAL 30 DAY)
              GROUP BY nama_limbah
              ORDER BY total DESC
              LIMIT 5";
$result_dist = $conn->query($sql_dist);

$dist_labels = [];
$dist_data = [];
if ($result_dist && $result_dist->num_rows > 0) {
    while($row = $result_dist->fetch_assoc()) {
        $dist_labels[] = $row['nama_limbah'];
        $dist_data[] = safeInt($row['total']);
    }
} else {
    $dist_labels = ['No Data'];
    $dist_data = [1];
}

$response['data']['charts']['distribution'] = [
    'labels' => $dist_labels,
    'data' => $dist_data
];

$conn->close();

// Output JSON
header('Content-Type: application/json');
echo json_encode($response);
exit;