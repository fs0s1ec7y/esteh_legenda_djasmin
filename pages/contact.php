<?php
session_start();
include('../config/config.php');

// Hitung jumlah item di keranjang dari session
$cartCount = isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'qty')) : 0;

// Cek status login
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $_SESSION['user_name'] ?? '';
$userEmail = $_SESSION['user_email'] ?? '';

// Auto-load form draft dari localStorage (akan dihandle oleh JavaScript)
$formDraft = [
    'name' => $isLoggedIn ? $userName : '',
    'email' => $isLoggedIn ? $userEmail : '',
    'subject' => '',
    'message' => ''
];

// Proses form kontak jika dikirim
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_contact'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $subject = mysqli_real_escape_string($conn, $_POST['subject']);
    $message = mysqli_real_escape_string($conn, $_POST['message']);
    
    // Validasi form
    $errors = [];
    
    if (empty($name)) {
        $errors[] = "Nama lengkap harus diisi";
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Email harus valid";
    }
    
    if (empty($subject)) {
        $errors[] = "Subjek pesan harus diisi";
    }
    
    if (empty($message) || strlen($message) < 10) {
        $errors[] = "Pesan harus minimal 10 karakter";
    }
    
    if (empty($errors)) {
        // Cek dan buat tabel jika belum ada
        $table_check = mysqli_query($conn, "SHOW TABLES LIKE 'contact_messages'");
        if (mysqli_num_rows($table_check) == 0) {
            $create_table = "CREATE TABLE contact_messages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(255) NOT NULL,
                email VARCHAR(255) NOT NULL,
                subject VARCHAR(255) NOT NULL,
                message TEXT NOT NULL,
                status VARCHAR(20) DEFAULT 'unread',
                created_at DATETIME NOT NULL
            )";
            mysqli_query($conn, $create_table);
        }
        
        // Simpan pesan ke database
        $sql = "INSERT INTO contact_messages (name, email, subject, message, created_at, status) 
                VALUES (?, ?, ?, ?, NOW(), 'unread')";
        
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ssss", $name, $email, $subject, $message);
        
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['contact_success'] = "Pesan berhasil dikirim! Kami akan membalas dalam 1x24 jam.";
            
            // Buat notifikasi untuk admin
            $admin_table_check = mysqli_query($conn, "SHOW TABLES LIKE 'admin_notifications'");
            if (mysqli_num_rows($admin_table_check) == 0) {
                $create_admin_table = "CREATE TABLE admin_notifications (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    message TEXT NOT NULL,
                    type VARCHAR(50) NOT NULL,
                    created_at DATETIME NOT NULL,
                    is_read TINYINT(1) DEFAULT 0
                )";
                mysqli_query($conn, $create_admin_table);
            }
            
            $notification_message = "Pesan kontak baru dari: $name ($email) - $subject";
            $notification_sql = "INSERT INTO admin_notifications (message, type, created_at, is_read) 
                                VALUES (?, 'contact', NOW(), 0)";
            $notification_stmt = mysqli_prepare($conn, $notification_sql);
            mysqli_stmt_bind_param($notification_stmt, "s", $notification_message);
            mysqli_stmt_execute($notification_stmt);
            mysqli_stmt_close($notification_stmt);
            
            // Clear form draft setelah sukses
            echo '<script>localStorage.removeItem("contactFormDraft");</script>';
            
        } else {
            $_SESSION['contact_error'] = "Terjadi kesalahan. Silakan coba lagi.";
        }
        mysqli_stmt_close($stmt);
    } else {
        $_SESSION['contact_error'] = implode("<br>", $errors);
    }
    
    // Redirect untuk menghindari resubmit
    header("Location: contact.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" />
    <title>Kontak - Es Teh Legenda Djasmin</title>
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
            touch-action: manipulation;
        }
        
        h1, h2, h3, h4, h5 {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            line-height: 1.3;
        }
        
        .container {
            width: 90%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }
        
        /* Header & Navigation */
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
        }
        
        header.scrolled {
            padding: 10px 0;
            background: rgba(46, 139, 87, 0.98);
        }
        
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 0;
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
            width: 50px;
            height: 50px;
            background: var(--accent-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 10px;
            color: var(--white);
            font-size: 24px;
            box-shadow: 0 4px 10px rgba(255, 159, 28, 0.4);
        }
        
        .logo-text {
            font-size: 24px;
            font-weight: 700;
            color: var(--white);
            display: flex;
            gap: 6px;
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
            margin-left: 30px;
        }
        
        .nav-links a {
            text-decoration: none;
            color: var(--white);
            font-weight: 500;
            transition: var(--transition);
            position: relative;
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
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: var(--accent-color);
            color: var(--white);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-left: 20px;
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
            top: -5px;
            right: -5px;
            background: var(--secondary-color);
            color: var(--white);
            font-size: 12px;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }
        
        .btn-login-header,
        .btn-profile-header {
            margin-left: 20px;
            padding: 8px 18px;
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
        }
        
        .btn-login-header:hover,
        .btn-profile-header:hover {
            background: var(--primary-dark);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(46, 139, 87, 0.5);
        }
        
        /* Hamburger Menu - DIUPDATE SESUAI menu.php */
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

        /* Hero Section */
        .hero {
            padding: 160px 15px 100px;
            background: var(--background-gradient), url('../assets/img/hero-bg.jpg');
            background-size: cover;
            background-position: center;
            color: var(--white);
            position: relative;
            overflow: hidden;
            text-align: center;
        }
        
        .hero h1 {
            font-size: 3.5rem;
            margin-bottom: 20px;
            text-shadow: 0 2px 8px rgba(0,0,0,0.5);
            animation: fadeInDown 1s ease;
        }
        
        .hero p {
            font-size: 1.25rem;
            margin-bottom: 40px;
            opacity: 0.9;
            text-shadow: 0 1px 5px rgba(0,0,0,0.4);
            animation: fadeInUp 1s ease 0.3s both;
        }

        /* Contact Section */
        .contact-section {
            padding: 80px 0;
            background: linear-gradient(135deg, rgba(46, 139, 87, 0.1) 0%, rgba(106, 90, 205, 0.1) 100%);
            backdrop-filter: blur(10px);
        }
        
        .contact-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 60px;
            margin-top: 40px;
        }
        
        .contact-info {
            background: linear-gradient(145deg, var(--primary-color), var(--secondary-color));
            padding: 40px;
            border-radius: 20px;
            box-shadow: var(--shadow);
            height: fit-content;
            color: var(--white);
            border-left: 5px solid var(--accent-color);
        }
        
        .contact-info h2 {
            font-size: 2.2rem;
            margin-bottom: 25px;
            color: var(--white);
            text-shadow: 1px 1px 3px rgba(0,0,0,0.3);
        }
        
        .contact-info p {
            margin-bottom: 30px;
            color: rgba(255, 255, 255, 0.9);
            line-height: 1.7;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.2);
        }
        
        .info-item {
            display: flex;
            align-items: flex-start;
            margin-bottom: 25px;
            padding: 15px;
            border-radius: 12px;
            transition: var(--transition);
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
        }
        
        .info-item:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateX(5px);
        }
        
        .info-item i {
            font-size: 22px;
            color: var(--accent-color);
            margin-right: 15px;
            min-width: 30px;
            text-align: center;
            margin-top: 2px;
        }
        
        .info-content h4 {
            font-size: 1.1rem;
            margin-bottom: 5px;
            color: var(--white);
            text-shadow: 1px 1px 2px rgba(0,0,0,0.2);
        }
        
        .info-content p {
            margin: 0;
            color: rgba(255, 255, 255, 0.9);
            text-shadow: 1px 1px 2px rgba(0,0,0,0.2);
        }
        
        .contact-form {
            background: linear-gradient(145deg, var(--white), var(--background-light));
            padding: 40px;
            border-radius: 20px;
            box-shadow: var(--shadow);
            border-right: 5px solid var(--accent-color);
        }
        
        .contact-form h2 {
            font-size: 2.2rem;
            margin-bottom: 30px;
            color: var(--primary-color);
            text-align: center;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.1);
        }
        
        .form-group {
            margin-bottom: 25px;
            position: relative;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text-color);
        }
        
        .form-control {
            width: 100%;
            padding: 15px 20px;
            border: 2px solid var(--primary-light);
            border-radius: 12px;
            font-size: 16px;
            font-family: 'Poppins', sans-serif;
            transition: var(--transition);
            background: var(--white);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(255, 159, 28, 0.2);
            background: var(--white);
            transform: translateY(-2px);
        }
        
        textarea.form-control {
            min-height: 150px;
            resize: vertical;
        }
        
        .btn-submit {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, var(--accent-color), var(--accent-dark));
            color: var(--white);
            border: none;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            box-shadow: 0 4px 15px rgba(255, 159, 28, 0.4);
        }
        
        .btn-submit:hover {
            background: linear-gradient(135deg, var(--accent-dark), var(--accent-color));
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(255, 159, 28, 0.6);
        }
        
        .btn-submit:active {
            transform: translateY(-1px);
        }
        
        .map-container {
            margin-top: 60px;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: var(--shadow);
            height: 400px;
            border: 5px solid var(--white);
        }
        
        .map-container iframe {
            width: 100%;
            height: 100%;
            border: none;
        }

        /* Success/Error Messages */
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideInDown 0.5s ease;
        }
        
        .alert-success {
            background: linear-gradient(135deg, #4CAF50, #45a049);
            color: white;
            border-left: 4px solid #2E7D32;
        }
        
        .alert-error {
            background: linear-gradient(135deg, #FF6B6B, #FF5252);
            color: white;
            border-left: 4px solid #D32F2F;
        }

        /* Toast Notification */
        .toast {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: var(--white);
            padding: 15px 25px;
            border-radius: 10px;
            box-shadow: var(--shadow);
            z-index: 3000;
            display: flex;
            align-items: center;
            gap: 10px;
            transform: translateY(100px);
            opacity: 0;
            transition: var(--transition);
            max-width: 300px;
            border-left: 4px solid var(--accent-color);
        }
        
        .toast.show {
            transform: translateY(0);
            opacity: 1;
        }
        
        .toast.error {
            background: linear-gradient(135deg, #FF6B6B, #FF5252);
        }
        
        .toast.warning {
            background: linear-gradient(135deg, var(--accent-color), var(--accent-dark));
        }

        /* Footer - DIUBAH SESUAI INDEX.PHP */
        footer {
            background: var(--background-gradient);
            color: var(--white);
            padding: 60px 0 20px;
            margin-top: 0;
            position: relative;
            overflow: hidden;
        }
        
        footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23FFFFFF" fill-opacity="0.05" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,112C672,96,768,96,864,112C960,128,1056,160,1152,160C1248,160,1344,128,1392,112L1440,96L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>') bottom/cover no-repeat;
            z-index: 0;
        }
        
        .footer-container {
            position: relative;
            z-index: 1;
        }
        
        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
            margin-bottom: 40px;
        }
        
        .footer-section h3 {
            color: var(--white);
            margin-bottom: 20px;
            font-size: 1.3rem;
            text-shadow: 1px 1px 3px rgba(0,0,0,0.3);
        }
        
        .footer-section p {
            color: rgba(255, 255, 255, 0.9);
            line-height: 1.6;
            margin-bottom: 15px;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.2);
        }
        
        .footer-links {
            list-style: none;
        }
        
        .footer-links li {
            margin-bottom: 10px;
        }
        
        .footer-links a {
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.2);
        }
        
        .footer-links a:hover {
            color: var(--accent-color);
            transform: translateX(5px);
        }
        
        .social-links {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }
        
        .social-link {
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            text-decoration: none;
            transition: var(--transition);
            backdrop-filter: blur(10px);
        }
        
        .social-link:hover {
            background: var(--accent-color);
            transform: translateY(-3px) rotate(360deg);
            box-shadow: 0 5px 15px rgba(255, 159, 28, 0.4);
        }
        
        .footer-bottom {
            text-align: center;
            color: rgba(255, 255, 255, 0.95);
            font-size: 1rem;
            font-weight: 500;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
            padding-top: 30px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .footer-bottom .love {
            color: #ff6b6b;
            animation: heartbeat 1.5s ease-in-out infinite;
            display: inline-block;
        }
        
        @keyframes heartbeat {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }

        /* Animations */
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
        
        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }
        
        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Scroll Animation Classes */
        .animate-on-scroll {
            opacity: 0;
            transform: translateY(30px);
            transition: all 0.6s ease;
        }
        
        .animate-on-scroll.animated {
            opacity: 1;
            transform: translateY(0);
        }

        /* Loading Animation */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .btn-action {
            flex: 1;
            padding: 10px;
            background: rgba(255,255,255,0.2);
            border: none;
            border-radius: 8px;
            color: white;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .btn-action:hover {
            background: rgba(255,255,255,0.3);
            transform: translateY(-2px);
        }

        /* Character Counter */
        .char-counter {
            text-align: right;
            font-size: 12px;
            color: var(--text-light);
            margin-top: 5px;
            transition: color 0.3s ease;
        }

        /* Draft Notification */
        .draft-notification {
            background: linear-gradient(135deg, #FF9F1C, #E67E00);
            color: white;
            padding: 10px 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            animation: slideInDown 0.5s ease;
            display: flex;
            justify-content: between;
            align-items: center;
        }

        .btn-clear-draft {
            background: transparent;
            border: 1px solid var(--text-light);
            color: var(--text-light);
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            margin-top: 10px;
            font-size: 0.9rem;
            transition: var(--transition);
        }
        
        .btn-clear-draft:hover {
            background: var(--text-light);
            color: white;
        }

        /* Enhanced Mobile Menu Styles - DIUPDATE SESUAI menu.php */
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
            
            .hero {
                padding: 140px 15px 80px;
            }
            
            .hero h1 {
                font-size: 2.5rem;
            }
            
            .hero p {
                font-size: 1.1rem;
            }
            
            .contact-container {
                grid-template-columns: 1fr;
                gap: 30px;
            }
            
            .contact-info,
            .contact-form {
                padding: 30px;
            }
            
            .map-container {
                margin-top: 40px;
                height: 300px;
            }
            
            /* MODIFIKASI: Perbaikan tampilan mobile untuk teks logo */
            .logo-text {
                font-size: 18px;
                flex-wrap: wrap;
                gap: 2px;
            }
            
            .logo-text span {
                font-size: 16px;
            }
        }
        
        @media (max-width: 480px) {
            .container {
                width: 95%;
                padding: 0 10px;
            }
            
            .hero h1 {
                font-size: 2rem;
            }
            
            .hero p {
                font-size: 1rem;
            }
            
            .contact-info,
            .contact-form {
                padding: 20px;
            }
            
            .contact-info h2,
            .contact-form h2 {
                font-size: 1.8rem;
            }
            
            .logo-img {
                width: 40px;
                height: 40px;
                font-size: 20px;
            }
            
            .logo-text {
                font-size: 16px;
                gap: 2px;
            }
            
            .logo-text span {
                font-size: 14px;
            }
            
            .cart-icon {
                width: 40px;
                height: 40px;
                margin-left: 10px;
            }
            
            .cart-count {
                font-size: 10px;
                width: 18px;
                height: 18px;
            }
            
            .toast {
                bottom: 20px;
                right: 20px;
                left: 20px;
                               max-width: none;
                padding: 12px 20px;
            }
            
            .footer-content {
                grid-template-columns: 1fr;
                gap: 30px;
                text-align: center;
            }
            
            .social-links {
                justify-content: center;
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
    </style>
</head>
<body>
    <!-- Header -->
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
                    <li role="none"><a href="contact.php" role="menuitem" tabindex="0" class="active">Kontak</a></li>
                    <?php if (!$isLoggedIn): ?>
                        <li role="none">
                            <a href="login.php" class="btn-login-header" role="button" tabindex="0" aria-label="Login ke akun">
                                <i class="fas fa-sign-in-alt" style="margin-right: 6px;"></i> Login
                            </a>
                        </li>
                    <?php else: ?>
                        <li role="none">
                            <a href="akun.php" class="btn-profile-header" role="button" tabindex="0" aria-label="Profil pengguna">
                                <i class="fas fa-user-circle" style="margin-right: 6px;"></i> <?= htmlspecialchars($userName) ?>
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

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <h1>Hubungi Kami</h1>
            <p>Tim Es Teh Legenda Djasmin siap membantu Anda. Kirimkan pertanyaan, saran, atau pesan Anda melalui formulir di bawah ini.</p>
        </div>
    </section>

    <!-- Contact Section -->
    <section class="contact-section">
        <div class="container">
            <!-- Success/Error Messages -->
            <?php if (isset($_SESSION['contact_success'])): ?>
                <div class="alert alert-success animate-on-scroll">
                    <i class="fas fa-check-circle"></i>
                    <?= $_SESSION['contact_success'] ?>
                </div>
                <?php unset($_SESSION['contact_success']); ?>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['contact_error'])): ?>
                <div class="alert alert-error animate-on-scroll">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= $_SESSION['contact_error'] ?>
                </div>
                <?php unset($_SESSION['contact_error']); ?>
            <?php endif; ?>

            <div class="contact-container">
                <div class="contact-info animate-on-scroll">
                    <h2>Informasi Kontak</h2>
                    <p>Kami selalu senang mendengar dari pelanggan kami. Jangan ragu untuk menghubungi kami melalui berbagai cara di bawah ini:</p>
                    
                    <div class="info-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <div class="info-content">
                            <h4>Alamat Kami</h4>
                            <p>Kampung Batu nunggul RT 004 RW 009, sukatani rajeg tangerang, Banten</p>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <i class="fas fa-phone"></i>
                        <div class="info-content">
                            <h4>Telepon</h4>
                            <p>+62 821-1140-2770</p>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <i class="fas fa-envelope"></i>
                        <div class="info-content">
                            <h4>Email</h4>
                            <p>info@gmail.com</p>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <i class="fas fa-clock"></i>
                        <div class="info-content">
                            <h4>Jam Operasional</h4>
                            <p>Senin - Minggu: 09:00 - 17:00 WIB</p>
                        </div>
                    </div>

                    <div class="info-item">
                        <i class="fas fa-headset"></i>
                        <div class="info-content">
                            <h4>Layanan Pelanggan</h4>
                            <p>Kami siap melayani Anda 7 hari seminggu dengan senang hati</p>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="action-buttons">
                        <button onclick="printContactInfo()" class="btn-action">
                            <i class="fas fa-print"></i> Print
                        </button>
                        <button onclick="shareContact()" class="btn-action">
                            <i class="fas fa-share-alt"></i> Share
                        </button>
                    </div>
                </div>
                
                <div class="contact-form animate-on-scroll">
                    <h2>Kirim Pesan</h2>
                    
                    <!-- Draft Notification -->
                    <div id="draftNotification" class="draft-notification" style="display: none;">
                        <span id="draftMessage"></span>
                        <button onclick="clearFormDraft()" style="margin-left: auto; background: none; border: none; color: white; cursor: pointer;">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    
                    <form id="contactForm" method="POST" action="">
                        <input type="hidden" name="submit_contact" value="1">
                        
                        <div class="form-group">
                            <label for="name">Nama Lengkap *</label>
                            <input type="text" id="name" name="name" class="form-control" 
                                   placeholder="Masukkan nama lengkap Anda" 
                                   value="<?= htmlspecialchars($formDraft['name']) ?>" 
                                   required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Alamat Email *</label>
                            <input type="email" id="email" name="email" class="form-control" 
                                   placeholder="Masukkan alamat email Anda" 
                                   value="<?= htmlspecialchars($formDraft['email']) ?>" 
                                   required>
                        </div>
                        
                        <div class="form-group">
                            <label for="subject">Subjek Pesan *</label>
                            <input type="text" id="subject" name="subject" class="form-control" 
                                   placeholder="Masukkan subjek pesan" 
                                   value="<?= htmlspecialchars($formDraft['subject']) ?>" 
                                   required>
                        </div>
                        
                        <div class="form-group">
                            <label for="message">Pesan *</label>
                            <textarea id="message" name="message" class="form-control" 
                                      placeholder="Tulis pesan Anda di sini..." 
                                      required><?= htmlspecialchars($formDraft['message']) ?></textarea>
                            <div class="char-counter" id="charCounter">0/500 karakter</div>
                        </div>
                        
                        <button type="submit" class="btn-submit" id="submitBtn">
                            <i class="fas fa-paper-plane"></i>
                            Kirim Pesan
                        </button>
                        
                        <button type="button" onclick="clearFormDraft()" class="btn-clear-draft">
                            <i class="fas fa-trash"></i> Hapus Draft
                        </button>
                    </form>
                </div>
            </div>
            
            <div class="map-container animate-on-scroll">
                <iframe 
                    src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d1133.2020773389675!2d106.52102810700573!3d-6.134890581854348!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e41fff99a141871%3A0x8aafdd7768965c88!2sToko%20danish!5e0!3m2!1sid!2sid!4v1759574564031!5m2!1sid!2sid" 
                    allowfullscreen="" 
                    loading="lazy"
                    aria-label="Peta lokasi Es Teh Legenda Djasmin">
                </iframe>
            </div>
        </div>
    </section>

    <!-- Toast Notification -->
    <div class="toast" id="toast">
        <i class="fas fa-check-circle"></i>
        <span id="toastMessage">Pesan berhasil dikirim!</span>
    </div>

    <!-- Footer - DIUBAH SESUAI INDEX.PHP -->
    <footer>
        <div class="container footer-container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>EsTehLegenda Djasmin</h3>
                    <p>Penyedia es teh dan bubble tea premium dengan cita rasa autentik dan kualitas terbaik sejak 2025.</p>
                    <div class="social-links">
                        <a href="#" class="social-link" aria-label="Instagram">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="#" class="social-link" aria-label="Facebook">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" class="social-link" aria-label="Twitter">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="#" class="social-link" aria-label="WhatsApp">
                            <i class="fab fa-whatsapp"></i>
                        </a>
                    </div>
                </div>
                
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <ul class="footer-links">
                        <li><a href="../index.php"><i class="fas fa-home"></i> Beranda</a></li>
                        <li><a href="menu.php"><i class="fas fa-list"></i> Menu</a></li>
                        <li><a href="contact.php"><i class="fas fa-map-marker-alt"></i> Kontak</a></li>
                        <li><a href="lacak_pesanan.php"><i class="fas fa-search-location"></i> Lacak Pesanan</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Kontak Kami</h3>
                    <ul class="footer-links">
                        <li><a href="tel:+6282111402770"><i class="fas fa-phone"></i> +62 821-1140-2770</a></li>
                        <li><a href="mailto:info@estehlegenda.com"><i class="fas fa-envelope"></i> info@gmail.com</a></li>
                        <li><a href="#"><i class="fas fa-map-marker-alt"></i> Kampung Batu nunggul RT 004 RW 009, sukatani rajeg tangerang, Banten</a></li>
                        <li><a href="#"><i class="fas fa-clock"></i> Buka Setiap Hari 09:00 - 17:00</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                &copy; <?= date('Y') ?> EsTehLegenda Djasmin. Semua hak cipta dilindungi. Dibuat dengan <span class="love">❤️</span> untuk pecinta es teh.
            </div>
        </div>
    </footer>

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

    // Contact Form Handling dengan validasi
    document.getElementById('contactForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const submitBtn = this.querySelector('.btn-submit');
        const originalText = submitBtn.innerHTML;
        
        // Validasi form
        if (!validateForm()) {
            return;
        }
        
        // Show loading state
        submitBtn.innerHTML = '<div class="loading"></div> Mengirim...';
        submitBtn.disabled = true;
        
        // Kirim form secara programmatic
        this.submit();
    });

    // Form Validation
    function validateForm() {
        const name = document.getElementById('name').value.trim();
        const email = document.getElementById('email').value.trim();
        const subject = document.getElementById('subject').value.trim();
        const message = document.getElementById('message').value.trim();
        
        let isValid = true;
        
        // Reset previous errors
        document.querySelectorAll('.form-control').forEach(input => {
            input.style.borderColor = '';
        });
        
        // Validate name
        if (name === '') {
            document.getElementById('name').style.borderColor = '#FF6B6B';
            isValid = false;
        }
        
        // Validate email
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email)) {
            document.getElementById('email').style.borderColor = '#FF6B6B';
            isValid = false;
        }
        
        // Validate subject
        if (subject === '') {
            document.getElementById('subject').style.borderColor = '#FF6B6B';
            isValid = false;
        }
        
        // Validate message
        if (message === '' || message.length < 10) {
            document.getElementById('message').style.borderColor = '#FF6B6B';
            isValid = false;
        }
        
        if (!isValid) {
            showToast('Harap isi semua field dengan benar', 'error');
        }
        
        return isValid;
    }

    // Real-time form validation
    document.querySelectorAll('.form-control').forEach(input => {
        input.addEventListener('blur', function() {
            validateField(this);
        });
        
        input.addEventListener('input', function() {
            if (this.style.borderColor === 'rgb(255, 107, 107)') {
                validateField(this);
            }
        });
    });

    function validateField(field) {
        const value = field.value.trim();
        
        switch(field.id) {
            case 'name':
                if (value === '') {
                    field.style.borderColor = '#FF6B6B';
                } else {
                    field.style.borderColor = '#2E8B57';
                }
                break;
                
            case 'email':
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(value)) {
                    field.style.borderColor = '#FF6B6B';
                } else {
                    field.style.borderColor = '#2E8B57';
                }
                break;
                
            case 'subject':
                if (value === '') {
                    field.style.borderColor = '#FF6B6B';
                } else {
                    field.style.borderColor = '#2E8B57';
                }
                break;
                
            case 'message':
                if (value === '' || value.length < 10) {
                    field.style.borderColor = '#FF6B6B';
                } else {
                    field.style.borderColor = '#2E8B57';
                }
                break;
        }
    }

    // Toast Notification
    function showToast(message, type = 'success') {
        const toast = document.getElementById('toast');
        const toastMessage = document.getElementById('toastMessage');
        const icon = toast.querySelector('i');

        if (!toast || !toastMessage) return;

        toastMessage.textContent = message;
        toast.className = 'toast';

        if (type === 'error') {
            toast.classList.add('error');
            icon.className = 'fas fa-exclamation-circle';
        } else if (type === 'warning') {
            toast.classList.add('warning');
            icon.className = 'fas fa-exclamation-triangle';
        } else {
            icon.className = 'fas fa-check-circle';
        }

        toast.classList.add('show');

        setTimeout(() => {
            toast.classList.remove('show');
        }, 5000);
    }

    // Scroll Animations
    function initScrollAnimations() {
        const animatedElements = document.querySelectorAll('.animate-on-scroll');
        
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animated');
                }
            });
        }, {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        });

        animatedElements.forEach(element => {
            observer.observe(element);
        });
    }

    // Character counter for message
    const messageTextarea = document.getElementById('message');
    if (messageTextarea) {
        const charCounter = document.getElementById('charCounter');
        
        function updateCharCounter() {
            const length = messageTextarea.value.length;
            charCounter.textContent = `${length}/500 karakter`;
            
            if (length > 500) {
                charCounter.style.color = '#FF6B6B';
            } else if (length > 400) {
                charCounter.style.color = '#FF9F1C';
            } else {
                charCounter.style.color = 'var(--text-light)';
            }
        }
        
        messageTextarea.addEventListener('input', updateCharCounter);
        updateCharCounter(); // Initialize
    }

    // Auto-resize textarea
    function autoResizeTextarea(textarea) {
        textarea.style.height = 'auto';
        textarea.style.height = textarea.scrollHeight + 'px';
    }

    if (messageTextarea) {
        messageTextarea.addEventListener('input', function() {
            autoResizeTextarea(this);
        });
        autoResizeTextarea(messageTextarea); // Initial resize
    }

    // Print functionality
    function printContactInfo() {
        window.print();
    }

    // Share functionality
    function shareContact() {
        if (navigator.share) {
            navigator.share({
                title: 'Es Teh Legenda Djasmin - Kontak',
                text: 'Hubungi Es Teh Legenda Djasmin untuk pemesanan dan informasi lebih lanjut',
                url: window.location.href
            })
            .then(() => console.log('Berhasil dibagikan'))
            .catch(error => console.log('Error sharing:', error));
        } else {
            showToast('Fitur berbagi tidak didukung di browser ini', 'warning');
        }
    }

    // Form Auto-save dengan localStorage
    function autoSaveForm() {
        const formData = {
            name: document.getElementById('name').value,
            email: document.getElementById('email').value,
            subject: document.getElementById('subject').value,
            message: document.getElementById('message').value
        };
        
        localStorage.setItem('contactFormDraft', JSON.stringify(formData));
        localStorage.setItem('contactFormDraftTimestamp', new Date().getTime());
        
        showDraftNotification();
    }

    function loadFormDraft() {
        const draft = localStorage.getItem('contactFormDraft');
        const draftTimestamp = localStorage.getItem('contactFormDraftTimestamp');
        
        if (draft && draftTimestamp) {
            const now = new Date().getTime();
            const twentyFourHours = 24 * 60 * 60 * 1000;
            
            // Hanya load draft yang berumur kurang dari 24 jam
            if (now - draftTimestamp < twentyFourHours) {
                const formData = JSON.parse(draft);
                
                document.getElementById('name').value = formData.name || '';
                document.getElementById('email').value = formData.email || '';
                document.getElementById('subject').value = formData.subject || '';
                document.getElementById('message').value = formData.message || '';
                
                if (formData.name || formData.email || formData.subject || formData.message) {
                    showDraftNotification();
                }
            } else {
                // Hapus draft yang sudah expired
                clearFormDraft();
            }
        }
    }

    function clearFormDraft() {
        localStorage.removeItem('contactFormDraft');
        localStorage.removeItem('contactFormDraftTimestamp');
        document.getElementById('draftNotification').style.display = 'none';
        showToast('Draft form telah dihapus', 'success');
    }

    function showDraftNotification() {
        const draftNotification = document.getElementById('draftNotification');
        const draftMessage = document.getElementById('draftMessage');
        
        const draft = localStorage.getItem('contactFormDraft');
        if (draft) {
            const formData = JSON.parse(draft);
            const hasData = formData.name || formData.email || formData.subject || formData.message;
            
            if (hasData) {
                draftMessage.textContent = 'Draft tersimpan. Klik untuk mengisi form.';
                draftNotification.style.display = 'flex';
            }
        }
    }

    // Initialize when page loads
    document.addEventListener('DOMContentLoaded', function() {
        initScrollAnimations();
        
        // Add animation delays
        const animatedElements = document.querySelectorAll('.animate-on-scroll');
        animatedElements.forEach((element, index) => {
            element.style.animationDelay = `${index * 0.2}s`;
        });

        // Load form draft
        loadFormDraft();
        
        // Setup auto-save
        const formInputs = document.querySelectorAll('#contactForm input, #contactForm textarea');
        formInputs.forEach(input => {
            input.addEventListener('input', autoSaveForm);
        });

        // Add hover effects to info items
        const infoItems = document.querySelectorAll('.info-item');
        infoItems.forEach(item => {
            item.addEventListener('mouseenter', function() {
                this.style.transform = 'translateX(10px)';
            });
            
            item.addEventListener('mouseleave', function() {
                this.style.transform = 'translateX(0)';
            });
        });

        // Add click to copy functionality for contact info
        const contactInfos = document.querySelectorAll('.info-content p');
        contactInfos.forEach(info => {
            info.style.cursor = 'pointer';
            info.addEventListener('click', function() {
                const text = this.textContent;
                navigator.clipboard.writeText(text).then(() => {
                    showToast('Teks disalin ke clipboard!', 'success');
                });
            });
        });

        console.log('Es Teh Legenda Djasmin Contact page enhanced successfully!');
    });

    // Enhanced error handling for images
    document.querySelectorAll('img').forEach(img => {
        img.addEventListener('error', function() {
            console.error('Failed to load image:', this.src);
            this.src = 'https://placehold.co/600x400?text=Gambar+Tidak+Tersedia';
            this.alt = 'Gambar tidak tersedia';
        });
    });

    // Keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        // Ctrl + Enter to submit form
        if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
            const form = document.getElementById('contactForm');
            if (form) {
                form.dispatchEvent(new Event('submit'));
            }
        }
        
        // Escape to close toast
        if (e.key === 'Escape') {
            const toast = document.getElementById('toast');
            if (toast && toast.classList.contains('show')) {
                toast.classList.remove('show');
            }
            
            // Juga tutup mobile menu jika terbuka
            if (navLinks && navLinks.classList.contains('open')) {
                hamburger.click();
            }
        }
    });

    // Performance monitoring
    window.addEventListener('load', function() {
        const loadTime = performance.timing.loadEventEnd - performance.timing.navigationStart;
        console.log(`Page loaded in ${loadTime}ms`);
        
        if (loadTime > 3000) {
            console.warn('Page load time is slow. Consider optimizing images and scripts.');
        }
    });

    // Network status monitoring
    window.addEventListener('online', () => {
        console.log('You are now online');
        showToast('Koneksi internet tersedia', 'success');
    });

    window.addEventListener('offline', () => {
        console.warn('You are now offline');
        showToast('Anda sedang offline. Beberapa fitur mungkin tidak tersedia.', 'warning');
    });

    console.log('🎉 Es Teh Legenda Djasmin Contact Page Enhanced Successfully!');
    console.log('✅ Logo dengan teks "Djasmin" telah ditambahkan');
    console.log('✅ Navbar disamakan dengan index.php dan menu.php');
    console.log('✅ Animasi blink effect untuk teks Djasmin');
    console.log('✅ Warna orange untuk Es Teh Legenda dan hijau hidup-mati untuk Djasmin');
    console.log('✅ Footer diperbarui sesuai index.php');

    </script>

    <style>
        /* Print styles */
        @media print {
            .navbar, .footer, .btn-action, .btn-clear-draft, .toast {
                display: none !important;
            }
            
            .hero {
                padding: 50px 15px !important;
                background: white !important;
                color: black !important;
            }
            
            .contact-info {
                background: white !important;
                color: black !important;
                border: 2px solid #ccc !important;
            }
            
            .contact-form {
                background: white !important;
                border: 2px solid #ccc !important;
            }
            
            body {
                background: white !important;
                color: black !important;
            }
        }
        
        /* Enhanced focus styles for accessibility */
        .form-control:focus {
            outline: 2px solid var(--accent-color);
            outline-offset: 2px;
        }
        
        /* Smooth scrolling for anchor links */
        html {
            scroll-behavior: smooth;
        }
        
        /* Selection styles */
        ::selection {
            background: var(--accent-color);
            color: white;
        }
        
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
        }
        
        ::-webkit-scrollbar-thumb {
            background: var(--accent-color);
            border-radius: 4px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: var(--accent-dark);
        }
    </style>
</body>
</html>