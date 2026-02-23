<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/middleware.php';

requireLogin();
requireRole('ga');

$response = ['success' => true, 'data' => []];

try {
    $sql = "
        SELECT 
            ls.id,
            COALESCE(li.nama_limbah, 'Unknown') as nama_limbah,
            ls.qty,
            ls.kg_akhir,
            ls.tanggal_input_tracking,
            DATEDIFF(CURDATE(), ls.tanggal_input_tracking) as hari
        FROM limbah_simpan ls
        LEFT JOIN limbah_input li ON li.id = ls.limbah_input_id
        WHERE ls.status_proses = 0
        ORDER BY ls.tanggal_input_tracking ASC
        LIMIT 10
    ";
    
    $stmt = $pdo->query($sql);
    $response['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $response['success'] = false;
    $response['error'] = $e->getMessage();
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode($response, JSON_UNESCAPED_UNICODE);