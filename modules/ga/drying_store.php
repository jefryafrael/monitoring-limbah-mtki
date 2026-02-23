<?php
require_once '../../config/database.php';

$limbah_id = $_POST['limbah_id'];
$kg_akhir  = $_POST['kg_akhir'];

// UPDATE drying yg sudah dibuat otomatis
$stmt = $pdo->prepare("
    UPDATE limbah_process
    SET kg_akhir = ?, created_at = NOW()
    WHERE limbah_input_id = ? 
      AND type_process = 'drying'
");

$stmt->execute([$kg_akhir, $limbah_id]);

header("Location: dashboard.php");
exit;
