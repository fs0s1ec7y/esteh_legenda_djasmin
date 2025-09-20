<?php
include('../config/config.php');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: products.php');
    exit;
}

$id = (int)$_GET['id'];

// Ambil data produk untuk hapus gambar
$stmt = $conn->prepare("SELECT gambar FROM products WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();
$stmt->close();

if ($product) {
    // Hapus gambar jika ada
    if ($product['gambar'] && file_exists('../assets/img/' . $product['gambar'])) {
        unlink('../assets/img/' . $product['gambar']);
    }

    // Hapus data produk
    $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
}

header('Location: products.php');
exit;