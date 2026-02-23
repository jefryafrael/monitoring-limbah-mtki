<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/middleware.php';

requireLogin();

if ($_SESSION['user']['role'] !== 'ga') {
    die('Akses ditolak');
}

$limbah_id = $_POST['limbah_id'] ?? null;
if (!$limbah_id) {
    die('ID tidak valid');
}

/*
|====================================
| AMBIL DATA PRESS (QTY & KG AKHIR)
|====================================
*/
$stmt = $pdo->prepare("
    SELECT 
        p.qty,
        p.kg_akhir
    FROM limbah_process p
    WHERE p.limbah_input_id = ?
      AND p.type_process = 'press'
    LIMIT 1
");
$stmt->execute([$limbah_id]);
$press = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$press || !$press['kg_akhir']) {
    die('Data press belum lengkap');
}

/*
|====================================
| SIMPAN KE LIMBAH SIMPAN
|====================================
*/
$pdo->prepare("
    INSERT INTO limbah_simpan
        (limbah_input_id, qty, kg_akhir, tanggal_input_tracking)
    VALUES (?, ?, ?, NOW())
")->execute([
    $limbah_id,
    $press['qty'],
    $press['kg_akhir']
]);

/*
|====================================
| UPDATE STATUS TRACKING
|====================================
*/
$pdo->prepare("
    UPDATE limbah_input
    SET status_tracking = 1
    WHERE id = ?
")->execute([$limbah_id]);

header("Location: " . BASE_URL . "/modules/ga/entry_tracking.php");
exit;

