<?php
session_start();
include('../config/config.php');

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_email = $_SESSION['user_email'];
$query = "SELECT * FROM users WHERE id='$user_id'";
$result = mysqli_query($conn, $query);
$user = mysqli_fetch_assoc($result);

// Hitung jumlah item di cart untuk ditampilkan di header
$cartCount = isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'qty')) : 0;

// Ambil pesanan berdasarkan nama user
$user_name = mysqli_real_escape_string($conn, $user['name']);

// Hitung jumlah pesanan baru untuk notifikasi
$newOrdersQuery = "SELECT COUNT(*) as new_orders FROM pemesanan WHERE nama_pemesan='$user_name' AND status_pesanan='Menunggu Konfirmasi'";
$newOrdersResult = mysqli_query($conn, $newOrdersQuery);
$newOrdersData = mysqli_fetch_assoc($newOrdersResult);
$newOrdersCount = $newOrdersData['new_orders'];

// Ambil notifikasi balasan pesan dari admin
$notificationsQuery = "SELECT * FROM user_notifications WHERE user_email='$user_email' ORDER BY created_at DESC LIMIT 10";
$notificationsResult = mysqli_query($conn, $notificationsQuery);
$notifications = [];
$unreadNotificationsCount = 0;

while ($row = mysqli_fetch_assoc($notificationsResult)) {
    $notifications[] = $row;
    if ($row['is_read'] == 0) {
        $unreadNotificationsCount++;
    }
}

// Update status notifikasi menjadi sudah dibaca jika ada notifikasi baru
if ($unreadNotificationsCount > 0) {
    $updateNotificationsQuery = "UPDATE user_notifications SET is_read=1 WHERE user_email='$user_email' AND is_read=0";
    mysqli_query($conn, $updateNotificationsQuery);
}

// Ambil riwayat pesanan user berdasarkan nama
$ordersQuery = "SELECT * FROM pemesanan WHERE nama_pemesan='$user_name' ORDER BY tanggal_pemesanan DESC LIMIT 10";
$ordersResult = mysqli_query($conn, $ordersQuery);
$orders = [];
while ($row = mysqli_fetch_assoc($ordersResult)) {
    $orders[] = $row;
}

// Ambil riwayat balasan pesan kontak
$contactRepliesQuery = "SELECT cr.*, cm.subject, cm.message as original_message 
                       FROM contact_replies cr 
                       JOIN contact_messages cm ON cr.contact_id = cm.id 
                       WHERE cm.email='$user_email' 
                       ORDER BY cr.created_at DESC LIMIT 5";
$contactRepliesResult = mysqli_query($conn, $contactRepliesQuery);
$contactReplies = [];
while ($row = mysqli_fetch_assoc($contactRepliesResult)) {
    $contactReplies[] = $row;
}

// Hitung statistik pesanan
$statsQuery = "SELECT 
    COUNT(*) as total_orders,
    SUM(total_harga) as total_spent,
    AVG(total_harga) as avg_order
    FROM pemesanan 
    WHERE nama_pemesan='$user_name'";
$statsResult = mysqli_query($conn, $statsQuery);
$stats = mysqli_fetch_assoc($statsResult);

$isLoggedIn = isset($_SESSION['user_id']);
$userName = $_SESSION['user_name'] ?? '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);

    $update_query = "UPDATE users SET name='$name', phone='$phone', address='$address' WHERE id='$user_id'";
    if (mysqli_query($conn, $update_query)) {
        $_SESSION['success'] = "Data berhasil diperbarui!";
        header('Location: akuns.php');
        exit();
    } else {
        $_SESSION['error'] = "Error: " . mysqli_error($conn);
    }
}

// Handle photo upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['photo'])) {
    $target_dir = "../uploads/";
    $target_file = $target_dir . basename($_FILES["photo"]["name"]);
    $uploadOk = 1;
    $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
    
    // Check if image file is a actual image or fake image
    $check = getimagesize($_FILES["photo"]["tmp_name"]);
    if($check !== false) {
        $uploadOk = 1;
    } else {
        $_SESSION['error'] = "File bukan gambar.";
        $uploadOk = 0;
    }
    
    // Check file size
    if ($_FILES["photo"]["size"] > 500000) {
        $_SESSION['error'] = "Maaf, file terlalu besar.";
        $uploadOk = 0;
    }
    
    // Allow certain file formats
    if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg"
    && $imageFileType != "gif" ) {
        $_SESSION['error'] = "Maaf, hanya file JPG, JPEG, PNG & GIF yang diizinkan.";
        $uploadOk = 0;
    }
    
    // Check if $uploadOk is set to 0 by an error
    if ($uploadOk == 1) {
        if (move_uploaded_file($_FILES["photo"]["tmp_name"], $target_file)) {
            $update_photo_query = "UPDATE users SET photo='" . basename($_FILES["photo"]["name"]) . "' WHERE id='$user_id'";
            if (mysqli_query($conn, $update_photo_query)) {
                $_SESSION['success'] = "Foto profil berhasil diupload!";
            } else {
                $_SESSION['error'] = "Error updating photo: " . mysqli_error($conn);
            }
        } else {
            $_SESSION['error'] = "Maaf, terjadi error saat upload file.";
        }
    }
    header('Location: akuns.php');
    exit();
}

$error_msg = $_SESSION['error'] ?? '';
$success_msg = $_SESSION['success'] ?? '';
unset($_SESSION['error'], $_SESSION['success']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" />
    <title>Profil - Es Teh Legenda Djasmin</title>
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
            background: var(--background-gradient), url('https://images.unsplash.com/photo-1570475735025-6cd1cd5d779a?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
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
        
        /* Header & Navigation - DIUPDATE DENGAN DJASMIN */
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
            text-decoration: none;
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
        
        /* Hamburger Menu Styles */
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
            padding: 160px 15px 0;
            background: var(--background-gradient), url('https://images.unsplash.com/photo-1570475735025-6cd1cd5d779a?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80');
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

        /* Main Content */
        .main-content {
            display: flex;
            margin: 30px 0;
            gap: 30px;
        }

        /* Sidebar */
        .sidebar {
            width: 300px;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            box-shadow: var(--shadow);
            padding: 25px;
            backdrop-filter: blur(10px);
            height: fit-content;
            position: sticky;
            top: 120px;
        }

        .profile-card {
            text-align: center;
            padding-bottom: 25px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
            margin-bottom: 25px;
        }

        .profile-img {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            margin: 0 auto 15px;
            border: 4px solid var(--accent-color);
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.2);
        }

        .profile-card h2 {
            font-size: 1.4rem;
            margin-bottom: 5px;
            color: var(--text-color);
        }

        .profile-card p {
            color: var(--text-light);
            font-size: 14px;
            margin-bottom: 10px;
        }

        .member-badge {
            display: inline-block;
            background: linear-gradient(135deg, var(--accent-color), var(--accent-dark));
            color: var(--white);
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-top: 10px;
            box-shadow: 0 4px 10px rgba(255, 159, 28, 0.3);
        }

        .menu-items {
            list-style: none;
        }

        .menu-items li {
            margin-bottom: 8px;
        }

        .menu-items a {
            display: flex;
            align-items: center;
            padding: 12px 15px;
            text-decoration: none;
            color: var(--text-color);
            border-radius: 10px;
            transition: var(--transition);
            font-weight: 500;
        }

        .menu-items a i {
            margin-right: 12px;
            width: 20px;
            text-align: center;
            font-size: 18px;
        }

        .menu-items a:hover {
            background: rgba(46, 139, 87, 0.1);
            color: var(--primary-color);
        }

        .menu-items a.active {
            background: var(--primary-color);
            color: var(--white);
            box-shadow: 0 4px 10px rgba(46, 139, 87, 0.3);
        }

        /* Profile Content */
        .profile-content {
            flex: 1;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            box-shadow: var(--shadow);
            padding: 30px;
            backdrop-filter: blur(10px);
        }

        .content-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
        }

        .content-header h2 {
            font-size: 28px;
            color: var(--primary-color);
        }

        .edit-btn {
            background: var(--accent-color);
            color: var(--white);
            border: none;
            padding: 10px 20px;
            border-radius: 50px;
            cursor: pointer;
            font-weight: 600;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 10px rgba(255, 159, 28, 0.3);
        }

        .edit-btn:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(255, 159, 28, 0.4);
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: var(--white);
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            text-align: center;
            transition: var(--transition);
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 24px;
            color: var(--white);
        }

        .stat-icon.orders {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
        }

        .stat-icon.pending {
            background: linear-gradient(135deg, var(--accent-color), var(--accent-dark));
        }

        .stat-icon.spent {
            background: linear-gradient(135deg, var(--secondary-color), var(--secondary-light));
        }

        .stat-card h3 {
            font-size: 1.8rem;
            margin-bottom: 5px;
            color: var(--text-color);
        }

        .stat-card p {
            color: var(--text-light);
            font-size: 14px;
        }

        /* Info Sections */
        .info-section {
            margin-bottom: 30px;
        }

        .info-section h3 {
            font-size: 20px;
            margin-bottom: 15px;
            color: var(--primary-color);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .info-section h3 i {
            color: var(--accent-color);
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .info-item {
            margin-bottom: 15px;
        }

        .info-item label {
            display: block;
            font-weight: 500;
            margin-bottom: 5px;
            color: var(--text-light);
            font-size: 14px;
        }

        .info-item p {
            font-size: 16px;
            color: var(--text-color);
        }

        /* Order History */
        .order-history {
            margin-top: 30px;
        }

        .order-card {
            background: var(--white);
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid rgba(0, 0, 0, 0.05);
            transition: var(--transition);
        }

        .order-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .order-info h4 {
            font-size: 16px;
            margin-bottom: 5px;
        }

        .order-info p {
            font-size: 14px;
            color: var(--text-light);
        }

        .order-status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-completed {
            background: rgba(40, 167, 69, 0.1);
            color: #28a745;
        }

        .status-pending {
            background: rgba(255, 193, 7, 0.1);
            color: #ffc107;
        }

        .status-cancelled {
            background: rgba(220, 53, 69, 0.1);
            color: #dc3545;
        }

        /* Notifications */
        .notifications-section {
            margin-top: 30px;
        }

        .notification-item {
            background: var(--white);
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            display: flex;
            align-items: flex-start;
            gap: 15px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid rgba(0, 0, 0, 0.05);
            transition: var(--transition);
        }

        .notification-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .notification-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            flex-shrink: 0;
        }

        .notification-icon.info {
            background: var(--primary-color);
        }

        .notification-icon.warning {
            background: var(--accent-color);
        }

        .notification-icon.success {
            background: #28a745;
        }

        .notification-content h4 {
            font-size: 16px;
            margin-bottom: 5px;
        }

        .notification-content p {
            font-size: 14px;
            color: var(--text-light);
            margin-bottom: 5px;
        }

        .notification-time {
            font-size: 12px;
            color: var(--text-light);
        }

        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 30px;
        }

        .action-btn {
            background: var(--white);
            border: 2px solid var(--primary-light);
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-decoration: none;
            color: var(--text-color);
        }

        .action-btn:hover {
            background: var(--primary-color);
            color: var(--white);
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(46, 139, 87, 0.2);
        }

        .action-btn i {
            font-size: 24px;
        }

        .action-btn span {
            font-weight: 500;
            font-size: 14px;
        }

        /* Floating Action Buttons */
        .floating-actions {
            position: fixed;
            bottom: 30px;
            right: 30px;
            display: flex;
            flex-direction: column;
            gap: 15px;
            z-index: 999;
        }

        .floating-btn {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--accent-color);
            color: var(--white);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 15px rgba(255, 159, 28, 0.4);
            cursor: pointer;
            transition: var(--transition);
            position: relative;
            text-decoration: none;
            border: none;
        }

        .floating-btn:hover {
            transform: scale(1.1);
            background: var(--accent-dark);
        }

        .floating-btn.notifications {
            background: var(--secondary-color);
        }

        .floating-btn.orders {
            background: var(--primary-color);
        }

        .floating-count {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--secondary-color);
            color: var(--white);
            font-size: 12px;
            width: 22px;
            height: 22px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }

        .floating-btn.notifications .floating-count {
            background: var(--accent-color);
        }

        .floating-btn.orders .floating-count {
            background: var(--accent-color);
        }

        /* Footer */
        footer {
            background: rgba(44, 62, 80, 0.95);
            color: var(--white);
            padding: 60px 0 30px;
            margin-top: 80px;
        }
        
        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
            margin-bottom: 40px;
        }
        
        .footer-column h3 {
            font-size: 1.3rem;
            margin-bottom: 20px;
            color: var(--accent-color);
        }
        
        .footer-links {
            list-style: none;
        }
        
        .footer-links li {
            margin-bottom: 10px;
        }
        
        .footer-links a {
            color: rgba(255, 255, 255, 0.7);
            text-decoration: none;
            transition: var(--transition);
        }
        
        .footer-links a:hover {
            color: var(--accent-color);
            padding-left: 5px;
        }
        
        .social-links {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }
        
        .social-links a {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            color: var(--white);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
            min-height: 40px;
        }
        
        .social-links a:hover {
            background: var(--accent-color);
            transform: translateY(-3px) rotate(360deg);
            animation-duration: 0.5s;
        }
        
        .footer-bottom {
            text-align: center;
            padding-top: 30px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.5);
            font-size: 14px;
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

        /* Responsive Design */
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
                padding: 140px 15px 40px;
            }
            
                        .hero h1 {
                font-size: 2.5rem;
            }
            
            .hero p {
                font-size: 1.1rem;
            }
            
            .main-content {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                position: static;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .quick-actions {
                grid-template-columns: repeat(2, 1fr);
            }

            .floating-actions {
                bottom: 20px;
                right: 20px;
            }

            .floating-btn {
                width: 55px;
                height: 55px;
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
            
            .logo-img {
                width: 40px;
                height: 40px;
                font-size: 20px;
            }
            
            .logo-text {
                font-size: 18px;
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
            
            .profile-content {
                padding: 20px;
            }
            
            .content-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .edit-btn {
                width: 100%;
                justify-content: center;
            }
            
            .quick-actions {
                grid-template-columns: 1fr;
            }

            .floating-actions {
                bottom: 15px;
                right: 15px;
            }

            .floating-btn {
                width: 50px;
                height: 50px;
                font-size: 14px;
            }

            .floating-count {
                width: 20px;
                height: 20px;
                font-size: 10px;
            }
        }

        /* Additional styles for database integration */
        .message {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            font-weight: 600;
            text-align: center;
            animation: slideIn 0.5s ease;
        }

        .error-message {
            background: linear-gradient(135deg, #f8d7da, #f5c6cb);
            color: #721c24;
            border: 1px solid #f1b0b7;
            box-shadow: 0 4px 15px rgba(220, 53, 69, 0.2);
        }

        .success-message {
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
            color: #155724;
            border: 1px solid #b1dfbb;
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.2);
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .pulse-notification {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 15px;
            max-width: 500px;
            width: 90%;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            animation: fadeInUp 0.3s ease;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--primary-color);
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--text-light);
            transition: var(--transition);
        }

        .modal-close:hover {
            color: var(--primary-color);
            transform: scale(1.1);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--primary-color);
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 1rem;
            font-family: 'Poppins', sans-serif;
            transition: var(--transition);
            background: var(--white);
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(46, 139, 87, 0.1);
        }

        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }

        .btn-update {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: var(--white);
            padding: 14px 30px;
            border: none;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1.1rem;
            cursor: pointer;
            transition: var(--transition);
            box-shadow: 0 6px 20px rgba(46, 139, 87, 0.4);
            width: 100%;
            margin-top: 10px;
        }

        .btn-update:hover {
            background: linear-gradient(135deg, var(--primary-dark), var(--primary-color));
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(46, 139, 87, 0.6);
        }

        .photo-upload-btn {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background: var(--primary-color);
            color: white;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--transition);
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }

        .photo-upload-btn:hover {
            background: var(--primary-dark);
            transform: scale(1.1);
        }

        .profile-pic-container {
            position: relative;
            display: inline-block;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header id="header">
        <div class="container">
            <nav class="navbar" role="navigation" aria-label="Primary Navigation">
                <!-- MODIFIKASI: Logo dengan Djasmin -->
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
                
                <!-- Hamburger Menu -->
                <button class="hamburger" aria-label="Toggle menu" aria-expanded="false" aria-controls="primary-menu">
                    <div></div>
                    <div></div>
                    <div></div>
                </button>
                
                <ul class="nav-links" id="primary-menu" role="menubar">
                    <li role="none"><a href="../index.php" role="menuitem" tabindex="0">Beranda</a></li>
                    <li role="none"><a href="menu.php" role="menuitem" tabindex="0">Menu</a></li>
                    <li role="none"><a href="contact.php" role="menuitem" tabindex="0">Kontak</a></li>
                    <li role="none"><a href="akuns.php" role="menuitem" tabindex="0" class="active">Profil</a></li>
                </ul>
                
                <div class="header-actions">
                    <!-- Hanya cart icon yang tersisa -->
                    <a href="cart.php" class="cart-icon" id="cartIcon" aria-label="Keranjang Belanja" role="button" tabindex="0">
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
            <h1>Profil Saya</h1>
            <p>Kelola informasi pribadi, pesanan, dan preferensi Anda di Es Teh Legenda Djasmin</p>
        </div>
    </section>

    <!-- Main Content -->
    <div class="container">
        <?php if ($error_msg): ?>
            <div class="message error-message" role="alert" aria-live="assertive"><?= htmlspecialchars($error_msg) ?></div>
        <?php endif; ?>
        <?php if ($success_msg): ?>
            <div class="message success-message" role="alert" aria-live="polite"><?= htmlspecialchars($success_msg) ?></div>
        <?php endif; ?>

        <div class="main-content">
            <!-- Sidebar -->
            <div class="sidebar">
                <div class="profile-card">
                    <div class="profile-pic-container">
                        <img src="../uploads/<?= htmlspecialchars($user['photo'] ?? 'default.jpg') ?>" 
                             alt="Foto Profil <?= htmlspecialchars($user['name']) ?>" 
                             class="profile-img"
                             onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($user['name']) ?>&background=2E8B57&color=fff&size=150'">
                        <div class="photo-upload-btn" onclick="openPhotoModal()" title="Ubah Foto Profil">
                            <i class="fas fa-camera"></i>
                        </div>
                    </div>
                    <h2><?= htmlspecialchars($user['name']) ?></h2>
                    <p><?= htmlspecialchars($user['email']) ?></p>
                    <div class="member-badge">Member Gold</div>
                </div>
                <ul class="menu-items">
                    <li><a href="#" class="active"><i class="fas fa-user"></i> Profil Saya</a></li>
                    <li><a href="orders.php"><i class="fas fa-shopping-bag"></i> Pesanan Saya</a></li>
                    <li><a href="favorites.php"><i class="fas fa-heart"></i> Favorit Saya</a></li>
                    <li><a href="addresses.php"><i class="fas fa-map-marker-alt"></i> Alamat Saya</a></li>
                    <li><a href="rewards.php"><i class="fas fa-gift"></i> Poin & Hadiah</a></li>
                    <li><a href="settings.php"><i class="fas fa-cog"></i> Pengaturan</a></li>
                    <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Keluar</a></li>
                </ul>
            </div>

            <!-- Profile Content -->
            <div class="profile-content">
                <div class="content-header">
                    <h2>Informasi Profil</h2>
                    <button class="edit-btn" id="editProfileBtn"><i class="fas fa-edit"></i> Edit Profil</button>
                </div>

                <!-- Stats Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon orders">
                            <i class="fas fa-shopping-bag"></i>
                        </div>
                        <h3><?= $stats['total_orders'] ?? 0 ?></h3>
                        <p>Total Pesanan</p>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon pending">
                            <i class="fas fa-clock"></i>
                        </div>
                        <h3><?= $newOrdersCount ?></h3>
                        <p>Menunggu Konfirmasi</p>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon spent">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                        <h3>Rp <?= number_format($stats['total_spent'] ?? 0, 0, ',', '.') ?></h3>
                        <p>Total Pengeluaran</p>
                    </div>
                </div>

                <!-- Personal Information -->
                <div class="info-section">
                    <h3><i class="fas fa-user-circle"></i> Informasi Pribadi</h3>
                    <div class="info-grid">
                        <div class="info-item">
                            <label>Nama Lengkap</label>
                            <p><?= htmlspecialchars($user['name']) ?></p>
                        </div>
                        <div class="info-item">
                            <label>Email</label>
                            <p><?= htmlspecialchars($user['email']) ?></p>
                        </div>
                        <div class="info-item">
                            <label>Nomor Telepon</label>
                            <p><?= htmlspecialchars($user['phone'] ?? '-') ?></p>
                        </div>
                        <div class="info-item">
                            <label>Member Sejak</label>
                            <p><?= date('d F Y', strtotime($user['created_at'] ?? 'now')) ?></p>
                        </div>
                    </div>
                </div>

                <!-- Address Information -->
                <div class="info-section">
                    <h3><i class="fas fa-map-marker-alt"></i> Alamat Utama</h3>
                    <div class="info-item">
                        <p><?= nl2br(htmlspecialchars($user['address'] ?? 'Belum ada alamat yang ditambahkan')) ?></p>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="quick-actions">
                    <a href="menu.php" class="action-btn">
                        <i class="fas fa-utensils"></i>
                        <span>Pesan Sekarang</span>
                    </a>
                    <a href="orders.php" class="action-btn">
                        <i class="fas fa-history"></i>
                        <span>Riwayat Pesanan</span>
                    </a>
                    <a href="favorites.php" class="action-btn">
                        <i class="fas fa-heart"></i>
                        <span>Favorit Saya</span>
                    </a>
                    <a href="settings.php" class="action-btn">
                        <i class="fas fa-cog"></i>
                        <span>Pengaturan</span>
                    </a>
                </div>

                <!-- Order History -->
                <?php if (!empty($orders)): ?>
                <div class="info-section" id="orders">
                    <h3><i class="fas fa-history"></i> Riwayat Pesanan Terbaru</h3>
                    <div class="order-history">
                        <?php foreach ($orders as $order): 
                            $statusClass = '';
                            $statusText = '';
                            switch($order['status_pesanan']) {
                                case 'Menunggu Konfirmasi':
                                    $statusClass = 'pending';
                                    $statusText = 'Menunggu';
                                    break;
                                case 'Diproses':
                                    $statusClass = 'pending';
                                    $statusText = 'Diproses';
                                    break;
                                case 'Selesai':
                                    $statusClass = 'completed';
                                    $statusText = 'Selesai';
                                    break;
                                case 'Dibatalkan':
                                    $statusClass = 'cancelled';
                                    $statusText = 'Dibatalkan';
                                    break;
                                default:
                                    $statusClass = 'pending';
                                    $statusText = $order['status_pesanan'];
                            }
                        ?>
                        <div class="order-card">
                            <div class="order-info">
                                <h4>Order #<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?></h4>
                                <p><?= date('d F Y, H:i', strtotime($order['tanggal_pemesanan'])) ?> • Rp <?= number_format($order['total_harga'], 0, ',', '.') ?></p>
                            </div>
                            <div class="order-status status-<?= $statusClass ?>">
                                <?= $statusText ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Notifications -->
                <?php if (!empty($notifications) || !empty($contactReplies)): ?>
                <div class="notifications-section" id="notifications">
                    <h3><i class="fas fa-bell"></i> Notifikasi Terbaru</h3>
                    
                    <?php foreach ($notifications as $notification): ?>
                    <div class="notification-item">
                        <div class="notification-icon info">
                            <i class="fas fa-info-circle"></i>
                        </div>
                        <div class="notification-content">
                            <h4>Pemberitahuan Sistem</h4>
                            <p><?= htmlspecialchars($notification['message']) ?></p>
                            <div class="notification-time"><?= date('d F Y, H:i', strtotime($notification['created_at'])) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>

                    <?php foreach ($contactReplies as $reply): ?>
                    <div class="notification-item">
                        <div class="notification-icon success">
                            <i class="fas fa-reply"></i>
                        </div>
                        <div class="notification-content">
                            <h4>Balasan: <?= htmlspecialchars($reply['subject']) ?></h4>
                            <p><?= htmlspecialchars($reply['reply_message']) ?></p>
                            <div class="notification-time"><?= date('d F Y, H:i', strtotime($reply['created_at'])) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Floating Action Buttons -->
    <div class="floating-actions">
        <a href="#notifications" class="floating-btn notifications" aria-label="Notifikasi" role="button" tabindex="0">
            <i class="fas fa-bell"></i>
            <?php if ($unreadNotificationsCount > 0): ?>
                <span class="floating-count pulse-notification" aria-live="polite" aria-atomic="true"><?= $unreadNotificationsCount ?></span>
            <?php endif; ?>
        </a>

        <a href="#orders" class="floating-btn orders" aria-label="Pesanan Saya" role="button" tabindex="0">
            <i class="fas fa-clipboard-list"></i>
            <?php if ($newOrdersCount > 0): ?>
                <span class="floating-count pulse-notification" aria-live="polite" aria-atomic="true"><?= $newOrdersCount ?></span>
            <?php endif; ?>
        </a>
    </div>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-column">
                    <h3>Es Teh Legenda Djasmin</h3>
                    <p>Menghadirkan cita rasa es teh legendaris dengan sentuhan modern Djasmin. Setiap tegukan adalah cerita, setiap rasa adalah kenangan.</p>
                    <div class="social-links">
                        <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                        <a href="#" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                        <a href="#" aria-label="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                    </div>
                </div>
                <div class="footer-column">
                    <h3>Link Cepat</h3>
                    <ul class="footer-links">
                        <li><a href="../index.php">Beranda</a></li>
                        <li><a href="menu.php">Menu</a></li>
                        <li><a href="contact.php">Kontak</a></li>
                        <li><a href="akuns.php">Profil</a></li>
                    </ul>
                </div>
                <div class="footer-column">
                    <h3>Kontak</h3>
                    <ul class="footer-links">
                        <li><i class="fas fa-map-marker-alt"></i>Kampung batu nunggul RT 004 RW 009, sukatani rajeg</li>
                        <li><i class="fas fa-phone"></i>+62 821-1140-2770</li>
                        <li><i class="fas fa-envelope"></i> info@estehlegenda.com</li>
                        <li><i class="fas fa-clock"></i> Buka setiap hari 09:00 - 17:00</li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2024 Es Teh Legenda Djasmin. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Edit Profile Modal -->
    <div class="modal" id="editProfileModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Profil</h3>
                <button class="modal-close" onclick="closeEditProfileModal()">&times;</button>
            </div>
            <form method="POST">
                <div class="form-group">
                    <label for="name">Nama Lengkap</label>
                    <input type="text" id="name" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="phone">Nomor Telepon</label>
                    <input type="tel" id="phone" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" placeholder="Masukkan nomor telepon">
                </div>
                <div class="form-group">
                    <label for="address">Alamat Lengkap</label>
                    <textarea id="address" name="address" required placeholder="Masukkan alamat lengkap"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                </div>
                <button type="submit" name="update" class="btn-update">
                    <i class="fas fa-sync-alt"></i> Perbarui Profil
                </button>
            </form>
        </div>
    </div>

    <!-- Photo Upload Modal -->
    <div class="modal" id="photoModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Ubah Foto Profil</h3>
                <button class="modal-close" onclick="closePhotoModal()">&times;</button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="photo">Pilih Foto</label>
                    <input type="file" id="photo" name="photo" accept="image/*" required>
                    <small style="color: var(--text-light); margin-top: 5px; display: block;">
                        Format: JPG, PNG, GIF (Maks. 500KB)
                    </small>
                </div>
                <button type="submit" class="btn-update">
                    <i class="fas fa-upload"></i> Upload Foto
                </button>
            </form>
        </div>
    </div>

    <script>
        // Mobile Navigation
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

        // Edit Profile Modal
        document.getElementById('editProfileBtn')?.addEventListener('click', function() {
            document.getElementById('editProfileModal').style.display = 'flex';
        });

        function closeEditProfileModal() {
            document.getElementById('editProfileModal').style.display = 'none';
        }

        // Photo Upload Modal
        function openPhotoModal() {
            document.getElementById('photoModal').style.display = 'flex';
        }

        function closePhotoModal() {
            document.getElementById('photoModal').style.display = 'none';
        }

        // Close modals when clicking outside
        window.addEventListener('click', (e) => {
            const editModal = document.getElementById('editProfileModal');
            const photoModal = document.getElementById('photoModal');
            
            if (e.target === editModal) {
                closeEditProfileModal();
            }
            if (e.target === photoModal) {
                closePhotoModal();
            }
        });

        // Animation on scroll
        const animatedElements = document.querySelectorAll('.stat-card, .order-card, .notification-item');
        
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, {
            threshold: 0.1
        });

        animatedElements.forEach(element => {
            element.style.opacity = '0';
            element.style.transform = 'translateY(20px)';
            element.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            observer.observe(element);
        });

        // Smooth scroll to sections for floating buttons
        document.querySelectorAll('.floating-btn').forEach(link => {
            link.addEventListener('click', (e) => {
                if (link.getAttribute('href').startsWith('#')) {
                    e.preventDefault();
                    const targetId = link.getAttribute('href').substring(1);
                    const targetElement = document.getElementById(targetId);
                    if (targetElement) {
                        targetElement.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                }
            });
        });

        // Auto-hide messages after 5 seconds
        setTimeout(() => {
            const messages = document.querySelectorAll('.message');
            messages.forEach(message => {
                message.style.opacity = '0';
                message.style.transform = 'translateY(-20px)';
                setTimeout(() => message.remove(), 500);
            });
        }, 5000);

        // Prevent logo click
        document.querySelector('.logo')?.addEventListener('click', (e) => {
            e.preventDefault();
        });

        // Enhanced animations for Djasmin text
        const djasminText = document.querySelector('.logo-text .djasmin');
        if (djasminText) {
            djasminText.addEventListener('mouseenter', function() {
                this.style.animationDuration = '1s';
            });
            
            djasminText.addEventListener('mouseleave', function() {
                this.style.animationDuration = '2s';
            });
        }

        console.log('Halaman profil Es Teh Legenda Djasmin berhasil dimuat. User: <?= htmlspecialchars($user['name']) ?>');
    </script>
</body>
</html>