<?php
session_start();
require_once('../config/config.php');

// Debug: Tampilkan pesan jika config.php tidak ditemukan
if (!file_exists('../config/config.php')) {
    die("Error: File config.php tidak ditemukan!");
}

// Redirect jika sudah login sebagai admin
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: dashboard.php');
    exit();
}

// Inisialisasi variabel error
$error = '';

// Proses login jika form disubmit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // Validasi input
    if (empty($username) || empty($password)) {
        $error = "Username dan password harus diisi";
    } else {
        // Query ke database untuk mencari admin
        $sql = "SELECT * FROM admin WHERE username = ? OR email = ?";
        $stmt = mysqli_prepare($conn, $sql);
        
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "ss", $username, $username);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            if ($admin = mysqli_fetch_assoc($result)) {
                // Verifikasi password
                if (password_verify($password, $admin['password'])) {
                    // Set session variables
                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['admin_id'] = $admin['id'];
                    $_SESSION['admin_username'] = $admin['username'];
                    $_SESSION['admin_name'] = $admin['nama'];
                    $_SESSION['admin_email'] = $admin['email'];
                    $_SESSION['is_admin'] = $admin['is_admin'];
                    
                    // Redirect ke dashboard
                    header('Location: dashboard.php');
                    exit();
                } else {
                    $error = "Username atau password salah!";
                }
            } else {
                $error = "Username atau password salah!";
            }
            mysqli_stmt_close($stmt);
        } else {
            $error = "Terjadi kesalahan sistem. Silakan coba lagi.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1, user-scalable=no">
    <title>Admin Login - Es Teh Legenda</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #2E8B57;
            --primary-dark: #1A5D1A;
            --primary-light: #7FB685;
            --accent-color: #FF9F1C;
            --accent-dark: #E67E00;
            --secondary-color: #6A5ACD;
            --secondary-light: #9370DB;
            --text-color: #2C3E50;
            --text-light: #7F8C8D;
            --background-light: #F8F9FA;
            --background-gradient: linear-gradient(135deg, rgba(46, 139, 87, 0.85) 0%, rgba(106, 90, 205, 0.85) 100%);
            --white: #FFFFFF;
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            color: var(--text-color);
            line-height: 1.6;
            overflow-x: hidden;
            background: var(--background-gradient);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            touch-action: manipulation;
        }

        h1, h2, h3, h4, h5 {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            line-height: 1.3;
        }

        .login-container {
            width: 100%;
            max-width: 400px;
            background: var(--white);
            border-radius: 20px;
            box-shadow: var(--shadow);
            overflow: hidden;
            animation: fadeInUp 0.6s ease;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .login-header {
            background: var(--background-gradient);
            padding: 40px 30px 30px;
            text-align: center;
            color: var(--white);
            position: relative;
            overflow: hidden;
        }

        .login-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1), transparent);
            animation: shimmer 2s infinite;
        }

        @keyframes shimmer {
            0% { left: -100%; }
            100% { left: 100%; }
        }

        .logo {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            gap: 10px;
        }

        .logo-img {
            width: 50px;
            height: 50px;
            background: var(--accent-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-size: 24px;
            box-shadow: 0 4px 10px rgba(255, 159, 28, 0.4);
        }

        .logo-text {
            font-size: 20px;
            font-weight: 700;
            color: var(--white);
            display: flex;
            gap: 4px;
            user-select: none;
        }

        .logo-text span {
            display: inline-block;
            animation-duration: 3s;
            animation-iteration-count: infinite;
            animation-direction: alternate;
            transition: color 0.3s ease;
        }

        .logo-text .es {
            color: #FF9F1C;
            animation-name: colorPulseOrange;
        }

        .logo-text .teh {
            color: #2E8B57;
            animation-name: colorPulseGreen;
        }

        .logo-text .legenda {
            color: #2E8B57;
            animation-name: colorPulseGreen;
        }

        @keyframes colorPulseOrange {
            0% { color: #FF9F1C; }
            50% { color: #FFB84D; }
            100% { color: #FF9F1C; }
        }

        @keyframes colorPulseGreen {
            0% { color: #2E8B57; }
            50% { color: #4CAF50; }
            100% { color: #2E8B57; }
        }

        .login-header h1 {
            font-size: 1.8rem;
            margin-bottom: 10px;
            text-shadow: 0 2px 8px rgba(0,0,0,0.3);
            position: relative;
            z-index: 1;
        }

        .login-header p {
            font-size: 1rem;
            opacity: 0.9;
            text-shadow: 0 1px 5px rgba(0,0,0,0.4);
            position: relative;
            z-index: 1;
        }

        .login-body {
            padding: 30px;
        }

        .error-message {
            background: #FF6B6B;
            color: var(--white);
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            animation: shake 0.5s ease;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-weight: 500;
            margin-bottom: 8px;
            color: var(--text-color);
        }

        .form-group input {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid var(--primary-light);
            border-radius: 12px;
            background: var(--white);
            color: var(--text-color);
            font-size: 16px; /* Prevent zoom on iOS */
            transition: var(--transition);
            font-family: 'Poppins', sans-serif;
        }

        .form-group input::placeholder {
            color: var(--text-light);
        }

        .form-group input:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 10px rgba(255, 159, 28, 0.3);
        }

        .password-wrapper {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: var(--text-light);
            font-size: 16px;
            z-index: 1;
        }

        .btn-login {
            width: 100%;
            padding: 14px;
            background: var(--accent-color);
            color: var(--white);
            border: none;
            border-radius: 12px;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 44px; /* Touch-friendly */
            font-family: 'Poppins', sans-serif;
        }

        .btn-login:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(255, 159, 28, 0.4);
        }

        .demo-credentials {
            background: var(--primary-light);
            color: var(--text-color);
            padding: 15px;
            border-radius: 10px;
            margin-top: 20px;
            font-size: 14px;
        }

        .demo-credentials h3 {
            font-size: 16px;
            margin-bottom: 8px;
            color: var(--primary-dark);
        }

        .demo-credentials p {
            margin-bottom: 5px;
        }

        .demo-credentials code {
            background: var(--white);
            padding: 2px 6px;
            border-radius: 4px;
            font-family: monospace;
        }

        /* Mobile Optimizations */
        @media (max-width: 768px) {
            body {
                padding: 10px;
                background-attachment: scroll; /* Avoid parallax issues */
            }

            .login-container {
                max-width: 100%;
                border-radius: 15px;
            }

            .login-header {
                padding: 30px 20px 25px;
            }

            .logo-img {
                width: 40px;
                height: 40px;
                font-size: 20px;
            }

            .logo-text {
                font-size: 18px;
                gap: 3px;
            }

            .login-header h1 {
                font-size: 1.5rem;
            }

            .login-header p {
                font-size: 0.9rem;
            }

            .login-body {
                padding: 20px;
            }

            .form-group input {
                padding: 16px; /* Larger touch target */
            }

            .btn-login {
                padding: 16px;
                font-size: 16px;
            }

            /* Prevent double-tap zoom */
            let lastTouchEnd = 0;
            document.addEventListener('touchend', function (event) {
                const now = (new Date()).getTime();
                if (now - lastTouchEnd <= 300) {
                    event.preventDefault();
                }
                lastTouchEnd = now;
            }, false);
        }

        @media (max-width: 480px) {
            .login-header {
                padding: 25px 15px 20px;
            }

            .login-body {
                padding: 15px;
            }

            .error-message {
                padding: 10px 12px;
                font-size: 13px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <div class="logo">
                <div class="logo-img">
                    <i class="fas fa-mug-hot"></i>
                </div>
                <div class="logo-text">
                    <span class="es">Es</span>
                    <span class="teh">Teh</span>
                    <span class="legenda">Legenda</span>
                </div>
            </div>
            <h1>Admin Es Teh Legenda</h1>
            <p>Masuk ke Panel Admin</p>
        </div>

        <div class="login-body">
            <?php if (!empty($error)): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="space-y-4">
                <div class="form-group">
                    <label for="username">Username atau Email</label>
                    <input type="text" id="username" name="username" required autocomplete="username" 
                           placeholder="Masukkan username atau email"
                           value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username'], ENT_QUOTES, 'UTF-8') : '' ?>">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="password-wrapper">
                        <input type="password" id="password" name="password" required autocomplete="current-password"
                               placeholder="Masukkan password Anda">
                        <i class="fas fa-eye toggle-password" onclick="togglePassword()"></i>
                    </div>
                </div>
                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i>
                    Masuk
                </button>
            </form>
            
            <?php
            // Tampilkan info akun demo hanya jika ada data di database
            $check_admin = mysqli_query($conn, "SELECT COUNT(*) as total FROM admin");
            if ($check_admin) {
                $admin_count = mysqli_fetch_assoc($check_admin)['total'];
                if ($admin_count == 0) {
                    echo '
                    <div class="demo-credentials">
                        <h3>Info Setup:</h3>
                        <p>Belum ada admin. Silakan buat akun admin pertama:</p>
                        <p><strong>INSERT INTO admin (nama, username, email, password, is_admin) VALUES (\'Administrator\', \'admin\', \'admin@example.com\', \'' . password_hash('admin123', PASSWORD_DEFAULT) . '\', 1)</strong></p>
                    </div>';
                }
            }
            ?>
        </div>
    </div>

    <script>
        // Fungsi untuk toggle show/hide password
        function togglePassword() {
            const passwordField = document.getElementById('password');
            const icon = document.querySelector('.toggle-password');
            
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordField.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // Auto focus pada username field
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('username').focus();
        });

        // Smooth scrolling dan touch improvements untuk mobile
        document.documentElement.style.scrollBehavior = 'smooth';
    </script>
</body>
</html>