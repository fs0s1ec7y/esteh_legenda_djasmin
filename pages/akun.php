<?php
session_start();
include('../config/config.php');

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$query = "SELECT * FROM users WHERE id='$user_id'";
$result = mysqli_query($conn, $query);
$user = mysqli_fetch_assoc($result);

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);

    $update_query = "UPDATE users SET name='$name', address='$address' WHERE id='$user_id'";
    if (mysqli_query($conn, $update_query)) {
        $_SESSION['success'] = "Data berhasil diperbarui!";
        header('Location: akun.php');
        exit();
    } else {
        $_SESSION['error'] = "Error: " . mysqli_error($conn);
    }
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
<title>Akun - EsTehLegenda</title>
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
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    /* Warna-warni background animasi */
    background: linear-gradient(270deg, #FF9F1C, #2E8B57, #7FB685, #FFB84D);
    background-size: 800% 800%;
    animation: gradientShift 20s ease infinite;
}
@keyframes gradientShift {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
}
/* Header & Navigation */
header {
    background: rgba(46, 139, 87, 0.75);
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
    background: rgba(26, 93, 26, 0.75);
}
.container {
    width: 90%;
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 15px;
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
    display: flex;
    gap: 6px;
    user-select: none;
}
.logo-text span {
    display: inline-block;
    animation-duration: 3s;
    animation-iteration-count: infinite;
    animation-direction: alternate;
    transition: color 0.3s ease;
}
.logo-text .es {
    color: #FF9F1C;
    animation-name: colorPulseOrange;
}
.logo-text .teh,
.logo-text .legenda {
    color: var(--primary-color);
    animation-name: colorPulseGreen;
}
@keyframes colorPulseOrange {
    0% { color: #FF9F1C; }
    50% { color: #FFB84D; }
    100% { color: #FF9F1C; }
}
@keyframes colorPulseGreen {
    0% { color: var(--primary-color); }
    50% { color: #4CAF50; }
    100% { color: var(--primary-color); }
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
    position: relative;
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
/* Main content */
main.akun-container {
    background: var(--primary-color);
    padding: 25px 25px 30px;
    border-radius: 20px;
    box-shadow: var(--shadow);
    width: 100%;
    max-width: 480px;
    margin: 80px auto 40px; /* margin atas diperkecil */
    position: relative;
    z-index: 1;
    animation: fadeInUp 0.8s ease forwards;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 25px;
    color: var(--white);
}
/* Background warna-warni animasi untuk user-info */
.user-info {
    width: 100%;
    font-size: 1rem;
    line-height: 1.6;
    color: var(--white);
    user-select: text;
    background: linear-gradient(270deg, #FF9F1C, #2E8B57, #7FB685, #FFB84D);
    background-size: 800% 800%;
    padding: 20px 25px;
    border-radius: 15px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
    animation: gradientShift 20s ease infinite;
}
.user-info p {
    margin-bottom: 12px;
    text-shadow: 0 0 3px rgba(0,0,0,0.4);
}
.user-info strong {
    color: var(--accent-color);
    text-shadow: 0 0 4px rgba(0,0,0,0.6);
}
h1#akun-title {
    font-family: 'Playfair Display', serif;
    font-weight: 700;
    font-size: 2rem;
    margin-bottom: 10px;
    text-align: center;
    user-select: none;
    color: var(--white);
    text-shadow: 0 0 8px rgba(0,0,0,0.5);
}
.profile-pic {
    width: 130px;
    height: 130px;
    border-radius: 50%;
    object-fit: cover;
    box-shadow: 0 6px 20px rgba(0,0,0,0.5);
    border: 4px solid var(--accent-color);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    cursor: default;
}
.profile-pic:hover,
.profile-pic:focus {
    transform: scale(1.05);
    box-shadow: 0 8px 25px rgba(255, 159, 28, 0.7);
    outline: none;
}
form {
    width: 100%;
    display: flex;
    flex-direction: column;
    gap: 20px;
}
label {
    font-weight: 600;
    margin-bottom: 6px;
    display: block;
    color: var(--white);
    user-select: none;
    text-shadow: 0 0 3px rgba(0,0,0,0.5);
}
input[type="text"],
textarea {
    padding: 12px 16px;
    border: 2px solid var(--accent-color);
    border-radius: 50px;
    font-size: 1rem;
    font-family: 'Poppins', sans-serif;
    transition: border-color 0.3s ease, box-shadow 0.3s ease;
    width: 100%;
    resize: vertical;
    color: var(--text-color);
    background: var(--white);
    box-shadow: inset 0 2px 5px rgba(0,0,0,0.05);
}
input[type="text"]:focus,
textarea:focus {
    outline: none;
    border-color: var(--primary-light);
    box-shadow: 0 0 10px var(--primary-light);
    background: var(--background-light);
}
textarea {
    min-height: 90px;
}
.btn-update {
    background: var(--accent-color);
    color: var(--white);
    padding: 14px 0;
    border: none;
    border-radius: 50px;
    font-weight: 700;
    font-size: 1.1rem;
    cursor: pointer;
    transition: var(--transition);
    box-shadow: 0 6px 18px rgba(255, 159, 28, 0.5);
    user-select: none;
    width: 100%;
    max-width: 260px;
    align-self: center;
    text-align: center;
}
.btn-update:hover,
.btn-update:focus {
    background: var(--accent-dark);
    box-shadow: 0 10px 25px rgba(255, 159, 28, 0.7);
    transform: translateY(-3px);
    outline: none;
}
.btn-logout {
    background: linear-gradient(to right, #d32f2f, #f44336);
    color: var(--white);
    padding: 14px 0;
    border: none;
    border-radius: 50px;
    font-weight: 700;
    font-size: 1.1rem;
    cursor: pointer;
    transition: var(--transition);
    box-shadow: 0 6px 18px rgba(211, 47, 47, 0.4);
    width: 100%;
    max-width: 260px;
    margin-top: 20px;
    text-align: center;
    display: inline-block;
    text-decoration: none;
    user-select: none;
    align-self: center;
}
.btn-logout:hover,
.btn-logout:focus {
    background: linear-gradient(to right, #b71c1c, #d32f2f);
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(183, 28, 28, 0.6);
    outline: none;
}
.message {
    padding: 14px 18px;
    border-radius: 12px;
    margin-bottom: 20px;
    font-weight: 600;
    text-align: center;
    user-select: none;
    font-size: 1rem;
    width: 100%;
    max-width: 480px;
    align-self: center;
}
.error-message {
    background: #f8d7da;
    color: #842029;
    border: 1px solid #f5c2c7;
    box-shadow: 0 0 8px rgba(216, 72, 72, 0.3);
}
.success-message {
    background: #d1e7dd;
    color: #0f5132;
    border: 1px solid #badbcc;
    box-shadow: 0 0 8px rgba(72, 168, 72, 0.3);
}
/* Cart icon and count styling */
.cart-icon {
    background: var(--accent-color);
    width: 45px;
    height: 45px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-left: 20px;
    box-shadow: 0 4px 10px rgba(255, 159, 28, 0.4);
    color: var(--white);
    position: relative;
    cursor: pointer;
    text-decoration: none;
}
.cart-icon .cart-count {
    position: absolute;
    top: -6px;
    right: -6px;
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
    box-shadow: 0 0 4px rgba(0,0,0,0.2);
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
    main.akun-container {
        margin: 80px auto 40px;
        padding: 25px 20px 30px;
        max-width: 440px;
    }
}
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
        padding: 25px 20px;
        gap: 25px;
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
        padding: 12px 18px;
        font-size: 1.15rem;
        display: block;
        color: var(--white);
    }
    .header-actions {
        margin-left: 10px;
    }
    .hamburger {
        display: flex;
    }
    main.akun-container {
        margin: 70px 15px 30px;
        max-width: 100%;
        padding: 25px 20px 30px;
        border-radius: 15px;
    }
    .cart-icon {
        width: 40px;
        height: 40px;
        margin-left: 15px;
    }
    .cart-icon .cart-count {
        width: 18px;
        height: 18px;
        font-size: 11px;
        top: -5px;
        right: -5px;
    }
}
@media (max-width: 480px) {
    h1#akun-title {
        font-size: 2rem;
    }
    .btn-update,
    .btn-logout {
        font-size: 1rem;
        padding: 12px 0;
    }
    input[type="text"],
    textarea {
        font-size: 0.95rem;
        padding: 10px 14px;
    }
    .cart-icon {
        width: 36px;
        height: 36px;
        margin-left: 12px;
    }
    .cart-icon .cart-count {
        width: 16px;
        height: 16px;
        font-size: 10px;
        top: -4px;
        right: -4px;
    }
}
</style>
</head>
<body>
    <!-- Header & Navigation -->
    <header id="header">
        <div class="container">
            <nav class="navbar" role="navigation" aria-label="Primary Navigation">
                <a href="../index.php" class="logo" aria-label="Beranda EsTehLegenda">
                    <div class="logo-img" aria-hidden="true">
                        <i class="fas fa-mug-hot"></i>
                    </div>
                    <div class="logo-text" aria-label="Es Teh Legenda">
                        <span class="es">Es</span> 
                        <span class="teh">Teh</span> 
                        <span class="legenda">Legenda</span>
                    </div>
                </a>

                <button class="hamburger" aria-label="Toggle menu" aria-expanded="false" aria-controls="primary-menu">
                    <div></div>
                    <div></div>
                    <div></div>
                </button>
                
                <ul class="nav-links" id="primary-menu" role="menubar">
                    <li role="none"><a href="../index.php" role="menuitem" tabindex="0">Beranda</a></li>
                    <li role="none"><a href="menu.php" role="menuitem" tabindex="0">Menu</a></li>
                    <li role="none"><a href="contact.php" role="menuitem" tabindex="0">Kontak</a></li>
                    <li role="none"><a href="akun.php" role="menuitem" tabindex="0" class="active">Profil</a></li>
                    <li role="none"><a href="logout.php" role="menuitem" tabindex="0" class="btn-logout" style="padding: 10px 15px; border-radius: 30px; text-align: center;">Logout</a></li>
                </ul>
                
                <div class="header-actions">
                    <a href="cart.php" class="cart-icon" aria-label="Keranjang Belanja" role="button" tabindex="0">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="cart-count" aria-live="polite" aria-atomic="true">0</span>
                    </a>
                </div>
            </nav>
        </div>
    </header>

    <main class="akun-container" role="main" aria-labelledby="akun-title">
        <h1 id="akun-title">Akun Anda</h1>

        <?php if ($error_msg): ?>
            <div class="message error-message" role="alert" aria-live="assertive"><?= htmlspecialchars($error_msg) ?></div>
        <?php endif; ?>
        <?php if ($success_msg): ?>
            <div class="message success-message" role="alert" aria-live="polite"><?= htmlspecialchars($success_msg) ?></div>
        <?php endif; ?>

        <img src="../uploads/<?= htmlspecialchars($user['photo']) ?>" alt="Foto Profil" class="profile-pic" tabindex="0" />

        <div class="user-info">
            <p><strong>Nama:</strong> <?= htmlspecialchars($user['name']) ?></p>
            <p><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></p>
            <p><strong>Nomor Telepon:</strong> <?= htmlspecialchars($user['phone']) ?></p>
            <p><strong>Alamat:</strong> <?= nl2br(htmlspecialchars($user['address'])) ?></p>
        </div>

        <form method="POST" novalidate>
            <label for="name">Nama Lengkap</label>
            <input type="text" id="name" name="name" value="<?= htmlspecialchars($user['name']) ?>" required aria-required="true" />

            <label for="address">Alamat Lengkap</label>
            <textarea id="address" name="address" required aria-required="true"><?= htmlspecialchars($user['address']) ?></textarea>

            <button type="submit" name="update" class="btn-update" aria-label="Perbarui data akun">Perbarui</button>
        </form>

        <a href="logout.php" class="btn-logout" aria-label="Logout dari akun">Logout</a>
    </main>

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

        // Close menu when clicking a nav link (mobile)
        document.querySelectorAll('.nav-links a').forEach(link => {
            link.addEventListener('click', () => {
                if (navLinks.classList.contains('open')) {
                    navLinks.classList.remove('open');
                    hamburger.classList.remove('open');
                    hamburger.setAttribute('aria-expanded', false);
                }
            });
        });

        // Change header style on scroll
        window.addEventListener('scroll', () => {
            const header = document.getElementById('header');
            if (window.scrollY > 50) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
        });
    </script>
</body>
</html>