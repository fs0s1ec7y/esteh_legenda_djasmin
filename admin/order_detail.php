<?php
session_start();
require_once('../config/config.php');

// Cek login dan admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: login.php');
    exit();
}

// Ambil id pesanan dari query string
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("ID pesanan tidak valid.");
}

$orderId = (int)$_GET['id'];
$successMessage = '';

// Proses aksi pesanan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $newStatus = '';

    switch ($action) {
        case 'confirm':
            $newStatus = 'Diproses';
            break;
        case 'complete':
            $newStatus = 'Selesai';
            break;
        case 'cancel':
            $newStatus = 'Dibatalkan';
            break;
        default:
            // Aksi tidak valid
            break;
    }

    if ($newStatus) {
        try {
            $stmt = $conn->prepare("UPDATE pemesanan SET status_pemesanan = ? WHERE id = ?");
            $stmt->bind_param("si", $newStatus, $orderId);
            $stmt->execute();
            
            if ($stmt->affected_rows > 0) {
                // Redirect untuk menghindari resubmisi form
                header("Location: order_detail.php?id=" . $orderId);
                exit();
            }
            $stmt->close();
        } catch (Exception $e) {
            die("Error updating status: " . $e->getMessage());
        }
    }
}

// Query detail pesanan
$stmt = $conn->prepare("SELECT 
                             id,
                             nama_pemesan AS customer_name,
                             email AS customer_email,
                             no_hp AS customer_phone,
                             produk,
                             nama_produk,
                             jumlah,
                             harga_satuan,
                             total_harga,
                             metode_pembayaran,
                             catatan,
                             alamat,
                             status_pemesanan,
                             tanggal_pemesanan
                         FROM pemesanan
                         WHERE id = ?");
$stmt->bind_param("i", $orderId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Pesanan tidak ditemukan.");
}

$order = $result->fetch_assoc();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Detail Pesanan #<?= htmlspecialchars($order['id']) ?> - Ved EsTeh</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
    <style>
        body { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="bg-gray-100 min-h-screen p-6">
    <div class="max-w-3xl mx-auto bg-white p-6 rounded shadow-lg">
        <h1 class="text-2xl font-bold mb-4 text-gray-800">Detail Pesanan #<?= htmlspecialchars($order['id']) ?></h1>
        <a href="dashboard.php" class="inline-block mb-6 text-green-600 hover:underline transition duration-300">
            <i class="fas fa-arrow-left mr-2"></i> Kembali ke Dashboard
        </a>

        <?php if ($successMessage): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
                <span class="block sm:inline"><?= $successMessage ?></span>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-gray-50 p-4 rounded-md border border-gray-200">
                <h2 class="text-lg font-semibold mb-2 text-gray-700">Informasi Pelanggan</h2>
                <div class="space-y-1 text-sm text-gray-600">
                    <p><strong>Nama:</strong> <?= htmlspecialchars($order['customer_name']) ?></p>
                    <p><strong>Email:</strong> <?= htmlspecialchars($order['customer_email']) ?></p>
                    <p><strong>Telepon:</strong> <?= htmlspecialchars($order['customer_phone']) ?></p>
                </div>
            </div>

            <div class="bg-gray-50 p-4 rounded-md border border-gray-200">
                <h2 class="text-lg font-semibold mb-2 text-gray-700">Detail Pesanan</h2>
                <div class="space-y-1 text-sm text-gray-600">
                    <p><strong>Nama Produk:</strong> <?= htmlspecialchars($order['nama_produk']) ?></p>
                    <p><strong>Jumlah:</strong> <?= $order['jumlah'] ?> pcs</p>
                    <p><strong>Harga Satuan:</strong> Rp <?= number_format($order['harga_satuan'], 0, ',', '.') ?></p>
                    <p><strong>Total Harga:</strong> Rp <?= number_format($order['total_harga'], 0, ',', '.') ?></p>
                    <p><strong>Metode Pembayaran:</strong> <?= htmlspecialchars($order['metode_pembayaran']) ?></p>
                    <p><strong>Alamat Pengiriman:</strong> <?= nl2br(htmlspecialchars($order['alamat'])) ?></p>
                    <p><strong>Catatan:</strong> <?= empty($order['catatan']) ? '-' : htmlspecialchars($order['catatan']) ?></p>
                    <p><strong>Status:</strong> <span class="font-medium text-green-700"><?= htmlspecialchars($order['status_pemesanan']) ?></span></p>
                    <p><strong>Tanggal Pemesanan:</strong> <?= date('d M Y H:i', strtotime($order['tanggal_pemesanan'])) ?></p>
                </div>
            </div>
        </div>

        <?php if ($order['status_pemesanan'] === 'Menunggu Konfirmasi'): ?>
            <div class="mt-6 border-t pt-4">
                <form method="POST">
                    <input type="hidden" name="action" value="confirm">
                    <button type="submit" class="bg-green-500 hover:bg-green-600 text-white font-bold py-2 px-4 rounded transition duration-300">
                        <i class="fas fa-check-circle mr-2"></i> Konfirmasi Pesanan
                    </button>
                </form>
            </div>
        <?php elseif ($order['status_pemesanan'] === 'Diproses'): ?>
            <div class="mt-6 border-t pt-4 flex space-x-2">
                <form method="POST">
                    <input type="hidden" name="action" value="complete">
                    <button type="submit" class="bg-blue-500 hover:bg-blue-600 text-white font-bold py-2 px-4 rounded transition duration-300">
                        <i class="fas fa-shipping-fast mr-2"></i> Pesanan Selesai
                    </button>
                </form>
                <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan pesanan ini?');">
                    <input type="hidden" name="action" value="cancel">
                    <button type="submit" class="bg-red-500 hover:bg-red-600 text-white font-bold py-2 px-4 rounded transition duration-300">
                        <i class="fas fa-times-circle mr-2"></i> Batalkan Pesanan
                    </button>
                </form>
            </div>
        <?php else: ?>
            <div class="mt-6 border-t pt-4 text-gray-500">
                <p>Status pesanan ini sudah **<?= htmlspecialchars($order['status_pemesanan']) ?>**.</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>