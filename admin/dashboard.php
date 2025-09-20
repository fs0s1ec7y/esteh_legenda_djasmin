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

// Get admin name for display
$adminName = htmlspecialchars($_SESSION['user_name'], ENT_QUOTES, 'UTF-8');

// Initialize variables for dashboard data
$totalIncomeToday = 0;
$totalOrdersToday = 0;
$recentOrders = [];
$pendingOrders = [];
$weeklyStats = [];
$popularProducts = [];
$error = null;

// --- TAMBAHKAN QUERY UNTUK DATA PELANGGAN DI SINI ---
$totalCustomers = 0;
$newCustomersToday = 0;

// Query untuk mendapatkan total pelanggan dari tabel users
$customerQuery = mysqli_query($conn, "SELECT COUNT(*) as total FROM users");
if ($customerQuery && $customerRow = mysqli_fetch_assoc($customerQuery)) {
    $totalCustomers = $customerRow['total'];
}

// Query untuk mendapatkan pelanggan baru hari ini dari tabel users
$newCustomersQuery = mysqli_query($conn, "SELECT COUNT(*) as new_today FROM users WHERE DATE(created_at) = CURDATE()");
if ($newCustomersQuery && $newCustomersRow = mysqli_fetch_assoc($newCustomersQuery)) {
    $newCustomersToday = $newCustomersRow['new_today'];
}
// --- END OF PELANGGAN QUERY ---

// --- FUNCTIONS TO RENDER DYNAMIC CONTENT ---
function renderDashboardContent($conn, $totalIncomeToday, $totalOrdersToday, $popularProducts, $weeklyStats, $recentOrders, $error, $pendingOrders, $totalCustomers, $newCustomersToday) {
    ob_start();
    // Your existing dashboard HTML content
    ?>
    <div class="flex justify-between items-center mb-8 bg-white p-4 rounded-lg shadow">
        <h1 class="text-2xl font-bold text-gray-800">
            <i class="fas fa-tachometer-alt mr-2 text-green-600"></i> Dashboard
        </h1>
        <div class="flex items-center space-x-4">
            <div class="relative">
                <button id="notificationButton" class="text-gray-500 focus:outline-none relative">
                    <i class="fas fa-bell"></i>
                    <?php if (is_array($pendingOrders) && count($pendingOrders) > 0): ?>
                        <span class="absolute top-0 right-0 w-2 h-2 bg-red-500 rounded-full"></span>
                    <?php endif; ?>
                </button>
            </div>
            <a href="logout.php" class="text-sm text-gray-600 hover:text-green-600">
                <i class="fas fa-sign-out-alt mr-1"></i> Keluar
            </a>
        </div>
    </div>
    
    <?php if (isset($error)): ?>
        <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6">
            <p><?= $error ?></p>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="stat-card bg-white rounded-lg p-6 shadow">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-green-100 text-green-600 mr-4">
                    <i class="fas fa-wallet text-xl"></i>
                </div>
                <div>
                    <p class="text-gray-500">Pendapatan Hari Ini</p>
                    <h3 class="text-2xl font-bold">Rp <?= number_format($totalIncomeToday, 0, ',', '.') ?></h3>
                </div>
            </div>
        </div>
        <div class="stat-card bg-white rounded-lg p-6 shadow">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-blue-100 text-blue-600 mr-4">
                    <i class="fas fa-shopping-bag text-xl"></i>
                </div>
                <div>
                    <p class="text-gray-500">Pesanan Hari Ini</p>
                    <h3 class="text-2xl font-bold"><?= $totalOrdersToday ?></h3>
                </div>
            </div>
        </div>
        <div class="stat-card bg-white rounded-lg p-6 shadow">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-purple-100 text-purple-600 mr-4">
                    <i class="fas fa-chart-line text-xl"></i>
                </div>
                <div>
                    <p class="text-gray-500">Pertumbuhan</p>
                    <h3 class="text-2xl font-bold">+12%</h3>
                </div>
            </div>
        </div>
        <div class="stat-card bg-white rounded-lg p-6 shadow">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-yellow-100 text-yellow-600 mr-4">
                    <i class="fas fa-star text-xl"></i>
                </div>
                <div>
                    <p class="text-gray-500">Produk Terlaris</p>
                    <h3 class="text-2xl font-bold"><?= isset($popularProducts[0]['nama_produk']) ? htmlspecialchars($popularProducts[0]['nama_produk'], ENT_QUOTES, 'UTF-8') : '-' ?></h3>
                </div>
            </div>
        </div>
        
        <!-- TAMBAHKAN CARD PELANGGAN DI SINI -->
        <div class="stat-card bg-white rounded-lg p-6 shadow">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-indigo-100 text-indigo-600 mr-4">
                    <i class="fas fa-users text-xl"></i>
                </div>
                <div>
                    <p class="text-gray-500">Total Pelanggan</p>
                    <h3 class="text-2xl font-bold"><?= $totalCustomers ?></h3>
                    <p class="text-sm text-green-600 mt-1">+<?= $newCustomersToday ?> hari ini</p>
                </div>
            </div>
        </div>
    </div>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
        <div class="bg-white p-6 rounded-lg shadow lg:col-span-2">
            <h2 class="text-lg font-semibold mb-4">Pendapatan 7 Hari Terakhir</h2>
            <canvas id="weeklyChart" height="250"></canvas>
        </div>
        <div class="bg-white p-6 rounded-lg shadow">
            <h2 class="text-lg font-semibold mb-4">Produk Populer</h2>
            <div class="space-y-4">
                <?php if (!empty($popularProducts)): ?>
                    <?php foreach ($popularProducts as $product): ?>
                        <div class="flex items-center">
                            <div class="w-10 h-10 rounded-full bg-gray-100 flex items-center justify-center mr-3">
                                <i class="fas fa-coffee text-gray-500"></i>
                            </div>
                            <div class="flex-1">
                                <p class="font-medium"><?= htmlspecialchars($product['nama_produk'], ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="text-sm text-gray-500">
                                    <?= $product['order_count'] ?> pesanan • <?= $product['total_quantity'] ?> item
                                </p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-gray-500">Tidak ada produk populer.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <div class="p-6 border-b border-gray-200">
            <h2 class="text-lg font-semibold">Pesanan Terbaru</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pelanggan</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Produk</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (!empty($recentOrders)): ?>
                        <?php foreach ($recentOrders as $order): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">#<?= $order['id'] ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($order['customer_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($order['nama_produk'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">Rp <?= number_format($order['total_harga'], 0, ',', '.') ?></td>
                                <td class="px-6 py-4 whitespace-nowrap">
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
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= $order['formatted_date'] ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <a href="order_detail.php?id=<?= $order['id'] ?>" class="text-green-600 hover:text-green-800" title="Lihat Detail Pesanan">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="px-6 py-4 text-center text-sm text-gray-500">Tidak ada pesanan terbaru</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php
    $content = ob_get_contents();
    ob_end_clean();
    return $content;
}

function renderProductsContent($conn) {
    ob_start();
    // Query for products content
    $products = mysqli_query($conn, "SELECT * FROM products ORDER BY id DESC");
    ?>
    <div class="flex justify-between items-center mb-8">
        <h2 class="text-2xl font-bold text-gray-800">
            <i class="fas fa-coffee mr-2 text-green-600"></i> Daftar Produk
        </h2>
        <a href="add_product.php" class="bg-green-600 text-white px-5 py-3 rounded-lg shadow hover:bg-green-500 transition">+ Tambah Produk</a>
    </div>
    <div class="overflow-x-auto rounded-lg shadow-lg bg-white border border-gray-200">
        <table class="w-full text-left border-collapse">
            <thead class="bg-green-600 text-white">
                <tr>
                    <th class="p-4">Nama Produk</th>
                    <th class="p-4">Deskripsi</th>
                    <th class="p-4">Harga</th>
                    <th class="p-4">Stok</th>
                    <th class="p-4">Gambar</th>
                    <th class="p-4 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if(mysqli_num_rows($products) > 0): ?>
                    <?php while($row = mysqli_fetch_assoc($products)): ?>
                    <tr class="border-b hover:bg-green-50 transition align-top">
                        <td class="p-4 font-semibold"><?= htmlspecialchars($row['nama_produk']); ?></td>
                        <td class="p-4"><?= nl2br(htmlspecialchars($row['deskripsi'])); ?></td>
                        <td class="p-4">Rp <?= number_format($row['harga'], 0, ',', '.'); ?></td>
                        <td class="p-4"><?= (int)$row['stok']; ?></td>
                        <td class="p-4">
                            <?php if($row['gambar'] && file_exists("../assets/img/" . $row['gambar'])): ?>
                                <img src="../assets/img/<?= htmlspecialchars($row['gambar']); ?>" alt="<?= htmlspecialchars($row['nama_produk']); ?>" class="w-20 h-20 object-cover rounded-md border" />
                            <?php else: ?>
                                <div class="w-20 h-20 bg-gray-200 flex items-center justify-center rounded-md text-gray-400 text-sm">No Image</div>
                            <?php endif; ?>
                        </td>
                        <td class="p-4 text-center flex justify-center gap-3">
                            <a href="edit_product.php?id=<?= $row['id']; ?>" class="bg-blue-600 px-4 py-2 rounded-md text-white hover:bg-blue-500 transition">Edit</a>
                            <a href="delete_product.php?id=<?= $row['id']; ?>" onclick="return confirm('Yakin ingin menghapus produk ini?')" class="bg-red-600 px-4 py-2 rounded-md text-white hover:bg-red-500 transition">Hapus</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="p-6 text-center text-gray-500">Belum ada produk yang ditambahkan.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
    $content = ob_get_contents();
    ob_end_clean();
    return $content;
}

// === MODIFIED FUNCTION: renderOrdersContent with search feature ===
function renderOrdersContent($conn) {
    ob_start();

    // Ambil parameter search dari query string jika ada
    $search = '';
    if (isset($_GET['search'])) {
        $search = trim($_GET['search']);
    }

    // Siapkan query dengan pencarian nama pemesan
    if ($search !== '') {
        // Gunakan prepared statement untuk keamanan
        $stmt = $conn->prepare("SELECT * FROM pemesanan WHERE nama_pemesan LIKE CONCAT('%', ?, '%') ORDER BY tanggal_pemesanan DESC");
        $stmt->bind_param("s", $search);
        $stmt->execute();
        $orders = $stmt->get_result();
    } else {
        $orders = mysqli_query($conn, "SELECT * FROM pemesanan ORDER BY tanggal_pemesanan DESC");
    }
    ?>
    <h2 class="text-2xl font-bold text-gray-800 mb-6">
        <i class="fas fa-shopping-cart mr-2 text-green-600"></i> Laporan Pesanan
    </h2>

    <!-- Form Search -->
    <form id="searchForm" class="mb-4 flex items-center gap-2" onsubmit="return handleSearch(event)">
        <input 
            type="text" 
            name="search" 
            id="searchInput" 
            placeholder="Cari nama pemesan..." 
            value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" 
            class="border border-gray-300 rounded px-3 py-2 w-full max-w-sm focus:outline-none focus:ring-2 focus:ring-green-600"
            autocomplete="off"
        />
        <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-500 transition">
            Cari
        </button>
        <button type="button" id="clearSearch" class="bg-gray-300 text-gray-700 px-4 py-2 rounded hover:bg-gray-400 transition" title="Bersihkan Pencarian">
            &times;
        </button>
    </form>

    <div class="overflow-x-auto rounded-lg shadow-lg bg-white border border-gray-200">
        <table class="w-full bg-white shadow rounded-lg border border-gray-200">
            <thead class="bg-green-600 text-white">
                <tr>
                    <th class="p-3 text-left">ID Pesanan</th>
                    <th class="p-3 text-left">Nama Pemesan</th>
                    <th class="p-3 text-left">Total Harga</th>
                    <th class="p-3 text-left">Status</th>
                    <th class="p-3 text-left">Tanggal</th>
                    <th class="p-3 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($orders && mysqli_num_rows($orders) > 0): ?>
                    <?php while($row = mysqli_fetch_assoc($orders)): ?>
                    <tr class="border-b hover:bg-green-50">
                        <td class="p-3"><?= $row['id']; ?></td>
                        <td class="p-3"><?= htmlspecialchars($row['nama_pemesan']); ?></td>
                        <td class="p-3">Rp <?= number_format($row['total_harga'], 0, ',', '.'); ?></td>
                        <td class="p-3">
                            <form method="POST" action="orders_update.php" class="flex items-center gap-2" onsubmit="return handleFormSubmit(event, this)">
                                <input type="hidden" name="order_id" value="<?= $row['id']; ?>">
                                <select name="status" class="border px-2 py-1 rounded">
                                    <option value="Menunggu Konfirmasi" <?= $row['status_pemesanan'] == 'Menunggu Konfirmasi' ? 'selected' : ''; ?>>Menunggu Konfirmasi</option>
                                    <option value="Diproses" <?= $row['status_pemesanan'] == 'Diproses' ? 'selected' : ''; ?>>Diproses</option>
                                    <option value="Selesai" <?= $row['status_pemesanan'] == 'Selesai' ? 'selected' : ''; ?>>Selesai</option>
                                    <option value="Dibatalkan" <?= $row['status_pemesanan'] == 'Dibatalkan' ? 'selected' : ''; ?>>Dibatalkan</option>
                                </select>
                                <button type="submit" name="update_status" class="bg-green-600 text-white px-3 py-1 rounded hover:bg-green-500">Update</button>
                            </form>
                        </td>
                        <td class="p-3"><?= date('d M Y H:i', strtotime($row['tanggal_pemesanan'])); ?></td>
                        <td class="p-3 text-center">
                            <a href="order_detail.php?id=<?= $row['id'] ?>" class="text-green-600 hover:text-green-800" title="Lihat Detail Pesanan">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="p-6 text-center text-gray-500">Tidak ada pesanan.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <script>
        // Fungsi untuk handle submit form pencarian
        function handleSearch(event) {
            event.preventDefault();
            const searchValue = document.getElementById('searchInput').value.trim();
            const page = 'orders';
            let url = 'dashboard.php?page=' + page;
            if (searchValue !== '') {
                url += '&search=' + encodeURIComponent(searchValue);
            }
            fetch(url)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('main-content').innerHTML = html;
                })
                .catch(err => {
                    console.error('Failed to load search results:', err);
                    alert('Gagal memuat hasil pencarian.');
                });
            return false;
        }

        // Tombol clear search
        document.getElementById('clearSearch').addEventListener('click', function() {
            document.getElementById('searchInput').value = '';
            // Reload orders tanpa filter
            fetch('dashboard.php?page=orders')
                .then(response => response.text())
                .then(html => {
                    document.getElementById('main-content').innerHTML = html;
                })
                .catch(err => {
                    console.error('Failed to clear search:', err);
                    alert('Gagal membersihkan pencarian.');
                });
        });
    </script>
    <?php
    $content = ob_get_contents();
    ob_end_clean();

    // Jika pakai prepared statement, jangan lupa close
    if (isset($stmt)) {
        $stmt->close();
    }

    return $content;
}

// MODIFIED FUNCTION: renderCustomersContent untuk mengambil data dari tabel users
function renderCustomersContent($conn) {
    ob_start();
    // Query untuk mengambil data pelanggan dari tabel users
    $customers = mysqli_query($conn, "SELECT id, name, email, created_at, phone, photo, address FROM users ORDER BY created_at DESC");
    ?>
    <h2 class="text-2xl font-bold text-gray-800 mb-6">
        <i class="fas fa-users mr-2 text-green-600"></i> Daftar Pelanggan
    </h2>
    <div class="overflow-x-auto rounded-lg shadow-lg bg-white border border-gray-200">
        <table class="w-full bg-white shadow rounded-lg border border-gray-200">
            <thead class="bg-green-600 text-white">
                <tr>
                    <th class="p-3 text-left">Foto</th>
                    <th class="p-3 text-left">Nama Pelanggan</th>
                    <th class="p-3 text-left">Email</th>
                    <th class="p-3 text-left">Telepon</th>
                    <th class="p-3 text-left">Alamat</th>
                    <th class="p-3 text-left">Tanggal Bergabung</th>
                    <th class="p-3 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($customers && mysqli_num_rows($customers) > 0): ?>
                    <?php while($row = mysqli_fetch_assoc($customers)): ?>
                    <tr class="border-b hover:bg-green-50">
                        <td class="p-3">
                            <?php if($row['photo'] && file_exists("../assets/img/" . $row['photo'])): ?>
                                <img src="../assets/img/<?= htmlspecialchars($row['photo']); ?>" alt="<?= htmlspecialchars($row['name']); ?>" class="w-10 h-10 rounded-full object-cover" />
                            <?php else: ?>
                                <div class="w-10 h-10 bg-gray-200 flex items-center justify-center rounded-full text-gray-400">
                                    <i class="fas fa-user"></i>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="p-3 font-medium"><?= htmlspecialchars($row['name']); ?></td>
                        <td class="p-3"><?= htmlspecialchars($row['email']); ?></td>
                        <td class="p-3"><?= htmlspecialchars($row['phone']); ?></td>
                        <td class="p-3"><?= htmlspecialchars($row['address']); ?></td>
                        <td class="p-3"><?= date('d M Y H:i', strtotime($row['created_at'])); ?></td>
                        <td class="p-3 text-center">
                            <a href="customer_detail.php?id=<?= $row['id'] ?>" class="text-green-600 hover:text-green-800 mr-2" title="Lihat Detail Pelanggan">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="customer_edit.php?id=<?= $row['id'] ?>" class="text-blue-600 hover:text-blue-800 mr-2" title="Edit Pelanggan">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="customer_delete.php?id=<?= $row['id'] ?>" onclick="return confirm('Yakin ingin menghapus pelanggan ini?')" class="text-red-600 hover:text-red-800" title="Hapus Pelanggan">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="p-6 text-center text-gray-500">Tidak ada pelanggan.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
    $content = ob_get_contents();
    ob_end_clean();
    return $content;
}

// Function to render empty "Reports" content
function renderReportsContent() {
    ob_start();
    ?>
    <h2 class="text-2xl font-bold text-gray-800 mb-6">
        <i class="fas fa-chart-bar mr-2 text-green-600"></i> Laporan
    </h2>
    <div class="bg-white p-8 rounded-lg shadow-lg">
        <p class="text-gray-600">Halaman ini akan menampilkan berbagai laporan dan grafik penjualan di masa depan.</p>
        <p class="mt-4 text-gray-500">Fitur sedang dalam pengembangan...</p>
    </div>
    <?php
    $content = ob_get_contents();
    ob_end_clean();
    return $content;
}

// Function to render empty "Settings" content
function renderSettingsContent() {
    ob_start();
    ?>
    <h2 class="text-2xl font-bold text-gray-800 mb-6">
        <i class="fas fa-cog mr-2 text-green-600"></i> Pengaturan
    </h2>
    <div class="bg-white p-8 rounded-lg shadow-lg">
        <p class="text-gray-600">Halaman ini akan digunakan untuk mengatur profil, informasi toko, dan pengaturan lainnya.</p>
        <p class="mt-4 text-gray-500">Fitur sedang dalam pengembangan...</p>
    </div>
    <?php
    $content = ob_get_contents();
    ob_end_clean();
    return $content;
}

// --- END OF CONTENT FUNCTIONS ---

// --- HANDLE AJAX REQUESTS FOR CONTENT ---
if (isset($_GET['page'])) {
    if ($_GET['page'] == 'products') {
        echo renderProductsContent($conn);
    } elseif ($_GET['page'] == 'orders') {
        echo renderOrdersContent($conn);
    } elseif ($_GET['page'] == 'customers') {
        echo renderCustomersContent($conn);
    } elseif ($_GET['page'] == 'reports') {
        echo renderReportsContent();
    } elseif ($_GET['page'] == 'settings') {
        echo renderSettingsContent();
    } elseif ($_GET['page'] == 'dashboard') {
        // Recalculate dashboard data if needed, or pass existing vars
        // Note: For simplicity, we just pass the existing variables.
        echo renderDashboardContent($conn, $totalIncomeToday, $totalOrdersToday, $popularProducts, $weeklyStats, $recentOrders, $error, $pendingOrders, $totalCustomers, $newCustomersToday);
    }
    // Add other pages here (e.g., reports, settings)
    exit(); // Crucial: Stop execution to avoid rendering the full HTML page
}
// --- END OF AJAX HANDLER ---

// --- HANDLE FORM SUBMISSIONS FOR DYNAMIC FORMS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle form submissions from dynamically loaded content
    if (isset($_POST['update_status'])) {
        if (isset($_POST['order_id'])) {
            $id = $_POST['order_id'];
            $status = $_POST['status'];
            $stmt = $conn->prepare("UPDATE pemesanan SET status_pemesanan = ? WHERE id = ?");
            $stmt->bind_param("si", $status, $id);
            if ($stmt->execute()) {
                echo "Status pesanan berhasil diupdate.";
            } else {
                echo "Error: " . $stmt->error;
            }
            $stmt->close();
        } elseif (isset($_POST['customer_id'])) {
            $id = $_POST['customer_id'];
            $status = $_POST['status'];
            $stmt = $conn->prepare("UPDATE customers SET status = ? WHERE id = ?");
            $stmt->bind_param("si", $status, $id);
            if ($stmt->execute()) {
                echo "Status pelanggan berhasil diupdate.";
            } else {
                echo "Error: " . $stmt->error;
            }
            $stmt->close();
        }
        exit(); // Crucial: Stop execution after handling form submission
    }
}
// --- END OF FORM HANDLER ---

// --- MAIN HTML STRUCTURE ---
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Admin Dashboard - Ved EsTeh</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        .stat-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 10;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.4);
            padding-top: 60px;
        }
        .modal-content {
            background-color: #fefefe;
            margin: 5% auto;
            padding: 20px;
            border: 1px solid #888;
            width: 80%;
            max-width: 600px;
        }
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
        }
        .close:hover,
        .close:focus {
            color: black;
            text-decoration: none;
            cursor: pointer;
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
                <a href="#" class="nav-link flex items-center py-3 px-4 mb-1 rounded active" data-page="dashboard">
                    <i class="fas fa-tachometer-alt mr-3"></i> Dashboard
                </a>
                <a href="#" class="nav-link flex items-center py-3 px-4 mb-1 rounded" data-page="products">
                    <i class="fas fa-coffee mr-3"></i> Produk
                </a>
                <a href="#" class="nav-link flex items-center py-3 px-4 mb-1 rounded" data-page="orders">
                    <i class="fas fa-shopping-cart mr-3"></i> Pesanan
                </a>
                <a href="#" class="nav-link flex items-center py-3 px-4 mb-1 rounded" data-page="customers">
                    <i class="fas fa-users mr-3"></i> Pelanggan
                </a>
                <a href="#" class="nav-link flex items-center py-3 px-4 mb-1 rounded" data-page="reports">
                    <i class="fas fa-chart-bar mr-3"></i> Laporan
                </a>
                <a href="#" class="nav-link flex items-center py-3 px-4 mb-1 rounded" data-page="settings">
                    <i class="fas fa-cog mr-3"></i> Pengaturan
                </a>
            </nav>
        </div>
    </div>

    <main class="flex-1 ml-0 md:ml-64 p-6">
        <div id="main-content">
            <?php 
                // Display the default dashboard content on first load
                echo renderDashboardContent($conn, $totalIncomeToday, $totalOrdersToday, $popularProducts, $weeklyStats, $recentOrders, $error, $pendingOrders, $totalCustomers, $newCustomersToday);
            ?>
        </div>
    </main>

    <div id="notificationModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2 class="text-xl font-semibold mb-4">Pesanan Menunggu Konfirmasi</h2>
            <?php if (is_array($pendingOrders) && count($pendingOrders) > 0): ?>
                <ul class="divide-y divide-gray-200 max-h-96 overflow-y-auto">
                    <?php foreach ($pendingOrders as $order): ?>
                        <li class="py-3 flex justify-between items-center">
                            <div>
                                <p class="font-medium text-gray-800">Pesanan #<?= htmlspecialchars($order['id']) ?></p>
                                <p class="text-sm text-gray-600"><?= htmlspecialchars($order['nama_pemesan']) ?> - <?= htmlspecialchars($order['nama_produk']) ?> (<?= $order['jumlah'] ?> pcs)</p>
                                <p class="text-xs text-gray-500">Tanggal: <?= date('d M Y H:i', strtotime($order['tanggal_pemesanan'])) ?></p>
                            </div>
                            <a href="order_detail.php?id=<?= $order['id'] ?>" class="text-green-600 hover:text-green-800 font-semibold text-sm" title="Lihat Detail Pesanan">
                                Lihat
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="text-gray-600">Tidak ada pesanan yang menunggu konfirmasi.</p>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Function to load content dynamically
        function loadContent(page) {
            const mainContent = document.getElementById('main-content');
            mainContent.innerHTML = '<div class="flex justify-center items-center h-64"><i class="fas fa-spinner fa-spin mr-2 text-2xl text-green-600"></i><span class="text-lg">Memuat...</span></div>'; // Loading state with spinner
            
            // Add search parameter if exists
            let url = 'dashboard.php?page=' + page;
            const searchInput = document.getElementById('searchInput');
            if (searchInput && searchInput.value.trim() !== '') {
                url += '&search=' + encodeURIComponent(searchInput.value.trim());
            }
            
            fetch(url)
                .then(response => response.text())
                .then(html => {
                    mainContent.innerHTML = html;
                    // Re-initialize chart if the new content is the dashboard
                    if (page === 'dashboard') {
                        initializeChart();
                    }
                })
                .catch(err => {
                    console.error('Failed to load page content:', err);
                    mainContent.innerHTML = '<div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4">Terjadi kesalahan saat memuat konten.</div>';
                });
        }

        // Handle navigation clicks
        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                // Remove 'active' class from all links
                document.querySelectorAll('.nav-link').forEach(nav => nav.classList.remove('active'));
                // Add 'active' class to the clicked link
                this.classList.add('active');
                
                const page = this.getAttribute('data-page');
                loadContent(page);
            });
        });

        // Function to handle form submissions dynamically
        function handleFormSubmit(event, form) {
            event.preventDefault();
            const formData = new FormData(form);
            
            fetch(form.action, {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(result => {
                alert(result);
                // Reload the current page content after successful update
                const activeLink = document.querySelector('.nav-link.active');
                if (activeLink) {
                    loadContent(activeLink.getAttribute('data-page'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Gagal mengupdate. Silakan coba lagi.');
            });
            return false;
        }

        // Modal handling
        const modal = document.getElementById("notificationModal");
        const btn = document.getElementById("notificationButton");
        const span = document.getElementsByClassName("close")[0];

        if (btn) {
            btn.onclick = function() {
                modal.style.display = "block";
            }
        }

        if (span) {
            span.onclick = function() {
                modal.style.display = "none";
            }
        }

        window.onclick = function(event) {
            if (event.target == modal) {
                modal.style.display = "none";
            }
        }

        // Initialize Chart.js function
        function initializeChart() {
            const weeklyCtx = document.getElementById('weeklyChart');
            if (!weeklyCtx) return;
            
            const labels = [];
            const data = [];
            
            // PHP data passed to JS
            const weeklyStats = <?= json_encode(array_reverse($weeklyStats)) ?>;
            weeklyStats.forEach(stat => {
                labels.push(new Date(stat.order_date).toLocaleDateString('id-ID', { day: '2-digit', month: 'short' }));
                data.push(stat.daily_income || 0);
            });

            new Chart(weeklyCtx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Pendapatan (Rp)',
                        data: data,
                        backgroundColor: '#2e7d32',
                        borderColor: '#1a1a1a',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return 'Rp ' + value.toLocaleString('id-ID');
                                }
                            }
                        }
                    }
                }
            });
        }

        // Call the function on initial page load
        document.addEventListener('DOMContentLoaded', initializeChart);
    </script>
</body>
</html>