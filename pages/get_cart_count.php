<?php
session_start();
header('Content-Type: application/json');

// Hitung total qty dari cart session
$cartCount = isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'qty')) : 0;

echo json_encode(['count' => (int)$cartCount]);
exit;
?>