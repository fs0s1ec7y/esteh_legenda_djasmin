<?php
session_start();
include('../config/config.php'); // Koneksi database

// Tangani penambahan produk ke keranjang
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'], $_POST['quantity'])) {
    $product_id = (int)$_POST['product_id'];
    $quantity = max(1, (int)$_POST['quantity']);

    // Ambil data produk dari database
    $query = "SELECT id, nama_produk, harga, gambar, stok FROM products WHERE id = $product_id LIMIT 1";
    $result = mysqli_query($conn, $query);

    if ($result && mysqli_num_rows($result) > 0) {
        $product = mysqli_fetch_assoc($result);

        // Batasi quantity sesuai stok
        if ($product['stok'] < $quantity) {
            $quantity = $product['stok'];
        }

        // Inisialisasi keranjang jika belum ada
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        // Jika produk sudah ada di keranjang, tambahkan quantity
        if (isset($_SESSION['cart'][$product_id])) {
            $_SESSION['cart'][$product_id]['qty'] += $quantity;
            if ($_SESSION['cart'][$product_id]['qty'] > $product['stok']) {
                $_SESSION['cart'][$product_id]['qty'] = $product['stok'];
            }
        } else {
            // Tambahkan produk baru ke keranjang
            $_SESSION['cart'][$product_id] = [
                'name' => $product['nama_produk'],
                'price' => $product['harga'],
                'gambar' => $product['gambar'], // simpan nama file gambar saja
                'qty' => $quantity
            ];
        }
    }

    // Redirect ke halaman keranjang setelah tambah produk
    header('Location: cart.php');
    exit;
}

// Handle quantity changes
if (isset($_POST['update_cart']) && isset($_POST['qty']) && is_array($_POST['qty'])) {
    foreach ($_POST['qty'] as $product_id => $qty) {
        $product_id = (int)$product_id;
        $qty = (int)$qty;
        if ($qty > 0) {
            // Validasi stok dari database
            $result = mysqli_query($conn, "SELECT stok FROM products WHERE id = $product_id");
            $row = mysqli_fetch_assoc($result);
            if ($row && $qty <= $row['stok']) {
                $_SESSION['cart'][$product_id]['qty'] = $qty;
            } else {
                $_SESSION['cart'][$product_id]['qty'] = $row['stok'];
            }
        } else {
            unset($_SESSION['cart'][$product_id]);
        }
    }
    header('Location: cart.php');
    exit;
}

// Handle item removal
if (isset($_POST['remove_item'])) {
    $product_id = (int)$_POST['remove_item'];
    if (isset($_SESSION['cart'][$product_id])) {
        unset($_SESSION['cart'][$product_id]);
    }
    header('Location: cart.php');
    exit;
}

// Ambil data keranjang dari session
$cartItems = $_SESSION['cart'] ?? [];
$productIds = array_keys($cartItems);

$productsInCart = [];
if (!empty($productIds)) {
    // Ambil data produk dari DB untuk memastikan data terbaru (harga, gambar, nama)
    $idsString = implode(',', array_map('intval', $productIds));
    $query = "SELECT id, nama_produk, harga, gambar FROM products WHERE id IN ($idsString)";
    $result = mysqli_query($conn, $query);
    while ($row = mysqli_fetch_assoc($result)) {
        $productsInCart[$row['id']] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Keranjang Belanja - Es Teh Legenda</title>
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
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Poppins', sans-serif;
            color: var(--text-color);
            background: var(--background-gradient);
            line-height: 1.6;
            overflow-x: hidden;
        }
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
            padding: 20px 15px;
            max-width: 1200px;
            margin: 0 auto;
        }
        .logo {
            display: flex;
            align-items: center;
            text-decoration: none;
            gap: 15px;
        }
        .logo-img {
            width: 50px;
            height: 50px;
            background: var(--accent-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-size: 24px;
            box-shadow: 0 4px 10px rgba(255, 159, 28, 0.4);
        }
        .logo-text {
            font-size: 24px;
            font-weight: 700;
            color: var(--white);
        }
        .btn-back {
            background: var(--white);
            color: var(--primary-color);
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 50px;
            text-decoration: none;
            box-shadow: 0 4px 10px rgba(46, 139, 87, 0.3);
            transition: background-color 0.3s ease, color 0.3s ease;
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 1rem;
        }
        .btn-back:hover {
            background: var(--primary-color);
            color: var(--white);
            box-shadow: 0 6px 15px rgba(46, 139, 87, 0.6);
        }
        .header-actions {
            color: var(--white);
            font-weight: 600;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        main {
            max-width: 1200px;
            margin: 100px auto 60px;
            padding: 0 15px;
            animation: fadeInUp 0.8s ease forwards;
            opacity: 0;
        }
        .page-title {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            font-size: 2.8rem;
            margin-bottom: 40px;
            text-align: center;
            user-select: none;
            display: inline-block;
        }
        .page-title .keranjang {
            color: var(--accent-color);
            animation: blinkKeranjang 2s infinite alternate;
            text-shadow: 0 0 8px var(--accent-color);
        }
        .page-title .belanja {
            color: var(--primary-color);
            animation: blinkBelanja 2s infinite alternate;
            text-shadow: 0 0 8px var(--primary-color);
        }
        @keyframes blinkKeranjang {
            0%, 100% {
                opacity: 1;
                text-shadow: 0 0 8px var(--accent-color);
            }
            50% {
                opacity: 0.3;
                text-shadow: none;
            }
        }
        @keyframes blinkBelanja {
            0%, 100% {
                opacity: 0.3;
                text-shadow: none;
            }
            50% {
                opacity: 1;
                text-shadow: 0 0 8px var(--primary-color);
            }
        }
        .cart-container {
            display: flex;
            flex-wrap: wrap;
            gap: 30px;
        }
        .cart-items {
            flex: 2 1 600px;
            background: var(--card-bg);
            border-radius: 15px;
            box-shadow: var(--shadow);
            padding: 25px;
            animation: fadeInUp 0.8s ease forwards;
            opacity: 0;
            animation-delay: 0.2s;
        }
        .cart-item {
            display: flex;
            gap: 20px;
            padding: 15px 0;
            border-bottom: 1px solid #ddd;
            align-items: center;
            transition: background-color 0.3s ease;
            border-radius: 12px;
            background: var(--white);
            color: var(--text-color);
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }
        .cart-item:hover {
            background: var(--background-light);
            box-shadow: 0 6px 20px rgba(0,0,0,0.1);
        }
        .cart-item:last-child {
            border-bottom: none;
        }
        .cart-item img {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 12px;
            flex-shrink: 0;
            transition: transform 0.3s ease;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        .cart-item:hover img {
            transform: scale(1.05);
        }
        .item-details {
            flex-grow: 1;
        }
        .item-name {
            font-weight: 700;
            font-size: 1.3rem;
            margin-bottom: 6px;
            color: var(--text-color);
        }
        .item-price {
            color: var(--accent-color);
            font-weight: 700;
            margin-bottom: 8px;
        }
        label[for^="qty_"] {
            display: block;
            margin-bottom: 4px;
            font-weight: 600;
            color: var(--text-color);
        }
        .item-qty {
            width: 60px;
            padding: 6px 8px;
            border: 1.5px solid var(--accent-color);
            border-radius: 50px;
            font-size: 1rem;
            text-align: center;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
            font-weight: 600;
            color: var(--text-color);
            font-family: 'Poppins', sans-serif;
        }
        .item-qty:focus {
            border-color: var(--accent-dark);
            outline: none;
            box-shadow: 0 0 8px var(--accent-dark);
        }
        .remove-btn {
            background: var(--accent-color);
            border: none;
            color: var(--white);
            cursor: pointer;
            font-size: 1.4rem;
            border-radius: 50%;
            width: 38px;
            height: 38px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background-color 0.3s ease, transform 0.3s ease;
            box-shadow: 0 4px 10px rgba(230, 126, 0, 0.5);
        }
        .remove-btn:hover {
            background: var(--accent-dark);
            transform: scale(1.1);
            box-shadow: 0 6px 15px rgba(230, 126, 0, 0.7);
        }
        .cart-actions {
            margin-top: 20px;
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
        }
        .btn-update {
            background: var(--primary-color);
            color: var(--white);
            border: none;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            box-shadow: 0 4px 15px rgba(46, 139, 87, 0.4);
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 1rem;
        }
        .btn-update:hover {
            background: var(--primary-dark);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(46, 139, 87, 0.6);
        }
        .btn-continue {
            background: transparent;
            color: var(--primary-color);
            border: 2px solid var(--primary-color);
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: var(--transition);
            font-size: 1rem;
        }
        .btn-continue:hover {
            background: var(--primary-color);
            color: var(--white);
            box-shadow: 0 4px 15px rgba(46, 139, 87, 0.4);
        }
        .order-summary {
            flex: 1 1 300px;
            background: var(--card-bg);
            border-radius: 15px;
            box-shadow: var(--shadow);
            padding: 25px;
            height: fit-content;
            position: sticky;
            top: 100px;
            animation: fadeInUp 0.8s ease forwards;
            opacity: 0;
            animation-delay: 0.4s;
        }
        .order-summary h2 {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            font-size: 1.8rem;
            color: var(--primary-color);
            margin-bottom: 25px;
            border-bottom: 2px solid var(--accent-color);
            padding-bottom: 8px;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            font-weight: 600;
            color: var(--text-color);
        }
        .summary-total {
            font-size: 1.4rem;
            color: var(--primary-color);
            font-weight: 700;
            border-top: 2px solid var(--accent-color);
            padding-top: 12px;
            margin-top: 15px;
        }
        .btn-checkout {
            background: var(--accent-color);
            color: var(--white);
            border: none;
            padding: 14px 0;
            width: 100%;
            border-radius: 50px;
            font-weight: 700;
            font-size: 1.1rem;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            box-shadow: 0 4px 15px rgba(255, 159, 28, 0.4);
            text-decoration: none;
            text-align: center;
        }
        .btn-checkout:hover {
            background: var(--accent-dark);
            box-shadow: 0 8px 20px rgba(255, 159, 28, 0.5);
            transform: translateY(-3px);
        }
        .empty-cart {
            text-align: center;
            padding: 60px 20px;
            background: var(--card-bg);
            border-radius: 15px;
            box-shadow: var(--shadow);
            color: var(--text-light);
            animation: fadeInUp 0.8s ease forwards;
            opacity: 0;
        }
        .empty-cart i {
            font-size: 5rem;
            margin-bottom: 20px;
            color: var(--accent-color);
            text-shadow: 0 2px 8px rgba(0,0,0,0.3);
        }
        .empty-cart h3 {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            font-size: 2rem;
            margin-bottom: 10px;
        }
        .empty-cart p {
            font-size: 1.1rem;
            margin-bottom: 20px;
        }
        .empty-cart a {
            display: inline-block;
            background: var(--primary-color);
            color: var(--white);
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            box-shadow: 0 4px 15px rgba(46, 139, 87, 0.4);
        }
        .empty-cart a:hover {
            background: var(--primary-dark);
            box-shadow: 0 8px 20px rgba(46, 139, 87, 0.5);
        }
        @media (max-width: 768px) {
            .cart-container {
                flex-direction: column;
            }
            .order-summary {
                position: static;
                margin-top: 30px;
            }
            .btn-back {
                font-size: 0.9rem;
                padding: 6px 14px;
            }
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
    </style>
</head>
<body>
    <!-- Header & Navigation -->
    <header id="header">
        <div class="navbar" role="navigation" aria-label="Primary Navigation">
            <a href="../index.php" class="logo" aria-label="Beranda TehSegar">
                <div class="logo-img" aria-hidden="true">
                    <i class="fas fa-mug-hot"></i>
                </div>
                <div class="logo-text">Es Teh Legenda</div>
            </a>
            <div style="display: flex; align-items: center; gap: 15px;">
                <a href="menu.php" class="btn-back" aria-label="Kembali ke halaman menu">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
                <div class="header-actions" aria-label="Keranjang Belanja">
                    <i class="fas fa-shopping-cart" aria-hidden="true"></i>
                    <span class="cart-count"><?= array_sum(array_column($cartItems, 'qty')) ?></span>
                </div>
            </div>
        </div>
    </header>

    <main>
        <h1 class="page-title" aria-label="Judul halaman keranjang belanja">
            <span class="keranjang">Keranjang</span> <span class="belanja">Belanja</span>
        </h1>

        <?php if (!empty($cartItems) && !empty($productsInCart)): ?>
        <div class="cart-container">
            <form method="POST" action="cart.php" class="cart-items" aria-label="Daftar produk di keranjang">
                <?php 
                $total = 0;
                foreach ($cartItems as $product_id => $item): 
                    if (!isset($productsInCart[$product_id])) continue;
                    $product = $productsInCart[$product_id];
                    $price = $product['harga'];
                    $qty = $item['qty'];
                    $subtotal = $price * $qty;
                    $total += $subtotal;
                    $imagePath = '../assets/img/' . htmlspecialchars($product['gambar']);
                    if (!file_exists($imagePath)) {
                        $imagePath = 'https://placehold.co/150x150?text=No+Image';
                    }
                ?>
                <div class="cart-item">
                    <img src="<?= $imagePath ?>" alt="<?= htmlspecialchars($product['nama_produk']) ?>" />
                    <div class="item-details">
                        <div class="item-name"><?= htmlspecialchars($product['nama_produk']) ?></div>
                        <div class="item-price">Rp <?= number_format($price, 0, ',', '.') ?></div>
                        <label for="qty_<?= $product_id ?>">Jumlah:</label>
                        <input type="number" id="qty_<?= $product_id ?>" name="qty[<?= $product_id ?>]" min="1" value="<?= $qty ?>" class="item-qty" required />
                    </div>
                    <button type="submit" name="remove_item" value="<?= $product_id ?>" class="remove-btn" aria-label="Hapus <?= htmlspecialchars($product['nama_produk']) ?> dari keranjang" title="Hapus produk">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                </div>
                <?php endforeach; ?>
                <div class="cart-actions">
                    <button type="submit" name="update_cart" class="btn-update" aria-label="Perbarui keranjang">
                        <i class="fas fa-sync-alt" aria-hidden="true"></i> Perbarui Keranjang
                    </button>
                    <a href="../index.php" class="btn-continue" aria-label="Lanjutkan belanja">
                        <i class="fas fa-arrow-left" aria-hidden="true"></i> Lanjutkan Belanja
                    </a>
                </div>
            </form>

            <aside class="order-summary" aria-label="Ringkasan pesanan">
                <h2>Ringkasan Pesanan</h2>
                <div class="summary-row">
                    <span>Subtotal</span>
                    <span>Rp <?= number_format($total, 0, ',', '.') ?></span>
                </div>
                <div class="summary-row">
                    <span>Ongkos Kirim</span>
                    <span>Rp 10.000</span>
                </div>
                <div class="summary-row summary-total">
                    <span>Total</span>
                    <span>Rp <?= number_format($total + 10000, 0, ',', '.') ?></span>
                </div>

                <a href="checkout.php" class="btn-checkout" aria-label="Proses pembayaran">
                    <i class="fas fa-credit-card" aria-hidden="true"></i> Proses Pembayaran
                </a>
            </aside>
        </div>
        <?php else: ?>
        <div class="empty-cart" role="alert" aria-live="polite">
            <i class="fas fa-shopping-cart"></i>
            <h3>Keranjang Anda kosong</h3>
            <p>Silakan tambahkan produk terlebih dahulu.</p>
            <a href="menu.php" aria-label="Belanja sekarang">Belanja Sekarang</a>
        </div>
        <?php endif; ?>
    </main>

    <!-- Footer -->
    <footer style="background: linear-gradient(to right, var(--primary-dark) 0%, var(--primary-color) 100%); color: var(--white); padding: 40px 15px; text-align: center;">
        <p>&copy; <?= date('Y') ?> EsTehLegenda. Semua hak cipta dilindungi.</p>
    </footer>
</body>
</html>