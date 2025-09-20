<?php
session_start();
include('../config/config.php');

// Cek apakah user sudah login dan admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    http_response_code(403);
    echo "Akses ditolak.";
    exit;
}

// Cek data POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['customer_id'], $_POST['status'])) {
    $customer_id = (int)$_POST['customer_id'];
    $status = $_POST['status'];

    // Validasi status yang diperbolehkan
    $allowed_status = ['Aktif', 'Tidak Aktif'];
    if (!in_array($status, $allowed_status)) {
        http_response_code(400);
        echo "Status tidak valid.";
        exit;
    }

    // Update status pelanggan
    $stmt = $conn->prepare("UPDATE customers SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $customer_id);

    if ($stmt->execute()) {
        echo "Status pelanggan berhasil diupdate.";
    } else {
        http_response_code(500);
        echo "Gagal mengupdate status pelanggan: " . $stmt->error;
    }

    $stmt->close();
} else {
    http_response_code(400);
    echo "Data tidak lengkap.";
}
?>