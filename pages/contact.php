<?php
session_start();
include('../config/config.php');

// Cek status login
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $_SESSION['user_name'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" />
    <title>Kontak - Es Teh Legenda</title>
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

        /* Three dots button as link */
        .three-dots-link {
            display: none;
            color: var(--white);
            font-size: 24px;
            margin-left: 15px;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            user-select: none;
        }
        .three-dots-link:hover,
        .three-dots-link:focus {
            color: var(--accent-color);
            outline: none;
        }

        /* Show hamburger and three dots link on mobile */
        @media (max-width: 768px) {
            .hamburger {
                display: flex;
            }
            .three-dots-link {
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }
        }

        /* Nav links mobile */
        @media (max-width: 768px) {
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
        }

        /* Contact Page Styles */
        .contact-hero {
            padding: 160px 0 100px;
            background: linear-gradient(135deg, rgba(46, 139, 87, 0.85) 0%, rgba(106, 90, 205, 0.85) 100%), url('../assets/img/contact-bg.jpg');
            background-size: cover;
            background-position: center;
            color: var(--white);
            position: relative;
            overflow: hidden;
            text-align: center;
        }
        .contact-hero h1 {
            font-size: 3.5rem;
            margin-bottom: 20px;
            animation: fadeInUp 1s ease;
        }
        .contact-hero p {
            font-size: 1.25rem;
            margin-bottom: 40px;
            opacity: 0.9;
            animation: fadeInUp 1s ease 0.2s;
            animation-fill-mode: both;
        }

        .contact-section {
            background: var(--background-light);
            padding: 80px 0;
            border-radius: 20px;
            box-shadow: var(--shadow);
            max-width: 900px;
            margin: -80px auto 80px;
            position: relative;
            z-index: 10;
        }

        .contact-container {
            display: flex;
            gap: 60px;
            flex-wrap: wrap;
            justify-content: center;
        }

        .contact-info {
            flex: 1;
            min-width: 280px;
            color: var(--text-color);
        }

        .contact-info h2 {
            font-size: 2.5rem;
            margin-bottom: 25px;
            color: var(--primary-color);
        }

        .contact-info p {
            margin-bottom: 20px;
            font-size: 1.1rem;
            line-height: 1.5;
        }

        .contact-info .info-item {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
            font-weight: 600;
            color: var(--primary-dark);
        }
        .contact-info .info-item i {
            margin-right: 15px;
            font-size: 20px;
            color: var(--accent-color);
            min-width: 28px;
            text-align: center;
        }

        .contact-form {
            flex: 1;
            min-width: 280px;
            background: var(--white);
            padding: 30px 40px;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(46, 139, 87, 0.15);
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .contact-form h2 {
            font-size: 2rem;
            margin-bottom: 20px;
            color: var(--primary-color);
            text-align: center;
        }

        .contact-form label {
            font-weight: 600;
            margin-bottom: 6px;
            display: block;
            color: var(--text-color);
        }

        .contact-form input,
        .contact-form textarea {
            width: 100%;
            padding: 12px 15px;
            border-radius: 50px;
            border: 1.5px solid var(--primary-light);
            font-size: 1rem;
            font-family: 'Poppins', sans-serif;
            transition: var(--transition);
            resize: vertical;
        }

        .contact-form input:focus,
        .contact-form textarea:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 8px var(--accent-color);
        }

        .contact-form textarea {
            min-height: 120px;
        }

        .contact-form button {
            align-self: center;
            width: 50%;
            padding: 14px 0;
            border-radius: 50px;
            background: var(--primary-color);
            color: var(--white);
            font-weight: 700;
            font-size: 1.1rem;
            cursor: pointer;
            border: none;
            box-shadow: 0 6px 20px rgba(46, 139, 87, 0.4);
            transition: var(--transition);
        }

        .contact-form button:hover {
            background: var(--primary-dark);
            box-shadow: 0 8px 25px rgba(46, 139, 87, 0.6);
            transform: translateY(-3px);
        }

        /* Footer */
        footer {
            background: linear-gradient(to right, var(--primary-dark) 0%, var(--primary-color) 100%);
            color: var(--white);
            padding: 60px 0 30px;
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
    .contact-hero h1 {
        font-size: 2.8rem;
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
    .contact-hero {
        padding: 140px 15px 80px;
        text-align: center;
    }
    .contact-section {
        margin: -60px auto 60px;
        padding: 40px 20px;
        border-radius: 15px;
    }
    .contact-container {
        flex-direction: column;
        gap: 40px;
    }
    .contact-form {
        width: 100%;
        padding: 25px 20px;
    }
    .contact-form button {
        width: 100%;
    }
    .footer-container {
        grid-template-columns: 1fr;
        text-align: center;
    }
}

@media (max-width: 576px) {
    .contact-hero h1 {
        font-size: 2.2rem;
    }
    .contact-info h2,
    .contact-form h2 {
        font-size: 1.8rem;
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

                <!-- Hamburger menu button -->
                <button class="hamburger" aria-label="Toggle menu" aria-expanded="false" aria-controls="primary-menu">
                    <div></div>
                    <div></div>
                    <div></div>
                </button>

                <!-- Three dots link to settings -->
                <a href="settings.php" class="three-dots-link" aria-label="Pengaturan">
                    <i class="fas fa-ellipsis-v"></i>
                </a>

                <ul class="nav-links" id="primary-menu" role="menubar">
                    <li role="none"><a href="../index.php" role="menuitem" tabindex="0">Beranda</a></li>
                    <li role="none"><a href="menu.php" role="menuitem" tabindex="0">Menu</a></li>
                    <li role="none"><a href="about.php" role="menuitem" tabindex="0">Tentang</a></li>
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
                                <i class="fas fa-user-circle" style="margin-right: 6px;"></i> Profile
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>

                <div class="header-actions">
                    <a href="cart.php" class="cart-icon" aria-label="Keranjang Belanja" role="button" tabindex="0">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="cart-count"><?= isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'qty')) : 0 ?></span>
                    </a>
                </div>
            </nav>
        </div>
    </header>

    <!-- Contact Hero Section -->
    <section class="contact-hero" aria-label="Bagian Kontak">
        <div class="container">
            <h1>Hubungi Kami</h1>
            <p>Tim Es Teh Legenda siap membantu Anda. Kirimkan pertanyaan, saran, atau pesan Anda melalui formulir di bawah ini.</p>
        </div>
    </section>

    <!-- Contact Form Section -->
    <section class="contact-section" aria-label="Formulir Kontak">
        <div class="container contact-container">
            <div class="contact-info" aria-label="Informasi Kontak">
                <h2>Informasi Kontak</h2>
                <p>Anda dapat menghubungi kami melalui alamat, telepon, atau email berikut:</p>
                <div class="info-item">
                    <i class="fas fa-map-marker-alt" aria-hidden="true"></i>
                    <span>Jl.  No. 123, Jak</span>
                </div>
                <div class="info-item">
                    <i class="fas fa-phone" aria-hidden="true"></i>
                    <span>+62 812 3456 7890</span>
                </div>
                <div class="info-item">
                    <i class="fas fa-envelope" aria-hidden="true"></i>
                    <span>support@tehsegar.id</span>
                </div>
                <div class="info-item">
                    <i class="fas fa-clock" aria-hidden="true"></i>
                    <span>Senin - Jumat: 08.00 - 17.00 WIB</span>
                </div>
            </div>

            <form class="contact-form" id="contactForm" aria-label="Formulir Kirim Pesan" novalidate>
                <h2>Kirim Pesan</h2>
                <label for="name">Nama Lengkap</label>
                <input type="text" id="name" name="name" placeholder="Nama Anda" required aria-required="true" aria-describedby="nameError" />
                <span id="nameError" style="color: #e74c3c; font-size: 0.9rem; display:none;">Nama wajib diisi.</span>

                <label for="email">Alamat Email</label>
                <input type="email" id="email" name="email" placeholder="email@domain.com" required aria-required="true" aria-describedby="emailError" />
                <span id="emailError" style="color: #e74c3c; font-size: 0.9rem; display:none;">Email tidak valid.</span>

                <label for="subject">Subjek</label>
                <input type="text" id="subject" name="subject" placeholder="Subjek pesan" required aria-required="true" aria-describedby="subjectError" />
                <span id="subjectError" style="color: #e74c3c; font-size: 0.9rem; display:none;">Subjek wajib diisi.</span>

                <label for="message">Pesan</label>
                <textarea id="message" name="message" placeholder="Tulis pesan Anda di sini..." required aria-required="true" aria-describedby="messageError"></textarea>
                <span id="messageError" style="color: #e74c3c; font-size: 0.9rem; display:none;">Pesan wajib diisi.</span>

                <button type="submit" aria-label="Kirim Pesan">Kirim</button>
                <div id="formMessage" role="alert" style="margin-top: 15px; font-weight: 600;"></div>
            </form>
        </div>
    </section>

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

        // Contact form validation and submission simulation
        const contactForm = document.getElementById('contactForm');
        const formMessage = document.getElementById('formMessage');

        contactForm.addEventListener('submit', function(e) {
            e.preventDefault();

            // Clear previous errors
            ['name', 'email', 'subject', 'message'].forEach(id => {
                document.getElementById(id + 'Error').style.display = 'none';
            });
            formMessage.textContent = '';
            formMessage.style.color = '';

            let valid = true;

            // Validate name
            const name = contactForm.name.value.trim();
            if (name === '') {
                document.getElementById('nameError').style.display = 'block';
                valid = false;
            }

            // Validate email with simple regex
            const email = contactForm.email.value.trim();
            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailPattern.test(email)) {
                document.getElementById('emailError').style.display = 'block';
                valid = false;
            }

            // Validate subject
            const subject = contactForm.subject.value.trim();
            if (subject === '') {
                document.getElementById('subjectError').style.display = 'block';
                valid = false;
            }

            // Validate message
            const message = contactForm.message.value.trim();
            if (message === '') {
                document.getElementById('messageError').style.display = 'block';
                valid = false;
            }

            if (!valid) {
                formMessage.textContent = 'Mohon lengkapi semua bidang dengan benar.';
                formMessage.style.color = '#e74c3c';
                return;
            }

            // Simulate sending message (replace with actual AJAX if needed)
            formMessage.textContent = 'Mengirim pesan...';
            formMessage.style.color = 'var(--primary-color)';

            setTimeout(() => {
                formMessage.textContent = 'Terima kasih telah menghubungi kami! Pesan Anda telah terkirim.';
                formMessage.style.color = '#27ae60';
                contactForm.reset();
            }, 1500);
        });
    </script>
</body>
</html>