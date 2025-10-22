<?php
// --- 1. DATA DUMMY PENGATURAN ---

// Data dummy untuk diisi di formulir
$settings = [
    'nama_toko' => 'Es Teh Power Outlet 1',
    'email_admin' => 'admin.powerteh@example.com',
    'target_harian' => '1000000', // Rp 1.000.000
    'warna_tema' => 'Hijau Daun Teh',
];

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Admin | Es Teh Energetic</title>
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
        .sidebar-bg {
            background-color: var(--teh-primary-dark);
        }
        .setting-card {
            background-color: rgba(52, 73, 94, 0.9); /* teh-background-dark semi-transparan */
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.3);
        }
        .input-style {
            /* Styling untuk field input agar cocok dengan tema gelap */
            background-color: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: white;
            padding: 10px;
            border-radius: 6px;
            transition: all 0.2s;
        }
        .input-style:focus {
            outline: none;
            border-color: #FF9F1C; /* Fokus ke warna aksen */
            box-shadow: 0 0 0 3px rgba(255, 159, 28, 0.5);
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
                    <a href="manajemen_stok.php" class="flex items-center p-3 rounded-lg bg-white/10 transition duration-300 hover:bg-white/20 transform hover:scale-[1.03]">
                        <span class="mr-3">📦</span> Manajemen Stok
                    </a>
                </li>
                <li class="mb-3">
                    <a href="pengaturan.php" class="flex items-center p-3 rounded-lg bg-teh-accent/70 font-bold transition duration-300 hover:bg-teh-accent-dark transform hover:scale-[1.03]">
                        <span class="mr-3">⚙️</span> Pengaturan Akun
                    </a>
                </li>
            </ul>
        </nav>
    </aside>

    <main class="flex-1 p-6 md:p-10">
        <h1 class="text-4xl font-extrabold text-teh-accent mb-8 border-b pb-4 border-white/30">
            ⚙️ Pengaturan Sistem Admin
        </h1>
        
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <div class="lg:col-span-2 setting-card p-8 rounded-xl text-white">
                <h2 class="text-2xl font-bold text-teh-primary-light mb-6 border-b pb-3 border-white/20">
                    Informasi Toko
                </h2>
                <form action="#" method="POST" class="space-y-6">
                    <div>
                        <label for="nama_toko" class="block text-sm font-medium mb-2">Nama Toko</label>
                        <input type="text" id="nama_toko" name="nama_toko" value="<?= $settings['nama_toko']; ?>" class="w-full input-style" required>
                    </div>
                    <div>
                        <label for="email_admin" class="block text-sm font-medium mb-2">Email Kontak Admin</label>
                        <input type="email" id="email_admin" name="email_admin" value="<?= $settings['email_admin']; ?>" class="w-full input-style" required>
                    </div>
                    <div>
                        <label for="target_harian" class="block text-sm font-medium mb-2">Target Pendapatan Harian (Rp)</label>
                        <input type="number" id="target_harian" name="target_harian" value="<?= $settings['target_harian']; ?>" class="w-full input-style" required>
                    </div>
                    
                    <button type="submit" class="bg-teh-accent-dark text-white font-bold py-3 px-6 rounded-lg hover:bg-teh-accent transition duration-300 shadow-md">
                        Simpan Perubahan Toko
                    </button>
                </form>
            </div>

            <div class="lg:col-span-1 setting-card p-8 rounded-xl text-white">
                 <h2 class="text-2xl font-bold text-teh-primary-light mb-6 border-b pb-3 border-white/20">
                    Akun & Keamanan
                </h2>
                <form action="#" method="POST" class="space-y-6">
                    <div>
                        <label for="password_baru" class="block text-sm font-medium mb-2">Ganti Kata Sandi Baru</label>
                        <input type="password" id="password_baru" name="password_baru" placeholder="Masukkan password baru" class="w-full input-style" required>
                    </div>
                    
                    <button type="submit" class="bg-teh-secondary text-white font-bold py-3 px-6 rounded-lg hover:bg-teh-secondary-light transition duration-300 shadow-md w-full">
                        Update Kata Sandi
                    </button>
                    
                    <div class="pt-4 border-t border-white/20">
                        <p class="text-sm text-white/70 mb-3">Keluar dari semua sesi untuk keamanan.</p>
                        <button class="bg-red-600 text-white font-bold py-3 px-6 rounded-lg hover:bg-red-700 transition duration-300 shadow-md w-full">
                            Logout dari Semua Perangkat
                        </button>
                    </div>
                </form>
            </div>

        </div>
        
        <div class="mt-12 pt-6 border-t border-white/20 text-center text-sm text-white/50">
            &copy; 2024 Es Teh Power Management System. Data simulasi PHP.
        </div>
    </main>
</body>
</html>