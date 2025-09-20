<?php
include('../config/config.php');

$error = '';
$success = '';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: products.php');
    exit;
}

$id = (int)$_GET['id'];

// Ambil data produk
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();
$stmt->close();

if (!$product) {
    header('Location: products.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_produk = trim($_POST['nama_produk']);
    $deskripsi = trim($_POST['deskripsi']);
    $harga = trim($_POST['harga']);
    $stok = trim($_POST['stok']);
    $image = $_FILES['gambar'];

    if (!$nama_produk || !$harga || $stok === '') {
        $error = "Nama produk, harga, dan stok wajib diisi.";
    } elseif (!is_numeric($harga) || $harga < 0) {
        $error = "Harga harus berupa angka positif.";
    } elseif (!ctype_digit($stok) || $stok < 0) {
        $error = "Stok harus berupa angka bulat positif atau nol.";
    } else {
        $imageName = $product['gambar'];

        // Jika ada upload gambar baru
        if ($image && $image['error'] === UPLOAD_ERR_OK) {
            $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
            if (!in_array($image['type'], $allowedTypes)) {
                $error = "Format gambar harus JPG, PNG, atau WEBP.";
            } else {
                $ext = pathinfo($image['name'], PATHINFO_EXTENSION);
                $newImageName = uniqid('prod_') . '.' . $ext;
                $uploadPath = '../assets/img/' . $newImageName;
                if (move_uploaded_file($image['tmp_name'], $uploadPath)) {
                    // Hapus gambar lama jika ada
                    if ($imageName && file_exists('../assets/img/' . $imageName)) {
                        unlink('../assets/img/' . $imageName);
                    }
                    $imageName = $newImageName;
                } else {
                    $error = "Gagal mengupload gambar.";
                }
            }
        }

        if (!$error) {
            $stmt = $conn->prepare("UPDATE products SET nama_produk = ?, deskripsi = ?, harga = ?, stok = ?, gambar = ? WHERE id = ?");
            $stmt->bind_param("ssdisi", $nama_produk, $deskripsi, $harga, $stok, $imageName, $id);
            if ($stmt->execute()) {
                $success = "Produk berhasil diperbarui.";
                // Refresh data produk
                $product['nama_produk'] = $nama_produk;
                $product['deskripsi'] = $deskripsi;
                $product['harga'] = $harga;
                $product['stok'] = $stok;
                $product['gambar'] = $imageName;
            } else {
                $error = "Gagal memperbarui produk: " . $conn->error;
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Edit Produk - Ved EsTeh</title>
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

<main class="flex-grow p-8 max-w-3xl mx-auto w-full">
    <h2 class="text-4xl font-extrabold text-green-700 mb-8">Edit Produk</h2>

    <?php if ($error): ?>
        <div class="bg-red-100 text-red-700 p-4 rounded mb-6 border border-red-300"><?= htmlspecialchars($error); ?></div>
    <?php elseif ($success): ?>
        <div class="bg-green-100 text-green-700 p-4 rounded mb-6 border border-green-300"><?= htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <form action="" method="POST" enctype="multipart/form-data" class="bg-white p-8 rounded-lg shadow-md border border-gray-200">
        <div class="mb-6">
            <label for="nama_produk" class="block mb-2 font-semibold text-green-700">Nama Produk</label>
            <input type="text" id="nama_produk" name="nama_produk" value="<?= htmlspecialchars($product['nama_produk']); ?>" required class="w-full border border-gray-300 rounded px-4 py-2 focus:outline-none focus:ring-2 focus:ring-green-400" />
        </div>

        <div class="mb-6">
            <label for="deskripsi" class="block mb-2 font-semibold text-green-700">Deskripsi</label>
            <textarea id="deskripsi" name="deskripsi" rows="4" class="w-full border border-gray-300 rounded px-4 py-2 focus:outline-none focus:ring-2 focus:ring-green-400"><?= htmlspecialchars($product['deskripsi']); ?></textarea>
        </div>

        <div class="mb-6">
            <label for="harga" class="block mb-2 font-semibold text-green-700">Harga (Rp)</label>
            <input type="number" id="harga" name="harga" min="0" step="0.01" value="<?= htmlspecialchars($product['harga']); ?>" required class="w-full border border-gray-300 rounded px-4 py-2 focus:outline-none focus:ring-2 focus:ring-green-400" />
        </div>

        <div class="mb-6">
            <label for="stok" class="block mb-2 font-semibold text-green-700">Stok</label>
            <input type="number" id="stok" name="stok" min="0" step="1" value="<?= htmlspecialchars($product['stok']); ?>" required class="w-full border border-gray-300 rounded px-4 py-2 focus:outline-none focus:ring-2 focus:ring-green-400" />
        </div>

        <div class="mb-6">
            <label class="block mb-2 font-semibold text-green-700">Gambar Produk Saat Ini</label>
            <?php if ($product['gambar'] && file_exists("../assets/img/" . $product['gambar'])): ?>
                <img src="../assets/img/<?= htmlspecialchars($product['gambar']); ?>" alt="<?= htmlspecialchars($product['nama_produk']); ?>" class="w-32 h-32 object-cover rounded-md border mb-4" />
            <?php else: ?>
                <div class="w-32 h-32 bg-gray-200 flex items-center justify-center rounded-md text-gray-400 text-sm mb-4">No Image</div>
            <?php endif; ?>
            <label for="gambar" class="block mb-2 font-semibold text-green-700">Ganti Gambar (opsional)</label>
            <input type="file" id="gambar" name="gambar" accept="image/jpeg,image/png,image/webp" class="w-full" />
            <p class="text-sm text-gray-500 mt-1">Format: JPG, PNG, WEBP. Maksimal 2MB.</p>
        </div>

        <div class="flex gap-4">
            <button type="submit" class="bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-500 transition font-semibold">Simpan Perubahan</button>
            <a href="products.php" class="px-6 py-3 rounded-lg border border-green-600 text-green-600 hover:bg-green-100 transition font-semibold">Batal</a>
        </div>
    </form>
</main>

<footer class="bg-green-700 text-white text-center py-4 select-none">
    &copy; <?= date('Y'); ?> Ved EsTeh. All rights reserved.
</footer>
</body>
</html>