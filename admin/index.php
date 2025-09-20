<?php
include('../config/config.php');
$total_products = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM products"))['total'];
$total_orders = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM orders"))['total'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-green-50">
<header>
    <nav class="bg-green-700 text-white flex justify-between items-center px-8 py-4">
        <div class="text-xl font-bold">🍃 Admin Ved EsTeh</div>
        <ul class="flex gap-6 text-lg">
            <li><a href="index.php" class="hover:text-green-200">Dashboard</a></li>
            <li><a href="products.php" class="hover:text-green-200">Produk</a></li>
            <li><a href="orders.php" class="hover:text-green-200">Pesanan</a></li>
        </ul>
    </nav>
</header>

<section class="p-8">
    <h2 class="text-3xl font-bold text-green-700 mb-6">Dashboard</h2>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        <div class="bg-white shadow p-6 rounded-lg text-center">
            <h3 class="text-xl text-gray-700">Total Produk</h3>
            <p class="text-3xl font-bold text-green-700"><?= $total_products ?></p>
        </div>
        <div class="bg-white shadow p-6 rounded-lg text-center">
            <h3 class="text-xl text-gray-700">Total Pesanan</h3>
            <p class="text-3xl font-bold text-green-700"><?= $total_orders ?></p>
        </div>
    </div>
    <div class="bg-white shadow p-6 rounded-lg">
        <canvas id="salesChart" height="100"></canvas>
    </div>
</section>

<script>
const ctx = document.getElementById('salesChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: ['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'],
        datasets: [{
            label: 'Penjualan',
            data: [12, 19, 8, 15, 20, 10, 14],
            backgroundColor: 'rgba(34,197,94,0.7)'
        }]
    }
});
</script>
</body>
</html>