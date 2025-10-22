<?php
session_start();
include('../config/config.php');

// ============================
// CEK LOGIN & AMBIL DATA USER
// ============================
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_email = $_SESSION['user_email'] ?? '';
$user_name = $_SESSION['user_name'] ?? '';

// Ambil data user lengkap dari database
$user_query = mysqli_query($conn, "SELECT * FROM users WHERE id = '$user_id'");
$user_data = mysqli_fetch_assoc($user_query);

if (!$user_data) {
    header('Location: login.php');
    exit();
}

// Gunakan data user
$user_email = $user_data['email'];
$user_name = $user_data['name'];
$user_phone = $user_data['phone'] ?? '';
$user_address = $user_data['address'] ?? '';

// ============================
// PROMO JUMAT: BELI 3 GRATIS 1
// ============================
$isFriday = (date('N') == 5); // 5 = Friday
$promoActive = $isFriday;
$freeProductAdded = false;
$eligibleForPromo = false;

// Cari produk Es Teh Original untuk promo
$freeProductQuery = mysqli_query($conn, "SELECT id, nama_produk, harga, gambar, stok FROM products WHERE nama_produk LIKE '%original%' OR nama_produk LIKE '%Original%' LIMIT 1");
$freeProductData = mysqli_fetch_assoc($freeProductQuery);

// Hitung total produk berbayar (tanpa produk gratis)
$cart = $_SESSION['cart'] ?? [];
$paidProductsCount = 0;
$freeProductIndex = null;

foreach ($cart as $index => $item) {
    // Cek jika ini adalah produk gratis - PERBAIKAN: gunakan isset() dengan benar
    if (isset($item['is_free']) && $item['is_free'] === true) {
        $freeProductIndex = $index;
        continue;
    }
    // Pastikan item memiliki qty sebelum dijumlahkan
    if (isset($item['qty'])) {
        $paidProductsCount += $item['qty'];
    }
}

// Logika promo Jumat
if ($promoActive && $freeProductData && $paidProductsCount >= 3) {
    $eligibleForPromo = true;
} else {
    // Jika tidak eligible untuk promo, hapus produk gratis jika ada
    if ($freeProductIndex !== null) {
        unset($_SESSION['cart'][$freeProductIndex]);
        $_SESSION['cart'] = array_values($_SESSION['cart']);
        $cart = $_SESSION['cart'];
    }
}

// Hitung total produk dan harga setelah modifikasi promo
$cartCount = array_sum(array_column($cart, 'qty'));

// Hitung total produk - MODIFIKASI BARU
$totalProduk = 0;
$totalPrice = 0;
$ongkir = 0; // MODIFIKASI: Default ongkir 0
$discount = 0; // Tambahkan variabel discount

// MODIFIKASI BARU: Cek apakah ada ongkir yang sudah dikonfirmasi admin
$confirmedOngkir = 0;
$ongkirConfirmed = false;
$waitingForOngkir = false;

// MODIFIKASI BARU: Cek jika ada parameter order_id untuk konfirmasi ongkir
$order_id = $_GET['order_id'] ?? null;
if ($order_id) {
    // Ambil data pesanan untuk konfirmasi ongkir
    $orderQuery = mysqli_query($conn, "SELECT * FROM pemesanan WHERE id = '$order_id' AND user_id = '$user_id'");
    if ($orderData = mysqli_fetch_assoc($orderQuery)) {
        $confirmedOngkir = $orderData['ongkir'];
        $ongkirConfirmed = true;
        $waitingForOngkir = false;
        
        // Update session dengan data pesanan untuk ditampilkan
        $_SESSION['confirmed_order'] = $orderData;
    }
}

foreach ($cart as $item) {
    $totalProduk += isset($item['qty']) ? $item['qty'] : 0;
    // Hanya hitung produk berbayar
    if (!isset($item['is_free']) || $item['is_free'] !== true) {
        $totalPrice += isset($item['price']) ? $item['price'] * $item['qty'] : 0;
    }
}

// Hitung discount dari promo
if ($eligibleForPromo && $freeProductData) {
    $discount = $freeProductData['harga'];
}

$grandTotal = $totalPrice + $ongkir - $discount;

$error_message = '';
$checkoutSuccess = false;
$order_ids = [];

// MODIFIKASI BARU: Proses konfirmasi pesanan setelah ongkir dikonfirmasi
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['confirm_order_with_ongkir'])) {
    $order_id = $_POST['order_id'];
    $confirmed_ongkir = $_POST['confirmed_ongkir'];
    
    // Update status pesanan menjadi "Menunggu Konfirmasi"
    $update_query = "UPDATE pemesanan SET status_pesanan = 'Menunggu Konfirmasi', ongkir = ? WHERE id = ? AND user_id = ?";
    $update_stmt = $conn->prepare($update_query);
    if ($update_stmt) {
        $update_stmt->bind_param("iii", $confirmed_ongkir, $order_id, $user_id);
        if ($update_stmt->execute()) {
            // Update pendapatan
            $total_pendapatan = $totalPrice + $confirmed_ongkir - $discount;
            
            $update_pendapatan = "UPDATE pendapatan SET total = total + ? WHERE id = 1";
            $update_pendapatan_stmt = $conn->prepare($update_pendapatan);
            if ($update_pendapatan_stmt) {
                $update_pendapatan_stmt->bind_param("i", $total_pendapatan);
                $update_pendapatan_stmt->execute();
                $update_pendapatan_stmt->close();
            }
            
            $checkoutSuccess = true;
            $ongkirConfirmed = false;
            unset($_SESSION['confirmed_order']);
        }
        $update_stmt->close();
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && !isset($_POST['confirm_order_with_ongkir'])) {
    $nama_pemesan = trim($_POST['nama'] ?? $user_name);
    $alamat = trim($_POST['alamat'] ?? $user_address);
    $catatan = trim($_POST['catatan'] ?? '');
    $metode_pembayaran = $_POST['metode_pembayaran'] ?? 'Transfer Bank';
    $metode_pengiriman = $_POST['metode_pengiriman'] ?? 'ambil_di_tempat'; // MODIFIKASI BARU

    // Validasi metode pengiriman - MODIFIKASI BARU
    if ($metode_pengiriman == 'antar' && $paidProductsCount < 10) {
        $error_message = "Minimal 10 produk berbayar untuk layanan antar. Total produk berbayar Anda: $paidProductsCount";
    } elseif (empty($nama_pemesan)) {
        $error_message = "Harap lengkapi nama lengkap.";
    } elseif ($metode_pengiriman == 'antar' && empty($alamat)) {
        $error_message = "Harap isi alamat pengiriman untuk layanan antar.";
    } elseif (empty($cart)) {
        $error_message = "Keranjang belanja Anda kosong.";
    } else {
        try {
            // Cek stok untuk setiap item sebelum INSERT (kecuali produk gratis)
            $stockOk = true;
            foreach ($cart as $item) {
                // Skip produk gratis dari pengecekan stok
                if (isset($item['is_free']) && $item['is_free'] === true) {
                    continue;
                }
                
                $product_id = $item['id'] ?? 0;
                $qty = (int)($item['qty'] ?? 0);
                if ($product_id > 0 && $qty > 0) {
                    $stockQuery = mysqli_query($conn, "SELECT stok FROM products WHERE id = $product_id");
                    if ($stockRow = mysqli_fetch_assoc($stockQuery)) {
                        if ((int)$stockRow['stok'] < $qty) {
                            $stockOk = false;
                            $error_message = "Stok tidak mencukupi untuk item: " . htmlspecialchars($item['name'] ?? 'Produk');
                            break;
                        }
                    }
                }
            }

            if (!$stockOk) {
                // Jangan lanjut jika stok kurang
            } else {
                // MODIFIKASI BARU: Jika metode pengiriman antar, simpan dengan status menunggu konfirmasi ongkir
                $status_pesanan = 'Menunggu Konfirmasi';
                if ($metode_pengiriman == 'antar') {
                    $status_pesanan = 'Menunggu Konfirmasi Ongkir';
                    $waitingForOngkir = true;
                }

                // Proses INSERT untuk setiap item (termasuk produk gratis)
                foreach ($cart as $item) {
                    $product_id = $item['id'] ?? 0;
                    $nama_produk = $item['name'] ?? '';
                    $jumlah = (int)($item['qty'] ?? 0);
                    $harga_satuan = (int)($item['price'] ?? 0);
                    $total_harga = $jumlah * $harga_satuan;

                    if ($product_id <= 0 || empty($nama_produk) || $jumlah <= 0) {
                        throw new Exception("Data item tidak valid: " . htmlspecialchars($nama_produk));
                    }

                    // QUERY YANG DIMODIFIKASI: Tambahkan user_id dan email
                    $query = "INSERT INTO pemesanan (
                        user_id,           -- BARU: tambahkan user_id
                        email,             -- BARU: tambahkan email
                        nama_pemesan, 
                        alamat, 
                        catatan, 
                        produk, 
                        nama_produk, 
                        jumlah, 
                        harga_satuan, 
                        total_harga,
                        status_pesanan,
                        metode_pembayaran,
                        metode_pengiriman,
                        ongkir,
                        tanggal_pemesanan
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

                    $stmt = $conn->prepare($query);
                    if (!$stmt) {
                        throw new Exception("Gagal menyiapkan query: " . $conn->error);
                    }
                    
                    // MODIFIKASI: Tambahkan user_id dan email ke parameter bind
                    $stmt->bind_param(
                        "issssssiissssi",  // 14 parameter dengan user_id (integer) dan email (string)
                        $user_id,           // user_id dari session
                        $user_email,        // email dari data user
                        $nama_pemesan,
                        $alamat,
                        $catatan,
                        $product_id,
                        $nama_produk,
                        $jumlah,
                        $harga_satuan,
                        $total_harga,
                        $status_pesanan,
                        $metode_pembayaran,
                        $metode_pengiriman,
                        $ongkir
                    );

                    if ($stmt->execute()) {
                        $order_ids[] = $stmt->insert_id;
                        
                        // Kurangi stok produk setelah berhasil insert pesanan (kecuali produk gratis)
                        if (!isset($item['is_free']) || $item['is_free'] !== true) {
                            $update_stok = mysqli_query($conn, "UPDATE products SET stok = stok - $jumlah WHERE id = $product_id");
                            if (!$update_stok) {
                                // Log error jika update stok gagal, tapi jangan hentikan proses
                                error_log("Gagal update stok untuk produk ID: $product_id");
                            }
                        }
                    } else {
                        $error_message = "Gagal menyimpan pesanan: " . $stmt->error;
                        $stmt->close();
                        break;
                    }
                    $stmt->close();
                }

                if (empty($error_message) && !empty($order_ids)) {
                    // MODIFIKASI: Update pendapatan hanya jika bukan menunggu konfirmasi ongkir
                    if (!$waitingForOngkir) {
                        $total_pendapatan = $grandTotal;

                        $update_query = "UPDATE pendapatan SET total = total + ? WHERE id = 1";
                        $update_stmt = $conn->prepare($update_query);
                        if ($update_stmt) {
                            $update_stmt->bind_param("i", $total_pendapatan);
                            $update_stmt->execute();
                            $update_stmt->close();
                        }
                    }

                    // Kosongkan cart setelah success
                    unset($_SESSION['cart']);
                    $checkoutSuccess = true;
                }
            }
        } catch (Exception $e) {
            $error_message = "Terjadi kesalahan: " . $e->getMessage();
        }
    }
}

// Set session untuk mengizinkan akses dari link internal
$_SESSION['from_index'] = true;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" />
    <title>Checkout - Es Teh Legenda Djasmin</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <script src="https://cdn.tailwindcss.com"></script>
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
            --shadow-lg: 0 20px 40px rgba(0, 0, 0, 0.2);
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
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 14px 32px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
            border: none;
            cursor: pointer;
            font-family: 'Poppins', sans-serif;
        }
        
        .btn-primary {
            background: var(--primary-color);
            color: var(--white);
            box-shadow: 0 4px 15px rgba(46, 139, 87, 0.4);
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(46, 139, 87, 0.5);
        }
        
        .btn-accent {
            background: var(--accent-color);
            color: var(--white);
            box-shadow: 0 4px 15px rgba(255, 159, 28, 0.4);
        }
        
        .btn-accent:hover {
            background: var(--accent-dark);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(255, 159, 28, 0.5);
        }
        
        .btn-outline {
            background: transparent;
            color: var(--white);
            border: 2px solid var(--white);
        }
        
        .btn-outline:hover {
            background: var(--white);
            color: var(--primary-color);
        }
        
        .btn-track {
            background: var(--secondary-color);
            color: var(--white);
            box-shadow: 0 4px 15px rgba(106, 90, 205, 0.4);
        }
        
        .btn-track:hover {
            background: var(--secondary-light);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(106, 90, 205, 0.5);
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
            padding: 160px 0 80px;
            background: var(--background-gradient), url('../assets/img/hero-bg.jpg');
            background-size: cover;
            background-position: center;
            color: var(--white);
            position: relative;
            overflow: hidden;
            text-align: left;
        }
        
        .hero-content {
            max-width: 650px;
            position: relative;
            z-index: 2;
        }
        
        .hero-title {
            font-size: 3.5rem;
            margin-bottom: 20px;
            animation: fadeInUp 1s ease;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        
        .hero-subtitle {
            font-size: 1.25rem;
            margin-bottom: 40px;
            opacity: 0.95;
            animation: fadeInUp 1s ease 0.2s;
            animation-fill-mode: both;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
        }
        
        .hero-buttons {
            display: flex;
            gap: 15px;
            animation: fadeInUp 1s ease 0.4s;
            animation-fill-mode: both;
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
        
        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
            40% { transform: translateY(-10px); }
            60% { transform: translateY(-5px); }
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        /* Mobile First Animations */
        .animate-on-scroll {
            opacity: 0;
            transform: translateY(30px);
            transition: all 0.6s ease;
        }
        
        .animate-on-scroll.animated {
            opacity: 1;
            transform: translateY(0);
        }
        
        .stagger-item {
            opacity: 0;
            transform: translateX(20px);
            animation: slideInRight 0.5s ease forwards;
        }
        
        /* Glass Morphism Effect */
        .glass-effect {
            background: rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.18);
        }
        
        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
        }
        
        ::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb {
            background: var(--primary-color);
            border-radius: 10px;
        }

        /* Shipping Info Styles */
        .shipping-info {
            background: linear-gradient(135deg, rgba(255, 159, 28, 0.15) 0%, rgba(46, 139, 87, 0.15) 100%);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .shipping-option {
            border: 2px solid transparent;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .shipping-option.selected {
            border-color: #FF9F1C;
            background: rgba(255, 159, 28, 0.1);
        }
        
        .shipping-option.disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .shipping-progress {
            height: 6px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 3px;
            overflow: hidden;
        }
        
        .shipping-progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #FF9F1C, #2E8B57);
            border-radius: 3px;
            transition: all 0.5s ease;
        }

        /* MODIFIKASI BARU: Custom Radio Button Styles */
        .custom-radio {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 24px;
            height: 24px;
            border: 2px solid #fff;
            border-radius: 50%;
            margin-right: 12px;
            position: relative;
            transition: all 0.3s ease;
            flex-shrink: 0;
        }
        
        .custom-radio.selected {
            border-color: #FF9F1C;
        }
        
        .custom-radio.selected::after {
            content: '';
            width: 12px;
            height: 12px;
            background: #FF9F1C;
            border-radius: 50%;
            position: absolute;
            animation: radioPulse 0.3s ease;
        }
        
        @keyframes radioPulse {
            0% { transform: scale(0); }
            70% { transform: scale(1.2); }
            100% { transform: scale(1); }
        }

        /* MODIFIKASI: Peringatan Warna-Warni */
        .warning-banner {
            background: linear-gradient(135deg, #FF6B6B, #FF9F1C, #FFD93D, #6BCF7F, #4D96FF);
            background-size: 400% 400%;
            animation: gradientShift 3s ease infinite;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 20px;
            color: white;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            position: relative;
            overflow: hidden;
        }
        
        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        
        .warning-banner::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0.2) 100%);
            z-index: 1;
        }
        
        .warning-banner-content {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
        }
        
        .warning-icon {
            font-size: 2.5rem;
            animation: bounce 2s infinite;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.3));
        }
        
        .warning-text {
            flex: 1;
        }
        
        .warning-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 8px;
            text-shadow: 1px 1px 3px rgba(0,0,0,0.5);
        }
        
        .warning-message {
            font-size: 1.1rem;
            opacity: 0.95;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.4);
        }

        /* Error Message Styles - MODIFIKASI: Warna-warni */
        .error-message {
            background: linear-gradient(135deg, #FF6B6B, #FF8E53, #FF9F1C);
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 20px;
            color: white;
            box-shadow: 0 10px 30px rgba(255, 107, 107, 0.4);
            animation: shake 0.5s ease;
            position: relative;
            overflow: hidden;
        }
        
        .error-message::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0.2) 100%);
        }
        
        .error-content {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .error-icon {
            font-size: 2rem;
            animation: pulse 1.5s infinite;
            flex-shrink: 0;
        }
        
        .error-text {
            flex: 1;
        }
        
        .error-title {
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 5px;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.4);
        }
        
        .error-detail {
            font-size: 1rem;
            opacity: 0.95;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        /* Promo Banner Styles */
        .promo-banner {
            background: linear-gradient(135deg, #FF9F1C, #FF6B6B, #6BCF7F, #4D96FF);
            background-size: 400% 400%;
            animation: gradientShift 4s ease infinite;
            border: 2px solid rgba(255, 255, 255, 0.3);
            animation: pulse 2s infinite;
        }
        
        .free-product-badge {
    background: linear-gradient(135deg, #FF6B6B, #FF9F1C, #6BCF7F);
    background-size: 200% 200%;
    animation: gradientShift 2s ease infinite;
    color: white;
    border-radius: 20px;
    padding: 4px 12px;
    font-size: 12px;
    font-weight: 600;
    animation: pulse 1.5s infinite;
}
        
.free-product-card {
    border: 2px solid #FF9F1C;
    background: linear-gradient(135deg, rgba(255, 107, 107, 0.1), rgba(255, 159, 28, 0.1));
}

/* MODIFIKASI BARU: Styles untuk status menunggu ongkir */
.waiting-ongkir-banner {
    background: linear-gradient(135deg, #FF9F1C, #FF6B6B, #4D96FF);
    background-size: 300% 300%;
    animation: gradientShift 3s ease infinite;
    border: 2px solid rgba(255, 255, 255, 0.3);
    animation: pulse 2s infinite;
}
        
.ongkir-info {
    background: linear-gradient(135deg, rgba(59, 130, 246, 0.15) 0%, rgba(139, 92, 246, 0.15) 100%);
    border: 1px solid rgba(255, 255, 255, 0.2);
}
        
/* MODIFIKASI BARU: Styles untuk konfirmasi ongkir */
.ongkir-confirmed-banner {
    background: linear-gradient(135deg, #10B981, #059669, #6BCF7F);
    background-size: 200% 200%;
    animation: gradientShift 3s ease infinite;
    border: 2px solid rgba(255, 255, 255, 0.3);
    animation: bounce 1s;
}
        
.confirmed-ongkir-card {
    border: 2px solid #10B981;
    background: linear-gradient(135deg, rgba(16, 185, 129, 0.1), rgba(5, 150, 105, 0.1));
}

/* Checkout Specific Styles */
.checkout-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 2rem;
}
        
.sticky-summary {
    position: sticky;
    top: 120px;
}

/* Success Message Styles - MODIFIKASI: Warna-warni */
.success-message {
    background: linear-gradient(135deg, #10B981, #059669, #6BCF7F, #4D96FF);
    background-size: 300% 300%;
    animation: gradientShift 4s ease infinite;
    border: 2px solid rgba(255, 255, 255, 0.3);
    border-radius: 25px;
    padding: 30px;
    margin-bottom: 30px;
    color: white;
    box-shadow: 0 15px 40px rgba(16, 185, 129, 0.4);
    position: relative;
    overflow: hidden;
}

.success-message::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(45deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0.2) 100%);
}

.success-content {
    position: relative;
    z-index: 2;
    text-align: center;
}

.success-icon {
    font-size: 4rem;
    margin-bottom: 20px;
    animation: bounce 1s ease;
    filter: drop-shadow(0 4px 8px rgba(0,0,0,0.3));
}

.success-title {
    font-size: 2.2rem;
    font-weight: 700;
    margin-bottom: 15px;
    text-shadow: 1px 1px 3px rgba(0,0,0,0.5);
}

.success-subtitle {
    font-size: 1.2rem;
    margin-bottom: 10px;
    opacity: 0.95;
    text-shadow: 1px 1px 2px rgba(0,0,0,0.4);
}

.success-detail {
    font-size: 1.1rem;
    margin-bottom: 20px;
    opacity: 0.9;
    text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
}

/* Info Message Styles - MODIFIKASI: Warna-warni */
.info-message {
    background: linear-gradient(135deg, #4D96FF, #6BCF7F, #FF9F1C);
    background-size: 300% 300%;
    animation: gradientShift 4s ease infinite;
    border: 2px solid rgba(255, 255, 255, 0.3);
    border-radius: 20px;
    padding: 20px;
    margin-bottom: 20px;
    color: white;
    box-shadow: 0 10px 30px rgba(77, 150, 255, 0.4);
    position: relative;
    overflow: hidden;
}

.info-message::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(45deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0.2) 100%);
}

.info-content {
    position: relative;
    z-index: 2;
    display: flex;
    align-items: center;
    gap: 15px;
}

.info-icon {
    font-size: 2rem;
    animation: pulse 2s infinite;
    flex-shrink: 0;
}

.info-text {
    flex: 1;
}

.info-title {
    font-size: 1.3rem;
    font-weight: 700;
    margin-bottom: 5px;
    text-shadow: 1px 1px 2px rgba(0,0,0,0.4);
}

.info-detail {
    font-size: 1rem;
    opacity: 0.95;
    text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
}

/* Responsive Design */
@media (max-width: 992px) {
    .hero h1 {
        font-size: 2.5rem;
    }
    
    .navbar {
        padding: 15px 0;
    }
    
    .nav-links li {
        margin-left: 20px;
    }
    
    .success-title {
        font-size: 1.8rem;
    }
    
    .warning-title {
        font-size: 1.3rem;
    }
}
        
@media (max-width: 768px) {
    .hamburger {
        display: flex;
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
    
    .hero {
        padding: 140px 15px 40px;
        text-align: center;
    }
    
    .hero-content {
        margin: 0 auto;
    }
    
    .hero-buttons {
        justify-content: center;
        flex-wrap: wrap;
    }
    
    .checkout-grid {
        grid-template-columns: 1fr !important;
        gap: 1rem !important;
    }
    
    .sticky-summary {
        position: relative !important;
        top: 0 !important;
    }
    
    .shipping-option {
        padding: 12px !important;
    }
    
    .shipping-option .flex {
        flex-direction: column;
        align-items: flex-start;
        gap: 8px;
    }
    
    .shipping-option .flex > div:first-child {
        flex-direction: row !important;
        gap: 12px;
    }
    
    .btn-login-header,
    .btn-profile-header {
        margin-left: 10px;
        padding: 6px 12px;
        font-size: 0.9rem;
    }
    
    .hero h1 {
        font-size: 2.2rem;
    }
    
    .hero p {
        font-size: 1.1rem;
    }
    
    .stagger-item {
        margin: 0 auto;
        max-width: 100%;
        width: 100%;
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
    
    /* MODIFIKASI BARU: Custom Radio Button Mobile Styles */
    .custom-radio {
        width: 20px;
        height: 20px;
        margin-right: 10px;
    }
    
    .custom-radio.selected::after {
        width: 10px;
        height: 10px;
    }
    
    .success-icon {
        font-size: 3rem;
    }
    
    .success-title {
        font-size: 1.5rem;
    }
    
    .warning-banner {
        padding: 15px;
    }
    
    .warning-icon {
        font-size: 2rem;
    }
    
    .warning-title {
        font-size: 1.2rem;
    }
}

@media (max-width: 480px) {
    .container {
        width: 95%;
        padding: 0 10px;
    }
    
    .hero h1 {
        font-size: 1.8rem;
    }
    
    .hero p {
        font-size: 1rem;
    }
    
    .stagger-item {
        width: 100%;
    }
    
    /* Mobile form improvements */
    input, textarea, select {
        font-size: 16px !important;
        padding: 12px !important;
    }
    
    .glass-effect {
        padding: 1rem !important;
    }
    
    .promo-banner {
        padding: 1rem !important;
    }
    
    .promo-banner .flex {
        flex-direction: column;
        text-align: center;
        gap: 1rem;
    }
    
    .btn {
        width: 100%;
        padding: 12px 0;
    }
    
    body {
        font-size: 14px;
    }
    
    /* MODIFIKASI BARU: Custom Radio Button Small Mobile */
    .custom-radio {
        width: 18px;
        height: 18px;
        margin-right: 8px;
    }
    
    .custom-radio.selected::after {
        width: 8px;
        height: 8px;
    }
    
    .success-message {
        padding: 20px;
    }
    
    .success-icon {
        font-size: 2.5rem;
    }
    
    .success-title {
        font-size: 1.3rem;
    }
    
    .warning-banner-content {
        flex-direction: column;
        text-align: center;
        gap: 10px;
    }
    
    .error-content {
        flex-direction: column;
        text-align: center;
        gap: 10px;
    }
    
    .info-content {
        flex-direction: column;
        text-align: center;
        gap: 10px;
    }
}

/* Loading Animation */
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

/* Toast Styles - MODIFIKASI: Warna-warni */
#toast {
    position: fixed;
    bottom: 30px;
    right: 30px;
    padding: 15px 25px;
    border-radius: 15px;
    box-shadow: var(--shadow-lg);
    z-index: 3000;
    display: flex;
    align-items: center;
    gap: 10px;
    transform: translateY(100px);
    opacity: 0;
    transition: var(--transition);
    max-width: 300px;
    animation: slideInToast 0.4s ease;
    color: white;
    font-weight: 600;
    backdrop-filter: blur(10px);
}

#toast.show {
    transform: translateY(0);
    opacity: 1;
}

@keyframes slideInToast {
    from {
        transform: translateY(100px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

#toast.success {
    background: linear-gradient(135deg, #10B981, #059669, #6BCF7F);
    background-size: 200% 200%;
    animation: gradientShift 3s ease infinite;
}

#toast.error {
    background: linear-gradient(135deg, #FF6B6B, #FF8E53, #FF9F1C);
    background-size: 200% 200%;
    animation: gradientShift 3s ease infinite, shake 0.5s ease;
}

#toast.warning {
    background: linear-gradient(135deg, #FF9F1C, #FFD93D, #FF6B6B);
    background-size: 200% 200%;
    animation: gradientShift 3s ease infinite;
}

#toast.info {
    background: linear-gradient(135deg, #4D96FF, #6BCF7F, #FF9F1C);
    background-size: 200% 200%;
    animation: gradientShift 3s ease infinite;
}

/* Footer Styles */
footer {
    background: var(--background-gradient);
    color: var(--white);
    padding: 60px 0 20px;
    margin-top: 0;
    position: relative;
    overflow: hidden;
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

.footer-bottom {
    text-align: center;
    color: rgba(255, 255, 255, 0.95);
    font-size: 1rem;
    font-weight: 500;
    text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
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

/* Mobile Floating Action Button */
.mobile-fab {
    display: none;
    position: fixed;
    bottom: 20px;
    right: 20px;
    width: 60px;
    height: 60px;
    background: linear-gradient(135deg, var(--accent-color), var(--secondary-color));
    color: white;
    border-radius: 50%;
    box-shadow: 0 4px 20px rgba(255, 159, 28, 0.4);
    z-index: 100;
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
}

.mobile-fab:hover {
    transform: scale(1.1);
    background: linear-gradient(135deg, var(--accent-dark), var(--secondary-light));
}

@media (max-width: 768px) {
    .mobile-fab {
        display: flex;
    }
}

/* Touch Feedback Improvements */
.touch-feedback {
    transition: all 0.2s ease;
}

.touch-feedback:active {
    transform: scale(0.95);
}

/* Form Input Improvements for Mobile */
.form-input-mobile {
    min-height: 44px;
    padding: 12px 16px !important;
}

/* Shipping Option Mobile Improvements */
.shipping-option-mobile {
    padding: 16px !important;
    margin-bottom: 12px;
}

.shipping-option-mobile .flex {
    align-items: flex-start !important;
}

/* Checkout Button Mobile Styling */
.checkout-btn-mobile {
    min-height: 50px;
    font-size: 18px !important;
    font-weight: 600 !important;
}

/* User Info Styles */
.user-info-badge {
    background: linear-gradient(135deg, rgba(59, 130, 246, 0.15) 0%, rgba(139, 92, 246, 0.15) 100%);
    border: 1px solid rgba(255, 255, 255, 0.2);
    border-radius: 12px;
    padding: 12px;
    margin-bottom: 16px;
}

.user-info-badge .flex {
    align-items: center;
    gap: 12px;
}

.user-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid var(--accent-color);
}

.user-details {
    flex: 1;
}

.user-name {
    font-weight: 600;
    color: var(--white);
    font-size: 1rem;
}

.user-email {
    color: rgba(255, 255, 255, 0.7);
    font-size: 0.875rem;
}

.user-id {
    background: var(--accent-color);
    color: white;
    padding: 4px 8px;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
}

/* Enhanced Form Styles */
.enhanced-input {
    transition: all 0.3s ease;
    border: 2px solid var(--primary-light);
}

.enhanced-input:focus {
    border-color: var(--accent-color);
    box-shadow: 0 0 0 3px rgba(255, 159, 28, 0.1);
    transform: translateY(-2px);
}

.enhanced-input.error {
    border-color: #ff7675;
    background-color: #fff5f5;
}

/* Order Tracking Info */
.order-tracking-info {
    background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(5, 150, 105, 0.1) 100%);
    border: 1px solid rgba(16, 185, 129, 0.3);
    border-radius: 12px;
    padding: 16px;
    margin-top: 16px;
}

.tracking-header {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 8px;
}

.tracking-header i {
    color: #10B981;
    font-size: 1.2rem;
}

.tracking-title {
    font-weight: 600;
    color: var(--white);
    font-size: 1rem;
}

.tracking-description {
    color: rgba(255, 255, 255, 0.7);
    font-size: 0.875rem;
    line-height: 1.4;
}

/* Quick Actions */
.quick-actions {
    display: flex;
    gap: 12px;
    margin-top: 16px;
}

.quick-action-btn {
    flex: 1;
    padding: 12px;
    border: 1px solid rgba(255, 255, 255, 0.2);
    border-radius: 8px;
    background: rgba(255, 255, 255, 0.05);
    color: var(--white);
    text-decoration: none;
    text-align: center;
    transition: all 0.3s ease;
    font-size: 0.875rem;
    font-weight: 500;
}

.quick-action-btn:hover {
    background: rgba(255, 255, 255, 0.1);
    border-color: var(--accent-color);
    transform: translateY(-2px);
}

/* Order Summary Enhancements */
.order-summary-header {
    display: flex;
    justify-content: between;
    align-items: center;
    margin-bottom: 16px;
}

.order-summary-title {
    font-size: 1.25rem;
    font-weight: 700;
    color: var(--white);
}

.order-count-badge {
    background: var(--accent-color);
    color: white;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 0.875rem;
    font-weight: 600;
}

/* Price Breakdown Styles */
.price-breakdown {
    border-top: 1px solid rgba(255, 255, 255, 0.2);
    padding-top: 16px;
}

.price-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 8px;
}

.price-label {
    color: rgba(255, 255, 255, 0.8);
    font-size: 0.875rem;
}

.price-value {
    color: var(--white);
    font-weight: 600;
    font-size: 0.875rem;
}

.price-row.discount .price-value {
    color: #10B981;
}

.price-row.total {
    border-top: 1px solid rgba(255, 255, 255, 0.3);
    padding-top: 12px;
    margin-top: 8px;
}

.price-row.total .price-label {
    font-size: 1rem;
    font-weight: 700;
    color: var(--white);
}

.price-row.total .price-value {
    font-size: 1.25rem;
    font-weight: 700;
    color: var(--accent-color);
}

/* Empty State Styles */
.empty-state {
    text-align: center;
    padding: 40px 20px;
    color: rgba(255, 255, 255, 0.7);
}

.empty-state i {
    font-size: 3rem;
    margin-bottom: 16px;
    opacity: 0.5;
}

.empty-state p {
    margin-bottom: 20px;
    font-size: 1rem;
}

/* Loading States */
.loading-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.7);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 9999;
    opacity: 0;
    pointer-events: none;
    transition: opacity 0.3s ease;
}

.loading-overlay.active {
    opacity: 1;
    pointer-events: all;
}

.loading-spinner {
    width: 50px;
    height: 50px;
    border: 4px solid rgba(255, 255, 255, 0.3);
    border-top: 4px solid var(--accent-color);
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

/* Success Animation */
.success-animation {
    animation: successBounce 0.6s ease;
}

@keyframes successBounce {
    0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
    40% { transform: translateY(-10px); }
    60% { transform: translateY(-5px); }
}

/* Enhanced Button Styles */
.btn-primary {
    background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
    color: white;
    border: none;
    padding: 16px 24px;
    border-radius: 12px;
    font-weight: 600;
    font-size: 1rem;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(46, 139, 87, 0.4);
}

.btn-secondary {
    background: rgba(255, 255, 255, 0.1);
    color: white;
    border: 1px solid rgba(255, 255, 255, 0.2);
    padding: 16px 24px;
    border-radius: 12px;
    font-weight: 600;
    font-size: 1rem;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.btn-secondary:hover {
    background: rgba(255, 255, 255, 0.2);
    transform: translateY(-2px);
}

/* Responsive Text */
@media (max-width: 480px) {
    .user-name {
        font-size: 0.9rem;
    }

    .user-email {
        font-size: 0.8rem;
    }

    .quick-actions {
        flex-direction: column;
    }

    .order-summary-title {
        font-size: 1.1rem;
    }
}

/* New: Accessibility Improvements */
@media (prefers-reduced-motion: reduce) {
    * {
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: 0.01ms !important;
    }
}

/* New: Focus styles for better accessibility */
a:focus-visible,
button:focus-visible,
.btn:focus-visible {
    outline: 3px solid var(--accent-color);
    outline-offset: 2px;
    border-radius: 5px;
}

/* New: High contrast mode support */
@media (prefers-contrast: high) {
    :root {
        --primary-color: #006400;
        --accent-color: #FF8C00;
        --secondary-color: #4B0082;
    }
}
</style>
</head>
<body>
<!-- Header -->
<header id="header">
    <div class="container">
        <nav class="navbar" role="navigation" aria-label="Primary Navigation">
            <!-- MODIFIKASI: Logo dan teks tidak bisa diklik -->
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
                <li role="none">
                    <a href="akun.php" class="btn-profile-header" role="button" tabindex="0" aria-label="Profil pengguna">
                        <i class="fas fa-user-circle" style="margin-right: 6px;"></i> <?= htmlspecialchars($user_name) ?>
                    </a>
                </li>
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

<!-- Mobile Floating Action Button -->
<button class="mobile-fab" id="mobileFab" aria-label="Proses Pembayaran">
    <i class="fas fa-credit-card"></i>
</button>

<!-- Hero Section -->
<section class="hero">
    <div class="container">
        <div class="hero-content">
            <h1 class="hero-title">Checkout Pesanan</h1>
            <p class="hero-subtitle">Lengkapi informasi untuk menyelesaikan pesanan Anda</p>
        </div>
    </div>
</section>

<!-- Checkout Section -->
<main class="pb-20 px-4">
    <div class="max-w-7xl mx-auto">
        
        <!-- User Info Badge -->
        <div class="max-w-4xl mx-auto mb-6 animate-on-scroll">
            <div class="user-info-badge">
                <div class="flex">
                    <?php if (!empty($user_data['photo'])): ?>
                        <img src="../uploads/<?= htmlspecialchars($user_data['photo']) ?>" alt="Foto Profil" class="user-avatar">
                    <?php else: ?>
                        <div class="user-avatar bg-accent-color flex items-center justify-center">
                            <i class="fas fa-user text-white"></i>
                        </div>
                    <?php endif; ?>
                    <div class="user-details">
                        <div class="user-name"><?= htmlspecialchars($user_name) ?></div>
                        <div class="user-email"><?= htmlspecialchars($user_email) ?></div>
                    </div>
                    <div class="user-id">                        ID: <?= $user_id ?>
                    </div>
                </div>
                <div class="order-tracking-info">
                    <div class="tracking-header">
                        <i class="fas fa-info-circle"></i>
                        <div class="tracking-title">Pesanan Terkait Akun Anda</div>
                    </div>
                    <div class="tracking-description">
                        Semua pesanan akan tercatat dengan ID pelanggan Anda. Gunakan ID ini untuk melacak status pesanan di halaman profil.
                    </div>
                </div>
            </div>
        </div>

        <!-- PROMO BANNER JUMAT -->
        <?php if ($promoActive): ?>
        <div class="max-w-4xl mx-auto mb-8 animate-on-scroll">
            <div class="promo-banner rounded-3xl shadow-2xl p-6 text-center text-white">
                <div class="flex items-center justify-center space-x-4 mb-4">
                    <div class="w-12 h-12 bg-white rounded-full flex items-center justify-center">
                        <i class="fas fa-gift text-2xl text-orange-500"></i>
                    </div>
                    <div>
                        <h3 class="text-2xl font-bold font-playfair">PROMO JUMAT SPESIAL! 🎉</h3>
                        <p class="text-white/90">Beli 3 es teh varian apapun, dapatkan <strong>1 Es Teh Original GRATIS</strong></p>
                    </div>
                </div>
                
                <?php if ($eligibleForPromo): ?>
                    <div class="bg-green-500/20 rounded-2xl p-4 border border-green-400/30">
                        <div class="flex items-center justify-center space-x-2 text-green-300">
                            <i class="fas fa-check-circle"></i>
                            <span class="font-semibold">Selamat! Anda mendapatkan 1 Es Teh Original GRATIS</span>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="flex items-center justify-center space-x-2 text-orange-200">
                        <i class="fas fa-info-circle"></i>
                        <span>Tambahkan <?= max(0, 3 - $paidProductsCount) ?> produk berbayar lagi untuk mendapatkan promo</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($checkoutSuccess): ?>
        <!-- Success Message - MODIFIKASI: Warna-warni -->
        <div class="max-w-2xl mx-auto animate-on-scroll">
            <div class="success-message">
                <div class="success-content">
                    <?php if ($waitingForOngkir): ?>
                        <!-- MODIFIKASI BARU: Tampilan untuk menunggu konfirmasi ongkir -->
                        <div class="success-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <h3 class="success-title">Menunggu Konfirmasi Ongkir</h3>
                        <p class="success-subtitle">
                            Terima kasih <span class="font-semibold"><?= htmlspecialchars($nama_pemesan) ?></span> telah berbelanja di Es Teh Legenda Djasmin.
                        </p>
                        <p class="success-detail">
                            <strong>ID Pesanan:</strong> 
                            <?= implode(', ', array_map(function($id) { 
                                return '#' . str_pad($id, 6, '0', STR_PAD_LEFT); 
                            }, $order_ids)) ?>
                        </p>
                        <div class="warning-banner rounded-2xl p-4 mb-6 text-white mt-4">
                            <div class="warning-banner-content">
                                <i class="fas fa-info-circle warning-icon"></i>
                                <div class="warning-text">
                                    <div class="warning-title">Pesanan Menunggu Konfirmasi Ongkir</div>
                                    <div class="warning-message">Admin akan menghubungi Anda untuk mengkonfirmasi biaya pengiriman dalam waktu 1x24 jam</div>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Tampilan success biasa -->
                        <div class="success-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <h3 class="success-title">Pesanan Berhasil!</h3>
                        <p class="success-subtitle">
                            Terima kasih <span class="font-semibold"><?= htmlspecialchars($nama_pemesan) ?></span> telah berbelanja di Es Teh Legenda Djasmin.
                        </p>
                        <p class="success-detail">
                            <strong>ID Pesanan:</strong> 
                            <?= implode(', ', array_map(function($id) { 
                                return '#' . str_pad($id, 6, '0', STR_PAD_LEFT); 
                            }, $order_ids)) ?>
                        </p>
                        <div class="info-message rounded-2xl p-4 mb-6 text-white mt-4">
                            <div class="info-content">
                                <i class="fas fa-check-circle info-icon"></i>
                                <div class="info-text">
                                    <div class="info-title">Pesanan Akan Segera Diproses</div>
                                    <div class="info-detail">Anda dapat melacak status pesanan di halaman profil</div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="quick-actions">
                        <a href="../index.php" class="quick-action-btn">
                            <i class="fas fa-home mr-2"></i>Beranda
                        </a>
                        <a href="akun.php" class="quick-action-btn">
                            <i class="fas fa-user mr-2"></i>Profil
                        </a>
                        <a href="menu.php" class="quick-action-btn">
                            <i class="fas fa-utensils mr-2"></i>Pesan Lagi
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <?php elseif ($ongkirConfirmed && isset($_SESSION['confirmed_order'])): ?>
        <!-- MODIFIKASI BARU: Tampilan Konfirmasi Ongkir -->
        <?php 
        $confirmed_order = $_SESSION['confirmed_order'];
        $final_total = $confirmed_order['total_harga'] + $confirmedOngkir - $discount;
        ?>
        <div class="max-w-2xl mx-auto animate-on-scroll">
            <div class="glass-effect rounded-3xl shadow-2xl p-8 md:p-12">
                <div class="success-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                
                <h3 class="success-title text-center">Ongkir Telah Dikonfirmasi!</h3>
                
                <div class="ongkir-confirmed-banner rounded-2xl p-6 mb-6 text-white text-center">
                    <div class="flex items-center justify-center space-x-3 mb-3">
                        <i class="fas fa-truck text-2xl"></i>
                        <h4 class="text-xl font-bold">Ongkos Kirim Dikonfirmasi</h4>
                    </div>
                    <p class="text-2xl font-bold">Rp <?= number_format($confirmedOngkir, 0, ',', '.') ?></p>
                    <p class="text-sm mt-2">Admin telah mengkonfirmasi biaya pengiriman untuk pesanan Anda</p>
                </div>

                <div class="confirmed-ongkir-card rounded-2xl p-6 mb-6">
                    <h4 class="text-xl font-bold text-white mb-4 text-center">Rincian Pesanan Terbaru</h4>
                    
                    <div class="price-breakdown">
                        <div class="price-row">
                            <span class="price-label">Subtotal Produk:</span>
                            <span class="price-value">Rp <?= number_format($confirmed_order['total_harga'], 0, ',', '.') ?></span>
                        </div>
                        
                        <?php if ($discount > 0): ?>
                        <div class="price-row discount">
                            <span class="price-label">Diskon Promo:</span>
                            <span class="price-value">- Rp <?= number_format($discount, 0, ',', '.') ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <div class="price-row">
                            <span class="price-label">Ongkos Kirim:</span>
                            <span class="price-value">Rp <?= number_format($confirmedOngkir, 0, ',', '.') ?></span>
                        </div>
                        
                        <div class="price-row total">
                            <span class="price-label">Total Pembayaran:</span>
                            <span class="price-value">Rp <?= number_format($final_total, 0, ',', '.') ?></span>
                        </div>
                    </div>
                </div>

                <form method="POST" class="space-y-4">
                    <input type="hidden" name="confirm_order_with_ongkir" value="1">
                    <input type="hidden" name="order_id" value="<?= $confirmed_order['id'] ?>">
                    <input type="hidden" name="confirmed_ongkir" value="<?= $confirmedOngkir ?>">
                    
                    <div class="info-message">
                        <div class="info-content">
                            <i class="fas fa-info-circle info-icon"></i>
                            <div class="info-text">
                                <div class="info-title">Konfirmasi Pesanan</div>
                                <div class="info-detail">Dengan mengklik tombol di bawah, Anda menyetujui total pembayaran termasuk ongkos kirim yang telah dikonfirmasi.</div>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="w-full bg-gradient-to-r from-green-500 to-green-600 text-white py-4 px-8 rounded-2xl font-bold text-lg hover:from-green-600 hover:to-green-700 transition-all duration-300 shadow-lg hover:shadow-xl transform hover:-translate-y-1 touch-feedback flex items-center justify-center space-x-3 checkout-btn-mobile">
                        <i class="fas fa-check-circle text-xl"></i>
                        <span>Konfirmasi Pesanan - Rp <?= number_format($final_total, 0, ',', '.') ?></span>
                    </button>
                    
                    <a href="../index.php" class="block text-center text-white/70 hover:text-white transition-colors duration-300 no-underline py-4">
                        <i class="fas fa-arrow-left mr-2"></i>Kembali ke Beranda
                    </a>
                </form>
            </div>
        </div>

        <?php else: ?>
            <?php if (!empty($error_message)): ?>
            <!-- Error Message - MODIFIKASI: Warna-warni -->
            <div class="max-w-2xl mx-auto mb-8 animate-on-scroll">
                <div class="error-message">
                    <div class="error-content">
                        <i class="fas fa-exclamation-triangle error-icon"></i>
                        <div class="error-text">
                            <div class="error-title">Terjadi Kesalahan</div>
                            <div class="error-detail"><?= htmlspecialchars($error_message) ?></div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="grid lg:grid-cols-2 gap-8 checkout-grid">
                <!-- Checkout Form -->
                <div class="animate-on-scroll">
                    <div class="glass-effect rounded-3xl shadow-2xl p-6 md:p-8">
                        <h2 class="text-2xl md:text-3xl font-bold text-white font-playfair mb-8 text-center">
                            Informasi Pengiriman
                        </h2>

                        <form method="POST" class="space-y-6" id="checkoutForm">
                            <!-- User ID Information -->
                            <div class="info-message">
                                <div class="info-content">
                                    <i class="fas fa-id-card info-icon"></i>
                                    <div class="info-text">
                                        <div class="info-title">ID Pelanggan: <?= $user_id ?></div>
                                        <div class="info-detail">Pesanan akan tercatat dengan ID ini untuk pelacakan</div>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="block text-white font-semibold mb-3 text-lg">Nama Lengkap *</label>
                                <input type="text" 
                                       name="nama" 
                                       value="<?= htmlspecialchars($user_name) ?>" 
                                       required
                                       class="w-full px-4 py-4 rounded-2xl bg-white/90 border-2 border-green-500/30 focus:border-orange-400 focus:ring-4 focus:ring-orange-400/20 transition-all duration-300 text-gray-800 placeholder-gray-500 font-medium form-input-mobile enhanced-input"
                                       placeholder="Masukkan nama lengkap Anda"
                                       autofocus>
                            </div>

                            <!-- EMAIL (OTOMATIS DARI USER) -->
                            <div>
                                <label class="block text-white font-semibold mb-3 text-lg">Email *</label>
                                <input type="email" 
                                       value="<?= htmlspecialchars($user_email) ?>" 
                                       disabled
                                       class="w-full px-4 py-4 rounded-2xl bg-gray-200 border-2 border-gray-300 text-gray-600 font-medium cursor-not-allowed form-input-mobile">
                                <p class="text-white/60 text-sm mt-2">Email diambil dari akun Anda. Untuk mengubah, edit profil Anda.</p>
                            </div>

                            <!-- NOMOR TELEPON (JIKA ADA) -->
                            <?php if (!empty($user_phone)): ?>
                            <div>
                                <label class="block text-white font-semibold mb-3 text-lg">Nomor Telepon</label>
                                <input type="text" 
                                       value="<?= htmlspecialchars($user_phone) ?>" 
                                       disabled
                                       class="w-full px-4 py-4 rounded-2xl bg-gray-200 border-2 border-gray-300 text-gray-600 font-medium cursor-not-allowed form-input-mobile">
                            </div>
                            <?php endif; ?>

                            <!-- METODE PENGIRIMAN - MODIFIKASI BARU DENGAN RADIO BUTTON -->
                            <div>
                                <label class="block text-white font-semibold mb-3 text-lg">Metode Pengiriman *</label>

                                <!-- Shipping Options -->
                                <div class="space-y-3 mb-4">
                                    <!-- Ambil di Tempat Option -->
                                    <div class="shipping-option shipping-option-mobile rounded-2xl p-4 bg-white/10 border-2 border-green-500/30 cursor-pointer transition-all duration-300 touch-feedback selected"
                                         onclick="selectShipping('ambil_di_tempat')"
                                         id="shipping_ambil">
                                        <div class="flex items-center justify-between">
                                            <div class="flex items-center">
                                                <!-- MODIFIKASI: Custom Radio Button -->
                                                <div class="custom-radio selected" id="radio_ambil"></div>
                                                <div class="flex items-center space-x-4">
                                                    <div class="w-10 h-10 bg-green-500 rounded-full flex items-center justify-center flex-shrink-0">
                                                        <i class="fas fa-store text-white text-lg"></i>
                                                    </div>
                                                    <div>
                                                        <h4 class="text-white font-semibold text-lg">Ambil di Tempat</h4>
                                                        <p class="text-white/70 text-sm">Ambil pesanan langsung di toko kami</p>
                                                        <p class="text-green-300 text-xs mt-1 font-semibold">Tidak ada biaya ongkir</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Antar ke Alamat Option -->
                                    <div class="shipping-option shipping-option-mobile rounded-2xl p-4 bg-white/10 border-2 border-green-500/30 cursor-pointer transition-all duration-300 <?= $paidProductsCount < 10 ? 'disabled' : '' ?> touch-feedback"
                                         onclick="<?= $paidProductsCount >= 10 ? "selectShipping('antar')" : "showShippingError()" ?>"
                                         id="shipping_antar">
                                        <div class="flex items-center justify-between">
                                            <div class="flex items-center">
                                                <!-- MODIFIKASI: Custom Radio Button -->
                                                <div class="custom-radio" id="radio_antar"></div>
                                                <div class="flex items-center space-x-4">
                                                    <div class="w-10 h-10 bg-orange-400 rounded-full flex items-center justify-center flex-shrink-0">
                                                        <i class="fas fa-motorcycle text-white text-lg"></i>
                                                    </div>
                                                    <div>
                                                        <h4 class="text-white font-semibold text-lg">Antar ke Alamat</h4>
                                                        <p class="text-white/70 text-sm">Pesanan diantar ke alamat Anda</p>
                                                        <p class="text-orange-300 text-xs mt-1 font-semibold">Ongkir akan dikonfirmasi admin</p>
                                                        <?php if ($paidProductsCount < 10): ?>
                                                        <p class="text-orange-300 text-xs mt-1">
                                                            <i class="fas fa-info-circle"></i>
                                                            Minimal 10 produk berbayar untuk layanan antar
                                                        </p>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Hidden input for shipping method -->
                                <input type="hidden" name="metode_pengiriman" id="metode_pengiriman" value="ambil_di_tempat" required>
                            </div>

                            <!-- Alamat Field (Conditional) -->
                            <div id="alamat_field" style="display: none;">
                                <label class="block text-white font-semibold mb-3 text-lg">Alamat Pengiriman *</label>
                                <textarea 
                                    name="alamat" 
                                    rows="4"
                                    class="w-full px-4 py-4 rounded-2xl bg-white/90 border-2 border-green-500/30 focus:border-orange-400 focus:ring-4 focus:ring-orange-400/20 transition-all duration-300 text-gray-800 placeholder-gray-500 font-medium resize-none form-input-mobile enhanced-input"
                                    placeholder="Masukkan alamat lengkap pengiriman"><?= htmlspecialchars($user_address) ?></textarea>
                                <p class="text-white/60 text-sm mt-2">
                                    Pastikan alamat lengkap dan jelas untuk pengantaran. Admin akan menghubungi untuk konfirmasi ongkir.
                                </p>
                            </div>

                            <div>
                                <label class="block text-white font-semibold mb-3 text-lg">Catatan Pesanan (Opsional)</label>
                                <textarea 
                                    name="catatan" 
                                    rows="3"
                                    class="w-full px-4 py-4 rounded-2xl bg-white/90 border-2 border-green-500/30 focus:border-orange-400 focus:ring-4 focus:ring-orange-400/20 transition-all duration-300 text-gray-800 placeholder-gray-500 font-medium resize-none form-input-mobile enhanced-input"
                                    placeholder="Contoh: Tambah es, Kurang manis, dll."><?= htmlspecialchars($_POST['catatan'] ?? '') ?></textarea>
                            </div>

                            <div>
                                <label class="block text-white font-semibold mb-3 text-lg">Metode Pembayaran *</label>
                                <select 
                                    name="metode_pembayaran" 
                                    required
                                    class="w-full px-4 py-4 rounded-2xl bg-white/90 border-2 border-green-500/30 focus:border-orange-400 focus:ring-4 focus:ring-orange-400/20 transition-all duration-300 text-gray-800 font-medium appearance-none form-input-mobile enhanced-input">
                                    <option value="Transfer Bank" <?= ($_POST['metode_pembayaran'] ?? '') === 'Transfer Bank' ? 'selected' : '' ?>>Transfer Bank</option>
                                    <option value="QRIS" <?= ($_POST['metode_pembayaran'] ?? '') === 'QRIS' ? 'selected' : '' ?>>QRIS</option>
                                    <option value="Tunai" <?= ($_POST['metode_pembayaran'] ?? '') === 'Tunai' ? 'selected' : '' ?>>Tunai (COD)</option>
                                    <option value="E-Wallet" <?= ($_POST['metode_pembayaran'] ?? '') === 'E-Wallet' ? 'selected' : '' ?>>E-Wallet</option>
                                </select>
                            </div>

                            <!-- MODIFIKASI BARU: Info Ongkir Dinamis -->
                            <div id="ongkir_info" class="info-message hidden">
                                <div class="info-content">
                                    <i class="fas fa-info-circle info-icon"></i>
                                    <div class="info-text">
                                        <div class="info-title">Informasi Ongkos Kirim</div>
                                        <div class="info-detail" id="ongkir_message">
                                            Pilih metode pengiriman untuk melihat informasi ongkir
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <button 
                                type="submit" 
                                id="submitBtn"
                                <?= empty($cart) ? 'disabled' : '' ?>
                                class="w-full bg-gradient-to-r from-orange-400 to-orange-500 text-white py-5 px-8 rounded-2xl font-bold text-lg hover:from-orange-500 hover:to-orange-600 transition-all duration-300 shadow-lg hover:shadow-xl transform hover:-translate-y-1 touch-feedback flex items-center justify-center space-x-3 disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none checkout-btn-mobile">
                                <i class="fas fa-paper-plane text-xl"></i>
                                <span id="submitText">Proses Pesanan - Rp <?= number_format($grandTotal, 0, ',', '.') ?></span>
                            </button>

                            <p class="text-center text-white/60 text-sm mt-4">
                                Dengan melanjutkan, Anda menyetujui syarat dan ketentuan kami.
                            </p>
                        </form>
                    </div>
                </div>

                <!-- Order Summary -->
                <div class="animate-on-scroll">
                    <div class="glass-effect rounded-3xl shadow-2xl p-6 md:p-8 sticky-summary">
                        <div class="order-summary-header">
                            <h2 class="order-summary-title">Ringkasan Pesanan</h2>
                            <div class="order-count-badge">
                                <?= $cartCount ?> item
                            </div>
                        </div>

                        <!-- PROMO INFO -->
                        <?php if ($promoActive): ?>
                        <div class="promo-banner rounded-2xl p-4 mb-4">
                            <div class="flex items-center space-x-2 text-white mb-2">
                                <i class="fas fa-gift"></i>
                                <span class="font-semibold">Promo Jumat Aktif</span>
                            </div>
                            <p class="text-white/90 text-sm">
                                Beli 3 dapat 1 Es Teh Original gratis
                            </p>
                            <?php if ($eligibleForPromo): ?>
                            <div class="flex items-center space-x-2 text-green-300 text-sm mt-2">
                                <i class="fas fa-check-circle"></i>
                                <span>Promo diterapkan!</span>
                            </div>
                            <?php else: ?>
                            <div class="flex items-center space-x-2 text-orange-200 text-sm mt-2">
                                <i class="fas fa-info-circle"></i>
                                <span>Butuh <?= max(0, 3 - $paidProductsCount) ?> produk berbayar lagi</span>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>

                        <!-- SHIPPING INFO - MODIFIKASI BARU -->
                        <div class="shipping-info rounded-2xl p-4 mb-6">
                            <div class="flex items-center justify-between mb-3">
                                <span class="text-white font-semibold">Total Produk Berbayar:</span>
                                <span class="text-white font-bold text-lg"><?= $paidProductsCount ?> item</span>
                            </div>

                            <!-- Progress Bar -->
                            <div class="shipping-progress mb-3">
                                <div class="shipping-progress-fill" style="width: <?= min(($paidProductsCount / 10) * 100, 100) ?>%"></div>
                            </div>

                            <?php if ($paidProductsCount < 10): ?>
                            <div class="flex items-start space-x-2 text-orange-300 text-sm mb-2">
                                <i class="fas fa-info-circle mt-0.5 flex-shrink-0"></i>
                                <span>Minimal 10 produk berbayar untuk layanan antar</span>
                            </div>
                            <div class="text-green-300 text-sm">
                                <span>Tambahkan <strong class="text-white"><?= 10 - $paidProductsCount ?></strong> produk berbayar lagi untuk bisa diantar</span>
                            </div>
                            <?php else: ?>
                            <div class="flex items-center space-x-2 text-green-300 text-sm">
                                <i class="fas fa-check-circle"></i>
                                <span class="font-semibold">Anda sudah bisa memilih layanan antar!</span>
                            </div>
                            <?php endif; ?>
                        </div>

                        <?php if (empty($cart)): ?>
                        <div class="empty-state">
                            <i class="fas fa-shopping-cart"></i>
                            <p>Keranjang belanja Anda kosong.</p>
                            <a href="menu.php" class="btn-primary">
                                <i class="fas fa-utensils mr-2"></i>Pesan Sekarang
                            </a>
                        </div>
                        <?php else: ?>
                        <!-- Cart Items -->
                        <div class="space-y-4 mb-6 max-h-80 overflow-y-auto pr-2">
                            <?php foreach ($cart as $index => $item): 
                            $isFreeProduct = isset($item['is_free']) && $item['is_free'] === true;
                            $imagePath = '../assets/img/' . ($item['image'] ?? 'default.jpg');
                            if (!file_exists($imagePath) || empty($item['image'])) {
                                $imagePath = 'https://placehold.co/200x200/2E8B57/FFFFFF?text=' . urlencode(substr($item['name'] ?? 'Produk', 0, 15));
                            }
                            ?>
                            <div class="stagger-item bg-white/20 rounded-2xl p-4 shadow-lg border border-white/10 <?= $isFreeProduct ? 'free-product-card' : '' ?>">
                                <div class="flex items-center space-x-4">
                                    <img src="<?= $imagePath ?>" 
                                         alt="<?= htmlspecialchars($item['name'] ?? 'Produk') ?>"
                                         class="w-16 h-16 rounded-xl object-cover shadow-md"
                                         onerror="this.src='https://placehold.co/200x200/2E8B57/FFFFFF?text=No+Image'"
                                         loading="lazy">
                                    <div class="flex-grow">
                                        <div class="flex items-center justify-between mb-1">
                                            <h3 class="font-bold text-white text-lg">
                                                <?= htmlspecialchars($item['name'] ?? 'Produk') ?>
                                            </h3>
                                            <?php if ($isFreeProduct): ?>
                                            <span class="free-product-badge">GRATIS</span>
                                            <?php endif; ?>
                                        </div>
                                        <p class="text-orange-300 font-semibold">
                                            <?= ($item['qty'] ?? 0) ?> x 
                                            <?php if ($isFreeProduct): ?>
                                            <span class="line-through text-orange-200/50">Rp <?= number_format($freeProductData['harga'] ?? 0, 0, ',', '.') ?></span>
                                            <span class="text-green-300 ml-2">GRATIS!</span>
                                            <?php else: ?>
                                            Rp <?= number_format($item['price'] ?? 0, 0, ',', '.') ?>
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-white font-bold text-lg">
                                            <?php if ($isFreeProduct): ?>
                                            <span class="line-through text-white/50">Rp <?= number_format(($freeProductData['harga'] ?? 0) * ($item['qty'] ?? 0), 0, ',', '.') ?></span>
                                            <span class="text-green-300 block">GRATIS</span>
                                            <?php else: ?>
                                            Rp <?= number_format(($item['price'] ?? 0) * ($item['qty'] ?? 0), 0, ',', '.') ?>
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Price Breakdown -->
                        <div class="price-breakdown">
                            <div class="price-row">
                                <span class="price-label">Subtotal (<?= count($cart) ?> item)</span>
                                <span class="price-value">Rp <?= number_format($totalPrice, 0, ',', '.') ?></span>
                            </div>

                            <!-- Discount from Promo -->
                            <?php if ($eligibleForPromo && $freeProductData): ?>
                            <div class="price-row discount">
                                <span class="price-label">Diskon Promo Jumat</span>
                                <span class="price-value">- Rp <?= number_format($discount, 0, ',', '.') ?></span>
                            </div>
                            <?php endif; ?>

                            <!-- MODIFIKASI BARU: Ongkos Kirim Dinamis -->
                            <div class="price-row" id="ongkir_display">
                                <span class="price-label">Ongkos Kirim</span>
                                <span class="price-value">Rp <?= number_format($ongkir, 0, ',', '.') ?></span>
                            </div>

                            <div class="price-row total">
                                <span class="price-label">Total Pembayaran</span>
                                <span class="price-value" id="grand_total_display">
                                    Rp <?= number_format($grandTotal, 0, ',', '.') ?>
                                </span>
                            </div>
                        </div>

                        <!-- MODIFIKASI BARU: Info Tambahan untuk Pengiriman -->
                        <div id="additional_info" class="text-xs text-white/60 mt-2 hidden">
                            <p id="additional_message"></p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<!-- Footer -->
<footer>
    <div class="container">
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
                    <li><a href="tel:+628123456789"><i class="fas fa-phone"></i> +62 812-3456-789</a></li>
                    <li><a href="mailto:info@estehlegenda.com"><i class="fas fa-envelope"></i> info@gmail.com</a></li>
                    <li><a href="#"><i class="fas fa-map-marker-alt"></i>Kampung Batu nunggul RT 004 RW 009, sukatani rajeg tangerang, Banten</a></li>
                    <li><a href="#"><i class="fas fa-clock"></i> Buka Setiap Hari 09:00 - 17:00</a></li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            &copy; <?= date('Y') ?> EsTehLegenda Djasmin. Semua hak cipta dilindungi. Dibuat dengan <span class="love">❤️</span> untuk pecinta es teh.
        </div>
    </div>
</footer>

<!-- Toast Notification -->
<div id="toast" class="fixed bottom-8 right-8 px-6 py-4 rounded-2xl shadow-2xl transform translate-y-20 opacity-0 transition-all duration-300 z-50 max-w-sm">
    <div class="flex items-center space-x-3">
        <i class="fas fa-check-circle text-xl"></i>
        <span id="toastMessage" class="font-semibold">Pesanan berhasil!</span>
    </div>
</div>

<!-- Loading Overlay -->
<div id="loadingOverlay" class="loading-overlay">
    <div class="loading-spinner"></div>
</div>

<script>
    // Mobile Navigation
    const hamburger = document.querySelector('.hamburger');
    const navLinks = document.querySelector('.nav-links');

    if (hamburger && navLinks) {
        hamburger.addEventListener('click', () => {
            const expanded = hamburger.getAttribute('aria-expanded') === 'true';
            hamburger.setAttribute('aria-expanded', !expanded);
            hamburger.classList.toggle('open');
            navLinks.classList.toggle('open');
        });

        // Close mobile menu on link click
        navLinks.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => {
                hamburger.classList.remove('open');
                navLinks.classList.remove('open');
                hamburger.setAttribute('aria-expanded', 'false');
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
        }
    });

    // Mobile FAB functionality
    const mobileFab = document.getElementById('mobileFab');
    if (mobileFab) {
        mobileFab.addEventListener('click', () => {
            const submitBtn = document.getElementById('submitBtn');
            if (submitBtn) {
                submitBtn.scrollIntoView({ 
                    behavior: 'smooth', 
                    block: 'center'
                });

                // Add visual feedback
                mobileFab.style.transform = 'scale(0.9)';
                setTimeout(() => {
                    mobileFab.style.transform = 'scale(1)';
                }, 150);
            }
        });

        // Hide FAB when scrolling near bottom
        window.addEventListener('scroll', () => {
                        if (window.innerHeight + window.scrollY >= document.body.offsetHeight - 100) {
                mobileFab.style.opacity = '0';
                mobileFab.style.transform = 'scale(0.8)';
            } else {
                mobileFab.style.opacity = '1';
                mobileFab.style.transform = 'scale(1)';
            }
        });
    }

    // Shipping Method Selection - MODIFIKASI BARU DENGAN RADIO BUTTON
    function selectShipping(method) {
        // Remove selected class from all options
        document.querySelectorAll('.shipping-option').forEach(option => {
            option.classList.remove('selected');
        });

        // Remove selected class from all radio buttons
        document.querySelectorAll('.custom-radio').forEach(radio => {
            radio.classList.remove('selected');
        });

        // Add selected class to chosen option and radio button
        const selectedOption = document.getElementById(`shipping_${method}`);
        const selectedRadio = document.getElementById(`radio_${method}`);

        if (selectedOption && selectedRadio) {
            selectedOption.classList.add('selected');
            selectedRadio.classList.add('selected');
        }

        // Update hidden input
        document.getElementById('metode_pengiriman').value = method;

        // Toggle address field and update ongkir info
        toggleAddressField();
        updateOngkirInfo(method);
    }

    function toggleAddressField() {
        const method = document.getElementById('metode_pengiriman').value;
        const addressField = document.getElementById('alamat_field');
        const addressInput = document.querySelector('textarea[name="alamat"]');

        if (method === 'antar') {
            addressField.style.display = 'block';
            if (addressInput) {
                addressInput.required = true;
            }
        } else {
            addressField.style.display = 'none';
            if (addressInput) {
                addressInput.required = false;
            }
        }
    }

    // MODIFIKASI BARU: Update informasi ongkir berdasarkan metode pengiriman
    function updateOngkirInfo(method) {
        const ongkirInfo = document.getElementById('ongkir_info');
        const ongkirMessage = document.getElementById('ongkir_message');
        const ongkirDisplay = document.getElementById('ongkir_display');
        const grandTotalDisplay = document.getElementById('grand_total_display');
        const submitText = document.getElementById('submitText');
        const additionalInfo = document.getElementById('additional_info');
        const additionalMessage = document.getElementById('additional_message');

        const totalPrice = <?= $totalPrice ?>;
        const discount = <?= $discount ?>;

        if (method === 'ambil_di_tempat') {
            // Tidak ada ongkir untuk ambil di tempat
            const ongkir = 0;
            const grandTotal = totalPrice - discount + ongkir;

            ongkirInfo.classList.remove('hidden');
            ongkirMessage.innerHTML = '<i class="fas fa-check-circle text-green-400"></i> Tidak ada biaya ongkir untuk pengambilan di tempat';

            // Update display
            ongkirDisplay.innerHTML = `
                <span class="price-label">Ongkos Kirim</span>
                <span class="price-value">Rp 0</span>
            `;

            grandTotalDisplay.textContent = `Rp ${grandTotal.toLocaleString('id-ID')}`;
            submitText.textContent = `Proses Pesanan - Rp ${grandTotal.toLocaleString('id-ID')}`;

            // Sembunyikan info tambahan
            additionalInfo.classList.add('hidden');

        } else if (method === 'antar') {
            // Untuk pengiriman, tampilkan info menunggu konfirmasi
            ongkirInfo.classList.remove('hidden');
            ongkirMessage.innerHTML = '<i class="fas fa-clock text-orange-400"></i> Ongkos kirim akan dikonfirmasi oleh admin setelah pemesanan';

            // Update display dengan ongkir sementara 0
            const ongkir = 0;
            const grandTotal = totalPrice - discount + ongkir;

            ongkirDisplay.innerHTML = `
                <span class="price-label">Ongkos Kirim</span>
                <span class="price-value text-orange-400">Akan dikonfirmasi</span>
            `;

            grandTotalDisplay.innerHTML = `
                <span class="price-value text-orange-400">Akan dikonfirmasi</span>
            `;

            submitText.innerHTML = `<i class="fas fa-clock"></i> Tunggu Konfirmasi Ongkir`;

            // Tampilkan info tambahan
            additionalInfo.classList.remove('hidden');
            additionalMessage.innerHTML = 'Total akhir akan dikonfirmasi setelah admin menetapkan ongkos kirim berdasarkan alamat Anda';
        }
    }

    function showShippingError() {
        showToast('Minimal 10 produk berbayar untuk layanan antar', 'warning');
    }

    // Initialize shipping method on page load
    document.addEventListener('DOMContentLoaded', function() {
        // Set default shipping method
        selectShipping('ambil_di_tempat');

        // If there was a previous selection from form submission, restore it
        const previousMethod = '<?= $_POST['metode_pengiriman'] ?? 'ambil_di_tempat' ?>';
        if (previousMethod && previousMethod !== 'ambil_di_tempat') {
            // Check if user is eligible for delivery
            const paidProductsCount = <?= $paidProductsCount ?>;
            if (paidProductsCount >= 10) {
                selectShipping(previousMethod);
            }
        }

        // Mobile-specific optimizations
        if (window.innerWidth <= 768) {
            // Improve touch targets for mobile
            document.querySelectorAll('input, select, textarea').forEach(element => {
                element.classList.add('form-input-mobile');
            });

            // Add touch feedback to all interactive elements
            document.querySelectorAll('button, .shipping-option, a').forEach(element => {
                element.classList.add('touch-feedback');
            });
        }

        // Auto-focus on first input
        const firstInput = document.querySelector('input[name="nama"]');
        if (firstInput) {
            setTimeout(() => {
                firstInput.focus();
            }, 500);
        }
    });

    // Toast Notification - MODIFIKASI: Warna-warni
    function showToast(message, type = 'success') {
        const toast = document.getElementById('toast');
        const toastMessage = document.getElementById('toastMessage');
        const icon = toast.querySelector('i');

        if (!toast || !toastMessage) return;

        // Reset classes
        toast.className = 'fixed bottom-8 right-8 px-6 py-4 rounded-2xl shadow-2xl transform translate-y-20 opacity-0 transition-all duration-300 z-50 max-w-sm flex items-center space-x-3';

        switch(type) {
            case 'error':
                toast.classList.add('error');
                icon.className = 'fas fa-exclamation-circle text-xl';
                break;
            case 'warning':
                toast.classList.add('warning');
                icon.className = 'fas fa-exclamation-triangle text-xl';
                break;
            case 'info':
                toast.classList.add('info');
                icon.className = 'fas fa-info-circle text-xl';
                break;
            default:
                toast.classList.add('success');
                icon.className = 'fas fa-check-circle text-xl';
        }

        toastMessage.textContent = message;

        // Show toast
        setTimeout(() => {
            toast.classList.remove('translate-y-20', 'opacity-0');
            toast.classList.add('translate-y-0', 'opacity-100', 'show');
        }, 100);

        // Hide toast
        setTimeout(() => {
            toast.classList.remove('translate-y-0', 'opacity-100', 'show');
            toast.classList.add('translate-y-20', 'opacity-0');
        }, 3000);
    }

    // Loading Overlay
    function showLoading() {
        const overlay = document.getElementById('loadingOverlay');
        overlay.classList.add('active');
    }

    function hideLoading() {
        const overlay = document.getElementById('loadingOverlay');
        overlay.classList.remove('active');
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

    // Initialize everything when DOM is loaded
    document.addEventListener('DOMContentLoaded', function() {
        initScrollAnimations();

        // Stagger animation for cart items
        const cartItems = document.querySelectorAll('.stagger-item');
        cartItems.forEach((item, index) => {
            item.style.animationDelay = `${index * 0.1}s`;
        });

        // Form submission loading
        const form = document.getElementById('checkoutForm');
        if (form) {
            form.addEventListener('submit', function(e) {
                const submitBtn = document.getElementById('submitBtn');
                const cartEmpty = <?= empty($cart) ? 'true' : 'false' ?>;
                const shippingMethod = document.getElementById('metode_pengiriman').value;

                if (cartEmpty) {
                    e.preventDefault();
                    showToast('Keranjang belanja Anda kosong. Silakan tambahkan produk terlebih dahulu.', 'warning');
                    return false;
                }

                // Validate shipping method and address
                const addressInput = document.querySelector('textarea[name="alamat"]');

                if (shippingMethod === 'antar' && (!addressInput || !addressInput.value.trim())) {
                    e.preventDefault();
                    showToast('Harap isi alamat pengiriman untuk layanan antar.', 'warning');
                    addressInput.focus();
                    return false;
                }

                // Show loading state dengan pesan yang sesuai
                submitBtn.disabled = true;
                if (shippingMethod === 'antar') {
                    submitBtn.innerHTML = '<i class="fas fa-clock fa-spin"></i><span>Menunggu Konfirmasi Ongkir...</span>';
                } else {
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Memproses Pesanan...</span>';
                }
                showLoading();
            });
        }

        // Enhanced error message handling
        <?php if (!empty($error_message)): ?>
        setTimeout(() => {
            const errorDiv = document.querySelector('.error-message');
            if (errorDiv) {
                errorDiv.scrollIntoView({ 
                    behavior: 'smooth', 
                    block: 'center' 
                });
            }
        }, 500);
        <?php endif; ?>

        // Form validation enhancement
        const inputs = document.querySelectorAll('input, textarea, select');
        inputs.forEach(input => {
            input.addEventListener('invalid', function(e) {
                e.preventDefault();
                this.classList.add('error');

                if (this.name === 'alamat') {
                    showToast('Harap isi alamat pengiriman untuk layanan antar.', 'warning');
                } else {
                    showToast('Harap lengkapi semua field yang wajib diisi.', 'warning');
                }
            });

            input.addEventListener('input', function() {
                this.classList.remove('error');
            });
        });

        // Real-time character counter for textarea
        const textarea = document.querySelector('textarea[name="catatan"]');
        if (textarea) {
            const counter = document.createElement('div');
            counter.className = 'text-right text-white/60 text-sm mt-1';
            textarea.parentNode.appendChild(counter);

            function updateCounter() {
                const length = textarea.value.length;
                counter.textContent = `${length}/500 karakter`;

                if (length > 450) {
                    counter.classList.add('text-orange-400');
                } else {
                    counter.classList.remove('text-orange-400');
                }
            }

            textarea.addEventListener('input', updateCounter);
            updateCounter();
        }

        // Mobile-optimized enhancements
        if (window.innerWidth <= 768) {
            // Prevent zoom on input focus for iOS
            document.querySelectorAll('input, textarea, select').forEach(element => {
                element.addEventListener('focus', () => {
                    window.scrollTo(0, 0);
                    document.body.style.zoom = "100%";
                });
            });

            // Improve touch scrolling
            document.querySelectorAll('.overflow-y-auto').forEach(element => {
                element.style.webkitOverflowScrolling = 'touch';
            });
        }

        console.log('Checkout page loaded successfully!');
    });

    // Add reduced motion support
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        document.body.classList.add('reduced-motion');
    }

    // MODIFIKASI BARU: Fungsi untuk mengecek status konfirmasi ongkir
    function checkOngkirConfirmation(orderId) {
        console.log(`Checking ongkir confirmation for order: ${orderId}`);

        // Redirect ke halaman checkout dengan parameter order_id
        window.location.href = `checkout.php?order_id=${orderId}`;
    }

    // MODIFIKASI BARU: Auto-redirect jika ada order_id di URL (untuk testing)
    const urlParams = new URLSearchParams(window.location.search);
    const orderId = urlParams.get('order_id');
    if (orderId && !<?= $ongkirConfirmed ? 'true' : 'false' ?>) {
        console.log(`Order ID detected in URL: ${orderId}`);
    }

    // Enhanced animations for success messages
    function animateSuccessElements() {
        const successElements = document.querySelectorAll('.success-message, .success-icon');
        successElements.forEach((element, index) => {
            element.style.animationDelay = `${index * 0.2}s`;
        });
    }

    // Initialize success animations
    animateSuccessElements();

    // Enhanced gradient animations
    function enhanceGradientAnimations() {
        const gradientElements = document.querySelectorAll('.warning-banner, .error-message, .success-message, .info-message, .promo-banner');
        gradientElements.forEach(element => {
            element.style.animationDuration = '4s';
        });
    }

    // Initialize gradient animations
    enhanceGradientAnimations();

    // Performance monitoring
    window.addEventListener('load', () => {
        // Measure page load time
        const loadTime = performance.timing.loadEventEnd - performance.timing.navigationStart;
        console.log(`Checkout page load time: ${loadTime}ms`);
        
        // Add loaded class to body untuk post-load styles
        document.body.classList.add('loaded');
    });

    // Error handling untuk images
    document.querySelectorAll('img').forEach(img => {
        img.addEventListener('error', function() {
            this.src = 'https://placehold.co/200x200/2E8B57/FFFFFF?text=Gambar+Tidak+Tersedia';
            this.alt = 'Gambar tidak tersedia';
            this.style.opacity = '1';
        });
    });

    // Enhanced hover effects untuk desktop
    if (window.innerWidth > 768) {
        document.querySelectorAll('.social-link').forEach(link => {
            link.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-3px) scale(1.1)';
            });
            
            link.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
            });
        });

        document.querySelectorAll('.shipping-option').forEach(option => {
            option.addEventListener('mouseenter', function() {
                if (!this.classList.contains('disabled') && !this.classList.contains('selected')) {
                    this.style.transform = 'translateY(-2px)';
                    this.style.boxShadow = '0 8px 25px rgba(255, 255, 255, 0.1)';
                }
            });
            
            option.addEventListener('mouseleave', function() {
                if (!this.classList.contains('disabled') && !this.classList.contains('selected')) {
                    this.style.transform = 'translateY(0)';
                    this.style.boxShadow = 'none';
                }
            });
        });
    }

    // Final initialization message
    console.log('🎉 EsTehLegenda Djasmin Checkout successfully initialized!');
    console.log('✅ Tampilan peringatan warna-warni telah diterapkan');
    console.log('✅ Gradient animations aktif');
    console.log('✅ Mobile navigation berfungsi');
    console.log('✅ Shipping method selection bekerja');
    console.log('✅ Form validation enhanced');
</script>
</body>
</html>