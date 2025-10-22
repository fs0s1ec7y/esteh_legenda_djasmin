<?php
session_start();
include('../config/config.php');

// Hitung jumlah item di keranjang dari session
$cartCount = isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'qty')) : 0;

// Cek status login
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $_SESSION['user_name'] ?? '';

// Ambil data produk dari tabel products dengan opsi_harga dan harga_dua
$productsQuery = mysqli_query($conn, "SELECT id, nama_produk, deskripsi, harga, harga_dua, opsi_harga, gambar, stok, kategori FROM products ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" />
    <title>Menu - Es Teh Legenda Djasmin</title>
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
        
        /* Header & Navigation - LOGO TIDAK BISA DIKLIK */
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
            padding: 160px 15px 60px;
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

        /* Products Section */
        .products-section {
            padding: 0 0 100px;
            background: var(--background-gradient);
        }

        /* Search and Filter */
        .search-filter-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            flex-wrap: wrap;
            gap: 20px;
            animation: fadeInUp 0.8s ease 0.5s both;
        }

        .search-box {
            flex: 1;
            min-width: 250px;
            position: relative;
        }

        .search-box input {
            width: 100%;
            padding: 12px 20px 12px 45px;
            border: 2px solid var(--primary-light);
            border-radius: 50px;
            background: var(--white);
            color: var(--text-color);
            font-size: 16px;
            transition: var(--transition);
        }

        .search-box input::placeholder {
            color: var(--text-light);
        }

        .search-box input:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 10px rgba(255, 159, 28, 0.3);
        }

        .search-icon {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-light);
            font-size: 18px;
        }

        .filter-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            justify-content: center;
        }

        .filter-btn {
            padding: 8px 20px;
            border: 2px solid var(--primary-light);
            border-radius: 25px;
            background: transparent;
            color: var(--text-color);
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            font-size: 14px;
        }

        .filter-btn:hover,
        .filter-btn.active {
            background: var(--accent-color);
            border-color: var(--accent-color);
            color: var(--white);
        }

        /* Product Grid - IMPROVED FOR MOBILE */
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
        }
        
        .product-card {
            background: var(--white);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: var(--transition);
            position: relative;
            opacity: 0;
            transform: translateY(30px);
            animation: fadeInUp 0.6s ease forwards;
            display: flex;
            flex-direction: column;
            height: 100%;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .product-card.animate {
            opacity: 1;
            transform: translateY(0);
        }
        
        .product-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        }
        
        .product-card.hidden {
            display: none;
            opacity: 0;
            animation: none;
        }
        
        .product-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            background: var(--accent-color);
            color: var(--white);
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            z-index: 2;
        }
        
        .product-badge.habis {
            background: #FF6B6B;
        }
        
        .product-badge.hampir-habis {
            background: #FFA500;
            animation: pulse 2s infinite;
        }
        
        .product-image {
            height: 200px;
            background: var(--white);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
            padding: 20px;
        }
        
        .product-image img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            transition: var(--transition);
            filter: drop-shadow(0 5px 15px rgba(0,0,0,0.1));
            width: auto;
            height: auto;
        }
        
        .product-card:hover .product-image img {
            transform: scale(1.05);
        }
        
        .product-info {
            padding: 20px;
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }
        
        .product-category {
            font-size: 12px;
            color: var(--primary-color);
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }
        
        .product-name {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 10px;
            color: var(--text-color);
            line-height: 1.3;
        }
        
        .product-description {
            font-size: 14px;
            color: var(--text-light);
            margin-bottom: 15px;
            line-height: 1.5;
            flex-grow: 1;
        }
        
        .product-price-container {
            margin-bottom: 15px;
        }
        
        .product-price {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--accent-color);
            margin-bottom: 5px;
        }
        
        .product-price-dua {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--secondary-color);
            margin-bottom: 5px;
        }
        
        .price-label {
            font-size: 0.8rem;
            color: var(--text-light);
            font-weight: 500;
            margin-right: 5px;
        }
        
        .product-stock {
            font-size: 13px;
            margin-bottom: 15px;
            color: var(--text-light);
        }
        
        .product-stock.in-stock {
            color: var(--primary-color);
        }
        
        .product-stock.out-of-stock {
            color: #FF6B6B;
        }
        
        .product-stock.low-stock {
            color: #FFA500;
            font-weight: 600;
        }
        
        .product-actions {
            display: flex;
            gap: 10px;
            margin-top: auto;
        }
        
        .btn-add-cart {
            flex: 1;
            background: var(--accent-color);
            color: var(--white);
            border: none;
            padding: 12px;
            border-radius: 50px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 44px;
        }
        
        .btn-add-cart:hover:not(:disabled) {
            background: var(--accent-dark);
            transform: translateY(-2px);
        }
        
        .btn-add-cart:disabled {
            background: var(--text-light);
            cursor: not-allowed;
        }
        
        .btn-detail {
            background: transparent;
            color: var(--text-color);
            border: 2px solid var(--primary-light);
            padding: 10px;
            border-radius: 50px;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            width: 44px;
            height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
        }
        
        .btn-detail:hover {
            background: var(--primary-light);
            color: var(--white);
        }

        /* Size Selection */
        .size-selection {
            margin-bottom: 15px;
            display: none;
        }
        
        .size-selection.active {
            display: block;
        }
        
        .size-options {
            display: flex;
            gap: 10px;
            margin-top: 8px;
        }
        
        .size-option {
            flex: 1;
            padding: 8px 12px;
            border: 2px solid var(--primary-light);
            border-radius: 8px;
            background: transparent;
            color: var(--text-color);
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            text-align: center;
            font-size: 14px;
        }
        
        .size-option:hover {
            border-color: var(--accent-color);
            background: rgba(255, 159, 28, 0.1);
        }
        
        .size-option.selected {
            background: var(--accent-color);
            color: var(--white);
            border-color: var(--accent-color);
        }

        /* Floating Cart Button for Mobile */
        .floating-cart-btn {
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 60px;
            height: 60px;
            background: var(--accent-color);
            color: var(--white);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 15px rgba(255, 159, 28, 0.4);
            z-index: 999;
            transition: var(--transition);
            text-decoration: none;
        }
        
        .floating-cart-btn:hover {
            transform: scale(1.1);
            background: var(--accent-dark);
        }
        
        .floating-cart-count {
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

        /* Toast Notification */
        .toast {
            position: fixed;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%) translateY(100px);
            background: var(--primary-color);
            color: var(--white);
            padding: 15px 25px;
            border-radius: 10px;
            box-shadow: var(--shadow);
            z-index: 3000;
            display: flex;
            align-items: center;
            gap: 10px;
            opacity: 0;
            transition: var(--transition);
            max-width: 90%;
            text-align: center;
        }
        
        .toast.show {
            transform: translateX(-50%) translateY(0);
            opacity: 1;
        }
        
        .toast.error {
            background: #FF6B6B;
            animation: shake 0.5s ease;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(-50%) translateY(0); }
            25% { transform: translateX(-55%) translateY(0); }
            75% { transform: translateX(-45%) translateY(0); }
        }
        
        .toast.warning {
            background: var(--accent-color);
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

        /* Pulse Animation for New Items */
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        .pulse {
            animation: pulse 2s infinite;
        }

        /* Enhanced Mobile Menu Styles */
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
            
            .search-filter-container {
                flex-direction: column;
                align-items: stretch;
            }
            
            .search-box {
                min-width: auto;
                order: 2;
            }
            
            .filter-buttons {
                justify-content: center;
                order: 1;
                margin-bottom: 15px;
                width: 100%;
                overflow-x: auto;
                padding-bottom: 10px;
            }
            
            .filter-btn {
                padding: 10px 15px;
                font-size: 0.9rem;
                flex-shrink: 0;
            }
            
            /* Improved Mobile Product Grid */
            .product-grid {
                grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
                gap: 15px;
            }
            
            .product-card {
                margin: 0 auto;
                max-width: 100%;
                width: 100%;
                border-radius: 16px;
            }
            
            .product-image {
                height: 140px;
                padding: 15px;
            }
            
            .product-image img {
                max-width: 90%;
                max-height: 90%;
                object-fit: contain;
            }
            
            .product-info {
                padding: 15px;
            }
            
            .product-name {
                font-size: 1.1rem;
            }
            
            .product-description {
                font-size: 0.85rem;
                display: -webkit-box;
                -webkit-line-clamp: 2;
                -webkit-box-orient: vertical;
                overflow: hidden;
            }
            
            .product-price {
                font-size: 1.2rem;
            }
            
            .product-price-dua {
                font-size: 1rem;
            }
            
            .product-actions {
                flex-direction: column;
                gap: 8px;
            }
            
            .btn-detail {
                order: -1;
                margin-bottom: 5px;
                width: 100%;
            }
            
            .btn-add-cart {
                padding: 12px;
                width: 100%;
            }
            
            .size-options {
                flex-direction: column;
                gap: 8px;
            }
            
            .size-option {
                padding: 10px;
            }

            /* Footer Mobile */
                        .footer-content {
                grid-template-columns: 1fr;
                gap: 30px;
                text-align: center;
            }
            
            .social-links {
                justify-content: center;
            }
            
            .footer-section h3 {
                text-align: center;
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
            
            .products-section {
                padding: 0 0 80px;
            }
            
            .product-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
            }
            
            .product-image {
                height: 120px;
            }
            
            .product-info {
                padding: 12px;
            }
            
            .product-name {
                font-size: 1rem;
                margin-bottom: 8px;
            }
            
            .product-description {
                font-size: 0.8rem;
                margin-bottom: 10px;
            }
            
            .product-price {
                font-size: 1.1rem;
            }
            
            .product-price-dua {
                font-size: 0.9rem;
            }
            
            .product-stock {
                font-size: 0.75rem;
                margin-bottom: 10px;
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
            
            .toast {
                bottom: 80px;
                max-width: 85%;
                padding: 12px 20px;
                font-size: 14px;
            }
            
            .footer-content {
                grid-template-columns: 1fr;
                gap: 30px;
                text-align: center;
            }
            
            .social-links {
                justify-content: center;
            }
            
            .footer-section h3 {
                text-align: center;
            }

            .search-filter-container {
                gap: 15px;
            }

            .filter-buttons {
                justify-content: flex-start;
            }

            .filter-btn {
                padding: 8px 12px;
                font-size: 0.85rem;
            }

            .btn-add-cart,
            .btn-detail,
            .quantity-btn,
            .remove-item {
                min-height: 44px;
                min-width: 44px;
            }

            .search-box input {
                padding: 15px 20px 15px 50px;
                font-size: 16px;
            }

            .search-icon {
                left: 20px;
                font-size: 20px;
            }

            html {
                scroll-behavior: smooth;
            }

            body {
                -webkit-overflow-scrolling: touch;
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

        @media (max-width: 360px) {
            .product-grid {
                grid-template-columns: 1fr;
            }
            
            .product-card {
                max-width: 280px;
            }
        }

        @media (max-width: 768px) {
            .navbar {
                padding: 15px 0;
            }
            
            header.scrolled .navbar {
                padding: 10px 0;
            }
            
            .hero {
                background-attachment: scroll;
            }

            .product-grid {
                padding: 0 5px;
            }

            .product-card {
                margin: 0 auto;
                max-width: 100%;
            }
        }

        /* Image Optimization */
        .product-image img {
            transition: opacity 0.3s ease;
        }
        
        .product-image img.loading {
            opacity: 0;
        }
        
        .product-image img.loaded {
            opacity: 1;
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
                <!-- MODIFIKASI: Logo yang tidak bisa diklik dengan teks Djasmin -->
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
                    <li role="none"><a href="menu.php" role="menuitem" tabindex="0" class="active">Menu</a></li>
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

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <h1>Menu Legendaris Kami</h1>
            <p>Temukan berbagai varian es teh istimewa dengan cita rasa yang tak terlupakan</p>
        </div>
    </section>

    <!-- Products Section -->
    <main class="products-section">
        <div class="container">
            
            <!-- Search and Filter -->
            <div class="search-filter-container animate-on-scroll">
                <div class="search-box">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" id="searchInput" placeholder="Cari produk favorit Anda..." aria-label="Pencarian produk">
                </div>
                <div class="filter-buttons">
                    <button class="filter-btn active" data-filter="all">Semua</button>
                    <button class="filter-btn" data-filter="tea-series">Tea Series</button>
                    <button class="filter-btn" data-filter="fruit-tea-series">Fruit Tea Series</button>
                    <button class="filter-btn" data-filter="milktea-series">Milktea Series</button>
                    <button class="filter-btn" data-filter="passion-fruit-series">Passion Fruit Series</button>
                    <button class="filter-btn" data-filter="es-teler">Es Teler</button>
                </div>
            </div>

            <!-- Products Grid -->
            <div class="product-grid" id="productGrid">
                <?php 
                if (mysqli_num_rows($productsQuery) > 0) {
                    mysqli_data_seek($productsQuery, 0);
                    while ($product = mysqli_fetch_assoc($productsQuery)): 
                        $isOutOfStock = (int)$product['stok'] <= 0;
                        $isLowStock = !$isOutOfStock && (int)$product['stok'] <= 3;
                        $categoryClass = strtolower(str_replace(' ', '-', $product['kategori'] ?? 'umum'));
                        $hasTwoPrices = ($product['opsi_harga'] == 'dua_harga' && $product['harga_dua'] > 0);
                        
                        // Path gambar produk dari folder assets/img
                        $imageFileName = $product['gambar'];
                        $imagePath = '../assets/img/' . $imageFileName;
                        $defaultImage = 'https://placehold.co/200x200/2E8B57/FFFFFF?text=' . urlencode($product['nama_produk']);
                ?>
                    <div class="product-card animate-on-scroll stagger-item <?= $categoryClass ?>" data-category="<?= $categoryClass ?>" data-name="<?= strtolower($product['nama_produk']) ?>">
                        <?php if ($isOutOfStock): ?>
                            <div class="product-badge habis">Habis</div>
                        <?php elseif ($isLowStock): ?>
                            <div class="product-badge hampir-habis">Hampir Habis</div>
                        <?php endif; ?>

                        <div class="product-image">
                            <img src="<?= $imagePath ?>" 
                                 alt="<?= htmlspecialchars($product['nama_produk']) ?>" 
                                 loading="lazy"
                                 onerror="this.src='<?= $defaultImage ?>'; this.alt='Gambar tidak tersedia'">
                        </div>

                        <div class="product-info">
                            <div class="product-category"><?= htmlspecialchars($product['kategori'] ?? 'Umum') ?></div>
                            <h3 class="product-name"><?= htmlspecialchars($product['nama_produk']) ?></h3>
                            <p class="product-description"><?= htmlspecialchars($product['deskripsi']) ?></p>
                            
                            <div class="product-price-container">
                                <?php if ($hasTwoPrices): ?>
                                    <!-- Tampilkan kedua harga untuk produk dengan dua harga -->
                                    <div class="product-price">
                                        <span class="price-label">Regular:</span> Rp <?= number_format($product['harga'], 0, ',', '.') ?>
                                    </div>
                                    <div class="product-price-dua">
                                        <span class="price-label">Large:</span> Rp <?= number_format($product['harga_dua'], 0, ',', '.') ?>
                                    </div>
                                <?php else: ?>
                                    <!-- Tampilkan satu harga saja -->
                                    <div class="product-price">
                                        Rp <?= number_format($product['harga'], 0, ',', '.') ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="product-stock <?= $isOutOfStock ? 'out-of-stock' : ($isLowStock ? 'low-stock' : 'in-stock') ?>">
                                Stok: <?= $isOutOfStock ? 'Habis' : $product['stok'] ?>
                            </div>
                            
                            <?php if ($hasTwoPrices && !$isOutOfStock): ?>
                                <!-- Pilihan ukuran untuk produk dengan dua harga -->
                                <div class="size-selection active" id="sizeSelection-<?= $product['id'] ?>">
                                    <div class="size-options">
                                        <button type="button" class="size-option selected touch-feedback" data-size="regular" data-price="<?= $product['harga'] ?>">
                                            Regular
                                        </button>
                                        <button type="button" class="size-option touch-feedback" data-size="large" data-price="<?= $product['harga_dua'] ?>">
                                            Large
                                        </button>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <div class="product-actions">
                                <button class="btn-add-cart touch-feedback" 
                                        data-product-id="<?= $product['id'] ?>"
                                        data-product-name="<?= htmlspecialchars($product['nama_produk']) ?>"
                                        data-product-price="<?= $hasTwoPrices ? $product['harga'] : $product['harga'] ?>"
                                        data-product-image="<?= htmlspecialchars($product['gambar']) ?>"
                                        data-has-two-prices="<?= $hasTwoPrices ? 'true' : 'false' ?>"
                                        data-selected-size="<?= $hasTwoPrices ? 'regular' : '' ?>"
                                        <?= $isOutOfStock ? 'disabled' : '' ?>
                                        aria-label="Tambah <?= htmlspecialchars($product['nama_produk']) ?> ke keranjang">
                                    <i class="fas fa-cart-plus"></i>
                                    <?= $isOutOfStock ? 'Stok Habis' : ($isLowStock ? 'Cepat Pesan!' : 'Tambah') ?>
                                </button>
                                <button class="btn-detail touch-feedback" onclick="showProductDetail(<?= $product['id'] ?>)" aria-label="Lihat detail <?= htmlspecialchars($product['nama_produk']) ?>">
                                    <i class="fas fa-info-circle"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endwhile; 
                } else { ?>
                    <div class="no-products animate-on-scroll" style="grid-column: 1 / -1; text-align: center; padding: 60px 20px;">
                        <div class="w-32 h-32 bg-orange-400/20 rounded-full flex items-center justify-center mx-auto mb-8 animate-bounce">
                            <i class="fas fa-box-open text-orange-400 text-5xl"></i>
                        </div>
                        <h3 class="text-3xl md:text-4xl font-bold text-white font-playfair mb-4">
                            Belum ada produk
                        </h3>
                        <p class="text-white/80 text-lg mb-8 max-w-md mx-auto">
                            Coba lagi nanti atau hubungi kami untuk informasi lebih lanjut.
                        </p>
                    </div>
                <?php } ?>
            </div>
        </div>
    </main>

    <!-- Floating Cart Button for Mobile -->
    <a href="cart.php" class="floating-cart-btn" id="floatingCartBtn" aria-label="Keranjang Belanja" style="display: none;">
        <i class="fas fa-shopping-cart"></i>
        <?php if ($cartCount > 0): ?>
            <span class="floating-cart-count" id="floatingCartCount"><?= $cartCount ?></span>
        <?php endif; ?>
    </a>

    <!-- Toast Notification -->
    <div class="toast" id="toast">
        <i class="fas fa-check-circle"></i>
        <span id="toastMessage">Produk ditambahkan ke keranjang!</span>
    </div>

    <!-- Back to Top Button -->
    <button id="backToTop" class="back-to-top" aria-label="Kembali ke atas" style="display: none; position: fixed; bottom: 30px; right: 30px; width: 50px; height: 50px; background: var(--accent-color); color: var(--white); border: none; border-radius: 50%; cursor: pointer; transition: var(--transition); z-index: 999; box-shadow: 0 4px 15px rgba(255, 159, 28, 0.4);">
        <i class="fas fa-chevron-up"></i>
    </button>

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

            // Back to top button
            const backToTop = document.getElementById('backToTop');
            if (backToTop) {
                if (window.scrollY > 300) {
                    backToTop.style.display = 'block';
                    setTimeout(() => {
                        backToTop.style.opacity = '1';
                        backToTop.style.transform = 'translateY(0)';
                    }, 10);
                } else {
                    backToTop.style.opacity = '0';
                    backToTop.style.transform = 'translateY(10px)';
                    setTimeout(() => {
                        backToTop.style.display = 'none';
                    }, 300);
                }
            }

            // Floating cart button for mobile
            const floatingCartBtn = document.getElementById('floatingCartBtn');
            if (floatingCartBtn && window.innerWidth <= 768) {
                if (window.scrollY > 200) {
                    floatingCartBtn.style.display = 'flex';
                    setTimeout(() => {
                        floatingCartBtn.style.opacity = '1';
                        floatingCartBtn.style.transform = 'translateY(0)';
                    }, 10);
                } else {
                    floatingCartBtn.style.opacity = '0';
                    floatingCartBtn.style.transform = 'translateY(10px)';
                    setTimeout(() => {
                        floatingCartBtn.style.display = 'none';
                    }, 300);
                }
            }
        });

        // Back to top functionality
        document.getElementById('backToTop')?.addEventListener('click', () => {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });

        // Size Selection Functionality
        function initSizeSelection() {
            document.querySelectorAll('.size-option').forEach(option => {
                option.addEventListener('click', function() {
                    const sizeSelection = this.closest('.size-selection');
                    const productCard = this.closest('.product-card');
                    const addButton = productCard.querySelector('.btn-add-cart');
                    
                    // Remove selected class from all options in this group
                    sizeSelection.querySelectorAll('.size-option').forEach(opt => {
                        opt.classList.remove('selected');
                    });
                    
                    // Add selected class to clicked option
                    this.classList.add('selected');
                    
                    // Update add button data
                    const selectedSize = this.getAttribute('data-size');
                    const selectedPrice = this.getAttribute('data-price');
                    
                    addButton.setAttribute('data-selected-size', selectedSize);
                    addButton.setAttribute('data-product-price', selectedPrice);
                    
                    // Update button text to show selected size
                    const productName = addButton.getAttribute('data-product-name');
                    addButton.setAttribute('aria-label', `Tambah ${productName} ukuran ${selectedSize} ke keranjang`);
                });
            });
        }

        // Update Cart Count via AJAX
        function updateCartCount() {
            fetch('get_cart_count.php')
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    const cartCountEl = document.getElementById('cartCount');
                    const floatingCartCount = document.getElementById('floatingCartCount');
                    const cartIcon = document.getElementById('cartIcon');
                    const floatingCartBtn = document.getElementById('floatingCartBtn');
                    const currentCount = data.count || 0;
                    
                    if (cartIcon) {
                        cartIcon.setAttribute('aria-label', `Keranjang Belanja (${currentCount} item)`);
                    }
                    
                    // Update header cart count
                    if (currentCount > 0) {
                        if (!cartCountEl) {
                            const span = document.createElement('span');
                            span.className = 'cart-count';
                            span.id = 'cartCount';
                            if (cartIcon) cartIcon.appendChild(span);
                        }
                        if (document.getElementById('cartCount')) {
                            document.getElementById('cartCount').textContent = currentCount;
                        }
                    } else if (cartCountEl) {
                        cartCountEl.remove();
                    }
                    
                    // Update floating cart count
                    if (currentCount > 0) {
                        if (!floatingCartCount) {
                            const span = document.createElement('span');
                            span.className = 'floating-cart-count';
                            span.id = 'floatingCartCount';
                            if (floatingCartBtn) floatingCartBtn.appendChild(span);
                        }
                        if (document.getElementById('floatingCartCount')) {
                            document.getElementById('floatingCartCount').textContent = currentCount;
                        }
                    } else if (floatingCartCount) {
                        floatingCartCount.remove();
                    }
                })
                .catch(error => {
                    console.error('Error updating cart count:', error);
                });
        }

        // Add to Cart via AJAX dengan dukungan dua harga - FIXED FOR MOBILE
        document.addEventListener('DOMContentLoaded', function() {
            initSizeSelection();
            
            // Show floating cart button on mobile
            if (window.innerWidth <= 768) {
                const floatingCartBtn = document.getElementById('floatingCartBtn');
                if (floatingCartBtn) {
                    floatingCartBtn.style.display = 'flex';
                    setTimeout(() => {
                        floatingCartBtn.style.opacity = '1';
                        floatingCartBtn.style.transform = 'translateY(0)';
                    }, 1000);
                }
            }
            
            document.querySelectorAll('.btn-add-cart').forEach(button => {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    if (this.disabled) return;

                    const productId = this.dataset.productId;
                    const productName = this.dataset.productName;
                    const productPrice = this.dataset.productPrice;
                    const productImage = this.dataset.productImage;
                    const hasTwoPrices = this.dataset.hasTwoPrices === 'true';
                    const selectedSize = this.dataset.selectedSize || '';

                    // Show loading
                    this.innerHTML = '<div class="loading"></div> Memuat...';
                    this.disabled = true;

                    const formData = new FormData();
                    formData.append('product_id', productId);
                    formData.append('product_name', productName);
                    formData.append('product_price', productPrice);
                    formData.append('product_image', productImage);
                    formData.append('qty', 1);
                    
                    // Tambahkan data ukuran jika ada
                    if (hasTwoPrices && selectedSize) {
                        formData.append('product_size', selectedSize);
                        formData.append('product_variant', `${productName} - ${selectedSize}`);
                    } else {
                        formData.append('product_variant', productName);
                    }

                    fetch('add_to_cart.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            const sizeText = selectedSize ? ` (${selectedSize})` : '';
                            showToast(`${productName}${sizeText} berhasil ditambahkan ke keranjang!`);
                            updateCartCount();
                            
                            // Success animation
                            this.innerHTML = '<i class="fas fa-check"></i> Ditambahkan!';
                            this.style.background = 'var(--primary-color)';
                            
                            // Add pulse animation to product card
                            const productCard = this.closest('.product-card');
                            productCard.classList.add('pulse');
                            
                            setTimeout(() => {
                                this.innerHTML = '<i class="fas fa-cart-plus"></i> ' + (this.dataset.isLowStock === 'true' ? 'Cepat Pesan!' : 'Tambah');
                                this.style.background = 'var(--accent-color)';
                                this.disabled = false;
                                productCard.classList.remove('pulse');
                            }, 2000);
                            
                            // Haptic feedback for mobile if supported
                            if (navigator.vibrate) {
                                navigator.vibrate(50);
                            }
                        } else {
                            showToast(data.message || 'Gagal menambahkan produk', 'error');
                            this.innerHTML = '<i class="fas fa-cart-plus"></i> ' + (this.dataset.isLowStock === 'true' ? 'Cepat Pesan!' : 'Tambah');
                            this.disabled = false;
                        }
                    })
                    .catch(error => {
                        console.error('Error adding to cart:', error);
                        showToast('Terjadi kesalahan. Coba lagi nanti.', 'error');
                        this.innerHTML = '<i class="fas fa-cart-plus"></i> ' + (this.dataset.isLowStock === 'true' ? 'Cepat Pesan!' : 'Tambah');
                        this.disabled = false;
                    });
                });
            });

            // Initial load
            updateCartCount();
            filterProducts();
            initScrollAnimations();

            // Trigger staggered animation untuk product cards
            const productCards = document.querySelectorAll('.stagger-item');
            productCards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.1}s`;
                setTimeout(() => {
                    card.classList.add('animate');
                }, 100);
            });

            // Enhanced image loading
            enhanceImageLoading();
        });

        // Search and Filter
        const searchInput = document.getElementById('searchInput');
        const filterButtons = document.querySelectorAll('.filter-btn');
        const productCards = document.querySelectorAll('.product-card');

        if (searchInput) {
            searchInput.addEventListener('input', filterProducts);
        }

        filterButtons.forEach(button => {
            button.addEventListener('click', function() {
                filterButtons.forEach(btn => btn.classList.remove('active'));
                this.classList.add('active');
                filterProducts();
            });
        });

        function filterProducts() {
            const searchTerm = searchInput ? searchInput.value.toLowerCase().trim() : '';
            const activeFilter = document.querySelector('.filter-btn.active') ? document.querySelector('.filter-btn.active').getAttribute('data-filter') : 'all';

            let visibleCount = 0;

            productCards.forEach(card => {
                const productName = card.getAttribute('data-name') || '';
                const productCategory = card.getAttribute('data-category') || '';

                const matchesSearch = productName.includes(searchTerm);
                const matchesFilter = activeFilter === 'all' || productCategory === activeFilter;

                if (matchesSearch && matchesFilter) {
                    card.classList.remove('hidden');
                    visibleCount++;
                    
                    // Re-trigger animation
                    if (window.innerWidth <= 768) {
                        setTimeout(() => {
                            card.classList.add('animate');
                        }, 100);
                    }
                } else {
                    card.classList.add('hidden');
                    card.classList.remove('animate');
                }
            });

            // Show no results message if needed
            const noResults = document.getElementById('noResults');
            if (visibleCount === 0 && productCards.length > 0) {
                if (!noResults) {
                    const noResultsEl = document.createElement('div');
                    noResultsEl.id = 'noResults';
                    noResultsEl.className = 'no-results animate-on-scroll';
                    noResultsEl.style.gridColumn = '1 / -1';
                    noResultsEl.style.textAlign = 'center';
                    noResultsEl.style.padding = '60px 20px';
                    noResultsEl.innerHTML = `
                        <div class="w-32 h-32 bg-orange-400/20 rounded-full flex items-center justify-center mx-auto mb-8 animate-bounce">
                            <i class="fas fa-search text-orange-400 text-5xl"></i>
                        </div>
                        <h3 class="text-3xl md:text-4xl font-bold text-white font-playfair mb-4">
                            Produk tidak ditemukan
                        </h3>
                        <p class="text-white/80 text-lg mb-8 max-w-md mx-auto">
                            Coba kata kunci lain atau filter yang berbeda.
                        </p>
                    `;
                    document.getElementById('productGrid').appendChild(noResultsEl);
                    initScrollAnimations(); // Re-initialize animations for new element
                }
            } else if (noResults) {
                noResults.remove();
            }
        }

        // Scroll Animations
        function initScrollAnimations() {
            const animatedElements = document.querySelectorAll('.animate-on-scroll');
            
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('animated');
                        
                        // Staggered animation for product cards
                        if (entry.target.classList.contains('product-card')) {
                            const delay = Array.from(animatedElements).indexOf(entry.target) * 100;
                            setTimeout(() => {
                                entry.target.classList.add('animated');
                            }, delay);
                        }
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

        // Product Detail Modal/Redirect
        function showProductDetail(productId) {
            // Di mobile, langsung redirect untuk pengalaman yang lebih baik
            if (window.innerWidth <= 768) {
                window.location.href = `product-detail.php?id=${productId}`;
            } else {
                // Untuk desktop, bisa buka modal atau redirect
                window.location.href = `product-detail.php?id=${productId}`;
            }
        }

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
            } else {
                icon.className = 'fas fa-check-circle';
            }

            toast.classList.add('show');

            const duration = window.innerWidth <= 768 ? 2500 : 3000;
            setTimeout(() => {
                toast.classList.remove('show');
            }, duration);
        }

        // Enhanced image loading with error handling
        function enhanceImageLoading() {
            const images = document.querySelectorAll('img[loading="lazy"]');
            
            images.forEach(img => {
                // Add loading state
                img.classList.add('loading');
                
                img.addEventListener('load', function() {
                    this.classList.remove('loading');
                    this.classList.add('loaded');
                });
                
                img.addEventListener('error', function() {
                    this.classList.remove('loading');
                    this.classList.add('loaded');
                    // Keep the placeholder image
                });
            });
        }

        // Keyboard navigation for accessibility
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                if (navLinks && navLinks.classList.contains('open')) {
                    hamburger.click();
                }
            }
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

        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Enhanced lazy loading with Intersection Observer
        if ('IntersectionObserver' in window) {
            const imageObserver = new IntersectionObserver((entries, observer) => {
                                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        if (img.dataset.src) {
                            img.src = img.dataset.src;
                        }
                        img.classList.remove('lazy');
                        observer.unobserve(img);
                    }
                });
            });

            document.querySelectorAll('img[loading="lazy"]').forEach(img => {
                imageObserver.observe(img);
            });
        }

        // Performance optimization for mobile
        if (window.innerWidth <= 768) {
            // Preload critical resources
            const link = document.createElement('link');
            link.rel = 'preload';
            link.href = '../assets/img/hero-bg.jpg';
            link.as = 'image';
            document.head.appendChild(link);

            // Reduce animation complexity on low-end devices
            if (navigator.hardwareConcurrency && navigator.hardwareConcurrency <= 4) {
                document.body.classList.add('reduced-motion');
            }
        }

        // Add reduced motion support for users who prefer it
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            document.body.classList.add('reduced-motion');
        }

        // Handle page visibility changes for performance
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                // Page is hidden, pause non-essential animations
            } else {
                // Page is visible, resume animations
            }
        });

        // Prevent logo click
        document.querySelector('.logo')?.addEventListener('click', (e) => {
            e.preventDefault();
        });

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

        // Add hover effect for social links
        document.querySelectorAll('.social-link').forEach(link => {
            link.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-3px) scale(1.1)';
            });
            
            link.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
            });
        });

        // Enhanced product card interactions
        document.querySelectorAll('.product-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-10px) scale(1.02)';
            });
            
            card.addEventListener('mouseleave', function() {
                if (!this.classList.contains('active')) {
                    this.style.transform = 'translateY(0) scale(1)';
                }
            });
        });

        // Performance monitoring
        window.addEventListener('load', () => {
            // Measure page load time
            const loadTime = performance.timing.loadEventEnd - performance.timing.navigationStart;
            console.log(`Page load time: ${loadTime}ms`);
        });

        // Final initialization
        document.addEventListener('DOMContentLoaded', () => {
            console.log('Es Teh Legenda Djasmin Menu dengan gambar dari assets/img berhasil dimuat! 🍵');
            
            // Add loaded class to body untuk post-load styles
            document.body.classList.add('loaded');
        });

        // Error handling untuk images
        document.querySelectorAll('img').forEach(img => {
            img.addEventListener('error', function() {
                this.src = 'https://placehold.co/600x400/2E8B57/FFFFFF?text=Gambar+Tidak+Tersedia';
                this.alt = 'Gambar tidak tersedia';
            });
        });

        console.log('🎉 Es Teh Legenda Djasmin Menu dengan gambar dari assets/img berhasil diinisialisasi!');
        console.log('✅ Logo dengan teks "Djasmin" telah ditambahkan');
        console.log('✅ Navbar disamakan dengan index.php');
        console.log('✅ Animasi blink effect untuk teks Djasmin');
        console.log('✅ Warna orange untuk Es Teh Legenda dan hijau hidup-mati untuk Djasmin');
    </script>
</body>
</html>