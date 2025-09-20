<?php
session_start();
header('Content-Type: application/json');

// Ambil data JSON dari request body
$data = json_decode(file_get_contents('php://input'), true);

if (
    isset($data['id'], $data['name'], $data['price'], $data['image'], $data['qty']) &&
    is_numeric($data['id']) &&
    is_string($data['name']) &&
    is_numeric($data['price']) &&
    is_string($data['image']) &&
    is_numeric($data['qty'])
) {
    $product_id = (int)$data['id'];
    $product_name = trim($data['name']);
    $product_price = (int)$data['price']; // simpan sebagai integer
    $product_image = trim($data['image']);
    $product_qty = max(1, (int)$data['qty']); // minimal 1

    // Inisialisasi keranjang jika belum ada
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    // Tambah atau update produk di keranjang
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id]['qty'] += $product_qty; // tambah qty sesuai input
    } else {
        $_SESSION['cart'][$product_id] = [
            'name' => $product_name,
            'price' => $product_price,
            'gambar' => basename($product_image), // simpan hanya nama file
            'qty' => $product_qty
        ];
    }

    // Hitung total item di keranjang
    $cartCount = array_sum(array_column($_SESSION['cart'], 'qty'));
    $_SESSION['cart_count'] = $cartCount;

    echo json_encode(['success' => true, 'message' => 'Item berhasil ditambahkan ke keranjang', 'cart_count' => $cartCount]);
    exit;
} else {
    echo json_encode(['success' => false, 'message' => 'Data produk tidak valid']);
    exit;
}