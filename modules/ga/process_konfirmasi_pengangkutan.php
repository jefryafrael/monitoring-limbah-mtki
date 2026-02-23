<?php
session_start();
require_once __DIR__.'/../../config/database.php';
require_once __DIR__.'/../../core/middleware.php';

requireLogin();
requireRole('ga');

try{
    $pdo->beginTransaction();

    /* 1. Ambil 16 palet FIFO dari gudang */
    $palet = $pdo->query("
        SELECT *
        FROM gudang_palet
        WHERE status_lokasi='Dalam Gudang'
        ORDER BY tanggal_masuk ASC
        LIMIT 16
        FOR UPDATE
    ")->fetchAll(PDO::FETCH_ASSOC);

    if(count($palet) < 16){
        throw new Exception('Belum cukup 16 palet');
    }

    /* =====================================================
       GENERATE KODE BATCH → BATCH-001, BATCH-002, dst
       ===================================================== */
    $lastBatch = $pdo->query("
        SELECT kode_batch
        FROM histori_batch
        WHERE kode_batch LIKE 'BATCH-%'
        ORDER BY id DESC
        LIMIT 1
    ")->fetchColumn();

    if($lastBatch){
        $lastNo = (int) str_replace('BATCH-', '', $lastBatch);
        $newNo  = $lastNo + 1;
    }else{
        $newNo = 1;
    }

    $kodeBatch = 'BATCH-' . str_pad($newNo, 3, '0', STR_PAD_LEFT);

    /* 2. Simpan batch */
    $pdo->prepare("
        INSERT INTO histori_batch
        (kode_batch, tanggal_masuk, tanggal_keluar, total_palet, total_berat)
        VALUES (?, ?, NOW(), 16, 0)
    ")->execute([
        $kodeBatch,
        $palet[0]['tanggal_masuk']
    ]);

    $batchId = $pdo->lastInsertId();

    /* 3. Simpan detail + hitung total berat */
    $stmtDetail = $pdo->prepare("
        INSERT INTO histori_batch_detail
        (batch_id, id_palet, nama_limbah, total_bag, total_berat)
        VALUES (?, ?, ?, ?, ?)
    ");

    $totalBeratBatch = 0;

    foreach($palet as $p){
        $berat = (float) $p['total_berat']; // FIX AKURASI
        $totalBeratBatch += $berat;

        $stmtDetail->execute([
            $batchId,
            $p['id_palet'],
            $p['nama_limbah'],
            $p['total_bag'],
            $berat
        ]);
    }

    /* 4. Update total berat batch (SUM REAL) */
    $pdo->prepare("
        UPDATE histori_batch
        SET total_berat = ?
        WHERE id = ?
    ")->execute([
        round($totalBeratBatch, 2),
        $batchId
    ]);

    /* 5. Hapus palet keluar */
    $ids = implode(',', array_column($palet,'id'));
    $pdo->exec("DELETE FROM gudang_palet WHERE id IN ($ids)");

    /* 6. Area Tunggu → Gudang */
    $pdo->exec("
        UPDATE gudang_palet
        SET status_lokasi='Dalam Gudang',
            status_angkut='Siap Angkut'
        WHERE id IN (
            SELECT * FROM (
                SELECT id
                FROM gudang_palet
                WHERE status_lokasi='Area Tunggu'
                ORDER BY tanggal_masuk ASC
                LIMIT 16
            ) t
        )
    ");

    /* 7. Reset ID Palet */
    $rows = $pdo->query("
        SELECT id
        FROM gudang_palet
        ORDER BY tanggal_masuk ASC
        FOR UPDATE
    ")->fetchAll(PDO::FETCH_COLUMN);

    $no = 1;
    foreach($rows as $rid){
        $pdo->prepare("
            UPDATE gudang_palet
            SET id_palet=?
            WHERE id=?
        ")->execute([
            'PLT-'.str_pad($no++, 3, '0', STR_PAD_LEFT),
            $rid
        ]);
    }

    $pdo->commit();
    header("Location: entry_tracking.php?success=batch");
    exit;

}catch(Exception $e){
    $pdo->rollBack();
    die('Gagal proses: '.$e->getMessage());
}
