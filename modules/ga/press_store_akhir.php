<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/middleware.php';

requireLogin();

// 🔐 ROLE GA
if ($_SESSION['user']['role'] !== 'ga') {
    die('Akses ditolak');
}

/* =========================
   VALIDASI INPUT
========================= */
if (
    empty($_POST['press_id']) ||
    empty($_POST['kg_akhir']) ||
    empty($_FILES['foto_kg_akhir']['name'])
) {
    die('Data tidak lengkap');
}

$press_id = (int) $_POST['press_id'];
$kg_akhir = (float) $_POST['kg_akhir'];

/* =========================
   CEK DATA PRESS
========================= */
$stmt = $pdo->prepare("
    SELECT id, limbah_input_id
    FROM limbah_process
    WHERE id = ?
      AND type_process = 'press'
");
$stmt->execute([$press_id]);
$press = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$press) {
    die('Press tidak ditemukan');
}

/* =========================
   UPLOAD FOTO KG AKHIR
========================= */
$uploadDir = __DIR__ . '/../../uploads/press/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

$ext = pathinfo($_FILES['foto_kg_akhir']['name'], PATHINFO_EXTENSION);
$fotoKgAkhir = uniqid() . '_press_akhir.' . $ext;

move_uploaded_file(
    $_FILES['foto_kg_akhir']['tmp_name'],
    $uploadDir . $fotoKgAkhir
);

/* =========================
   UPDATE PRESS KG AKHIR
========================= */
$pdo->prepare("
    UPDATE limbah_process
    SET
        kg_akhir = ?,
        foto_kg_akhir = ?
    WHERE id = ?
")->execute([
    $kg_akhir,
    $fotoKgAkhir,
    $press_id
]);

/* =========================
   SELESAI
========================= */
header("Location: dashboard.php");
exit;
