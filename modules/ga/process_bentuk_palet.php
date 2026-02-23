<?php
require_once __DIR__.'/../../config/database.php';
require_once __DIR__.'/../../core/middleware.php';
require_once __DIR__.'/../../config/app.php';

session_start();
requireLogin();
requireRole('ga');

// Cek apakah form dikirim dengan berat manual
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['berat_palet'])) {
    $namaLimbah = $_POST['nama_limbah'] ?? null;
    $berat_palet = (float) $_POST['berat_palet'];
    
    if(!$namaLimbah){
        $_SESSION['error'] = "Nama limbah invalid";
        header("Location: " . BASE_URL . "/modules/ga/entry_tracking.php");
        exit;
    }
    
    // Validasi berat minimal
    if ($berat_palet <= 0) {
        $_SESSION['error'] = "Berat palet harus lebih dari 0 Kg";
        header("Location: " . BASE_URL . "/modules/ga/entry_tracking.php");
        exit;
    }

    try{
        $pdo->beginTransaction();

        /* =========================
           1. SETUP
        ========================= */
        $TOTAL_BAG = 30;
        $ambilSisa = $TOTAL_BAG;

        /* =========================
           2. AMBIL LIMBAH FIFO & VALIDASI BERAT
        ========================= */
        $stmt = $pdo->prepare("
            SELECT *
            FROM limbah_produksi
            WHERE nama_limbah = ? AND sisa_bag > 0
            ORDER BY tanggal_input ASC
        ");
        $stmt->execute([$namaLimbah]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rows)) {
            throw new Exception('Tidak ada data produksi untuk limbah ' . $namaLimbah);
        }

        // Hitung total berat yang tersedia
        $totalBeratTersedia = 0;
        $totalSisaBag = 0;
        foreach($rows as $r){
            // Hitung berat per bag
            $beratPerBag = $r['berat_akhir'] / $r['qty_bag_awal'];
            $totalBeratTersedia += $r['sisa_bag'] * $beratPerBag;
            $totalSisaBag += $r['sisa_bag'];
        }

        // VALIDASI 1: Cek apakah stok cukup untuk 30 bag
        if($totalSisaBag < $TOTAL_BAG){
            throw new Exception('Stok belum cukup 30 bag. Tersedia: ' . $totalSisaBag . ' bag');
        }

        // VALIDASI 2: Cek berat yang diinput tidak lebih dari berat tersedia untuk 30 bag
        $beratPerBagRata2 = $totalBeratTersedia / $totalSisaBag;
        $beratMaksimal30Bag = $beratPerBagRata2 * $TOTAL_BAG;
        
        // Berikan toleransi 10% lebih tinggi
        $beratMaksimalValid = $beratMaksimal30Bag * 1.1;
        
        if($berat_palet > $beratMaksimalValid){
            throw new Exception('Berat palet terlalu besar! Maksimal: ' . number_format($beratMaksimal30Bag, 2) . ' Kg (30 bag x ' . number_format($beratPerBagRata2, 2) . ' Kg/bag)');
        }

        // VALIDASI 3: Cek berat tidak boleh kurang dari 70% dari berat normal
        $beratMinimalValid = $beratMaksimal30Bag * 0.7;
        if($berat_palet < $beratMinimalValid){
            throw new Exception('Berat palet terlalu kecil! Minimal: ' . number_format($beratMinimalValid, 2) . ' Kg');
        }

        // Ambil 30 bag (FIFO)
        $ambilSisa = $TOTAL_BAG;
        foreach($rows as $r){
            if($ambilSisa <= 0) break;

            $ambil = min($ambilSisa, $r['sisa_bag']);
            $ambilSisa -= $ambil;

            $new_sisa_bag = $r['sisa_bag'] - $ambil;
            $status = ($new_sisa_bag == 0) ? 'Selesai' : 'Sebagian';
            
            $updateStmt = $pdo->prepare("
                UPDATE limbah_produksi
                SET sisa_bag = ?,
                    status = ?
                WHERE id = ?
            ");
            $updateStmt->execute([$new_sisa_bag, $status, $r['id']]);
        }

        /* =========================
           3. GENERATE ID PALET BARU
        ========================= */
        // Cari ID palet terakhir untuk prefix PLT-
        $maxStmt = $pdo->query("
            SELECT MAX(CAST(SUBSTRING(id_palet, 5) AS UNSIGNED)) as max_id
            FROM gudang_palet
            WHERE id_palet LIKE 'PLT-%'
        ");
        $max = $maxStmt->fetch(PDO::FETCH_ASSOC);
        
        $no = $max && $max['max_id'] ? $max['max_id'] + 1 : 1;
        $idPalet = 'PLT-' . str_pad($no, 3, '0', STR_PAD_LEFT);

        /* =========================
           4. CEK KAPASITAS GUDANG
        ========================= */
        $jumlahGudang = (int)$pdo->query("
            SELECT COUNT(*) 
            FROM gudang_palet
            WHERE status_lokasi = 'Dalam Gudang'
        ")->fetchColumn();

        // SESUAIKAN DENGAN ENUM DI DATABASE
        if($jumlahGudang < 16){
            $statusLokasi = 'Dalam Gudang';
            $statusAngkut = 'Siap Angkut';
        } else {
            $statusLokasi = 'Area Tunggu';
            $statusAngkut = 'Siap Angkut';
        }

        /* =========================
           5. INSERT PALET DENGAN BERAT MANUAL
        ========================= */
        $stmt = $pdo->prepare("
            INSERT INTO gudang_palet
            (id_palet, nama_limbah, tanggal_masuk, total_bag, total_berat, status_lokasi, status_angkut, created_at)
            VALUES (?, ?, NOW(), ?, ?, ?, ?, NOW())
        ");
        
        $result = $stmt->execute([
            $idPalet,
            $namaLimbah,
            $TOTAL_BAG,
            round($berat_palet, 2),
            $statusLokasi,
            $statusAngkut
        ]);

        if (!$result) {
            throw new Exception('Gagal insert ke gudang_palet');
        }

        $pdo->commit();
        
        // Hitung ulang jumlah palet di gudang
        $jumlahGudangBaru = (int)$pdo->query("
            SELECT COUNT(*) 
            FROM gudang_palet
            WHERE status_lokasi = 'Dalam Gudang'
        ")->fetchColumn();
        
        // Format pesan sukses tanpa HTML
        $message = "✅ Palet berhasil dibentuk!\n";
        $message .= "ID: " . $idPalet . "\n";
        $message .= "Berat: " . number_format($berat_palet, 2) . " Kg\n";
        $message .= "Total Bag: " . $TOTAL_BAG;
        
        if($jumlahGudangBaru >= 16) {
            $message .= "\n⚠️ Gudang penuh (16 palet)";
        }
        
        $_SESSION['success'] = $message;
        
    } catch(PDOException $e){
        $pdo->rollBack();
        $_SESSION['error'] = 'Database error: ' . $e->getMessage();
    } catch(Exception $e){
        $pdo->rollBack();
        $_SESSION['error'] = $e->getMessage();
    }
} else {
    $_SESSION['error'] = "Data tidak lengkap";
}

header("Location: " . BASE_URL . "/modules/ga/entry_tracking.php");
exit;
?>