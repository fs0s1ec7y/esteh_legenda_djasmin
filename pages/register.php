<?php
session_start();
include('../config/config.php');

// SYSTEM PROTECTION YANG LEBIH ROBUST
$allowed_direct_access = false;

// Cek jika ada token akses yang valid dari session
if (!isset($_SESSION['valid_access']) || $_SESSION['valid_access'] !== true) {
    // Cek jika ada parameter token khusus (opsional, untuk fleksibilitas)
    $valid_tokens = ['register_token', 'auth_token', 'site_access'];
    $has_valid_token = false;
    
    foreach ($valid_tokens as $token) {
        if (isset($_GET[$token]) || isset($_POST[$token])) {
            $has_valid_token = true;
            break;
        }
    }
    
    // Jika tidak ada akses valid, tampilkan error
    if (!$has_valid_token) {
        header('HTTP/1.0 403 Forbidden');
        die("
            <!DOCTYPE html>
            <html>
            <head>
                <title>Akses Ditolak - Es Teh Legenda</title>
                <style>
                    body { 
                        font-family: 'Poppins', sans-serif; 
                        background: linear-gradient(135deg, #2E8B57 0%, #6A5ACD 100%);
                        display: flex; 
                        justify-content: center; 
                        align-items: center; 
                        height: 100vh; 
                        margin: 0; 
                        color: white;
                        text-align: center;
                    }
                    .container { 
                        background: rgba(255,255,255,0.1); 
                        padding: 40px; 
                        border-radius: 15px; 
                        backdrop-filter: blur(10px);
                        box-shadow: 0 10px 30px rgba(0,0,0,0.3);
                        max-width: 500px;
                    }
                    h1 { 
                        color: #FF9F1C; 
                        margin-bottom: 20px;
                        font-family: 'Playfair Display', serif;
                    }
                    p { 
                        margin-bottom: 30px; 
                        line-height: 1.6;
                    }
                    .btn { 
                        display: inline-block; 
                        padding: 12px 30px; 
                        background: #FF9F1C; 
                        color: white; 
                        text-decoration: none; 
                        border-radius: 25px; 
                        font-weight: 600;
                        transition: all 0.3s ease;
                    }
                    .btn:hover { 
                        background: #E67E00; 
                        transform: translateY(-2px);
                        box-shadow: 0 5px 15px rgba(255,159,28,0.4);
                    }
                    .warning-icon {
                        font-size: 4rem;
                        color: #FF9F1C;
                        margin-bottom: 20px;
                    }
                    .access-note {
                        margin-top: 20px;
                        font-size: 0.9rem;
                        opacity: 0.8;
                    }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='warning-icon'>⚠️</div>
                    <h1>Jangan Iseng Ya!</h1>
                    <p>Halaman register tidak dapat diakses langsung. Silakan gunakan menu navigasi yang tersedia di website kami.</p>
                    <div class='access-note'>
                        <p><strong>Tips:</strong> Klik tombol di bawah untuk kembali ke beranda, lalu gunakan menu <strong>Login → Daftar</strong> untuk mengakses halaman ini dengan benar.</p>
                    </div>
                    <a href='../index.php' class='btn'>Kembali ke Beranda</a>
                </div>
            </body>
            </html>
        ");
    }
}

// Fungsi untuk memformat nomor telepon
function formatPhoneNumber($phone) {
    // Hapus semua karakter non-digit
    $phone = preg_replace('/\D/', '', $phone);
    
    // Jika nomor dimulai dengan 0, ganti dengan +62
    if (substr($phone, 0, 1) === '0') {
        $phone = '62' . substr($phone, 1);
    }
    
    // Jika nomor dimulai dengan 62, biarkan saja
    // Jika nomor dimulai dengan 8, tambahkan 62
    if (substr($phone, 0, 1) === '8') {
        $phone = '62' . $phone;
    }
    
    return $phone;
}

// Fungsi untuk validasi nomor telepon Indonesia
function validateIndonesianPhone($phone) {
    // Hapus semua karakter non-digit
    $clean_phone = preg_replace('/\D/', '', $phone);
    
    // Format yang diterima:
    // - 08xxxxxxxxxx (10-12 digit setelah 0)
    // - 628xxxxxxxxxx (10-12 digit setelah 62)
    // - +628xxxxxxxxxx (10-12 digit setelah +62)
    // - 8xxxxxxxxxx (10-12 digit)
    
    $pattern = '/^(?:\+?62|0)?[8-9][\d]{7,11}$/';
    return preg_match($pattern, $clean_phone);
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $informasi_password = mysqli_real_escape_string($conn, $_POST['password']); // Simpan password asli
    $phone_input = mysqli_real_escape_string($conn, $_POST['phone']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);

    // Validasi nomor telepon
    if (!validateIndonesianPhone($phone_input)) {
        $_SESSION['error'] = "Format nomor telepon tidak valid. Gunakan format: 08xxxxxxxxxx, 628xxxxxxxxxx, atau +628xxxxxxxxxx";
        header('Location: register.php');
        exit();
    }

    // Format nomor telepon untuk disimpan
    $phone = formatPhoneNumber($phone_input);

    // Handle file upload
    $target_dir = "../uploads/";
    $unique_filename = null;
    $uploadOk = 1;

    // Check if a file was actually uploaded
    if (isset($_FILES["photo"]) && $_FILES["photo"]["error"] == UPLOAD_ERR_OK && $_FILES["photo"]["size"] > 0) {
        // Generate unique filename to prevent overwriting
        $file_extension = pathinfo($_FILES["photo"]["name"], PATHINFO_EXTENSION);
        $unique_filename = uniqid() . '.' . $file_extension;
        $target_file = $target_dir . $unique_filename;
        
        $imageFileType = strtolower($file_extension);

        // Check if image file is an actual image
        $check = getimagesize($_FILES["photo"]["tmp_name"]);
        if($check === false) {
            $_SESSION['error'] = "File yang diupload bukan gambar.";
            $uploadOk = 0;
        }

        // Allow certain file formats
        $allowed_extensions = array("jpg", "jpeg", "png", "gif");
        if(!in_array($imageFileType, $allowed_extensions)) {
            $_SESSION['error'] = "Maaf, hanya file JPG, JPEG, PNG & GIF yang diperbolehkan.";
            $uploadOk = 0;
        }

        if ($uploadOk == 1) {
            if (!move_uploaded_file($_FILES["photo"]["tmp_name"], $target_file)) {
                $_SESSION['error'] = "Maaf, terjadi error saat mengupload file.";
                $uploadOk = 0;
            }
        }
    } else {
        // No file uploaded or file upload error
        $unique_filename = "default_avatar.png"; // Set default avatar
    }

    if ($uploadOk == 0) {
        header('Location: register.php');
        exit();
    } else {
        // Check if email already exists
        $check_email = "SELECT * FROM users WHERE email = '$email'";
        $email_result = mysqli_query($conn, $check_email);
        
        if (mysqli_num_rows($email_result) > 0) {
            $_SESSION['error'] = "Email sudah terdaftar. Silakan gunakan email lain.";
            header('Location: register.php');
            exit();
        }

        // Check if phone already exists
        $check_phone = "SELECT * FROM users WHERE phone = '$phone'";
        $phone_result = mysqli_query($conn, $check_phone);
        
        if (mysqli_num_rows($phone_result) > 0) {
            $_SESSION['error'] = "Nomor telepon sudah terdaftar. Silakan gunakan nomor telepon lain.";
            header('Location: register.php');
            exit();
        }

        // PERBAIKAN: Query INSERT tanpa menyertakan kolom id (biarkan AUTO_INCREMENT bekerja)
        $query = "INSERT INTO users (name, email, password, informasi_password, phone, phone_display, address, photo) VALUES ('$name', '$email', '$password', '$informasi_password', '$phone', '$phone_input', '$address', '$unique_filename')";
        
        if (mysqli_query($conn, $query)) {
            $_SESSION['success'] = "Registrasi berhasil! Silakan login.";
            header('Location: login.php');
            exit();
        } else {
            $_SESSION['error'] = "Error: " . mysqli_error($conn);
            header('Location: register.php');
            exit();
        }
    }
}

// Cek status login
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $_SESSION['user_name'] ?? '';

// Hitung jumlah item di keranjang dari session
$cartCount = isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'qty')) : 0;

$error_msg = isset($_SESSION['error']) ? $_SESSION['error'] : '';
$success_msg = isset($_SESSION['success']) ? $_SESSION['success'] : '';
unset($_SESSION['error']);
unset($_SESSION['success']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" />
    <title>Register - Es Teh Legenda Djasmin</title>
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
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 0 0 40px;
            touch-action: manipulation;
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
        
        /* MODIFIKASI: Logo tidak bisa diklik */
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
        
        /* Hamburger Menu Styles - DIUPDATE SESUAI INDEX.PHP */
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

        /* NEW REGISTER CONTAINER STYLES - MIRIP ADMIN */
        .register-container {
            width: 100%;
            max-width: 500px;
            background: var(--white);
            border-radius: 20px;
            box-shadow: var(--shadow);
            overflow: hidden;
            animation: fadeInUp 0.6s ease;
            margin-top: 110px;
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

        .register-header {
            background: var(--background-gradient);
            padding: 40px 30px 30px;
            text-align: center;
            color: var(--white);
            position: relative;
            overflow: hidden;
        }

        .register-header::before {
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

        .register-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            gap: 10px;
        }

        .register-logo-img {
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

        .register-logo-text {
            font-size: 20px;
            font-weight: 700;
            color: var(--white);
            display: flex;
            gap: 4px;
            user-select: none;
            cursor: default !important;
            pointer-events: none;
        }

        /* MODIFIKASI: Warna teks logo register sesuai permintaan */
        .register-logo-text span {
            display: inline-block;
            animation-duration: 3s;
            animation-iteration-count: infinite;
            animation-direction: alternate;
            transition: color 0.3s ease;
            cursor: default !important;
        }

        .register-logo-text .es {
            color: #FF9F1C; /* Orange */
            animation: none; /* Tidak ada animasi */
        }

        .register-logo-text .teh {
            color: #FF9F1C; /* Orange */
            animation: none; /* Tidak ada animasi */
        }

        .register-logo-text .legenda {
            color: #FF9F1C; /* Orange */
            animation: none; /* Tidak ada animasi */
        }

        .register-logo-text .djasmin {
            color: #90EE90; /* Hijau muda untuk Djasmin - hidup mati */
            animation-name: blinkEffect;
            animation-duration: 2s;
            animation-iteration-count: infinite;
            animation-timing-function: ease-in-out;
        }

        .register-header h1 {
            font-size: 1.8rem;
            margin-bottom: 10px;
            text-shadow: 0 2px 8px rgba(0,0,0,0.3);
            position: relative;
            z-index: 1;
            font-family: 'Playfair Display', serif;
        }

        .register-header p {
            font-size: 1rem;
            opacity: 0.9;
            text-shadow: 0 1px 5px rgba(0,0,0,0.4);
            position: relative;
            z-index: 1;
        }

        .register-body {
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

        .success-message {
            background: #d1e7dd;
            color: #0f5132;
            border: 1px solid #badbcc;
            padding: 12px 15px;
            border-radius: 10px;
            margin-bottom: 15px;
            text-align: center;
            font-weight: 600;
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

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid var(--primary-light);
            border-radius: 12px;
            background: var(--white);
            color: var(--text-color);
            font-size: 16px;
            transition: var(--transition);
            font-family: 'Poppins', sans-serif;
        }

        .form-group input::placeholder,
        .form-group textarea::placeholder {
            color: var(--text-light);
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 10px rgba(255, 159, 28, 0.3);
        }

        .form-group textarea {
            min-height: 80px;
            resize: vertical;
            border-radius: 12px;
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

        .file-upload-wrapper {
            position: relative;
            width: 100%;
        }

        .file-upload-label {
            display: block;
            padding: 14px 16px;
            border: 2px dashed var(--primary-light);
            border-radius: 12px;
            font-size: 1rem;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            background: rgba(255, 255, 255, 0.8);
            color: var(--text-light);
        }

        .file-upload-label:hover {
            border-color: var(--accent-color);
            background: rgba(46, 139, 87, 0.05);
            color: var(--primary-color);
        }

        input[type="file"] {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }

        .file-name {
            margin-top: 8px;
            font-size: 0.9rem;
            color: var(--text-light);
            text-align: center;
        }

        .btn-register {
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
            min-height: 44px;
            font-family: 'Poppins', sans-serif;
            margin-top: 10px;
        }

        .btn-register:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(255, 159, 28, 0.4);
        }

        .login-link {
            text-align: center;
            margin-top: 20px;
        }

        .login-link p {
            font-size: 14px;
            color: var(--text-light);
        }

        .login-link a {
            color: var(--accent-color);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition);
        }

        .login-link a:hover {
            color: var(--accent-dark);
            text-decoration: underline;
        }

        .back-button {
            margin-bottom: 20px;
        }

        .back-button a {
            color: var(--primary-color);
            font-weight: 600;
            text-decoration: none;
            transition: color 0.3s ease;
            font-size: 1rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .back-button a:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }

        .password-strength {
            font-size: 0.875rem;
            font-weight: 500;
            margin-top: 5px;
        }

        .image-preview {
            text-align: center;
            margin-top: 10px;
        }

        .image-preview img {
            width: 80px;
            height: 80px;
            border-radius: 8px;
            object-fit: cover;
            border: 2px solid var(--primary-color);
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .address-counter {
            font-size: 0.875rem;
            color: var(--text-light);
            margin-top: 5px;
            text-align: right;
        }

        .phone-format-info {
            font-size: 0.8rem;
            color: var(--text-light);
            margin-top: 5px;
            background: #f8f9fa;
            padding: 8px 12px;
            border-radius: 8px;
            border-left: 3px solid var(--accent-color);
        }

        .phone-preview {
            font-size: 0.875rem;
            color: var(--primary-color);
            margin-top: 5px;
            font-weight: 500;
        }

        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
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

        /* Enhanced Mobile Menu Styles - DIUPDATE SESUAI INDEX.PHP */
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
            
            /* PERBAIKAN: Tampilan mobile lebih kecil dan optimal */
            .register-container {
                margin-top: 80px;
                border-radius: 15px;
                max-width: 95vw;
                transform: scale(0.95);
                transform-origin: top center;
            }
            
            .register-header {
                padding: 25px 20px 20px;
            }
            
            .register-logo-img {
                width: 35px;
                height: 35px;
                font-size: 18px;
            }
            
            .register-logo-text {
                font-size: 16px;
                gap: 2px;
            }
            
            .register-header h1 {
                font-size: 1.3rem;
            }
            
            .register-header p {
                font-size: 0.85rem;
            }
            
            .register-body {
                padding: 20px 15px;
            }
            
            .form-group input,
            .form-group textarea {
                padding: 12px 14px;
                font-size: 14px;
            }
            
            .btn-register {
                padding: 12px;
                font-size: 14px;
            }
            
            .logo-img {
                width: 35px;
                height: 35px;
                font-size: 18px;
                margin-right: 5px;
            }
            
            .logo-text {
                font-size: 16px;
                gap: 2px;
            }
            
            .cart-icon {
                width: 35px;
                height: 35px;
                margin-left: 8px;
            }
            
            .cart-count {
                font-size: 10px;
                width: 16px;
                height: 16px;
                top: -3px;
                right: -3px;
            }
            
            .btn-login-header,
.btn-profile-header {
    margin-left: 8px;
    padding: 6px 12px;
    font-size: 0.8rem;
}

.phone-format-info {
    font-size: 0.7rem;
    padding: 6px 8px;
}

.file-upload-label {
    padding: 12px 14px;
    font-size: 0.9rem;
}

.file-name {
    font-size: 0.8rem;
}

.back-button a,
.login-link {
    font-size: 0.85rem;
}

.error-message {
    padding: 10px 12px;
    font-size: 0.8rem;
}

.success-message {
    padding: 10px 12px;
    font-size: 0.85rem;
}
}

@media (max-width: 480px) {
body {
    padding: 0 5px 15px;
}

header {
    padding: 8px 10px;
}

.logo-img {
    width: 30px;
    height: 30px;
    font-size: 16px;
    margin-right: 3px;
}

.logo-text {
    font-size: 14px;
    gap: 1px;
}

.logo-text span {
    font-size: 12px;
}

.nav-links {
    width: 240px;
    padding: 20px 15px;
}

.nav-links a {
    font-size: 0.9rem;
    padding: 12px 14px;
}

.cart-icon {
    width: 32px;
    height: 32px;
    margin-left: 5px;
}

.cart-count {
    font-size: 9px;
    width: 15px;
    height: 15px;
    top: -2px;
    right: -2px;
}

.btn-login-header,
.btn-profile-header {
    margin-left: 5px;
    padding: 5px 10px;
    font-size: 0.75rem;
}

/* PERBAIKAN: Tampilan mobile lebih kecil lagi untuk smartphone kecil */
.register-container {
    margin-top: 70px;
    border-radius: 12px;
    max-width: 98vw;
    transform: scale(0.9);
}

.register-header {
    padding: 20px 15px 15px;
}

.register-logo-img {
    width: 30px;
    height: 30px;
    font-size: 16px;
}

.register-logo-text {
    font-size: 14px;
    gap: 1px;
}

.register-logo-text span {
    font-size: 12px;
}

.register-header h1 {
    font-size: 1.1rem;
}

.register-header p {
    font-size: 0.8rem;
}

.register-body {
    padding: 15px 12px;
}

.form-group {
    margin-bottom: 15px;
}

.form-group label {
    font-size: 0.9rem;
    margin-bottom: 6px;
}

.form-group input,
.form-group textarea {
    padding: 10px 12px;
    font-size: 13px;
    border-radius: 10px;
}

.form-group textarea {
    min-height: 70px;
}

.btn-register {
    padding: 10px;
    font-size: 13px;
    border-radius: 10px;
}

.phone-format-info {
    font-size: 0.65rem;
    padding: 5px 6px;
}

.file-upload-label {
    padding: 10px 12px;
    font-size: 0.8rem;
}

.back-button a,
.login-link {
    font-size: 0.8rem;
}

.password-strength,
.address-counter,
.phone-preview {
    font-size: 0.75rem;
}

.image-preview img {
    width: 60px;
    height: 60px;
}
}

@media (max-width: 360px) {
/* PERBAIKAN: Optimasi untuk smartphone sangat kecil */
.register-container {
    transform: scale(0.85);
    margin-top: 60px;
}

.logo-text {
    font-size: 12px;
}

.logo-text span {
    font-size: 10px;
}

.nav-links {
    width: 220px;
}

.register-header h1 {
    font-size: 1rem;
}

.register-header p {
    font-size: 0.75rem;
}
}

/* Additional styles for enhanced UX */
.form-input-mobile {
    min-height: 44px;
}
.touch-feedback:active {
    transform: scale(0.98);
}
</style>
</head>
<body>
    <!-- Header & Navigation -->
    <header id="header">
        <div class="container">
            <nav class="navbar" role="navigation" aria-label="Primary Navigation">
                <!-- MODIFIKASI: Logo tidak bisa diklik -->
                <div class="logo" aria-label="Es Teh Legenda Djasmin">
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

                <!-- Hamburger Menu - DIUPDATE SESUAI INDEX.PHP -->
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

    <!-- NEW REGISTER CONTAINER - MIRIP ADMIN -->
    <div class="register-container" role="main" aria-labelledby="register-title">
        <div class="register-header">
            <div class="register-logo">
                <div class="register-logo-img">
                    <i class="fas fa-mug-hot"></i>
                </div>
                <div class="register-logo-text">
                    <span class="es">Es</span>
                    <span class="teh">Teh</span>
                    <span class="legenda">Legenda</span>
                    <span class="djasmin">Djasmin</span>
                </div>
            </div>
            <h1 id="register-title">Daftar Pelanggan</h1>
            <p>Buat Akun Baru Anda</p>
        </div>

        <div class="register-body">
            <nav class="back-button" aria-label="Navigasi kembali">
                <a href="../index.php" aria-label="Kembali ke halaman beranda">
                    <i class="fas fa-arrow-left" aria-hidden="true"></i> Kembali ke Beranda
                </a>
            </nav>

            <?php if (!empty($error_msg)): ?>
                <div class="error-message" role="alert" aria-live="assertive" aria-atomic="true">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= htmlspecialchars($error_msg) ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($success_msg)): ?>
                <div class="success-message" role="alert" aria-live="polite" aria-atomic="true">
                    <?= htmlspecialchars($success_msg) ?>
                </div>
            <?php endif; ?>
            
            <form action="register.php" method="POST" enctype="multipart/form-data" novalidate id="register-form" aria-describedby="register-desc">
                <p id="register-desc" class="sr-only">Form pendaftaran untuk membuat akun baru di Es Teh Legenda Djasmin</p>
                
                <div class="form-group">
                    <label for="name">Nama Lengkap</label>
                    <input type="text" id="name" name="name" required placeholder="Masukkan nama lengkap Anda" 
                           aria-required="true" autocomplete="name" autofocus class="form-input-mobile"
                           value="<?= isset($_POST['name']) ? htmlspecialchars($_POST['name']) : '' ?>">
                </div>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required placeholder="contoh@email.com" 
                           aria-required="true" autocomplete="email"
                           value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="password-wrapper">
                        <input type="password" id="password" name="password" required placeholder="Minimal 8 karakter" 
                               aria-required="true" autocomplete="new-password" class="form-input-mobile" />
                        <i class="fas fa-eye toggle-password" onclick="togglePassword()"></i>
                    </div>
                    <div class="password-strength" id="password-strength"></div>
                </div>
                
                <div class="form-group">
                    <label for="phone">Nomor Telepon</label>
                    <input type="tel" id="phone" name="phone" required placeholder="Contoh: 081234567890, 6281234567890, atau +6281234567890" 
                           aria-required="true" autocomplete="tel" class="form-input-mobile"
                           value="<?= isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : '' ?>">
                    <div class="phone-format-info">
                        <strong>Format yang diterima:</strong><br>
                        • 08xxxxxxxxxx (contoh: 081234567890)<br>
                        • 628xxxxxxxxxx (contoh: 6281234567890)<br>
                        • +628xxxxxxxxxx (contoh: +6281234567890)
                    </div>
                    <div class="phone-preview" id="phone-preview"></div>
                </div>
                
                <div class="form-group">
                    <label for="address">Alamat</label>
                    <textarea id="address" name="address" required placeholder="Masukkan alamat lengkap Anda" 
                              aria-required="true" maxlength="500" class="form-input-mobile"><?= isset($_POST['address']) ? htmlspecialchars($_POST['address']) : '' ?></textarea>
                    <div class="address-counter" id="address-counter">0/500 karakter</div>
                </div>
                
                <div class="form-group">
                    <label for="photo">Foto Profil</label>
                    <div class="file-upload-wrapper">
                        <label for="photo" class="file-upload-label">
                            <i class="fas fa-cloud-upload-alt"></i> Pilih Foto Profil
                        </label>
                        <input type="file" id="photo" name="photo" accept="image/*">
                        <div class="file-name" id="fileName">Belum ada file dipilih</div>
                    </div>
                    <div class="image-preview" id="image-preview"></div>
                </div>
                
                <button type="submit" class="btn-register touch-feedback" aria-label="Daftar akun baru" id="register-button">
                    <i class="fas fa-user-plus"></i>
                    <span id="register-text">Daftar Sekarang</span>
                </button>
            </form>
            
            <div class="login-link">
                <p>Sudah punya akun? <a href="login.php" aria-label="Login ke akun yang sudah ada">Login di sini</a></p>
            </div>
        </div>
    </div>

<script>
// Mobile Navigation - DIUPDATE SESUAI INDEX.PHP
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

// Toggle password visibility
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

// File upload display
const fileInput = document.getElementById('photo');
const fileName = document.getElementById('fileName');

if (fileInput && fileName) {
    fileInput.addEventListener('change', function() {
        if (this.files && this.files[0]) {
            fileName.textContent = this.files[0].name;
        } else {
            fileName.textContent = 'Belum ada file dipilih';
        }
    });
}

// Enhanced Phone Number Validation and Preview
const phoneInput = document.getElementById('phone');
const phonePreview = document.getElementById('phone-preview');

function formatPhoneForDisplay(phone) {
    // Hapus semua karakter non-digit
    let cleanPhone = phone.replace(/\D/g, '');
    
    // Format untuk display yang user-friendly
    if (cleanPhone.startsWith('62')) {
        return '+62 ' + cleanPhone.substring(2).replace(/(\d{4})(?=\d)/g, '$1-');
    } else if (cleanPhone.startsWith('0')) {
        return '+62 ' + cleanPhone.substring(1).replace(/(\d{4})(?=\d)/g, '$1-');
    } else if (cleanPhone.startsWith('8')) {
        return '+62 ' + cleanPhone.replace(/(\d{4})(?=\d)/g, '$1-');
    } else {
        return phone;
    }
}

function validatePhoneNumber(phone) {
    // Hapus semua karakter non-digit
    const cleanPhone = phone.replace(/\D/g, '');
    
    // Pattern untuk nomor Indonesia
    const pattern = /^(?:\+?62|0)?[8-9][\d]{7,11}$/;
    return pattern.test(cleanPhone);
}

if (phoneInput && phonePreview) {
    phoneInput.addEventListener('input', function(e) {
        const value = e.target.value;
        
        // Validasi real-time
        if (value.trim() === '') {
            phonePreview.innerHTML = '';
            phoneInput.style.borderColor = '#7FB685';
        } else if (validatePhoneNumber(value)) {
            const formatted = formatPhoneForDisplay(value);
            phonePreview.innerHTML = `<i class="fas fa-check-circle" style="color: #27ae60; margin-right: 5px;"></i> Format valid: ${formatted}`;
            phoneInput.style.borderColor = '#27ae60';
        } else {
            phonePreview.innerHTML = `<i class="fas fa-exclamation-circle" style="color: #e74c3c; margin-right: 5px;"></i> Format nomor tidak valid`;
            phoneInput.style.borderColor = '#e74c3c';
        }
    });
    
    // Auto-format saat input kehilangan fokus
    phoneInput.addEventListener('blur', function(e) {
        const value = e.target.value.trim();
        if (value && validatePhoneNumber(value)) {
            // Simpan nilai asli yang dimasukkan user
            const cleanPhone = value.replace(/\D/g, '');
            let formattedValue = value;
            
            // Format untuk tampilan yang lebih baik
            if (cleanPhone.startsWith('62')) {
                formattedValue = '+62 ' + cleanPhone.substring(2);
            } else if (cleanPhone.startsWith('0')) {
                formattedValue = '+62 ' + cleanPhone.substring(1);
            } else if (cleanPhone.startsWith('8')) {
                formattedValue = '+62 ' + cleanPhone;
            }
            
            e.target.value = formattedValue;
        }
    });
}

// Enhanced form navigation dengan auto-scroll untuk mobile
const formInputs = [
    document.getElementById('name'),
    document.getElementById('email'),
    document.getElementById('password'),
    document.getElementById('phone'),
    document.getElementById('address')
].filter(input => input !== null);

formInputs.forEach((input, index) => {
    input.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            
            // Jika ini bukan input terakhir, pindah ke input berikutnya
            if (index < formInputs.length - 1) {
                formInputs[index + 1].focus();
                
                // Auto-scroll untuk mobile agar input tidak tertutup keyboard
                if (window.innerWidth <= 768) {
                    setTimeout(() => {
                        const inputRect = formInputs[index + 1].getBoundingClientRect();
                        const isInputVisible = (
                            inputRect.top >= 0 &&
                            inputRect.left >= 0 &&
                            inputRect.bottom <= (window.innerHeight || document.documentElement.clientHeight) &&
                            inputRect.right <= (window.innerWidth || document.documentElement.clientWidth)
                        );
                        
                        if (!isInputVisible) {
                            // Scroll ke input dengan offset untuk memberi ruang keyboard
                            const offset = 100;
                            const elementPosition = formInputs[index + 1].offsetTop - offset;
                            window.scrollTo({
                                top: elementPosition,
                                behavior: 'smooth'
                            });
                        }
                    }, 100);
                }
            } else {
                // Jika ini input terakhir, fokus ke file upload
                const fileUploadLabel = document.querySelector('.file-upload-label');
                if (fileUploadLabel) {
                    fileUploadLabel.focus();
                    
                    // Auto-scroll untuk mobile
                    if (window.innerWidth <= 768) {
                        setTimeout(() => {
                            const labelRect = fileUploadLabel.getBoundingClientRect();
                            const isLabelVisible = (
                                labelRect.top >= 0 &&
                                labelRect.left >= 0 &&
                                labelRect.bottom <= (window.innerHeight || document.documentElement.clientHeight) &&
                                labelRect.right <= (window.innerWidth || document.documentElement.clientWidth)
                            );
                            
                            if (!isLabelVisible) {
                                const offset = 100;
                                const elementPosition = fileUploadLabel.offsetTop - offset;
                                window.scrollTo({
                                    top: elementPosition,
                                    behavior: 'smooth'
                                });
                            }
                        }, 100);
                    }
                }
            }
        }
    });
    
    // Auto-scroll saat input mendapat fokus (untuk kasus klik/tap)
    input.addEventListener('focus', function() {
        if (window.innerWidth <= 768) {
            setTimeout(() => {
                const inputRect = this.getBoundingClientRect();
                const isInputVisible = (
                    inputRect.top >= 0 &&
                    inputRect.left >= 0 &&
                    inputRect.bottom <= (window.innerHeight || document.documentElement.clientHeight) &&
                    inputRect.right <= (window.innerWidth || document.documentElement.clientWidth)
                );
                
                if (!isInputVisible) {
                    const offset = 150; // Offset lebih besar untuk memberi ruang keyboard
                    const elementPosition = this.offsetTop - offset;
                    window.scrollTo({
                        top: elementPosition,
                        behavior: 'smooth'
                    });
                }
            }, 300);
        }
    });
});

// Auto-focus pada field pertama
document.addEventListener('DOMContentLoaded', function() {
    const firstInput = document.getElementById('name');
    if (firstInput) {
        setTimeout(() => {
            firstInput.focus();
        }, 500);
    }
});

// Form validation dengan notifikasi custom
const registerForm = document.getElementById('register-form');

if (registerForm) {
    registerForm.addEventListener('submit', function(e) {
        const name = document.getElementById('name').value;
        const email = document.getElementById('email').value;
        const password = document.getElementById('password').value;
        const phone = document.getElementById('phone').value;
        const address = document.getElementById('address').value;
        
        let errors = [];
        
        // Validasi nama
        if (name.trim() === '') {
            errors.push('Nama lengkap harus diisi');
        }
        
        // Validasi email
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email)) {
            errors.push('Format email tidak valid');
        }
        
        // Validasi password
        if (password.length < 8) {
            errors.push('Password harus minimal 8 karakter');
        }
        
        // Validasi nomor telepon
        if (!validatePhoneNumber(phone)) {
            errors.push('Format nomor telepon tidak valid. Gunakan format: 08xxxxxxxxxx, 628xxxxxxxxxx, atau +628xxxxxxxxxx');
        }
        
        // Validasi alamat
        if (address.trim() === '') {
            errors.push('Alamat harus diisi');
        }
        
        // Jika ada error, tampilkan notifikasi
        if (errors.length > 0) {
            e.preventDefault();
            
            // Hapus notifikasi error sebelumnya jika ada
            const existingAlerts = document.querySelectorAll('.error-message:not([data-persistent])');
            existingAlerts.forEach(alert => alert.remove());
            
            // Buat notifikasi error baru
            const errorAlert = document.createElement('div');
            errorAlert.className = 'error-message';
            errorAlert.setAttribute('role', 'alert');
            errorAlert.setAttribute('aria-live', 'assertive');
            errorAlert.setAttribute('aria-atomic', 'true');
            errorAlert.innerHTML = '<i class="fas fa-exclamation-circle"></i> <strong>Error:</strong> ' + errors.join('<br>');

            // Sisipkan notifikasi di atas form
            const backButton = document.querySelector('.back-button');
            if (backButton && backButton.nextElementSibling) {
                backButton.parentNode.insertBefore(errorAlert, backButton.nextElementSibling);
            }

            // Scroll ke atas untuk melihat notifikasi
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });

            return false;
        }
    });
}

// Real-time validation feedback
document.querySelectorAll('input[required], textarea[required]').forEach(input => {
    input.addEventListener('blur', function() {
        validateField(this);
    });
    
    input.addEventListener('input', function() {
        // Hapus error styling saat user mulai mengetik
        if (this.classList.contains('error')) {
            this.classList.remove('error');
            this.style.borderColor = '#7FB685';
        }
    });
});

function validateField(field) {
    const value = field.value.trim();
    
    if (value === '') {
        field.classList.add('error');
        field.style.borderColor = '#ff7675';
        return false;
    }
    
    // Validasi spesifik berdasarkan tipe field
    switch(field.type) {
        case 'email':
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(value)) {
                field.classList.add('error');
                field.style.borderColor = '#ff7675';
                return false;
            }
            break;
            
        case 'password':
            if (value.length < 8) {
                field.classList.add('error');
                field.style.borderColor = '#ff7675';
                return false;
            }
            break;
            
        case 'tel':
            if (!validatePhoneNumber(value)) {
                field.classList.add('error');
                field.style.borderColor = '#ff7675';
                return false;
            }
            break;
    }
    
    // Validasi textarea
    if (field.tagName === 'TEXTAREA' && value === '') {
        field.classList.add('error');
        field.style.borderColor = '#ff7675';
        return false;
    }
    
    field.classList.remove('error');
    field.style.borderColor = '#7FB685';
    return true;
}

// Password strength indicator
const passwordField = document.getElementById('password');
if (passwordField) {
    const strengthIndicator = document.getElementById('password-strength');

    passwordField.addEventListener('input', function() {
        const password = this.value;
        let strength = 0;
        let message = '';
        let color = '';

        if (password.length === 0) {
            message = '';
            strengthIndicator.textContent = message;
            strengthIndicator.style.color = '';
            return;
        }

        if (password.length < 8) {
            message = 'Password lemah - minimal 8 karakter';
            color = '#ff7675';
        } else if (password.length >= 8) {
            strength++;
        }

        if (/[A-Z]/.test(password)) strength++;
        if (/[0-9]/.test(password)) strength++;
        if (/[^A-Za-z0-9]/.test(password)) strength++;

        switch(strength) {
            case 1:
                message = 'Password lemah';
                color = '#ff7675';
                break;
            case 2:
                message = 'Password cukup';
                color = '#f39c12';
                break;
            case 3:
                message = 'Password kuat';
                color = '#27ae60';
                break;
            case 4:
                message = 'Password sangat kuat';
                color = '#2ecc71';
                break;
        }

        strengthIndicator.textContent = message;
        strengthIndicator.style.color = color;
    });
}

// Address character counter
const addressField = document.getElementById('address');
if (addressField) {
    const counter = document.getElementById('address-counter');
    
    function updateCounter() {
        const length = addressField.value.length;
        counter.textContent = `${length}/500 karakter`;
        
        if (length > 450) {
            counter.style.color = '#f39c12';
        } else {
            counter.style.color = '#7F8C8D';
        }
    }
    
    addressField.addEventListener('input', updateCounter);
    updateCounter();
}

// Enhanced file upload with preview
if (fileInput) {
    const previewContainer = document.getElementById('image-preview');
    
    fileInput.addEventListener('change', function() {
        const file = this.files[0];
        if (file) {
            // Check file size (max 5MB)
            const maxSize = 5 * 1024 * 1024;
            if (file.size > maxSize) {
                fileName.textContent = 'File terlalu besar (maksimal 5MB)';
                fileName.style.color = '#ff7675';
                this.value = '';
                previewContainer.innerHTML = '';
            } else {
                fileName.textContent = file.name;
                fileName.style.color = '#27ae60';
                
                // Preview image functionality
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewContainer.innerHTML = `
                        <img src="${e.target.result}" alt="Preview foto profil">
                        <p class="text-xs text-gray-600 mt-1">Preview foto profil</p>
                    `;
                };
                reader.readAsDataURL(file);
            }
        } else {
            fileName.textContent = 'Belum ada file dipilih';
            fileName.style.color = '';
            previewContainer.innerHTML = '';
        }
    });
}

// Form submission loading state
if (registerForm) {
    registerForm.addEventListener('submit', function() {
        const submitButton = this.querySelector('.btn-register');
        const registerText = document.getElementById('register-text');
        const originalText = registerText.innerHTML;
        
        registerText.innerHTML = '<div class="loading"></div> Mendaftarkan...';
        submitButton.disabled = true;
        
        // Re-enable button after 10 seconds (safety measure)
        setTimeout(() => {
            registerText.innerHTML = originalText;
            submitButton.disabled = false;
        }, 10000);
    });
}

// Keyboard navigation untuk accessibility
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        // Close mobile menu
        if (navLinks && navLinks.classList.contains('open')) {
            hamburger.click();
        }
    }
});

// Prevent double-tap zoom on mobile
let lastTouchEnd = 0;
document.addEventListener('touchend', function (event) {
    const now = (new Date()).getTime();
    if (now - lastTouchEnd <= 300) {
        event.preventDefault();
    }
    lastTouchEnd = now;
}, false);

// Enhanced mobile experience
if (window.innerWidth <= 768) {
    // Add CSS for mobile optimization
    const mobileStyle = document.createElement('style');
    mobileStyle.textContent = `
        @media (max-width: 768px) {
            input[type="text"],
            input[type="email"],
            input[type="password"],
            input[type="tel"],
            textarea {
                font-size: 16px !important; /* Prevent zoom on iOS */
            }
            
            body {
                -webkit-overflow-scrolling: touch;
            }
            
            /* Improve touch targets */
            .btn-register,
            .file-upload-label,
            .nav-links a {
                min-height: 44px;
                display: flex;
                align-items: center;
            }
            
            /* Better focus states for touch */
            input:focus,
            textarea:focus,
            button:focus {
                outline: 2px solid var(--accent-color);
                outline-offset: 2px;
            }
        }
    `;
    document.head.appendChild(mobileStyle);
}

// Initialize semua fungsi saat DOM siap
document.addEventListener('DOMContentLoaded', function() {
    console.log('✅ Register page EsTehLegenda Djasmin loaded successfully!');
    console.log('✅ Error database FIXED: Query INSERT diperbaiki');
    console.log('✅ Tampilan mobile dioptimalkan lebih kecil');
    console.log('✅ Teks "Djasmin" telah ditambahkan di logo');
    console.log('✅ Form register dengan validasi real-time siap digunakan');
});

// Performance monitoring
window.addEventListener('load', function() {
    const loadTime = performance.timing.loadEventEnd - performance.timing.navigationStart;
    console.log(`Page load time: ${loadTime}ms`);
});
</script>
</body>
</html>
               