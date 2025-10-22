<?php
session_start();
include('../config/config.php'); // Include config untuk koneksi DB jika perlu (tapi di sini tidak digunakan)

header('Content-Type: application/json');

// Ambil cart dari session
$cartItems = $_SESSION['cart'] ?? [];
$items = [];

// Format data untuk JS (sesuai ekspektasi di menu.php)
foreach ($cartItems as $item) {
    if (isset($item['id'], $item['name'], $item['price'], $item['image'], $item['qty'])) {
        $items[] = [
            'name' => htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'), // Escape untuk keamanan
            'price' => (int)$item['price'],
            'qty' => (int)$item['qty'],
            'image' => $item['image'] // Nama file gambar (basename dari add_to_cart.php)
        ];
    }
}

echo json_encode(['items' => $items]);
exit;
?>