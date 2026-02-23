<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/middleware.php';

requireLogin();
requireRole('ga');

$response = ['success' => true, 'data' => []];

try {
    // Get distinct waste types from tracking
    $sql = "
        SELECT DISTINCT COALESCE(li.nama_limbah, 'Unknown') as jenis
        FROM limbah_simpan ls
        LEFT JOIN limbah_input li ON li.id = ls.limbah_input_id
        WHERE li.nama_limbah IS NOT NULL 
        AND li.nama_limbah != ''
        ORDER BY jenis
    ";
    
    $stmt = $pdo->query($sql);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($data as $row) {
        $response['data'][] = $row['jenis'];
    }
    
} catch (Exception $e) {
    $response['success'] = false;
    $response['error'] = $e->getMessage();
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode($response, JSON_UNESCAPED_UNICODE);