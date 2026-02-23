<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// SESSION (PASTI ADA)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';

// JIKA SUDAH LOGIN → BALIK KE HOME
if (isset($_SESSION['user'])) {
    header("Location: " . BASE_URL . "/index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare(
        "SELECT * FROM users WHERE username = ? AND password = ?"
    );
    $stmt->execute([$username, $password]);
    $user = $stmt->fetch();

    if ($user) {
        // SIMPAN SESSION
        $_SESSION['user'] = $user;

        // 🔥 REDIRECT SESUAI ROLE (INI YANG FIX)
        switch ($user['role']) {

            case 'admin':
                header("Location: " . BASE_URL . "/modules/admin/dashboard.php");
                exit;

            case 'vendor':
                header("Location: " . BASE_URL . "/modules/vendor/dashboard.php");
                exit;

            case 'ga':
                header("Location: " . BASE_URL . "/modules/ga/dashboard.php");
                exit;

            default:
                die('Role tidak dikenali');
        }

    } else {
        $error = "Username atau password salah";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Efficient Waste Control</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=Open+Sans:wght@300;400;600&display=swap" rel="stylesheet">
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
            background-color: #f8f9fa;
            color: #333;
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9f5eb 100%);
        }

        /* ================== LOGIN CONTAINER ================== */
        .login-container {
            width: 100%;
            max-width: 420px;
            background: white;
            border: 2px solid #e0e0e0;
            padding: 50px 40px;
            position: relative;
        }

        /* ================== LOGO SECTION ================== */
        .logo-section {
            text-align: center;
            margin-bottom: 40px;
        }

        .logo-title {
            font-size: 26px;
            font-weight: 900;
            color: #198754;
            font-family: 'Playfair Display', serif;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }

        .logo-subtitle {
            font-size: 13px;
            color: #666;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        /* ================== FORM HEADER ================== */
        .form-header {
            text-align: center;
            margin-bottom: 35px;
        }

        .form-title {
            font-size: 22px;
            font-weight: 700;
            color: #333;
            margin-bottom: 10px;
        }

        .form-description {
            font-size: 14px;
            color: #666;
        }

        /* ================== ERROR MESSAGE ================== */
        .error-message {
            background-color: rgba(220, 53, 69, 0.1);
            border: 1px solid #dc3545;
            color: #dc3545;
            padding: 12px 16px;
            margin-bottom: 20px;
            font-size: 14px;
            text-align: center;
            font-weight: 600;
        }

        /* ================== FORM STYLES ================== */
        .login-form {
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 24px;
        }

        .form-label {
            display: block;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-input {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e0e0e0;
            font-size: 15px;
            font-family: 'Open Sans', sans-serif;
            background-color: white;
            color: #333;
            transition: border-color 0.2s ease;
        }

        .form-input:focus {
            outline: none;
            border-color: #198754;
        }

        .form-input::placeholder {
            color: #999;
        }

        /* ================== BUTTON CONTAINER ================== */
        .button-container {
            display: flex;
            gap: 15px;
            margin-top: 10px;
        }

        /* ================== BUTTON STYLES - SEMUA HIJAU ================== */
        .login-button {
            flex: 2;
            background-color: #198754;
            color: white;
            border: 2px solid #198754;
            padding: 15px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: 'Open Sans', sans-serif;
            position: relative;
            overflow: hidden;
        }

        .login-button:hover {
            background-color: #157347;
            border-color: #157347;
        }

        .login-button:active {
            background-color: #ffb400;
            border-color: #ffb400;
            color: #000;
            transform: translateY(1px);
        }

        .back-button {
            flex: 1;
            background-color: #198754;
            color: white;
            border: 2px solid #198754;
            padding: 15px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: 'Open Sans', sans-serif;
            text-decoration: none;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .back-button:hover {
            background-color: #157347;
            border-color: #157347;
        }

        .back-button:active {
            background-color: #ffb400;
            border-color: #ffb400;
            color: #000;
            transform: translateY(1px);
        }

        /* ================== FOOTER NOTE ================== */
        .footer-note {
            text-align: center;
            padding-top: 25px;
            border-top: 1px solid #e0e0e0;
        }

        .copyright {
            font-size: 12px;
            color: #999;
            margin-bottom: 8px;
        }

        .security {
            font-size: 12px;
            color: #666;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        /* ================== RESPONSIVE ================== */
        @media (max-width: 480px) {
            .login-container {
                padding: 40px 25px;
                margin: 0 15px;
            }
            
            .logo-title {
                font-size: 22px;
            }
            
            .form-title {
                font-size: 20px;
            }
            
            .form-input {
                padding: 12px 14px;
            }
            
            .login-button,
            .back-button {
                padding: 13px;
                font-size: 15px;
            }
            
            .button-container {
                flex-direction: column;
            }
        }

        @media (max-width: 360px) {
            .login-container {
                padding: 30px 20px;
            }
            
            .logo-title {
                font-size: 20px;
            }
            
            .logo-subtitle {
                font-size: 12px;
            }
            
            .form-title {
                font-size: 18px;
            }
            
            .login-button,
            .back-button {
                padding: 12px;
                font-size: 14px;
            }
        }
    </style>
</head>
<body>

<div class="login-container">
    <!-- LOGO SECTION -->
    <div class="logo-section">
        <div class="logo-title">EFFICIENT WASTE CONTROL</div>
        <div class="logo-subtitle">Login System</div>
    </div>
    
    <!-- FORM HEADER -->
    <div class="form-header">
        <h2 class="form-title">Login</h2>
        <p class="form-description">Masukkan kredensial Anda</p>
    </div>

    <!-- ERROR MESSAGE -->
    <?php if ($error): ?>
        <div class="error-message">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <!-- LOGIN FORM -->
    <form method="post" class="login-form" id="loginForm">
        <div class="form-group">
            <label class="form-label" for="username">Username</label>
            <input type="text" 
                   name="username" 
                   id="username" 
                   class="form-input" 
                   placeholder="Username" 
                   required
                   autocomplete="username"
                   autofocus>
        </div>

        <div class="form-group">
            <label class="form-label" for="password">Password</label>
            <input type="password" 
                   name="password" 
                   id="password" 
                   class="form-input" 
                   placeholder="Password" 
                   required
                   autocomplete="current-password">
        </div>

        <div class="button-container">
            <a href="<?= BASE_URL ?>/index.php" class="back-button">
                Kembali
            </a>
            <button type="submit" class="login-button" id="loginButton">
                MASUK
            </button>
        </div>
    </form>

    <!-- FOOTER NOTE -->
    <div class="footer-note">
        <p class="copyright">&copy; <?= date('Y') ?> MTKI Logistics</p>
        <div class="security">
            <span>🔒</span>
            <span>Data terlindungi</span>
        </div>
    </div>
</div>

<script>
    // Simple form interaction
    document.addEventListener('DOMContentLoaded', function() {
        const loginForm = document.getElementById('loginForm');
        const loginButton = document.getElementById('loginButton');
        const backButton = document.querySelector('.back-button');
        const inputs = document.querySelectorAll('.form-input');
        
        // Auto focus on username
        const usernameField = document.getElementById('username');
        if (usernameField) {
            usernameField.focus();
        }
        
        // Login button click effect
        if (loginButton) {
            loginButton.addEventListener('mousedown', function() {
                this.style.transform = 'translateY(1px)';
                this.style.backgroundColor = '#0d492f';
            });
            
            loginButton.addEventListener('mouseup', function() {
                this.style.transform = 'translateY(0)';
                this.style.backgroundColor = '#198754';
            });
            
            loginButton.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
                this.style.backgroundColor = '#198754';
            });
        }
        
        // Back button click effect
        if (backButton) {
            backButton.addEventListener('mousedown', function() {
                this.style.transform = 'translateY(1px)';
                this.style.backgroundColor = '#0d492f';
            });
            
            backButton.addEventListener('mouseup', function() {
                this.style.transform = 'translateY(0)';
                this.style.backgroundColor = '#198754';
            });
            
            backButton.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
                this.style.backgroundColor = '#198754';
            });
        }
        
        // Input focus effects
        inputs.forEach(input => {
            input.addEventListener('focus', function() {
                this.style.borderColor = '#198754';
            });
            
            input.addEventListener('blur', function() {
                this.style.borderColor = '#e0e0e0';
            });
        });
    });
</script>

</body>
</html>