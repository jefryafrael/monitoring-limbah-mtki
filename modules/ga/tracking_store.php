<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/middleware.php';

requireLogin();

if ($_SESSION['user']['role'] !== 'ga') {
    die('Akses ditolak');
}

if (
    !isset($_POST['limbah_input_id']) ||
    !isset($_POST['tanggal_tenggat'])
) {
    die('Data tidak lengkap');
}

$limbah_id = $_POST['limbah_input_id'];
$tanggal_tenggat = $_POST['tanggal_tenggat'];

/*
|--------------------------------------------------------------------------
| INSERT KE TABEL SIMPAN
|--------------------------------------------------------------------------
*/
$stmt = $pdo->prepare("
    INSERT INTO limbah_simpan
    (limbah_input_id, qty, kg_akhir, tanggal_tenggat)
    SELECT
        li.id,
        li.qty_bag,
        p.kg_akhir,
        ?
    FROM limbah_input li
    JOIN limbah_process p
        ON p.limbah_input_id = li.id
        AND p.type_process = 'press'
    WHERE li.id = ?
");
$stmt->execute([$tanggal_tenggat, $limbah_id]);

/*
|--------------------------------------------------------------------------
| UPDATE STATUS LIMBAH
|--------------------------------------------------------------------------
*/
$pdo->prepare("
    UPDATE limbah_input
    SET status_selesai_tracking = 1
    WHERE id = ?
")->execute([$limbah_id]);

/*
|--------------------------------------------------------------------------
| BALIK KE ENTRY TRACKING (BUKAN DASHBOARD)
|--------------------------------------------------------------------------
*/
header("Location: entry_tracking.php");
exit;
