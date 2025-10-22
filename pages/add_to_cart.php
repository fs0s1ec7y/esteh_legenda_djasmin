<?php
session_start();
include('../config/config.php'); // Fix path: dari pages/ ke root config

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ambil data dari $_POST (dari FormData AJAX di menu.php)
    $product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
    $product_name = isset($_POST['product_name']) ? trim($_POST['product_name']) : '';
    $product_price = isset($_POST['product_price']) ? (int)$_POST['product_price'] : 0;
    $product_image = isset($_POST['product_image']) ? trim($_POST['product_image']) : '';
    $qty = isset($_POST['qty']) ? max(1, (int)$_POST['qty']) : 1;

    // Validasi dasar
    if ($product_id <= 0 || empty($product_name) || $product_price <= 0 || empty($product_image)) {
        echo json_encode(['success' => false, 'message' => 'Data produk tidak valid']);
        exit;
    }

    // Cek koneksi DB
    if (!isset($conn) || mysqli_connect_error()) {
        echo json_encode(['success' => false, 'message' => 'Koneksi database gagal']);
        exit;
    }

    // Cek stok di DB
    $stockQuery = mysqli_query($conn, "SELECT stok FROM products WHERE id = $product_id");
    if (!$stockQuery || !($stockRow = mysqli_fetch_assoc($stockQuery))) {
        echo json_encode(['success' => false, 'message' => 'Produk tidak ditemukan']);
        exit;
    }

    $availableStock = (int)$stockRow['stok'];
    if ($availableStock < $qty) {
        echo json_encode(['success' => false, 'message' => "Stok tidak mencukupi! Hanya tersedia {$availableStock} item."]);
        exit;
    }

    // Inisialisasi cart jika belum ada
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    // Cari jika produk sudah ada di cart (berdasarkan id)
    $foundIndex = -1;
    foreach ($_SESSION['cart'] as $index => $item) {
        if (isset($item['id']) && $item['id'] == $product_id) {
            $foundIndex = $index;
            break;
        }
    }

    // Tambah atau update (struktur array numerik)
    if ($foundIndex !== -1) {
        // Update qty jika sudah ada
        $_SESSION['cart'][$foundIndex]['qty'] += $qty;
        // Cek ulang stok setelah update
        if ($_SESSION['cart'][$foundIndex]['qty'] > $availableStock) {
            $_SESSION['cart'][$foundIndex]['qty'] = $availableStock;
        }
    } else {
        // Tambah item baru
        $_SESSION['cart'][] = [
            'id' => $product_id,
            'name' => $product_name,
            'price' => $product_price,
            'image' => basename($product_image), // Simpan hanya nama file
            'qty' => $qty
        ];
    }

    // Hitung total count
    $cartCount = array_sum(array_column($_SESSION['cart'], 'qty'));
    $_SESSION['cart_count'] = $cartCount; // Backup opsional

    echo json_encode([
        'success' => true, 
        'message' => 'Item berhasil ditambahkan ke keranjang', 
        'cart_count' => $cartCount
    ]);
    exit;
} else {
    echo json_encode(['success' => false, 'message' => 'Metode tidak diizinkan']);
    exit;
}
?>