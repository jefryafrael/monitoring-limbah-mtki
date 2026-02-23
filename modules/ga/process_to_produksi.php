<?php
require_once __DIR__ . '/../../config/database.php'; // ⬅️ WAJIB
require_once __DIR__ . '/../../core/middleware.php';

requireLogin();
requireRole('ga');

$id = $_POST['id'] ?? null;
if (!$id) {
    die('ID tidak valid');
}

try {
    $pdo->beginTransaction();

    /* =========================================
       1️⃣ AMBIL DATA DARI TRACKING
    ========================================= */
    $stmt = $pdo->prepare("
        SELECT 
            ls.*, 
            li.nama_limbah
        FROM limbah_simpan ls
        JOIN limbah_input li ON li.id = ls.limbah_input_id
        WHERE ls.id = ?
    ");
    $stmt->execute([$id]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$data) {
        throw new Exception('Data tracking tidak ditemukan');
    }

    /* =========================================
       2️⃣ GENERATE ID PRODUKSI
    ========================================= */
    $lastNumber = $pdo->query("
        SELECT MAX(CAST(SUBSTRING(id_produksi,2) AS UNSIGNED))
        FROM limbah_produksi
    ")->fetchColumn();

    $next = $lastNumber ? $lastNumber + 1 : 1;
    $idProduksi = 'P' . str_pad($next, 3, '0', STR_PAD_LEFT);

    /* =========================================
       3️⃣ INSERT KE PRODUKSI
    ========================================= */
    $insert = $pdo->prepare("
        INSERT INTO limbah_produksi
        (id_produksi, nama_limbah, qty_bag_awal, sisa_bag, berat_akhir, tanggal_input, status)
        VALUES (?, ?, ?, ?, ?, ?, 'Belum')
    ");
    $insert->execute([
        $idProduksi,
        $data['nama_limbah'],
        $data['qty'],
        $data['qty'],
        $data['kg_akhir'],
        date('Y-m-d H:i:s')
    ]);

    /* =========================================
       4️⃣ HAPUS DARI TRACKING
    ========================================= */
    $delete = $pdo->prepare("DELETE FROM limbah_simpan WHERE id = ?");
    $delete->execute([$id]);

    $pdo->commit();

    header("Location: entry_tracking.php");
    exit;

} catch (Exception $e) {
    $pdo->rollBack();
    die("Gagal memindahkan ke produksi: " . $e->getMessage());
}
