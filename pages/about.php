<?php
session_start();
include('../config/config.php');

// Hitung jumlah item di keranjang dari session
$cartCount = isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'qty')) : 0;

// Cek status login
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $_SESSION['user_name'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" />
    <title>Tentang Kami - TehSegar</title>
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
            --background-gradient: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            --card-bg: rgba(255, 255, 255, 0.92);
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

        header.scrolled {
            padding: 10px 0;
            background: rgba(26, 93, 26, 0.95);
        }

        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 0;
            transition: var(--transition);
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

        /* Main Content */
        main {
            padding: 140px 0 80px;
            max-width: 900px;
            margin: 0 auto;
            background: var(--card-bg);
            border-radius: 15px;
            box-shadow: var(--shadow);
            animation: fadeInUp 1s ease forwards;
        }

        main h1 {
            font-size: 2.8rem;
            color: var(--primary-color);
            margin-bottom: 20px;
            text-align: center;
        }

        main p {
            font-size: 1.1rem;
            color: var(--text-color);
            margin-bottom: 25px;
            line-height: 1.7;
            text-align: justify;
        }

        main .highlight {
            color: var(--accent-color);
            font-weight: 700;
        }

        main ul {
            list-style: none;
            margin-left: 20px;
            margin-bottom: 30px;
        }

        main ul li {
            position: relative;
            padding-left: 25px;
            margin-bottom: 12px;
            font-size: 1rem;
            color: var(--text-color);
            line-height: 1.5;
        }

        main ul li:before {
            content: "\f00c"; /* FontAwesome check icon */
            font-family: "Font Awesome 5 Free";
            font-weight: 900;
            position: absolute;
            left: 0;
            top: 2px;
            color: var(--accent-color);
            font-size: 14px;
        }

        main .btn-accent {
            display: block;
            width: max-content;
            margin: 0 auto;
            padding: 14px 40px;
            font-size: 1.1rem;
            border-radius: 50px;
            box-shadow: 0 4px 15px rgba(255, 159, 28, 0.4);
            transition: var(--transition);
            background: var(--accent-color);
            color: var(--white);
            border: none;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
        }

        main .btn-accent:hover {
            background: var(--accent-dark);
            box-shadow: 0 8px 20px rgba(255, 159, 28, 0.5);
            transform: translateY(-3px);
        }

        /* Footer */
        footer {
            background: linear-gradient(to right, var(--primary-dark) 0%, var(--primary-color) 100%);
            color: var(--white);
            padding: 60px 0 30px;
            margin-top: 60px;
        }

        .footer-container {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 40px;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }

        .footer-col h3 {
            font-size: 1.5rem;
            margin-bottom: 25px;
            position: relative;
            padding-bottom: 10px;
        }

        .footer-col h3:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 40px;
            height: 3px;
            background: var(--accent-color);
            border-radius: 2px;
        }

        .footer-links {
            list-style: none;
            padding-left: 0;
        }

        .footer-links li {
            margin-bottom: 12px;
        }

        .footer-links a {
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: var(--transition);
        }

        .footer-links a:hover {
            color: var(--accent-color);
            padding-left: 5px;
        }

        .footer-social {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }

        .footer-social a {
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            transition: var(--transition);
        }

        .footer-social a:hover {
            background: var(--accent-color);
            transform: translateY(-3px);
        }

        .footer-bottom {
            text-align: center;
            padding-top: 40px;
            margin-top: 40px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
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
            main {
                padding: 120px 20px 60px;
            }
            .footer-container {
                grid-template-columns: repeat(2, 1fr);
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

            main {
                padding: 100px 15px 50px;
                border-radius: 0;
                box-shadow: none;
                background: transparent;
            }

            .footer-container {
                grid-template-columns: 1fr;
                text-align: center;
            }

            .hamburger {
                display: flex;
            }
        }

        @media (max-width: 576px) {
            main h1 {
                font-size: 2.2rem;
            }

            main p {
                font-size: 1rem;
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
                    <div class="logo-text">TehSegar</div>
                </a>

                <button class="hamburger" aria-label="Toggle menu" aria-expanded="false" aria-controls="primary-menu">
                    <div></div>
                    <div></div>
                    <div></div>
                </button>

                <ul class="nav-links" id="primary-menu" role="menubar">
                    <li role="none"><a href="../index.php" role="menuitem" tabindex="0">Beranda</a></li>
                    <li role="none"><a href="menu.php" role="menuitem" tabindex="0">Menu</a></li>
                    <li role="none"><a href="about.php" role="menuitem" tabindex="0" class="active">Tentang</a></li>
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

    <!-- Main Content -->
    <main role="main" aria-labelledby="about-title">
        <h1 id="about-title">Tentang TehSegar</h1>
        <p>
            Selamat datang di <span class="highlight">TehSegar</span>, tempat di mana kami menghadirkan <strong>kesegaran</strong> dan <strong>keautentikan</strong> rasa teh premium dalam setiap sajian. Kami percaya bahwa teh bukan hanya sekadar minuman, melainkan sebuah pengalaman yang mampu menyegarkan jiwa dan menyatukan momen berharga.
        </p>
        <p>
            Sejak awal berdiri, TehSegar berkomitmen untuk menggunakan <span class="highlight">bahan-bahan alami berkualitas tinggi</span> dan proses pembuatan yang higienis serta terkontrol untuk menjaga cita rasa dan kualitas terbaik. Kami memilih daun teh terbaik dari perkebunan terpercaya dan mengolahnya dengan teknik modern yang menjaga aroma dan rasa asli teh. </p> <p> Visi kami adalah menjadi pilihan utama bagi pecinta teh yang menginginkan minuman berkualitas dengan rasa yang autentik dan menyegarkan. Kami juga berkomitmen untuk terus berinovasi dalam menghadirkan menu-menu baru yang sesuai dengan selera dan tren terkini. </p>    <h2 style="color: var(--primary-color); margin-bottom: 15px;">Keunggulan TehSegar</h2>
    <ul>
        <li>Bahan-bahan pilihan berkualitas premium dan alami</li>
        <li>Proses pembuatan yang higienis dan terkontrol</li>
        <li>Ragam menu yang variatif dan inovatif</li>
        <li>Pelayanan ramah dan cepat</li>
        <li>Harga yang kompetitif dengan kualitas terbaik</li>
    </ul>

    <p>
        Kami mengundang Anda untuk menjelajahi menu kami dan merasakan sendiri kelezatan teh premium yang kami tawarkan. Terima kasih telah menjadi bagian dari perjalanan TehSegar.
    </p>

    <a href="menu.php" class="btn btn-accent" aria-label="Lihat Menu TehSegar">Lihat Menu Kami</a>
</main>

<!-- Footer -->
<footer>
    <div class="footer-container">
        <div class="footer-col">
            <h3>TehSegar</h3>
            <p>Menghadirkan kesegaran dan keautentikan rasa teh premium dalam setiap sajian untuk menemani hari-hari Anda.</p>
            <div class="footer-social">
                <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                <a href="#" aria-label="WhatsApp"><i class="fab fa-whatsapp"></i></a>
            </div>
        </div>

        <div class="footer-col">
            <h3>Produk Kami</h3>
            <ul class="footer-links">
                <li><a href="menu.php">Bubble Tea</a></li>
                <li><a href="menu.php">Green Tea</a></li>
                <li><a href="menu.php">Thai Tea</a></li>
                <li><a href="menu.php">Es Teh Original</a></li>
                <li><a href="menu.php">Minuman Signature</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h3>Link Cepat</h3>
            <ul class="footer-links">
                <li><a href="../index.php">Beranda</a></li>
                <li><a href="menu.php">Menu</a></li>
                <li><a href="about.php">Tentang Kami</a></li>
                <li><a href="contact.php">Kontak</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h3>Newsletter</h3>
            <p>Berlangganan newsletter kami untuk mendapatkan informasi promo dan menu terbaru.</p>
            <form class="newsletter-form" onsubmit="event.preventDefault(); alert('Terima kasih telah berlangganan newsletter kami!'); this.reset();">
                <input type="email" class="newsletter-input" placeholder="Alamat Email Anda" required aria-label="Alamat Email untuk berlangganan newsletter" />
                <button type="submit" class="btn btn-accent">Berlangganan</button>
            </form>
        </div>
    </div>

    <div class="footer-bottom">
        <p>&copy; <?= date('Y') ?> TehSegar. All Rights Reserved.</p>
    </div>
</footer>

<script>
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
</script>
</body>
</html>