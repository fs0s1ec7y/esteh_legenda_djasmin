<?php
session_start();
include('../config/config.php');

$cart = $_SESSION['cart'] ?? [];
$cartCount = array_sum(array_column($cart, 'qty'));

$totalPrice = 0;
foreach ($cart as $item) {
    $totalPrice += ($item['price'] ?? 0) * ($item['qty'] ?? 0);
}

$error_message = '';
$checkoutSuccess = false;
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_pemesan = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $catatan = trim($_POST['catatan'] ?? '');
    $metode_pembayaran = $_POST['metode_pembayaran'] ?? 'Transfer Bank';

    if (empty($nama_pemesan) || empty($email) || empty($no_hp) || empty($alamat)) {
        $error_message = "Harap lengkapi semua kolom yang wajib diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Email tidak valid.";
    } elseif (empty($cart)) {
        $error_message = "Keranjang belanja Anda kosong.";
    } else {
        try {
            $order_ids = [];

            foreach ($cart as $product_id => $item) {
                $jumlah = (int)$item['qty'];
                $total_harga = $jumlah * $item['price'];

                $query = "INSERT INTO pemesanan (
                    nama_pemesan, 
                    email, 
                    no_hp, 
                    alamat, 
                    catatan, 
                    produk, 
                    nama_produk, 
                    jumlah, 
                    harga_satuan, 
                    total_harga,
                    status_pesanan,
                    metode_pembayaran,
                    tanggal_pemesanan
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

                $status_pesanan = 'Menunggu Konfirmasi';

                $stmt = $conn->prepare($query);
                if (!$stmt) {
                    throw new Exception("Gagal menyiapkan query: " . $conn->error);
                }
                $stmt->bind_param(
                    "sssssssiisss",
                    $nama_pemesan,
                    $email,
                    $no_hp,
                    $alamat,
                    $catatan,
                    $product_id,
                    $item['name'],
                    $jumlah,
                    $item['price'],
                    $total_harga,
                    $status_pesanan,
                    $metode_pembayaran
                );

                if ($stmt->execute()) {
                    $order_ids[] = $stmt->insert_id;
                } else {
                    $error_message = "Gagal menyimpan pesanan: " . $stmt->error;
                    $stmt->close();
                    break;
                }
                $stmt->close();
            }

            if (empty($error_message) && !empty($order_ids)) {
                $total_pendapatan = 0;
                foreach ($cart as $item) {
                    $total_pendapatan += $item['price'] * $item['qty'];
                }
                $total_pendapatan += 10000;

                $update_query = "UPDATE pendapatan SET total = total + ? WHERE id = 1";
                $update_stmt = $conn->prepare($update_query);
                if ($update_stmt) {
                    $update_stmt->bind_param("i", $total_pendapatan);
                    $update_stmt->execute();
                    $update_stmt->close();
                }

                unset($_SESSION['cart']);
                $checkoutSuccess = true;
            }
        } catch (Exception $e) {
            $error_message = "Terjadi kesalahan: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Checkout - EsTehLegenda</title>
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
            --card-bg: rgba(255, 255, 255, 0.95);
            --white: #FFFFFF;
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            --transition: all 0.3s ease;
        }
        * {
            margin: 0; padding: 0; box-sizing: border-box;
        }
        body {
            font-family: 'Poppins', sans-serif;
            color: var(--text-color);
            line-height: 1.6;
            overflow-x: hidden;
            background: var(--background-gradient);
            padding-top: 80px;
        }
        a {
            text-decoration: none;
            color: var(--primary-color);
        }
        a:hover {
            color: var(--accent-color);
        }
        .container {
            width: 90%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px 60px;
        }
        header {
            background: rgba(46, 139, 87, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: var(--shadow);
            position: fixed;
            top: 0; left: 0; width: 100%;
            z-index: 1000;
            transition: var(--transition);
        }
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 0;
            max-width: 1200px;
            margin: 0 auto;
        }
        .logo {
            display: flex;
            align-items: center;
            text-decoration: none;
        }
        .logo-img {
            width: 50px; height: 50px;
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
        .logo-text .es { color: #FF9F1C; animation-name: colorPulseOrange; }
        .logo-text .teh, .logo-text .legenda { color: #2E8B57; animation-name: colorPulseGreen; }
        @keyframes colorPulseOrange {
            0% { color: #FF9F1C; }
            50% { color: #FFB84D; }
            100% { color: #FF9F1C; }
        }
        @keyframes colorPulseGreen {
            0% { color: #2E8B57; }
            50% { color: #4CAF50; }
            100% { color: #2E8B57; }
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
        /* Checkout Content */
        .checkout-content {
            padding: 160px 0 100px;
            background: var(--background-gradient);
            color: var(--white);
            position: relative;
            overflow: hidden;
            text-align: center;
        }
        .page-title {
            font-size: 3.5rem;
            margin-bottom: 20px;
            animation: blinkPrimary 2s infinite alternate;
            text-shadow: 0 0 10px var(--primary-color);
            font-weight: 700;
            user-select: none;
        }
        .page-subtitle {
            font-size: 1.25rem;
            margin-bottom: 40px;
            opacity: 0.9;
            animation: fadeInUp 1s ease 0.2s;
            animation-fill-mode: both;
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
        @keyframes blinkPrimary {
            0%, 100% {
                opacity: 1;
                text-shadow: 0 0 10px var(--primary-color);
            }
            50% {
                opacity: 0.5;
                text-shadow: none;
            }
        }
        .checkout-wrapper {
            display: flex;
            gap: 40px;
            flex-wrap: wrap;
            justify-content: center;
            background: var(--card-bg);
            border-radius: 20px;
            padding: 40px;
            margin: -80px auto 60px;
            position: relative;
            z-index: 2;
            box-shadow: var(--shadow);
            max-width: 1200px;
            animation: fadeInScale 0.8s ease forwards;
            opacity: 0;
        }
        @keyframes fadeInScale {
            0% {
                opacity: 0;
                transform: scale(0.95) translateY(20px);
            }
            100% {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }
        .cart-summary {
            background: var(--card-bg);
            border-radius: 15px;
            box-shadow: var(--shadow);
            padding: 30px 35px;
            flex: 1 1 400px;
            max-width: 600px;
            border-top: 5px solid var(--accent-color);
            transition: box-shadow 0.3s ease;
            position: sticky;
            top: 100px;
        }
        .cart-summary:hover {
            box-shadow: 0 15px 30px rgba(255, 159, 28, 0.3);
        }
        .cart-summary h2 {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            color: var(--accent-color);
            margin-bottom: 25px;
            border-bottom: 3px solid var(--primary-color);
            padding-bottom: 8px;
            letter-spacing: 1px;
            text-transform: uppercase;
            user-select: none;
        }
        .cart-items {
            max-height: 400px;
            overflow-y: auto;
            margin-bottom: 25px;
            scrollbar-width: thin;
            scrollbar-color: var(--accent-color) transparent;
        }
        .cart-items::-webkit-scrollbar {
            width: 8px;
        }
        .cart-items::-webkit-scrollbar-thumb {
            background-color: var(--accent-color);
            border-radius: 10px;
        }
        .cart-item {
            display: flex;
            gap: 20px;
            margin-bottom: 18px;
            border-bottom: 1px solid var(--background-light);
            padding-bottom: 15px;
            border-radius: 12px;
            background: var(--white);
            box-shadow: 0 4px 10px rgba(255, 159, 28, 0.15);
        }
        .cart-item img {
            width: 90px;
            height: 90px;
            object-fit: cover;
            border-radius: 12px;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(255, 159, 28, 0.25);
            transition: transform 0.3s ease;
        }
        .cart-item:hover img {
            transform: scale(1.1);
        }
        .cart-item-info {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .cart-item-name {
            font-weight: 700;
            font-size: 1.2rem;
            margin-bottom: 6px;
            color: var(--text-color);
        }
        .cart-item-qty-price {
            font-size: 1rem;
            color: var(--accent-dark);
            font-weight: 600;
        }
        .cart-total {
            font-weight: 800;
            font-size: 2rem;
            text-align: right;
            margin-top: 30px;
            color: var(--accent-color);
            padding-top: 20px;
            border-top: 3px solid var(--primary-color);
            user-select: none;
        }
        .checkout-form {
            background: var(--card-bg);
            border-radius: 15px;
            box-shadow: var(--shadow);
            padding: 35px 40px;
            flex: 1 1 400px;
            max-width: 600px;
            border-top: 5px solid var(--primary-color);
            transition: box-shadow 0.3s ease;
        }
        .checkout-form:hover {
            box-shadow: 0 15px 30px rgba(46, 139, 87, 0.3);
        }
        .checkout-form h2 {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 25px;
            border-bottom: 3px solid var(--accent-color);
            padding-bottom: 8px;
            letter-spacing: 1px;
            text-transform: uppercase;
            user-select: none;
        }
        .checkout-form label {
            display: block;
            margin-bottom: 8px;
            font-weight: 700;
            color: var(--text-color);
            letter-spacing: 0.03em;
        }
        .checkout-form input,
        .checkout-form textarea,
        .checkout-form select {
            width: 100%;
            padding: 14px 18px;
            margin-bottom: 25px;
            border-radius: 50px;
            border: 2px solid var(--primary-light);
            font-size: 1.1rem;
            font-family: 'Poppins', sans-serif;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
            box-shadow: inset 0 2px 5px rgba(0,0,0,0.05);
        }
        .checkout-form input:focus,
        .checkout-form textarea:focus,
        .checkout-form select:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 12px var(--accent-color);
        }
        .checkout-form textarea {
            resize: vertical;
            min-height: 100px;
            border-radius: 20px;
            font-size: 1rem;
        }
        .checkout-form button {
            background: var(--accent-color);
            color: var(--white);
            border: none;
            padding: 16px 0;
            width: 100%;
            border-radius: 50px;
            font-weight: 800;
            font-size: 1.3rem;
            cursor: pointer;
            transition: background-color 0.3s ease, box-shadow 0.3s ease, transform 0.3s ease;
            box-shadow: 0 6px 20px rgba(255, 159, 28, 0.5);
            user-select: none;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
        }
        .checkout-form button:hover {
            background: var(--accent-dark);
            box-shadow: 0 10px 30px rgba(230, 126, 0, 0.7);
            transform: translateY(-3px);
        }
        /* Success and error messages */
        .success-message, .error-messages {
            max-width: 600px;
            margin: 40px auto;
            padding: 30px 20px;
            border-radius: 15px;
            font-weight: 600;
            text-align: center;
            user-select: none;
        }
        .success-message {
            background: #d1e7dd;
            color: #0f5132;
            border-left: 4px solid #198754;
        }
        .error-messages {
            background: #f8d7da;
            color: #842029;
            border-left: 4px solid #dc3545;
        }
        .success-message i, .error-messages i {
            font-size: 2rem;
            margin-bottom: 15px;
            display: block;
        }
        /* Footer */
        footer {
            background: linear-gradient(to right, var(--primary-dark) 0%, var(--primary-color) 100%);
            color: var(--white);
            padding: 60px 0 30px;
            margin-top: 60px;
            user-select: none;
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
            background : var(--accent-color);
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
        }
        /* Responsive */
        @media (max-width: 992px) {
            .checkout-wrapper {
                flex-direction: column;
                padding: 20px;
                margin: -60px auto 40px;
            }
            .cart-summary, .checkout-form {
                max-width: 100%;
                position: static;
                top: auto;
            }
            .footer-container {
                grid-template-columns: repeat(2, 1fr);
                text-align: center;
            }
        }
        @media (max-width: 576px) {
            .page-title {
                font-size: 2.2rem;
            }
            .checkout-form input,
            .checkout-form textarea,
            .checkout-form select {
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

    <!-- Checkout Hero Section -->
    <section class="checkout-content" id="checkout-hero">
        <div class="container">
            <h1 class="page-title">Checkout Pesanan</h1>
            <p class="page-subtitle">Selesaikan pembelian Anda dengan mengisi data pengiriman di bawah ini</p>
        </div>
    </section>

    <div class="container">
        <?php if ($checkoutSuccess): ?>
            <div class="success-message" role="alert">
                <i class="fas fa-check-circle"></i> 
                <h3>Pemesanan Berhasil!</h3>
                <p>Terima kasih telah berbelanja di EsTehLegenda. Pesanan Anda sedang diproses.</p>
                <p><a href="../index.php" class="btn btn-primary" style="margin-top: 20px; display:inline-block; background:var(--primary-color); color:#fff; padding:12px 30px; border-radius:50px; font-weight:600; text-decoration:none;">Kembali ke Beranda</a></p>
            </div>
        <?php else: ?>
            <?php if (!empty($error_message)): ?>
                <div class="error-messages" role="alert">
                    <p><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error_message) ?></p>
                </div>
            <?php endif; ?>

            <div class="checkout-wrapper">
                <!-- Ringkasan Pesanan -->
                <div class="cart-summary" aria-label="Ringkasan Pesanan">
                    <h2>Ringkasan Pesanan</h2>
                    <?php if (!empty($cart)): ?>
                        <div class="cart-items" tabindex="0">
                            <?php foreach ($cart as $item): ?>
                            <div class="cart-item">
                                <img src="../assets/img/<?= htmlspecialchars($item['gambar'] ?? 'placeholder.png') ?>" 
                                     alt="Gambar produk <?= htmlspecialchars($item['name'] ?? '') ?>" 
                                     onerror="this.src='https://placehold.co/80x80?text=No+Image'" 
                                     loading="lazy" />
                                <div class="cart-item-info">
                                    <div class="cart-item-name"><?= htmlspecialchars($item['name'] ?? '') ?></div>
                                    <div class="cart-item-qty-price">
                                        <?= htmlspecialchars($item['qty']) ?> x Rp <?= number_format($item['price'], 0, ',', '.') ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="cart-total" aria-live="polite">
                            Total: Rp <?= number_format($totalPrice, 0, ',', '.') ?>
                        </div>
                    <?php else: ?>
                        <p>Keranjang belanja Anda kosong.</p>
                    <?php endif; ?>
                </div>

                <!-- Form Data Pengiriman -->
                <div class="checkout-form">
                    <h2>Data Pengiriman</h2>
                    <form method="post" action="checkout.php" novalidate>
                        <label for="nama">Nama Lengkap *</label>
                        <input type="text" id="nama" name="nama" value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>" required autocomplete="name" />

                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autocomplete="email" />

                        <label for="no_hp">Nomor Telepon *</label>
                        <input type="tel" id="no_hp" name="no_hp" value="<?= htmlspecialchars($_POST['no_hp'] ?? '') ?>" required autocomplete="tel" />

                        <label for="alamat">Alamat Lengkap *</label>
                        <textarea id="alamat" name="alamat" required autocomplete="street-address"><?= htmlspecialchars($_POST['alamat'] ?? '') ?></textarea>

                        <label for="catatan">Catatan (Opsional)</label>
                        <textarea id="catatan" name="catatan" placeholder="Contoh: Kurang manis, tambah es, dll"><?= htmlspecialchars($_POST['catatan'] ?? '') ?></textarea>

                        <label for="metode_pembayaran">Metode Pembayaran *</label>
                        <select id="metode_pembayaran" name="metode_pembayaran" required>
                            <option value="Transfer Bank" <?= (($_POST['metode_pembayaran'] ?? '') == 'Transfer Bank') ? 'selected' : '' ?>>Transfer Bank</option>
                            <option value="QRIS" <?= (($_POST['metode_pembayaran'] ?? '') == 'QRIS') ? 'selected' : '' ?>>QRIS</option>
                            <option value="Tunai saat Antar" <?= (($_POST['metode_pembayaran'] ?? '') == 'Tunai saat Antar') ? 'selected' : '' ?>>Tunai saat Antar</option>
                        </select>

                        <button type="submit" aria-label="Konfirmasi Pemesanan">
                            <i class="fas fa-check-circle" style="margin-right: 8px;"></i> Konfirmasi Pemesanan
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer>
        <div class="footer-container">
            <div class="footer-col">
                <h3>EsTehLegenda</h3>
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
                    <li><a href="contact.php">Kontak</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h3>Newsletter</h3>
                <form class="newsletter-form" action="subscribe.php" method="post" aria-label="Form berlangganan newsletter">
                    <input type="email" name="email" class="newsletter-input" placeholder="Masukkan email Anda" required aria-required="true" aria-label="Email" />
                    <button type="submit" class="btn btn-primary" aria-label="Berlangganan newsletter">Berlangganan</button>
                </form>
            </div>
        </div>
        <div class="footer-bottom">
            &copy; <?= date('Y') ?> EsTehLegenda. Semua hak cipta dilindungi.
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

        // Header scroll effect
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