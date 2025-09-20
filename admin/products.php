<?php
include('../config/config.php');

// Ambil data produk
$products = mysqli_query($conn, "SELECT * FROM products ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Produk - Ved EsTeh</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-green-50 min-h-screen flex flex-col">
<header>
    <nav class="bg-green-700 text-white flex justify-between items-center px-8 py-4 shadow-md">
        <div class="text-2xl font-extrabold select-none">🍃 Ved EsTeh - Admin</div>
        <ul class="flex gap-8 text-lg">
            <li><a href="index.php" class="hover:text-green-200 transition">Dashboard</a></li>
            <li><a href="products.php" class="hover:text-green-200 font-bold border-b-2 border-green-200 pb-1 transition">Produk</a></li>
            <li><a href="orders.php" class="hover:text-green-200 transition">Pesanan</a></li>
        </ul>
    </nav>
</header>

<main class="flex-grow p-8 max-w-7xl mx-auto w-full">
    <div class="flex justify-between items-center mb-8">
        <h2 class="text-4xl font-extrabold text-green-700">Daftar Produk</h2>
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
</main>

<footer class="bg-green-700 text-white text-center py-4 select-none">
    &copy; <?= date('Y'); ?> Ved EsTeh. All rights reserved.
</footer>
</body>
</html>