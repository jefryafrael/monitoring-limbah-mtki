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
            id_produksi,
            nama_limbah,
            qty_bag_awal,
            sisa_bag,
            berat_akhir,
            status
        FROM limbah_produksi
        WHERE sisa_bag > 0
        ORDER BY tanggal_input ASC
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