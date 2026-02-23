<?php
session_start();
require_once __DIR__ . '/../../config/database.php';

$user = $_SESSION['user'];

$nama = $_POST['nama_limbah'];
$qty  = $_POST['qty_bag'];

$fotoName = time() . '_' . $_FILES['foto']['name'];
move_uploaded_file(
    $_FILES['foto']['tmp_name'],
    '../../uploads/limbah/' . $fotoName
);

$stmt = $pdo->prepare(
    "INSERT INTO limbah_input 
    (vendor_id, vendor_type, nama_limbah, qty_bag, foto)
    VALUES (?,?,?,?,?)"
);
$stmt->execute([
    $user['id'],
    $user['vendor_type'],
    $nama,
    $qty,
    $fotoName
]);

header("Location: dashboard.php");
exit;
