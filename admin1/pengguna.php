<?php
// --- 1. DATA DUMMY PENGGUNA ---

$users = [
    [
        'id' => 1,
        'nama' => 'Bagas Pamungkas',
        'email' => 'bagas.p@mail.com',
        'terdaftar' => '12/05/2024',
        'aktif' => true,
        'total_pesanan' => 15,
        'pesanan_terakhir' => 'Es Teh Lemon',
        'riwayat' => [
            ['id_pesanan' => 'P-005', 'tanggal' => '25/09/2025', 'total' => 'Rp 36.000', 'status' => 'Selesai'],
            ['id_pesanan' => 'P-004', 'tanggal' => '10/09/2025', 'total' => 'Rp 27.000', 'status' => 'Selesai'],
        ]
    ],
    [
        'id' => 2,
        'nama' => 'Citra Dewi',
        'email' => 'citra.d@mail.com',
        'terdaftar' => '01/08/2024',
        'aktif' => true,
        'total_pesanan' => 22,
        'pesanan_terakhir' => 'Es Teh Cincau',
        'riwayat' => [
            ['id_pesanan' => 'P-006', 'tanggal' => '26/09/2025', 'total' => 'Rp 50.000', 'status' => 'Selesai'],
            ['id_pesanan' => 'P-003', 'tanggal' => '05/09/2025', 'total' => 'Rp 14.000', 'status' => 'Selesai'],
            ['id_pesanan' => 'P-002', 'tanggal' => '01/09/2025', 'total' => 'Rp 8.000', 'status' => 'Batal'],
        ]
    ],
    [
        'id' => 3,
        'nama' => 'Faisal Rahman',
        'email' => 'faisal.r@mail.com',
        'terdaftar' => '20/12/2023',
        'aktif' => false,
        'total_pesanan' => 5,
        'pesanan_terakhir' => 'N/A',
        'riwayat' => [
            ['id_pesanan' => 'P-001', 'tanggal' => '01/01/2024', 'total' => 'Rp 15.000', 'status' => 'Selesai'],
        ]
    ],
];

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pengguna | Es Teh Energetic</title>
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
        .content-card {
            background-color: rgba(52, 73, 94, 0.9); /* teh-background-dark semi-transparan */
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.3);
        }
        .table-header {
            background-color: #1A5D1A; /* teh-primary-dark */
            color: white;
            text-transform: uppercase;
            font-size: 0.875rem;
        }
        .modal {
            background-color: rgba(0, 0, 0, 0.7);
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
                    <a href="pengguna.php" class="flex items-center p-3 rounded-lg bg-teh-secondary/70 font-bold transition duration-300 hover:bg-teh-secondary transform hover:scale-[1.03]">
                        <span class="mr-3">👥</span> Manajemen Pengguna
                    </a>
                </li>
                 <li class="mb-3">
                    <a href="pengaturan.php" class="flex items-center p-3 rounded-lg bg-white/10 transition duration-300 hover:bg-white/20 transform hover:scale-[1.03]">
                        <span class="mr-3">⚙️</span> Pengaturan Akun
                    </a>
                </li>
            </ul>
        </nav>
    </aside>

    <main class="flex-1 p-6 md:p-10">
        <h1 class="text-4xl font-extrabold text-teh-secondary mb-8 border-b pb-4 border-white/30">
            👥 Daftar Pelanggan & Pengguna
        </h1>
        
        <div class="flex flex-col md:flex-row justify-between items-center gap-4 mb-6 p-4 rounded-xl content-card border-l-4 border-teh-accent">
            <div class="text-white text-lg font-semibold">
                Total Pengguna: <?= count($users) ?>
            </div>
            <div class="relative w-full md:w-80">
                <input type="text" placeholder="Cari nama atau email..." class="w-full bg-teh-primary-dark/50 text-white placeholder-white/70 py-3 px-4 rounded-lg border border-white/30 focus:outline-none focus:ring-2 focus:ring-teh-accent transition duration-300">
                <span class="absolute right-3 top-3 text-white/70">🔍</span>
            </div>
        </div>

        <div class="content-card overflow-hidden rounded-xl shadow-lg">
            <table class="min-w-full divide-y divide-white/20">
                <thead class="table-header">
                    <tr>
                        <th class="py-3 px-6 text-left tracking-wider">Nama & Email</th>
                        <th class="py-3 px-6 text-center tracking-wider hidden sm:table-cell">Terdaftar Sejak</th>
                        <th class="py-3 px-6 text-center tracking-wider">Total Pesanan</th>
                        <th class="py-3 px-6 text-center tracking-wider">Status</th>
                        <th class="py-3 px-6 text-center tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/10 text-white">
                    <?php foreach ($users as $user): ?>
                    <tr class="transition duration-300 hover:bg-white/10">
                        <td class="py-4 px-6">
                            <p class="font-semibold text-lg"><?= $user['nama'] ?></p>
                            <p class="text-sm text-white/70"><?= $user['email'] ?></p>
                        </td>
                        <td class="py-4 px-6 text-center hidden sm:table-cell">
                            <?= $user['terdaftar'] ?>
                        </td>
                        <td class="py-4 px-6 text-center font-bold text-teh-accent">
                            <?= $user['total_pesanan'] ?>
                        </td>
                        <td class="py-4 px-6 text-center">
                            <?php if ($user['aktif']): ?>
                                <span class="px-3 py-1 text-xs font-semibold rounded-full bg-green-600 shadow-md">Aktif</span>
                            <?php else: ?>
                                <span class="px-3 py-1 text-xs font-semibold rounded-full bg-red-600 shadow-md">Nonaktif</span>
                            <?php endif; ?>
                        </td>
                        <td class="py-4 px-6 text-center">
                            <button 
                                onclick="showModal(<?= htmlspecialchars(json_encode($user)) ?>)"
                                class="bg-teh-secondary text-white py-2 px-4 text-sm rounded-lg hover:bg-teh-secondary-light transition duration-200 shadow-md"
                            >
                                Riwayat Detail
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="mt-12 pt-6 border-t border-white/20 text-center text-sm text-white/50">
            &copy; 2024 Es Teh Power Management System. Data simulasi PHP.
        </div>
    </main>
    
    <div id="historyModal" class="modal fixed inset-0 z-50 flex items-center justify-center hidden">
        <div class="bg-teh-background-dark p-8 rounded-xl shadow-2xl w-full max-w-lg mx-4 border-t-8 border-teh-accent">
            <div class="flex justify-between items-start border-b pb-3 mb-4 border-white/20">
                <h3 class="text-2xl font-bold text-teh-accent" id="modalUserName"></h3>
                <button onclick="hideModal()" class="text-white text-3xl font-light hover:text-red-500 transition duration-200">
                    &times;
                </button>
            </div>
            
            <div class="text-white/80 mb-4">
                <p class="mb-1"><span class="font-semibold text-teh-primary-light">Email:</span> <span id="modalUserEmail"></span></p>
                <p><span class="font-semibold text-teh-primary-light">Pesanan Terakhir:</span> <span id="modalLastOrder"></span></p>
            </div>

            <h4 class="text-lg font-semibold text-teh-primary-light mb-3">Riwayat Pesanan:</h4>
            
            <div class="max-h-60 overflow-y-auto pr-2" id="modalHistoryBody">
                </div>
            
            <button onclick="hideModal()" class="mt-6 w-full bg-teh-accent-dark text-white py-3 rounded-lg font-semibold hover:bg-teh-accent transition duration-300">
                Tutup
            </button>
        </div>
    </div>

    <script>
        function showModal(userData) {
            const user = userData;
            
            document.getElementById('modalUserName').textContent = user.nama + " (ID: " + user.id + ")";
            document.getElementById('modalUserEmail').textContent = user.email;
            document.getElementById('modalLastOrder').textContent = user.pesanan_terakhir;
            
            const historyBody = document.getElementById('modalHistoryBody');
            historyBody.innerHTML = ''; // Kosongkan riwayat lama
            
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
            
            document.getElementById('historyModal').classList.remove('hidden');
        }

        function hideModal() {
            document.getElementById('historyModal').classList.add('hidden');
        }

        // Menutup modal saat mengklik di luar area modal
        document.getElementById('historyModal').addEventListener('click', function(e) {
            if (e.target.id === 'historyModal') {
                hideModal();
            }
        });
    </script>
</body>
</html>