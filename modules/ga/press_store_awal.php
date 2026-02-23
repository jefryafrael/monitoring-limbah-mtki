<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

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
    empty($_POST['limbah_id']) ||
    empty($_POST['qty']) ||
    empty($_POST['kg_awal']) ||
    empty($_FILES['foto_kg_awal']['name'])
) {
    die('Data tidak lengkap');
}

$limbah_id = (int) $_POST['limbah_id'];
$qty       = (int) $_POST['qty'];
$kg_awal   = (float) $_POST['kg_awal'];

$ga_id = $_SESSION['user']['id'];

/* =========================
   AMBIL DATA LIMBAH
========================= */
$stmt = $pdo->prepare("
    SELECT vendor_id 
    FROM limbah_input 
    WHERE id = ?
");
$stmt->execute([$limbah_id]);
$limbah = $stmt->fetch();

if (!$limbah) {
    die('Data limbah tidak ditemukan');
}

$vendor_id = $limbah['vendor_id'];

/* =========================
   UPLOAD FOTO KG AWAL
========================= */
$uploadDir = __DIR__ . '/../../uploads/press/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

$ext = pathinfo($_FILES['foto_kg_awal']['name'], PATHINFO_EXTENSION);
$fotoKgAwal = uniqid() . '_press_awal.' . $ext;
move_uploaded_file(
    $_FILES['foto_kg_awal']['tmp_name'],
    $uploadDir . $fotoKgAwal
);

/* =========================
   INSERT PRESS (AWAL)
========================= */
$stmt = $pdo->prepare("
    INSERT INTO limbah_process
    (
        limbah_input_id,
        limbah_vendor_id,
        ga_id,
        type_process,
        qty,
        kg_awal,
        foto_kg_awal,
        created_at
    )
    VALUES
    (
        :limbah_input_id,
        :limbah_vendor_id,
        :ga_id,
        'press',
        :qty,
        :kg_awal,
        :foto_kg_awal,
        NOW()
    )
");

$stmt->execute([
    ':limbah_input_id'   => $limbah_id,
    ':limbah_vendor_id' => $vendor_id,
    ':ga_id'             => $ga_id,
    ':qty'               => $qty,
    ':kg_awal'           => $kg_awal,
    ':foto_kg_awal'      => $fotoKgAwal
]);

/* =========================
   REDIRECT
========================= */
header("Location: dashboard.php");
exit;
