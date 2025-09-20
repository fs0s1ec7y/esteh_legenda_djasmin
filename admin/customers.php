<?php
include('../config/config.php');

// Jika tombol update ditekan
if (isset($_POST['update_status'])) {
    $id = $_POST['customer_id'];
    $status = $_POST['status'];
    mysqli_query($conn, "UPDATE customers SET status='$status' WHERE id=$id");
    echo "<script>alert('Status pelanggan berhasil diupdate!'); window.location='customer.php';</script>";
}

$customers = mysqli_query($conn, "SELECT * FROM customers ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Pelanggan</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-green-50">
<header>
    <nav class="bg-green-700 text-white flex justify-between items-center px-8 py-4">
        <div class="text-xl font-bold">🍃 Ved EsTeh - Admin</div>
        <ul class="flex gap-6 text-lg">
            <li><a href="index.php" class="hover:text-green-200">Dashboard</a></li>
            <li><a href="products.php" class="hover:text-green-200">Produk</a></li>
            <li><a href="orders.php" class="hover:text-green-200">Pesanan</a></li>
            <li><a href="customer.php" class="hover:text-green-200 font-bold">Pelanggan</a></li>
        </ul>
    </nav>
</header>

<section class="p-8">
    <h2 class="text-3xl font-bold text-green-700 mb-6">Daftar Pelanggan</h2>
    <div class="overflow-x-auto">
        <table class="w-full bg-white shadow rounded-lg border border-gray-200">
            <thead class="bg-green-600 text-white">
                <tr>
                    <th class="p-3 text-left">Nama Pelanggan</th>
                    <th class="p-3 text-left">Email</th>
                    <th class="p-3 text-left">Telepon</th>
                    <th class="p-3 text-left">Status</th>
                    <th class="p-3 text-left">Tanggal Bergabung</th>
                    <th class="p-3 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = mysqli_fetch_assoc($customers)): ?>
                <tr class="border-b hover:bg-green-50">
                    <td class="p-3"><?= $row['name']; ?></td>
                    <td class="p-3"><?= $row['email']; ?></td>
                    <td class="p-3"><?= $row['phone']; ?></td>
                    <td class="p-3">
                        <form method="POST" class="flex items-center gap-2">
                            <input type="hidden" name="customer_id" value="<?= $row['id']; ?>">
                            <select name="status" class="border px-2 py-1 rounded">
                                <option value="Aktif" <?= $row['status'] == 'Aktif' ? 'selected' : ''; ?>>Aktif</option>
                                <option value="Tidak Aktif" <?= $row['status'] == 'Tidak Aktif' ? 'selected' : ''; ?>>Tidak Aktif</option>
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
