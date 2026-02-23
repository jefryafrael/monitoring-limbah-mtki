<?php
session_start();
require_once '../../config/database.php';

header('Content-Type: application/json');

// keamanan sederhana
if (!isset($_SESSION['user'])) {
    echo json_encode([
        'total_vendor' => 0,
        'belum_press' => 0,
        'belum_drying' => 0,
        'final_drying' => 0
    ]);
    exit;
}

// CARD 1
$total_vendor = (int)$pdo->query("
    SELECT COALESCE(SUM(qty_bag),0)
    FROM limbah_input
")->fetchColumn();

// CARD 2
$belum_press = (int)$pdo->query("
    SELECT COALESCE(SUM(li.qty_bag),0)
    FROM limbah_input li
    LEFT JOIN limbah_process p
        ON p.limbah_input_id = li.id
        AND p.type_process = 'press'
    WHERE p.id IS NULL
")->fetchColumn();

// CARD 3
$belum_drying = (int)$pdo->query("
    SELECT COALESCE(SUM(li.qty_bag),0)
    FROM limbah_input li
    JOIN limbah_process p
        ON p.limbah_input_id = li.id
        AND p.type_process = 'press'
    LEFT JOIN limbah_process d
        ON d.limbah_input_id = li.id
        AND d.type_process = 'drying'
    WHERE d.id IS NULL
")->fetchColumn();

// CARD 4
$final_drying = (float)$pdo->query("
    SELECT COALESCE(SUM(kg_akhir),0)
    FROM limbah_process
    WHERE type_process = 'drying'
")->fetchColumn();

echo json_encode([
    'total_vendor' => $total_vendor,
    'belum_press' => $belum_press,
    'belum_drying' => $belum_drying,
    'final_drying' => round($final_drying, 2)
]);
