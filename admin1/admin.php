<?php
// =========================================================================
//                           ADMIN.PHP - ALL IN ONE (V3.0 with Mobile & Animation)
// =========================================================================

// --- 1. DATA DUMMY (DATA SAMA SEPERTI SEBELUMNYA) ---
$stats = [
    'total_penjualan' => 'Rp 8.750.000', 'jumlah_transaksi' => '420',
    'varian_terlaris' => 'Es Teh Lemon', 'pendapatan_hari_ini' => 'Rp 950.000',
    'persentase_kenaikan' => '5.2',
];
$weekly_data = [
    'Senin' => 1200, 'Selasa' => 1500, 'Rabu' => 900, 'Kamis' => 1800,
    'Jumat' => 2100, 'Sabtu' => 2500, 'Minggu' => 1100,
];
$all_sales = [
    ['id' => 1010, 'produk' => 'Es Teh Lemon', 'jumlah' => 2, 'total' => 'Rp 18.000', 'waktu' => '13:00', 'tanggal' => '27/09/2025'],
    ['id' => 1009, 'produk' => 'Es Teh Original', 'jumlah' => 4, 'total' => 'Rp 28.000', 'waktu' => '12:45', 'tanggal' => '27/09/2025'],
    ['id' => 1008, 'produk' => 'Es Teh Cincau', 'jumlah' => 1, 'total' => 'Rp 10.000', 'waktu' => '12:15', 'tanggal' => '26/09/2025'],
    ['id' => 1007, 'produk' => 'Es Teh Leci', 'jumlah' => 3, 'total' => 'Rp 36.000', 'waktu' => '11:00', 'tanggal' => '26/09/2025'],
    ['id' => 1006, 'produk' => 'Es Teh Tarik', 'jumlah' => 2, 'total' => 'Rp 16.000', 'waktu' => '10:30', 'tanggal' => '25/09/2025'],
];
$recent_sales = array_slice($all_sales, 0, 3);
$products = [
    ['id' => 'ET-001', 'nama' => 'Es Teh Original', 'harga' => 'Rp 7.000', 'stok' => 450, 'terjual' => 980, 'status_stok' => 'Aman', 'ikon' => '🧋', 'color_class' => 'bg-teh-primary-dark/80 hover:bg-teh-primary-dark', 'badge_color' => 'bg-green-600'],
    ['id' => 'ET-002', 'nama' => 'Es Teh Lemon', 'harga' => 'Rp 9.000', 'stok' => 120, 'terjual' => 1500, 'status_stok' => 'Peringatan', 'ikon' => '🍋', 'color_class' => 'bg-teh-secondary/80 hover:bg-teh-secondary', 'badge_color' => 'bg-yellow-500'],
    ['id' => 'ET-004', 'nama' => 'Es Teh Leci', 'harga' => 'Rp 12.000', 'stok' => 45, 'terjual' => 400, 'status_stok' => 'Kritis', 'ikon' => '🍒', 'color_class' => 'bg-teh-accent-dark/80 hover:bg-teh-accent-dark', 'badge_color' => 'bg-red-600'],
];
$settings = [
    'nama_toko' => 'Es Teh Power Outlet 1', 'email_admin' => 'admin.powerteh@example.com',
    'target_harian' => '1000000', 'warna_tema' => 'Hijau Daun Teh',
];
$active_sessions = [
    ['id' => 1, 'perangkat' => 'Chrome di Windows 10', 'lokasi' => 'Jakarta, Indonesia', 'waktu' => 'Aktif Sekarang', 'is_current' => true],
    ['id' => 2, 'perangkat' => 'Safari di iPhone', 'lokasi' => 'Bandung, Indonesia', 'waktu' => '1 jam lalu', 'is_current' => false],
];
$users = [
    ['id' => 1, 'nama' => 'Bagas Pamungkas', 'email' => 'bagas.p@mail.com', 'terdaftar' => '12/05/2024', 'aktif' => true, 'total_pesanan' => 15, 'pesanan_terakhir' => 'Es Teh Lemon', 'riwayat' => [['id_pesanan' => 'P-005', 'tanggal' => '25/09/2025', 'total' => 'Rp 36.000', 'status' => 'Selesai'], ['id_pesanan' => 'P-004', 'tanggal' => '10/09/2025', 'total' => 'Rp 27.000', 'status' => 'Selesai'],]],
    ['id' => 3, 'nama' => 'Faisal Rahman', 'email' => 'faisal.r@mail.com', 'terdaftar' => '20/12/2023', 'aktif' => false, 'total_pesanan' => 5, 'pesanan_terakhir' => 'N/A', 'riwayat' => [['id_pesanan' => 'P-001', 'tanggal' => '01/01/2024', 'total' => 'Rp 15.000', 'status' => 'Selesai'],]],
];


// --- 2. LOGIKA ROUTING ---
$page = $_GET['page'] ?? 'dashboard';
function getPageTitle($page) {
    $titles = ['dashboard' => '📊 Dashboard Penjualan', 'stok' => '📦 Manajemen Stok Produk', 'pengaturan' => '⚙️ Pengaturan Sistem Admin', 'pengguna' => '👥 Daftar Pelanggan & Pengguna',];
    return $titles[$page] ?? 'Dashboard Admin';
}
$current_title = getPageTitle($page);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $current_title; ?> | Es Teh Energetic</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.7.0/dist/chart.min.js"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'teh-primary': '#2E8B57', 'teh-primary-dark': '#1A5D1A',
                        'teh-primary-light': '#7FB685', 'teh-accent': '#FF9F1C',
                        'teh-accent-dark': '#E67E00', 'teh-secondary': '#6A5ACD',
                        'teh-secondary-light': '#9370DB', 'teh-text-dark': '#2C3E50',
                        'teh-background-dark': '#34495E',
                    },
                    fontFamily: { sans: ['Inter', 'sans-serif'], },
                    keyframes: {
                        'slide-up': {
                            '0%': { transform: 'translateY(20px)', opacity: '0' },
                            '100%': { transform: 'translateY(0)', opacity: '1' },
                        }
                    },
                    animation: {
                        'slide-up': 'slide-up 0.5s ease-out',
                        'slide-up-slow': 'slide-up 0.7s ease-out',
                    }
                }
            }
        }
    </script>
    <style>
        .full-bg-gradient { background: linear-gradient(135deg, #1A5D1A 0%, #2E8B57 100%); }
        .content-card, .setting-card { background-color: rgba(52, 73, 94, 0.9); box-shadow: 0 5px 20px rgba(0, 0, 0, 0.3); }
        .card-shadow-colored { box-shadow: 0 5px 20px rgba(0, 0, 0, 0.2); transition: all 0.3s ease; }
        .card-shadow-colored:hover { box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3); transform: translateY(-2px); }
        .card-gradient-1 { background: linear-gradient(145deg, #FF9F1C 0%, #E67E00 100%); color: #FFFFFF; }
        .card-gradient-2 { background: linear-gradient(145deg, #6A5ACD 0%, #9370DB 100%); color: #FFFFFF; }
        .card-gradient-3 { background: linear-gradient(145deg, #7FB685 0%, #2E8B57 100%); color: #1A5D1A; }
        .input-style { background-color: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.3); color: white; padding: 10px; border-radius: 6px; transition: all 0.2s; }
        .input-style:focus { outline: none; border-color: #FF9F1C; box-shadow: 0 0 0 3px rgba(255, 159, 28, 0.5); }
        .table-header { background-color: #1A5D1A; color: white; text-transform: uppercase; font-size: 0.875rem; }
        .modal { background-color: rgba(0, 0, 0, 0.7); }
        
        /* CSS Kustom untuk Sidebar Mobile */
        .sidebar {
            /* Transisi untuk efek slide */
            transition: transform 0.3s ease-out;
            transform: translateX(-100%);
            /* Overlay penuh di mobile */
            z-index: 40; 
            position: fixed;
            height: 100vh;
        }
        .sidebar.open {
            transform: translateX(0);
        }
        .sidebar-backdrop {
            /* Untuk menutup konten di belakang sidebar */
            position: fixed;
            inset: 0;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 30;
            display: none;
        }
        .sidebar.open + .sidebar-backdrop {
            display: block;
        }
    </style>
</head>
<body class="full-bg-gradient font-sans flex min-h-screen">

    <aside id="sidebar" class="w-64 bg-teh-primary-dark p-6 text-white shadow-2xl md:static border-r border-white/20 sidebar md:transform-none">
        <div class="text-3xl font-extrabold mb-10 border-b pb-4 border-white/30 flex justify-between items-center">
            🍹 Es Teh Power
            <button onclick="toggleSidebar()" class="md:hidden text-2xl text-white/70 hover:text-white">&times;</button>
        </div>
        <nav>
            <?php
            $nav_items = [
                'dashboard' => ['label' => 'Dashboard Penjualan', 'icon' => '📊', 'color_class' => 'bg-teh-accent/70'],
                'stok' => ['label' => 'Manajemen Stok', 'icon' => '📦', 'color_class' => 'bg-teh-accent/70'],
                'pengguna' => ['label' => 'Manajemen Pengguna', 'icon' => '👥', 'color_class' => 'bg-teh-secondary/70'],
                'pengaturan' => ['label' => 'Pengaturan Akun', 'icon' => '⚙️', 'color_class' => 'bg-teh-accent/70'],
            ];
            ?>
            <ul>
                <?php foreach ($nav_items as $key => $item): ?>
                <li class="mb-3">
                    <?php
                        $active_class = ($page == $key) ? $item['color_class'] . ' font-bold' : 'bg-white/10';
                    ?>
                    <a href="?page=<?= $key; ?>" class="flex items-center p-3 rounded-lg <?= $active_class ?> transition duration-300 hover:bg-white/20 transform hover:scale-[1.03]">
                        <span class="mr-3"><?= $item['icon']; ?></span> <?= $item['label']; ?>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
        </nav>
    </aside>
    <div id="sidebar-backdrop" class="sidebar-backdrop md:hidden" onclick="toggleSidebar()"></div>

    <main class="flex-1 p-6 md:p-10">
        <header class="md:hidden flex justify-between items-center mb-6 pb-2 border-b border-white/30">
            <h1 class="text-2xl font-extrabold text-teh-accent"><?= $current_title; ?></h1>
            <button onclick="toggleSidebar()" class="text-white text-3xl">☰</button>
        </header>

        <h1 class="hidden md:block text-4xl font-extrabold <?= ($page == 'pengguna') ? 'text-teh-secondary' : 'text-teh-accent' ?> mb-8 border-b pb-4 border-white/30">
            <?= $current_title; ?>
        </h1>

        <?php
        // =========================================================================
        //                              KONTEN HALAMAN
        // =========================================================================

        if ($page == 'dashboard'):
        ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-10">
                <div class="p-6 rounded-xl card-shadow-colored card-gradient-1 border-l-4 border-teh-primary animation-slide-up">
                    <p class="text-sm font-medium text-white/80">Total Pendapatan</p>
                    <p class="text-3xl font-bold mt-1"><?= $stats['total_penjualan']; ?></p>
                    <p class="text-xs mt-2 font-semibold">▲ <?= $stats['persentase_kenaikan']; ?>% dari bulan lalu</p>
                </div>
                <div class="p-6 rounded-xl card-shadow-colored card-gradient-2 border-l-4 border-teh-accent animation-slide-up" style="animation-delay: 0.1s;">
                    <p class="text-sm font-medium text-white/80">Total Transaksi</p>
                    <p class="text-3xl font-bold mt-1"><?= $stats['jumlah_transaksi']; ?></p>
                    <p class="text-xs mt-2 font-semibold">Semangat terus melayani pelanggan!</p>
                </div>
                <div class="p-6 rounded-xl card-shadow-colored card-gradient-3 border-l-4 border-teh-secondary animation-slide-up" style="animation-delay: 0.2s;">
                    <p class="text-sm font-medium opacity-80">Varian Terlaris</p>
                    <p class="text-2xl font-bold mt-2"><?= $stats['varian_terlaris']; ?> 🍋</p>
                    <p class="text-xs mt-2 opacity-80">Fokus stok untuk varian ini</p>
                </div>
                <div class="bg-teh-primary-dark p-6 rounded-xl card-shadow-colored text-white border-l-4 border-teh-accent animation-slide-up" style="animation-delay: 0.3s;">
                    <p class="text-sm font-medium opacity-90">Pendapatan Hari Ini</p>
                    <p class="text-3xl font-extrabold mt-1"><?= $stats['pendapatan_hari_ini']; ?></p>
                    <p class="text-xs mt-2 font-semibold text-teh-accent">Target harian tercapai!</p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 content-card p-6 rounded-xl card-shadow-colored animation-slide-up-slow">
                    <h2 class="text-2xl font-semibold text-teh-primary-light mb-4 border-b pb-3 border-white/20">📈 Tren Penjualan Mingguan</h2>
                    <div class="h-80">
                        <canvas id="weeklySalesChart"></canvas>
                    </div>
                </div>
                <div class="lg:col-span-1 content-card p-6 rounded-xl card-shadow-colored animation-slide-up-slow" style="animation-delay: 0.1s;">
                    <h2 class="text-2xl font-semibold text-teh-primary-light mb-4 border-b pb-3 border-white/20">📜 3 Transaksi Terbaru</h2>
                    <ul class="space-y-3">
                        <?php foreach ($recent_sales as $sale): ?>
                        <li class="flex justify-between items-center p-3 rounded-lg bg-teh-primary/80 text-white transition duration-300 hover:bg-teh-primary">
                            <div>
                                <p class="font-semibold text-white"><?= $sale['produk']; ?></p>
                                <p class="text-xs text-white/70">#<?= $sale['id']; ?> - <?= $sale['waktu']; ?></p>
                            </div>
                            <div class="text-right">
                                <p class="font-bold text-teh-accent"><?= $sale['total']; ?></p>
                                <span class="text-xs font-medium bg-teh-accent-dark text-white px-2 py-0.5 rounded-full">x<?= $sale['jumlah']; ?></span>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <button onclick="showAllSalesModal()" class="w-full mt-6 bg-teh-accent text-teh-text-dark py-3 rounded-lg font-bold hover:bg-teh-accent-dark hover:text-white transition duration-300 card-shadow-colored">
                        Lihat Semua Laporan
                    </button>
                </div>
            </div>

        <?php elseif ($page == 'stok'): ?>
            <div class="flex flex-col md:flex-row justify-between items-center gap-4 mb-8">
                <button onclick="showAddProductModal()" class="bg-teh-accent-dark text-white font-bold py-3 px-6 rounded-lg card-shadow-colored hover:bg-teh-accent w-full md:w-auto transition duration-300">
                    + Tambah Produk Baru
                </button>
                <div class="relative w-full md:w-80">
                    <input type="text" placeholder="Cari produk..." class="w-full bg-teh-primary-dark/50 text-white placeholder-white/70 py-3 px-4 rounded-lg border border-white/30 focus:outline-none focus:ring-2 focus:ring-teh-accent transition duration-300">
                    <span class="absolute right-3 top-3 text-white/70">🔍</span>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                <?php foreach ($products as $index => $product): ?>
                <div class="<?= $product['color_class'] ?> text-white p-6 rounded-xl card-shadow-colored border-b-4 border-teh-accent animation-slide-up" style="animation-delay: <?= 0.1 * $index ?>s;">
                    <div class="flex justify-between items-start mb-4">
                        <div class="text-5xl"><?= $product['ikon'] ?></div>
                        <span class="text-xs font-semibold px-3 py-1 rounded-full <?= $product['badge_color'] ?> text-white shadow-md">
                            <?= $product['status_stok'] ?>
                        </span>
                    </div>
                    <h2 class="text-2xl font-bold mb-1 border-b border-white/30 pb-2"><?= $product['nama'] ?></h2>
                    <div class="space-y-3 mt-4 text-white/90">
                        <p class="flex justify-between items-center text-lg">
                            <span class="font-medium">Harga Jual:</span>
                            <span class="font-bold text-teh-accent"><?= $product['harga'] ?></span>
                        </p>
                        <p class="flex justify-between items-center text-lg">
                            <span class="font-medium">Stok Tersedia:</span>
                            <span class="font-extrabold text-white text-xl"><?= number_format($product['stok']) ?></span>
                        </p>
                    </div>
                    <div class="mt-6 flex gap-3">
                        <button class="flex-1 bg-teh-accent text-teh-text-dark font-semibold py-2 rounded-lg hover:bg-teh-accent-dark hover:text-white transition duration-200">Edit</button>
                        <button class="flex-1 bg-red-600 text-white font-semibold py-2 rounded-lg hover:bg-red-700 transition duration-200">Hapus</button>
                        <button class="bg-teh-primary-light text-teh-text-dark font-semibold py-2 px-4 rounded-lg hover:opacity-80 transition duration-200" title="Restok">➕</button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

        <?php elseif ($page == 'pengaturan'): ?>
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 space-y-6">
                    <div class="setting-card p-8 rounded-xl text-white animation-slide-up">
                        <h2 class="text-2xl font-bold text-teh-primary-light mb-6 border-b pb-3 border-white/20">Informasi Toko</h2>
                        <form action="#" method="POST" class="space-y-6">
                            <div>
                                <label for="nama_toko" class="block text-sm font-medium mb-2">Nama Toko</label>
                                <input type="text" id="nama_toko" name="nama_toko" value="<?= $settings['nama_toko']; ?>" class="w-full input-style" required>
                            </div>
                            <div>
                                <label for="target_harian" class="block text-sm font-medium mb-2">Target Pendapatan Harian (Rp)</label>
                                <input type="number" id="target_harian" name="target_harian" value="<?= $settings['target_harian']; ?>" class="w-full input-style" required>
                            </div>
                            <button type="submit" class="bg-teh-accent-dark text-white font-bold py-3 px-6 rounded-lg hover:bg-teh-accent transition duration-300 shadow-md">Simpan Perubahan Toko</button>
                        </form>
                    </div>

                    <div class="setting-card p-8 rounded-xl text-white animation-slide-up" style="animation-delay: 0.1s;">
                        <h2 class="text-2xl font-bold text-teh-primary-light mb-6 border-b pb-3 border-white/20">Sesi Aktif Anda 🔐</h2>
                        <ul class="space-y-4">
                            <?php foreach ($active_sessions as $session): ?>
                            <li class="flex justify-between items-center p-4 rounded-lg <?= $session['is_current'] ? 'bg-teh-secondary/70 border-l-4 border-teh-accent' : 'bg-white/10' ?>">
                                <div>
                                    <p class="font-semibold"><?= $session['perangkat'] ?></p>
                                    <p class="text-sm <?= $session['is_current'] ? 'text-white' : 'text-white/70' ?>">
                                        <?= $session['lokasi'] ?> — <?= $session['waktu'] ?>
                                    </p>
                                </div>
                                <?php if ($session['is_current']): ?>
                                    <span class="text-xs font-bold px-3 py-1 rounded-full bg-teh-accent-dark text-white">Sesi Ini</span>
                                <?php else: ?>
                                    <button class="bg-red-600 text-white text-sm py-1 px-3 rounded-lg hover:bg-red-700 transition duration-200">
                                        Keluar
                                    </button>
                                <?php endif; ?>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>

                <div class="lg:col-span-1 setting-card p-8 rounded-xl text-white animation-slide-up" style="animation-delay: 0.2s;">
                     <h2 class="text-2xl font-bold text-teh-primary-light mb-6 border-b pb-3 border-white/20">Akun & Keamanan</h2>
                    <form action="#" method="POST" class="space-y-6">
                        <div>
                            <label for="email_admin" class="block text-sm font-medium mb-2">Email Admin</label>
                            <input type="email" id="email_admin" name="email_admin" value="<?= $settings['email_admin']; ?>" class="w-full input-style" required>
                        </div>
                        <div>
                            <label for="password_baru" class="block text-sm font-medium mb-2">Ganti Kata Sandi Baru</label>
                            <input type="password" id="password_baru" name="password_baru" placeholder="Masukkan password baru" class="w-full input-style" required>
                        </div>
                        <button type="submit" class="bg-teh-secondary text-white font-bold py-3 px-6 rounded-lg hover:bg-teh-secondary-light transition duration-300 shadow-md w-full">Update Kata Sandi</button>
                        <div class="pt-4 border-t border-white/20">
                            <p class="text-sm text-white/70 mb-3">Keluar dari semua sesi untuk keamanan.</p>
                            <button class="bg-red-600 text-white font-bold py-3 px-6 rounded-lg hover:bg-red-700 transition duration-300 shadow-md w-full">Logout dari Semua Perangkat</button>
                        </div>
                    </form>
                </div>
            </div>

        <?php elseif ($page == 'pengguna'): ?>
            <div class="flex flex-col md:flex-row justify-between items-center gap-4 mb-6 p-4 rounded-xl content-card border-l-4 border-teh-accent">
                <div class="text-white text-lg font-semibold">
                    Total Pengguna: <?= count($users) ?>
                </div>
                <div class="relative w-full md:w-80">
                    <input type="text" placeholder="Cari nama atau email..." class="w-full bg-teh-primary-dark/50 text-white placeholder-white/70 py-3 px-4 rounded-lg border border-white/30 focus:outline-none focus:ring-2 focus:ring-teh-accent transition duration-300">
                    <span class="absolute right-3 top-3 text-white/70">🔍</span>
                </div>
            </div>

            <div class="content-card overflow-x-auto rounded-xl shadow-lg animation-slide-up">
                <table class="min-w-full divide-y divide-white/20">
                    <thead class="table-header">
                        <tr>
                            <th class="py-3 px-6 text-left tracking-wider">Nama & Email</th>
                            <th class="py-3 px-6 text-center tracking-wider hidden sm:table-cell whitespace-nowrap">Terdaftar Sejak</th>
                            <th class="py-3 px-6 text-center tracking-wider whitespace-nowrap">Total Pesanan</th>
                            <th class="py-3 px-6 text-center tracking-wider">Status</th>
                            <th class="py-3 px-6 text-center tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/10 text-white">
                        <?php foreach ($users as $user): ?>
                        <tr class="transition duration-300 hover:bg-white/10">
                            <td class="py-4 px-6 min-w-[150px]">
                                <p class="font-semibold text-lg"><?= $user['nama'] ?></p>
                                <p class="text-sm text-white/70"><?= $user['email'] ?></p>
                            </td>
                            <td class="py-4 px-6 text-center hidden sm:table-cell"><?= $user['terdaftar'] ?></td>
                            <td class="py-4 px-6 text-center font-bold text-teh-accent"><?= $user['total_pesanan'] ?></td>
                            <td class="py-4 px-6 text-center">
                                <?php if ($user['aktif']): ?>
                                    <span class="px-3 py-1 text-xs font-semibold rounded-full bg-green-600 shadow-md">Aktif</span>
                                <?php else: ?>
                                    <span class="px-3 py-1 text-xs font-semibold rounded-full bg-red-600 shadow-md">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-4 px-6 text-center">
                                <button
                                    onclick="showUserHistoryModal(<?= htmlspecialchars(json_encode($user)) ?>)"
                                    class="bg-teh-secondary text-white py-2 px-4 text-sm rounded-lg hover:bg-teh-secondary-light transition duration-200 shadow-md whitespace-nowrap"
                                >
                                    Riwayat Detail
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>

        <div class="mt-12 pt-6 border-t border-white/20 text-center text-sm text-white/50">
            &copy; 2025 Es Teh Power Management System. Data simulasi PHP.
        </div>
    </main>


    <div id="allSalesModal" class="modal fixed inset-0 z-50 flex items-center justify-center hidden">
        <div class="bg-teh-background-dark p-8 rounded-xl shadow-2xl w-full max-w-2xl mx-4 border-t-8 border-teh-accent">
            <h3 class="text-2xl font-bold text-teh-accent border-b pb-3 mb-4 border-white/20">Semua Laporan Penjualan 📈</h3>
            
            <div class="max-h-96 overflow-y-auto pr-2 overflow-x-auto">
                <table class="min-w-full divide-y divide-white/20">
                    <thead class="table-header sticky top-0">
                        <tr>
                            <th class="py-2 px-4 text-left">ID</th>
                            <th class="py-2 px-4 text-left">Produk</th>
                            <th class="py-2 px-4 text-center">Jumlah</th>
                            <th class="py-2 px-4 text-right">Total</th>
                            <th class="py-2 px-4 text-right whitespace-nowrap">Waktu & Tgl</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/10 text-white text-sm">
                        <?php foreach ($all_sales as $sale): ?>
                        <tr class="hover:bg-white/10">
                            <td class="py-2 px-4 font-semibold"><?= $sale['id'] ?></td>
                            <td class="py-2 px-4 whitespace-nowrap"><?= $sale['produk'] ?></td>
                            <td class="py-2 px-4 text-center"><?= $sale['jumlah'] ?></td>
                            <td class="py-2 px-4 text-right font-bold text-teh-accent whitespace-nowrap"><?= $sale['total'] ?></td>
                            <td class="py-2 px-4 text-right text-white/70 whitespace-nowrap"><?= $sale['tanggal'] ?> <?= $sale['waktu'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <button onclick="hideModal('allSalesModal')" class="mt-6 w-full bg-teh-accent-dark text-white py-3 rounded-lg font-semibold hover:bg-teh-accent transition duration-300">
                Tutup Laporan
            </button>
        </div>
    </div>


    <div id="addProductModal" class="modal fixed inset-0 z-50 flex items-center justify-center hidden">
        <div class="bg-teh-background-dark p-8 rounded-xl shadow-2xl w-full max-w-md mx-4 border-t-8 border-teh-primary">
            <h3 class="text-2xl font-bold text-teh-primary-light border-b pb-3 mb-6 border-white/20">Tambah Produk Baru 🥤</h3>
            
            <form action="#" method="POST" class="space-y-4 text-white">
                <div>
                    <label for="new_nama" class="block text-sm font-medium mb-2">Nama Produk</label>
                    <input type="text" id="new_nama" name="new_nama" placeholder="Es Teh ..." class="w-full input-style" required>
                </div>
                <div>
                    <label for="new_harga" class="block text-sm font-medium mb-2">Harga Jual (Rp)</label>
                    <input type="number" id="new_harga" name="new_harga" placeholder="9000" class="w-full input-style" required>
                </div>
                <div>
                    <label for="new_stok" class="block text-sm font-medium mb-2">Stok Awal</label>
                    <input type="number" id="new_stok" name="new_stok" placeholder="100" class="w-full input-style" required>
                </div>
                
                <div class="flex gap-4 pt-4">
                    <button type="submit" class="flex-1 bg-teh-primary text-white font-bold py-3 rounded-lg hover:bg-teh-primary-dark transition duration-300 shadow-md">
                        Simpan Produk
                    </button>
                    <button type="button" onclick="hideModal('addProductModal')" class="bg-gray-500 text-white font-bold py-3 px-6 rounded-lg hover:bg-gray-600 transition duration-300">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div id="userHistoryModal" class="modal fixed inset-0 z-50 flex items-center justify-center hidden">
        <div class="bg-teh-background-dark p-8 rounded-xl shadow-2xl w-full max-w-lg mx-4 border-t-8 border-teh-secondary">
            <div class="flex justify-between items-start border-b pb-3 mb-4 border-white/20">
                <h3 class="text-2xl font-bold text-teh-secondary" id="modalUserName"></h3>
                <button onclick="hideModal('userHistoryModal')" class="text-white text-3xl font-light hover:text-red-500 transition duration-200">&times;</button>
            </div>
            
            <div class="text-white/80 mb-4">
                <p class="mb-1"><span class="font-semibold text-teh-primary-light">Email:</span> <span id="modalUserEmail"></span></p>
                <p><span class="font-semibold text-teh-primary-light">Pesanan Terakhir:</span> <span id="modalLastOrder"></span></p>
            </div>

            <h4 class="text-lg font-semibold text-teh-primary-light mb-3">Riwayat Pesanan:</h4>
            
            <div class="max-h-60 overflow-y-auto pr-2" id="modalHistoryBody"></div>
            
            <button onclick="hideModal('userHistoryModal')" class="mt-6 w-full bg-teh-secondary text-white py-3 rounded-lg font-semibold hover:bg-teh-secondary-light transition duration-300">
                Tutup
            </button>
        </div>
    </div>


    <script>
        // Logika Sidebar Mobile
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('open');
            // Backdrop sudah diatur otomatis oleh CSS
        }

        // Fungsi Umum Modal
        function showModal(id) {
            document.getElementById(id).classList.remove('hidden');
        }
        function hideModal(id) {
            document.getElementById(id).classList.add('hidden');
        }
        
        // Menutup modal saat mengklik di luar area modal
        document.querySelectorAll('.modal').forEach(modal => {
             modal.addEventListener('click', function(e) {
                if (e.target.classList.contains('modal')) {
                    e.target.classList.add('hidden');
                }
            });
        });


        // 1. Dashboard Modal Logic
        function showAllSalesModal() { showModal('allSalesModal'); }
        // 2. Stok Modal Logic
        function showAddProductModal() { showModal('addProductModal'); }

        // 3. Pengguna Modal Logic
        window.showUserHistoryModal = function(userData) {
            const user = userData;
            document.getElementById('modalUserName').textContent = user.nama + " (ID: " + user.id + ")";
            document.getElementById('modalUserEmail').textContent = user.email;
            document.getElementById('modalLastOrder').textContent = user.pesanan_terakhir || 'Belum ada';

            const historyBody = document.getElementById('modalHistoryBody');
            historyBody.innerHTML = '';
            
            if (user.riwayat && user.riwayat.length > 0) {
                user.riwayat.forEach(item => {
                    const statusClass = item.status === 'Selesai' ? 'bg-teh-primary-light' : 'bg-red-500';
                    const row = `
                        <div class="flex justify-between items-center p-3 mb-2 rounded-lg ${item.status === 'Selesai' ? 'bg-white/10' : 'bg-white/5'}">
                            <div>
                                <p class="font-bold">${item.id_pesanan} <span class="text-sm font-normal text-white/70">(${item.tanggal})</span></p>
                                <p class="text-xs text-white/50">Total: ${item.total}</p>
                            </div>
                            <span class="text-xs font-semibold px-3 py-1 rounded-full ${statusClass} text-teh-text-dark">
                                ${item.status}
                            </span>
                        </div>
                    `;
                    historyBody.innerHTML += row;
                });
            } else {
                 historyBody.innerHTML = '<p class="text-white/70 text-center py-4">Belum ada riwayat pesanan.</p>';
            }
            showModal('userHistoryModal');
        };


        // Logika Chart.js (Hanya di dashboard)
        if ('<?= $page ?>' === 'dashboard') {
            const ctx = document.getElementById('weeklySalesChart').getContext('2d');
            const weeklyData = <?= json_encode($weekly_data); ?>;
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: Object.keys(weeklyData),
                    datasets: [{
                        label: 'Penjualan (x1000 IDR)',
                        data: Object.values(weeklyData),
                        backgroundColor: 'rgba(255, 159, 28, 0.3)',
                        borderColor: '#FF9F1C',
                        borderWidth: 3, tension: 0.4, fill: true,
                        pointBackgroundColor: '#6A5ACD', pointBorderColor: '#fff', pointRadius: 5,
                    }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { labels: { color: '#FFFFFF' } }, tooltip: { backgroundColor: '#1A5D1A' } },
                    scales: {
                        y: { beginAtZero: true, grid: { color: 'rgba(255, 255, 255, 0.2)' }, ticks: { color: '#FFFFFF' }, title: { display: true, text: 'Pendapatan (x1000 IDR)', color: '#FFFFFF' } },
                        x: { grid: { display: false }, ticks: { color: '#FFFFFF' }, title: { display: true, text: 'Hari', color: '#FFFFFF' } }
                    }
                }
            });
        }
    </script>
</body>
</html>