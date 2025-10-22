<?php
session_start();
// Set token akses yang valid
$_SESSION['valid_access'] = true;
$_SESSION['access_token'] = md5(uniqid(rand(), true));
include('config/config.php');

// Redirect protection - cek jika halaman diakses langsung
$allowed_direct_access = ['index.php', 'login.php', 'register.php', 'menu.php', 'contact.php', 'cart.php', 'lacak_pesanan.php'];
$current_page = basename($_SERVER['PHP_SELF']);

if (!in_array($current_page, $allowed_direct_access) && !isset($_SESSION['from_index'])) {
    // Jika mencoba akses langsung ke halaman yang tidak diizinkan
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
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='warning-icon'>⚠️</div>
                <h1>Jangan Iseng Ya!</h1>
                <p>Halaman ini tidak dapat diakses langsung. Silakan gunakan menu navigasi yang tersedia di website kami untuk mengakses konten yang diinginkan.</p>
                <a href='index.php' class='btn'>Kembali ke Beranda</a>
            </div>
        </body>
        </html>
    ");
}

// Set session untuk mengizinkan akses dari link internal
$_SESSION['from_index'] = true;

$cartCount = isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'qty')) : 0;
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $_SESSION['user_name'] ?? '';

// Logika untuk splash screen: Hanya tampilkan jika belum pernah ditampilkan di sesi ini
$showSplash = !isset($_SESSION['splash_shown']);
if ($showSplash) {
    $_SESSION['splash_shown'] = true;
}

$productsQuery = mysqli_query($conn, "SELECT id, nama_produk, deskripsi, harga, gambar, stok FROM products ORDER BY created_at DESC");

// Query untuk testimoni
$testimonialsQuery = mysqli_query($conn, "SELECT * FROM testimonials WHERE status = 'approved' ORDER BY created_at DESC LIMIT 6");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" />
<title>EsTehLegenda Djasmin - Premium Bubble Tea & Es Teh Berkualitas</title>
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

/* Hamburger Menu Styles - DITAMBAHKAN */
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
    padding: 160px 0 80px;
    background: var(--background-gradient), url('assets/img/hero-bg.jpg');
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
/* Products Section */
.products {
    padding: 80px 0 100px;
    background: var(--background-gradient), url('assets/img/hero-bg.jpg');
    background-size: cover;
    background-position: center;
    position: relative;
}
.section-title {
    text-align: center;
    margin-bottom: 60px;
    position: relative;
    z-index: 1;
    max-width: 700px;
    margin-left: auto;
    margin-right: auto;
    padding: 0 15px;
}
.section-title h2 {
    font-size: 2.8rem;
    color: var(--white);
    margin-bottom: 12px;
    text-shadow: 1px 1px 3px rgba(0,0,0,0.4);
    font-weight: 700;
}
.section-title p {
    color: rgba(255, 255, 255, 0.9);
    max-width: 600px;
    margin: 0 auto;
    font-size: 1.1rem;
    line-height: 1.4;
    text-shadow: 1px 1px 2px rgba(0,0,0,0.25);
}
.section-title:after {
    content: '';
    position: absolute;
    bottom: -20px;
    left: 50%;
    transform: translateX(-50%);
    width: 80px;
    height: 4px;
    background: linear-gradient(90deg, var(--accent-color), var(--secondary-color));
    border-radius: 2px;
}
.product-marquee-wrapper {
    overflow: hidden;
    width: 100%;
    position: relative;
    padding: 20px 0;
    cursor: grab;
    z-index: 1;
}
.product-marquee-wrapper:active {
    cursor: grabbing;
}
.product-marquee {
    display: flex;
    gap: 30px;
    animation: marqueeScrollRight 30s linear infinite;
    will-change: transform;
}
.product-card {
    min-width: 280px;
    flex-shrink: 0;
    background: var(--white);
    border-radius: 15px;
    overflow: hidden;
    box-shadow: var(--shadow);
    border-top: 4px solid var(--primary-color);
    display: flex;
    flex-direction: column;
    transition: var(--transition);
    position: relative;
    cursor: pointer;
    will-change: transform;
    z-index: 0;
    opacity: 1;
    transform: translateY(0);
}
.product-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
    border-top: 4px solid var(--accent-color);
}
.product-card.active {
    transform: scale(1.1);
    z-index: 10;
    box-shadow: 0 20px 40px rgba(0,0,0,0.25);
}
.product-badge {
    position: absolute;
    top: 15px;
    left: 15px;
    background: linear-gradient(135deg, var(--accent-color), var(--accent-dark));
    color: var(--white);
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    z-index: 2;
    box-shadow: 0 4px 10px rgba(255, 159, 28, 0.4);
}
.product-image {
    height: 220px;
    background: #f8f9fa;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    overflow: hidden;
}
.product-image img {
    max-width: 80%;
    max-height: 80%;
    object-fit: contain;
    transition: var(--transition);
}
.product-card:hover .product-image img {
    transform: scale(1.1);
}
.product-info {
    padding: 25px;
    flex-grow: 1;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}
.product-title {
    font-size: 1.25rem;
    margin-bottom: 10px;
    color: var(--text-color);
}
.product-description {
    color: var(--text-light);
    font-size: 0.9rem;
    margin-bottom: 15px;
    flex-grow: 1;
}
.product-price {
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--primary-color);
    margin-bottom: 20px;
}
@keyframes marqueeScrollRight {
    0% {
        transform: translateX(-50%);
    }
    100% {
        transform: translateX(0);
    }
}
/* Stats Section */
.stats {
    padding: 80px 0;
    background: var(--background-gradient), url('assets/img/hero-bg.jpg');
    background-size: cover;
    background-position: center;
    position: relative;
}
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 30px;
    text-align: center;
}
.stat-item {
    color: var(--white);
    padding: 30px 20px;
    border-radius: 15px;
    background: rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(10px);
    transition: var(--transition);
    opacity: 1;
    transform: translateY(0);
}
.stat-item:hover {
    transform: translateY(-10px);
    background: rgba(255, 255, 255, 0.15);
}
.stat-number {
    font-size: 3rem;
    font-weight: 700;
    margin-bottom: 10px;
    background: linear-gradient(135deg, var(--accent-color), var(--white));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    text-shadow: 1px 1px 3px rgba(0,0,0,0.3);
}
.stat-label {
    font-size: 1.1rem;
    opacity: 0.95;
    text-shadow: 1px 1px 2px rgba(0,0,0,0.25);
}
/* Step-by-step Cara Memesan */
.order-steps {
    padding: 80px 0;
    background: var(--background-gradient), url('assets/img/hero-bg.jpg');
    background-size: cover;
    background-position: center;
    position: relative;
    overflow: hidden;
}
.steps-container {
    position: relative;
    z-index: 1;
}
.steps-wrapper {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 30px;
    max-width: 1000px;
    margin: 0 auto;
}
.step {
    flex: 1 1 220px;
    background: var(--white);
    border-radius: 15px;
    padding: 30px;
    box-shadow: var(--shadow);
    text-align: center;
    transition: var(--transition);
    position: relative;
    overflow: hidden;
    opacity: 1;
    transform: translateY(0);
    border: 2px solid transparent;
    background-clip: padding-box;
}
/* MODIFIKASI: Hilangkan garis warna-warni di atas step */
.step::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 5px;
    background: linear-gradient(90deg, var(--primary-color), var(--accent-color), var(--secondary-color));
    transform: scaleX(0);
    transform-origin: left;
    transition: transform 0.5s ease;
}
.step:hover {
    transform: translateY(-10px);
    box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
    border: 2px solid transparent;
    background: linear-gradient(135deg, var(--white), var(--white)) padding-box,
                linear-gradient(90deg, var(--primary-color), var(--accent-color)) border-box;
}
.step:hover::before {
    transform: scaleX(1);
}
.step-icon {
    font-size: 50px;
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    margin-bottom: 20px;
    transition: var(--transition);
}
.step:hover .step-icon {
    transform: scale(1.1);
    background: linear-gradient(135deg, var(--accent-color), var(--accent-dark));
    -webkit-background-clip: text;
}
.step-number {
    position: absolute;
    top: 15px;
    right: 15px;
    width: 30px;
    height: 30px;
    background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
    color: var(--white);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 14px;
}
.step h3 {
    margin-bottom: 15px;
    color: var(--primary-color);
    font-size: 1.3rem;
}
.step p {
    color: var(--text-light);
    font-size: 0.95rem;
    line-height: 1.6;
}
/* Testimonials Section */
.testimonials {
    padding: 100px 0;
    background: var(--background-gradient), url('assets/img/hero-bg.jpg');
    background-size: cover;
    background-position: center;
    position: relative;
}
.testimonials-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: 30px;
    margin-top: 50px;
}
.testimonial-card {
    background: var(--white);
    border-radius: 15px;
    padding: 30px;
    box-shadow: var(--shadow);
    transition: var(--transition);
    position: relative;
    opacity: 1;
    transform: translateY(0);
}
.testimonial-card:hover {
    transform: translateY(-10px);
    box-shadow: var(--shadow-lg);
}
.testimonial-content {
    margin-bottom: 20px;
}
.testimonial-content p {
    font-style: italic;
    color: var(--text-color);
    line-height: 1.7;
    position: relative;
    padding-left: 20px;
}
.testimonial-content p:before {
    content: '"';
    font-size: 3rem;
    color: var(--primary-light);
    position: absolute;
    left: -10px;
    top: -15px;
    opacity: 0.3;
}
.testimonial-author {
    display: flex;
    align-items: center;
    gap: 15px;
}
.author-avatar {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--white);
    font-weight: 600;
    font-size: 1.2rem;
}
.author-info h4 {
    color: var(--text-color);
    margin-bottom: 5px;
    font-size: 1.1rem;
}
.author-info p {
    color: var(--text-light);
    font-size: 0.9rem;
    margin: 0;
}
.testimonial-rating {
    color: var(--accent-color);
    margin-top: 10px;
}
/* CTA Section */
.cta {
    padding: 100px 0;
    background: var(--background-gradient);
    text-align: center;
    color: var(--white);
    position: relative;
    overflow: hidden;
}
.cta-content {
    max-width: 600px;
    margin: 0 auto;
    position: relative;
    z-index: 2;
}
.cta h2 {
    font-size: 2.8rem;
    margin-bottom: 20px;
    text-shadow: 1px 1px 3px rgba(0,0,0,0.3);
}
.cta p {
    font-size: 1.2rem;
    margin-bottom: 40px;
    opacity: 0.95;
    text-shadow: 1px 1px 2px rgba(0,0,0,0.2);
}
.cta-buttons {
    display: flex;
    gap: 20px;
    justify-content: center;
    flex-wrap: wrap;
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
/* Splash Screen Styles */
#splash-screen {
    position: fixed;
    inset: 0;
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
    color: var(--white);
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    z-index: 2000;
    font-family: 'Playfair Display', serif;
    font-size: 2rem;
    text-align: center;
    padding: 20px;
    user-select: none;
    overflow: hidden;
}
#splash-screen .splash-text {
    display: flex;
    gap: 0.3rem;
    font-weight: 700;
    animation: fadeInScale 2s ease forwards;
}
/* MODIFIKASI: Warna splash screen sesuai permintaan */
#splash-screen .splash-text span {
    position: relative;
    display: inline-block;
    color: var(--white);
    text-shadow:
        0 0 5px rgba(255, 255, 255, 0.7),
        0 0 10px rgba(255, 255, 255, 0.5);
    animation: colorPulse 3s ease-in-out infinite alternate;
}
#splash-screen .splash-text span.es {
    color: #FF9F1C; /* Orange */
    text-shadow:
        0 0 8px #FF9F1C,
        0 0 15px #FF9F1C;
    animation: none; /* Tidak ada animasi */
}
#splash-screen .splash-text span.teh {
    color: #FF9F1C; /* Orange */
    text-shadow:
        0 0 8px #FF9F1C,
        0 0 15px #FF9F1C;
    animation: none; /* Tidak ada animasi */
}
#splash-screen .splash-text span.legenda {
    color: #FF9F1C; /* Orange */
    text-shadow:
        0 0 8px #FF9F1C,
        0 0 15px #FF9F1C;
    animation: none; /* Tidak ada animasi */
}
#splash-screen .splash-text span.djasmin {
    color: #90EE90; /* Hijau muda untuk Djasmin - hidup mati */
    text-shadow:
        0 0 8px #90EE90,
        0 0 15px #90EE90;
    animation-name: blinkEffectSplash;
    animation-duration: 2s;
    animation-iteration-count: infinite;
    animation-timing-function: ease-in-out;
}
@keyframes blinkEffectSplash {
    0% { 
        color: #90EE90; 
        text-shadow: 0 0 8px #90EE90, 0 0 15px #90EE90;
    }
    50% { 
        color: #32CD32; 
        text-shadow: 0 0 12px #32CD32, 0 0 25px #32CD32;
    }
    100% { 
        color: #90EE90; 
        text-shadow: 0 0 8px #90EE90, 0 0 15px #90EE90;
    }
}
@keyframes fadeInScale {
    0% {
        opacity: 0;
        transform: scale(0.8);
    }
    100% {
        opacity: 1;
        transform: scale(1);
    }
}
@keyframes colorPulse {
    0% {
        filter: brightness(1);
    }
    50% {
        filter: brightness(1.3);
    }
    100% {
        filter: brightness(1);
    }
}
/* Promo Banner */
#promo-banner {
    position: fixed;
    bottom: 30px;
    right: 30px;
    background: linear-gradient(90deg, var(--accent-color), var(--accent-dark));
    color: white;
    padding: 15px 25px;
    border-radius: 50px;
    box-shadow: 0 8px 20px rgba(255, 159, 28, 0.6);
    font-weight: 700;
    font-size: 1.1rem;
    display: flex;
    align-items: center;
    gap: 12px;
    z-index: 1500;
    opacity: 0;
    pointer-events: none;
    user-select: none;
    transition: var(--transition);
}
#promo-banner.show {
    opacity: 1;
    pointer-events: auto;
}
.promo-content {
    display: flex;
    align-items: center;
    gap: 10px;
}
.promo-icon {
    font-size: 1.5rem;
    animation: pulseGlow 2.5s infinite alternate;
    color: #fff;
}
@keyframes pulseGlow {
    0% {
        text-shadow: 0 0 5px #fff, 0 0 10px #fff;
        color: #fff;
    }
    50% {
        text-shadow: 0 0 15px #fff, 0 0 30px #fff;
        color: #fff;
    }
    100% {
        text-shadow: 0 0 5px #fff, 0 0 10px #fff;
        color: #fff;
    }
}
/* Footer */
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

/* MODIFIKASI: Navigation untuk mobile dengan hamburger */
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
        text-align: center;
    }
    
    .hero-content {
        margin: 0 auto;
    }
    
    .hero-buttons {
        justify-content: center;
        flex-wrap: wrap;
    }
    
    .steps-wrapper {
        flex-direction: column;
    }
    
    .step {
        flex: 1 1 100%;
    }
    
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .cta-buttons {
        flex-direction: column;
        align-items: center;
    }
    
    .testimonials-grid {
        grid-template-columns: 1fr;
    }
    
    #promo-banner {
        bottom: 20px;
        right: 20px;
        font-size: 0.9rem;
        padding: 12px 20px;
        border-radius: 30px;
        width: auto;
    }
    
    .footer-content {
        grid-template-columns: 1fr;
        gap: 30px;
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
    
    /* MODIFIKASI: Perkecil tampilan untuk mobile */
    .hero-title {
        font-size: 2.2rem;
        line-height: 1.2;
    }
    
    .hero-subtitle {
        font-size: 1rem;
        margin-bottom: 30px;
    }
    
    .section-title h2 {
        font-size: 2rem;
    }
    
    .product-card {
        min-width: 250px;
        transform: scale(0.95);
    }
    
    .product-marquee {
        gap: 20px;
        animation-duration: 40s;
    }
    
    /* MODIFIKASI: Navigation items lebih kecil di mobile */
    .nav-links li {
        margin-left: 15px;
    }
    
    .nav-links a {
        font-size: 0.85rem;
        padding: 6px 10px;
    }
    
    .btn-login-header,
    .btn-profile-header {
        margin-left: 10px;
        padding: 6px 12px;
        font-size: 0.85rem;
    }
}

@media (max-width: 576px) {
    .hero-title {
        font-size: 1.8rem;
    }
    
    .section-title h2 {
        font-size: 1.6rem;
    }
    
    .btn {
        width: 100%;
        padding: 12px 0;
        font-size: 0.9rem;
    }
    
    .step {
        padding: 20px;
        margin-bottom: 15px;
    }
    
    .step-icon {
        font-size: 40px;
    }
    
    body {
        font-size: 14px;
    }
    
    .container {
        width: 95%;
        padding: 0 10px;
    }
    
    header .navbar {
        padding: 10px 0;
    }
    
    .logo-img {
        width: 40px;
        height: 40px;
        font-size: 20px;
        margin-right: 6px;
    }
    
    .logo-text {
        font-size: 16px;
        gap: 2px;
    }
    
    .logo-text span {
        font-size: 14px;
    }
    
    .cart-icon {
        width: 38px;
        height: 38px;
        margin-left: 10px;
    }
    
    .cart-count {
        font-size: 10px;
        width: 18px;
        height: 18px;
        top: -4px;
        right: -4px;
    }
    
    .hero-subtitle {
        font-size: 0.9rem;
        margin-bottom: 25px;
    }
    
    .hero-buttons .btn {
        padding: 10px 20px;
        font-size: 0.85rem;
    }
    
    .product-card {
        min-width: 220px;
        transform: scale(0.9);
    }
    
    .product-image {
        height: 160px;
    }
    
    .product-title {
        font-size: 1rem;
    }
    
    .product-description {
        font-size: 0.8rem;
        margin-bottom: 10px;
    }
    
    .product-price {
        font-size: 1.1rem;
        margin-bottom: 15px;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
        gap: 15px;
    }
    
    .stat-number {
        font-size: 2rem;
    }
    
    .stat-item {
        padding: 20px 15px;
    }
    
    .cta h2 {
        font-size: 1.6rem;
    }
    
    .cta p {
        font-size: 1rem;
    }
    
    #splash-screen {
        font-size: 1.2rem !important;
        padding: 10px !important;
    }
    
    #splash-screen .splash-text {
        gap: 0.1rem !important;
        font-weight: 600 !important;
        flex-wrap: wrap;
    }
    
    #splash-screen .splash-text span {
        font-size: 1.1rem !important;
    }
    
    .promo-icon {
        font-size: 1.1rem;
    }
    
    .footer-bottom {
        font-size: 0.8rem;
        padding: 15px 10px;
    }
    
    /* MODIFIKASI: Hilangkan garis warna-warni di step untuk mobile */
    .step::before {
        display: none;
    }
    
    .step:hover::before {
        display: none;
    }
    
    /* MODIFIKASI: Navigation lebih kompak di mobile kecil */
    .nav-links {
        gap: 8px;
    }
    
    .nav-links li {
        margin-left: 8px;
    }
    
    .nav-links a {
        font-size: 0.8rem;
        padding: 5px 8px;
    }
    
    .btn-login-header,
    .btn-profile-header {
        margin-left: 8px;
        padding: 5px 10px;
        font-size: 0.8rem;
    }
}

/* MODIFIKASI: Animasi produk bergerak dengan efek yang lebih smooth */
@keyframes floatProduct {
    0%, 100% {
        transform: translateY(0) rotate(0deg);
    }
    33% {
        transform: translateY(-10px) rotate(1deg);
    }
    66% {
        transform: translateY(-5px) rotate(-1deg);
    }
}

.product-card {
    animation: floatProduct 6s ease-in-out infinite;
}

.product-card:nth-child(2n) {
    animation-delay: 1s;
}

.product-card:nth-child(3n) {
    animation-delay: 2s;
}

.product-card:nth-child(4n) {
    animation-delay: 3s;
}

/* MODIFIKASI: Scroll horizontal yang lebih responsif */
.product-marquee-wrapper {
    -webkit-overflow-scrolling: touch;
    scroll-behavior: smooth;
}

.product-marquee {
    padding-bottom: 10px;
}

/* MODIFIKASI: Hilangkan garis warna-warni di step saat diklik */
.step:active::before,
.step:focus::before {
    display: none;
}

/* MODIFIKASI: Animasi splash screen yang lebih cepat */
#splash-screen {
    animation: splashFadeOut 0.5s ease 2s forwards;
}

@keyframes splashFadeOut {
    to {
        opacity: 0;
        visibility: hidden;
    }
}

/* MODIFIKASI: Responsifitas tambahan untuk tablet */
@media (max-width: 1024px) and (min-width: 769px) {
    .logo-text {
        font-size: 20px;
    }
    
    .hero-title {
        font-size: 2.8rem;
    }
    
    .product-card {
        min-width: 260px;
    }
}

/* MODIFIKASI: Perbaikan untuk landscape mobile */
@media (max-height: 500px) and (orientation: landscape) {
    .hero {
        padding: 120px 0 60px;
    }
    
    .hero-title {
        font-size: 2rem;
    }
    
    #splash-screen {
        font-size: 1.5rem !important;
    }
}
</style>
</head>
<body>
<!-- Splash Screen -->
<?php if ($showSplash): ?>
<div id="splash-screen" aria-live="polite" aria-label="Selamat datang di web Es Teh Legenda Djasmin">
    <div class="splash-text" aria-label="Selamat datang di Es Teh Legenda Djasmin">
        <span class="selamat">Selamat</span>
        <span class="datang">Datang</span>
        <span class="di">di</span><br />
        <span class="es">Es</span> 
        <span class="teh">Teh</span> 
        <span class="legenda">Legenda</span>
        <span class="djasmin">Djasmin</span>
    </div>
</div>
<?php endif; ?>

<!-- Header & Navigation -->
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

            <!-- DITAMBAHKAN: Hamburger Menu -->
            <button class="hamburger" aria-label="Toggle menu" aria-expanded="false" aria-controls="primary-menu">
                <div></div>
                <div></div>
                <div></div>
            </button>
            
            <ul class="nav-links" id="primary-menu" role="menubar">
                <li role="none"><a href="index.php" role="menuitem" tabindex="0" class="active">Beranda</a></li>
                <li role="none"><a href="pages/menu.php" role="menuitem" tabindex="0">Menu</a></li>
                <li role="none"><a href="pages/contact.php" role="menuitem" tabindex="0">Kontak</a></li>
                <?php if (!$isLoggedIn): ?>
                    <li role="none">
                        <a href="pages/login.php" class="btn-login-header" role="button" tabindex="0" aria-label="Login ke akun">
                            <i class="fas fa-sign-in-alt" style="margin-right: 6px;"></i> Login
                        </a>
                    </li>
                <?php else: ?>
                    <li role="none">
                        <a href="pages/akun.php" class="btn-profile-header" role="button" tabindex="0" aria-label="Profil pengguna">
                            <i class="fas fa-user-circle" style="margin-right: 6px;"></i> Profile
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
            
            <div class="header-actions">
                <a href="pages/cart.php" class="cart-icon" aria-label="Keranjang Belanja" role="button" tabindex="0">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="cart-count"><?= $cartCount ?></span>
                </a>
            </div>
        </nav>
    </div>
</header>

<!-- Promo Banner -->
<div id="promo-banner" role="region" aria-live="polite" aria-label="Promo spesial hari Jumat" tabindex="0">
    <div class="promo-content">
        <span class="promo-icon" aria-hidden="true"><i class="fas fa-gift"></i></span>
        <strong>Promo Jumat Spesial!</strong> Beli 3 varian Es Teh apapun, <span>Gratis 1 Es Teh Original</span> 🎉
    </div>
</div>

<!-- Hero Section -->
<section class="hero" id="home">
    <div class="container">
        <div class="hero-content">
            <h1 class="hero-title">Rasa Autentik, Kesegaran Setiap Tegukan</h1>
            <p class="hero-subtitle">Nikmati cita rasa teh premium berkualitas tinggi dengan racikan spesial kami untuk pengalaman minum teh yang tak terlupakan.</p>
            <div class="hero-buttons">
                <a href="pages/menu.php" class="btn btn-accent">Lihat Menu</a>
                <a href="pages/lacak_pesanan.php" class="btn btn-track">
                    <i class="fas fa-search-location" style="margin-right: 8px;"></i> Lacak Pesanan
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Products Section with marquee -->
<section class="products" id="products">
    <div class="container">
        <div class="section-title">
            <h2>Menu Andalan Kami</h2>
            <p>Nikmati berbagai pilihan bubble tea dan es teh premium dengan rasa yang autentik dan menyegarkan</p>
        </div>

        <div class="product-marquee-wrapper" aria-label="Daftar produk berjalan">
            <div class="product-marquee">
                <?php
                $products = [];
                if ($productsQuery && mysqli_num_rows($productsQuery) > 0) {
                    while ($product = mysqli_fetch_assoc($productsQuery)) {
                        $products[] = $product;
                    }
                    $productsLoop = array_merge($products, $products);
                    foreach ($productsLoop as $product):
                ?>
                <div class="product-card" aria-label="<?= htmlspecialchars($product['nama_produk']) ?>">
                    <?php if ((int)$product['stok'] > 10): ?>
                        <div class="product-badge">Terlaris</div>
                    <?php elseif ((int)$product['stok'] <= 3 && (int)$product['stok'] > 0): ?>
                        <div class="product-badge">Hampir Habis</div>
                    <?php endif; ?>
                    
                    <div class="product-image">
                        <img src="assets/img/<?= htmlspecialchars($product['gambar']) ?>" 
                             alt="<?= htmlspecialchars($product['nama_produk']) ?>" 
                             onerror="this.src='https://placehold.co/600x400?text=Gambar+Tidak+Tersedia'" 
                             loading="lazy" />
                    </div>
                    
                    <div class="product-info">
                        <h3 class="product-title"><?= htmlspecialchars($product['nama_produk']) ?></h3>
                        <p class="product-description"><?= nl2br(htmlspecialchars($product['deskripsi'])) ?></p>
                        <div class="product-price">Rp <?= number_format($product['harga'], 0, ',', '.') ?></div>
                    </div>
                </div>
                <?php
                    endforeach;
                } else {
                ?>
                <p class="text-center" style="color: var(--text-light); grid-column: 1 / -1; padding: 40px;">
                    Belum ada produk yang tersedia. Segera tambahkan menu favorit Anda!
                </p>
                <?php } ?>
            </div>
        </div>
    </div>
</section>

<!-- Stats Section -->
<section class="stats" id="stats">
    <div class="container">
        <div class="section-title">
            <h2>Dalam Angka</h2>
            <p>Pencapaian yang membanggakan dari perjalanan EsTehLegenda Djasmin</p>
        </div>
        
        <div class="stats-grid">
            <div class="stat-item">
                <div class="stat-number" data-count="10">10+</div>
                <div class="stat-label">Pelanggan Setia</div>
            </div>
            <div class="stat-item">
                <div class="stat-number" data-count="10">10+</div>
                <div class="stat-label">Varian Rasa</div>
            </div>
            
            <div class="stat-item">
                <div class="stat-number" data-count="98">98%</div>
                <div class="stat-label">Kepuasan Pelanggan</div>
            </div>
        </div>
    </div>
</section>

<!-- Step-by-step Cara Memesan -->
<section class="order-steps" aria-label="Cara Memesan">
    <div class="container steps-container">
        <div class="section-title">
            <h2>Cara Memesan</h2>
            <p>Ikuti langkah mudah berikut untuk memesan minuman favorit Anda</p>
        </div>
        
        <div class="steps-wrapper">
            <div class="step" id="step1">
                <div class="step-number">1</div>
                <div class="step-icon">
                    <i class="fas fa-search"></i>
                </div>
                <h3>Pilih Produk</h3>
                <p>Pilih minuman favorit Anda dari menu kami yang lengkap dan segar.</p>
            </div>
            
            <div class="step" id="step2">
                <div class="step-number">2</div>
                <div class="step-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <h3>Tambah ke Keranjang</h3>
                <p>Tambahkan produk ke keranjang belanja Anda dengan jumlah yang diinginkan.</p>
            </div>
            
            <div class="step" id="step3">
                <div class="step-number">3</div>
                <div class="step-icon">
                    <i class="fas fa-credit-card"></i>
                </div>
                <h3>Lakukan Pembayaran</h3>
                <p>Selesaikan pembayaran dengan metode yang tersedia secara mudah dan aman.</p>
            </div>
            
            <div class="step" id="step4">
                <div class="step-number">4</div>
                <div class="step-icon">
                    <i class="fas fa-store"></i>
                </div>
                <h3>Ambil Pesanan di Tempat</h3>
                <p>Datang ke outlet kami untuk mengambil pesanan yang sudah dipersiapkan.</p>
            </div>
            
            <div class="step" id="step5">
                <div class="step-number">5</div>
                <div class="step-icon">
                    <i class="fas fa-truck"></i>
                </div>
                <h3>Pesanan Dikirim</h3>
                <p>Untuk pengiriman, pesanan akan dikirim dengan minimal 10 pesanan.</p>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section class="testimonials" id="testimonials">
    <div class="container">
        <div class="section-title">
            <h2>Apa Kata Pelanggan</h2>
            <p>Testimoni dari pelanggan setia EsTehLegenda Djasmin</p>
        </div>
        
        <div class="testimonials-grid">
            <?php
            if ($testimonialsQuery && mysqli_num_rows($testimonialsQuery) > 0) {
                while ($testimonial = mysqli_fetch_assoc($testimonialsQuery)) {
            ?>
            <div class="testimonial-card">
                <div class="testimonial-content">
                    <p><?= htmlspecialchars($testimonial['testimoni']) ?></p>
                </div>
                <div class="testimonial-author">
                    <div class="author-avatar">
                        <?= strtoupper(substr($testimonial['nama_pelanggan'], 0, 1)) ?>
                    </div>
                    <div class="author-info">
                        <h4><?= htmlspecialchars($testimonial['nama_pelanggan']) ?></h4>
                        <p>Pelanggan Setia</p>
                        <div class="testimonial-rating">
                            <?php
                            $rating = $testimonial['rating'];
                            for ($i = 1; $i <= 5; $i++) {
                                if ($i <= $rating) {
                                    echo '<i class="fas fa-star"></i>';
                                } else {
                                    echo '<i class="far fa-star"></i>';
                                }
                            }
                            ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php
                }
            } else {
            ?>
            <div class="testimonial-card">
                <div class="testimonial-content">
                    <p>"Es Teh Legenda Djasmin memang beda! Rasanya autentik dan segar. Sudah jadi langganan tetap saya setiap hari."</p>
                </div>
                <div class="testimonial-author">
                    <div class="author-avatar">A</div>
                    <div class="author-info">
                        <h4>Andi Wijaya</h4>
                        <p>Pelanggan Setia</p>
                        <div class="testimonial-rating">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="testimonial-card">
                <div class="testimonial-content">
                    <p>"Bubble tea-nya juara! Texture pearlnya pas, tidak terlalu keras tidak terlalu lembek. Recommended banget!"</p>
                </div>
                <div class="testimonial-author">
                    <div class="author-avatar">S</div>
                    <div class="author-info">
                        <h4>Sari Dewi</h4>
                        <p>Penggemar Bubble Tea</p>
                        <div class="testimonial-rating">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star-half-alt"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="testimonial-card">
                <div class="testimonial-content">
                    <p>"Pelayanannya cepat dan ramah. Meski pesan online, minuman sampai masih dingin dan segar. Mantap!"</p>
                </div>
                <div class="testimonial-author">
                    <div class="author-avatar">R</div>
                    <div class="author-info">
                        <h4>Rizki Pratama</h4>
                        <p>Pelanggan Online</p>
                        <div class="testimonial-rating">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                        </div>
                    </div>
                </div>
            </div>
            <?php } ?>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="cta" id="cta">
    <div class="container">
        <div class="cta-content">
            <h2>Mulai Pesanan Anda!</h2>
            <p>Temukan berbagai varian es teh istimewa dengan cita rasa yang tak terlupakan di menu kami</p>
            <div class="cta-buttons">
                <a href="pages/menu.php" class="btn btn-primary" style="background: var(--white); color: var(--primary-color);">
                    <i class="fas fa-shopping-bag" style="margin-right: 8px;"></i> Lihat Menu
                </a>
                <a href="pages/contact.php" class="btn btn-outline">
                    <i class="fas fa-comments" style="margin-right: 8px;"></i> Hubungi Kami
                </a>
            </div>
        </div>
    </div>
</section>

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
                    <li><a href="index.php"><i class="fas fa-home"></i> Beranda</a></li>
                    <li><a href="pages/menu.php"><i class="fas fa-list"></i> Menu</a></li>
                    <li><a href="pages/contact.php"><i class="fas fa-map-marker-alt"></i> Kontak</a></li>
                    <li><a href="pages/lacak_pesanan.php"><i class="fas fa-search-location"></i> Lacak Pesanan</a></li>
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

<script>
    // DITAMBAHKAN: Mobile Navigation dengan hamburger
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

    // Splash screen fade out lebih cepat (1.5 detik)
    window.addEventListener('load', () => {
        const splash = document.getElementById('splash-screen');
        if (splash) {
            setTimeout(() => {
                splash.style.opacity = '0';
                splash.style.pointerEvents = 'none';
                setTimeout(() => splash.remove(), 500);
            }, 1500); // Diperpendek dari 3 detik menjadi 1.5 detik
        }

        // Header scroll effect
        const header = document.getElementById('header');
        window.addEventListener('scroll', () => {
            if (window.scrollY > 100) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
        });

        // Animate stats counter
        const statNumbers = document.querySelectorAll('.stat-number');
        statNumbers.forEach(stat => {
            const target = parseInt(stat.getAttribute('data-count'));
            const suffix = stat.textContent.replace(/[0-9]/g, '');
            let current = 0;
            const increment = target / 50;
            const timer = setInterval(() => {
                current += increment;
                if (current >= target) {
                    current = target;
                    clearInterval(timer);
                }
                stat.textContent = Math.floor(current) + suffix;
            }, 30);
        });
    });

    // Marquee drag to scroll with momentum
    const marqueeWrapper = document.querySelector('.product-marquee-wrapper');
    const marquee = document.querySelector('.product-marquee');
    let isDown = false;
    let startX;
    let scrollLeft;
    let velocity = 0;
    let momentumID;
    let lastX;
    let lastTime;
    let animationPaused = false;

    if (marqueeWrapper && marquee) {
        function pauseAnimation() {
            if (!animationPaused) {
                marquee.style.animationPlayState = 'paused';
                animationPaused = true;
            }
        }

        function resumeAnimation() {
            if (animationPaused) {
                marquee.style.animationPlayState = 'running';
                animationPaused = false;
            }
        }

        marqueeWrapper.addEventListener('mousedown', (e) => {
            isDown = true;
            pauseAnimation();
            marqueeWrapper.style.cursor = 'grabbing';
            startX = e.pageX - marqueeWrapper.offsetLeft;
            scrollLeft = marqueeWrapper.scrollLeft;
            lastX = e.pageX;
            lastTime = Date.now();
            velocity = 0;
            cancelAnimationFrame(momentumID);
            e.preventDefault();
        });

        marqueeWrapper.addEventListener('mousemove', (e) => {
            if (!isDown) return;
            e.preventDefault();
            const x = e.pageX - marqueeWrapper.offsetLeft;
            const walk = (x - startX) * 2;
            marqueeWrapper.scrollLeft = scrollLeft - walk;

            const now = Date.now();
            const dx = e.pageX - lastX;
            const dt = now - lastTime;
            if (dt > 0) velocity = dx / dt;
            lastX = e.pageX;
            lastTime = now;
        });

        marqueeWrapper.addEventListener('mouseup', () => {
            if (isDown) {
                isDown = false;
                marqueeWrapper.style.cursor = 'grab';
                requestAnimationFrame(momentumLoop);
            }
        });

        marqueeWrapper.addEventListener('mouseleave', () => {
            if (isDown) {
                isDown = false;
                marqueeWrapper.style.cursor = 'grab';
                requestAnimationFrame(momentumLoop);
            }
        });

        // Touch events for mobile
        marqueeWrapper.addEventListener('touchstart', (e) => {
            isDown = true;
            pauseAnimation();
            startX = e.touches[0].pageX - marqueeWrapper.offsetLeft;
            scrollLeft = marqueeWrapper.scrollLeft;
            lastX = e.touches[0].pageX;
            lastTime = Date.now();
            velocity = 0;
            cancelAnimationFrame(momentumID);
        });

        marqueeWrapper.addEventListener('touchmove', (e) => {
            if (!isDown) return;
            const x = e.touches[0].pageX - marqueeWrapper.offsetLeft;
            const walk = (x - startX) * 2;
            marqueeWrapper.scrollLeft = scrollLeft - walk;

            const now = Date.now();
            const dx = e.touches[0].pageX - lastX;
            const dt = now - lastTime;
            if (dt > 0) velocity = dx / dt;
            lastX = e.touches[0].pageX;
            lastTime = now;
        });

        marqueeWrapper.addEventListener('touchend', () => {
            isDown = false;
            requestAnimationFrame(momentumLoop);
        });

        function momentumLoop() {
            marqueeWrapper.scrollLeft -= velocity * 16;
            velocity *= 0.95;

            if (Math.abs(velocity) > 0.5) {
                momentumID = requestAnimationFrame(momentumLoop);
            } else {
                resumeAnimation();
            }
        }
    }

    // Enhanced product card interactions
    document.addEventListener('click', (e) => {
        if (e.target.closest('.product-card')) {
            const card = e.target.closest('.product-card');
            
            // Remove active dari semua card lain
            document.querySelectorAll('.product-card.active').forEach(activeCard => {
                if (activeCard !== card) {
                    activeCard.classList.remove('active');
                }
            });
            
            // Toggle active pada card yang diklik
            card.classList.toggle('active');
            
            // Auto remove active setelah 3 detik
            setTimeout(() => {
                card.classList.remove('active');
            }, 3000);
        }
    });

    // MODIFIKASI: Hilangkan garis warna-warni di step saat diklik
    document.querySelectorAll('.step').forEach(step => {
        step.addEventListener('click', function() {
            // Hilangkan garis warna-warni dengan mengatur display none
            this.style.setProperty('--step-gradient', 'transparent');
        });
    });

    // Promo banner hari Jumat
    window.addEventListener('load', () => {
        const promoBanner = document.getElementById('promo-banner');
        if (promoBanner) {
            const today = new Date();
            const day = today.getDay();

            if (day === 5) { // 5 = Jumat
                setTimeout(() => {
                    promoBanner.classList.add('show');
                    promoBanner.focus();
                    
                    // Auto-hide setelah 8 detik
                    setTimeout(() => {
                        promoBanner.classList.remove('show');
                    }, 8000);
                }, 2000); // Delay 2 detik setelah load
            }
        }
    });

    // Smooth scroll untuk anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
                
                // Update URL hash tanpa trigger scroll
                if (history.pushState) {
                    history.pushState(null, null, this.getAttribute('href'));
                } else {
                    location.hash = this.getAttribute('href');
                }
            }
        });
    });

    // Mobile optimizations
    document.addEventListener('DOMContentLoaded', function() {
        // Optimasi touch targets untuk mobile
        if (window.innerWidth <= 768) {
            document.querySelectorAll('.btn, .cart-icon').forEach(element => {
                element.style.minHeight = '44px';
                element.style.minWidth = '44px';
            });

            // Smooth scrolling untuk iOS
            document.body.style.webkitOverflowScrolling = 'touch';
            
            // Prevent zoom on input focus di iOS
            document.querySelectorAll('input, select, textarea').forEach(element => {
                element.style.fontSize = '16px';
            });

            // Optimasi performance untuk marquee di mobile
            const marquee = document.querySelector('.product-marquee');
            if (marquee) {
                marquee.style.animationDuration = '45s';
                marquee.style.willChange = 'transform';
            }
        }
    });

    // Keyboard navigation untuk accessibility
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            // Close promo banner jika terbuka
            const promoBanner = document.getElementById('promo-banner');
            if (promoBanner && promoBanner.classList.contains('show')) {
                promoBanner.classList.remove('show');
            }
            
            // Close mobile menu jika terbuka
            if (navLinks && navLinks.classList.contains('open')) {
                hamburger.click();
            }
        }
    });

    // Prevent double-tap zoom pada iOS
    let lastTouchEnd = 0;
    document.addEventListener('touchend', function (event) {
        const now = (new Date()).getTime();
        if (now - lastTouchEnd <= 300) {
            event.preventDefault();
        }
        lastTouchEnd = now;
    }, false);

    // Back to top button functionality
    const backToTop = document.createElement('button');
    backToTop.innerHTML = '<i class="fas fa-chevron-up"></i>';
    backToTop.setAttribute('aria-label', 'Kembali ke atas');
    backToTop.style.cssText = `
        position: fixed;
        bottom: 30px;
        left: 30px;
        width: 50px;
        height: 50px;
        background: var(--accent-color);
        color: white;
        border: none;
        border-radius: 50%;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        box-shadow: var(--shadow);
        transition: var(--transition);
        opacity: 0;
        transform: translateY(20px);
        z-index: 1000;
    `;

    backToTop.addEventListener('click', () => {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });

    backToTop.addEventListener('mouseenter', () => {
        backToTop.style.transform = 'translateY(-5px)';
        backToTop.style.boxShadow = '0 8px 20px rgba(255, 159, 28, 0.5)';
    });

    backToTop.addEventListener('mouseleave', () => {
        backToTop.style.transform = 'translateY(0)';
        backToTop.style.boxShadow = 'var(--shadow)';
    });

    document.body.appendChild(backToTop);

    // Show/hide back to top button based on scroll position
    window.addEventListener('scroll', () => {
        if (window.scrollY > 500) {
            backToTop.style.opacity = '1';
            backToTop.style.transform = 'translateY(0)';
        } else {
            backToTop.style.opacity = '0';
            backToTop.style.transform = 'translateY(20px)';
        }
    });

    // Loading animation for images dengan lazy loading
    document.querySelectorAll('img').forEach(img => {
        img.addEventListener('load', function() {
            this.style.opacity = '1';
            this.style.transition = 'opacity 0.3s ease';
        });
        
        // Set initial opacity untuk efek fade in
        img.style.opacity = '0';
        
        // Handle error images
        img.addEventListener('error', function() {
            this.src = 'https://placehold.co/600x400/2E8B57/FFFFFF?text=Gambar+Tidak+Tersedia';
            this.alt = 'Gambar tidak tersedia';
            this.style.opacity = '1';
        });
    });

    // Enhanced product marquee untuk better mobile performance
    function optimizeMarqueeForMobile() {
        const marquee = document.querySelector('.product-marquee');
        if (marquee) {
            if (window.innerWidth <= 768) {
                // Reduce animation speed on mobile for better performance
                marquee.style.animationDuration = '45s';
                
                // Reduce gap between items
                marquee.style.gap = '15px';
                
                // Smaller cards on mobile
                document.querySelectorAll('.product-card').forEach(card => {
                    card.style.minWidth = '220px';
                    card.style.transform = 'scale(0.9)';
                });
            } else {
                // Reset untuk desktop
                marquee.style.animationDuration = '30s';
                marquee.style.gap = '30px';
                document.querySelectorAll('.product-card').forEach(card => {
                    card.style.minWidth = '280px';
                    card.style.transform = 'scale(1)';
                });
            }
        }
    }

    // Initialize mobile optimizations
    optimizeMarqueeForMobile();

    // Re-optimize on orientation change dan resize
    window.addEventListener('orientationchange', optimizeMarqueeForMobile);
    window.addEventListener('resize', optimizeMarqueeForMobile);

    // Intersection Observer untuk animasi saat scroll
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, observerOptions);

    // Observe elements untuk animasi
    document.addEventListener('DOMContentLoaded', () => {
        const animateElements = document.querySelectorAll('.stat-item, .step, .testimonial-card');
        animateElements.forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(30px)';
            el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            observer.observe(el);
        });
    });

    // MODIFIKASI: Animasi produk bergerak dengan efek floating
    function initializeProductAnimations() {
        const productCards = document.querySelectorAll('.product-card');
        productCards.forEach((card, index) => {
            // Set delay berbeda untuk setiap card
            card.style.animationDelay = `${(index % 4) * 0.5}s`;
        });
    }

    // Initialize product animations
    initializeProductAnimations();

    // Performance monitoring dan improvement
    window.addEventListener('load', () => {
        // Measure page load time
        const loadTime = performance.timing.loadEventEnd - performance.timing.navigationStart;
        console.log(`Page load time: ${loadTime}ms`);
        
        // Add loaded class to body untuk post-load styles
        document.body.classList.add('loaded');
    });

    // Error handling untuk images
    document.querySelectorAll('img').forEach(img => {
        img.addEventListener('error', function() {
            this.src = 'https://placehold.co/600x400/2E8B57/FFFFFF?text=Gambar+Tidak+Tersedia';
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

        document.querySelectorAll('.product-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                if (!this.classList.contains('active')) {
                    this.style.transform = 'translateY(-10px) scale(1.02)';
                }
            });
            
            card.addEventListener('mouseleave', function() {
                if (!this.classList.contains('active')) {
                    this.style.transform = 'translateY(0) scale(1)';
                }
            });
        });
    }

    // Final initialization message
    console.log('🎉 EsTehLegenda Djasmin website successfully initialized!');
    console.log('✅ Hamburger menu telah ditambahkan');
    console.log('✅ Navigation responsive untuk mobile');
    console.log('✅ Splash screen lebih cepat (1.5 detik)');
    console.log('✅ Tampilan mobile dirapihkan dan diperkecil');
    console.log('✅ Produk bergerak dengan animasi floating');
    console.log('✅ Scroll horizontal produk bekerja dengan baik');
    console.log('✅ Garis warna-warni di step dihilangkan saat klik');
</script>
</body>
</html>