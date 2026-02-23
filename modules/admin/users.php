<?php
// Include file yang diperlukan
require_once __DIR__ . '/../../core/session.php';
require_once __DIR__ . '/../../core/auth.php';

// Cek apakah user sudah login dan role admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

// Include database config
$db_config = [
    'host' => 'localhost:3306',
    'username' => 'root',
    'password' => '',
    'database' => 'monitoring_limbah_final'
];

// Buat koneksi database
try {
    $conn = new mysqli(
        $db_config['host'],
        $db_config['username'],
        $db_config['password'],
        $db_config['database']
    );
    
    if ($conn->connect_error) {
        throw new Exception("Koneksi database gagal: " . $conn->connect_error);
    }
    
    $conn->set_charset("utf8mb4");
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}

// Initialize messages
$success_msg = '';
$error_msg = '';

// ========== HANDLE CREATE USER ==========
if (isset($_POST['create_user'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $role = $_POST['role'];
    $vendor_type = ($role == 'vendor') ? ($_POST['vendor_type'] ?? null) : null;
    
    // Validasi
    $errors = [];
    
    if (empty($username)) {
        $errors[] = "Username harus diisi";
    }
    
    if (empty($password)) {
        $errors[] = "Password harus diisi";
    } elseif (strlen($password) < 3) {
        $errors[] = "Password minimal 3 karakter";
    }
    
    if (empty($role)) {
        $errors[] = "Role harus dipilih";
    }
    
    // Cek jika username sudah ada
    if (empty($errors)) {
        $sql = "SELECT id FROM users WHERE username = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            $errors[] = "Username sudah terdaftar";
        }
        $stmt->close();
    }
    
    // Validasi vendor_type khusus untuk vendor
    if ($role == 'vendor' && empty($vendor_type)) {
        $errors[] = "Vendor type harus dipilih untuk role Vendor";
    }
    
    // Insert user jika tidak ada error
    if (empty($errors)) {
        $sql = "INSERT INTO users (username, password, role, vendor_type) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssss", $username, $password, $role, $vendor_type);
        
        if ($stmt->execute()) {
            $success_msg = "User <strong>$username</strong> berhasil dibuat!";
        } else {
            $error_msg = "Gagal membuat user: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error_msg = implode("<br>", $errors);
    }
}

// ========== HANDLE UPDATE USER ==========
if (isset($_POST['update_user'])) {
    $id = intval($_POST['user_id']);
    $username = trim($_POST['username']);
    $role = $_POST['role'];
    $password = trim($_POST['password']);
    
    // Set vendor_type berdasarkan role
    if ($role == 'vendor') {
        $vendor_type = $_POST['vendor_type'] ?? null;
        if (empty($vendor_type)) {
            $error_msg = "Vendor type harus dipilih untuk role Vendor";
        }
    } else {
        $vendor_type = null;
    }
    
    // Jangan update user sendiri
    if ($id == $_SESSION['user']['id']) {
        $error_msg = "Tidak dapat mengedit akun sendiri!";
    } elseif (!isset($error_msg)) {
        // Prepare SQL berdasarkan apakah password diupdate
        if (!empty($password)) {
            $sql = "UPDATE users SET username = ?, password = ?, role = ?, vendor_type = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssi", $username, $password, $role, $vendor_type, $id);
        } else {
            $sql = "UPDATE users SET username = ?, role = ?, vendor_type = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssi", $username, $role, $vendor_type, $id);
        }
        
        if ($stmt->execute()) {
            $success_msg = "User <strong>$username</strong> berhasil diupdate!";
        } else {
            $error_msg = "Gagal update user: " . $stmt->error;
        }
        $stmt->close();
    }
}

// ========== HANDLE DELETE USER ==========
if (isset($_POST['delete_user'])) {
    $id = intval($_POST['user_id']);
    $confirm_delete = trim($_POST['confirm_delete'] ?? '');
    
    // Jangan delete user sendiri
    if ($id == $_SESSION['user']['id']) {
        $error_msg = "Tidak dapat menghapus akun sendiri!";
    } elseif (empty($confirm_delete)) {
        $error_msg = "Harap ketik 'HAPUS' untuk konfirmasi!";
    } elseif (strtoupper($confirm_delete) !== 'HAPUS') {
        $error_msg = "Konfirmasi tidak valid! Ketik 'HAPUS' (huruf besar) untuk menghapus.";
    } else {
        // Get username sebelum delete untuk message
        $sql = "SELECT username FROM users WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user_data = $result->fetch_assoc();
        $username = $user_data['username'];
        $stmt->close();
        
        // Delete user
        $sql = "DELETE FROM users WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $success_msg = "User <strong>$username</strong> berhasil dihapus!";
        } else {
            $error_msg = "Gagal menghapus user: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Get all users
$sql = "SELECT * FROM users ORDER BY 
        CASE role 
            WHEN 'admin' THEN 1
            WHEN 'ga' THEN 2
            WHEN 'vendor' THEN 3
            WHEN 'ao' THEN 4
            ELSE 5
        END, created_at DESC";
$users_result = $conn->query($sql);

// Count users by role
$sql = "SELECT role, COUNT(*) as count FROM users GROUP BY role";
$role_count_result = $conn->query($sql);
$role_counts = [];
while($row = $role_count_result->fetch_assoc()) {
    $role_counts[$row['role']] = $row['count'];
}

// Ambil data user dari session
$user = $_SESSION['user'];

// Tutup koneksi
$conn->close();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen User - Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
    /* ================== GLOBAL RESET ================== */
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    /* ================== BODY STYLES ================== */
    body {
        font-family: 'Open Sans', sans-serif;
        background-color: #f8fafc;
        color: #1f2937;
        line-height: 1.6;
        min-height: 100vh;
        display: flex;
    }

    /* ================== SIDEBAR ================== */
    .sidebar {
        width: 250px;
        background: white;
        border-right: 2px solid #059669;
        position: fixed;
        top: 0;
        left: 0;
        height: 100vh;
        z-index: 100;
        box-shadow: 2px 0 8px rgba(0, 0, 0, 0.1);
    }

    .sidebar-header {
        padding: 25px 20px;
        border-bottom: 2px solid #e5e7eb;
        background: #059669;
    }

    .user-info {
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .user-avatar {
        width: 50px;
        height: 50px;
        background: white;
        border: 2px solid white;
        border-radius: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 20px;
        color: #059669;
    }

    .user-details {
        color: white;
    }

    .user-name {
        font-weight: 700;
        font-size: 16px;
        margin-bottom: 3px;
    }

    .user-role {
        font-size: 13px;
        opacity: 0.9;
    }

    .sidebar-menu {
        padding: 20px 0;
    }

    .menu-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 15px 20px;
        color: #4b5563;
        text-decoration: none;
        font-weight: 600;
        font-size: 14px;
        border-left: 4px solid transparent;
        transition: all 0.2s;
        border-bottom: 1px solid #f3f4f6;
    }

    .menu-item:hover {
        background: #f9fafb;
        color: #059669;
        border-left-color: #059669;
    }

    .menu-item.active {
        background: #f0f9ff;
        color: #059669;
        border-left-color: #059669;
    }

    .menu-item i {
        font-size: 18px;
        width: 24px;
    }

    .logout-item {
        margin-top: 20px;
        border-top: 2px solid #e5e7eb;
        padding-top: 15px;
    }

    .logout-item .menu-item {
        color: #dc2626;
    }

    .logout-item .menu-item:hover {
        background: #fee2e2;
        color: #b91c1c;
        border-left-color: #dc2626;
    }

    /* ================== MAIN CONTENT ================== */
    .main-content {
        flex: 1;
        margin-left: 250px;
        padding: 20px;
        min-height: 100vh;
    }

    /* ================== HEADER ================== */
    .content-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        padding-bottom: 20px;
        border-bottom: 2px solid #059669;
    }

    .page-title {
        font-size: 24px;
        font-weight: 800;
        color: #1f2937;
    }

    .page-subtitle {
        font-size: 14px;
        color: #6b7280;
        margin-top: 5px;
    }

    .action-buttons {
        display: flex;
        gap: 10px;
    }

    /* ================== ALERTS ================== */
    .alert {
        border: 2px solid;
        border-radius: 0;
        margin-bottom: 20px;
        font-weight: 500;
        padding: 15px 20px;
    }

    .alert-success {
        background-color: #d1fae5;
        border-color: #059669;
        color: #065f46;
    }

    .alert-danger {
        background-color: #fee2e2;
        border-color: #dc2626;
        color: #991b1b;
    }

    /* ================== STATS GRID ================== */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .stat-card {
        background: white;
        border: 2px solid;
        padding: 25px 20px;
        text-align: center;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        transition: transform 0.2s;
    }

    .stat-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    }

    .stat-card.admin {
        border-color: #3b82f6;
    }

    .stat-card.ga {
        border-color: #059669;
    }

    .stat-card.vendor {
        border-color: #f59e0b;
    }

    .stat-card.ao {
        border-color: #8b5cf6;
    }

    .stat-value {
        font-size: 36px;
        font-weight: 800;
        color: #1f2937;
        margin: 10px 0;
    }

    .stat-label {
        font-size: 14px;
        color: #6b7280;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        font-weight: 600;
    }

    /* ================== TABLES ================== */
    .table-container {
        background: white;
        border: 2px solid #e5e7eb;
        overflow: auto;
        width: 100%;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        margin-bottom: 30px;
    }

    .data-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 14px;
        min-width: 1000px;
    }

    .data-table thead {
        background-color: #059669;
        position: sticky;
        top: 0;
        z-index: 10;
    }

    .data-table th {
        color: white;
        font-weight: 700;
        font-size: 14px;
        padding: 16px 12px;
        text-align: left;
        border-right: 1px solid rgba(255, 255, 255, 0.2);
        white-space: nowrap;
    }

    .data-table th:last-child {
        border-right: none;
    }

    .data-table td {
        padding: 14px 12px;
        font-size: 14px;
        color: #4b5563;
        border-bottom: 1px solid #f3f4f6;
        border-right: 1px solid #f3f4f6;
        vertical-align: middle;
    }

    .data-table td:last-child {
        border-right: none;
    }

    /* ================== ZEBRA STRIPING ================== */
    .data-table tbody tr:nth-child(odd) {
        background-color: white;
    }

    .data-table tbody tr:nth-child(even) {
        background-color: #f9fafb;
    }

    .data-table tbody tr:hover {
        background-color: #f3f4f6 !important;
    }

    /* ================== ROLE BADGES ================== */
    .role-badge {
        padding: 6px 14px;
        font-size: 12px;
        font-weight: 700;
        border: 2px solid;
        border-radius: 0;
        display: inline-block;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .role-admin {
        background: #dbeafe;
        color: #1e40af;
        border-color: #3b82f6;
    }

    .role-ga {
        background: #d1fae5;
        color: #065f46;
        border-color: #059669;
    }

    .role-vendor {
        background: #fef3c7;
        color: #92400e;
        border-color: #f59e0b;
    }

    .role-ao {
        background: #f3e8ff;
        color: #5b21b6;
        border-color: #8b5cf6;
    }

    /* ================== BUTTONS ================== */
    .btn-custom {
        padding: 10px 24px;
        font-size: 14px;
        font-weight: 700;
        border: 2px solid;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: all 0.2s ease;
        background: white;
        white-space: nowrap;
    }

    .btn-success {
        background: #059669;
        color: white;
        border-color: #059669;
    }

    .btn-success:hover {
        background: #047857;
        border-color: #047857;
        color: white;
    }

    .btn-info {
        background: #3b82f6;
        color: white;
        border-color: #3b82f6;
    }

    .btn-info:hover {
        background: #2563eb;
        border-color: #2563eb;
        color: white;
    }

    .btn-warning {
        background: #f59e0b;
        color: white;
        border-color: #f59e0b;
    }

    .btn-warning:hover {
        background: #d97706;
        border-color: #d97706;
        color: white;
    }

    .btn-danger {
        background: #dc2626;
        color: white;
        border-color: #dc2626;
    }

    .btn-danger:hover {
        background: #b91c1c;
        border-color: #b91c1c;
        color: white;
    }

    /* ================== ACTION BUTTONS IN TABLE ================== */
    .action-buttons-cell {
        display: flex;
        gap: 8px;
    }

    .btn-sm {
        padding: 8px 16px;
        font-size: 12px;
        font-weight: 600;
        border: 2px solid;
        cursor: pointer;
        min-width: 80px;
        text-align: center;
    }

    /* ================== MODAL STYLES ================== */
    .modal-content {
        border: 2px solid #059669;
        border-radius: 0;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
    }

    .modal-header {
        background: #059669;
        color: white;
        border-bottom: 2px solid #047857;
        padding: 20px;
    }

    .modal-title {
        font-size: 18px;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .modal-body {
        padding: 24px;
    }

    /* Delete modal khusus */
    .modal-danger .modal-header {
        background: #dc2626;
        border-bottom: 2px solid #b91c1c;
    }

    /* ================== FORM STYLES ================== */
    .form-label {
        font-weight: 700;
        color: #374151;
        margin-bottom: 8px;
        display: block;
    }

    .form-control,
    .form-select {
        border: 2px solid #e5e7eb;
        border-radius: 0;
        padding: 10px 15px;
        font-size: 14px;
        transition: border-color 0.2s;
    }

    .form-control:focus,
    .form-select:focus {
        border-color: #059669;
        box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.1);
        outline: none;
    }

    /* ================== FOOTER ================== */
    footer {
        padding: 20px 0;
        border-top: 2px solid #e5e7eb;
        text-align: center;
        color: #6b7280;
        font-size: 14px;
        margin-top: 40px;
    }

    /* ================== VENDOR TYPE BADGE ================== */
    .badge-secondary {
        background: #f3f4f6;
        color: #6b7280;
        border: 2px solid #d1d5db;
        padding: 4px 10px;
        font-size: 12px;
        font-weight: 600;
        border-radius: 0;
        display: inline-block;
    }

    /* ================== CURRENT USER HIGHLIGHT ================== */
    .current-user-row {
        background-color: #f0f9ff !important;
        border-left: 4px solid #3b82f6;
    }

    /* ================== SCROLLBAR STYLING ================== */
    .table-container::-webkit-scrollbar {
        height: 10px;
        width: 10px;
    }

    .table-container::-webkit-scrollbar-track {
        background: #f1f1f1;
    }

    .table-container::-webkit-scrollbar-thumb {
        background: #059669;
        border: 2px solid #f1f1f1;
    }

    .table-container::-webkit-scrollbar-thumb:hover {
        background: #047857;
    }

    /* ================== QUICK TIPS STYLING ================== */
    .quick-tips {
        background: white;
        border: 2px solid #e5e7eb;
        padding: 20px;
        margin-bottom: 20px;
    }

    .quick-tips h6 {
        color: #059669;
        font-weight: 700;
        margin-bottom: 15px;
        font-size: 16px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .quick-tips ul {
        margin: 0;
        padding-left: 20px;
        color: #4b5563;
    }

    .quick-tips li {
        margin-bottom: 8px;
        font-size: 14px;
    }

    .quick-tips li:last-child {
        margin-bottom: 0;
    }

    /* ================== RESPONSIVE ================== */
    @media (max-width: 992px) {
        .sidebar {
            width: 70px;
        }

        .sidebar-header {
            padding: 15px;
        }

        .user-info {
            flex-direction: column;
            text-align: center;
        }

        .user-details {
            display: none;
        }

        .menu-item span {
            display: none;
        }

        .menu-item {
            justify-content: center;
            padding: 15px;
        }

        .menu-item i {
            font-size: 20px;
            margin-right: 0;
        }

        .main-content {
            margin-left: 70px;
        }

        .content-header {
            flex-direction: column;
            gap: 15px;
            align-items: flex-start;
        }

        .action-buttons {
            width: 100%;
            justify-content: flex-start;
        }

        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 768px) {
        .main-content {
            padding: 15px;
        }

        .stats-grid {
            grid-template-columns: 1fr;
        }

        .data-table {
            min-width: 1200px;
        }

        .data-table th,
        .data-table td {
            padding: 12px 8px;
            font-size: 13px;
        }

        .btn-custom {
            padding: 8px 16px;
            font-size: 13px;
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 11px;
            min-width: 70px;
        }

        .action-buttons-cell {
            flex-direction: column;
            gap: 5px;
        }

        .btn-sm {
            width: 100%;
        }
    }

    @media (max-width: 576px) {
        .sidebar {
            width: 60px;
        }

        .main-content {
            margin-left: 60px;
            padding: 10px;
        }

        .sidebar-header {
            padding: 10px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            font-size: 16px;
        }

        .menu-item {
            padding: 12px;
        }

        .page-title {
            font-size: 20px;
        }

        .btn-custom {
            padding: 8px 12px;
            font-size: 12px;
        }
    }
    </style>
</head>

<body>
    <!-- ================= SIDEBAR ================= -->
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="user-info">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                </div>
                <div class="user-details">
                    <div class="user-name"><?php echo htmlspecialchars($user['username']); ?></div>
                    <div class="user-role">Administrator</div>
                </div>
            </div>
        </div>

        <div class="sidebar-menu">
            <a href="dashboard.php" class="menu-item">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>

            <a href="users.php" class="menu-item active">
                <i class="bi bi-people"></i>
                <span>Manajemen User</span>
            </a>

            <a href="grafik_limbah.php" class="menu-item">
                <i class="bi bi-bar-chart"></i>
                <span>Grafik Limbah</span>
            </a>
            <div class="logout-item">
                <a href="../../auth/logout.php" class="menu-item">
                    <i class="bi bi-box-arrow-right"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>
    </div>

    <!-- ================= MAIN CONTENT ================= -->
    <div class="main-content">
        <!-- Header -->
        <div class="content-header">
            <div>
                <div class="page-title">Manajemen User</div>
                <div class="page-subtitle">Kelola semua pengguna sistem</div>
            </div>
            <div class="action-buttons">
                <button type="button" class="btn-custom btn-info" onclick="window.location.reload()">
                    <i class="bi bi-arrow-clockwise"></i> Refresh
                </button>
                <button type="button" class="btn-custom btn-success" data-bs-toggle="modal"
                    data-bs-target="#createModal">
                    <i class="bi bi-person-plus"></i> Tambah User
                </button>
            </div>
        </div>

        <!-- Success/Error Messages -->
        <?php if($success_msg): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-2"></i><?php echo $success_msg; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>

        <?php if($error_msg): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle me-2"></i><?php echo $error_msg; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>

        <!-- Stats Overview -->
        <div class="stats-grid">
            <div class="stat-card admin">
                <div class="stat-value"><?php echo $role_counts['admin'] ?? 0; ?></div>
                <div class="stat-label">Administrator</div>
                <small style="font-size: 12px; color: #6b7280;">Pengguna dengan akses penuh</small>
            </div>

            <div class="stat-card ga">
                <div class="stat-value"><?php echo $role_counts['ga'] ?? 0; ?></div>
                <div class="stat-label">General Affairs</div>
                <small style="font-size: 12px; color: #6b7280;">Pengelola limbah & produksi</small>
            </div>

            <div class="stat-card vendor">
                <div class="stat-value"><?php echo $role_counts['vendor'] ?? 0; ?></div>
                <div class="stat-label">Vendor</div>
                <small style="font-size: 12px; color: #6b7280;">Pemasok limbah</small>
            </div>

            <div class="stat-card ao">
                <div class="stat-value"><?php echo $role_counts['ao'] ?? 0; ?></div>
                <div class="stat-label">Admin Office</div>
                <small style="font-size: 12px; color: #6b7280;">Pengelola administrasi</small>
            </div>
        </div>

        <!-- Users Table -->
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Vendor Type</th>
                        <th>Tanggal Dibuat</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($users_result && $users_result->num_rows > 0): ?>
                    <?php 
                        $counter = 1;
                        while($row = $users_result->fetch_assoc()): 
                            $is_current_user = ($row['id'] == $user['id']);
                        ?>
                    <tr class="<?php echo $is_current_user ? 'current-user-row' : ''; ?>">
                        <td><?php echo $counter++; ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars($row['username']); ?></strong>
                            <?php if($is_current_user): ?>
                            <span
                                style="color: #3b82f6; font-size: 12px; margin-left: 5px; font-weight: 600;">(Anda)</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="role-badge role-<?php echo $row['role']; ?>">
                                <?php 
                                    $role_labels = [
                                        'admin' => 'Administrator',
                                        'ga' => 'General Affairs',
                                        'vendor' => 'Vendor',
                                        'ao' => 'Admin Office'
                                    ];
                                    echo $role_labels[$row['role']] ?? $row['role'];
                                    ?>
                            </span>
                        </td>
                        <td>
                            <?php if($row['role'] == 'vendor' && $row['vendor_type']): ?>
                            <span class="badge-secondary"><?php echo htmlspecialchars($row['vendor_type']); ?></span>
                            <?php else: ?>
                            <span style="color: #9ca3af;">-</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></td>
                        <td class="action-buttons-cell">
                            <!-- Edit Button -->
                            <button type="button" class="btn-sm btn-warning" data-bs-toggle="modal"
                                data-bs-target="#editModal<?php echo $row['id']; ?>"
                                <?php echo $is_current_user ? 'disabled' : ''; ?>
                                title="<?php echo $is_current_user ? 'Tidak dapat edit akun sendiri' : 'Edit user'; ?>">
                                <i class="bi bi-pencil"></i> Edit
                            </button>

                            <!-- Delete Button -->
                            <button type="button" class="btn-sm btn-danger" data-bs-toggle="modal"
                                data-bs-target="#deleteModal<?php echo $row['id']; ?>"
                                <?php echo $is_current_user ? 'disabled' : ''; ?>
                                title="<?php echo $is_current_user ? 'Tidak dapat hapus akun sendiri' : 'Hapus user'; ?>">
                                <i class="bi bi-trash"></i> Hapus
                            </button>
                        </td>
                    </tr>

                    <!-- Edit Modal -->
                    <div class="modal fade" id="editModal<?php echo $row['id']; ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="POST" action="">
                                    <div class="modal-header">
                                        <h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Edit User</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                                            aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <input type="hidden" name="user_id" value="<?php echo $row['id']; ?>">

                                        <div class="mb-3">
                                            <label class="form-label">Username</label>
                                            <input type="text" class="form-control" name="username"
                                                value="<?php echo htmlspecialchars($row['username']); ?>" required>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Password (Kosongkan jika tidak ingin
                                                diubah)</label>
                                            <input type="password" class="form-control" name="password"
                                                placeholder="Masukkan password baru">
                                            <small class="text-muted" style="font-size: 12px;">Biarkan kosong untuk
                                                tetap menggunakan password lama</small>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Role</label>
                                            <select name="role" class="form-select" required
                                                onchange="toggleVendorTypeEdit(this.value, <?php echo $row['id']; ?>)">
                                                <option value="admin"
                                                    <?php echo $row['role'] == 'admin' ? 'selected' : ''; ?>>
                                                    Administrator</option>
                                                <option value="ga"
                                                    <?php echo $row['role'] == 'ga' ? 'selected' : ''; ?>>General
                                                    Affairs</option>
                                                <option value="vendor"
                                                    <?php echo $row['role'] == 'vendor' ? 'selected' : ''; ?>>Vendor
                                                </option>
                                                <option value="ao"
                                                    <?php echo $row['role'] == 'ao' ? 'selected' : ''; ?>>Admin
                                                    Office</option>
                                            </select>
                                        </div>

                                        <!-- Vendor Type hanya muncul jika role = vendor -->
                                        <div class="mb-3" id="vendorTypeEdit<?php echo $row['id']; ?>"
                                            style="<?php echo $row['role'] != 'vendor' ? 'display: none;' : ''; ?>">
                                            <label class="form-label">Vendor Type</label>
                                            <select name="vendor_type" class="form-select"
                                                <?php echo $row['role'] == 'vendor' ? 'required' : ''; ?>>
                                                <option value="">Pilih Vendor Type</option>
                                                <option value="devo1"
                                                    <?php echo $row['vendor_type'] == 'devo1' ? 'selected' : ''; ?>>
                                                    devo1</option>
                                                <option value="devo2"
                                                    <?php echo $row['vendor_type'] == 'devo2' ? 'selected' : ''; ?>>
                                                    devo2</option>
                                            </select>
                                            <small class="text-muted" style="font-size: 12px;">Hanya untuk role
                                                Vendor</small>
                                        </div>
                                    </div>
                                    <div class="modal-footer" style="border-top: 2px solid #e5e7eb; padding: 20px;">
                                        <button type="button" class="btn-custom"
                                            style="background: #6b7280; color: white; border-color: #6b7280;"
                                            data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" name="update_user" class="btn-custom btn-success">Simpan
                                            Perubahan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Delete Modal -->
                    <div class="modal fade modal-danger" id="deleteModal<?php echo $row['id']; ?>" tabindex="-1"
                        aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="POST" action="" id="deleteForm<?php echo $row['id']; ?>">
                                    <div class="modal-header">
                                        <h5 class="modal-title"><i
                                                class="bi bi-exclamation-triangle me-2"></i>Konfirmasi Hapus</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                                            aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <input type="hidden" name="user_id" value="<?php echo $row['id']; ?>">

                                        <div class="text-center mb-4">
                                            <i class="bi bi-exclamation-triangle display-1 text-danger"></i>
                                        </div>

                                        <h5 class="text-center" style="color: #dc2626; font-weight: 700;">Anda yakin
                                            ingin menghapus user ini?</h5>

                                        <div
                                            style="background: #fef3c7; border: 2px solid #f59e0b; padding: 15px; margin: 20px 0;">
                                            <strong>User: <?php echo htmlspecialchars($row['username']); ?></strong><br>
                                            <strong>Role: </strong>
                                            <span class="role-badge role-<?php echo $row['role']; ?>">
                                                <?php echo $role_labels[$row['role']] ?? $row['role']; ?>
                                            </span>
                                        </div>

                                        <div
                                            style="background: #fee2e2; border: 2px solid #dc2626; padding: 15px; margin: 20px 0;">
                                            <i class="bi bi-exclamation-circle me-2"></i>
                                            <strong>PERHATIAN!</strong> Tindakan ini tidak dapat dibatalkan.
                                            Semua data yang terkait dengan user ini akan dihapus permanen.
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Ketik "HAPUS" untuk konfirmasi:</label>
                                            <input type="text" class="form-control" name="confirm_delete"
                                                placeholder="Ketik 'HAPUS'" required
                                                id="confirmDelete<?php echo $row['id']; ?>">
                                            <small class="text-muted" style="font-size: 12px;">Harap ketik dalam huruf
                                                besar: HAPUS</small>
                                        </div>
                                    </div>
                                    <div class="modal-footer" style="border-top: 2px solid #dc2626; padding: 20px;">
                                        <button type="button" class="btn-custom"
                                            style="background: #6b7280; color: white; border-color: #6b7280;"
                                            data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" name="delete_user" class="btn-custom btn-danger"
                                            onclick="return validateDelete(<?php echo $row['id']; ?>)">
                                            Ya, Hapus User
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                    <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center" style="padding: 60px 20px;">
                            <div style="color: #6b7280; font-size: 48px; margin-bottom: 20px; opacity: 0.5;">
                                <i class="bi bi-people"></i>
                            </div>
                            <h5 style="font-weight: 700; color: #374151; margin-bottom: 10px;">Tidak ada user terdaftar
                            </h5>
                            <p style="color: #9ca3af;">Klik "Tambah User" untuk membuat user pertama</p>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Quick Tips -->
        <div class="quick-tips">
            <h6><i class="bi bi-info-circle"></i> Informasi Penting:</h6>
            <ul>
                <li>Anda tidak dapat menghapus atau mengedit akun sendiri</li>
                <li>Password default semua user adalah <strong>123</strong></li>
                <li><strong>Vendor type hanya untuk role Vendor saja!</strong></li>
                <li>Role lain (Admin, GA, AO) tidak membutuhkan vendor type</li>
                <li>Setiap user dibuat dengan timestamp otomatis</li>
            </ul>
        </div>

        <!-- Footer -->
        <footer>
            <small>
                Sistem Monitoring Limbah &copy; <?php echo date('Y'); ?> -
                <span style="color: #059669; font-weight: 600;">User Management v2.0</span>
            </small>
        </footer>
    </div>

    <!-- Create User Modal -->
    <div class="modal fade" id="createModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="" id="createForm">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-person-plus me-2"></i>Tambah User Baru</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                            aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" name="username" required
                                placeholder="Masukkan username">
                            <small class="text-muted" style="font-size: 12px;">Username harus unik dan tidak boleh
                                mengandung spasi</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" class="form-control" name="password" required
                                placeholder="Masukkan password">
                            <small class="text-muted" style="font-size: 12px;">Password default adalah
                                <strong>123</strong></small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Role</label>
                            <select name="role" class="form-select" required
                                onchange="toggleVendorTypeCreate(this.value)">
                                <option value="">Pilih Role</option>
                                <option value="admin">Administrator</option>
                                <option value="ga">General Affairs</option>
                                <option value="vendor">Vendor</option>
                                <option value="ao">Admin Office</option>
                            </select>
                        </div>

                        <!-- Vendor Type hanya muncul jika role = vendor -->
                        <div class="mb-3" id="vendorTypeCreate" style="display: none;">
                            <label class="form-label">Vendor Type <span style="color: #dc2626;">*</span></label>
                            <select name="vendor_type" class="form-select">
                                <option value="">Pilih Vendor Type</option>
                                <option value="devo1">devo1</option>
                                <option value="devo2">devo2</option>
                            </select>
                            <small class="text-muted" style="font-size: 12px;"><span
                                    style="color: #dc2626;">*</span>Wajib untuk role Vendor</small>
                        </div>
                    </div>
                    <div class="modal-footer" style="border-top: 2px solid #e5e7eb; padding: 20px;">
                        <button type="button" class="btn-custom"
                            style="background: #6b7280; color: white; border-color: #6b7280;"
                            data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="create_user" class="btn-custom btn-success"
                            onclick="return validateCreate()">Buat User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Toggle vendor type field for create modal
    function toggleVendorTypeCreate(role) {
        const vendorTypeField = document.getElementById('vendorTypeCreate');
        const vendorTypeSelect = vendorTypeField.querySelector('select[name="vendor_type"]');

        if (role === 'vendor') {
            vendorTypeField.style.display = 'block';
            vendorTypeSelect.required = true;
        } else {
            vendorTypeField.style.display = 'none';
            vendorTypeSelect.required = false;
            vendorTypeSelect.value = ''; // Reset value
        }
    }

    // Toggle vendor type field for edit modal
    function toggleVendorTypeEdit(role, userId) {
        const vendorTypeField = document.getElementById('vendorTypeEdit' + userId);
        const vendorTypeSelect = vendorTypeField ? vendorTypeField.querySelector('select[name="vendor_type"]') : null;

        if (vendorTypeField && vendorTypeSelect) {
            if (role === 'vendor') {
                vendorTypeField.style.display = 'block';
                vendorTypeSelect.required = true;
            } else {
                vendorTypeField.style.display = 'none';
                vendorTypeSelect.required = false;
                vendorTypeSelect.value = ''; // Reset value jika role bukan vendor
            }
        }
    }

    // Validasi form delete
    function validateDelete(userId) {
        const confirmInput = document.getElementById('confirmDelete' + userId);

        if (!confirmInput) return true;

        if (confirmInput.value.toUpperCase() !== 'HAPUS') {
            alert('Harap ketik "HAPUS" (dalam huruf besar) untuk mengkonfirmasi penghapusan!');
            confirmInput.focus();
            confirmInput.select();
            return false;
        }

        return true;
    }

    // Validasi form create
    function validateCreate() {
        const roleSelect = document.querySelector('#createForm select[name="role"]');
        const vendorTypeSelect = document.querySelector('#createForm select[name="vendor_type"]');

        if (roleSelect.value === 'vendor' && (!vendorTypeSelect.value || vendorTypeSelect.value === '')) {
            alert('Vendor Type wajib dipilih untuk role Vendor!');
            vendorTypeSelect.focus();
            return false;
        }

        return true;
    }

    // Auto hide alerts after 5 seconds
    document.addEventListener('DOMContentLoaded', function() {
        // Auto hide alerts
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);

        // Clear create modal fields when closed
        const createModal = document.getElementById('createModal');
        if (createModal) {
            createModal.addEventListener('hidden.bs.modal', function() {
                this.querySelector('form').reset();
                toggleVendorTypeCreate('');
            });
        }

        // Clear delete confirmation when modal is closed
        const deleteModals = document.querySelectorAll('.modal-danger');
        deleteModals.forEach(modal => {
            modal.addEventListener('hidden.bs.modal', function() {
                const confirmInput = this.querySelector('input[name="confirm_delete"]');
                if (confirmInput) {
                    confirmInput.value = '';
                }
            });
        });

        // Button hover effects
        const buttons = document.querySelectorAll('.btn-custom, .btn-sm, .menu-item');
        buttons.forEach(btn => {
            btn.addEventListener('mousedown', function() {
                this.style.transform = 'translateY(2px)';
            });

            btn.addEventListener('mouseup', function() {
                this.style.transform = 'translateY(0)';
            });

            btn.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });
    });
    </script>
</body>

</html>