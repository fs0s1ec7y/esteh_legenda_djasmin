<?php
session_start();
include('../config/config.php');

// Fungsi untuk mendapatkan detail pesanan dari database
function getOrderDetails($order_id) {
    global $conn;
    $query = "SELECT * FROM pemesanan WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// Ambil order_id dari URL
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$order = $order_id ? getOrderDetails($order_id) : null;

// Jika tidak ada order dan ada session order_ids (alternatif)
if (!$order && isset($_SESSION['order_ids']) && !empty($_SESSION['order_ids'])) {
    $order_id = $_SESSION['order_ids'][0];
    $order = getOrderDetails($order_id);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terima Kasih - Ved EsTeh</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8faf7;
        }
        .confetti {
            position: absolute;
            width: 10px;
            height: 10px;
            background-color: #f00;
            opacity: 0.7;
        }
        .btn-primary {
            background-image: linear-gradient(to right, #2e7d32, #4caf50);
            box-shadow: 0 4px 15px rgba(46, 125, 50, 0.3);
        }
        .btn-primary:hover {
            background-image: linear-gradient(to right, #1b5e20, #388e3c);
            transform: translateY(-2px);
        }
        .order-detail-item {
            @apply flex justify-between py-2 border-b border-gray-100;
        }
        .order-detail-label {
            @apply text-gray-600;
        }
        .order-detail-value {
            @apply font-medium;
        }
    </style>
</head>
<body class="bg-green-50">
    <div class="min-h-screen flex flex-col">
        <!-- Header -->
        <header class="bg-green-800 text-white shadow-lg">
            <nav class="max-w-7xl mx-auto px-6 py-4">
                <a href="../index.php" class="flex items-center">
                    <div class="w-12 h-12 rounded-full bg-green-600 flex items-center justify-center mr-3">
                        <i class="fas fa-leaf text-white text-xl"></i>
                    </div>
                    <span class="text-2xl font-bold text-white">Ved <span class="text-green-400">EsTeh</span></span>
                </a>
            </nav>
        </header>

        <!-- Main Content -->
        <main class="flex-grow flex items-center justify-center p-6">
            <div class="max-w-2xl w-full bg-white rounded-xl shadow-lg overflow-hidden">
                <!-- Confetti decoration -->
                <div id="confetti-container" class="relative h-2 bg-green-600"></div>

                <!-- Thank you header -->
                <div class="bg-gradient-to-r from-green-600 to-green-700 p-8 text-center text-white">
                    <div class="w-24 h-24 bg-white rounded-full flex items-center justify-center mx-auto mb-6 shadow-lg">
                        <i class="fas fa-check text-green-600 text-4xl"></i>
                    </div>
                    <h1 class="text-3xl md:text-4xl font-bold mb-2">Terima Kasih!</h1>
                    <p class="text-lg opacity-90">Pesanan Anda berhasil diterima</p>
                    <?php if($order): ?>
                    <p class="mt-2 text-sm">Kami telah mengirim detail pesanan ke <?= htmlspecialchars($order['email']) ?></p>
                    <p class="mt-2 text-sm">Status Pesanan: <?= htmlspecialchars($order['status_pesanan']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- Order details -->
                <div class="p-8">
                    <?php if($order): ?>
                    <div class="mb-8">
                        <h2 class="text-xl font-bold text-green-800 mb-4">Detail Pesanan #<?= $order['id'] ?></h2>
                        <div class="space-y-3">
                            <div class="order-detail-item">
                                <span class="order-detail-label">Tanggal Pesanan</span>
                                <span class="order-detail-value"><?= date('d/m/Y H:i', strtotime($order['tanggal_pemesanan'])) ?></span>
                            </div>
                            <div class="order-detail-item">
                                <span class="order-detail-label">Nama Pemesan</span>
                                <span class="order-detail-value"><?= htmlspecialchars($order['nama_pemesan']) ?></span>
                            </div>
                            <div class="order-detail-item">
                                <span class="order-detail-label">Produk</span>
                                <span class="order-detail-value"><?= htmlspecialchars($order['nama_produk']) ?> (<?= $order['jumlah'] ?> pcs)</span>
                            </div>
                            <div class="order-detail-item">
                                <span class="order-detail-label">Total Pembayaran</span>
                                <span class="order-detail-value text-green-800 font-bold">Rp <?= number_format($order['total_harga'], 0, ',', '.') ?></span>
                            </div>
                            <div class="order-detail-item">
                                <span class="order-detail-label">Metode Pembayaran</span>
                                <span class="order-detail-value"><?= htmlspecialchars($order['metode_pembayaran']) ?></span>
                            </div>
                            <div class="order-detail-item">
                                <span class="order-detail-label">Status</span>
                                <span class="order-detail-value capitalize px-3 py-1 rounded-full text-sm
                                    <?= $order['status_pesanan'] == 'Menunggu Konfirmasi' ? 'bg-yellow-100 text-yellow-800' : '' ?>
                                    <?= $order['status_pesanan'] == 'Diproses' ? 'bg-blue-100 text-blue-800' : '' ?>
                                    <?= $order['status_pesanan'] == 'Dikirim' ? 'bg-purple-100 text-purple-800' : '' ?>
                                    <?= $order['status_pesanan'] == 'Selesai' ? 'bg-green-100 text-green-800' : '' ?>">
                                    <?= $order['status_pesanan'] ?>
                                </span>
                            </div>
                            <div class="order-detail-item !border-none">
                                <span class="order-detail-label">Alamat Pengiriman</span>
                                <span class="order-detail-value text-right"><?= nl2br(htmlspecialchars($order['alamat'])) ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="bg-green-50 p-4 rounded-lg mb-8">
                        <h3 class="font-bold text-green-800 mb-2 flex items-center">
                            <i class="fas fa-info-circle mr-2"></i> Instruksi Pembayaran
                        </h3>
                        <?php if($order['metode_pembayaran'] == 'Transfer Bank'): ?>
                        <ol class="list-decimal pl-5 space-y-2 text-sm">
                            <li>Total yang harus dibayar: <strong>Rp <?= number_format($order['total_harga'], 0, ',', '.') ?></strong></li>
                            <li>Transfer ke rekening BCA: <strong>123 456 7890</strong> a.n Ved EsTeh</li>
                            <li>Setelah transfer, konfirmasi melalui WhatsApp ke <strong>0812 3456 7890</strong></li>
                            <li>Pesanan akan diproses setelah pembayaran terverifikasi</li>
                        </ol>
                        <?php elseif($order['metode_pembayaran'] == 'QRIS'): ?>
                        <div class="flex items-start">
                            <div class="mr-4">
                                <img src="https://placehold.co/150x150" alt="QR Code Pembayaran Ved EsTeh" class="rounded border border-gray-200">
                            </div>
                            <div class="text-sm">
                                <p><strong>Scan QRIS untuk pembayaran:</strong></p>
                                <ol class="list-decimal pl-5 space-y-1 mt-2">
                                    <li>Buka aplikasi mobile banking/e-wallet Anda</li>
                                    <li>Pilih pembayaran QRIS</li>
                                    <li>Scan QR code di samping</li>
                                    <li>Konfirmasi pembayaran sebesar <strong>Rp <?= number_format($order['total_harga'], 0, ',', '.') ?></strong></li>
                                </ol>
                            </div>
                        </div>
                        <?php else: ?>
                        <p class="text-sm">Silakan siapkan pembayaran tunai saat kurir mengantar pesanan Anda.</p>
                        <?php endif; ?>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-8">
                        <div class="w-20 h-20 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-exclamation-circle text-red-500 text-3xl"></i>
                        </div>
                        <h3 class="text-xl font-bold text-gray-700 mb-2">Pesanan Tidak Ditemukan</h3>
                        <p class="text-gray-500 mb-4">Kami tidak dapat menemukan data pesanan Anda.</p>
                        <a href="../index.php" class="inline-block px-6 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">Kembali ke Beranda</a>
                    </div>
                    <?php endif; ?>

                    <div class="flex flex-col sm:flex-row gap-4">
                        <a href="../index.php" class="btn-primary flex-1 py-3 px-6 rounded-lg text-white text-center font-bold hover:no-underline">
                            <i class="fas fa-home mr-2"></i> Beranda
                        </a>
                        <?php if($order): ?>
                        <a href="javascript:window.print()" class="flex-1 py-3 px-6 rounded-lg border border-green-600 text-green-600 text-center font-bold hover:bg-green-50 hover:no-underline">
                            <i class="fas fa-print mr-2"></i> Cetak
                        </a>
                        <a href="https://wa.me/6281234567890?text=Hai%20Ved%20EsTeh,%20saya%20ingin%20konfirmasi%20pembayaran%20untuk%20pesanan%20%23<?= $order['id'] ?>" 
                           class="flex-1 py-3 px-6 rounded-lg bg-[#25D366] text-white text-center font-bold hover:bg-[#1da851] hover:no-underline">
                            <i class="fab fa-whatsapp mr-2"></i> Konfirmasi
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>

        <!-- Footer -->
        <footer class="bg-green-800 text-white py-6 text-center">
            <div class="max-w-7xl mx-auto px-4">
                <p class="text-sm">Butuh bantuan? Hubungi kami di <a href="mailto:info@vedesteh.com" class="underline">info@vedesteh.com</a></p>
                <div class="flex justify-center space-x-4 mt-4 text-lg">
                    <a href="#" class="hover:text-green-300"><i class="fab fa-facebook"></i></a>
                    <a href="#" class="hover:text-green-300"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="hover:text-green-300"><i class="fab fa-whatsapp"></i></a>
                </div>
                <p class="text-xs mt-6 opacity-80">&copy; <?= date('Y') ?> Ved EsTeh. All rights reserved.</p>
            </div>
        </footer>
    </div>

    <script>
        // Simple confetti animation
        document.addEventListener('DOMContentLoaded', () => {
            const colors = ['#2e7d32', '#4caf50', '#81c784', '#a5d6a7'];
            const container = document.getElementById('confetti-container');
            
            if (container) {
                for (let i = 0; i < 50; i++) {
                    const confetti = document.createElement('div');
                    confetti.className = 'confetti';
                    confetti.style.backgroundColor = colors[Math.floor(Math.random() * colors.length)];
                    confetti.style.left = Math.random() * 100 + 'vw';
                    confetti.style.top = '-10px';
                    confetti.style.transform = 'rotate(' + Math.random() * 360 + 'deg)';
                    
                    const animation = confetti.animate([
                        { top: '-10px', opacity: 1 },
                        { top: '100vh', opacity: 0 }
                    ], {
                        duration: 2000 + Math.random() * 3000,
                        delay: Math.random() * 2000,
                        easing: 'cubic-bezier(0.1, 0.8, 0.3, 1)'
                    });
                    
                    container.appendChild(confetti);
                    animation.onfinish = () => confetti.remove();
                }
            }
        });
    </script>
</body>
</html>
