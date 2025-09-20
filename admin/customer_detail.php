<?php
session_start();
require_once('../config/config.php');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: login.php');
    exit();
}

// Check if customer ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: dashboard.php?page=customers');
    exit();
}

$customer_id = intval($_GET['id']);

// Get customer details
$customer = null;
$stmt = $conn->prepare("SELECT id, name, email, phone, photo, address, created_at FROM users WHERE id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // Customer not found
    header('Location: dashboard.php?page=customers');
    exit();
}

$customer = $result->fetch_assoc();
$stmt->close();

// Get admin name for display
$adminName = htmlspecialchars($_SESSION['user_name'], ENT_QUOTES, 'UTF-8');

// Get order history for this customer from pemesanan table
$orders = [];
$order_stmt = $conn->prepare("
    SELECT id, nama_pemesan, produk, total_harga, status_pemesanan, tanggal_pemesanan, 
           metode_pembayaran
    FROM pemesanan 
    WHERE nama_pemesan = ?
    ORDER BY tanggal_pemesanan DESC
    LIMIT 10
");
$order_stmt->bind_param("s", $customer['name']);
$order_stmt->execute();
$order_result = $order_stmt->get_result();

if ($order_result->num_rows > 0) {
    while ($row = $order_result->fetch_assoc()) {
        $orders[] = $row;
    }
}
$order_stmt->close();

// Calculate total spending
$total_spending = 0;
foreach ($orders as $order) {
    $total_spending += $order['total_harga'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Detail Pelanggan - Ved EsTeh</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
    <style>
        :root {
            --primary: #2e7d32;
            --primary-dark: #1a1a1a;
            --primary-light: #4caf50;
            --accent: #3a3a3a;
            --text-light: #f5f5f5;
        }
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f5f5f5;
            color: #333;
        }
        .sidebar {
            background: linear-gradient(to bottom, var(--primary-dark), var(--primary));
            color: white;
            min-height: 100vh;
        }
        .nav-link {
            transition: all 0.3s ease;
        }
        .nav-link:hover, .nav-link.active {
            background-color: rgba(255,255,255,0.1);
            border-left: 3px solid var(--primary-light);
        }
        .product-list {
            max-height: 120px;
            overflow-y: auto;
        }
    </style>
</head>
<body class="flex">
    <div class="sidebar w-64 fixed h-full hidden md:block">
        <div class="p-4 flex items-center justify-center border-b border-gray-700">
            <div class="w-12 h-12 rounded-full bg-white flex items-center justify-center mr-3">
                <i class="fas fa-leaf text-green-600 text-2xl"></i>
            </div>
            <span class="text-xl font-bold">Ved <span class="text-green-400">EsTeh</span></span>
        </div>
        
        <div class="p-4">
            <div class="flex items-center mb-8">
                <img src="https://via.placeholder.com/150" alt="Profil Admin" class="w-12 h-12 rounded-full mr-3 border-2 border-green-400" />
                <div>
                    <p class="font-semibold"><?= $adminName ?></p>
                    <span class="text-xs text-gray-300">Administrator</span>
                </div>
            </div>

            <nav>
                <a href="dashboard.php" class="nav-link flex items-center py-3 px-4 mb-1 rounded">
                    <i class="fas fa-tachometer-alt mr-3"></i> Dashboard
                </a>
                <a href="dashboard.php?page=products" class="nav-link flex items-center py-3 px-4 mb-1 rounded">
                    <i class="fas fa-coffee mr-3"></i> Produk
                </a>
                <a href="dashboard.php?page=orders" class="nav-link flex items-center py-3 px-4 mb-1 rounded">
                    <i class="fas fa-shopping-cart mr-3"></i> Pesanan
                </a>
                <a href="dashboard.php?page=customers" class="nav-link flex items-center py-3 px-4 mb-1 rounded active">
                    <i class="fas fa-users mr-3"></i> Pelanggan
                </a>
                <a href="dashboard.php?page=reports" class="nav-link flex items-center py-3 px-4 mb-1 rounded">
                    <i class="fas fa-chart-bar mr-3"></i> Laporan
                </a>
                <a href="dashboard.php?page=settings" class="nav-link flex items-center py-3 px-4 mb-1 rounded">
                    <i class="fas fa-cog mr-3"></i> Pengaturan
                </a>
            </nav>
        </div>
    </div>

    <main class="flex-1 ml-0 md:ml-64 p-6">
        <div class="flex justify-between items-center mb-8 bg-white p-4 rounded-lg shadow">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">
                    <i class="fas fa-user-circle mr-2 text-green-600"></i> Detail Pelanggan
                </h1>
                <p class="text-gray-600">Informasi lengkap tentang pelanggan</p>
            </div>
            <div class="flex items-center space-x-4">
                <a href="dashboard.php?page=customers" class="bg-gray-600 text-white px-4 py-2 rounded-lg shadow hover:bg-gray-500 transition">
                    <i class="fas fa-arrow-left mr-2"></i> Kembali
                </a>
                <a href="logout.php" class="text-sm text-gray-600 hover:text-green-600">
                    <i class="fas fa-sign-out-alt mr-1"></i> Keluar
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
            <!-- Customer Profile Card -->
            <div class="bg-white p-6 rounded-lg shadow lg:col-span-1">
                <div class="flex flex-col items-center mb-6">
                    <?php if($customer['photo'] && file_exists("../uploads/" . $customer['photo'])): ?>
                        <img src="../uploads/<?= htmlspecialchars($customer['photo']); ?>" 
                             alt="<?= htmlspecialchars($customer['name']); ?>" 
                             class="w-40 h-40 rounded-full object-cover border-4 border-green-200 mb-4" />
                    <?php else: ?>
                        <div class="w-40 h-40 bg-gray-200 flex items-center justify-center rounded-full border-4 border-green-200 mb-4">
                            <i class="fas fa-user text-6xl text-gray-400"></i>
                        </div>
                    <?php endif; ?>
                    
                    <h2 class="text-xl font-bold text-gray-800"><?= htmlspecialchars($customer['name']); ?></h2>
                    <p class="text-gray-600">Pelanggan sejak: <?= date('d M Y', strtotime($customer['created_at'])); ?></p>
                    
                    <div class="mt-4 flex space-x-2">
                        <a href="customer_edit.php?id=<?= $customer['id'] ?>" class="bg-blue-600 text-white px-4 py-2 rounded-lg shadow hover:bg-blue-500 transition">
                            <i class="fas fa-edit mr-2"></i> Edit
                        </a>
                        <a href="customer_delete.php?id=<?= $customer['id'] ?>" 
                           onclick="return confirm('Yakin ingin menghapus pelanggan ini?')" 
                           class="bg-red-600 text-white px-4 py-2 rounded-lg shadow hover:bg-red-500 transition">
                            <i class="fas fa-trash mr-2"></i> Hapus
                        </a>
                    </div>
                </div>

                <div class="border-t border-gray-200 pt-4">
                    <h3 class="text-lg font-semibold mb-3 text-gray-800">Informasi Kontak</h3>
                    <div class="space-y-3">
                        <div class="flex items-center">
                            <div class="w-8 h-8 rounded-full bg-green-100 flex items-center justify-center mr-3">
                                <i class="fas fa-envelope text-green-600"></i>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Email</p>
                                <p class="font-medium"><?= htmlspecialchars($customer['email']); ?></p>
                            </div>
                        </div>
                        
                        <div class="flex items-center">
                            <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center mr-3">
                                <i class="fas fa-phone text-blue-600"></i>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Telepon</p>
                                <p class="font-medium"><?= htmlspecialchars($customer['phone'] ?: 'Tidak ada'); ?></p>
                            </div>
                        </div>
                        
                        <div class="flex items-center">
                            <div class="w-8 h-8 rounded-full bg-purple-100 flex items-center justify-center mr-3">
                                <i class="fas fa-map-marker-alt text-purple-600"></i>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Alamat</p>
                                <p class="font-medium"><?= htmlspecialchars($customer['address'] ?: 'Tidak ada'); ?></p>
                            </div>
                        </div>
                        
                        <div class="flex items-center">
                            <div class="w-8 h-8 rounded-full bg-yellow-100 flex items-center justify-center mr-3">
                                <i class="fas fa-calendar-alt text-yellow-600"></i>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Bergabung Pada</p>
                                <p class="font-medium"><?= date('d M Y H:i', strtotime($customer['created_at'])); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Order History -->
            <div class="bg-white p-6 rounded-lg shadow lg:col-span-2">
                <h2 class="text-xl font-bold text-gray-800 mb-6">
                    <i class="fas fa-history mr-2 text-green-600"></i> Riwayat Pesanan
                </h2>
                
                <?php if (!empty($orders)): ?>
                    <div class="overflow-x-auto">
                        <table class="min-w-full bg-white shadow rounded-lg">
                            <thead class="bg-green-600 text-white">
                                <tr>
                                    <th class="p-3 text-left">ID Pesanan</th>
                                    <th class="p-3 text-left">Produk</th>
                                    <th class="p-3 text-left">Total</th>
                                    <th class="p-3 text-left">Status</th>
                                    <th class="p-3 text-left">Pembayaran</th>
                                    <th class="p-3 text-left">Tanggal</th>
                                    <th class="p-3 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($orders as $order): ?>
                                <tr class="border-b hover:bg-green-50">
                                    <td class="p-3">#<?= $order['id']; ?></td>
                                    <td class="p-3">
                                        <div class="product-list">
                                            <?= nl2br(htmlspecialchars($order['produk'])); ?>
                                        </div>
                                    </td>
                                    <td class="p-3">Rp <?= number_format($order['total_harga'], 0, ',', '.'); ?></td>
                                    <td class="p-3">
                                        <?php if ($order['status_pemesanan'] === 'Selesai'): ?>
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                                <?= $order['status_pemesanan'] ?>
                                            </span>
                                        <?php elseif ($order['status_pemesanan'] === 'Diproses'): ?>
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                                <?= $order['status_pemesanan'] ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                                <?= $order['status_pemesanan'] ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="p-3">
                                        <?= htmlspecialchars($order['metode_pembayaran'] ?: 'Tidak diketahui'); ?>
                                    </td>
                                    <td class="p-3"><?= date('d M Y H:i', strtotime($order['tanggal_pemesanan'])); ?></td>
                                    <td class="p-3 text-center">
                                        <a href="order_detail.php?id=<?= $order['id'] ?>" class="text-green-600 hover:text-green-800" title="Lihat Detail Pesanan">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-8">
                        <i class="fas fa-shopping-cart text-4xl text-gray-300 mb-4"></i>
                        <p class="text-gray-500">Pelanggan ini belum melakukan pesanan.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Customer Stats -->
        <div class="bg-white p-6 rounded-lg shadow mb-8">
            <h2 class="text-xl font-bold text-gray-800 mb-6">
                <i class="fas fa-chart-bar mr-2 text-green-600"></i> Statistik Pelanggan
            </h2>
            
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                <div class="bg-green-50 p-4 rounded-lg border border-green-200">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-green-100 text-green-600 mr-4">
                            <i class="fas fa-shopping-bag text-xl"></i>
                        </div>
                        <div>
                            <p class="text-gray-500">Total Pesanan</p>
                            <h3 class="text-2xl font-bold"><?= count($orders) ?></h3>
                        </div>
                    </div>
                </div>
                
                <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-blue-100 text-blue-600 mr-4">
                            <i class="fas fa-money-bill-wave text-xl"></i>
                        </div>
                        <div>
                            <p class="text-gray-500">Total Pengeluaran</p>
                            <h3 class="text-2xl font-bold">Rp <?= number_format($total_spending, 0, ',', '.') ?></h3>
                        </div>
                    </div>
                </div>
                
                <div class="bg-purple-50 p-4 rounded-lg border border-purple-200">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-purple-100 text-purple-600 mr-4">
                            <i class="fas fa-calendar-day text-xl"></i>
                        </div>
                        <div>
                            <p class="text-gray-500">Hari Sejak Bergabung</p>
                            <h3 class="text-2xl font-bold">
                                <?= floor((time() - strtotime($customer['created_at'])) / (60 * 60 * 24)) ?>
                            </h3>
                        </div>
                    </div>
                </div>
                
                <div class="bg-yellow-50 p-4 rounded-lg border border-yellow-200">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-yellow-100 text-yellow-600 mr-4">
                        <i class="fas fa-star text-xl"></i>
                        </div>
                        <div>
                            <p class="text-gray-500">Status Pelanggan</p>
                            <h3 class="text-2xl font-bold">
                                <?= count($orders) > 5 ? 'Premium' : (count($orders) > 0 ? 'Aktif' : 'Baru') ?>
                            </h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Function to format dates
        function formatDate(dateString) {
            const options = { year: 'numeric', month: 'long', day: 'numeric' };
            return new Date(dateString).toLocaleDateString('id-ID', options);
        }
        
        // Add formatted dates to the page
        document.addEventListener('DOMContentLoaded', function() {
            const joinDateElements = document.querySelectorAll('.join-date');
            joinDateElements.forEach(el => {
                el.textContent = formatDate(el.dataset.date);
            });
        });
    </script>
</body>
</html>