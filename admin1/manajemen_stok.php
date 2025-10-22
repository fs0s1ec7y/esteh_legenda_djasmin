<?php
// --- 1. DATA DUMMY PRODUK DAN STOK ---

$products = [
    [
        'id' => 'ET-001',
        'nama' => 'Es Teh Original',
        'harga' => 'Rp 7.000',
        'stok' => 450,
        'terjual' => 980,
        'status_stok' => 'Aman',
        'ikon' => '🧋',
        'color_class' => 'bg-teh-primary-dark/80 hover:bg-teh-primary-dark',
        'badge_color' => 'bg-green-500'
    ],
    [
        'id' => 'ET-002',
        'nama' => 'Es Teh Lemon',
        'harga' => 'Rp 9.000',
        'stok' => 120,
        'terjual' => 1500,
        'status_stok' => 'Peringatan',
        'ikon' => '🍋',
        'color_class' => 'bg-teh-secondary/80 hover:bg-teh-secondary',
        'badge_color' => 'bg-yellow-500'
    ],
    [
        'id' => 'ET-003',
        'nama' => 'Es Teh Cincau',
        'harga' => 'Rp 10.000',
        'stok' => 300,
        'terjual' => 750,
        'status_stok' => 'Aman',
        'ikon' => '🍮',
        'color_class' => 'bg-teh-primary/80 hover:bg-teh-primary',
        'badge_color' => 'bg-green-500'
    ],
    [
        'id' => 'ET-004',
        'nama' => 'Es Teh Leci',
        'harga' => 'Rp 12.000',
        'stok' => 45,
        'terjual' => 400,
        'status_stok' => 'Kritis',
        'ikon' => '🍒',
        'color_class' => 'bg-teh-accent-dark/80 hover:bg-teh-accent-dark',
        'badge_color' => 'bg-red-500'
    ],
    [
        'id' => 'ET-005',
        'nama' => 'Es Teh Tarik',
        'harga' => 'Rp 8.000',
        'stok' => 210,
        'terjual' => 620,
        'status_stok' => 'Aman',
        'ikon' => '☕',
        'color_class' => 'bg-teh-secondary-light/80 hover:bg-teh-secondary-light',
        'badge_color' => 'bg-green-500'
    ],
];

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Stok | Es Teh Energetic</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'teh-primary': '#2E8B57',
                        'teh-primary-dark': '#1A5D1A',
                        'teh-primary-light': '#7FB685',
                        'teh-accent': '#FF9F1C',
                        'teh-accent-dark': '#E67E00',
                        'teh-secondary': '#6A5ACD',
                        'teh-secondary-light': '#9370DB',
                        'teh-text-dark': '#2C3E50',
                        'teh-background-dark': '#34495E',
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <style>
        .full-bg-gradient {
            background: linear-gradient(135deg, #1A5D1A 0%, #2E8B57 100%);
        }
        .main-content-bg {
             background-color: rgba(52, 73, 94, 0.9);
             min-height: calc(100vh - 80px); /* Memastikan area konten minimal satu layar penuh */
        }
        .card-shadow-colored {
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
        }
        .card-shadow-colored:hover {
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            transform: translateY(-2px);
        }
        .sidebar-bg {
            background-color: var(--teh-primary-dark);
        }
    </style>
</head>
<body class="full-bg-gradient font-sans flex min-h-screen">

    <aside class="w-64 bg-teh-primary-dark p-6 text-white shadow-2xl hidden md:block border-r border-white/20">
        <div class="text-3xl font-extrabold mb-10 border-b pb-4 border-white/30">
            🍹 Es Teh Power
        </div>
        <nav>
            <ul>
                <li class="mb-3">
                    <a href="index.php" class="flex items-center p-3 rounded-lg bg-white/10 transition duration-300 hover:bg-white/20 transform hover:scale-[1.03]">
                        <span class="mr-3">📊</span> Dashboard Penjualan
                    </a>
                </li>
                <li class="mb-3">
                    <a href="manajemen_stok.php" class="flex items-center p-3 rounded-lg bg-teh-accent/70 font-bold transition duration-300 hover:bg-teh-accent-dark transform hover:scale-[1.03]">
                        <span class="mr-3">📦</span> Manajemen Stok
                    </a>
                </li>
                <li class="mb-3">
                    <a href="#" class="flex items-center p-3 rounded-lg bg-white/10 transition duration-300 hover:bg-white/20 transform hover:scale-[1.03]">
                        <span class="mr-3">⚙️</span> Pengaturan Akun
                    </a>
                </li>
            </ul>
        </nav>
    </aside>

    <main class="flex-1 p-6 md:p-10">
        <h1 class="text-4xl font-extrabold text-teh-accent mb-8 border-b pb-4 border-white/30">
            📦 Manajemen Stok Produk Es Teh
        </h1>

        <div class="flex flex-col md:flex-row justify-between items-center gap-4 mb-8">
            <button class="bg-teh-accent-dark text-white font-bold py-3 px-6 rounded-lg card-shadow-colored hover:bg-teh-accent w-full md:w-auto transition duration-300">
                + Tambah Produk Baru
            </button>
            <div class="relative w-full md:w-80">
                <input type="text" placeholder="Cari produk..." class="w-full bg-teh-primary-dark/50 text-white placeholder-white/70 py-3 px-4 rounded-lg border border-white/30 focus:outline-none focus:ring-2 focus:ring-teh-accent transition duration-300">
                <span class="absolute right-3 top-3 text-white/70">🔍</span>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">

            <?php foreach ($products as $product): ?>
            
            <div class="<?= $product['color_class'] ?> text-white p-6 rounded-xl card-shadow-colored border-b-4 border-teh-accent">
                
                <div class="flex justify-between items-start mb-4">
                    <div class="text-5xl">
                        <?= $product['ikon'] ?>
                    </div>
                    <span class="text-xs font-semibold px-3 py-1 rounded-full <?= $product['badge_color'] ?> text-white shadow-md">
                        <?= $product['status_stok'] ?>
                    </span>
                </div>

                <h2 class="text-2xl font-bold mb-1 border-b border-white/30 pb-2">
                    <?= $product['nama'] ?>
                </h2>

                <div class="space-y-3 mt-4 text-white/90">
                    <p class="flex justify-between items-center text-lg">
                        <span class="font-medium">Harga Jual:</span>
                        <span class="font-bold text-teh-accent"><?= $product['harga'] ?></span>
                    </p>
                    <p class="flex justify-between items-center text-lg">
                        <span class="font-medium">Stok Tersedia:</span>
                        <span class="font-extrabold text-white text-xl"><?= number_format($product['stok']) ?></span>
                    </p>
                    <p class="flex justify-between items-center text-sm border-t pt-2 border-white/20">
                        <span class="font-light">Total Terjual:</span>
                        <span class="font-medium"><?= number_format($product['terjual']) ?> unit</span>
                    </p>
                </div>
                
                <div class="mt-6 flex gap-3">
                    <button class="flex-1 bg-teh-accent text-teh-text-dark font-semibold py-2 rounded-lg hover:bg-teh-accent-dark hover:text-white transition duration-200">
                        Edit
                    </button>
                    <button class="flex-1 bg-red-600 text-white font-semibold py-2 rounded-lg hover:bg-red-700 transition duration-200">
                        Hapus
                    </button>
                    <button class="bg-teh-primary-light text-teh-text-dark font-semibold py-2 px-4 rounded-lg hover:opacity-80 transition duration-200" title="Restok">
                        ➕
                    </button>
                </div>
            </div>

            <?php endforeach; ?>

        </div>

        <div class="mt-12 pt-6 border-t border-white/20 text-center text-sm text-white/50">
            &copy; 2024 Es Teh Power Management System. Data simulasi PHP.
        </div>

    </main>
</body>
</html>