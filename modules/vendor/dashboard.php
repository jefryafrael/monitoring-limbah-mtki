<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';

// 🔐 WAJIB LOGIN
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'vendor') {
    header("Location: " . BASE_URL . "/login.php");
    exit;
}

$user = $_SESSION['user'];

// AMBIL DATA LIMBAH VENDOR
$stmt = $pdo->prepare("
    SELECT id, nama_limbah, qty_bag, foto, created_at, is_confirmed_ga
    FROM limbah_input
    WHERE vendor_id = ?
    ORDER BY created_at DESC
");
$stmt->execute([$user['id']]);
$limbah = $stmt->fetchAll();

// Hitung statistik
$totalInput = count($limbah);
$totalBag = 0;
$pendingCount = 0;
$completeCount = 0;

foreach ($limbah as $row) {
    $totalBag += $row['qty_bag'];
    if ($row['is_confirmed_ga'] == 0) {
        $pendingCount++;
    } else {
        $completeCount++;
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Vendor - <?= APP_NAME ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;600;700&display=swap" rel="stylesheet">
    <!-- CSS Vendor Dashboard -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/vendor_dashboard.css">
</head>

<body>

    <!-- ================= HEADER ================= -->
    <header class="header">
        <div class="header-container">
            <div class="brand">Dashboard Vendor</div>
            <div class="user-section">
                <div class="user-info">
                    <div class="user-name"><?= htmlspecialchars($user['username']) ?></div>
                    <div class="user-type"><?= htmlspecialchars($user['vendor_type']) ?></div>
                </div>
                <a href="<?= BASE_URL ?>/modules/auth/logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
    </header>

    <!-- ================= MAIN CONTENT ================= -->
    <main class="main-content">
        <!-- WELCOME SECTION -->
        <div class="welcome-section">
            <h1 class="welcome-title">Selamat Datang</h1>
            <p class="welcome-subtitle">Kelola data limbah Anda dengan mudah</p>
        </div>

        <!-- STATS CARDS -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📊</div>
                <div class="stat-number"><?= $totalInput ?></div>
                <div class="stat-label">Total Input</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">📦</div>
                <div class="stat-number"><?= $totalBag ?></div>
                <div class="stat-label">Total Bag</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">⏳</div>
                <div class="stat-number"><?= $pendingCount ?></div>
                <div class="stat-label">Pending</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">✅</div>
                <div class="stat-number"><?= $completeCount ?></div>
                <div class="stat-label">Complete</div>
            </div>
        </div>

        <!-- DATA SECTION -->
        <div class="data-section">
            <div class="section-header">
                <h2 class="section-title">Data Limbah</h2>
                <button class="add-btn" onclick="openModal()">+ Input Baru</button>
            </div>

            <?php if ($limbah): ?>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Limbah</th>
                            <th>Qty Bag</th>
                            <th>Foto</th>
                            <th>Tanggal Input</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; foreach ($limbah as $row): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= htmlspecialchars($row['nama_limbah']) ?></td>
                            <td><?= $row['qty_bag'] ?></td>
                            <td>
                                <?php if ($row['foto']): ?>
                                <img src="<?= BASE_URL ?>/uploads/limbah/<?= $row['foto'] ?>" alt="Limbah"
                                    class="limbah-image"
                                    onclick="openImage('<?= BASE_URL ?>/uploads/limbah/<?= $row['foto'] ?>')">
                                <?php else: ?>
                                <span class="no-image">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="date-time-value">
                                <span class="date"><?= date('d/m/Y', strtotime($row['created_at'])) ?></span>
                                <span class="time"><?= date('H:i', strtotime($row['created_at'])) ?></span>
                            </td>
                            <td>
                                <?php if ($row['is_confirmed_ga'] == 0): ?>
                                <span class="status-badge badge-pending">Pending</span>
                                <?php else: ?>
                                <span class="status-badge badge-complete">Complete</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="no-data">
                <div class="no-data-icon">📝</div>
                <div class="no-data-text">Belum ada data limbah</div>
                <div class="no-data-subtext">Mulai dengan menambahkan data baru</div>
            </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- ================= INPUT MODAL ================= -->
    <div class="modal-overlay" id="inputModal">
        <div class="modal-container">
            <div class="modal-header">
                <div class="modal-title">Input Limbah Baru</div>
                <button class="modal-close" onclick="closeInputModal()">×</button>
            </div>

            <div class="modal-body">
                <form id="limbahForm" onsubmit="return showConfirmation(event)">
                    <div class="form-group">
                        <label class="form-label" for="nama_limbah">Nama Limbah</label>
                        <input type="text" name="nama_limbah" id="nama_limbah" class="form-input"
                            placeholder="Pilih nama limbah" list="list-limbah" required>

                        <datalist id="list-limbah">
                            <option value="Drybag (silicagel)">
                            <option value="ex pakan ternak">
                            <option value="ex pupuk">
                        </datalist>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="qty_bag">Jumlah Bag</label>
                        <input type="number" name="qty_bag" id="qty_bag" class="form-input"
                            placeholder="Masukkan jumlah bag" min="1" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="foto">Foto Limbah</label>
                        <input type="file" name="foto" id="foto" class="form-input" accept="image/*" required>
                    </div>

                    <div class="form-actions">
                        <button type="button" class="btn-cancel" onclick="closeInputModal()">Batal</button>
                        <button type="submit" class="btn-submit">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ================= CONFIRMATION MODAL ================= -->
    <div class="modal-overlay" id="confirmationModal">
        <div class="confirmation-modal">
            <div class="confirmation-header">
                <div class="confirmation-title">
                    <span class="confirmation-icon">⚠️</span>
                    Konfirmasi Input Limbah
                </div>
                <button class="modal-close" onclick="closeConfirmationModal()">×</button>
            </div>

            <div class="confirmation-body">
                <div class="confirmation-message">
                    Harap periksa kembali data yang akan diinput. Pastikan semua informasi sudah benar sebelum disimpan.
                </div>

                <div class="review-details">
                    <div class="review-item">
                        <span class="review-label">Nama Limbah:</span>
                        <span class="review-value" id="review_nama_limbah"></span>
                    </div>
                    <div class="review-item">
                        <span class="review-label">Jumlah Bag:</span>
                        <span class="review-value" id="review_qty_bag"></span>
                    </div>
                    <div class="review-item">
                        <span class="review-label">File Foto:</span>
                        <div>
                            <div class="review-value" id="review_foto_name"></div>
                            <div class="file-info" id="review_foto_info"></div>
                        </div>
                    </div>
                </div>

                <div class="confirmation-actions">
                    <button type="button" class="btn-back" onclick="backToForm()">Kembali ke Form</button>
                    <button type="button" class="btn-confirm" onclick="submitForm()">Ya, Simpan Data</button>
                </div>
            </div>
        </div>
    </div>

    <!-- ================= IMAGE MODAL ================= -->
    <div class="image-modal-overlay" id="imageModal">
        <div class="image-modal-container">
            <div class="image-modal-content">
                <img id="previewImage" class="image-modal-img">
            </div>
        </div>
    </div>

    <script>
    // Data dari form yang akan dikirim
    let formData = null;

    // Modal Functions
    function openModal() {
        document.getElementById('inputModal').style.display = 'flex';
        document.getElementById('nama_limbah').focus();
    }

    function closeInputModal() {
        document.getElementById('inputModal').style.display = 'none';
        document.getElementById('limbahForm').reset();
        formData = null;
    }

    function showConfirmation(event) {
        event.preventDefault();

        // Validasi form
        const namaLimbah = document.getElementById('nama_limbah').value.trim();
        const qtyBag = document.getElementById('qty_bag').value.trim();
        const fotoFile = document.getElementById('foto').files[0];

        if (!namaLimbah || !qtyBag || !fotoFile) {
            alert('Harap lengkapi semua field yang wajib diisi!');
            return false;
        }

        // Simpan data form untuk preview
        formData = new FormData(document.getElementById('limbahForm'));

        // Tampilkan preview di confirmation modal
        document.getElementById('review_nama_limbah').textContent = namaLimbah;
        document.getElementById('review_qty_bag').textContent = qtyBag + ' Bag';
        document.getElementById('review_foto_name').textContent = fotoFile.name;
        document.getElementById('review_foto_info').textContent =
            'Ukuran: ' + formatBytes(fotoFile.size) + ' | Tipe: ' + fotoFile.type;

        // Tampilkan confirmation modal
        document.getElementById('inputModal').style.display = 'none';
        document.getElementById('confirmationModal').style.display = 'flex';

        return false;
    }

    function closeConfirmationModal() {
        document.getElementById('confirmationModal').style.display = 'none';
        formData = null;
    }

    function backToForm() {
        document.getElementById('confirmationModal').style.display = 'none';
        document.getElementById('inputModal').style.display = 'flex';
    }

    function submitForm() {
        if (!formData) {
            alert('Tidak ada data yang akan disimpan!');
            return;
        }

        // Tampilkan loading state
        const confirmBtn = document.querySelector('.btn-confirm');
        const originalText = confirmBtn.textContent;
        confirmBtn.textContent = 'Menyimpan...';
        confirmBtn.disabled = true;

        // Kirim data ke server
        fetch('input_limbah.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.text();
            })
            .then(data => {
                // Tutup semua modal
                closeConfirmationModal();

                // Tampilkan pesan sukses
                alert('Data limbah berhasil disimpan!');

                // Reset form
                document.getElementById('limbahForm').reset();

                // Refresh halaman setelah 1 detik
                setTimeout(() => {
                    window.location.reload();
                }, 1000);
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Terjadi kesalahan saat menyimpan data: ' + error.message);

                // Reset button state
                confirmBtn.textContent = originalText;
                confirmBtn.disabled = false;
            });
    }

    // Image Modal Functions
    function openImage(src) {
        document.getElementById('previewImage').src = src;
        document.getElementById('imageModal').style.display = 'flex';
    }

    function closeImage() {
        document.getElementById('imageModal').style.display = 'none';
    }

    // Helper function untuk format bytes
    function formatBytes(bytes, decimals = 2) {
        if (bytes === 0) return '0 Bytes';

        const k = 1024;
        const dm = decimals < 0 ? 0 : decimals;
        const sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB'];

        const i = Math.floor(Math.log(bytes) / Math.log(k));

        return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
    }

    // Close modal when clicking outside
    document.getElementById('inputModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeInputModal();
        }
    });

    document.getElementById('confirmationModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeConfirmationModal();
        }
    });

    document.getElementById('imageModal').addEventListener('click', function(e) {
        if (e.target === this || e.target.classList.contains('image-modal-img')) {
            closeImage();
        }
    });

    // Close modal with ESC key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeInputModal();
            closeConfirmationModal();
            closeImage();
        }
    });

    // Button effects
    document.addEventListener('DOMContentLoaded', function() {
        const buttons = document.querySelectorAll(
            '.add-btn, .btn-submit, .btn-cancel, .btn-back, .btn-confirm');

        buttons.forEach(btn => {
            btn.addEventListener('mousedown', function() {
                this.style.transform = 'translateY(1px)';
                this.style.opacity = '0.9';
            });

            btn.addEventListener('mouseup', function() {
                this.style.transform = 'translateY(0)';
                this.style.opacity = '1';
            });

            btn.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
                this.style.opacity = '1';
            });
        });
    });
    </script>

</body>

</html>