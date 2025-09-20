<?php
session_start();
require_once('../config/config.php');
require_once('../config/report_function.php');

// Periksa apakah user sudah login dan memiliki akses admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Tangkap parameter tanggal jika ada
$selected_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$report = getDailySalesReport($conn, $selected_date);

// Generate PDF jika diminta
if (isset($_GET['export']) && $_GET['export'] === 'pdf') {
    $pdf = generateSalesReportPDF($report);
    $pdf->Output('Laporan_Penjualan_' . $selected_date . '.pdf', 'D');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan - Ved EsTeh</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8faf7;
        }
        .card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(5px);
        }
    </style>
</head>
<body class="bg-green-50">
    <!-- Header -->
    <?php include('../partials/admin_header.php'); ?>

    <main class="pt-28 pb-16 px-4 max-w-7xl mx-auto">
        <div class="flex justify-between items-center mb-8">
            <h1 class="text-3xl font-bold text-green-800">Laporan Penjualan Harian</h1>
            <div class="flex items-center space-x-4">
                <form method="GET" class="flex items-center">
                    <input type="date" name="date" value="<?= $selected_date ?>" 
                        class="border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-green-500 focus:border-green-500">
                    <button type="submit" class="ml-2 px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                </form>
                <a href="report.php?date=<?= $selected_date ?>&export=pdf" 
                   class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
                    <i class="fas fa-file-pdf mr-2"></i> Export PDF
                </a>
            </div>
        </div>

        <!-- Statistik Utama -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="card p-6 rounded-xl shadow-lg border border-green-100">
                <h3 class="text-lg font-semibold text-gray-600 mb-2">Tanggal Laporan</h3>
                <p class="text-2xl font-bold text-green-800"><?= date('d F Y', strtotime($selected_date)) ?></p>
            </div>
            <div class="card p-6 rounded-xl shadow-lg border border-green-100">
                <h3 class="text-lg font-semibold text-gray-600 mb-2">Total Transaksi</h3>
                <p class="text-2xl font-bold text-green-800"><?= $report['total_transaksi'] ?></p>
            </div>
            <div class="card p-6 rounded-xl shadow-lg border border-green-100">
                <h3 class="text-lg font-semibold text-gray-600 mb-2">Total Pendapatan</h3>
                <p class="text-2xl font-bold text-green-800">Rp <?= number_format($report['total_pendapatan'], 0, ',', '.') ?></p>
            </div>
        </div>

        <!-- Tabel Laporan -->
        <div class="card overflow-hidden rounded-xl shadow-lg border border-green-100">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-green-600 text-white">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Produk</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Terjual</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Pendapatan</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">% dari Total</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($report['detail'] as $item): ?>
                        <tr class="hover:bg-green-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-10 w-10 rounded-full bg-green-100 flex items-center justify-center">
                                        <i class="fas fa-wine-glass-alt text-green-600"></i>
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-gray-900"><?= $item['nama_produk'] ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900"><?= $item['total_terjual'] ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">Rp <?= number_format($item['total_pendapatan'], 0, ',', '.') ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">
                                    <?php 
                                    $percentage = $report['total_pendapatan'] > 0 
                                        ? ($item['total_pendapatan'] / $report['total_pendapatan']) * 100 
                                        : 0;
                                    echo number_format($percentage, 2) . '%';
                                    ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Grafik (placeholder, bisa diimplementasi dengan Chart.js dll) -->
        <div class="card mt-8 p-6 rounded-xl shadow-lg border border-green-100">
            <h2 class="text-xl font-bold text-green-800 mb-4">Visualisasi Penjualan</h2>
            <div class="bg-gray-100 rounded-lg p-8 text-center">
                <p class="text-gray-500">[Grafik penjualan akan ditampilkan di sini]</p>
                <p class="mt-2 text-sm text-gray-600">Gunakan library seperti Chart.js atau ApexCharts untuk implementasi nyata</p>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <?php include('../partials/admin_footer.php'); ?>

    <script>
        // Untuk implementasi grafik, Anda bisa menambahkan Chart.js
        document.addEventListener('DOMContentLoaded', function() {
            // Contoh inisialisasi grafik (butuh library Chart.js)
            /*
            const ctx = document.getElementById('salesChart').getContext('2d');
            const salesChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: <?= json_encode(array_column($report['detail'], 'nama_produk')) ?>,
                    datasets: [{
                        label: 'Jumlah Terjual',
                        data: <?= json_encode(array_column($report['detail'], 'total_terjual')) ?>,
                        backgroundColor: '#2e7d32',
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
            */
        });
    </script>
</body>
</html>
