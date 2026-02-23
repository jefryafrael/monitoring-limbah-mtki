<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/middleware.php';
require_once __DIR__ . '/../../config/app.php';

requireLogin();
requireRole('ga');

// load config email
$mailConfig = require __DIR__ . '/../../config/config_mail.php';

// PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../../libs/PHPMailer/src/Exception.php';
require_once __DIR__ . '/../../libs/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../../libs/PHPMailer/src/SMTP.php';

// ================= AMBIL DATA PALET DALAM GUDANG =================
$paletData = $pdo->query("
    SELECT 
        id_palet,
        nama_limbah,
        tanggal_masuk,
        total_bag,
        total_berat,
        status_lokasi
    FROM gudang_palet 
    WHERE status_lokasi = 'Dalam Gudang'
    ORDER BY tanggal_masuk ASC
")->fetchAll(PDO::FETCH_ASSOC);

$jumlahPalet = count($paletData);

// Cek apakah benar ada 16 palet
if ($jumlahPalet != 16) {
    $_SESSION['email_success'] = false;
    $_SESSION['email_message'] = 'Gagal: Hanya ' . $jumlahPalet . ' palet di gudang, harus 16 palet untuk mengirim email';
    header('Location: entry_tracking.php');
    exit();
}

$mail = new PHPMailer(true);

try {
    // ================= SMTP CONFIG =================
    $mail->isSMTP();
    $mail->Host       = $mailConfig['smtp_host'];
    $mail->SMTPAuth   = true;
    $mail->Username   = $mailConfig['smtp_user'];
    $mail->Password   = $mailConfig['smtp_pass'];
    $mail->SMTPSecure = $mailConfig['smtp_secure'];
    $mail->Port       = $mailConfig['smtp_port'];

    // ================= EMAIL CONFIG =================
    $mail->setFrom($mailConfig['from'], $mailConfig['from_name']);

    // ================= TO (WAJIB, BISA BANYAK) =================
    $toEmails = is_array($mailConfig['to']) ? $mailConfig['to'] : [$mailConfig['to']];
    foreach ($toEmails as $toEmail) {
        $mail->addAddress($toEmail);
    }

    // ================= CC (OPTIONAL) =================
if (!empty($mailConfig['cc'])) {
    $ccEmails = is_array($mailConfig['cc']) ? $mailConfig['cc'] : [$mailConfig['cc']];
    foreach ($ccEmails as $ccEmail) {

        // 🔥 PENTING
        $ccEmail = trim($ccEmail);

        // validasi email
        if (!filter_var($ccEmail, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Invalid address: (cc): " . $ccEmail);
        }

        $mail->addCC($ccEmail);
    }
}


    // Tambahkan BCC jika ada di config
    if (isset($mailConfig['bcc']) && !empty($mailConfig['bcc'])) {
        $bccEmails = is_array($mailConfig['bcc']) ? $mailConfig['bcc'] : [$mailConfig['bcc']];
        foreach ($bccEmails as $bccEmail) {
            $mail->addBCC($bccEmail);
        }
    }

    $mail->isHTML(true);
    
    // ================= AMBIL WAKTU SEKARANG YANG BENAR =================
    date_default_timezone_set('Asia/Jakarta'); // Set timezone ke WIB
    $currentDate = date('d/m/Y');
    $currentTime = date('H:i');
    $currentDateTime = date('d F Y, H:i'); // Format untuk email
    
    $mail->Subject = 'Pemberitahuan: Gudang Limbah Penuh (16 Palet) - ' . $currentDate;

    // ================= EMAIL BODY (HTML) - SIMPLIFIED =================
    $emailBody = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Pemberitahuan Gudang Penuh</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                line-height: 1.5;
                color: #333;
                margin: 0;
                padding: 0;
                background: #f5f5f5;
            }
            
            .container {
                max-width: 800px;
                margin: 0 auto;
                background: white;
                padding: 0;
            }
            
            .header {
                background: #d32f2f;
                color: white;
                padding: 25px;
                text-align: center;
            }
            
            .header h1 {
                margin: 0;
                font-size: 22px;
                font-weight: bold;
            }
            
            .header p {
                margin: 10px 0 0;
                font-size: 14px;
                opacity: 0.9;
            }
            
            .content {
                padding: 25px;
            }
            
            .alert {
                background: #ffebee;
                border-left: 4px solid #d32f2f;
                padding: 15px;
                margin: 20px 0;
                font-weight: bold;
            }
            
            .info-box {
                background: #f8f9fa;
                border: 1px solid #ddd;
                padding: 20px;
                margin: 20px 0;
            }
            
            h2, h3 {
                color: #333;
                margin: 25px 0 15px;
            }
            
            h2 {
                font-size: 18px;
                border-bottom: 2px solid #ddd;
                padding-bottom: 10px;
            }
            
            h3 {
                font-size: 16px;
            }
            
            p {
                margin: 10px 0;
                font-size: 14px;
            }
            
            table {
                width: 100%;
                border-collapse: collapse;
                margin: 20px 0;
                font-size: 13px;
            }
            
            table th {
                background: #f8f9fa;
                padding: 12px 10px;
                text-align: left;
                border-bottom: 2px solid #ddd;
                font-weight: bold;
            }
            
            table td {
                padding: 12px 10px;
                border-bottom: 1px solid #eee;
            }
            
            table tr.total-row {
                background: #f8f9fa;
                font-weight: bold;
                border-top: 2px solid #ddd;
            }
            
            .stats {
                text-align: center;
                margin: 20px 0;
            }
            
            .stat-item {
                display: inline-block;
                background: white;
                border: 1px solid #ddd;
                padding: 15px 20px;
                margin: 0 10px;
                min-width: 120px;
            }
            
            .stat-value {
                font-size: 20px;
                font-weight: bold;
                color: #d32f2f;
                display: block;
            }
            
            .stat-label {
                font-size: 12px;
                color: #666;
                margin-top: 5px;
                display: block;
            }
            
            .action-list {
                background: #f8f9fa;
                padding: 20px;
                border: 1px solid #ddd;
                margin: 20px 0;
            }
            
            .action-list ol {
                margin: 0;
                padding-left: 20px;
            }
            
            .action-list li {
                margin-bottom: 10px;
                font-size: 14px;
            }
            
            .urgent {
                background: #fff3cd;
                border: 1px solid #ffc107;
                padding: 15px;
                margin: 20px 0;
                font-size: 14px;
            }
            
            .footer {
                background: #f8f9fa;
                border-top: 1px solid #ddd;
                padding: 20px;
                text-align: center;
                font-size: 12px;
                color: #666;
                margin-top: 30px;
            }
            
            .text-center {
                text-align: center;
            }
            
            .text-right {
                text-align: right;
            }
            
            .bold {
                font-weight: bold;
            }
            
            /* MEDIA QUERY FOR MOBILE */
            @media screen and (max-width: 600px) {
                .container {
                    width: 100% !important;
                }
                
                .content {
                    padding: 15px !important;
                }
                
                .stat-item {
                    display: block;
                    margin: 10px auto;
                    width: 90% !important;
                }
            }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>PEMBERITAHUAN KAPASITAS GUDANG PENUH</h1>
                <p>' . APP_NAME . ' - Sistem Monitoring Limbah MTKI</p>
            </div>
            
            <div class="content">
                
                <div class="alert">
                    <strong>URGENT: GUDANG LIMBAH TELAH MENCAPAI KAPASITAS MAKSIMUM (16 PALET)</strong>
                </div>
                
                <h2>Status Kapasitas Gudang</h2>
                
                <div class="info-box">
                    <div class="stats">
                        <div class="stat-item">
                            <span class="stat-value">16</span>
                            <span class="stat-label">KAPASITAS MAKSIMAL</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-value">16</span>
                            <span class="stat-label">PALET TERISI</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-value">100%</span>
                            <span class="stat-label">PENUH</span>
                        </div>
                    </div>
                    
                    <p><strong>Tanggal Pemberitahuan:</strong> ' . $currentDateTime . ' WIB</p>
                    <p><strong>Lokasi Gudang:</strong> Gudang Penyimpanan Limbah B3</p>
                </div>
                
                <h2>Detail Palet di Gudang</h2>
                
                <table>
                    <thead>
                        <tr>
                            <th style="width: 5%;">No</th>
                            <th style="width: 15%;">ID Palet</th>
                            <th style="width: 25%;">Jenis Limbah</th>
                            <th style="width: 15%;">Tanggal Masuk</th>
                            <th style="width: 10%;">Jumlah Bag</th>
                            <th style="width: 15%;">Total Berat</th>
                            <th style="width: 15%;">Status</th>
                        </tr>
                    </thead>
                    <tbody>';
    
    $counter = 1;
    $totalBag = 0;
    $totalBerat = 0;
    
    foreach ($paletData as $palet) {
        $totalBag += $palet['total_bag'];
        $totalBerat += $palet['total_berat'];
        
        $emailBody .= '
                        <tr>
                            <td class="text-center">' . $counter++ . '</td>
                            <td>' . htmlspecialchars($palet['id_palet']) . '</td>
                            <td>' . htmlspecialchars($palet['nama_limbah']) . '</td>
                            <td>' . date('d/m/Y', strtotime($palet['tanggal_masuk'])) . '</td>
                            <td class="text-center">' . number_format($palet['total_bag']) . '</td>
                            <td class="text-center">' . number_format($palet['total_berat'], 2) . ' Kg</td>
                            <td class="text-center">' . $palet['status_lokasi'] . '</td>
                        </tr>';
    }
    
    // Tambah baris total
    $emailBody .= '
                        <tr class="total-row">
                            <td colspan="4" class="text-right"><strong>TOTAL:</strong></td>
                            <td class="text-center"><strong>' . number_format($totalBag) . '</strong></td>
                            <td class="text-center"><strong>' . number_format($totalBerat, 2) . ' Kg</strong></td>
                            <td class="text-center"><strong>16 PALET</strong></td>
                        </tr>';
    
    $emailBody .= '
                    </tbody>
                </table>
                
                <h2>Tindakan yang Diperlukan</h2>
                
                <div class="action-list">
                    <ol>
                        <li><span class="bold">Segera lakukan pengangkutan</span> palet limbah dari gudang dalam waktu 24 jam</li>
                        <li><span class="bold">Koordinasi dengan tim GA</span> untuk penjadwalan pengangkutan</li>
                        <li><span class="bold">Lapor ke GA untuk konfirmasi</span> setelah pengangkutan selesai dilakukan</li>
                    </ol>
                    
                    <div class="urgent">
                        <strong>TENGAT WAKTU:</strong> Harap segera ditindaklanjuti maksimal dalam <strong>24 JAM</strong>
                    </div>
                </div>
                
            </div>
            
            <div class="footer">
                <p><strong>' . strtoupper(APP_NAME) . ' - SISTEM MONITORING LIMBAH B3 MTKI</strong></p>
                <p>Email ini dikirim secara otomatis oleh sistem. Mohon tidak membalas email ini.</p>
                <p>© ' . date('Y') . ' ' . APP_NAME . ' | PT MASAJI TATANAN CONTAINER INDONESIA</p>
                <p>Dikirim pada: ' . $currentDateTime . ' WIB</p>
            </div>
        </div>
    </body>
    </html>
    ';

    // ================= PLAIN TEXT VERSION =================
    $plainBody = "PEMBERITAHUAN KAPASITAS GUDANG PENUH\n";
    $plainBody .= str_repeat("=", 50) . "\n\n";
    $plainBody .= APP_NAME . " - Sistem Monitoring Limbah MTKI\n\n";
    $plainBody .= "URGENT: GUDANG LIMBAH TELAH MENCAPAI KAPASITAS MAKSIMUM (16 PALET)\n\n";
    $plainBody .= "--- STATUS KAPASITAS GUDANG ---\n";
    $plainBody .= "Kapasitas Maksimal: 16 palet\n";
    $plainBody .= "Palet Terisi: 16 palet\n";
    $plainBody .= "Status: 100% PENUH\n";
    $plainBody .= "Tanggal Pemberitahuan: " . $currentDateTime . " WIB\n";
    $plainBody .= "Lokasi Gudang: Gudang Penyimpanan Limbah B3\n\n";
    $plainBody .= "--- DETAIL PALET DI GUDANG ---\n";
    $plainBody .= "No  ID Palet    Jenis Limbah       Tgl Masuk  Jml Bag  Total Berat  Status\n";
    $plainBody .= str_repeat("-", 80) . "\n";
    
    $counter = 1;
    $totalBag = 0;
    $totalBerat = 0;
    
    foreach ($paletData as $palet) {
        $totalBag += $palet['total_bag'];
        $totalBerat += $palet['total_berat'];
        
        $plainBody .= sprintf("%-3d %-12s %-18s %-10s %-7d %-12s %s\n",
            $counter++,
            $palet['id_palet'],
            substr($palet['nama_limbah'], 0, 15),
            date('d/m/Y', strtotime($palet['tanggal_masuk'])),
            $palet['total_bag'],
            number_format($palet['total_berat'], 2) . ' Kg',
            $palet['status_lokasi']
        );
    }
    
    $plainBody .= str_repeat("-", 80) . "\n";
    $plainBody .= sprintf("%-3s %-12s %-18s %-10s %-7s %-12s %s\n",
        "TOTAL",
        "",
        "",
        "",
        number_format($totalBag),
        number_format($totalBerat, 2) . ' Kg',
        "16 PALET"
    );
    $plainBody .= "\n";
    
    $plainBody .= "--- TINDAKAN YANG DIPERLUKAN ---\n";
    $plainBody .= "1. Segera lakukan pengangkutan palet limbah dari gudang dalam waktu 24 jam\n";
    $plainBody .= "2. Koordinasi dengan tim GA untuk penjadwalan pengangkutan\n";
    $plainBody .= "3. Lapor ke GA untuk konfirmasi setelah pengangkutan selesai dilakukan\n\n";
    $plainBody .= "TENGAT WAKTU: Harap segera ditindaklanjuti maksimal dalam 24 JAM\n\n";
    $plainBody .= str_repeat("=", 50) . "\n";
    $plainBody .= strtoupper(APP_NAME) . " - SISTEM MONITORING LIMBAH B3 MTKI\n";
    $plainBody .= "Email otomatis - Jangan dibalas\n";
    $plainBody .= "Dikirim pada: " . $currentDateTime . " WIB\n";
    $plainBody .= "© " . date('Y') . " " . APP_NAME . " | PT MASAJI TATANAN CONTAINER INDONESIA \n";
    $plainBody .= str_repeat("=", 50) . "\n";

    $mail->Body = $emailBody;
    $mail->AltBody = $plainBody;

    // ================= SEND EMAIL =================
    $mail->send();

    // ================= LOG EMAIL SENT =================
    $stmt = $pdo->prepare("
        INSERT INTO email_logs 
        (recipient, subject, status, error_message, sent_at) 
        VALUES (?, ?, 'success', NULL, NOW())
    ");
    $stmt->execute([
        $mailConfig['to'],
        'Pemberitahuan: Gudang Limbah Penuh (16 Palet)'
    ]);

    // ================= SESSION FOR POPUP NOTIFICATION =================
    $_SESSION['email_success'] = true;
    $_SESSION['email_message'] = 'Email berhasil dikirim ke ' . $mailConfig['to'];

    // ================= REDIRECT =================
    header('Location: entry_tracking.php');
    exit();

} catch (Exception $e) {
    // ================= LOG EMAIL ERROR =================
    $stmt = $pdo->prepare("
        INSERT INTO email_logs 
        (recipient, subject, status, error_message, sent_at) 
        VALUES (?, ?, 'failed', ?, NOW())
    ");
    $stmt->execute([
        $mailConfig['to'],
        'Pemberitahuan: Gudang Limbah Penuh (16 Palet)',
        $e->getMessage()
    ]);

    // ================= SESSION FOR ERROR POPUP =================
    $_SESSION['email_success'] = false;
    $_SESSION['email_message'] = 'Gagal mengirim email: ' . $e->getMessage();

    // ================= REDIRECT =================
    header('Location: entry_tracking.php');
    exit();
}