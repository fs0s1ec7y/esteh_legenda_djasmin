<?php
session_start();
include('../config/config.php');

// Fungsi untuk mendapatkan detail pesanan berdasarkan ID atau email
function getOrderDetails($identifier) {
    global $conn;
    $query = "SELECT * FROM pemesanan WHERE id = ? OR email = ? ORDER BY tanggal_pemesanan DESC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ss", $identifier, $identifier);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}

// Proses pencarian pesanan
$orders = [];
$error_message = '';
$search_performed = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $search_term = trim($_POST['search_term'] ?? '');
    
    if (!empty($search_term)) {
        $search_performed = true;
        $orders = getOrderDetails($search_term);
        
        if (empty($orders)) {
            $error_message = "Tidak ditemukan pesanan dengan ID/email tersebut.";
        }
    } else {
        $error_message = "Silakan masukkan ID Pesanan atau Email yang digunakan saat pemesanan";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lacak Pesanan - Ved EsTeh</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8faf7;
        }
        .timeline-item {
            position: relative;
            padding-left: 2rem;
            padding-bottom: 2rem;
            border-left: 2px solid #e5e7eb;
        }
        .timeline-item:last-child {
            padding-bottom: 0;
            border-left-color: transparent;
        }
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -0.5rem;
            top: 0;
            width: 1rem;
            height: 1rem;
            border-radius: 9999px;
            background-color: #e5e7eb;
        }
        .timeline-item.active::before {
            background-color: #4ade80;
        }
        .timeline-item.completed::before {
            background-color: #3b82f6;
        }
        .status-badge {
            @apply px-3 py-1 rounded-full text-sm font-medium;
        }
        .btn-primary {
            background-image: linear-gradient(to right, #2e7d32, #4caf50);
            box-shadow: 0 4px 15px rgba(46, 125, 50, 0.3);
        }
        .btn-primary:hover {
            background-image: linear-gradient(to right, #1b5e20, #388e3c);
        }
    </style>
</head>
<body class="bg-green-50">
    <div class="min-h-screen flex flex-col">
        <!-- Header -->
        <header class="bg-green-800 text-white shadow-lg">
            <nav class="max-w-7xl mx-auto px-6 py-4 flex justify-between items-center">
                <a href="../index.php" class="flex items-center">
                    <div class="w-12 h-12 rounded-full bg-green-600 flex items-center justify-center mr-3">
                        <i class="fas fa-leaf text-white text-xl"></i>
                    </div>
                    <span class="text-2xl font-bold text-white">Ved <span class="text-green-400">EsTeh</span></span>
                </a>
                <div class="text-white">
                    <i class="fas fa-truck-fast mr-2"></i> Lacak Pesanan
                </div>
            </nav>
        </header>

        <!-- Konten Utama -->
        <main class="flex-grow py-12 px-4 max-w-7xl mx-auto w-full">
            <div class="bg-white rounded-xl shadow-md overflow-hidden">
                <!-- Bagian Pencarian -->
                <div class="bg-gradient-to-r from-green-600 to-green-700 p-8 text-center text-white">
                    <div class="w-20 h-20 bg-white rounded-full flex items-center justify-center mx-auto mb-6 shadow-lg">
                        <i class="fas fa-magnifying-glass text-green-600 text-3xl"></i>
                    </div>
                    <h1 class="text-3xl font-bold mb-2">Lacak Status Pesanan</h1>
                    <p class="opacity-90">Masukkan ID Pesanan atau Email yang digunakan saat pemesanan</p>
                    
                    <form method="POST" class="mt-6 max-w-md mx-auto">
                        <div class="flex gap-2">
                            <input type="text" name="search_term" placeholder="ID Pesanan / Email" required
                                class="flex-grow px-4 py-3 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-300 text-gray-800"
                                value="<?= isset($_POST['search_term']) ? htmlspecialchars($_POST['search_term']) : '' ?>">
                            <button type="submit" 
                                class="btn-primary px-6 py-3 rounded-lg text-white font-bold focus:outline-none transition-all duration-300 whitespace-nowrap">
                                <i class="fas fa-search mr-2"></i> Cari
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Bagian Hasil -->
                <div class="p-8">
                    <?php if (!empty($error_message)): ?>
                        <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-lg">
                            <p><?= htmlspecialchars($error_message) ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if ($search_performed && !empty($orders)): ?>
                        <h2 class="text-2xl font-bold text-green-800 mb-6">Hasil Pencarian</h2>
                        
                        <div class="space-y-8">
                            <?php foreach ($orders as $order): ?>
                            <div class="bg-gray-50 rounded-lg p-6 shadow-sm border border-gray-100">
                                <div class="flex flex-col md:flex-row md:justify-between md:items-center gap-4 mb-6">
                                    <div>
                                        <h3 class="font-bold text-lg text-gray-800">
                                            Pesanan #<?= htmlspecialchars($order['id']) ?>
                                            <span class="status-badge ml-2 
                                                <?= $order['status_pesanan'] == 'Menunggu Konfirmasi' ? 'bg-yellow-100 text-yellow-800' : '' ?>
                                                <?= $order['status_pesanan'] == 'Diproses' ? 'bg-blue-100 text-blue-800' : '' ?>
                                                <?= $order['status_pesanan'] == 'Dikirim' ? 'bg-purple-100 text-purple-800' : '' ?>
                                                <?= $order['status_pesanan'] == 'Selesai' ? 'bg-green-100 text-green-800' : '' ?>
                                                <?= $order['status_pesanan'] == 'Dibatalkan' ? 'bg-red-100 text-red-800' : '' ?>">
                                                <?= htmlspecialchars($order['status_pesanan']) ?>
                                            </span>
                                        </h3>
                                        <p class="text-sm text-gray-500 mt-1">
                                            <?= date('d F Y H:i', strtotime($order['tanggal_pemesanan'])) ?> |
                                            <?= htmlspecialchars($order['nama_pemesan']) ?>
                                        </p>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-lg font-bold text-green-800">
                                            Rp <?= number_format($order['total_harga'], 0, ',', '.') ?>
                                        </p>
                                        <p class="text-sm text-gray-500"><?= htmlspecialchars($order['nama_produk']) ?> (<?= $order['jumlah'] ?> pcs)</p>
                                    </div>
                                </div>

                                <!-- Timeline Pesanan -->
                                <div class="mt-6 pl-3">
                                    <h4 class="font-bold text-gray-700 mb-4">Progres Pesanan</h4>
                                    
                                    <div class="space-y-1">
                                        <div class="timeline-item <?= in_array($order['status_pesanan'], ['Menunggu Konfirmasi', 'Diproses', 'Dikirim', 'Selesai', 'Dibatalkan']) ? 'completed' : '' ?>">
                                            <p class="font-medium text-gray-800">Pesanan Dibuat</p>
                                            <p class="text-sm text-gray-500"><?= date('d M Y H:i', strtotime($order['tanggal_pemesanan'])) ?></p>
                                        </div>
                                        
                                        <div class="timeline-item <?= in_array($order['status_pesanan'], ['Diproses', 'Dikirim', 'Selesai', 'Dibatalkan']) ? 'completed' : '' ?> 
                                            <?= $order['status_pesanan'] == 'Menunggu Konfirmasi' ? 'active' : '' ?>">
                                            <p class="text-sm text-gray-500"><?= date('d M Y H:i', strtotime($order['tanggal_konfirmasi'])) ?></p>
                                            <?php elseif ($order['status_pesanan'] == 'Menunggu Konfirmasi'): ?>
                                                <p class="text-sm text-gray-500">Menunggu konfirmasi pembayaran</p>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="timeline-item <?= in_array($order['status_pesanan'], ['Dikirim', 'Selesai', 'Dibatalkan']) ? 'completed' : '' ?>
                                            <?= $order['status_pesanan'] == 'Diproses' ? 'active' : '' ?>">
                                            <p class="font-medium text-gray-800">Diproses</p>
                                            <?php if (in_array($order['status_pesanan'], ['Dikirim', 'Selesai', 'Dibatalkan']) && $order['tanggal_diproses']): ?>
                                                <p class="text-sm text-gray-500"><?= date('d M Y H:i', strtotime($order['tanggal_diproses'])) ?></p>
                                            <?php elseif ($order['status_pesanan'] == 'Diproses'): ?>
                                                <p class="text-sm text-gray-500">Pesanan sedang dipersiapkan</p>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="timeline-item <?= in_array($order['status_pesanan'], ['Selesai', 'Dibatalkan']) ? 'completed' : '' ?>
                                            <?= $order['status_pesanan'] == 'Dikirim' ? 'active' : '' ?>">
                                            <p class="font-medium text-gray-800">Dikirim</p>
                                            <?php if (in_array($order['status_pesanan'], ['Selesai', 'Dibatalkan']) && $order['tanggal_dikirim']): ?>
                                                <p class="text-sm text-gray-500"><?= date('d M Y H:i', strtotime($order['tanggal_dikirim'])) ?></p>
                                            <?php elseif ($order['status_pesanan'] == 'Dikirim'): ?>
                                                <p class="text-sm text-gray-500">Pesanan sedang dalam pengiriman</p>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="timeline-item <?= $order['status_pesanan'] == 'Selesai' ? 'completed' : '' ?>">
                                            <p class="font-medium text-gray-800">Selesai</p>
                                            <?php if ($order['status_pesanan'] == 'Selesai' && $order['tanggal_selesai']): ?>
                                                <p class="text-sm text-gray-500"><?= date('d M Y H:i', strtotime($order['tanggal_selesai'])) ?></p>
                                            <?php elseif ($order['status_pesanan'] == 'Dibatalkan'): ?>
                                                <p class="text-sm text-gray-500">Pesanan dibatalkan</p>
                                            <?php else: ?>
                                                <p class="text-sm text-gray-500">Menunggu pesanan diterima</p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <!-- Detail Pesanan -->
                                <div class="mt-8 grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <h4 class="font-bold text-gray-700 mb-3">Info Pengiriman</h4>
                                        <div class="space-y-2 text-sm">
                                            <p><strong>Nama:</strong> <?= htmlspecialchars($order['nama_pemesan']) ?></p>
                                            <p><strong>Alamat:</strong> <?= nl2br(htmlspecialchars($order['alamat'])) ?></p>
                                            <p><strong>No. HP:</strong> <?= htmlspecialchars($order['no_hp']) ?></p>
                                            <p><strong>Email:</strong> <?= htmlspecialchars($order['email']) ?></p>
                                            <?php if (!empty($order['no_resi'])): ?>
                                                <p class="mt-3">
                                                    <strong>No. Resi:</strong> <?= htmlspecialchars($order['no_resi']) ?>
                                                    <?php if (!empty($order['kurir'])): ?>
                                                        (<?= htmlspecialchars($order['kurir']) ?>)
                                                    <?php endif; ?>
                                                </p>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <div>
                                        <h4 class="font-bold text-gray-700 mb-3">Info Pembayaran</h4>
                                        <div class="space-y-2 text-sm">
                                            <p><strong>Metode:</strong> <?= htmlspecialchars($order['metode_pembayaran']) ?></p>
                                            <p><strong>Total:</strong> Rp <?= number_format($order['total_harga'], 0, ',', '.') ?></p>
                                            <?php if ($order['status_pembayaran']): ?>
                                                <p><strong>Status Pembayaran:</strong> 
                                                    <span class="px-2 py-1 rounded text-xs 
                                                        <?= $order['status_pembayaran'] == 'Lunas' ? 'bg-green-100 text-green-800' : '' ?>
                                                        <?= $order['status_pembayaran'] == 'Menunggu' ? 'bg-yellow-100 text-yellow-800' : '' ?>
                                                        <?= $order['status_pembayaran'] == 'Gagal' ? 'bg-red-100 text-red-800' : '' ?>">
                                                        <?= htmlspecialchars($order['status_pembayaran']) ?>
                                                    </span>
                                                </p>
                                                <?php if (!empty($order['tanggal_pembayaran'])): ?>
                                                    <p><strong>Tanggal Pembayaran:</strong> <?= date('d M Y H:i', strtotime($order['tanggal_pembayaran'])) ?></p>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>

                                        <div class="mt-4">
                                            <a href="https://wa.me/6281234567890?text=Halo%20Ved%20EsTeh,%20saya%20ingin%20menanyakan%20pesanan%20%23<?= $order['id'] ?>" 
                                                class="inline-flex items-center px-4 py-2 bg-[#25D366] text-white rounded-lg hover:bg-[#1da851]">
                                                <i class="fab fa-whatsapp mr-2"></i> Tanya via WhatsApp
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php elseif (!$search_performed): ?>
                        <div class="text-center py-12">
                            <div class="w-24 h-24 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-6">
                                <i class="fas fa-search text-green-600 text-3xl"></i>
                            </div>
                            <h3 class="text-xl font-bold text-gray-700 mb-2">Lacak Pesanan Anda</h3>
                            <p class="text-gray-500 max-w-md mx-auto">
                                Masukkan ID Pesanan atau Email yang digunakan saat pemesanan untuk melihat status pesanan Anda.
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>

        <!-- Footer -->
        <footer class="bg-green-800 text-white py-6 text-center">
            <div class="max-w-7xl mx-auto px-4">
                <p class="text-sm">Butuh bantuan lebih lanjut? Hubungi kami di <a href="mailto:info@vedesteh.com" class="underline">info@vedesteh.com</a></p>
                <div class="flex justify-center space-x-4 mt-4">
                    <a href="#" class="hover:text-green-300"><i class="fab fa-facebook"></i></a>
                    <a href="#" class="hover:text-green-300"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="hover:text-green-300"><i class="fab fa-whatsapp"></i></a>
                </div>
                <p class="text-xs mt-6 opacity-80">&copy; <?= date('Y') ?> Ved EsTeh. All rights reserved.</p>
            </div>
        </footer>
    </div>
</body>
</html>
