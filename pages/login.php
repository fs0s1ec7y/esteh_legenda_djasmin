<?php
session_start();
include('../config/config.php');

// Cek status login
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $_SESSION['user_name'] ?? '';

// Hitung jumlah item di keranjang dari session
$cartCount = isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'qty')) : 0;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $query = "SELECT * FROM users WHERE email='$email'";
    $result = mysqli_query($conn, $query);
    $user = mysqli_fetch_assoc($result);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['success'] = "Login berhasil!";
        header('Location: ../index.php');
        exit();
    } else {
        $error = "Email atau password salah!";
    }
}

$error_msg = isset($error) ? $error : '';
$success_msg = isset($_SESSION['success']) ? $_SESSION['success'] : '';
unset($_SESSION['error']);
unset($_SESSION['success']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" />
    <title>Login - Es Teh Legenda Djasmin</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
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
            flex-direction: column;
            align-items: center;
            padding: 0 0 40px;
        }
        
        .container {
            width: 90%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }
        
        /* Header & Navigation - DIPERKECIL */
        header {
            background: rgba(46, 139, 87, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: var(--shadow);
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            z-index: 1000;
            transition: var(--transition);
            padding: 8px 0;
        }
        
        header.scrolled {
            padding: 5px 0;
            background: rgba(46, 139, 87, 0.98);
        }
        
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            transition: var(--transition);
            position: relative;
        }
        
        /* MODIFIKASI: Logo tidak bisa diklik dengan teks Djasmin */
        .logo {
            display: flex;
            align-items: center;
            text-decoration: none;
            margin-right: 20px;
            cursor: default !important;
            pointer-events: none;
        }
        
        .logo-img {
            width: 40px;
            height: 40px;
            background: var(--accent-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 8px;
            color: var(--white);
            font-size: 20px;
            box-shadow: 0 4px 10px rgba(255, 159, 28, 0.4);
        }
        
        .logo-text {
            font-size: 20px;
            font-weight: 700;
            color: var(--white);
            display: flex;
            gap: 4px;
            user-select: none;
            cursor: default !important;
        }
        
        /* MODIFIKASI: Warna teks logo sesuai permintaan - ES TEH LEGENDA ORANGE, DJASMIN HIJAU HIDUP MATI */
        .logo-text span {
            display: inline-block;
            animation-duration: 3s;
            animation-iteration-count: infinite;
            animation-direction: alternate;
            transition: color 0.3s ease;
            cursor: default !important;
        }
        
        .logo-text .es {
            color: #FF9F1C; /* Orange */
            animation: none; /* Tidak ada animasi */
        }
        
        .logo-text .teh {
            color: #FF9F1C; /* Orange */
            animation: none; /* Tidak ada animasi */
        }
        
        .logo-text .legenda {
            color: #FF9F1C; /* Orange */
            animation: none; /* Tidak ada animasi */
        }
        
        .logo-text .djasmin {
            color: #90EE90; /* Hijau muda untuk Djasmin - hidup mati */
            animation-name: blinkEffect;
            animation-duration: 2s;
            animation-iteration-count: infinite;
            animation-timing-function: ease-in-out;
        }
        
        @keyframes blinkEffect {
            0% { 
                color: #90EE90; 
                text-shadow: 0 0 5px #90EE90;
            }
            50% { 
                color: #32CD32; 
                text-shadow: 0 0 10px #32CD32, 0 0 20px #32CD32;
            }
            100% { 
                color: #90EE90; 
                text-shadow: 0 0 5px #90EE90;
            }
        }
        
        .logo-text span:hover {
            filter: brightness(1.2);
            cursor: default;
        }
        
        .nav-links {
            display: flex;
            list-style: none;
        }
        
        .nav-links li {
            margin-left: 20px;
        }
        
        .nav-links a {
            text-decoration: none;
            color: var(--white);
            font-weight: 500;
            transition: var(--transition);
            position: relative;
            font-size: 0.9rem;
        }
        
        .nav-links a:after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 0;
            height: 2px;
            background-color: var(--accent-color);
            transition: var(--transition);
        }
        
        .nav-links a:hover,
        .nav-links a.active {
            color: var(--accent-color);
        }
        
        .nav-links a:hover:after,
        .nav-links a.active:after {
            width: 100%;
        }
        
        .header-actions {
            display: flex;
            align-items: center;
        }
        
        .cart-icon {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: var(--accent-color);
            color: var(--white);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-left: 15px;
            cursor: pointer;
            transition: var(--transition);
            position: relative;
            box-shadow: 0 4px 10px rgba(255, 159, 28, 0.4);
        }
        
        .cart-icon:hover {
            background: var(--accent-dark);
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(255, 159, 28, 0.5);
        }
        
        .cart-count {
            position: absolute;
            top: -4px;
            right: -4px;
            background: var(--secondary-color);
            color: var(--white);
            font-size: 10px;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }
        
        .btn-login-header,
        .btn-profile-header {
            margin-left: 15px;
            padding: 6px 14px;
            background: var(--primary-color);
            color: var(--white);
            border-radius: 50px;
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
            cursor: pointer;
            border: none;
            transition: var(--transition);
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
        }
        
        .btn-login-header:hover,
        .btn-profile-header:hover {
            background: var(--primary-dark);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(46, 139, 87, 0.5);
        }
        
        /* Hamburger Menu Styles - DIUPDATE SESUAI menu.php */
        .hamburger {
            display: none;
            flex-direction: column;
            justify-content: space-around;
            width: 28px;
            height: 22px;
            background: transparent;
            border: none;
            cursor: pointer;
            padding: 0;
            z-index: 1100;
        }

        .hamburger:focus {
            outline: none;
        }

        .hamburger div {
            width: 28px;
            height: 3px;
            background: var(--white);
            border-radius: 2px;
            transition: all 0.3s linear;
            position: relative;
            transform-origin: 1px;
        }

        .hamburger.open div:nth-child(1) {
            transform: rotate(45deg);
        }

        .hamburger.open div:nth-child(2) {
            opacity: 0;
        }

        .hamburger.open div:nth-child(3) {
            transform: rotate(-45deg);
        }
        
        /* NEW LOGIN CONTAINER STYLES - DIPERKECIL */
        .login-container {
            width: 100%;
            max-width: 380px;
            background: var(--white);
            border-radius: 16px;
            box-shadow: var(--shadow);
            overflow: hidden;
            animation: fadeInUp 0.6s ease;
            margin-top: 80px;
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
            padding: 30px 25px 20px;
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

        .login-header h1 {
            font-size: 1.5rem;
            margin-bottom: 8px;
            text-shadow: 0 2px 8px rgba(0,0,0,0.3);
            position: relative;
            z-index: 1;
            font-family: 'Playfair Display', serif;
        }

        .login-header p {
            font-size: 0.9rem;
            opacity: 0.9;
            text-shadow: 0 1px 5px rgba(0,0,0,0.4);
            position: relative;
            z-index: 1;
        }

        .login-body {
            padding: 25px;
        }

        .error-message {
            background: #FF6B6B;
            color: var(--white);
            padding: 10px 14px;
            border-radius: 8px;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            animation: shake 0.5s ease;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        .success-message {
            background: #d1e7dd;
            color: #0f5132;
            border: 1px solid #badbcc;
            padding: 10px 14px;
            border-radius: 8px;
            margin-bottom: 15px;
            text-align: center;
            font-weight: 600;
            font-size: 13px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            font-weight: 500;
            margin-bottom: 6px;
            color: var(--text-color);
            font-size: 0.9rem;
        }

        .form-group input {
            width: 100%;
            padding: 12px 14px;
            border: 2px solid var(--primary-light);
            border-radius: 10px;
            background: var(--white);
            color: var(--text-color);
            font-size: 14px;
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
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: var(--text-light);
            font-size: 14px;
            z-index: 1;
        }

        .btn-login {
            width: 100%;
            padding: 12px;
            background: var(--accent-color);
            color: var(--white);
            border: none;
            border-radius: 10px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 44px;
            font-family: 'Poppins', sans-serif;
        }

        .btn-login:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(255, 159, 28, 0.4);
        }

        .register-link {
            text-align: center;
            margin-top: 18px;
        }

        .register-link p {
            font-size: 13px;
            color: var(--text-light);
        }

        .register-link a {
            color: var(--accent-color);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition);
        }

        .register-link a:hover {
            color: var(--accent-dark);
            text-decoration: underline;
        }

        .back-button {
            margin-bottom: 18px;
        }

        .back-button a {
            color: var(--primary-color);
            font-weight: 600;
            text-decoration: none;
            transition: color 0.3s ease;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .back-button a:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }

        /* Mobile Responsive - DIUPDATE SESUAI menu.php */
        @media (max-width: 768px) {
            .navbar {
                flex-direction: row;
                padding: 15px 0;
                align-items: center;
            }
            
            .nav-links {
                position: fixed;
                top: 70px;
                right: 0;
                background: rgba(46, 139, 87, 0.98);
                backdrop-filter: blur(20px);
                height: calc(100vh - 70px);
                width: 280px;
                flex-direction: column;
                align-items: flex-start;
                padding: 30px 25px;
                gap: 0;
                transform: translateX(100%);
                transition: transform 0.3s ease-in-out;
                box-shadow: -5px 0 25px rgba(0,0,0,0.3);
                border-radius: 20px 0 0 20px;
                z-index: 1050;
                border-left: 3px solid var(--accent-color);
            }
            
            .nav-links.open {
                transform: translateX(0);
                animation: slideInFromRight 0.3s ease-out;
            }
            
            @keyframes slideInFromRight {
                from {
                    transform: translateX(100%);
                    opacity: 0;
                }
                to {
                    transform: translateX(0);
                    opacity: 1;
                }
            }
            
            .nav-links li {
                margin: 0;
                width: 100%;
                border-bottom: 1px solid rgba(255,255,255,0.1);
            }
            
            .nav-links li:last-child {
                border-bottom: none;
                margin-top: 20px;
                padding-top: 20px;
                border-top: 1px solid rgba(255,255,255,0.1);
            }
            
            .nav-links a {
                width: 100%;
                padding: 16px 20px;
                font-size: 1.1rem;
                display: block;
                border-radius: 10px;
                transition: all 0.3s ease;
                position: relative;
                overflow: hidden;
            }
            
            .nav-links a:before {
                content: '';
                position: absolute;
                left: 0;
                top: 0;
                height: 100%;
                width: 0;
                background: var(--accent-color);
                transition: width 0.3s ease;
                z-index: -1;
            }
            
            .nav-links a:hover,
            .nav-links a.active {
                color: var(--white);
                transform: translateX(10px);
            }
            
            .nav-links a:hover:before,
            .nav-links a.active:before {
                width: 5px;
            }
            
            .nav-links a:hover:after,
            .nav-links a.active:after {
                display: none;
            }
            
            .header-actions {
                margin-left: 10px;
            }
            
            .hamburger {
                display: flex;
            }
            
            .logo-text {
                font-size: 18px;
                flex-wrap: wrap;
                gap: 2px;
            }
            
            .logo-text span {
                font-size: 16px;
            }
            
            .logo-img {
                width: 36px;
                height: 36px;
                font-size: 18px;
            }
            
            .login-container {
                margin-top: 70px;
                border-radius: 14px;
                max-width: 90vw;
            }
            
            .login-header {
                padding: 25px 20px 18px;
            }
            
            .login-header h1 {
                font-size: 1.3rem;
            }
            
            .login-header p {
                font-size: 0.85rem;
            }
            
            .login-body {
                padding: 20px;
            }
            
            .form-group input {
                padding: 14px;
            }
            
            .btn-login {
                padding: 14px;
                font-size: 14px;
            }
        }
        
        @media (max-width: 576px) {
            body {
                padding: 0 10px 20px;
            }
            
            header {
                padding: 6px 10px;
            }
            
            .nav-links li {
                margin-left: 0;
            }
            
            .nav-links a {
                font-size: 0.9rem;
            }
            
            .cart-icon {
                width: 36px;
                height: 36px;
                margin-left: 10px;
            }
            
            .cart-count {
                font-size: 9px;
                width: 16px;
                height: 16px;
                top: -3px;
                right: -3px;
            }
            
            .btn-login-header,
            .btn-profile-header {
                padding: 5px 12px;
                font-size: 0.8rem;
                margin-left: 10px;
            }
            
            .logo-text {
                font-size: 16px;
                gap: 2px;
            }
            
            .logo-text span {
                font-size: 14px;
            }
            
            .logo-img {
                width: 32px;
                height: 32px;
                font-size: 16px;
                margin-right: 6px;
            }
            
            .login-container {
                margin-top: 60px;
                border-radius: 12px;
            }
            
            .login-header {
                padding: 20px 15px 15px;
            }
            
            .login-body {
                padding: 15px;
            }
            
            .error-message {
                padding: 8px 12px;
                font-size: 12px;
            }
            
            .back-button a,
            .register-link {
                font-size: 0.85rem;
            }
            
            .nav-links {
                width: 260px;
                padding: 25px 20px;
            }
            
            .nav-links a {
                font-size: 1rem;
                padding: 14px 16px;
            }
        }

        /* Additional styles for enhanced UX */
        .form-input-mobile {
            min-height: 44px;
        }
        .touch-feedback:active {
            transform: scale(0.98);
        }
        .loading {
            display: inline-block;
            width: 18px;
            height: 18px;
            border: 2px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: var(--white);
            animation: spin 1s ease-in-out infinite;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        .error {
            border-color: #ff7675 !important;
            background-color: #fff5f5 !important;
        }
        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }
    </style>
</head>
<body>
    <!-- Header & Navigation - DIUPDATE SESUAI menu.php -->
    <header id="header">
        <div class="container">
            <nav class="navbar" role="navigation" aria-label="Primary Navigation">
                <!-- MODIFIKASI: Logo dan teks tidak bisa diklik dengan teks Djasmin -->
                <div class="logo" aria-label="EsTehLegenda Djasmin">
                    <div class="logo-img" aria-hidden="true">
                        <i class="fas fa-mug-hot"></i>
                    </div>
                    <div class="logo-text" aria-label="Es Teh Legenda Djasmin">
                        <span class="es">Es</span>
                        <span class="teh">Teh</span>
                        <span class="legenda">Legenda</span>
                        <span class="djasmin">Djasmin</span>
                    </div>
                </div>

                <!-- Hamburger Menu - DIUPDATE SESUAI menu.php -->
                <button class="hamburger" aria-label="Toggle menu" aria-expanded="false" aria-controls="primary-menu">
                    <div></div>
                    <div></div>
                    <div></div>
                </button>

                <ul class="nav-links" id="primary-menu" role="menubar">
                    <li role="none"><a href="../index.php" role="menuitem" tabindex="0">Beranda</a></li>
                    <li role="none"><a href="menu.php" role="menuitem" tabindex="0">Menu</a></li>
                    <li role="none"><a href="contact.php" role="menuitem" tabindex="0">Kontak</a></li>
                    <?php if (!$isLoggedIn): ?>
                        <li role="none">
                            <a href="login.php" class="btn-login-header" role="button" tabindex="0" aria-label="Login ke akun">
                                <i class="fas fa-sign-in-alt" style="margin-right: 6px;"></i> Login
                            </a>
                        </li>
                    <?php else: ?>
                        <li role="none">
                            <a href="akun.php" class="btn-profile-header" role="button" tabindex="0" aria-label="Profil pengguna">
                                <i class="fas fa-user-circle" style="margin-right: 6px;"></i> Profile
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>

                <div class="header-actions">
                    <a href="cart.php" class="cart-icon" id="cartIcon" aria-label="Keranjang Belanja (<?= $cartCount ?> item)" role="button" tabindex="0">
                        <i class="fas fa-shopping-cart"></i>
                        <?php if ($cartCount > 0): ?>
                            <span class="cart-count" id="cartCount"><?= $cartCount ?></span>
                        <?php endif; ?>
                    </a>
                </div>
            </nav>
        </div>
    </header>

    <!-- NEW LOGIN CONTAINER - DIPERKECIL -->
    <div class="login-container" role="main" aria-labelledby="login-title">
        <div class="login-header">
            <h1 id="login-title">Login Pelanggan</h1>
            <p>Masuk ke Akun Es Teh Legenda Djasmin</p>
        </div>

        <div class="login-body">
            <nav class="back-button" aria-label="Navigasi kembali">
                <a href="../index.php" aria-label="Kembali ke halaman beranda">
                    <i class="fas fa-arrow-left" aria-hidden="true"></i> Kembali ke Beranda
                </a>
            </nav>

            <?php if (!empty($error_msg)): ?>
                <div class="error-message" role="alert" aria-live="assertive">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= htmlspecialchars($error_msg) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($success_msg)): ?>
                <div class="success-message" role="alert" aria-live="assertive">
                    <?= htmlspecialchars($success_msg) ?>
                </div>
            <?php endif; ?>

            <form method="POST" novalidate id="login-form" aria-describedby="login-desc">
                <p id="login-desc" class="sr-only">Form login untuk masuk ke akun Es Teh Legenda Djasmin</p>
                
                <div class="form-group">
                    <label for="email">Alamat Email</label>
                    <input type="email" id="email" name="email" required placeholder="you@example.com" 
                           aria-required="true" autocomplete="email" autofocus class="form-input-mobile"
                           value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="password-wrapper">
                        <input type="password" id="password" name="password" required placeholder="••••••••" 
                               aria-required="true" autocomplete="current-password" class="form-input-mobile" />
                        <i class="fas fa-eye toggle-password" onclick="togglePassword()"></i>
                    </div>
                </div>

                <button type="submit" class="btn-login touch-feedback" aria-label="Login ke akun" id="login-button">
                    <i class="fas fa-sign-in-alt"></i>
                    <span id="login-text">Login</span>
                </button>
            </form>

            <div class="register-link">
                <p>Belum punya akun? <a href="register.php" aria-label="Daftar akun baru">Daftar sekarang</a></p>
            </div>
        </div>
    </div>

    <script>
        // Mobile Navigation - DIUPDATE SESUAI menu.php
        const hamburger = document.querySelector('.hamburger');
        const navLinks = document.querySelector('.nav-links');

        if (hamburger && navLinks) {
            hamburger.addEventListener('click', () => {
                const isOpen = hamburger.getAttribute('aria-expanded') === 'true';
                hamburger.setAttribute('aria-expanded', !isOpen);
                hamburger.classList.toggle('open');
                navLinks.classList.toggle('open');
                
                // Prevent body scroll when menu is open
                document.body.style.overflow = navLinks.classList.contains('open') ? 'hidden' : '';
            });

            // Close mobile menu on link click
            navLinks.querySelectorAll('a').forEach(link => {
                link.addEventListener('click', () => {
                    hamburger.classList.remove('open');
                    navLinks.classList.remove('open');
                    hamburger.setAttribute('aria-expanded', 'false');
                    document.body.style.overflow = '';
                });
            });
        }

        // Close menu saat resize ke desktop
        window.addEventListener('resize', () => {
            if (window.innerWidth > 768) {
                if (navLinks) navLinks.classList.remove('open');
                if (hamburger) {
                    hamburger.classList.remove('open');
                    hamburger.setAttribute('aria-expanded', 'false');
                }
                document.body.style.overflow = '';
            }
        });

        // Header scroll effect
        window.addEventListener('scroll', () => {
            const header = document.getElementById('header');
            if (header && window.scrollY > 100) {
                header.classList.add('scrolled');
            } else if (header) {
                header.classList.remove('scrolled');
            }
        });

        // Enhanced Enter key navigation
        const emailInput = document.getElementById('email');
        const passwordInput = document.getElementById('password');
        const loginButton = document.getElementById('login-button');
        const loginText = document.getElementById('login-text');

        if (emailInput && passwordInput) {
            // Navigasi dari email ke password dengan Enter
            emailInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    if (validateEmail(this.value)) {
                        passwordInput.focus();
                    } else {
                        this.classList.add('error');
                        showError('Format email tidak valid');
                    }
                }
            });

            // Submit form dari password dengan Enter
            passwordInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    if (validateForm()) {
                        submitLoginForm();
                    }
                }
            });
        }

        // Toggle visibility password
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

        // Real-time validation
        if (emailInput) {
            emailInput.addEventListener('blur', function() {
                validateEmail(this.value);
            });
            
            emailInput.addEventListener('input', function() {
                if (this.classList.contains('error')) {
                    this.classList.remove('error');
                }
            });
        }

        if (passwordInput) {
            passwordInput.addEventListener('blur', function() {
                validatePassword(this.value);
            });
            
            passwordInput.addEventListener('input', function() {
                if (this.classList.contains('error')) {
                    this.classList.remove('error');
                }
            });
        }

        // Form submission dengan loading state
        const loginForm = document.getElementById('login-form');
        if (loginForm) {
            loginForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                if (validateForm()) {
                    submitLoginForm();
                }
            });
        }

        // Validation functions
        function validateEmail(email) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            const isValid = emailRegex.test(email);
            
            if (!isValid && email !== '') {
                emailInput.classList.add('error');
                return false;
            }
            
            emailInput.classList.remove('error');
            return true;
        }

        function validatePassword(password) {
            const isValid = password.length >= 6;
            
            if (!isValid && password !== '') {
                passwordInput.classList.add('error');
                return false;
            }
            
            passwordInput.classList.remove('error');
            return true;
        }

        function validateForm() {
            const email = emailInput.value.trim();
            const password = passwordInput.value.trim();
            let isValid = true;

            // Reset errors
            emailInput.classList.remove('error');
            passwordInput.classList.remove('error');

            if (email === '') {
                emailInput.classList.add('error');
                showError('Email harus diisi');
                isValid = false;
            } else if (!validateEmail(email)) {
                showError('Format email tidak valid');
                isValid = false;
            }

            if (password === '') {
                passwordInput.classList.add('error');
                if (isValid) showError('Password harus diisi');
                isValid = false;
            } else if (password.length < 6) {
                passwordInput.classList.add('error');
                if (isValid) showError('Password minimal 6 karakter');
                isValid = false;
            }

            return isValid;
        }

        function submitLoginForm() {
            // Show loading state
            loginText.innerHTML = '<div class="loading"></div> Memproses...';
            loginButton.disabled = true;
            
            // Simulate form submission
            setTimeout(() => {
                loginForm.submit();
            }, 1000);
        }

        function showError(message) {
            // Remove existing error messages
            const existingError = document.querySelector('.error-message');
            if (existingError) {
                existingError.remove();
            }

            // Create new error message
            const errorDiv = document.createElement('div');
            errorDiv.className = 'error-message';
            errorDiv.setAttribute('role', 'alert');
                        errorDiv.setAttribute('aria-live', 'assertive');
            errorDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + message;

            // Insert after back button
            const backButton = document.querySelector('.back-button');
            if (backButton && backButton.nextElementSibling) {
                backButton.parentNode.insertBefore(errorDiv, backButton.nextElementSibling);
            }

            // Scroll to error message
            setTimeout(() => {
                errorDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }, 100);
        }

        // Auto-focus on email input
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(() => {
                if (emailInput) {
                    emailInput.focus();
                }
            }, 500);

            // Add touch feedback to all buttons
            document.querySelectorAll('button, a').forEach(element => {
                element.classList.add('touch-feedback');
            });

            // Prevent form resubmission on page refresh
            if (window.history.replaceState) {
                window.history.replaceState(null, null, window.location.href);
            }
        });

        // Enhanced mobile experience
        if (window.innerWidth <= 768) {
            // Improve touch targets
            document.querySelectorAll('input, button').forEach(element => {
                element.classList.add('form-input-mobile');
            });
        }

        // Prevent double-tap zoom pada iOS
        let lastTouchEnd = 0;
        document.addEventListener('touchend', function (event) {
            const now = (new Date()).getTime();
            if (now - lastTouchEnd <= 300) {
                event.preventDefault();
            }
            lastTouchEnd = now;
        }, false);

        // Enhanced mobile menu functionality
        function handleMobileMenu() {
            // Close menu when clicking outside
            document.addEventListener('click', (e) => {
                if (navLinks && navLinks.classList.contains('open') && 
                    !navLinks.contains(e.target) && 
                    !hamburger.contains(e.target)) {
                    hamburger.click();
                }
            });

            // Handle escape key for mobile menu
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && navLinks && navLinks.classList.contains('open')) {
                    hamburger.click();
                }
            });
        }

        // Initialize mobile menu functionality
        handleMobileMenu();

        console.log('🎉 Login page dengan teks "Djasmin" dan navbar yang disamakan berhasil diimplementasikan!');
        console.log('✅ Logo dengan teks "Djasmin" telah ditambahkan');
        console.log('✅ Navbar disamakan dengan halaman lainnya');
        console.log('✅ Animasi blink effect untuk teks Djasmin');
        console.log('✅ Warna orange untuk Es Teh Legenda dan hijau hidup-mati untuk Djasmin');
        console.log('✅ Hamburger menu yang konsisten dengan menu.php dan contact.php');
    </script>
</body>
</html>