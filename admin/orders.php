<?php
include('../config/config.php');

// Jika tombol update ditekan
if (isset($_POST['update_status'])) {
    $id = $_POST['order_id'];
    $status = $_POST['status'];
    mysqli_query($conn, "UPDATE orders SET status='$status' WHERE id=$id");
    echo "<script>alert('Status pesanan berhasil diupdate!'); window.location='orders.php';</script>";
}

$orders = mysqli_query($conn, "SELECT * FROM orders ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-green-50">
<header>
    <nav class="bg-green-700 text-white flex justify-between items-center px-8 py-4">
        <div class="text-xl font-bold">🍃 Ved EsTeh - Admin</div>
        <ul class="flex gap-6 text-lg">
            <li><a href="index.php" class="hover:text-green-200">Dashboard</a></li>
            <li><a href="products.php" class="hover:text-green-200">Produk</a></li>
            <li><a href="orders.php" class="hover:text-green-200 font-bold">Pesanan</a></li>
        </ul>
    </nav>
</header>

<section class="p-8">
    <h2 class="text-3xl font-bold text-green-700 mb-6">Laporan Pesanan</h2>
    <div class="overflow-x-auto">
        <table class="w-full bg-white shadow rounded-lg border border-gray-200">
            <thead class="bg-green-600 text-white">
                <tr>
                    <th class="p-3 text-left">Nama Pelanggan</th>
                    <th class="p-3 text-left">Alamat</th>
                    <th class="p-3 text-left">Total Harga</th>
                    <th class="p-3 text-left">Status</th>
                    <th class="p-3 text-left">Tanggal</th>
                    <th class="p-3 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = mysqli_fetch_assoc($orders)): ?>
                <tr class="border-b hover:bg-green-50">
                    <td class="p-3"><?= $row['customer_name']; ?></td>
                    <td class="p-3"><?= $row['address']; ?></td>
                    <td class="p-3">Rp <?= number_format($row['total_price'], 0, ',', '.'); ?></td>
                    <td class="p-3">
                        <form method="POST" class="flex items-center gap-2">
                            <input type="hidden" name="order_id" value="<?= $row['id']; ?>">
                            <select name="status" class="border px-2 py-1 rounded">
                                <option value="Pending" <?= $row['status'] == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="Diproses" <?= $row['status'] == 'Diproses' ? 'selected' : ''; ?>>Diproses</option>
                                <option value="Selesai" <?= $row['status'] == 'Selesai' ? 'selected' : ''; ?>>Selesai</option>
                            </select>
                            <button type="submit" name="update_status" class="bg-green-600 text-white px-3 py-1 rounded hover:bg-green-500">Update</button>
                        </form>
                    </td>
                    <td class="p-3"><?= $row['created_at']; ?></td>
                    <td class="p-3 text-center">#<?= $row['id']; ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</section>
</body>
</html>