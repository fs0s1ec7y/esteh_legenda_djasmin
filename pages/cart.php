<?php
session_start();
include('../config/config.php');

// Handle update cart
if (isset($_POST['update_cart']) && isset($_POST['qty']) && is_array($_POST['qty'])) {
    foreach ($_POST['qty'] as $index => $qty) {
        $index = (int)$index;
        $qty = max(1, (int)$qty);

        if (isset($_SESSION['cart'][$index])) {
            $product_id = $_SESSION['cart'][$index]['id'];
            $stockQuery = mysqli_query($conn, "SELECT stok FROM products WHERE id = $product_id");
            if ($stockRow = mysqli_fetch_assoc($stockQuery)) {
                $availableStock = (int)$stockRow['stok'];
                if ($qty > $availableStock) {
                    $qty = $availableStock;
                }
            }
            $_SESSION['cart'][$index]['qty'] = $qty;
        }
    }
    header('Location: cart.php?success=update');
    exit;
}

// Handle remove item
if (isset($_POST['remove_item']) && is_numeric($_POST['remove_item'])) {
    $index = (int)$_POST['remove_item'];
    if (isset($_SESSION['cart'][$index])) {
        unset($_SESSION['cart'][$index]);
        $_SESSION['cart'] = array_values($_SESSION['cart']);
    }
    header('Location: cart.php?success=remove');
    exit;
}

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
$cartItems = $_SESSION['cart'] ?? [];
$paidProductsCount = 0;
$freeProductIndex = null;

foreach ($cartItems as $index => $item) {
    // Cek jika ini adalah produk gratis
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
    
    // Jika belum ada produk gratis, tambahkan
    if ($freeProductIndex === null) {
        $freeProduct = [
            'id' => $freeProductData['id'],
            'name' => $freeProductData['nama_produk'] . ' (GRATIS)',
            'price' => 0,
            'qty' => 1,
            'image' => $freeProductData['gambar'],
            'is_free' => true
        ];
        $_SESSION['cart'][] = $freeProduct;
        $freeProductAdded = true;
        
        // Refresh cart items setelah menambahkan produk gratis
        $cartItems = $_SESSION['cart'];
    }
} else {
    // Jika tidak eligible untuk promo, hapus produk gratis jika ada
    if ($freeProductIndex !== null) {
        unset($_SESSION['cart'][$freeProductIndex]);
        $_SESSION['cart'] = array_values($_SESSION['cart']);
        $cartItems = $_SESSION['cart'];
    }
}

// Ambil data keranjang setelah modifikasi promo
$productIds = [];
foreach ($cartItems as $item) {
    if (isset($item['id'])) {
        $productIds[] = (int)$item['id'];
    }
}

$productsInCart = [];
$total = 0;
$totalProduk = 0;

if (!empty($productIds)) {
    $idsString = implode(',', array_unique($productIds));
    $query = "SELECT id, nama_produk, harga, harga_dua, opsi_harga, gambar, stok FROM products WHERE id IN ($idsString)";
    $result = mysqli_query($conn, $query);
    while ($row = mysqli_fetch_assoc($result)) {
        $productsInCart[$row['id']] = $row;
    }

    foreach ($cartItems as $index => $item) {
        if (isset($item['id']) && isset($productsInCart[$item['id']])) {
            // Tentukan harga berdasarkan size yang dipilih
            $selectedSize = $item['size'] ?? 'regular';
            $product = $productsInCart[$item['id']];
            
            if (isset($item['is_free']) && $item['is_free'] === true) {
                $price = 0;
            } else {
                if ($product['opsi_harga'] == 'dua_harga' && $selectedSize == 'large' && $product['harga_dua'] > 0) {
                    $price = $product['harga_dua'];
                } else {
                    $price = $product['harga'];
                }
            }
            
            $qty = isset($item['qty']) ? $item['qty'] : 0;
            $subtotal = $price * $qty;
            $total += $subtotal;
            $totalProduk += $qty;
        }
    }
}

$isLoggedIn = isset($_SESSION['user_id']);
$userName = $_SESSION['user_name'] ?? '';
$cartCount = isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'qty')) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" />
    <title>Keranjang Belanja - Es Teh Legenda Djasmin</title>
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
            padding: 140px 15px 60px;
            background: var(--background-gradient), url('../assets/img/hero-bg.jpg');
            background-size: cover;
            background-position: center;
            color: var(--white);
            position: relative;
            overflow: hidden;
            text-align: center;
        }
        
        .hero h1 {
            font-size: 3rem;
            margin-bottom: 20px;
            text-shadow: 0 2px 8px rgba(0,0,0,0.5);
            animation: fadeInDown 1s ease;
        }
        
        .hero p {
            font-size: 1.2rem;
            margin-bottom: 40px;
            opacity: 0.9;
            text-shadow: 0 1px 5px rgba(0,0,0,0.4);
            animation: fadeInUp 1s ease 0.3s both;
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

        /* Promo Banner Styles */
        .promo-banner {
            background: linear-gradient(135deg, #FF9F1C, #FF6B6B);
            border: 2px solid rgba(255, 255, 255, 0.3);
            animation: pulse 2s infinite;
        }
        
        .free-product-badge {
            background: linear-gradient(135deg, #FF6B6B, #FF9F1C);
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

        /* Size Badge */
        .size-badge {
            background: linear-gradient(135deg, #6A5ACD, #9370DB);
            color: white;
            border-radius: 12px;
            padding: 2px 8px;
            font-size: 11px;
            font-weight: 600;
            margin-left: 8px;
        }

        /* Cart Section Styles */
        .cart-section {
            padding-bottom: 100px;
            background: var(--background-gradient);
        }

        /* MOBILE SPECIFIC STYLES */
        .mobile-cart-item {
            flex-direction: column;
            align-items: flex-start;
            padding: 16px;
            gap: 12px;
        }
        
        .mobile-product-image {
            width: 80px;
            height: 80px;
            border-radius: 12px;
            object-fit: cover;
        }
        
        .mobile-product-details {
            width: 100%;
        }
        
        .mobile-product-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 8px;
        }
        
        .mobile-product-name {
            font-size: 16px;
            font-weight: 600;
            line-height: 1.3;
            flex: 1;
            margin-right: 8px;
        }
        
        .mobile-product-price {
            font-size: 16px;
            font-weight: 700;
            color: #FF9F1C;
            white-space: nowrap;
        }
        
        .mobile-controls-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
            margin-top: 8px;
        }
        
        .mobile-remove-btn {
            padding: 8px;
            color: #EF4444;
            border-radius: 8px;
            background: rgba(239, 68, 68, 0.1);
        }
        
        .mobile-cart-actions {
            display: flex;
            flex-direction: column;
            gap: 12px;
            width: 100%;
        }
        
        .mobile-cart-btn {
            width: 100%;
            padding: 16px;
            border-radius: 16px;
            font-weight: 600;
            font-size: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
        }
        
        .mobile-order-summary {
            position: relative;
            margin-top: 24px;
        }

        /* SIMPLIFIED CART ITEM STYLES */
        .simple-cart-item {
            display: flex;
            align-items: center;
            padding: 16px;
            background: white;
            border-radius: 16px;
            margin-bottom: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .simple-product-image {
            width: 70px;
            height: 70px;
            border-radius: 12px;
            object-fit: cover;
            margin-right: 16px;
        }
        
        .simple-product-info {
            flex: 1;
        }
        
        .simple-product-name {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 4px;
            color: #2C3E50;
        }
        
        .simple-product-price {
            font-size: 16px;
            font-weight: 700;
            color: #FF9F1C;
        }
        
        .simple-remove-btn {
            padding: 8px 12px;
            color: #EF4444;
            border-radius: 8px;
            background: rgba(239, 68, 68, 0.1);
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .simple-remove-btn:hover {
            background: rgba(239, 68, 68, 0.2);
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
                padding: 120px 15px 40px;
            }
            
            .hero h1 {
                font-size: 2.2rem;
            }
            
            .hero p {
                font-size: 1.1rem;
            }
            
            .cart-section {
                padding: 0 5px 80px;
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
                gap: 3px;
            }
            
            .logo-text span {
                font-size: 16px;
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
            
            /* Mobile Cart Overrides */
            .lg\\:col-span-2 {
                grid-column: span 1;
            }
            
            .lg\\:grid-cols-3 {
                grid-template-columns: 1fr;
            }
            
            .gap-8 {
                gap: 16px;
            }
            
            .p-6, .p-8 {
                padding: 16px;
            }
            
            .md\\:p-8 {
                padding: 16px;
            }
            
            .text-2xl, .text-3xl {
                font-size: 1.25rem;
            }
            
            .space-y-6 > * + * {
                margin-top: 16px;
            }
            
            .flex.space-x-4 {
                gap: 8px;
            }
            
            /* PERBAIKAN: Tampilan mobile lebih kecil dan optimal */
            .simple-cart-item {
                padding: 12px;
                margin-bottom: 8px;
            }
            
            .simple-product-image {
                width: 60px;
                height: 60px;
                margin-right: 12px;
            }
            
            .simple-product-name {
                font-size: 14px;
            }
            
            .simple-product-price {
                font-size: 14px;
            }
            
            .mobile-cart-btn {
                padding: 14px;
                font-size: 14px;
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
            
            .cart-section {
                padding: 0 0 60px;
            }
            
            .stagger-item {
                width: 100%;
            }
            
            .nav-links {
                width: 260px;
                padding: 25px 20px;
            }
            
            .nav-links a {
                font-size: 1rem;
                padding: 14px 16px;
            }
            
            /* Extra Small Mobile Optimizations */
            .simple-product-image {
                width: 50px;
                height: 50px;
            }
            
            .simple-product-name {
                font-size: 13px;
            }
            
            .simple-product-price {
                font-size: 13px;
            }
            
            .mobile-cart-btn {
                padding: 12px;
                font-size: 13px;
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
            
            .logo-text span {
                font-size: 14px;
            }
            
            .cart-icon {
                width: 35px;
                height: 35px;
                margin-left: 8px;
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
                margin-left: 8px;
                padding: 6px 12px;
                font-size: 0.8rem;
            }
        }

        @media (max-width: 360px) {
            /* PERBAIKAN: Optimasi untuk smartphone sangat kecil */
            .logo-text {
                font-size: 14px;
            }
            
            .logo-text span {
                font-size: 12px;
            }
            
            .simple-cart-item {
                padding: 10px;
            }
            
            .simple-product-image {
                width: 45px;
                height: 45px;
            }
            
            .hero h1 {
                font-size: 1.6rem;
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

        /* Toast Styles */
        #toast {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: var(--primary-color);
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
            animation: slideInToast 0.4s ease;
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
        
        #toast.error {
            background: #FF6B6B;
            animation: shake 0.5s ease;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
        
        #toast.warning {
            background: var(--accent-color);
        }

        /* MODIFIKASI: Footer Styles - DIPERBARUI seperti index.php */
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

/* Modal Styles */
#deleteModal {
    background: rgba(0,0,0,0.5);
    backdrop-filter: blur(10px);
}

/* Prevent Zoom on Mobile */
input[type="number"] {
    font-size: 16px; /* Minimum font-size to prevent zoom on iOS */
}

/* Touch Feedback */
.touch-feedback:active {
    transform: scale(0.95);
    transition: transform 0.1s ease;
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
            <h1>Keranjang Belanja</h1>
            <p>Tinjau pesanan Anda dengan mudah</p>
        </div>
    </section>

    <!-- Cart Section -->
    <main class="cart-section">
        <div class="container">
            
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
                            <span>Tambahkan <?= max(0, 3 - $paidProductsCount) ?> produk lagi untuk mendapatkan promo</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!empty($cartItems) && !empty($productsInCart)): ?>
            <div class="grid lg:grid-cols-3 gap-8">
                <!-- Cart Items -->
                <div class="lg:col-span-2">
                    <div class="glass-effect rounded-3xl shadow-2xl p-6 md:p-8 animate-on-scroll">
                        <div class="flex items-center justify-between mb-8">
                            <h2 class="text-2xl md:text-3xl font-bold text-white font-playfair">
                                Item Keranjang
                            </h2>
                            <span class="bg-white/20 text-white px-4 py-2 rounded-full text-sm font-semibold">
                                <?= count($cartItems) ?> items
                            </span>
                        </div>

                        <!-- SIMPLIFIED CART ITEMS - Tanpa Qty, Subtotal, dan Stok -->
                        <div class="space-y-4">
                            <?php foreach ($cartItems as $index => $item): 
                                $isFreeProduct = isset($item['is_free']) && $item['is_free'] === true;
                                
                                if (!isset($productsInCart[$item['id']]) && !$isFreeProduct) continue;
                                
                                if ($isFreeProduct) {
                                    $product = [
                                        'nama_produk' => $item['name'],
                                        'harga' => 0,
                                        'harga_dua' => 0,
                                        'opsi_harga' => 'satu_harga',
                                        'gambar' => $item['image'],
                                        'stok' => 999
                                    ];
                                } else {
                                    $product = $productsInCart[$item['id']];
                                }
                                
                                // Tentukan harga berdasarkan size yang dipilih
                                $selectedSize = $item['size'] ?? 'regular';
                                $hasTwoPrices = ($product['opsi_harga'] == 'dua_harga' && $product['harga_dua'] > 0);
                                
                                if ($isFreeProduct) {
                                    $price = 0;
                                } else {
                                    if ($hasTwoPrices && $selectedSize == 'large') {
                                        $price = $product['harga_dua'];
                                    } else {
                                        $price = $product['harga'];
                                    }
                                }
                                
                                $qty = $item['qty'];
                                $imagePath = '../assets/img/' . htmlspecialchars($product['gambar']);
                                if (!file_exists($imagePath)) {
                                    $imagePath = 'https://placehold.co/200x200/2E8B57/FFFFFF?text=' . urlencode(substr($product['nama_produk'], 0, 15));
                                }
                            ?>
                            
                            <!-- Simplified Cart Item - Desktop & Mobile -->
                            <div class="simple-cart-item stagger-item <?= $isFreeProduct ? 'free-product-card' : '' ?>" 
                                 data-index="<?= $index ?>" data-is-free="<?= $isFreeProduct ? 'true' : 'false' ?>">
                                <!-- Product Image -->
                                <img src="<?= $imagePath ?>" 
                                     alt="<?= htmlspecialchars($product['nama_produk']) ?>"
                                     class="simple-product-image"
                                     onerror="this.src='https://placehold.co/200x200/2E8B57/FFFFFF?text=No+Image'"
                                     loading="lazy">
                                
                                <!-- Product Details -->
                                <div class="simple-product-info">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <h3 class="simple-product-name">
                                                <?= htmlspecialchars($product['nama_produk']) ?>
                                                <?php if ($hasTwoPrices && !$isFreeProduct): ?>
                                                    <span class="size-badge">
                                                        <?= ucfirst($selectedSize) ?>
                                                    </span>
                                                <?php endif; ?>
                                            </h3>
                                            <p class="simple-product-price">
                                                <?php if ($isFreeProduct): ?>
                                                    <span class="text-green-600 font-bold">GRATIS!</span>
                                                <?php else: ?>
                                                    Rp <?= number_format($price, 0, ',', '.') ?>
                                                <?php endif; ?>
                                            </p>
                                        </div>
                                        
                                        <?php if ($isFreeProduct): ?>
                                            <span class="free-product-badge">GRATIS</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <!-- Remove Button -->
                                <?php if (!$isFreeProduct): ?>
                                    <form method="POST" action="cart.php" class="inline-block">
                                        <input type="hidden" name="remove_item" value="<?= $index ?>">
                                        <button type="submit" 
                                                class="simple-remove-btn touch-feedback"
                                                aria-label="Hapus <?= htmlspecialchars($product['nama_produk']) ?> dari keranjang"
                                                onclick="return confirm('Hapus <?= htmlspecialchars($product['nama_produk']) ?> dari keranjang?')">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <button type="button" 
                                            class="simple-remove-btn text-gray-400 cursor-not-allowed"
                                            aria-label="Produk gratis tidak dapat dihapus"
                                            title="Produk gratis tidak dapat dihapus"
                                            disabled>
                                        <i class="fas fa-lock"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Cart Actions -->
                        <div class="flex flex-col sm:flex-row gap-4 pt-6 border-t border-white/30 mt-6">
                            <a href="menu.php" 
                               class="flex-1 bg-transparent border-2 border-white text-white py-4 px-8 rounded-2xl font-semibold hover:bg-white hover:text-green-600 transition-all duration-300 shadow-lg hover:shadow-xl transform hover:-translate-y-1 flex items-center justify-center space-x-3 touch-feedback text-center no-underline">
                                <i class="fas fa-shopping-bag"></i>
                                <span>Lanjut Belanja</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Order Summary -->
                <div class="lg:col-span-1">
                    <div class="glass-effect rounded-3xl shadow-2xl p-6 md:p-8 sticky top-32 animate-on-scroll mobile-order-summary">
                        <h2 class="text-2xl md:text-3xl font-bold text-white font-playfair mb-8 text-center">
                            Ringkasan Pesanan
                        </h2>
                        
                        <!-- PROMO INFO -->
                        <?php if ($promoActive): ?>
                        <div class="bg-orange-500/20 rounded-2xl p-4 mb-4 border border-orange-400/30">
                            <div class="flex items-center space-x-2 text-orange-300 mb-2">
                                <i class="fas fa-gift"></i>
                                <span class="font-semibold">Promo Jumat Aktif</span>
                            </div>
                            <p class="text-orange-200 text-sm">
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
                                    <span>Butuh <?= max(0, 3 - $paidProductsCount) ?> produk lagi</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>

                        <!-- SHIPPING INFO - DIHAPUS ONGKOS KIRIM -->
                        <div class="shipping-info rounded-2xl p-4 mb-6">
                            <div class="flex items-center justify-between mb-3">
                                <span class="text-white font-semibold">Total Produk:</span>
                                <span class="text-white font-bold text-lg"><?= $totalProduk ?> item</span>
                            </div>
                            
                            <!-- Progress Bar -->
                            <div class="shipping-progress mb-3">
                                <div class="shipping-progress-fill" style="width: <?= min(($paidProductsCount / 10) * 100, 100) ?>%"></div>
                            </div>
                            
                            <?php if ($paidProductsCount < 10): ?>
                                <div class="flex items-start space-x-2 text-orange-300 text-sm mb-2">
                                    <i class="fas fa-info-circle mt-0.5 flex-shrink-0"></i>
                                    <span>Minimal 10 produk untuk layanan antar</span>
                                </div>
                                <div class="text-green-300 text-sm">
                                    <span>Tambahkan <strong class="text-white"><?= 10 - $paidProductsCount ?></strong> produk lagi untuk bisa diantar</span>
                                </div>
                            <?php else: ?>
                                <div class="flex items-center space-x-2 text-green-300 text-sm">
                                    <i class="fas fa-check-circle"></i>
                                    <span class="font-semibold">Anda sudah bisa memilih layanan antar!</span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="space-y-4 mb-6">
                            <div class="flex justify-between items-center text-white">
                                <span class="text-lg">Subtotal (<?= count($cartItems) ?> item)</span>
                                <span class="font-semibold text-lg">Rp <?= number_format($total, 0, ',', '.') ?></span>
                            </div>
                            
                            <!-- Discount from Promo -->
                            <?php if ($eligibleForPromo && $freeProductData): ?>
                                <div class="flex justify-between items-center text-green-300">
                                    <span class="text-lg">Diskon Promo Jumat</span>
                                    <span class="font-semibold text-lg">- Rp <?= number_format($freeProductData['harga'], 0, ',', '.') ?></span>
                                </div>
                            <?php endif; ?>
                            
                            <!-- ONGKOS KIRIM DIHAPUS -->
                            
                            <div class="border-t border-white/30 pt-4 mt-4">
                                <div class="flex justify-between items-center text-white">
                                    <span class="text-xl font-bold">Total</span>
                                    <span class="text-2xl font-bold text-orange-400">
                                        Rp <?= number_format($total - ($eligibleForPromo ? ($freeProductData['harga'] ?? 0) : 0), 0, ',', '.') ?>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <?php if ($isLoggedIn): ?>
                            <a href="checkout.php" 
                               class="w-full bg-orange-400 text-white py-4 px-8 rounded-2xl font-bold text-lg hover:bg-orange-500 transition-all duration-300 shadow-lg hover:shadow-xl transform hover:-translate-y-1 flex items-center justify-center space-x-3 touch-feedback no-underline">
                                <i class="fas fa-credit-card"></i>
                                <span>Proses Pembayaran</span>
                            </a>
                        <?php else: ?>
                            <div class="text-center space-y-3">
                                <button disabled class="w-full bg-gray-400 text-white py-4 px-8 rounded-2xl font-bold text-lg cursor-not-allowed opacity-75 flex items-center justify-center space-x-3">
                                    <i class="fas fa-credit-card"></i>
                                    <span>Login untuk Checkout</span>
                                </button>
                                <p class="text-white/80 text-sm">
                                    Silakan <a href="login.php" class="text-orange-400 font-semibold underline">login</a> untuk melanjutkan pembayaran
                                </p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <!-- Empty Cart State -->
            <div class="max-w-2xl mx-auto animate-on-scroll">
                <div class="glass-effect rounded-3xl shadow-2xl p-8 md:p-12 text-center">
                    <div class="w-32 h-32 bg-orange-400/20 rounded-full flex items-center justify-center mx-auto mb-8 animate-bounce">
                        <i class="fas fa-shopping-cart text-orange-400 text-5xl"></i>
                    </div>
                    <h3 class="text-3xl md:text-4xl font-bold text-white font-playfair mb-4">
                        Keranjang Kosong
                    </h3>
                    <p class="text-white/80 text-lg mb-8 max-w-md mx-auto">
                        <?php if ($promoActive): ?>
                            Yuk, isi keranjang belanja Anda dan nikmati <strong>Promo Jumat</strong> beli 3 gratis 1!
                        <?php else: ?>
                            Yuk, isi keranjang belanja Anda dengan minuman legendaris kami!
                        <?php endif; ?>
                    </p>
                    <a href="menu.php" 
                       class="inline-block bg-orange-400 text-white px-8 py-4 rounded-2xl font-semibold text-lg hover:bg-orange-500 transition-all duration-300 shadow-lg hover:shadow-xl transform hover:-translate-y-1 touch-feedback no-underline">
                        <i class="fas fa-shopping-bag mr-3"></i>
                        Jelajahi Menu
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- MODIFIKASI: Footer dengan gaya seperti index.php -->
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
    <div id="toast">
        <i class="fas fa-check-circle"></i>
        <span id="toastMessage">Keranjang diperbarui!</span>
    </div>

    <!-- Loading Overlay -->
    <div id="loadingOverlay" class="fixed inset-0 bg-black/50 backdrop-blur-sm flex items-center justify-center z-50 opacity-0 pointer-events-none transition-opacity duration-300">
        <div class="bg-white rounded-2xl p-8 shadow-2xl text-center">
            <div class="w-16 h-16 border-4 border-green-600 border-t-transparent rounded-full animate-spin mx-auto mb-4"></div>
            <p class="text-gray-700 font-semibold">Memproses...</p>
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

        // Toast Notification
        function showToast(message, type = 'success') {
            const toast = document.getElementById('toast');
            const toastMessage = document.getElementById('toastMessage');
            const icon = toast ? toast.querySelector('i') : null;

            if (!toast || !toastMessage || !icon) return;

            toastMessage.textContent = message;
            toast.className = 'toast';

            if (type === 'error') {
                toast.classList.add('error');
                icon.className = 'fas fa-exclamation-circle';
            } else if (type === 'warning') {
                toast.classList.add('warning');
                icon.className = 'fas fa-exclamation-triangle';
            } else if (type === 'info') {
                toast.classList.add('warning'); // Reuse warning style for info
                icon.className = 'fas fa-info-circle';
            } else {
                icon.className = 'fas fa-check-circle';
            }

            toast.classList.add('show');

            const duration = window.innerWidth <= 768 ? 2500 : 3000;
            setTimeout(() => {
                toast.classList.remove('show');
            }, duration);
        }

        // Loading Overlay
        function showLoading() {
            const overlay = document.getElementById('loadingOverlay');
            overlay.classList.remove('opacity-0', 'pointer-events-none');
            overlay.classList.add('opacity-100', 'pointer-events-auto');
        }

        function hideLoading() {
            const overlay = document.getElementById('loadingOverlay');
            overlay.classList.remove('opacity-100', 'pointer-events-auto');
            overlay.classList.add('opacity-0', 'pointer-events-none');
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

            // Show success toast from URL parameters
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('success') === 'update') {
                showToast('Keranjang berhasil diperbarui!');
            } else if (urlParams.get('success') === 'remove') {
                showToast('Item berhasil dihapus dari keranjang!');
            }

            // Clear URL parameters
            window.history.replaceState({}, document.title, window.location.pathname);

            // Stagger animation for cart items
            const cartItems = document.querySelectorAll('.stagger-item');
            cartItems.forEach((item, index) => {
                item.style.animationDelay = `${index * 0.1}s`;
            });

            // Enhanced error handling for images
            document.querySelectorAll('img').forEach(img => {
                img.addEventListener('error', function() {
                    this.src = 'https://placehold.co/200x200/2E8B57/FFFFFF?text=Gambar+Tidak+Tersedia';
                    this.alt = 'Gambar tidak tersedia';
                });
            });

            // Prevent double-tap zoom on iOS
            let lastTouchEnd = 0;
            document.addEventListener('touchend', function (event) {
                const now = (new Date()).getTime();
                if (now - lastTouchEnd <= 300) {
                    event.preventDefault();
                }
                lastTouchEnd = now;
            }, false);

            // Keyboard navigation for accessibility
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    // Close mobile menu if open
                    if (navLinks && navLinks.classList.contains('open')) {
                        hamburger.click();
                    }
                }
            });

            console.log('✅ Cart page EsTehLegenda Djasmin loaded successfully!');
            console.log('✅ Teks "Djasmin" telah ditambahkan di logo');
            console.log('✅ Tampilan mobile dioptimalkan lebih kecil');
            console.log('✅ Promo Jumat aktif: ' + <?= $promoActive ? 'true' : 'false' ?>);
        });

        // Add reduced motion support
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            document.body.classList.add('reduced-motion');
        }
    </script>
</body>
</html>