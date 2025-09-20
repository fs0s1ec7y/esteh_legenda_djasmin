<?php
session_start();
include('../config/config.php');

// Hitung jumlah item di keranjang dari session
$cartCount = isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'qty')) : 0;

// Cek status login
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $_SESSION['user_name'] ?? '';

// Ambil data produk dari tabel products
$productsQuery = mysqli_query($conn, "SELECT id, nama_produk, deskripsi, harga, gambar, stok FROM products ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" />
    <title>Menu - Es Teh Legenda</title>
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
        
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 0;
            position: relative;
        }
        
        .logo {
            display: flex;
            align-items: center;
            text-decoration: none;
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
            transition: background 0.3s ease, box-shadow 0.3s ease, transform 0.3s ease;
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

        /* Login/Profile button in header */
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
        
        /* Hamburger menu button */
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

        /* Nav links mobile */
        @media (max-width: 768px) {
            .hamburger {
                display: flex;
            }
            .nav-links {
                position: fixed;
                top: 70px;
                right: 0;
                background: rgba(46, 139, 87, 0.95);
                height: calc(100vh - 70px);
                width: 250px;
                flex-direction: column;
                align-items: flex-start;
                padding: 20px;
                gap: 20px;
                transform: translateX(100%);
                transition: transform 0.3s ease-in-out;
                box-shadow: -2px 0 8px rgba(0,0,0,0.2);
                border-radius: 0 0 0 15px;
                z-index: 1050;
            }
            .nav-links.open {
                transform: translateX(0);
            }
            .nav-links li {
                margin: 0;
                width: 100%;
            }
            .nav-links a {
                width: 100%;
                padding: 10px 15px;
                font-size: 1.1rem;
                display: block;
            }
            .header-actions {
                margin-left: 10px;
            }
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
            animation: fadeInUp 1s ease forwards;
        }
        .hero h1 {
            font-size: 3.5rem;
            margin-bottom: 20px;
            font-weight: 700;
            font-family: 'Playfair Display', serif;
            text-shadow: 0 2px 8px rgba(0,0,0,0.5);
        }
        .hero p {
            font-size: 1.25rem;
            margin-bottom: 40px;
            opacity: 0.9;
            text-shadow: 0 1px 5px rgba(0,0,0,0.4);
        }

        /* Products Section */
        .products {
            padding: 80px 0 100px;
            background: transparent;
            border-radius: 0;
            box-shadow: none;
            max-width: 1200px;
            margin: 0 auto 80px;
            position: relative;
            z-index: 10;
        }
        
        .section-title {
            text-align: center;
            margin-bottom: 60px;
            position: relative;
            color: var(--white);
            text-shadow: 0 2px 8px rgba(0,0,0,0.5);
        }
        
        .section-title h2 {
            font-size: 2.8rem;
            margin-bottom: 15px;
            font-weight: 700;
            font-family: 'Playfair Display', serif;
        }
        
        .section-title p {
            color: rgba(255, 255, 255, 0.85);
            max-width: 600px;
            margin: 0 auto;
            font-size: 1.1rem;
        }
        
        /* Hapus garis bawah dengan menghilangkan pseudo-elemen :after */
        /* Tidak ada aturan .section-title:after di sini */

        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 30px;
        }
        
        .product-card {
            background: transparent;
            border-radius: 0;
            overflow: visible;
            box-shadow: none;
            transition: var(--transition);
            position: relative;
            border-top: none;
            display: flex;
            flex-direction: column;
            color: var(--white);
            text-shadow: 0 1px 3px rgba(0,0,0,0.6);
        }
        
        .product-card:hover {
            transform: none;
            box-shadow: none;
        }
        
        .product-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            background: var(--accent-color);
            color: var(--white);
            padding: 6px 16px;
            border-radius: 25px;
            font-size: 13px;
            font-weight: 700;
            z-index: 2;
            box-shadow: 0 6px 15px rgba(255, 159, 28, 0.5);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .product-image {
            height: 240px;
            background: linear-gradient(45deg, var(--primary-light), var(--primary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
            border-bottom: 1px solid var(--primary-light);
            border-radius: 12px;
        }
        
        .product-image img {
            max-width: 85%;
            max-height: 85%;
            object-fit: contain;
            transition: var(--transition);
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.15));
            border-radius: 12px;
        }
        
        .product-card:hover .product-image img {
            transform: scale(1.15);
            filter: drop-shadow(0 4px 8px rgba(0,0,0,0.25));
        }
        
        .product-info {
            padding: 20px 15px 15px;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        
        .product-title {
            font-size: 1.4rem;
            margin-bottom: 12px;
            color: var(--white);
            font-weight: 700;
        }
        
        .product-description {
            color: rgba(255, 255, 255, 0.85);
            font-size: 0.95rem;
            margin-bottom: 20px;
            flex-grow: 1;
            white-space: pre-line;
        }
        
        .product-price {
            font-size: 1.6rem;
            font-weight: 700;
            color: var(--accent-color);
            margin-bottom: 25px;
        }
        
        .product-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }
        
        .quantity-selector {
            display: flex;
            align-items: center;
            border: 1.5px solid var(--primary-light);
            border-radius: 50px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(46, 139, 87, 0.1);
            transition: border-color 0.3s ease;
            background: var(--white);
        }
        
        .quantity-selector:focus-within {
            border-color: var(--accent-color);
            box-shadow: 0 0 10px var(--accent-color);
        }
        
        .quantity-btn {
            width: 38px;
            height: 38px;
            background: var(--background-light);
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--transition);
            font-size: 20px;
            user-select: none;
            color: var(--primary-color);
            font-weight: 700;
        }
        
        .quantity-btn:hover {
            background: var(--primary-light);
            color: var(--primary-dark);
        }
        
        .quantity-input {
            width: 50px;
            height: 38px;
            border: none;
            text-align: center;
            font-weight: 700;
            font-size: 16px;
            font-family: 'Poppins', sans-serif;
            color: var(--text-color);
            background: var(--white);
            user-select: text;
        }
        .quantity-input:focus {
            outline: none;
            background: var(--background-light);
        }
        
        /* Notification */
        #notification {
            position: fixed;
            top: 20px;
            right: 20px;
            background-color: var(--primary-color);
            color: var(--white);
            padding: 15px 25px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(46, 139, 87, 0.6);
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
            opacity: 0;
            pointer-events: none;
            transform: translateY(-20px);
            transition: opacity 0.4s ease, transform 0.4s ease;
            z-index: 2000;
        }

        #notification.show {
            opacity: 1;
            pointer-events: auto;
            transform: translateY(0);
        }

        /* Footer */
        footer {
            background: linear-gradient(to right, var(--primary-dark) 0%, var(--primary-color) 100%);
            color: var(--white);
            padding: 30px 0;
            text-align: center;
            font-size: 0.9rem;
            opacity: 0.8;
            user-select: none;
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

        /* Responsive */
        @media (max-width: 992px) {
            .hero h1 {
                font-size: 2.8rem;
            }
            .section-title h2 {
                font-size: 2.2rem;
            }
        }
        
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
                background: rgba(46, 139, 87, 0.95);
                height: calc(100vh - 70px);
                width: 250px;
                flex-direction: column;
                align-items: flex-start;
                padding: 20px;
                gap: 20px;
                transform: translateX(100%);
                transition: transform 0.3s ease-in-out;
                box-shadow: -2px 0 8px rgba(0,0,0,0.2);
                border-radius: 0 0 0 15px;
                z-index: 1050;
            }
            .nav-links.open {
                transform: translateX(0);
            }
            .nav-links li {
                margin: 0;
                width: 100%;
            }
            .nav-links a {
                width: 100%;
                padding: 10px 15px;
                font-size: 1.1rem;
                display: block;
            }
            .header-actions {
                margin-left: 10px;
            }
            .hero {
                padding: 140px 15px 80px;
            }
            .products {
                margin: 0 auto 60px;
                padding: 60px 15px 80px;
                border-radius: 0;
            }
            .product-grid {
                grid-template-columns: 1fr;
            }
            .product-actions {
                flex-direction: column;
                align-items: stretch;
            }
            .quantity-selector {
                margin-bottom: 10px;
            }
            .btn {
                width: 100%;
                padding: 12px 0;
            }
        }
        
        @media (max-width: 576px) {
            .hero h1 {
                font-size: 2.2rem;
            }
            .section-title h2 {
                font-size: 1.8rem;
            }
            .product-title {
                font-size: 1.2rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header & Navigation -->
    <header id="header">
        <div class="container">
            <nav class="navbar" role="navigation" aria-label="Primary Navigation">
                <a href="../index.php" class="logo" aria-label="Beranda TehSegar">
                    <div class="logo-img" aria-hidden="true">
                        <i class="fas fa-mug-hot"></i>
                    </div>
                    <div class="logo-text">Es Teh Legenda</div>
                </a>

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
                    <a href="cart.php" class="cart-icon" aria-label="Keranjang Belanja" role="button" tabindex="0">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="cart-count"><?= $cartCount ?></span>
                    </a>
                </div>
            </nav>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero" aria-label="Bagian hero menu">
        <div class="container">
            <h1>Menu Andalan Kami</h1>
            <p>Nikmati berbagai es teh premium dengan rasa yang autentik dan menyegarkan</p>
        </div>
    </section>

    <!-- Products Section -->
    <section class="products" aria-label="Daftar produk menu">
        <div class="container">
            <div class="section-title">
                <h2>Menu Lengkap Es teh Legenda</h2>
                <p>Beragam pilihan minuman teh premium yang segar dan nikmat, siap menemani hari Anda.</p>
            </div>
            
            <div class="product-grid">
                <?php if ($productsQuery && mysqli_num_rows($productsQuery) > 0): ?>
                    <?php while ($product = mysqli_fetch_assoc($productsQuery)): ?>
                    <article class="product-card" aria-label="<?= htmlspecialchars($product['nama_produk']) ?>">
                        <?php if ((int)$product['stok'] > 10): ?>
                            <div class="product-badge" aria-label="Produk terlaris">Terlaris</div>
                        <?php elseif ((int)$product['stok'] <= 3 && (int)$product['stok'] > 0): ?>
                            <div class="product-badge" aria-label="Stok hampir habis">Hampir Habis</div>
                        <?php endif; ?>
                        
                        <div class="product-image">
                            <img src="../assets/img/<?= htmlspecialchars($product['gambar']) ?>" 
                                 alt="<?= htmlspecialchars($product['nama_produk']) ?>" 
                                 onerror="this.src='https://placehold.co/600x400?text=Gambar+Tidak+Tersedia'" 
                                 loading="lazy" />
                        </div>
                        
                        <div class="product-info">
                            <h3 class="product-title"><?= htmlspecialchars($product['nama_produk']) ?></h3>
                            <p class="product-description"><?= nl2br(htmlspecialchars($product['deskripsi'])) ?></p>
                            <div class="product-price" aria-label="Harga produk">Rp <?= number_format($product['harga'], 0, ',', '.') ?></div>
                            
                            <div class="product-actions">
                                <div class="quantity-selector" role="group" aria-label="Pilih jumlah produk">
                                    <button class="quantity-btn minus" aria-label="Kurangi jumlah">-</button>
                                    <input type="text" class="quantity-input" value="1" min="1" max="<?= (int)$product['stok'] ?>" 
                                           aria-label="Jumlah produk" data-id="<?= $product['id'] ?>" />
                                    <button class="quantity-btn plus" aria-label="Tambah jumlah">+</button>
                                </div>
                                
                                <?php if ((int)$product['stok'] > 0): ?>
                                    <button class="btn btn-primary add-to-cart-btn" 
                                            data-id="<?= $product['id'] ?>"
                                            data-name="<?= htmlspecialchars($product['nama_produk'], ENT_QUOTES) ?>"
                                            data-price="<?= $product['harga'] ?>"
                                            data-image="../assets/img/<?= htmlspecialchars($product['gambar'], ENT_QUOTES) ?>"
                                            aria-label="Tambah <?= htmlspecialchars($product['nama_produk']) ?> ke keranjang">
                                        Tambah
                                    </button>
                                <?php else: ?>
                                    <button class="btn btn-primary" disabled aria-disabled="true">
                                        Stok Habis
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="grid-column: 1/-1; text-align: center; color: var(--text-light); font-size: 1.2rem;">
                        Belum ada produk yang tersedia.
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Notification container -->
    <div id="notification" role="alert" aria-live="assertive" aria-atomic="true"></div>

    <!-- Footer -->
    <footer>
        <div class="footer-bottom">
            <p>&copy; <?= date('Y') ?> TehSegar. All Rights Reserved.</p>
        </div>
    </footer>

    <script>
        // Kirim status login dari PHP ke JS
        const isLoggedIn = <?= $isLoggedIn ? 'true' : 'false' ?>;

        // Hamburger menu toggle
        const hamburger = document.querySelector('.hamburger');
        const navLinks = document.querySelector('.nav-links');

        hamburger.addEventListener('click', () => {
            const expanded = hamburger.getAttribute('aria-expanded') === 'true' || false;
            hamburger.setAttribute('aria-expanded', !expanded);
            hamburger.classList.toggle('open');
            navLinks.classList.toggle('open');
        });

        // Close menu when clicking outside or on a link (optional)
        document.addEventListener('click', (e) => {
            if (!navLinks.contains(e.target) && !hamburger.contains(e.target)) {
                if(navLinks.classList.contains('open')) {
                    navLinks.classList.remove('open');
                    hamburger.classList.remove('open');
                    hamburger.setAttribute('aria-expanded', false);
                }
            }
        });

        // Quantity selector buttons
        document.querySelectorAll('.quantity-selector').forEach(selector => {
            const input = selector.querySelector('.quantity-input');
            const btnMinus = selector.querySelector('.quantity-btn.minus');
            const btnPlus = selector.querySelector('.quantity-btn.plus');
            const max = parseInt(input.getAttribute('max')) || 99;
            const min = parseInt(input.getAttribute('min')) || 1;

            btnMinus.addEventListener('click', () => {
                let current = parseInt(input.value) || min;
                if (current > min) {
                    input.value = current - 1;
                }
            });

            btnPlus.addEventListener('click', () => {
                let current = parseInt(input.value) || min;
                if (current < max) {
                    input.value = current + 1;
                }
            });

            input.addEventListener('input', () => {
                let val = parseInt(input.value);
                if (isNaN(val) || val < min) {
                    input.value = min;
                } else if (val > max) {
                    input.value = max;
                }
            });
        });

        // Function to show notification with animation
        function showNotification(message) {
            const notification = document.getElementById('notification');
            notification.textContent = message;
            notification.classList.add('show');

            // Hilangkan notifikasi setelah 3 detik
            setTimeout(() => {
                notification.classList.remove('show');
            }, 3000);
        }

        // Add to cart button click handler with AJAX fetch
        document.querySelectorAll('.add-to-cart-btn').forEach(button => {
            button.addEventListener('click', () => {
                // Cek login dulu
                if (!isLoggedIn) {
                    showNotification('Silakan login dulu.');
                    return; // hentikan proses tambah ke keranjang
                }

                const productCard = button.closest('.product-card');
                const productId = button.getAttribute('data-id');
                const productName = button.getAttribute('data-name');
                const productPrice = button.getAttribute('data-price');
                const productImage = button.getAttribute('data-image');
                const quantityInput = productCard.querySelector('.quantity-input');
                const quantity = parseInt(quantityInput.value) || 1;

                fetch('add_to_cart.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        id: productId,
                        name: productName,
                        price: productPrice,
                        image: productImage,
                        qty: quantity
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification('Produk Anda berhasil ditambahkan ke keranjang!');
                        const cartCountElem = document.querySelector('.cart-count');
                        cartCountElem.textContent = data.cart_count;
                    } else {
                        showNotification('Gagal menambahkan produk ke keranjang: ' + data.message);
                    }
                })
                .catch(() => {
                    showNotification('Terjadi kesalahan saat menambahkan produk ke keranjang.');
                });
            });
        });
    </script>
</body>
</html>