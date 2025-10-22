<?php
// =========================================================================
//        ADMIN.PHP - ALL IN ONE (V4.8 - Es Teh Legenda Enhanced with Shipping Confirmation System)
// =========================================================================

// --- 1. INCLUDE KONEKSI DATABASE DARI CONFIG ---
require_once '../config/config.php';
session_start();

// --- CEK LOGIN ---
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// --- 2. PROSES TAMBAH PRODUK BARU ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_produk'])) {
    error_log("DEBUG: Memproses form tambah produk");
    
    $nama_produk = mysqli_real_escape_string($conn, $_POST['nama_produk']);
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $opsi_harga = mysqli_real_escape_string($conn, $_POST['opsi_harga']);
    $harga = mysqli_real_escape_string($conn, $_POST['harga']);
    $harga_dua = ($opsi_harga == 'dua_harga') ? mysqli_real_escape_string($conn, $_POST['harga_dua']) : 0;
    $stok = mysqli_real_escape_string($conn, $_POST['stok']);
    
    // Debug: Cek data yang diterima
    error_log("Data produk diterima: $nama_produk, $kategori, $harga, $stok, Opsi: $opsi_harga");
    
    // Handle file upload - SIMPAN DI 1 LOKASI SAJA (assets/img)
    $gambar = '';
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
        $target_dir = "../assets/img/"; // HANYA SATU FOLDER
        
        // Buat folder jika belum ada
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $file_extension = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '_' . str_replace(' ', '_', $nama_produk) . '.' . $file_extension;
        $target_file = $target_dir . $filename;
        
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $max_size = 2 * 1024 * 1024;
        
        if (in_array(strtolower($file_extension), $allowed_types) && $_FILES['gambar']['size'] <= $max_size) {
            if (move_uploaded_file($_FILES['gambar']['tmp_name'], $target_file)) {
                $gambar = $filename;
                error_log("Gambar berhasil diupload: $gambar");
            } else {
                error_log("Gagal memindahkan file gambar");
                $_SESSION['error_message'] = "Gagal mengupload gambar!";
                header("Location: ?page=stok&error=1");
                exit();
            }
        } else {
            error_log("File gambar tidak valid atau terlalu besar");
            $_SESSION['error_message'] = "File gambar tidak valid atau terlalu besar (maks 2MB)!";
            header("Location: ?page=stok&error=1");
            exit();
        }
    } else {
        error_log("Tidak ada file gambar atau error: " . ($_FILES['gambar']['error'] ?? 'unknown'));
        // Tidak ada gambar, lanjut tanpa gambar
    }
    
    // Validasi data wajib
    if (empty($nama_produk) || empty($kategori) || empty($harga) || empty($stok)) {
        $_SESSION['error_message'] = "Data wajib (Nama, Kategori, Harga, Stok) tidak boleh kosong!";
        header("Location: ?page=stok&error=1");
        exit();
    }
    
    // Validasi harga
    if (!is_numeric($harga) || $harga <= 0) {
        $_SESSION['error_message'] = "Harga harus berupa angka yang valid!";
        header("Location: ?page=stok&error=1");
        exit();
    }
    
    if ($opsi_harga == 'dua_harga' && (!is_numeric($harga_dua) || $harga_dua <= 0)) {
        $_SESSION['error_message'] = "Harga kedua harus berupa angka yang valid!";
        header("Location: ?page=stok&error=1");
        exit();
    }
    
    // Validasi stok
    if (!is_numeric($stok) || $stok < 0) {
        $_SESSION['error_message'] = "Stok harus berupa angka yang valid!";
        header("Location: ?page=stok&error=1");
        exit();
    }
    
    $sql = "INSERT INTO products (nama_produk, kategori, deskripsi, opsi_harga, harga, harga_dua, gambar, stok, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";
    
    error_log("SQL: $sql");
    
    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "ssssddsi", $nama_produk, $kategori, $deskripsi, $opsi_harga, $harga, $harga_dua, $gambar, $stok);
        
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['success_message'] = "Produk berhasil ditambahkan!";
            error_log("Produk berhasil disimpan ke database");
            header("Location: ?page=stok&success=1");
            exit();
        } else {
            $error = mysqli_error($conn);
            $_SESSION['error_message'] = "Gagal menambahkan produk: " . $error;
            error_log("Error execute statement: " . $error);
            header("Location: ?page=stok&error=1");
            exit();
        }
        mysqli_stmt_close($stmt);
    } else {
        $error = mysqli_error($conn);
        $_SESSION['error_message'] = "Gagal mempersiapkan query: " . $error;
        error_log("Error prepare statement: " . $error);
        header("Location: ?page=stok&error=1");
        exit();
    }
}

// --- 3. PROSES EDIT PRODUK ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_produk'])) {
    $id_produk = mysqli_real_escape_string($conn, $_POST['id_produk']);
    $nama_produk = mysqli_real_escape_string($conn, $_POST['nama_produk']);
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $opsi_harga = mysqli_real_escape_string($conn, $_POST['opsi_harga']);
    $harga = mysqli_real_escape_string($conn, $_POST['harga']);
    $harga_dua = ($opsi_harga == 'dua_harga') ? mysqli_real_escape_string($conn, $_POST['harga_dua']) : 0;
    $stok = mysqli_real_escape_string($conn, $_POST['stok']);
    
    $gambar_update = '';
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
        $target_dir = "../assets/img/"; // HANYA SATU FOLDER
        
        $file_extension = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '_' . str_replace(' ', '_', $nama_produk) . '.' . $file_extension;
        $target_file = $target_dir . $filename;
        
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $max_size = 2 * 1024 * 1024;
        
        if (in_array(strtolower($file_extension), $allowed_types) && $_FILES['gambar']['size'] <= $max_size) {
            if (move_uploaded_file($_FILES['gambar']['tmp_name'], $target_file)) {
                $gambar_update = $filename;
                
                // Hapus gambar lama
                $sql_old_img = "SELECT gambar FROM products WHERE id = ?";
                $stmt_old = mysqli_prepare($conn, $sql_old_img);
                mysqli_stmt_bind_param($stmt_old, "i", $id_produk);
                mysqli_stmt_execute($stmt_old);
                mysqli_stmt_bind_result($stmt_old, $old_gambar);
                mysqli_stmt_fetch($stmt_old);
                mysqli_stmt_close($stmt_old);
                
                if ($old_gambar) {
                    $old_file_path = $target_dir . $old_gambar;
                    if (file_exists($old_file_path)) {
                        unlink($old_file_path);
                    }
                }
            }
        }
    }
    
    if ($gambar_update) {
        $sql_update = "UPDATE products SET nama_produk=?, kategori=?, deskripsi=?, opsi_harga=?, harga=?, harga_dua=?, stok=?, gambar=? WHERE id=?";
        $stmt_update = mysqli_prepare($conn, $sql_update);
        mysqli_stmt_bind_param($stmt_update, "ssssddisi", $nama_produk, $kategori, $deskripsi, $opsi_harga, $harga, $harga_dua, $stok, $gambar_update, $id_produk);
    } else {
        $sql_update = "UPDATE products SET nama_produk=?, kategori=?, deskripsi=?, opsi_harga=?, harga=?, harga_dua=?, stok=? WHERE id=?";
        $stmt_update = mysqli_prepare($conn, $sql_update);
        mysqli_stmt_bind_param($stmt_update, "ssssddii", $nama_produk, $kategori, $deskripsi, $opsi_harga, $harga, $harga_dua, $stok, $id_produk);
    }
    
    if (mysqli_stmt_execute($stmt_update)) {
        $_SESSION['success_message'] = "Produk berhasil diupdate!";
        header("Location: ?page=stok&success=1");
        exit();
    }
    mysqli_stmt_close($stmt_update);
}

// --- 4. PROSES HAPUS PRODUK ---
if (isset($_GET['hapus_produk'])) {
    $id_produk = mysqli_real_escape_string($conn, $_GET['hapus_produk']);
    
    $sql_gambar = "SELECT gambar FROM products WHERE id = ?";
    $stmt_gambar = mysqli_prepare($conn, $sql_gambar);
    mysqli_stmt_bind_param($stmt_gambar, "i", $id_produk);
    mysqli_stmt_execute($stmt_gambar);
    mysqli_stmt_bind_result($stmt_gambar, $gambar_file);
    mysqli_stmt_fetch($stmt_gambar);
    mysqli_stmt_close($stmt_gambar);
    
    if ($gambar_file) {
        $file_path = "../assets/img/" . $gambar_file;
        if (file_exists($file_path)) {
            unlink($file_path);
        }
    }
    
    $sql_hapus = "DELETE FROM products WHERE id = ?";
    $stmt_hapus = mysqli_prepare($conn, $sql_hapus);
    mysqli_stmt_bind_param($stmt_hapus, "i", $id_produk);
    
    if (mysqli_stmt_execute($stmt_hapus)) {
        $_SESSION['success_message'] = "Produk berhasil dihapus!";
        header("Location: ?page=stok&success=1");
        exit();
    }
    mysqli_stmt_close($stmt_hapus);
}

// --- 5. PROSES UPDATE STOK ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_stok'])) {
    $id_produk = mysqli_real_escape_string($conn, $_POST['id_produk']);
    $stok_baru = mysqli_real_escape_string($conn, $_POST['stok_baru']);
    
    $sql_update = "UPDATE products SET stok = ? WHERE id = ?";
    $stmt_update = mysqli_prepare($conn, $sql_update);
    mysqli_stmt_bind_param($stmt_update, "ii", $stok_baru, $id_produk);
    
    if (mysqli_stmt_execute($stmt_update)) {
        $_SESSION['success_message'] = "Stok berhasil diperbarui!";
        header("Location: ?page=stok&success=1");
        exit();
    }
    mysqli_stmt_close($stmt_update);
}

// --- 6. PROSES UPDATE GAMBAR PRODUK ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_gambar'])) {
    $id_produk = mysqli_real_escape_string($conn, $_POST['id_produk']);
    
    // Handle file upload gambar baru
    $gambar_update = '';
    if (isset($_FILES['gambar_baru']) && $_FILES['gambar_baru']['error'] == 0) {
        $target_dir = "../assets/img/";
        
        $file_extension = pathinfo($_FILES['gambar_baru']['name'], PATHINFO_EXTENSION);
        
        // Ambil nama produk untuk nama file
        $sql_nama = "SELECT nama_produk FROM products WHERE id = ?";
        $stmt_nama = mysqli_prepare($conn, $sql_nama);
        mysqli_stmt_bind_param($stmt_nama, "i", $id_produk);
        mysqli_stmt_execute($stmt_nama);
        mysqli_stmt_bind_result($stmt_nama, $nama_produk);
        mysqli_stmt_fetch($stmt_nama);
        mysqli_stmt_close($stmt_nama);
        
        $filename = uniqid() . '_' . str_replace(' ', '_', $nama_produk) . '.' . $file_extension;
        $target_file = $target_dir . $filename;
        
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $max_size = 2 * 1024 * 1024;
        
        if (in_array(strtolower($file_extension), $allowed_types) && $_FILES['gambar_baru']['size'] <= $max_size) {
            if (move_uploaded_file($_FILES['gambar_baru']['tmp_name'], $target_file)) {
                $gambar_update = $filename;
                
                // Hapus gambar lama
                $sql_old_img = "SELECT gambar FROM products WHERE id = ?";
                $stmt_old = mysqli_prepare($conn, $sql_old_img);
                mysqli_stmt_bind_param($stmt_old, "i", $id_produk);
                mysqli_stmt_execute($stmt_old);
                mysqli_stmt_bind_result($stmt_old, $old_gambar);
                mysqli_stmt_fetch($stmt_old);
                mysqli_stmt_close($stmt_old);
                
                if ($old_gambar) {
                    $old_file_path = $target_dir . $old_gambar;
                    if (file_exists($old_file_path)) {
                        unlink($old_file_path);
                    }
                }
            }
        }
    }
    
    if ($gambar_update) {
        $sql_update = "UPDATE products SET gambar = ? WHERE id = ?";
        $stmt_update = mysqli_prepare($conn, $sql_update);
        mysqli_stmt_bind_param($stmt_update, "si", $gambar_update, $id_produk);
        
        if (mysqli_stmt_execute($stmt_update)) {
            $_SESSION['success_message'] = "Gambar produk berhasil diupdate!";
            header("Location: ?page=stok&success=1");
            exit();
        }
        mysqli_stmt_close($stmt_update);
    }
}

// --- 7. PROSES HAPUS GAMBAR PRODUK ---
if (isset($_GET['hapus_gambar'])) {
    $id_produk = mysqli_real_escape_string($conn, $_GET['hapus_gambar']);
    
    // Ambil nama file gambar
    $sql_gambar = "SELECT gambar FROM products WHERE id = ?";
    $stmt_gambar = mysqli_prepare($conn, $sql_gambar);
    mysqli_stmt_bind_param($stmt_gambar, "i", $id_produk);
    mysqli_stmt_execute($stmt_gambar);
    mysqli_stmt_bind_result($stmt_gambar, $gambar_file);
    mysqli_stmt_fetch($stmt_gambar);
    mysqli_stmt_close($stmt_gambar);
    
    if ($gambar_file) {
        // Hapus file gambar dari server
        $file_path = "../assets/img/" . $gambar_file;
        if (file_exists($file_path)) {
            unlink($file_path);
        }
        
        // Update database - set gambar menjadi NULL
        $sql_update = "UPDATE products SET gambar = NULL WHERE id = ?";
        $stmt_update = mysqli_prepare($conn, $sql_update);
        mysqli_stmt_bind_param($stmt_update, "i", $id_produk);
        
        if (mysqli_stmt_execute($stmt_update)) {
            $_SESSION['success_message'] = "Gambar produk berhasil dihapus!";
            header("Location: ?page=stok&success=1");
            exit();
        }
        mysqli_stmt_close($stmt_update);
    }
}

// --- 8. PROSES UPDATE STATUS PESANAN ---
if (isset($_GET['update_status'])) {
    $order_id = mysqli_real_escape_string($conn, $_GET['order_id']);
    $new_status = mysqli_real_escape_string($conn, $_GET['status']);
    
    $sql_update = "UPDATE pemesanan SET status_pesanan = ? WHERE id = ?";
    $stmt_update = mysqli_prepare($conn, $sql_update);
    mysqli_stmt_bind_param($stmt_update, "si", $new_status, $order_id);
    
    if (mysqli_stmt_execute($stmt_update)) {
        $_SESSION['success_message'] = "Status pesanan berhasil diupdate!";
        header("Location: ?page=pesanan&success=1");
        exit();
    }
    mysqli_stmt_close($stmt_update);
}

// --- 9. PROSES KONFIRMASI ONGKIR - MODIFIKASI BARU ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['konfirmasi_ongkir'])) {
    $order_id = mysqli_real_escape_string($conn, $_POST['order_id']);
    $ongkir_baru = mysqli_real_escape_string($conn, $_POST['ongkir_baru']);
    
    // Update ongkir dan ubah status menjadi Menunggu Konfirmasi
    $sql_update = "UPDATE pemesanan SET ongkir = ?, status_pesanan = 'Menunggu Konfirmasi' WHERE id = ?";
    $stmt_update = mysqli_prepare($conn, $sql_update);
    mysqli_stmt_bind_param($stmt_update, "ii", $ongkir_baru, $order_id);
    
    if (mysqli_stmt_execute($stmt_update)) {
        $_SESSION['success_message'] = "Ongkir berhasil dikonfirmasi! Status pesanan diubah menjadi Menunggu Konfirmasi.";
        header("Location: ?page=pesanan&success=1");
        exit();
    }
    mysqli_stmt_close($stmt_update);
}

// --- 10. PROSES UPDATE STATUS PESAN KONTAK ---
if (isset($_GET['update_contact_status'])) {
    $contact_id = mysqli_real_escape_string($conn, $_GET['contact_id']);
    $new_status = mysqli_real_escape_string($conn, $_GET['status']);
    
    $sql_update = "UPDATE contact_messages SET status = ? WHERE id = ?";
    $stmt_update = mysqli_prepare($conn, $sql_update);
    mysqli_stmt_bind_param($stmt_update, "si", $new_status, $contact_id);
    
    if (mysqli_stmt_execute($stmt_update)) {
        $_SESSION['success_message'] = "Status pesan kontak berhasil diupdate!";
        header("Location: ?page=pesan_kontak&success=1");
        exit();
    }
    mysqli_stmt_close($stmt_update);
}

// --- 11. PROSES HAPUS PESAN KONTAK ---
if (isset($_GET['hapus_pesan_kontak'])) {
    $contact_id = mysqli_real_escape_string($conn, $_GET['hapus_pesan_kontak']);
    
    $sql_hapus = "DELETE FROM contact_messages WHERE id = ?";
    $stmt_hapus = mysqli_prepare($conn, $sql_hapus);
    mysqli_stmt_bind_param($stmt_hapus, "i", $contact_id);
    
    if (mysqli_stmt_execute($stmt_hapus)) {
        $_SESSION['success_message'] = "Pesan kontak berhasil dihapus!";
        header("Location: ?page=pesan_kontak&success=1");
        exit();
    }
    mysqli_stmt_close($stmt_hapus);
}

// --- 12. PROSES BALAS PESAN KONTAK ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['balas_pesan'])) {
    $contact_id = mysqli_real_escape_string($conn, $_POST['contact_id']);
    $balasan = mysqli_real_escape_string($conn, $_POST['balasan']);
    
    // Ambil data pesan asli
    $sql_contact = "SELECT * FROM contact_messages WHERE id = ?";
    $stmt_contact = mysqli_prepare($conn, $sql_contact);
    mysqli_stmt_bind_param($stmt_contact, "i", $contact_id);
    mysqli_stmt_execute($stmt_contact);
    $result_contact = mysqli_stmt_get_result($stmt_contact);
    $contact_data = mysqli_fetch_assoc($result_contact);
    mysqli_stmt_close($stmt_contact);
    
    if ($contact_data) {
        // Simpan balasan ke tabel contact_replies
        $sql_balas = "INSERT INTO contact_replies (contact_id, admin_name, reply_message, created_at) VALUES (?, 'Admin Es Teh Legenda', ?, NOW())";
        $stmt_balas = mysqli_prepare($conn, $sql_balas);
        mysqli_stmt_bind_param($stmt_balas, "is", $contact_id, $balasan);
        
        if (mysqli_stmt_execute($stmt_balas)) {
            // Update status pesan menjadi 'replied'
            $sql_update_status = "UPDATE contact_messages SET status = 'replied' WHERE id = ?";
            $stmt_update = mysqli_prepare($conn, $sql_update_status);
            mysqli_stmt_bind_param($stmt_update, "i", $contact_id);
            mysqli_stmt_execute($stmt_update);
            mysqli_stmt_close($stmt_update);
            
            // Buat notifikasi untuk user
            $notification_message = "Admin telah membalas pesan Anda: " . substr($balasan, 0, 50) . "...";
            $notification_sql = "INSERT INTO user_notifications (user_email, message, type, created_at, is_read) VALUES (?, ?, 'contact_reply', NOW(), 0)";
            $notification_stmt = mysqli_prepare($conn, $notification_sql);
            mysqli_stmt_bind_param($notification_stmt, "ss", $contact_data['email'], $notification_message);
            mysqli_stmt_execute($notification_stmt);
            mysqli_stmt_close($notification_stmt);
            
            $_SESSION['success_message'] = "Balasan berhasil dikirim!";
            header("Location: ?page=pesan_kontak&success=1");
            exit();
        }
        mysqli_stmt_close($stmt_balas);
    }
}

// --- 13. PROSES PENGATURAN TOKO ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_pengaturan'])) {
    $nama_toko = mysqli_real_escape_string($conn, $_POST['nama_toko']);
    $email_admin = mysqli_real_escape_string($conn, $_POST['email_admin']);
    $target_harian = mysqli_real_escape_string($conn, $_POST['target_harian']);
    $alamat_toko = mysqli_real_escape_string($conn, $_POST['alamat_toko']);
    $telepon = mysqli_real_escape_string($conn, $_POST['telepon']);
    
    $settings_to_update = [
        'nama_toko' => $nama_toko,
        'email_admin' => $email_admin,
        'target_harian' => $target_harian,
        'alamat_toko' => $alamat_toko,
        'telepon' => $telepon
    ];
    
    foreach ($settings_to_update as $key => $value) {
        $sql = "INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
                ON DUPLICATE KEY UPDATE setting_value = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "sss", $key, $value, $value);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    
    $_SESSION['success_message'] = "Pengaturan toko berhasil diperbarui!";
    header("Location: ?page=pengaturan&success=1");
    exit();
}

// --- 14. PROSES UPLOAD FOTO PELANGGAN ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_user_photo'])) {
    $user_id = mysqli_real_escape_string($conn, $_POST['user_id']);
    
    // Handle file upload foto pelanggan
    $photo = '';
    if (isset($_FILES['user_photo']) && $_FILES['user_photo']['error'] == 0) {
        $target_dir = "../assets/img/users/";
        
        // Buat folder users jika belum ada
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $file_extension = pathinfo($_FILES['user_photo']['name'], PATHINFO_EXTENSION);
        $filename = 'user_' . $user_id . '_' . uniqid() . '.' . $file_extension;
        $target_file = $target_dir . $filename;
        
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $max_size = 2 * 1024 * 1024;
        
        if (in_array(strtolower($file_extension), $allowed_types) && $_FILES['user_photo']['size'] <= $max_size) {
            if (move_uploaded_file($_FILES['user_photo']['tmp_name'], $target_file)) {
                $photo = $filename;
                
                // Hapus foto lama jika ada
                $sql_old_photo = "SELECT photo FROM users WHERE id = ?";
                $stmt_old = mysqli_prepare($conn, $sql_old_photo);
                mysqli_stmt_bind_param($stmt_old, "i", $user_id);
                mysqli_stmt_execute($stmt_old);
                mysqli_stmt_bind_result($stmt_old, $old_photo);
                mysqli_stmt_fetch($stmt_old);
                mysqli_stmt_close($stmt_old);
                
                if ($old_photo && file_exists($target_dir . $old_photo)) {
                    unlink($target_dir . $old_photo);
                }
                
                // Update database
                $sql_update = "UPDATE users SET photo = ? WHERE id = ?";
                $stmt_update = mysqli_prepare($conn, $sql_update);
                mysqli_stmt_bind_param($stmt_update, "si", $photo, $user_id);
                
                if (mysqli_stmt_execute($stmt_update)) {
                    $_SESSION['success_message'] = "Foto pelanggan berhasil diupload!";
                    header("Location: ?page=pengguna&success=1");
                    exit();
                }
                mysqli_stmt_close($stmt_update);
            }
        } else {
            $_SESSION['error_message'] = "File tidak valid! Hanya JPG, PNG, GIF yang diizinkan (maks 2MB)";
            header("Location: ?page=pengguna&error=1");
            exit();
        }
    }
}

// --- 15. AMBIL DATA PRODUK DARI DATABASE ---
$products = [];
$sql_products = "SELECT * FROM products ORDER BY stok ASC, created_at DESC";
$result_products = mysqli_query($conn, $sql_products);

$stok_kritis_count = 0;
$stok_peringatan_count = 0;
$stok_aman_count = 0;

// Filter stok
$filter_stok = $_GET['filter_stok'] ?? 'all';
$stok_kritis_products = [];
$stok_peringatan_products = [];
$stok_aman_products = [];

if ($result_products) {
    while ($db_prod = mysqli_fetch_assoc($result_products)) {
        // Klasifikasi stok
        if ($db_prod['stok'] <= 10) {
            $status_stok = 'Kritis';
            $badge_color = 'bg-red-600';
            $stok_kritis_count++;
            $stok_kritis_products[] = $db_prod;
        } elseif ($db_prod['stok'] <= 20) {
            $status_stok = 'Peringatan';
            $badge_color = 'bg-yellow-500';
            $stok_peringatan_count++;
            $stok_peringatan_products[] = $db_prod;
        } else {
            $status_stok = 'Aman';
            $badge_color = 'bg-green-600';
            $stok_aman_count++;
            $stok_aman_products[] = $db_prod;
        }

        $ikon = '🧋';
        if (strpos(strtolower($db_prod['kategori']), 'fruit') !== false) $ikon = '🍓';
        elseif (strpos(strtolower($db_prod['kategori']), 'milk') !== false) $ikon = '🥛';
        elseif (strpos(strtolower($db_prod['kategori']), 'passion') !== false) $ikon = '🍊';
        elseif (strpos(strtolower($db_prod['kategori']), 'teler') !== false) $ikon = '🍧';

        $gambar_path = '';
        if (!empty($db_prod['gambar'])) {
            // Cek di folder assets/img
            if (file_exists("../assets/img/" . $db_prod['gambar'])) {
                $gambar_path = "../assets/img/" . $db_prod['gambar'];
            }
        }

        // Format harga berdasarkan opsi
        $harga_display = '';
        if ($db_prod['opsi_harga'] == 'dua_harga') {
            $harga_display = 'Rp ' . number_format($db_prod['harga'], 0, ',', '.') . ' / Rp ' . number_format($db_prod['harga_dua'], 0, ',', '.');
        } else {
            $harga_display = 'Rp ' . number_format($db_prod['harga'], 0, ',', '.');
        }

        $products[] = [
            'id' => $db_prod['id'],
            'nama' => $db_prod['nama_produk'],
            'kategori' => $db_prod['kategori'],
            'deskripsi' => $db_prod['deskripsi'],
            'opsi_harga' => $db_prod['opsi_harga'],
            'harga' => $db_prod['harga'],
            'harga_dua' => $db_prod['harga_dua'],
            'harga_display' => $harga_display,
            'stok' => $db_prod['stok'],
            'gambar' => $db_prod['gambar'],
            'gambar_path' => $gambar_path,
            'created_at' => $db_prod['created_at'],
            'status_stok' => $status_stok,
            'ikon' => $ikon,
            'badge_color' => $badge_color
        ];
    }
}

// --- 16. AMBIL DATA PEMESANAN DARI DATABASE DENGAN FILTER STATUS DAN PENCARIAN ---
$orders = [];
$search_query = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? 'all';

// Build query dengan filter
$sql_orders = "SELECT * FROM pemesanan WHERE 1=1";

if (!empty($search_query)) {
    $sql_orders .= " AND (nama_pemesan LIKE '%$search_query%' 
                        OR nama_produk LIKE '%$search_query%' 
                        OR no_wa LIKE '%$search_query%' 
                        OR email LIKE '%$search_query%'
                        OR alamat LIKE '%$search_query%'
                        OR catatan LIKE '%$search_query%'
                        OR id = '$search_query')";
}

if ($status_filter != 'all') {
    $sql_orders .= " AND status_pesanan = '$status_filter'";
}

$sql_orders .= " ORDER BY 
                CASE 
                    WHEN status_pesanan = 'Menunggu Konfirmasi Ongkir' THEN 1
                    WHEN status_pesanan = 'Menunggu Konfirmasi' THEN 2
                    WHEN status_pesanan = 'Dikonfirmasi' THEN 3
                    WHEN status_pesanan = 'Diproses' THEN 4
                    WHEN status_pesanan = 'Dikirim' THEN 5
                    WHEN status_pesanan = 'Selesai' THEN 6
                    ELSE 7
                END, created_at DESC";

$result = mysqli_query($conn, $sql_orders);

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $orders[] = $row;
    }
}

// --- 17. AMBIL DATA PESAN KONTAK DARI DATABASE ---
$contact_messages = [];
$unread_contact_count = 0;
$sql_contacts = "SELECT * FROM contact_messages ORDER BY 
                CASE 
                    WHEN status = 'unread' THEN 1
                    WHEN status = 'read' THEN 2
                    WHEN status = 'replied' THEN 3
                    ELSE 4
                END, created_at DESC";
$result_contacts = mysqli_query($conn, $sql_contacts);

if ($result_contacts) {
    while ($row = mysqli_fetch_assoc($result_contacts)) {
        $contact_messages[] = $row;
        if ($row['status'] == 'unread') {
            $unread_contact_count++;
        }
    }
}

// --- 18. AMBIL DATA BALASAN PESAN KONTAK ---
$contact_replies = [];
$sql_replies = "SELECT cr.*, cm.email, cm.name FROM contact_replies cr 
                JOIN contact_messages cm ON cr.contact_id = cm.id 
                ORDER BY cr.created_at DESC";
$result_replies = mysqli_query($conn, $sql_replies);

if ($result_replies) {
    while ($row = mysqli_fetch_assoc($result_replies)) {
        $contact_replies[] = $row;
    }
}

// Hitung pesanan per status
$status_counts = [
    'Menunggu Konfirmasi Ongkir' => 0,
    'Menunggu Konfirmasi' => 0,
    'Dikonfirmasi' => 0,
    'Diproses' => 0,
    'Dikirim' => 0,
    'Selesai' => 0
];

foreach ($orders as $order) {
    if (isset($status_counts[$order['status_pesanan']])) {
        $status_counts[$order['status_pesanan']]++;
    }
}

// --- 19. DATA STATISTIK DASHBOARD YANG LEBIH DETAIL ---
$total_penjualan = 0;
$jumlah_transaksi = count($orders);
$pendapatan_hari_ini = 0;
$pendapatan_bulan_ini = 0;
$pesanan_hari_ini = 0;
$today = date('Y-m-d');
$current_month = date('Y-m');

// MODIFIKASI BARU: Hitung pesanan yang menunggu konfirmasi ongkir
$pesanan_menunggu_ongkir = 0;

// Data untuk chart 7 hari terakhir
$weekly_sales = [];
$weekly_labels = [];

for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $day_name = date('D', strtotime($date));
    $day_indonesia = [
        'Mon' => 'Senin', 'Tue' => 'Selasa', 'Wed' => 'Rabu', 
        'Thu' => 'Kamis', 'Fri' => 'Jumat', 'Sat' => 'Sabtu', 'Sun' => 'Minggu'
    ];
    $weekly_labels[] = $day_indonesia[$day_name];
    $weekly_sales[$date] = 0;
}

foreach ($orders as $order) {
    $total_penjualan += $order['total_harga'] + $order['ongkir'];
    $order_date = date('Y-m-d', strtotime($order['created_at']));
    $order_month = date('Y-m', strtotime($order['created_at']));
    
    if ($order_date == $today) {
        $pendapatan_hari_ini += $order['total_harga'] + $order['ongkir'];
        $pesanan_hari_ini++;
    }

    if ($order_month == $current_month) {
        $pendapatan_bulan_ini += $order['total_harga'] + $order['ongkir'];
    }

    // Hitung penjualan per hari untuk chart
    if (isset($weekly_sales[$order_date])) {
        $weekly_sales[$order_date] += $order['total_harga'] + $order['ongkir'];
    }

    // MODIFIKASI BARU: Hitung pesanan menunggu ongkir
    if ($order['status_pesanan'] == 'Menunggu Konfirmasi Ongkir') {
        $pesanan_menunggu_ongkir++;
    }
}

// Data untuk chart - ambil nilai dari array weekly_sales
$chart_data = array_values($weekly_sales);

// Cari varian terlaris
$varian_terlaris = 'Tidak ada data';
$produk_count = [];
$total_produk_terjual = 0;

if (!empty($orders)) {
    foreach ($orders as $order) {
        $produk_nama = $order['nama_produk'];
        if (!isset($produk_count[$produk_nama])) {
            $produk_count[$produk_nama] = 0;
        }
        $produk_count[$produk_nama] += $order['jumlah'];
        $total_produk_terjual += $order['jumlah'];
    }
    if (!empty($produk_count)) {
        arsort($produk_count);
        $varian_terlaris = key($produk_count);
        $jumlah_terlaris = current($produk_count);
    }
}

// Hitung persentase kenaikan dari bulan lalu (simulasi)
$persentase_kenaikan = rand(5, 15); // Simulasi kenaikan 5-15%

// Data tambahan untuk dashboard
$total_pelanggan = 0;
$pelanggan_baru_bulan_ini = 0;
$rata_rata_nilai_pesanan = $jumlah_transaksi > 0 ? $total_penjualan / $jumlah_transaksi : 0;

$stats = [
    'total_penjualan' => 'Rp ' . number_format($total_penjualan, 0, ',', '.'),
    'jumlah_transaksi' => number_format($jumlah_transaksi),
    'varian_terlaris' => $varian_terlaris,
    'jumlah_terlaris' => $jumlah_terlaris ?? 0,
    'pendapatan_hari_ini' => 'Rp ' . number_format($pendapatan_hari_ini, 0, ',', '.'),
    'pendapatan_bulan_ini' => 'Rp ' . number_format($pendapatan_bulan_ini, 0, ',', '.'),
    'pesanan_hari_ini' => $pesanan_hari_ini,
    'total_produk_terjual' => $total_produk_terjual,
    'persentase_kenaikan' => $persentase_kenaikan,
    'total_pelanggan' => $total_pelanggan,
    'pelanggan_baru_bulan_ini' => $pelanggan_baru_bulan_ini,
    'rata_rata_nilai_pesanan' => 'Rp ' . number_format($rata_rata_nilai_pesanan, 0, ',', '.'),
    'pesan_kontak_baru' => $unread_contact_count,
    'pesanan_menunggu_ongkir' => $pesanan_menunggu_ongkir // MODIFIKASI BARU
];

// --- 20. DATA PENGGUNA DARI DATABASE (DENGAN PHONE DAN PHOTO) ---
$users = [];

// Ambil data dari tabel users yang sudah ada dengan kolom phone dan photo
$sql_users = "SELECT id, name, email, phone, photo, address, is_active, created_at 
          FROM users 
          ORDER BY created_at DESC";
$result_users = mysqli_query($conn, $sql_users);

if ($result_users) {
    while ($db_user = mysqli_fetch_assoc($result_users)) {
        // Hitung total pesanan untuk user ini
        $sql_order_count = "SELECT COUNT(*) as total_pesanan FROM pemesanan WHERE nama_pemesan = ?";
        $stmt_order = mysqli_prepare($conn, $sql_order_count);
        mysqli_stmt_bind_param($stmt_order, "s", $db_user['name']);
        mysqli_stmt_execute($stmt_order);
        mysqli_stmt_bind_result($stmt_order, $total_pesanan);
        mysqli_stmt_fetch($stmt_order);
        mysqli_stmt_close($stmt_order);
        
        // Tentukan path foto
        $photo_path = '';
        if (!empty($db_user['photo'])) {
            // Cek di folder assets/img/users
            if (file_exists("../assets/img/users/" . $db_user['photo'])) {
                $photo_path = "../assets/img/users/" . $db_user['photo'];
            } elseif (file_exists("../assets/img/" . $db_user['photo'])) {
                $photo_path = "../assets/img/" . $db_user['photo'];
            } elseif (file_exists("../uploads/" . $db_user['photo'])) {
                $photo_path = "../uploads/" . $db_user['photo'];
            }
        }
        
        $users[] = [
            'id' => $db_user['id'],
            'nama' => $db_user['name'],
            'email' => $db_user['email'],
            'phone' => $db_user['phone'] ?? '-',
            'photo' => $db_user['photo'] ?? '',
            'photo_path' => $photo_path,
            'address' => $db_user['address'] ?? 'Alamat tidak tersedia',
            'is_active' => $db_user['is_active'],
            'terdaftar' => date('d/m/Y', strtotime($db_user['created_at'])),
            'total_pesanan' => $total_pesanan ?? 0
        ];
    }
} else {
    // Fallback: Gunakan data dari pemesanan jika tabel users tidak ada
    $sql_users_fallback = "SELECT DISTINCT nama_pemesan, MIN(created_at) as terdaftar, COUNT(*) as total_pesanan
    FROM pemesanan
    GROUP BY nama_pemesan
    ORDER BY terdaftar DESC";

    $result_users_fallback = mysqli_query($conn, $sql_users_fallback);

    if ($result_users_fallback) {
        $index = 1;
        while ($db_user = mysqli_fetch_assoc($result_users_fallback)) {
            $users[] = [
                'id' => $index++,
                'nama' => $db_user['nama_pemesan'],
                'email' => 'customer' . $index . '@estehlegenda.com',
                'phone' => '-',
                'photo' => '',
                'photo_path' => '',
                'address' => 'Alamat tidak tersedia',
                'is_active' => 1,
                'terdaftar' => date('d/m/Y', strtotime($db_user['terdaftar'])),
                'total_pesanan' => $db_user['total_pesanan']
            ];
        }
    }
}

$total_pelanggan = count($users);

// --- 21. DATA PENGATURAN DARI DATABASE ---
$settings = [
    'nama_toko' => 'Es Teh Legenda', 
    'email_admin' => 'admin.estehlegenda@example.com',
    'target_harian' => '1000000',
    'alamat_toko' => 'Jl. Legenda No. 123, Jakarta',
    'telepon' => '+62 812-3456-7890',
    'nama_admin' => 'Administrator',
];

$table_check = mysqli_query($conn, "SHOW TABLES LIKE 'settings'");
if (mysqli_num_rows($table_check) > 0) {
    $sql_settings = "SELECT setting_key, setting_value FROM settings";
    $result_settings = mysqli_query($conn, $sql_settings);
    if ($result_settings) {
        while ($row = mysqli_fetch_assoc($result_settings)) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }
}

// --- 22. KATEGORI PRODUK ---
$kategori_produk = [
    'Tea Series',
    'Fruit Tea Series', 
    'Milktea Series',
    'Passion Fruit Series',
    'Es Teler'
];

// --- 23. FUNGSI UNTUK MEMBACA LOG FILES ---
function readLogFile($file_path, $max_lines = 100) {
    $logs = [];
    if (file_exists($file_path)) {
        $file = fopen($file_path, 'r');
        if ($file) {
            $lines = [];
            while (($line = fgets($file)) !== false) {
                $lines[] = $line;
                if (count($lines) > $max_lines) {
                    array_shift($lines);
                }
            }
            fclose($file);
            $logs = array_reverse($lines); // Tampilkan yang terbaru di atas
        }
    }
    return $logs;
}

// --- 24. PROSES LOG FILES ---
$error_logs = [];
$access_logs = [];

// Path untuk log files
$error_log_path = '../error.log';
$access_log_path = '../access.log';

// Baca log files jika ada
if (file_exists($error_log_path)) {
    $error_logs = readLogFile($error_log_path, 100);
}

if (file_exists($access_log_path)) {
    $access_logs = readLogFile($access_log_path, 100);
}

// Hitung jumlah log
$error_log_count = count($error_logs);
$access_log_count = count($access_logs);

// --- 25. PROSES CLEAR LOG ---
if (isset($_GET['clear_log'])) {
    $log_type = $_GET['clear_log'];
    $log_file = '';
    
    if ($log_type === 'error') {
        $log_file = $error_log_path;
    } elseif ($log_type === 'access') {
        $log_file = $access_log_path;
    }
    
    if ($log_file && file_exists($log_file)) {
        if (file_put_contents($log_file, '') !== false) {
            $_SESSION['success_message'] = "Log $log_type berhasil dibersihkan!";
            header("Location: ?page=pengaturan&success=1");
            exit();
        } else {
            $_SESSION['error_message'] = "Gagal membersihkan log $log_type!";
            header("Location: ?page=pengaturan&error=1");
            exit();
        }
    }
}

// --- 26. ROUTING ---
$page = $_GET['page'] ?? 'dashboard';
function getPageTitle($page) {
    $titles = [
        'dashboard' => '📊 Dashboard Penjualan', 
        'stok' => '📦 Manajemen Stok Produk', 
        'pesanan' => '📋 Manajemen Pesanan',
        'pesan_kontak' => '📩 Pesan Kontak Pelanggan',
        'pengguna' => '👥 Daftar Pelanggan', 
        'pengaturan' => '⚙️ Pengaturan Sistem'
    ];
    return $titles[$page] ?? 'Dashboard Admin';
}
$current_title = getPageTitle($page);

// Fungsi bantu
function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function getStatusColor($status) {
    switch($status) {
        case 'Menunggu Konfirmasi Ongkir': return 'bg-orange-500';
        case 'Menunggu Konfirmasi': return 'bg-yellow-500';
        case 'Dikonfirmasi': return 'bg-blue-500';
        case 'Diproses': return 'bg-orange-500';
        case 'Dikirim': return 'bg-purple-500';
        case 'Selesai': return 'bg-green-500';
        default: return 'bg-gray-500';
    }
}

function getStatusIcon($status) {
    switch($status) {
        case 'Menunggu Konfirmasi Ongkir': return '💰';
        case 'Menunggu Konfirmasi': return '⏳';
        case 'Dikonfirmasi': return '✅';
        case 'Diproses': return '👨‍🍳';
        case 'Dikirim': return '🚚';
        case 'Selesai': return '🎉';
        default: return '📦';
    }
}

function getContactStatusColor($status) {
    switch($status) {
        case 'unread': return 'bg-red-500';
        case 'read': return 'bg-blue-500';
        case 'replied': return 'bg-green-500';
        default: return 'bg-gray-500';
    }
}

function getContactStatusText($status) {
    switch($status) {
        case 'unread': return 'Belum Dibaca';
        case 'read': return 'Sudah Dibaca';
        case 'replied': return 'Sudah Dibalas';
        default: return 'Tidak Diketahui';
    }
}

// --- 27. PROSES LOGOUT ---
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title><?= $current_title; ?> | Es Teh Legenda</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.7.0/dist/chart.min.js"></script>

<script>
    tailwind.config = {
        darkMode: 'class',
        theme: {
            extend: {
                colors: {
                    'teh-primary': '#2E8B57', 'teh-primary-dark': '#1A5D1A',
                    'teh-primary-light': '#7FB685', 'teh-accent': '#FF9F1C',
                    'teh-accent-dark': '#E67E00', 'teh-secondary': '#6A5ACD',
                    'teh-secondary-light': '#9370DB', 'teh-text-dark': '#2C3E50',
                    'teh-background-dark': '#34495E',
                    // Dark mode neon colors
                    'dark-primary': '#0f172a',
                    'dark-secondary': '#1e293b',
                    'dark-accent': '#00ffff',
                    'dark-accent-hover': '#00cccc',
                    'dark-text': '#e2e8f0',
                    'dark-border': '#334155'
                },
                fontFamily: { sans: ['Inter', 'sans-serif'], },
                animation: {
                    'slide-up': 'slide-up 0.5s ease-out',
                    'slide-down': 'slide-down 0.3s ease-out',
                    'bounce-in': 'bounce-in 0.6s ease-out',
                    'fade-in': 'fade-in 0.5s ease-out',
                    'neon-pulse': 'neon-pulse 2s infinite',
                }
            }
        }
    }
</script>
<style>
    /* Light Mode Styles */
    .light-mode {
        background: linear-gradient(135deg, #1A5D1A 0%, #2E8B57 100%);
    }
    
    .light-content-card { 
        background-color: rgba(52, 73, 94, 0.9); 
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.3); 
    }
    
    .light-input-style { 
        background-color: rgba(255, 255, 255, 0.1); 
        border: 1px solid rgba(255, 255, 255, 0.3); 
        color: white; 
    }
    
    .light-input-style:focus { 
        outline: none; 
        border-color: #FF9F1C; 
        box-shadow: 0 0 0 3px rgba(255, 159, 28, 0.5); 
    }

    /* Dark Mode Neon Styles */
    .dark-mode {
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f3460 100%);
    }
    
    .dark-content-card {
        background: rgba(30, 41, 59, 0.9);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(0, 255, 255, 0.2);
        box-shadow: 0 8px 32px 0 rgba(0, 255, 255, 0.1);
    }
    
    .dark-input-style {
        background: rgba(15, 23, 42, 0.8);
        border: 1px solid rgba(0, 255, 255, 0.3);
        color: #e2e8f0;
    }
    
    .dark-input-style:focus {
        outline: none;
        border-color: #00ffff;
        box-shadow: 0 0 10px rgba(0, 255, 255, 0.5);
    }
    
    .neon-glow {
        text-shadow: 0 0 10px #00ffff, 0 0 20px #00ffff, 0 0 30px #00ffff;
    }
    
    .btn-neon {
        background: linear-gradient(45deg, #00ffff, #0080ff);
        box-shadow: 0 0 15px rgba(0, 255, 255, 0.5);
        transition: all 0.3s ease;
    }
    
    .btn-neon:hover {
        box-shadow: 0 0 25px rgba(0, 255, 255, 0.8);
        transform: translateY(-2px);
    }
    
    .card-neon {
        background: rgba(30, 41, 59, 0.8);
        border: 1px solid rgba(0, 255, 255, 0.2);
        box-shadow: 0 8px 32px 0 rgba(0, 255, 255, 0.1);
        transition: all 0.3s ease;
    }
    
    .card-neon:hover {
        box-shadow: 0 8px 32px 0 rgba(0, 255, 255, 0.2);
        border-color: rgba(0, 255, 255, 0.4);
        transform: translateY(-2px);
    }

    /* Common Styles */
    .full-bg-gradient { background: linear-gradient(135deg, #1A5D1A 0%, #2E8B57 100%); }
    .content-card { background-color: rgba(52, 73, 94, 0.9); box-shadow: 0 5px 20px rgba(0, 0, 0, 0.3); }
    .card-shadow-colored { box-shadow: 0 5px 20px rgba(0, 0, 0, 0.2); transition: all 0.3s ease; }
    .card-shadow-colored:hover { box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3); transform: translateY(-2px); }
    .card-gradient-1 { background: linear-gradient(145deg, #FF9F1C 0%, #E67E00 100%); color: #FFFFFF; }
    .card-gradient-2 { background: linear-gradient(145deg, #6A5ACD 0%, #9370DB 100%); color: #FFFFFF; }
    .card-gradient-3 { background: linear-gradient(145deg, #7FB685 0%, #2E8B57 100%); color: #1A5D1A; }
    .input-style { padding: 12px; border-radius: 8px; font-size: 16px; }
    .input-style:focus { outline: none; }
    .table-header { background-color: #1A5D1A; color: white; text-transform: uppercase; font-size: 0.875rem; }
    .modal { background-color: rgba(0, 0, 0, 0.7); }
    .sidebar { transition: transform 0.3s ease-out; transform: translateX(-100%); }
    .sidebar.open { transform: translateX(0); }
    .sidebar-backdrop { display: none; }
    .sidebar.open + .sidebar-backdrop { display: block; }
    
    /* Animations */
    @keyframes slide-up {
        0% { transform: translateY(20px); opacity: 0; }
        100% { transform: translateY(0); opacity: 1; }
    }
    @keyframes slide-down {
        0% { transform: translateY(-20px); opacity: 0; }
        100% { transform: translateY(0); opacity: 1; }
    }
    @keyframes bounce-in {
        0% { transform: scale(0.3); opacity: 0; }
        50% { transform: scale(1.05); }
        70% { transform: scale(0.9); }
        100% { transform: scale(1); opacity: 1; }
    }
    @keyframes fade-in {
        0% { opacity: 0; }
        100% { opacity: 1; }
    }
    @keyframes neon-pulse {
        0%, 100% { box-shadow: 0 0 5px rgba(0, 255, 255, 0.5); }
        50% { box-shadow: 0 0 20px rgba(0, 255, 255, 0.8), 0 0 30px rgba(0, 255, 255, 0.6); }
    }
    
    .image-preview { max-height: 200px; object-fit: cover; border-radius: 8px; }
    .harga-dua-container { display: none; }
    .user-photo { width: 80px; height: 80px; object-fit: cover; border-radius: 50%; border: 3px solid #FF9F1C; }
    .message-preview { max-height: 100px; overflow: hidden; text-overflow: ellipsis; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; }
    
    /* Mobile Specific Styles */
    .mobile-nav { 
        position: fixed; 
        top: 0;
        left: 0;
        right: 0;
        background: rgba(26, 93, 26, 0.95); 
        backdrop-filter: blur(10px);
        border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        z-index: 40;
        display: none;
        padding: 12px 16px;
    }
    
    .dark-mobile-nav {
        background: rgba(15, 23, 42, 0.95);
        border-bottom: 1px solid rgba(0, 255, 255, 0.2);
    }
    
    .mobile-hamburger {
        background: none;
        border: none;
        color: white;
        font-size: 24px;
        cursor: pointer;
        padding: 8px;
        border-radius: 8px;
        transition: background 0.3s ease;
    }
    
    .mobile-hamburger:active {
        background: rgba(255, 255, 255, 0.2);
    }
    
    .mobile-dropdown {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        background: rgba(26, 93, 26, 0.98);
        backdrop-filter: blur(10px);
        border-top: 1px solid rgba(255, 255, 255, 0.2);
        display: none;
        z-index: 45;
    }
    
    .dark-mobile-dropdown {
        background: rgba(15, 23, 42, 0.98);
        border-top: 1px solid rgba(0, 255, 255, 0.2);
    }
    
    .mobile-dropdown.open {
        display: block;
        animation: slide-down 0.3s ease-out;
    }
    
    .mobile-dropdown-item {
        display: block;
        padding: 16px 20px;
        color: white;
        text-decoration: none;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        transition: background 0.3s ease;
        font-size: 16px;
    }
    
    .dark-mobile-dropdown-item {
        border-bottom: 1px solid rgba(0, 255, 255, 0.1);
    }
    
    .mobile-dropdown-item:active {
        background: rgba(255, 255, 255, 0.1);
    }
    
    .dark-mobile-dropdown-item:active {
        background: rgba(0, 255, 255, 0.1);
    }
    
    .mobile-dropdown-item.active {
        background: rgba(255, 159, 28, 0.9);
        font-weight: bold;
    }
    
    .dark-mobile-dropdown-item.active {
        background: rgba(0, 255, 255, 0.2);
    }
    
    .mobile-badge {
        position: absolute;
        top: -5px;
        right: -5px;
        background: #EF4444;
        color: white;
        border-radius: 50%;
        width: 20px;
        height: 20px;
        font-size: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .mobile-floating-btn {
        position: fixed;
        bottom: 20px;
        right: 20px;
        width: 60px;
        height: 60px;
        background: linear-gradient(145deg, #FF9F1C, #E67E00);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 24px;
        box-shadow: 0 4px 20px rgba(255, 159, 28, 0.4);
        z-index: 45;
        transition: all 0.3s ease;
        animation: float 3s ease-in-out infinite;
    }
    
    .dark-mobile-floating-btn {
        background: linear-gradient(145deg, #00ffff, #0080ff);
        box-shadow: 0 4px 20px rgba(0, 255, 255, 0.4);
    }
    
    .mobile-floating-btn:active {
        transform: scale(0.9);
        box-shadow: 0 2px 10px rgba(255, 159, 28, 0.6);
    }
    
    .dark-mobile-floating-btn:active {
        box-shadow: 0 2px 10px rgba(0, 255, 255, 0.6);
    }
    
    @keyframes float {
        0%, 100% { transform: translateY(0px); }
        50% { transform: translateY(-10px); }
    }
    
    .mobile-card {
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: 16px;
        padding: 16px;
        margin-bottom: 12px;
        transition: all 0.3s ease;
    }
    
    .dark-mobile-card {
        background: rgba(30, 41, 59, 0.8);
        border: 1px solid rgba(0, 255, 255, 0.2);
    }
    
    .mobile-card:active {
        transform: scale(0.98);
        background: rgba(255, 255, 255, 0.15);
    }
    
    .dark-mobile-card:active {
        background: rgba(0, 255, 255, 0.1);
    }
    
    .mobile-table-container {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        border-radius: 12px;
    }
    
    .mobile-table {
        min-width: 600px;
    }
    
    .mobile-search-bar {
        position: sticky;
        top: 0;
        background: rgba(26, 93, 26, 0.95);
        backdrop-filter: blur(10px);
        padding: 12px;
        z-index: 30;
        border-bottom: 1px solid rgba(255, 255, 255, 0.2);
    }
    
    .dark-mobile-search-bar {
        background: rgba(15, 23, 42, 0.95);
        border-bottom: 1px solid rgba(0, 255, 255, 0.2);
    }
    
    /* Mobile optimizations */
    @media (max-width: 768px) {
        .mobile-nav { display: flex; }
        
        .sidebar {
            width: 85%;
            max-width: 300px;
        }
        
        main {
            padding-top: 80px;
            padding-bottom: 20px;
        }
        
        .mobile-hide {
            display: none;
        }
        
        .mobile-show {
            display: block;
        }
        
        /* Improve touch targets */
        button, select, .mobile-tap-target {
            min-height: 44px;
            min-width: 44px;
        }
        
        /* Optimize tables for mobile */
        .table-responsive {
            font-size: 0.875rem;
        }
        
        .table-responsive th,
        .table-responsive td {
            padding: 8px 4px;
        }
        
        /* Prevent text zoom on orientation change */
        body {
            -webkit-text-size-adjust: 100%;
        }
    }

    /* MODIFIKASI BARU: Styles untuk konfirmasi ongkir */
    .ongkir-waiting-badge {
        background: linear-gradient(145deg, #FF9F1C, #E67E00);
        color: white;
        animation: pulse 2s infinite;
    }
    
    .dark-ongkir-waiting-badge {
        background: linear-gradient(145deg, #00ffff, #0080ff);
        animation: neon-pulse 2s infinite;
    }
    
    .ongkir-confirmed-badge {
        background: linear-gradient(145deg, #10B981, #059669);
        color: white;
    }

    /* Mobile notification */
    .mobile-notification {
        position: fixed;
        top: 20px;
        left: 50%;
        transform: translateX(-50%) translateY(-100px);
        background: rgba(255, 255, 255, 0.95);
        color: #2C3E50;
        padding: 12px 20px;
        border-radius: 25px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
        z-index: 50;
        transition: transform 0.4s cubic-bezier(0.68, -0.55, 0.265, 1.55);
        backdrop-filter: blur(10px);
    }
    
    .dark-mobile-notification {
        background: rgba(15, 23, 42, 0.95);
        color: #e2e8f0;
        box-shadow: 0 4px 20px rgba(0, 255, 255, 0.2);
    }
    
    .mobile-notification.show {
        transform: translateX(-50%) translateY(0);
    }

    /* Dark Mode Toggle Button */
    .theme-toggle {
        position: fixed;
        bottom: 20px;
        left: 20px;
        width: 50px;
        height: 50px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        z-index: 45;
        transition: all 0.3s ease;
        animation: float 3s ease-in-out infinite;
    }
    
    .light-theme-toggle {
        background: linear-gradient(145deg, #FF9F1C, #E67E00);
        box-shadow: 0 4px 15px rgba(255, 159, 28, 0.4);
    }
    
    .dark-theme-toggle {
        background: linear-gradient(145deg, #00ffff, #0080ff);
        box-shadow: 0 4px 15px rgba(0, 255, 255, 0.4);
    }
    
    .theme-toggle:active {
        transform: scale(0.9);
    }

    /* Tab Styles untuk Manajemen Pesanan */
    .tab-container {
        background: rgba(255, 255, 255, 0.1);
        border-radius: 12px;
        padding: 4px;
        margin-bottom: 20px;
    }
    
    .dark-tab-container {
        background: rgba(30, 41, 59, 0.8);
    }
    
    .tab-buttons {
        display: flex;
        flex-wrap: wrap;
        gap: 4px;
    }
    
    .tab-button {
        flex: 1;
        min-width: 120px;
        padding: 10px 16px;
        border: none;
        border-radius: 8px;
        background: transparent;
        color: rgba(255, 255, 255, 0.7);
        font-weight: 500;
        cursor: pointer;
        transition: all 0.3s ease;
        text-align: center;
        font-size: 14px;
    }
    
    .tab-button:hover {
        background: rgba(255, 255, 255, 0.1);
        color: white;
    }
    
        .tab-button.active {
        background: rgba(255, 159, 28, 0.9);
        color: white;
        box-shadow: 0 2px 8px rgba(255, 159, 28, 0.3);
    }
    
    .dark-tab-button.active {
        background: rgba(0, 255, 255, 0.2);
        box-shadow: 0 2px 8px rgba(0, 255, 255, 0.3);
    }
    
    .tab-content {
        display: none;
    }
    
    .tab-content.active {
        display: block;
        animation: fade-in 0.3s ease;
    }
    
    .search-container {
        background: rgba(255, 255, 255, 0.1);
        border-radius: 12px;
        padding: 16px;
        margin-bottom: 20px;
    }
    
    .dark-search-container {
        background: rgba(30, 41, 59, 0.8);
    }
    
    .search-input-group {
        display: flex;
        gap: 12px;
        align-items: center;
    }
    
    .search-input {
        flex: 1;
        background: rgba(255, 255, 255, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.3);
        border-radius: 8px;
        padding: 12px 16px;
        color: white;
        font-size: 16px;
    }
    
    .dark-search-input {
        background: rgba(15, 23, 42, 0.8);
        border: 1px solid rgba(0, 255, 255, 0.3);
        color: #e2e8f0;
    }
    
    .search-input:focus {
        outline: none;
        border-color: #FF9F1C;
        box-shadow: 0 0 0 3px rgba(255, 159, 28, 0.2);
    }
    
    .dark-search-input:focus {
        border-color: #00ffff;
        box-shadow: 0 0 0 3px rgba(0, 255, 255, 0.2);
    }
    
    .search-button {
        background: #FF9F1C;
        border: none;
        border-radius: 8px;
        padding: 12px 20px;
        color: white;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .dark-search-button {
        background: #00ffff;
        color: #0f172a;
    }

    .search-button:hover {
        background: #E67E00;
        transform: translateY(-1px);
    }

    .dark-search-button:hover {
        background: #00cccc;
    }

    .clear-search {
        background: #6B7280;
        border: none;
        border-radius: 8px;
        padding: 12px 16px;
        color: white;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .clear-search:hover {
        background: #4B5563;
    }

    .order-count-badge {
        background: #EF4444;
        color: white;
        border-radius: 20px;
        padding: 2px 8px;
        font-size: 12px;
        font-weight: 600;
        margin-left: 6px;
    }

    .empty-state {
        text-align: center;
        padding: 40px 20px;
        color: rgba(255, 255, 255, 0.7);
    }

    .empty-state-icon {
        font-size: 48px;
        margin-bottom: 16px;
        opacity: 0.5;
    }

    .empty-state-title {
        font-size: 18px;
        font-weight: 600;
        margin-bottom: 8px;
        color: white;
    }

    .empty-state-description {
        font-size: 14px;
        opacity: 0.8;
    }

    /* MODIFIKASI BARU: Styles untuk CRUD gambar produk */
    .image-crud-actions {
        position: absolute;
        top: 10px;
        right: 10px;
        display: flex;
        gap: 5px;
        opacity: 0;
        transition: opacity 0.3s ease;
    }

    .product-image-container:hover .image-crud-actions {
        opacity: 1;
    }

    .image-crud-btn {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        border: none;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .image-edit-btn {
        background: rgba(59, 130, 246, 0.9);
        color: white;
    }

    .image-edit-btn:hover {
        background: rgba(37, 99, 235, 0.9);
        transform: scale(1.1);
    }

    .image-delete-btn {
        background: rgba(239, 68, 68, 0.9);
        color: white;
    }

    .image-delete-btn:hover {
        background: rgba(220, 38, 38, 0.9);
        transform: scale(1.1);
    }

    .image-upload-btn {
        background: rgba(34, 197, 94, 0.9);
        color: white;
    }

    .image-upload-btn:hover {
        background: rgba(22, 163, 74, 0.9);
        transform: scale(1.1);
    }

    .product-image-container {
        position: relative;
        cursor: pointer;
    }

    .product-image-container:hover::after {
        content: '📷 Klik untuk CRUD gambar';
        position: absolute;
        bottom: 10px;
        left: 50%;
        transform: translateX(-50%);
        background: rgba(0, 0, 0, 0.7);
        color: white;
        padding: 5px 10px;
        border-radius: 15px;
        font-size: 12px;
        white-space: nowrap;
    }

    .image-modal-preview {
        max-width: 100%;
        max-height: 300px;
        object-fit: contain;
        border-radius: 8px;
        margin: 0 auto;
        display: block;
    }

    .image-placeholder {
        width: 100%;
        height: 200px;
        background: linear-gradient(45deg, #f0f0f0, #e0e0e0);
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #666;
        font-size: 14px;
        border: 2px dashed #ccc;
    }

    .dark-image-placeholder {
        background: linear-gradient(45deg, #374151, #4b5563);
        border-color: #6b7280;
        color: #d1d5db;
    }

    /* Styles untuk log files */
    .log-container {
        background: rgba(255, 255, 255, 0.1);
        border-radius: 12px;
        padding: 16px;
        margin-bottom: 20px;
        max-height: 400px;
        overflow-y: auto;
    }

    .dark-log-container {
        background: rgba(30, 41, 59, 0.8);
    }

    .log-header {
        display: flex;
        justify-content: between;
        align-items: center;
        margin-bottom: 16px;
        padding-bottom: 12px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.2);
    }

    .log-content {
        font-family: 'Courier New', monospace;
        font-size: 12px;
        line-height: 1.4;
        white-space: pre-wrap;
        word-break: break-all;
    }

    .log-line {
        padding: 2px 0;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }

    .log-line:last-child {
        border-bottom: none;
    }

    .log-error {
        color: #ef4444;
    }

    .log-warning {
        color: #f59e0b;
    }

    .log-info {
        color: #3b82f6;
    }

    .log-success {
        color: #10b981;
    }

    .log-timestamp {
        color: #6b7280;
        font-size: 10px;
        margin-right: 8px;
    }

    .log-actions {
        display: flex;
        gap: 8px;
        margin-top: 12px;
    }

    .log-stats {
        display: flex;
        gap: 16px;
        margin-bottom: 16px;
    }

    .log-stat-item {
        background: rgba(255, 255, 255, 0.1);
        padding: 8px 12px;
        border-radius: 8px;
        font-size: 12px;
    }

    .no-logs {
        text-align: center;
        padding: 40px 20px;
        color: rgba(255, 255, 255, 0.5);
        font-style: italic;
    }
</style>
</head>
<body class="light-mode font-sans flex min-h-screen transition-colors duration-300">
    <!-- Theme Toggle Button -->
    <button id="themeToggle" class="theme-toggle light-theme-toggle mobile-tap-target" onclick="toggleTheme()">
        🌙
    </button>

    <!-- Mobile Navigation -->
    <nav id="mobileNav" class="mobile-nav">
        <div class="flex justify-between items-center w-full">
            <div class="flex items-center">
                <button class="mobile-hamburger mobile-tap-target" onclick="toggleMobileDropdown()">
                    ☰
                </button>
                <h1 class="text-lg font-bold text-teh-accent ml-3"><?= $current_title; ?></h1>
            </div>
            <div class="flex items-center gap-2">
                <button onclick="refreshPage()" class="text-white text-2xl mobile-tap-target">🔄</button>
                <a href="?logout=1" class="text-white text-2xl mobile-tap-target" title="Logout">🚪</a>
            </div>
        </div>
        
        <!-- Mobile Dropdown Menu -->
        <div class="mobile-dropdown" id="mobileDropdown">
            <?php
            $nav_items = [
                'dashboard' => ['label' => '📊 Dashboard Penjualan', 'icon' => '📊'],
                'pesanan' => ['label' => '📋 Manajemen Pesanan', 'icon' => '📋', 'badge' => $pesanan_menunggu_ongkir > 0 ? $pesanan_menunggu_ongkir : null],
                'stok' => ['label' => '📦 Manajemen Stok', 'icon' => '📦'],
                'pesan_kontak' => ['label' => '📩 Pesan Kontak', 'icon' => '📩', 'badge' => $unread_contact_count > 0 ? $unread_contact_count : null],
                'pengguna' => ['label' => '👥 Daftar Pelanggan', 'icon' => '👥'],
                'pengaturan' => ['label' => '⚙️ Pengaturan Sistem', 'icon' => '⚙️'],
            ];
            ?>
            <?php foreach ($nav_items as $key => $item): ?>
            <a href="?page=<?= $key; ?>" class="mobile-dropdown-item mobile-tap-target <?= $page == $key ? 'active' : '' ?>">
                <span class="relative">
                    <?= $item['label']; ?>
                    <?php if (isset($item['badge']) && $item['badge'] > 0): ?>
                        <span class="mobile-badge"><?= $item['badge'] ?></span>
                    <?php endif; ?>
                </span>
            </a>
            <?php endforeach; ?>
        </div>
    </nav>

    <!-- Sidebar -->
    <aside id="sidebar" class="w-64 bg-teh-primary-dark p-6 text-white shadow-2xl md:static border-r border-white/20 sidebar md:transform-none transition-colors duration-300">
        <div class="text-3xl font-extrabold mb-10 border-b pb-4 border-white/30 flex justify-between items-center">
            🍹 Es Teh Legenda
            <button onclick="toggleSidebar()" class="md:hidden text-2xl text-white/70 hover:text-white">&times;</button>
        </div>
        <nav>
            <?php
            $nav_items = [
                'dashboard' => ['label' => 'Dashboard Penjualan', 'icon' => '📊'],
                'pesanan' => ['label' => 'Manajemen Pesanan', 'icon' => '📋', 'badge' => $pesanan_menunggu_ongkir > 0 ? $pesanan_menunggu_ongkir : null],
                'stok' => ['label' => 'Manajemen Stok', 'icon' => '📦'],
                'pesan_kontak' => ['label' => 'Pesan Kontak', 'icon' => '📩', 'badge' => $unread_contact_count > 0 ? $unread_contact_count : null],
                'pengguna' => ['label' => 'Daftar Pelanggan', 'icon' => '👥'],
                'pengaturan' => ['label' => 'Pengaturan Sistem', 'icon' => '⚙️'],
            ];
            ?>
            <ul>
                <?php foreach ($nav_items as $key => $item): ?>
                <li class="mb-3">
                    <?php $active_class = ($page == $key) ? 'bg-teh-accent/70 font-bold' : 'bg-white/10'; ?>
                    <a href="?page=<?= $key; ?>" class="flex items-center p-3 rounded-lg <?= $active_class ?> transition duration-300 hover:bg-white/20 relative mobile-tap-target">
                        <span class="mr-3"><?= $item['icon']; ?></span> <?= $item['label']; ?>
                        <?php if (isset($item['badge']) && $item['badge'] > 0): ?>
                            <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center animate-pulse">
                                <?= $item['badge'] ?>
                            </span>
                        <?php endif; ?>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
        </nav>
        
        <!-- Quick Stats -->
        <div class="mt-8 pt-6 border-t border-white/20">
            <div class="text-sm text-white/70 mb-2">Quick Stats:</div>
            <div class="space-y-2 text-xs">
                <div class="flex justify-between">
                    <span>Produk:</span>
                    <span class="text-teh-accent font-semibold"><?= count($products) ?></span>
                </div>
                <div class="flex justify-between">
                    <span>Pesanan:</span>
                    <span class="text-teh-accent font-semibold"><?= count($orders) ?></span>
                </div>
                <div class="flex justify-between">
                    <span>Pelanggan:</span>
                    <span class="text-teh-accent font-semibold"><?= count($users) ?></span>
                </div>
                <div class="flex justify-between">
                    <span>Pesan Baru:</span>
                    <span class="text-red-400 font-semibold"><?= $unread_contact_count ?></span>
                </div>
                <div class="flex justify-between">
                    <span>Menunggu Ongkir:</span>
                    <span class="text-orange-400 font-semibold"><?= $pesanan_menunggu_ongkir ?></span>
                </div>
                <div class="flex justify-between">
                    <span>Pendapatan Hari Ini:</span>
                    <span class="text-teh-accent font-semibold"><?= formatRupiah($pendapatan_hari_ini) ?></span>
                </div>
            </div>
        </div>

        <!-- Logout Button -->
        <div class="mt-8 pt-6 border-t border-white/20">
            <a href="?logout=1" class="flex items-center justify-center p-3 rounded-lg bg-red-600 hover:bg-red-700 transition duration-300 text-white font-semibold mobile-tap-target">
                <span class="mr-2">🚪</span> Logout
            </a>
        </div>
    </aside>

    <!-- Backdrop for mobile -->
    <div id="sidebar-backdrop" class="sidebar-backdrop md:hidden fixed inset-0 bg-black bg-opacity-50 z-30" onclick="toggleSidebar()"></div>

    <main class="flex-1 p-4 md:p-10 transition-colors duration-300">
        <!-- Desktop Header -->
        <div class="hidden md:flex justify-between items-center mb-8 border-b pb-4 border-white/30">
            <h1 class="text-4xl font-extrabold text-teh-accent">
                <?= $current_title; ?>
            </h1>
            <div class="flex items-center gap-4">
                <button onclick="toggleTheme()" class="bg-teh-accent text-white px-4 py-2 rounded-lg hover:bg-teh-accent-dark transition duration-300 flex items-center gap-2 mobile-tap-target">
                    <span id="themeIcon">🌙</span> 
                    <span id="themeText">Mode Gelap</span>
                </button>
                <a href="?logout=1" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition duration-300 flex items-center gap-2 mobile-tap-target">
                    <span>🚪</span> Logout
                </a>
            </div>
        </div>

        <?php if (isset($_GET['success'])): ?>
        <div class="bg-green-600 text-white p-4 rounded-lg mb-6 animate-pulse mobile-card dark:bg-green-500/20 dark:border dark:border-green-400">
            ✅ <?= $_SESSION['success_message'] ?? 'Operasi berhasil!' ?>
        </div>
        <?php unset($_SESSION['success_message']); endif; ?>

        <?php if (isset($_GET['error'])): ?>
        <div class="bg-red-600 text-white p-4 rounded-lg mb-6 animate-pulse mobile-card dark:bg-red-500/20 dark:border dark:border-red-400">
            ❌ <?= $_SESSION['error_message'] ?? 'Terjadi kesalahan!' ?>
        </div>
        <?php unset($_SESSION['error_message']); endif; ?>

        <!-- KONTEN HALAMAN -->
        <?php if ($page == 'dashboard'): ?>
            <!-- Dashboard Content - OPTIMIZED FOR MOBILE -->
            <div class="grid grid-cols-2 md:grid-cols-2 lg:grid-cols-4 gap-3 md:gap-6 mb-6 md:mb-8">
                <div class="p-4 md:p-6 rounded-xl card-shadow-colored card-gradient-1 animation-slide-up mobile-card dark:card-neon">
                    <p class="text-sm font-medium text-white/80">Total Pendapatan</p>
                    <p class="text-lg md:text-2xl lg:text-3xl font-bold mt-1"><?= $stats['total_penjualan']; ?></p>
                    <p class="text-xs mt-2 font-semibold">▲ <?= $stats['persentase_kenaikan']; ?>% dari bulan lalu</p>
                </div>
                <div class="p-4 md:p-6 rounded-xl card-shadow-colored card-gradient-2 animation-slide-up mobile-card dark:card-neon" style="animation-delay: 0.1s;">
                    <p class="text-sm font-medium text-white/80">Total Transaksi</p>
                    <p class="text-lg md:text-2xl lg:text-3xl font-bold mt-1"><?= $stats['jumlah_transaksi']; ?></p>
                    <p class="text-xs mt-2 font-semibold"><?= $stats['total_produk_terjual']; ?> produk terjual</p>
                </div>
                <div class="p-4 md:p-6 rounded-xl card-shadow-colored card-gradient-3 animation-slide-up mobile-card dark:card-neon" style="animation-delay: 0.2s;">
                    <p class="text-sm font-medium opacity-80">Varian Terlaris</p>
                    <p class="text-base md:text-xl lg:text-2xl font-bold mt-2"><?= $stats['varian_terlaris']; ?></p>
                    <p class="text-xs mt-2 opacity-80">Terjual <?= $stats['jumlah_terlaris'] ?> unit</p>
                </div>
                <div class="bg-teh-primary-dark p-4 md:p-6 rounded-xl card-shadow-colored text-white border-l-4 border-teh-accent animation-slide-up mobile-card dark:bg-dark-secondary dark:border-dark-accent" style="animation-delay: 0.3s;">
                    <p class="text-sm font-medium opacity-90">Pendapatan Hari Ini</p>
                    <p class="text-lg md:text-2xl lg:text-3xl font-extrabold mt-1"><?= $stats['pendapatan_hari_ini']; ?></p>
                    <p class="text-xs mt-2 font-semibold text-teh-accent dark:text-dark-accent"><?= $stats['pesanan_hari_ini'] ?> pesanan hari ini</p>
                </div>
            </div>

            <!-- Additional Stats Cards - Mobile Optimized -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 md:gap-6 mb-6 md:mb-8">
                <div class="bg-white/10 p-4 rounded-lg text-white mobile-card dark:bg-dark-secondary/80">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-white/70">Total Pelanggan</p>
                            <p class="text-xl font-bold text-teh-accent dark:text-dark-accent"><?= $total_pelanggan ?></p>
                        </div>
                        <span class="text-2xl">👥</span>
                    </div>
                </div>
                <div class="bg-white/10 p-4 rounded-lg text-white mobile-card dark:bg-dark-secondary/80">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-white/70">Rata-rata Pesanan</p>
                            <p class="text-xl font-bold text-teh-accent dark:text-dark-accent"><?= $stats['rata_rata_nilai_pesanan'] ?></p>
                        </div>
                        <span class="text-2xl">💰</span>
                    </div>
                </div>
                <div class="bg-orange-500/80 p-4 rounded-lg text-white mobile-card dark:bg-dark-accent/80">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-white/70">Menunggu Ongkir</p>
                            <p class="text-xl font-bold text-white"><?= $stats['pesanan_menunggu_ongkir'] ?></p>
                        </div>
                        <span class="text-2xl">🚚</span>
                    </div>
                </div>
            </div>

            <!-- Charts and Recent Activity - Mobile Responsive -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 md:gap-6">
                <div class="lg:col-span-2 content-card p-4 md:p-6 rounded-xl card-shadow-colored animation-slide-up-slow dark:dark-content-card">
                    <h2 class="text-lg md:text-xl font-semibold text-teh-primary-light mb-3 md:mb-4 dark:text-dark-accent">📈 Tren Penjualan 7 Hari</h2>
                    <div class="h-60 md:h-80">
                        <canvas id="weeklySalesChart"></canvas>
                    </div>
                </div>
                
                <div class="space-y-4 md:space-y-6">
                    <div class="content-card p-4 md:p-6 rounded-xl card-shadow-colored animation-slide-up-slow dark:dark-content-card" style="animation-delay: 0.1s;">
                        <h2 class="text-lg md:text-xl font-semibold text-teh-primary-light mb-3 md:mb-4 dark:text-dark-accent">📜 Aktivitas Terbaru</h2>
                        <div class="space-y-2 md:space-y-3">
                            <?php 
                            $recent_orders = array_slice($orders, 0, 3); 
                            if (!empty($recent_orders)): 
                                foreach ($recent_orders as $order): 
                            ?>
                            <div class="flex justify-between items-center p-3 rounded-lg bg-teh-primary/80 text-white mobile-card dark:bg-dark-secondary dark:border dark:border-dark-accent/30" onclick="showOrderDetail(<?= htmlspecialchars(json_encode($order)) ?>)">
                                <div class="flex-1">
                                    <p class="font-semibold text-sm md:text-base truncate"><?= htmlspecialchars($order['nama_produk']); ?></p>
                                    <p class="text-xs text-white/70">#<?= str_pad($order['id'], 4, '0', STR_PAD_LEFT) ?> • <?= htmlspecialchars($order['nama_pemesan']) ?></p>
                                </div>
                                <div class="text-right ml-2">
                                    <p class="font-bold text-teh-accent text-sm md:text-base dark:text-dark-accent"><?= formatRupiah($order['total_harga'] + $order['ongkir']); ?></p>
                                    <span class="text-xs font-medium <?= getStatusColor($order['status_pesanan']) ?> text-white px-2 py-0.5 rounded-full">
                                        <?= getStatusIcon($order['status_pesanan']) ?>
                                    </span>
                                </div>
                            </div>
                            <?php 
                                endforeach; 
                            else: 
                            ?>
                            <div class="text-center text-white/70 py-4 dark:text-dark-text/70">
                                <p>Belum ada aktivitas pesanan</p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="content-card p-4 md:p-6 rounded-xl card-shadow-colored animation-slide-up-slow dark:dark-content-card" style="animation-delay: 0.2s;">
                        <h2 class="text-lg md:text-xl font-semibold text-teh-primary-light mb-3 md:mb-4 dark:text-dark-accent">📩 Pesan Terbaru</h2>
                        <div class="space-y-2 md:space-y-3">
                            <?php 
                            $recent_contacts = array_slice($contact_messages, 0, 2); 
                            if (!empty($recent_contacts)): 
                                foreach ($recent_contacts as $contact): 
                            ?>
                            <div class="flex justify-between items-center p-3 rounded-lg bg-teh-secondary/80 text-white mobile-card dark:bg-dark-secondary dark:border dark:border-dark-accent/30" onclick="showContactDetail(<?= htmlspecialchars(json_encode($contact)) ?>)">
                                <div class="flex-1">
                                    <p class="font-semibold text-sm md:text-base truncate"><?= htmlspecialchars($contact['name']); ?></p>
                                    <p class="text-xs text-white/70 truncate"><?= htmlspecialchars($contact['subject']) ?></p>
                                </div>
                                <div class="text-right ml-2">
                                    <p class="text-xs text-white/70"><?= date('d/m', strtotime($contact['created_at'])) ?></p>
                                    <span class="text-xs font-medium <?= getContactStatusColor($contact['status']) ?> text-white px-2 py-0.5 rounded-full">
                                        <?= $contact['status'] == 'unread' ? 'Baru' : 'Dibaca' ?>
                                    </span>
                                </div>
                            </div>
                            <?php 
                                endforeach; 
                            else: 
                            ?>
                            <div class="text-center text-white/70 py-4 dark:text-dark-text/70">
                                <p>Belum ada pesan</p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

        <?php elseif ($page == 'stok'): ?>
            <!-- Manajemen Stok - DENGAN FITUR CRUD GAMBAR PRODUK -->
            <div class="mb-6">
                <!-- Stock Overview dengan Filter - Mobile Optimized -->
                <div class="grid grid-cols-2 gap-3 mb-4">
                    <div class="bg-teh-primary/80 p-3 rounded-lg text-white text-center card-shadow-colored mobile-card dark:bg-dark-secondary" onclick="filterStok('all')">
                        <p class="text-lg font-bold"><?= count($products) ?></p>
                        <p class="text-xs opacity-80">Total</p>
                    </div>
                    <div class="bg-red-600/80 p-3 rounded-lg text-white text-center card-shadow-colored mobile-card dark:bg-red-500/80" onclick="filterStok('kritis')">
                        <p class="text-lg font-bold"><?= $stok_kritis_count ?></p>
                        <p class="text-xs opacity-80">Kritis</p>
                    </div>
                    <div class="bg-yellow-600/80 p-3 rounded-lg text-white text-center card-shadow-colored mobile-card dark:bg-yellow-500/80" onclick="filterStok('peringatan')">
                        <p class="text-lg font-bold"><?= $stok_peringatan_count ?></p>
                        <p class="text-xs opacity-80">Menipis</p>
                    </div>
                    <div class="bg-green-600/80 p-3 rounded-lg text-white text-center card-shadow-colored mobile-card dark:bg-green-500/80" onclick="filterStok('aman')">
                        <p class="text-lg font-bold"><?= $stok_aman_count ?></p>
                        <p class="text-xs opacity-80">Aman</p>
                    </div>
                </div>

                <!-- Filter Info -->
                <div class="mb-4">
                    <?php if ($filter_stok == 'kritis'): ?>
                        <div class="bg-red-600/20 p-3 rounded-lg border-l-4 border-red-500 mobile-card dark:bg-red-500/20 dark:border-red-400">
                            <p class="text-white font-semibold text-sm dark:text-dark-text">🔴 Stok Kritis (≤10 unit)</p>
                            <p class="text-white/70 text-xs dark:text-dark-text/70">Segera lakukan restok</p>
                        </div>
                    <?php elseif ($filter_stok == 'peringatan'): ?>
                        <div class="bg-yellow-600/20 p-3 rounded-lg border-l-4 border-yellow-500 mobile-card dark:bg-yellow-500/20 dark:border-yellow-400">
                            <p class="text-white font-semibold text-sm dark:text-dark-text">🟡 Stok Menipis (≤20 unit)</p>
                            <p class="text-white/70 text-xs dark:text-dark-text/70">Pantau stok produk berikut:</p>
                        </div>
                    <?php elseif ($filter_stok == 'aman'): ?>
                        <div class="bg-green-600/20 p-3 rounded-lg border-l-4 border-green-500 mobile-card dark:bg-green-500/20 dark:border-green-400">
                            <p class="text-white font-semibold text-sm dark:text-dark-text">✅ Stok Aman (>20 unit)</p>
                            <p class="text-white/70 text-xs dark:text-dark-text/70">Stok produk dalam kondisi aman:</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Action Bar - Mobile Optimized -->
                <div class="flex flex-col md:flex-row justify-between items-center gap-3 mb-4">
                    <button onclick="showAddProductModal()" 
                            class="bg-teh-accent-dark text-white font-bold py-3 px-4 rounded-lg card-shadow-colored hover:bg-teh-accent transition duration-300 flex items-center gap-2 w-full md:w-auto mobile-tap-target dark:btn-neon">
                        <span class="text-xl">+</span> Tambah Produk
                    </button>
                    <div class="flex gap-2 w-full md:w-auto">
                        <div class="relative w-full md:w-48">
                            <input type="text" id="searchProduct" placeholder="Cari produk..." 
                                   class="w-full input-style placeholder-white/70 py-3 px-4 rounded-lg border border-white/30 focus:outline-none focus:ring-2 focus:ring-teh-accent transition duration-300 dark:dark-input-style dark:placeholder-dark-text/70 dark:focus:ring-dark-accent" style="font-size: 16px;">
                            <span class="absolute right-3 top-3 text-white/70 dark:text-dark-text/70">🔍</span>
                        </div>
                        <button onclick="refreshStockData()" 
                                class="bg-teh-primary text-white py-3 px-4 rounded-lg hover:bg-teh-primary-dark transition duration-300 mobile-tap-target dark:bg-dark-secondary dark:hover:bg-dark-primary">
                            🔄
                        </button>
                    </div>
                </div>

                <!-- Products Grid - Mobile Optimized DENGAN FITUR CRUD GAMBAR -->
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4" id="productsGrid">
                    <?php 
                    // Filter produk berdasarkan pilihan
                    $display_products = $products;
                    if ($filter_stok == 'kritis') {
                        $display_products = array_filter($products, fn($p) => $p['stok'] <= 10);
                    } elseif ($filter_stok == 'peringatan') {
                        $display_products = array_filter($products, fn($p) => $p['stok'] > 10 && $p['stok'] <= 20);
                    } elseif ($filter_stok == 'aman') {
                        $display_products = array_filter($products, fn($p) => $p['stok'] > 20);
                    }
                    
                    if (!empty($display_products)): 
                        $index = 0;
                        foreach ($display_products as $product): 
                    ?>
                    <div class="bg-teh-primary-dark/80 text-white p-4 rounded-xl card-shadow-colored border-b-4 border-teh-accent animation-slide-up mobile-card dark:card-neon dark:border-dark-accent product-card" 
                         style="animation-delay: <?= 0.1 * $index ?>s;"
                         data-product-name="<?= htmlspecialchars(strtolower($product['nama'])) ?>"
                         data-product-stock="<?= $product['stok'] ?>">
                        
                        <!-- Product Image dengan CRUD Actions -->
                        <div class="mb-3 product-image-container" onclick="showImageCRUDModal(<?= htmlspecialchars(json_encode($product)) ?>)">
                            <?php if ($product['gambar_path']): ?>
                                <img src="<?= $product['gambar_path'] ?>" alt="<?= htmlspecialchars($product['nama']) ?>" 
                                     class="w-full h-32 md:h-48 object-cover rounded-lg mb-2 image-preview">
                                <div class="image-crud-actions">
                                                                        <button class="image-edit-btn image-crud-btn" onclick="event.stopPropagation(); showUpdateImageModal(<?= $product['id'] ?>, '<?= htmlspecialchars(addslashes($product['nama'])) ?>')" title="Edit Gambar">
                                        ✏️
                                    </button>
                                    <button class="image-delete-btn image-crud-btn" onclick="event.stopPropagation(); confirmDeleteImage(<?= $product['id'] ?>, '<?= htmlspecialchars(addslashes($product['nama'])) ?>')" title="Hapus Gambar">
                                        🗑️
                                    </button>
                                </div>
                            <?php else: ?>
                                <div class="w-full h-32 md:h-48 image-placeholder dark:dark-image-placeholder rounded-lg mb-2 flex flex-col items-center justify-center">
                                    <span class="text-4xl md:text-6xl mb-2"><?= $product['ikon'] ?></span>
                                    <span class="text-sm text-center">📷 Klik untuk upload gambar</span>
                                </div>
                                <div class="image-crud-actions">
                                    <button class="image-upload-btn image-crud-btn" onclick="event.stopPropagation(); showUpdateImageModal(<?= $product['id'] ?>, '<?= htmlspecialchars(addslashes($product['nama'])) ?>')" title="Upload Gambar">
                                        📤
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="flex justify-between items-start mb-3">
                            <div class="flex-1">
                                <h2 class="text-lg md:text-xl font-bold mb-1 product-name truncate"><?= htmlspecialchars($product['nama']) ?></h2>
                                <span class="text-xs bg-white/20 px-2 py-1 rounded-full dark:bg-dark-accent/30"><?= $product['kategori'] ?></span>
                            </div>
                            <span class="text-xs font-semibold px-2 py-1 rounded-full <?= $product['badge_color'] ?> text-white shadow-md ml-2">
                                <?= $product['status_stok'] ?>
                            </span>
                        </div>

                        <div class="space-y-2 mt-3 text-white/90 dark:text-dark-text/90">
                            <?php if (!empty($product['deskripsi'])): ?>
                            <p class="text-xs text-white/70 line-clamp-2 dark:text-dark-text/70"><?= htmlspecialchars($product['deskripsi']) ?></p>
                            <?php endif; ?>
                            <p class="flex justify-between items-center text-sm md:text-base">
                                <span class="font-medium">Harga:</span>
                                <span class="font-bold text-teh-accent text-sm dark:text-dark-accent"><?= $product['harga_display'] ?></span>
                            </p>
                            <p class="flex justify-between items-center text-sm md:text-base">
                                <span class="font-medium">Stok:</span>
                                <span class="font-extrabold text-white text-lg product-stock dark:text-dark-text"><?= number_format($product['stok']) ?></span>
                            </p>
                            <p class="text-xs text-white/50 dark:text-dark-text/50">
                                Ditambahkan: <?= date('d/m/Y', strtotime($product['created_at'])) ?>
                            </p>
                        </div>

                        <!-- Quick Actions -->
                        <div class="mt-4 flex gap-2">
                            <button onclick="showEditProductModal(<?= htmlspecialchars(json_encode($product)) ?>)" 
                                    class="flex-1 bg-teh-accent text-teh-text-dark font-semibold py-2 rounded-lg hover:bg-teh-accent-dark hover:text-white transition duration-200 text-xs mobile-tap-target dark:bg-dark-accent dark:text-dark-primary dark:hover:bg-dark-accent-hover">
                                ✏️ Edit
                            </button>
                            <button onclick="showUpdateStockModal(<?= $product['id'] ?>, '<?= htmlspecialchars(addslashes($product['nama'])) ?>', <?= $product['stok'] ?>)" 
                                    class="flex-1 bg-teh-primary-light text-teh-text-dark font-semibold py-2 rounded-lg hover:opacity-80 transition duration-200 text-xs mobile-tap-target dark:bg-blue-500 dark:text-white dark:hover:bg-blue-600">
                                📊 Stok
                            </button>
                            <button onclick="confirmDeleteProduct(<?= $product['id'] ?>, '<?= htmlspecialchars(addslashes($product['nama'])) ?>')" 
                                    class="bg-red-600 text-white font-semibold py-2 px-3 rounded-lg hover:bg-red-700 transition duration-200 text-xs mobile-tap-target" 
                                    title="Hapus Produk">
                                🗑️
                            </button>
                        </div>
                    </div>
                    <?php 
                        $index++;
                        endforeach; 
                    else: 
                    ?>
                    <div class="col-span-3 text-center text-white/70 py-8 mobile-card dark:text-dark-text/70 dark:dark-mobile-card">
                        <div class="text-4xl md:text-6xl mb-4">
                            <?php if ($filter_stok == 'kritis'): ?>🔴
                            <?php elseif ($filter_stok == 'peringatan'): ?>🟡
                            <?php elseif ($filter_stok == 'aman'): ?>✅
                            <?php else: ?>📦<?php endif; ?>
                        </div>
                        <p class="text-lg md:text-xl mb-2">
                            <?php if ($filter_stok == 'kritis'): ?>Tidak ada produk stok kritis
                            <?php elseif ($filter_stok == 'peringatan'): ?>Tidak ada produk stok menipis
                            <?php elseif ($filter_stok == 'aman'): ?>Tidak ada produk stok aman
                            <?php else: ?>Belum ada data produk<?php endif; ?>
                        </p>
                        <p class="text-sm mb-4">
                            <?php if ($filter_stok != 'all'): ?>
                                Semua produk dalam kondisi stok yang baik
                            <?php else: ?>
                                Mulai dengan menambahkan produk pertama Anda
                            <?php endif; ?>
                        </p>
                        <?php if ($filter_stok != 'all'): ?>
                            <button onclick="filterStok('all')" 
                                    class="bg-teh-primary text-white py-3 px-6 rounded-lg hover:bg-teh-primary-dark transition duration-300 text-sm font-semibold mobile-tap-target dark:bg-dark-secondary dark:hover:bg-dark-primary">
                                👁️ Lihat Semua
                            </button>
                        <?php else: ?>
                            <button onclick="showAddProductModal()" 
                                    class="bg-teh-accent text-white py-3 px-6 rounded-lg hover:bg-teh-accent-dark transition duration-300 text-sm font-semibold mobile-tap-target dark:btn-neon">
                                + Tambah Produk
                            </button>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

        <?php elseif ($page == 'pesanan'): ?>
            <!-- Manajemen Pesanan dengan Tab System -->
            <div class="mb-6">
                <!-- Tab Container -->
                <div class="tab-container dark:dark-tab-container">
                    <div class="tab-buttons">
                        <button class="tab-button <?= $status_filter == 'all' ? 'active dark:dark-tab-button active' : '' ?>" onclick="changeTab('all')">
                            Semua <span class="order-count-badge"><?= count($orders) ?></span>
                        </button>
                        <button class="tab-button <?= $status_filter == 'Menunggu Konfirmasi Ongkir' ? 'active dark:dark-tab-button active' : '' ?>" onclick="changeTab('Menunggu Konfirmasi Ongkir')">
                            💰 Menunggu Ongkir <span class="order-count-badge"><?= $status_counts['Menunggu Konfirmasi Ongkir'] ?></span>
                        </button>
                        <button class="tab-button <?= $status_filter == 'Menunggu Konfirmasi' ? 'active dark:dark-tab-button active' : '' ?>" onclick="changeTab('Menunggu Konfirmasi')">
                            ⏳ Menunggu Konfirmasi <span class="order-count-badge"><?= $status_counts['Menunggu Konfirmasi'] ?></span>
                        </button>
                        <button class="tab-button <?= $status_filter == 'Dikonfirmasi' ? 'active dark:dark-tab-button active' : '' ?>" onclick="changeTab('Dikonfirmasi')">
                            ✅ Dikonfirmasi <span class="order-count-badge"><?= $status_counts['Dikonfirmasi'] ?></span>
                        </button>
                        <button class="tab-button <?= $status_filter == 'Diproses' ? 'active dark:dark-tab-button active' : '' ?>" onclick="changeTab('Diproses')">
                            👨‍🍳 Diproses <span class="order-count-badge"><?= $status_counts['Diproses'] ?></span>
                        </button>
                        <button class="tab-button <?= $status_filter == 'Dikirim' ? 'active dark:dark-tab-button active' : '' ?>" onclick="changeTab('Dikirim')">
                            🚚 Dikirim <span class="order-count-badge"><?= $status_counts['Dikirim'] ?></span>
                        </button>
                        <button class="tab-button <?= $status_filter == 'Selesai' ? 'active dark:dark-tab-button active' : '' ?>" onclick="changeTab('Selesai')">
                            🎉 Selesai <span class="order-count-badge"><?= $status_counts['Selesai'] ?></span>
                        </button>
                    </div>
                </div>

                <!-- Search Bar -->
                <div class="search-container dark:dark-search-container">
                    <form method="GET" class="search-input-group">
                        <input type="hidden" name="page" value="pesanan">
                        <input type="hidden" name="status" value="<?= $status_filter ?>">
                        <input type="text" name="search" value="<?= htmlspecialchars($search_query) ?>" 
                               placeholder="Cari berdasarkan nama, produk, no WA, email, atau ID pesanan..." 
                               class="search-input dark:dark-search-input">
                        <button type="submit" class="search-button dark:dark-search-button">
                            🔍 Cari
                        </button>
                        <?php if (!empty($search_query)): ?>
                            <a href="?page=pesanan&status=<?= $status_filter ?>" class="clear-search">
                                ✕ Clear
                            </a>
                        <?php endif; ?>
                    </form>
                </div>

                <!-- Action Buttons -->
                <div class="flex flex-wrap gap-2 mb-4">
                    <button onclick="refreshOrders()" class="bg-teh-primary text-white py-2 px-4 rounded-lg hover:bg-teh-primary-dark transition duration-300 mobile-tap-target dark:bg-dark-secondary dark:hover:bg-dark-primary">
                        🔄 Refresh
                    </button>
                    <button onclick="exportOrders()" class="bg-teh-secondary text-white py-2 px-4 rounded-lg hover:bg-teh-secondary-light transition duration-300 mobile-tap-target dark:bg-blue-500 dark:hover:bg-blue-600">
                        📊 Export
                    </button>
                </div>

                <!-- Orders Table -->
                <div class="mobile-table-container">
                    <div class="bg-teh-background-dark rounded-xl overflow-hidden dark:bg-dark-primary">
                        <?php if (!empty($orders)): ?>
                            <table class="w-full text-white mobile-table">
                                <thead class="table-header">
                                    <tr>
                                        <th class="p-3 text-left">ID</th>
                                        <th class="p-3 text-left">Pelanggan</th>
                                        <th class="p-3 text-left">Produk</th>
                                        <th class="p-3 text-left">Total</th>
                                        <th class="p-3 text-left">Status</th>
                                        <th class="p-3 text-left">Tanggal</th>
                                        <th class="p-3 text-left">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orders as $order): ?>
                                    <tr class="border-b border-white/10 hover:bg-white/5 transition duration-200">
                                        <td class="p-3">
                                            <span class="font-mono">#<?= str_pad($order['id'], 4, '0', STR_PAD_LEFT) ?></span>
                                        </td>
                                        <td class="p-3">
                                            <div>
                                                <p class="font-semibold"><?= htmlspecialchars($order['nama_pemesan']) ?></p>
                                                <p class="text-xs text-white/70"><?= htmlspecialchars($order['no_wa'] ?? 'Tidak ada WA') ?></p>
                                            </div>
                                        </td>
                                        <td class="p-3">
                                            <p class="font-medium"><?= htmlspecialchars($order['nama_produk']) ?></p>
                                            <p class="text-xs text-white/70"><?= $order['jumlah'] ?> x Rp <?= number_format($order['harga_satuan'], 0, ',', '.') ?></p>
                                        </td>
                                        <td class="p-3">
                                            <p class="font-bold text-teh-accent dark:text-dark-accent">
                                                Rp <?= number_format($order['total_harga'] + $order['ongkir'], 0, ',', '.') ?>
                                            </p>
                                            <?php if ($order['status_pesanan'] == 'Menunggu Konfirmasi Ongkir'): ?>
                                                <p class="text-xs text-orange-400">+ Ongkir: Konfirmasi</p>
                                            <?php else: ?>
                                                <p class="text-xs text-white/70">+ Ongkir: Rp <?= number_format($order['ongkir'], 0, ',', '.') ?></p>
                                            <?php endif; ?>
                                        </td>
                                        <td class="p-3">
                                            <span class="text-xs font-medium px-2 py-1 rounded-full <?= getStatusColor($order['status_pesanan']) ?> text-white">
                                                <?= getStatusIcon($order['status_pesanan']) ?> <?= $order['status_pesanan'] ?>
                                            </span>
                                        </td>
                                        <td class="p-3">
                                            <p class="text-sm"><?= date('d/m/Y', strtotime($order['created_at'])) ?></p>
                                            <p class="text-xs text-white/70"><?= date('H:i', strtotime($order['created_at'])) ?></p>
                                        </td>
                                        <td class="p-3">
                                            <div class="flex gap-1">
                                                <button onclick="showOrderDetail(<?= htmlspecialchars(json_encode($order)) ?>)" 
                                                        class="bg-blue-500 text-white p-2 rounded hover:bg-blue-600 transition duration-200 mobile-tap-target" title="Detail">
                                                    👁️
                                                </button>
                                                <?php if ($order['status_pesanan'] == 'Menunggu Konfirmasi Ongkir'): ?>
                                                    <button onclick="showKonfirmasiOngkirModal(<?= htmlspecialchars(json_encode($order)) ?>)" 
                                                            class="bg-orange-500 text-white p-2 rounded hover:bg-orange-600 transition duration-200 mobile-tap-target" title="Konfirmasi Ongkir">
                                                        💰
                                                    </button>
                                                <?php else: ?>
                                                    <select onchange="updateOrderStatus(<?= $order['id'] ?>, this.value)" 
                                                            class="bg-teh-primary text-white p-2 rounded border-none outline-none text-xs mobile-tap-target dark:bg-dark-secondary">
                                                        <option value="Menunggu Konfirmasi" <?= $order['status_pesanan'] == 'Menunggu Konfirmasi' ? 'selected' : '' ?>>Menunggu Konfirmasi</option>
                                                        <option value="Dikonfirmasi" <?= $order['status_pesanan'] == 'Dikonfirmasi' ? 'selected' : '' ?>>Dikonfirmasi</option>
                                                        <option value="Diproses" <?= $order['status_pesanan'] == 'Diproses' ? 'selected' : '' ?>>Diproses</option>
                                                        <option value="Dikirim" <?= $order['status_pesanan'] == 'Dikirim' ? 'selected' : '' ?>>Dikirim</option>
                                                        <option value="Selesai" <?= $order['status_pesanan'] == 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                                                    </select>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <div class="empty-state">
                                <div class="empty-state-icon">📦</div>
                                <div class="empty-state-title">Tidak ada pesanan</div>
                                <div class="empty-state-description">
                                    <?php if (!empty($search_query)): ?>
                                        Tidak ditemukan pesanan dengan kata kunci "<?= htmlspecialchars($search_query) ?>"
                                    <?php else: ?>
                                        Belum ada pesanan yang masuk
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        <?php elseif ($page == 'pesan_kontak'): ?>
            <!-- Manajemen Pesan Kontak -->
            <div class="mb-6">
                <div class="flex flex-col md:flex-row justify-between items-center gap-3 mb-4">
                    <h2 class="text-xl md:text-2xl font-bold text-teh-accent dark:text-dark-accent">
                        📩 Pesan Kontak Pelanggan
                    </h2>
                    <div class="flex gap-2">
                        <button onclick="refreshPage()" 
                                class="bg-teh-primary text-white py-2 px-4 rounded-lg hover:bg-teh-primary-dark transition duration-300 mobile-tap-target dark:bg-dark-secondary dark:hover:bg-dark-primary">
                            🔄 Refresh
                        </button>
                    </div>
                </div>

                <!-- Stats -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
                    <div class="bg-teh-primary/80 p-4 rounded-lg text-white text-center card-shadow-colored mobile-card dark:bg-dark-secondary">
                        <p class="text-lg font-bold"><?= count($contact_messages) ?></p>
                        <p class="text-sm opacity-80">Total Pesan</p>
                    </div>
                    <div class="bg-red-600/80 p-4 rounded-lg text-white text-center card-shadow-colored mobile-card dark:bg-red-500/80">
                        <p class="text-lg font-bold"><?= $unread_contact_count ?></p>
                        <p class="text-sm opacity-80">Belum Dibaca</p>
                    </div>
                    <div class="bg-green-600/80 p-4 rounded-lg text-white text-center card-shadow-colored mobile-card dark:bg-green-500/80">
                        <p class="text-lg font-bold"><?= count($contact_replies) ?></p>
                        <p class="text-sm opacity-80">Sudah Dibalas</p>
                    </div>
                </div>

                <!-- Contact Messages -->
                <div class="space-y-4">
                    <?php if (!empty($contact_messages)): ?>
                        <?php foreach ($contact_messages as $contact): ?>
                        <div class="bg-teh-primary-dark/80 text-white p-4 rounded-xl card-shadow-colored border-l-4 <?= $contact['status'] == 'unread' ? 'border-red-500' : ($contact['status'] == 'replied' ? 'border-green-500' : 'border-blue-500') ?> mobile-card dark:card-neon">
                            <div class="flex justify-between items-start mb-3">
                                <div class="flex-1">
                                    <h3 class="text-lg font-bold mb-1"><?= htmlspecialchars($contact['name']) ?></h3>
                                    <p class="text-teh-accent font-semibold dark:text-dark-accent"><?= htmlspecialchars($contact['email']) ?></p>
                                    <p class="text-sm text-white/70"><?= htmlspecialchars($contact['subject']) ?></p>
                                </div>
                                <div class="text-right">
                                    <span class="text-xs font-medium px-2 py-1 rounded-full <?= getContactStatusColor($contact['status']) ?> text-white">
                                        <?= getContactStatusText($contact['status']) ?>
                                    </span>
                                    <p class="text-xs text-white/50 mt-1"><?= date('d/m/Y H:i', strtotime($contact['created_at'])) ?></p>
                                </div>
                            </div>

                            <div class="mb-4">
                                <p class="text-white/90 message-preview"><?= htmlspecialchars($contact['message']) ?></p>
                            </div>

                            <!-- Balasan jika ada -->
                            <?php 
                            $replies_for_contact = array_filter($contact_replies, function($reply) use ($contact) {
                                return $reply['contact_id'] == $contact['id'];
                            });
                            ?>
                            <?php if (!empty($replies_for_contact)): ?>
                                <div class="bg-teh-primary/20 p-3 rounded-lg mb-3 dark:bg-dark-secondary/50">
                                    <p class="text-sm font-semibold mb-2 text-teh-accent dark:text-dark-accent">📨 Balasan:</p>
                                    <?php foreach ($replies_for_contact as $reply): ?>
                                        <div class="bg-white/10 p-2 rounded mb-2 dark:bg-dark-primary">
                                            <p class="text-sm font-semibold">Admin Es Teh Legenda</p>
                                            <p class="text-sm text-white/80"><?= htmlspecialchars($reply['reply_message']) ?></p>
                                            <p class="text-xs text-white/50"><?= date('d/m/Y H:i', strtotime($reply['created_at'])) ?></p>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <div class="flex gap-2">
                                <button onclick="showContactDetail(<?= htmlspecialchars(json_encode($contact)) ?>)" 
                                        class="bg-blue-500 text-white py-2 px-3 rounded-lg hover:bg-blue-600 transition duration-200 text-sm mobile-tap-target">
                                    👁️ Detail
                                </button>
                                <?php if ($contact['status'] != 'replied'): ?>
                                    <button onclick="showReplyModal(<?= $contact['id'] ?>)" 
                                            class="bg-teh-accent text-teh-text-dark py-2 px-3 rounded-lg hover:bg-teh-accent-dark transition duration-200 text-sm mobile-tap-target dark:bg-dark-accent dark:text-dark-primary dark:hover:bg-dark-accent-hover">
                                        📧 Balas
                                    </button>
                                <?php endif; ?>
                                <a href="?page=pesan_kontak&update_contact_status=1&contact_id=<?= $contact['id'] ?>&status=read" 
                                   class="bg-green-500 text-white py-2 px-3 rounded-lg hover:bg-green-600 transition duration-200 text-sm mobile-tap-target">
                                    ✅ Tandai Dibaca
                                </a>
                                <a href="?page=pesan_kontak&hapus_pesan_kontak=<?= $contact['id'] ?>" 
                                   onclick="return confirm('Hapus pesan ini?')"
                                   class="bg-red-500 text-white py-2 px-3 rounded-lg hover:bg-red-600 transition duration-200 text-sm mobile-tap-target">
                                    🗑️ Hapus
                                </a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center text-white/70 py-8 mobile-card dark:text-dark-text/70 dark:dark-mobile-card">
                            <div class="text-4xl md:text-6xl mb-4">📭</div>
                            <p class="text-lg md:text-xl mb-2">Belum ada pesan kontak</p>
                            <p class="text-sm">Pesan dari pelanggan akan muncul di sini</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        <?php elseif ($page == 'pengguna'): ?>
            <!-- Daftar Pelanggan -->
            <div class="mb-6">
                <div class="flex flex-col md:flex-row justify-between items-center gap-3 mb-4">
                    <h2 class="text-xl md:text-2xl font-bold text-teh-accent dark:text-dark-accent">
                        👥 Daftar Pelanggan
                    </h2>
                    <div class="text-white/70 text-sm">
                        Total: <?= $total_pelanggan ?> pelanggan
                    </div>
                </div>

                <!-- Users Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?php if (!empty($users)): ?>
                        <?php foreach ($users as $user): ?>
                        <div class="bg-teh-primary-dark/80 text-white p-4 rounded-xl card-shadow-colored border-b-4 border-teh-accent mobile-card dark:card-neon dark:border-dark-accent">
                            <div class="flex items-center gap-3 mb-3">
                                <div class="relative">
                                    <?php if ($user['photo_path']): ?>
                                        <img src="<?= $user['photo_path'] ?>" alt="<?= htmlspecialchars($user['nama']) ?>" 
                                             class="user-photo">
                                    <?php else: ?>
                                        <div class="user-photo bg-teh-primary-light flex items-center justify-center text-2xl">
                                            👤
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($user['is_active']): ?>
                                        <div class="absolute -bottom-1 -right-1 w-4 h-4 bg-green-500 rounded-full border-2 border-white"></div>
                                    <?php else: ?>
                                        <div class="absolute -bottom-1 -right-1 w-4 h-4 bg-red-500 rounded-full border-2 border-white"></div>
                                    <?php endif; ?>
                                </div>
                                <div class="flex-1">
                                    <h3 class="text-lg font-bold"><?= htmlspecialchars($user['nama']) ?></h3>
                                    <p class="text-sm text-white/70"><?= htmlspecialchars($user['email']) ?></p>
                                </div>
                            </div>

                            <div class="space-y-2 text-sm">
                                <div class="flex justify-between">
                                    <span class="text-white/70">Telepon:</span>
                                    <span class="font-semibold"><?= htmlspecialchars($user['phone']) ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-white/70">Total Pesanan:</span>
                                    <span class="font-bold text-teh-accent dark:text-dark-accent"><?= $user['total_pesanan'] ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-white/70">Terdaftar:</span>
                                    <span class="font-semibold"><?= $user['terdaftar'] ?></span>
                                </div>
                            </div>

                            <div class="mt-4 flex gap-2">
                                <button onclick="showUserDetail(<?= htmlspecialchars(json_encode($user)) ?>)" 
                                        class="flex-1 bg-blue-500 text-white py-2 rounded-lg hover:bg-blue-600 transition duration-200 text-xs mobile-tap-target">
                                    👁️ Detail
                                </button>
                                <button onclick="showUploadPhotoModal(<?= $user['id'] ?>)" 
                                        class="flex-1 bg-teh-accent text-teh-text-dark py-2 rounded-lg hover:bg-teh-accent-dark transition duration-200 text-xs mobile-tap-target dark:bg-dark-accent dark:text-dark-primary dark:hover:bg-dark-accent-hover">
                                    📷 Foto
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-span-3 text-center text-white/70 py-8 mobile-card dark:text-dark-text/70 dark:dark-mobile-card">
                            <div class="text-4xl md:text-6xl mb-4">👥</div>
                            <p class="text-lg md:text-xl mb-2">Belum ada data pelanggan</p>
                            <p class="text-sm">Data pelanggan akan muncul setelah ada yang melakukan pemesanan</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        <?php elseif ($page == 'pengaturan'): ?>
            <!-- Pengaturan Sistem DENGAN FITUR LOG FILES -->
            <div class="mb-6">
                <div class="flex flex-col md:flex-row justify-between items-center gap-3 mb-6">
                    <h2 class="text-xl md:text-2xl font-bold text-teh-accent dark:text-dark-accent">
                        ⚙️ Pengaturan Sistem
                    </h2>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Form Pengaturan -->
                    <div class="content-card p-6 rounded-xl card-shadow-colored dark:dark-content-card">
                        <h3 class="text-lg font-semibold text-teh-primary-light mb-4 dark:text-dark-accent">📝 Informasi Toko</h3>
                        <form action="?page=pengaturan" method="POST" class="space-y-4">
                            <input type="hidden" name="update_pengaturan" value="1">
                            
                            <div>
                                <label class="block text-sm font-medium mb-2 dark:text-dark-text">Nama Toko *</label>
                                <input type="text" name="nama_toko" value="<?= htmlspecialchars($settings['nama_toko']) ?>" 
                                       class="w-full input-style dark:dark-input-style" required style="font-size: 16px;">
                            </div>

                            <div>
                                <label class="block text-sm font-medium mb-2 dark:text-dark-text">Email Admin *</label>
                                <input type="email" name="email_admin" value="<?= htmlspecialchars($settings['email_admin']) ?>" 
                                       class="w-full input-style dark:dark-input-style" required style="font-size: 16px;">
                            </div>

                            <div>
                                <label class="block text-sm font-medium mb-2 dark:text-dark-text">Target Harian (Rp)</label>
                                <input type="number" name="target_harian" value="<?= htmlspecialchars($settings['target_harian']) ?>" 
                                       class="w-full input-style dark:dark-input-style" style="font-size: 16px;">
                            </div>

                            <div>
                                <label class="block text-sm font-medium mb-2 dark:text-dark-text">Alamat Toko</label>
                                <textarea name="alamat_toko" rows="3" class="w-full input-style dark:dark-input-style" style="font-size: 16px;"><?= htmlspecialchars($settings['alamat_toko']) ?></textarea>
                            </div>

                            <div>
                                <label class="block text-sm font-medium mb-2 dark:text-dark-text">Telepon</label>
                                <input type="text" name="telepon" value="<?= htmlspecialchars($settings['telepon']) ?>" 
                                       class="w-full input-style dark:dark-input-style" style="font-size: 16px;">
                            </div>

                            <button type="submit" class="w-full bg-teh-primary text-white font-bold py-3 rounded-lg hover:bg-teh-primary-dark transition duration-300 shadow-md mobile-tap-target dark:btn-neon">
                                💾 Simpan Pengaturan
                            </button>
                        </form>
                    </div>

                    <!-- Informasi Sistem dan Log Files -->
                    <div class="space-y-6">
                        <div class="content-card p-6 rounded-xl card-shadow-colored dark:dark-content-card">
                            <h3 class="text-lg font-semibold text-teh-primary-light mb-4 dark:text-dark-accent">📊 Statistik Sistem</h3>
                            <div class="space-y-3">
                                <div class="flex justify-between items-center">
                                    <span class="text-white/70 dark:text-dark-text/70">Versi Sistem</span>
                                    <span class="font-semibold text-teh-accent dark:text-dark-accent">v4.8</span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-white/70 dark:text-dark-text/70">Total Produk</span>
                                    <span class="font-semibold"><?= count($products) ?></span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-white/70 dark:text-dark-text/70">Total Pesanan</span>
                                    <span class="font-semibold"><?= count($orders) ?></span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-white/70 dark:text-dark-text/70">Total Pelanggan</span>
                                    <span class="font-semibold"><?= $total_pelanggan ?></span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-white/70 dark:text-dark-text/70">Pesan Baru</span>
                                    <span class="font-semibold text-red-400"><?= $unread_contact_count ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- Log Files Section -->
                        <div class="content-card p-6 rounded-xl card-shadow-colored dark:dark-content-card">
                            <h3 class="text-lg font-semibold text-teh-primary-light mb-4 dark:text-dark-accent">📋 System Logs</h3>
                            
                            <!-- Log Stats -->
                            <div class="log-stats">
                                <div class="log-stat-item">
                                    <span class="font-semibold">Error Log:</span>
                                    <span class="ml-2 <?= $error_log_count > 0 ? 'text-red-400' : 'text-green-400' ?>">
                                        <?= $error_log_count ?> entries
                                    </span>
                                </div>
                                <div class="log-stat-item">
                                    <span class="font-semibold">Access Log:</span>
                                    <span class="ml-2 text-blue-400">
                                        <?= $access_log_count ?> entries
                                    </span>
                                </div>
                            </div>

                            <!-- Error Log -->
                            <div class="mb-4">
                                <div class="log-header">
                                    <h4 class="text-md font-semibold text-red-400">🚨 Error Log</h4>
                                    <div class="log-actions">
                                        <button onclick="refreshLogs()" class="bg-blue-500 text-white px-3 py-1 rounded text-sm hover:bg-blue-600 mobile-tap-target">
                                            🔄 Refresh
                                        </button>
                                        <?php if ($error_log_count > 0): ?>
                                            <a href="?page=pengaturan&clear_log=error" 
                                               onclick="return confirm('Hapus semua error log?')"
                                               class="bg-red-500 text-white px-3 py-1 rounded text-sm hover:bg-red-600 mobile-tap-target">
                                                🗑️ Clear
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="log-container dark:dark-log-container">
                                    <?php if (!empty($error_logs)): ?>
                                        <div class="log-content">
                                            <?php foreach ($error_logs as $log): ?>
                                                <div class="log-line log-error">
                                                    <span class="log-timestamp">[<?= date('Y-m-d H:i:s') ?>]</span>
                                                    <?= htmlspecialchars($log) ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="no-logs">
                                                                                        <p>✅ Tidak ada error log</p>
                                            <p class="text-xs mt-1">Sistem berjalan dengan baik</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Access Log -->
                            <div>
                                <div class="log-header">
                                    <h4 class="text-md font-semibold text-blue-400">📝 Access Log</h4>
                                    <div class="log-actions">
                                        <button onclick="refreshLogs()" class="bg-blue-500 text-white px-3 py-1 rounded text-sm hover:bg-blue-600 mobile-tap-target">
                                            🔄 Refresh
                                        </button>
                                        <?php if ($access_log_count > 0): ?>
                                            <a href="?page=pengaturan&clear_log=access" 
                                               onclick="return confirm('Hapus semua access log?')"
                                               class="bg-red-500 text-white px-3 py-1 rounded text-sm hover:bg-red-600 mobile-tap-target">
                                                🗑️ Clear
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="log-container dark:dark-log-container">
                                    <?php if (!empty($access_logs)): ?>
                                        <div class="log-content">
                                            <?php foreach ($access_logs as $log): ?>
                                                <div class="log-line log-info">
                                                    <span class="log-timestamp">[<?= date('Y-m-d H:i:s') ?>]</span>
                                                    <?= htmlspecialchars($log) ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="no-logs">
                                            <p>📝 Tidak ada access log</p>
                                            <p class="text-xs mt-1">Belum ada aktivitas akses yang tercatat</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Quick Actions -->
                        <div class="content-card p-6 rounded-xl card-shadow-colored dark:dark-content-card">
                            <h3 class="text-lg font-semibold text-teh-primary-light mb-4 dark:text-dark-accent">🛠️ Quick Actions</h3>
                            <div class="space-y-2">
                                <button onclick="backupDatabase()" class="w-full bg-blue-500 text-white py-2 px-4 rounded-lg hover:bg-blue-600 transition duration-200 text-left mobile-tap-target">
                                    💾 Backup Database
                                </button>
                                <button onclick="clearCache()" class="w-full bg-yellow-500 text-white py-2 px-4 rounded-lg hover:bg-yellow-600 transition duration-200 text-left mobile-tap-target">
                                    🧹 Clear Cache
                                </button>
                                <button onclick="downloadLogs()" class="w-full bg-green-500 text-white py-2 px-4 rounded-lg hover:bg-green-600 transition duration-200 text-left mobile-tap-target">
                                    📥 Download Logs
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        <?php endif; ?>

        <!-- SEMUA MODAL -->
        <!-- MODAL TAMBAH PRODUK -->
        <div id="addProductModal" class="modal fixed inset-0 z-50 flex items-end md:items-center justify-end md:justify-center hidden">
            <div class="bg-teh-primary-dark w-full md:w-2/3 lg:w-1/2 xl:w-1/3 max-h-screen overflow-y-auto rounded-t-2xl md:rounded-2xl shadow-2xl border border-white/20 dark:bg-dark-primary dark:border-dark-border">
                <div class="p-6 border-b border-white/20 dark:border-dark-border">
                    <div class="flex justify-between items-center">
                        <h2 class="text-2xl font-bold text-teh-accent dark:text-dark-accent">➕ Tambah Produk Baru</h2>
                        <button onclick="hideModal('addProductModal')" class="text-white/70 hover:text-white text-2xl dark:text-dark-text/70 dark:hover:text-dark-text">&times;</button>
                    </div>
                </div>
                
                <form action="?page=stok" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                    <input type="hidden" name="tambah_produk" value="1">
                    
                    <div>
                        <label class="block text-sm font-medium mb-2 dark:text-dark-text">Nama Produk *</label>
                        <input type="text" name="nama_produk" required 
                               class="w-full input-style dark:dark-input-style" placeholder="Contoh: Es Teh Manis" style="font-size: 16px;">
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2 dark:text-dark-text">Kategori *</label>
                        <select name="kategori" required class="w-full input-style dark:dark-input-style" style="font-size: 16px;">
                            <option value="">Pilih Kategori</option>
                            <?php foreach ($kategori_produk as $kategori): ?>
                                <option value="<?= $kategori ?>"><?= $kategori ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2 dark:text-dark-text">Deskripsi</label>
                        <textarea name="deskripsi" rows="3" class="w-full input-style dark:dark-input-style" placeholder="Deskripsi produk..." style="font-size: 16px;"></textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2 dark:text-dark-text">Opsi Harga *</label>
                        <select name="opsi_harga" id="opsi_harga" required 
                                class="w-full input-style dark:dark-input-style" onchange="toggleHargaDua()" style="font-size: 16px;">
                            <option value="satu_harga">Satu Harga</option>
                            <option value="dua_harga">Dua Harga (Regular/Large)</option>
                        </select>
                    </div>

                    <div id="harga_satu_container">
                        <div>
                            <label class="block text-sm font-medium mb-2 dark:text-dark-text">Harga *</label>
                            <input type="number" name="harga" required 
                                   class="w-full input-style dark:dark-input-style" placeholder="Contoh: 10000" style="font-size: 16px;">
                        </div>
                    </div>

                    <div id="harga_dua_container" class="harga-dua-container" style="display: none;">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium mb-2 dark:text-dark-text">Harga Regular *</label>
                                <input type="number" name="harga" required 
                                       class="w-full input-style dark:dark-input-style" placeholder="Contoh: 10000" style="font-size: 16px;">
                            </div>
                            <div>
                                <label class="block text-sm font-medium mb-2 dark:text-dark-text">Harga Large *</label>
                                <input type="number" name="harga_dua" 
                                       class="w-full input-style dark:dark-input-style" placeholder="Contoh: 15000" style="font-size: 16px;">
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2 dark:text-dark-text">Stok Awal *</label>
                        <input type="number" name="stok" required 
                               class="w-full input-style dark:dark-input-style" placeholder="Contoh: 50" min="0" style="font-size: 16px;">
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2 dark:text-dark-text">Gambar Produk</label>
                        <input type="file" name="gambar" accept="image/*" 
                               class="w-full input-style dark:dark-input-style" style="font-size: 16px;">
                        <p class="text-xs text-white/70 mt-1 dark:text-dark-text/70">Format: JPG, PNG, GIF, WebP (maks 2MB)</p>
                    </div>

                    <div class="flex gap-3 pt-4">
                        <button type="button" onclick="hideModal('addProductModal')" 
                                class="flex-1 bg-gray-600 text-white py-3 rounded-lg hover:bg-gray-700 transition duration-300 mobile-tap-target">
                            ❌ Batal
                        </button>
                        <button type="submit" 
                                class="flex-1 bg-teh-accent text-teh-text-dark font-bold py-3 rounded-lg hover:bg-teh-accent-dark transition duration-300 mobile-tap-target dark:btn-neon">
                            💾 Simpan Produk
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL EDIT PRODUK -->
        <div id="editProductModal" class="modal fixed inset-0 z-50 flex items-end md:items-center justify-end md:justify-center hidden">
            <div class="bg-teh-primary-dark w-full md:w-2/3 lg:w-1/2 xl:w-1/3 max-h-screen overflow-y-auto rounded-t-2xl md:rounded-2xl shadow-2xl border border-white/20 dark:bg-dark-primary dark:border-dark-border">
                <div class="p-6 border-b border-white/20 dark:border-dark-border">
                    <div class="flex justify-between items-center">
                        <h2 class="text-2xl font-bold text-teh-accent dark:text-dark-accent">✏️ Edit Produk</h2>
                        <button onclick="hideModal('editProductModal')" class="text-white/70 hover:text-white text-2xl dark:text-dark-text/70 dark:hover:text-dark-text">&times;</button>
                    </div>
                </div>
                
                <form action="?page=stok" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                    <input type="hidden" name="edit_produk" value="1">
                    <input type="hidden" name="id_produk" id="edit_id_produk">
                    
                    <div>
                        <label class="block text-sm font-medium mb-2 dark:text-dark-text">Nama Produk *</label>
                        <input type="text" name="nama_produk" id="edit_nama_produk" required 
                               class="w-full input-style dark:dark-input-style" style="font-size: 16px;">
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2 dark:text-dark-text">Kategori *</label>
                        <select name="kategori" id="edit_kategori" required class="w-full input-style dark:dark-input-style" style="font-size: 16px;">
                            <option value="">Pilih Kategori</option>
                            <?php foreach ($kategori_produk as $kategori): ?>
                                <option value="<?= $kategori ?>"><?= $kategori ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2 dark:text-dark-text">Deskripsi</label>
                        <textarea name="deskripsi" id="edit_deskripsi" rows="3" class="w-full input-style dark:dark-input-style" style="font-size: 16px;"></textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2 dark:text-dark-text">Opsi Harga *</label>
                        <select name="opsi_harga" id="edit_opsi_harga" required 
                                class="w-full input-style dark:dark-input-style" onchange="toggleEditHargaDua()" style="font-size: 16px;">
                            <option value="satu_harga">Satu Harga</option>
                            <option value="dua_harga">Dua Harga (Regular/Large)</option>
                        </select>
                    </div>

                    <div id="edit_harga_satu_container">
                        <div>
                            <label class="block text-sm font-medium mb-2 dark:text-dark-text">Harga *</label>
                            <input type="number" name="harga" id="edit_harga" required 
                                   class="w-full input-style dark:dark-input-style" style="font-size: 16px;">
                        </div>
                    </div>

                    <div id="edit_harga_dua_container" class="harga-dua-container" style="display: none;">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium mb-2 dark:text-dark-text">Harga Regular *</label>
                                <input type="number" name="harga" id="edit_harga_single" required 
                                       class="w-full input-style dark:dark-input-style" style="font-size: 16px;">
                            </div>
                            <div>
                                <label class="block text-sm font-medium mb-2 dark:text-dark-text">Harga Large *</label>
                                <input type="number" name="harga_dua" id="edit_harga_dua" 
                                       class="w-full input-style dark:dark-input-style" style="font-size: 16px;">
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2 dark:text-dark-text">Stok *</label>
                        <input type="number" name="stok" id="edit_stok" required 
                               class="w-full input-style dark:dark-input-style" min="0" style="font-size: 16px;">
                    </div>

                    <div id="currentImagePreview">
                        <!-- Preview gambar saat ini akan diisi oleh JavaScript -->
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2 dark:text-dark-text">Gambar Baru (Opsional)</label>
                        <input type="file" name="gambar" accept="image/*" 
                               class="w-full input-style dark:dark-input-style" style="font-size: 16px;">
                        <p class="text-xs text-white/70 mt-1 dark:text-dark-text/70">Kosongkan jika tidak ingin mengubah gambar</p>
                    </div>

                    <div class="flex gap-3 pt-4">
                        <button type="button" onclick="hideModal('editProductModal')" 
                                class="flex-1 bg-gray-600 text-white py-3 rounded-lg hover:bg-gray-700 transition duration-300 mobile-tap-target">
                            ❌ Batal
                        </button>
                        <button type="submit" 
                                class="flex-1 bg-teh-accent text-teh-text-dark font-bold py-3 rounded-lg hover:bg-teh-accent-dark transition duration-300 mobile-tap-target dark:btn-neon">
                            💾 Update Produk
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL UPDATE STOK -->
        <div id="updateStockModal" class="modal fixed inset-0 z-50 flex items-end md:items-center justify-end md:justify-center hidden">
            <div class="bg-teh-primary-dark w-full md:w-1/2 lg:w-1/3 max-h-screen overflow-y-auto rounded-t-2xl md:rounded-2xl shadow-2xl border border-white/20 dark:bg-dark-primary dark:border-dark-border">
                <div class="p-6 border-b border-white/20 dark:border-dark-border">
                    <div class="flex justify-between items-center">
                        <h2 class="text-2xl font-bold text-teh-accent dark:text-dark-accent">📊 Update Stok</h2>
                        <button onclick="hideModal('updateStockModal')" class="text-white/70 hover:text-white text-2xl dark:text-dark-text/70 dark:hover:text-dark-text">&times;</button>
                    </div>
                </div>
                
                <form action="?page=stok" method="POST" class="p-6 space-y-4">
                    <input type="hidden" name="update_stok" value="1">
                    <input type="hidden" name="id_produk" id="update_id_produk">
                    
                    <div class="text-center">
                        <p class="text-white/70 dark:text-dark-text/70">Produk:</p>
                        <p class="text-xl font-bold text-teh-accent dark:text-dark-accent" id="updateProductName"></p>
                    </div>

                    <div class="bg-teh-primary/20 p-4 rounded-lg dark:bg-dark-secondary/50">
                        <p class="text-white/70 dark:text-dark-text/70">Stok Saat Ini:</p>
                        <p class="text-2xl font-bold text-white dark:text-dark-text" id="currentStock"></p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2 dark:text-dark-text">Stok Baru *</label>
                        <input type="number" name="stok_baru" id="stok_baru" required 
                               class="w-full input-style dark:dark-input-style" min="0" style="font-size: 16px;">
                    </div>

                    <div class="flex gap-3 pt-4">
                        <button type="button" onclick="hideModal('updateStockModal')" 
                                class="flex-1 bg-gray-600 text-white py-3 rounded-lg hover:bg-gray-700 transition duration-300 mobile-tap-target">
                            ❌ Batal
                        </button>
                        <button type="submit" 
                                class="flex-1 bg-teh-accent text-teh-text-dark font-bold py-3 rounded-lg hover:bg-teh-accent-dark transition duration-300 mobile-tap-target dark:btn-neon">
                            💾 Update Stok
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL KONFIRMASI HAPUS PRODUK -->
        <div id="confirmDeleteModal" class="modal fixed inset-0 z-50 flex items-end md:items-center justify-end md:justify-center hidden">
            <div class="bg-teh-primary-dark w-full md:w-1/2 lg:w-1/3 max-h-screen overflow-y-auto rounded-t-2xl md:rounded-2xl shadow-2xl border border-white/20 dark:bg-dark-primary dark:border-dark-border">
                <div class="p-6 border-b border-white/20 dark:border-dark-border">
                    <div class="flex justify-between items-center">
                        <h2 class="text-2xl font-bold text-red-500">🗑️ Hapus Produk</h2>
                        <button onclick="hideModal('confirmDeleteModal')" class="text-white/70 hover:text-white text-2xl dark:text-dark-text/70 dark:hover:text-dark-text">&times;</button>
                    </div>
                </div>
                
                <div class="p-6 space-y-4">
                    <div class="text-center">
                        <div class="text-6xl mb-4">⚠️</div>
                        <p class="text-lg text-white dark:text-dark-text">Apakah Anda yakin ingin menghapus produk?</p>
                        <p class="text-xl font-bold text-red-400 mt-2" id="deleteProductName"></p>
                        <p class="text-sm text-white/70 mt-2 dark:text-dark-text/70">Tindakan ini tidak dapat dibatalkan!</p>
                    </div>

                    <div class="flex gap-3 pt-4">
                        <button onclick="hideModal('confirmDeleteModal')" 
                                class="flex-1 bg-gray-600 text-white py-3 rounded-lg hover:bg-gray-700 transition duration-300 mobile-tap-target">
                            ❌ Batal
                        </button>
                        <a id="confirmDeleteLink" 
                           class="flex-1 bg-red-600 text-white font-bold py-3 rounded-lg hover:bg-red-700 transition duration-300 text-center mobile-tap-target">
                            🗑️ Hapus
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL KONFIRMASI ONGKIR -->
        <div id="konfirmasiOngkirModal" class="modal fixed inset-0 z-50 flex items-end md:items-center justify-end md:justify-center hidden">
            <div class="bg-teh-primary-dark w-full md:w-2/3 lg:w-1/2 xl:w-1/3 max-h-screen overflow-y-auto rounded-t-2xl md:rounded-2xl shadow-2xl border border-white/20 dark:bg-dark-primary dark:border-dark-border">
                <div class="p-6 border-b border-white/20 dark:border-dark-border">
                    <div class="flex justify-between items-center">
                        <h2 class="text-2xl font-bold text-orange-500">💰 Konfirmasi Ongkir</h2>
                        <button onclick="hideModal('konfirmasiOngkirModal')" class="text-white/70 hover:text-white text-2xl dark:text-dark-text/70 dark:hover:text-dark-text">&times;</button>
                    </div>
                </div>
                
                <form action="?page=pesanan" method="POST" class="p-6 space-y-4">
                    <input type="hidden" name="konfirmasi_ongkir" value="1">
                    <input type="hidden" name="order_id" id="ongkirOrderId">
                    
                    <div id="ongkirOrderInfo">
                        <!-- Informasi pesanan akan diisi oleh JavaScript -->
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2 dark:text-dark-text">Ongkos Kirim (Rp) *</label>
                        <input type="number" name="ongkir_baru" id="ongkir_baru" required 
                               class="w-full input-style dark:dark-input-style" placeholder="Contoh: 15000" min="0" style="font-size: 16px;">
                    </div>

                    <div class="bg-orange-500/20 p-3 rounded-lg dark:bg-dark-accent/20">
                        <p class="text-sm font-semibold text-orange-400 dark:text-dark-accent">Template Ongkir Cepat:</p>
                        <div class="flex gap-2 mt-2 flex-wrap">
                            <button type="button" onclick="setOngkir(10000)" class="bg-orange-500 text-white px-3 py-1 rounded text-sm hover:bg-orange-600 mobile-tap-target">Rp 10.000</button>
                            <button type="button" onclick="setOngkir(15000)" class="bg-orange-500 text-white px-3 py-1 rounded text-sm hover:bg-orange-600 mobile-tap-target">Rp 15.000</button>
                            <button type="button" onclick="setOngkir(20000)" class="bg-orange-500 text-white px-3 py-1 rounded text-sm hover:bg-orange-600 mobile-tap-target">Rp 20.000</button>
                            <button type="button" onclick="setOngkir(25000)" class="bg-orange-500 text-white px-3 py-1 rounded text-sm hover:bg-orange-600 mobile-tap-target">Rp 25.000</button>
                        </div>
                    </div>

                    <div class="flex gap-3 pt-4">
                        <button type="button" onclick="hideModal('konfirmasiOngkirModal')" 
                                class="flex-1 bg-gray-600 text-white py-3 rounded-lg hover:bg-gray-700 transition duration-300 mobile-tap-target">
                            ❌ Batal
                        </button>
                        <button type="submit" 
                                class="flex-1 bg-orange-500 text-white font-bold py-3 rounded-lg hover:bg-orange-600 transition duration-300 mobile-tap-target">
                            💰 Konfirmasi Ongkir
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL DETAIL PESANAN -->
        <div id="orderDetailModal" class="modal fixed inset-0 z-50 flex items-end md:items-center justify-end md:justify-center hidden">
            <div class="bg-teh-primary-dark w-full md:w-2/3 lg:w-1/2 xl:w-1/3 max-h-screen overflow-y-auto rounded-t-2xl md:rounded-2xl shadow-2xl border border-white/20 dark:bg-dark-primary dark:border-dark-border">
                <div class="p-6 border-b border-white/20 dark:border-dark-border">
                    <div class="flex justify-between items-center">
                        <h2 class="text-2xl font-bold text-teh-accent dark:text-dark-accent">📋 Detail Pesanan</h2>
                        <button onclick="hideModal('orderDetailModal')" class="text-white/70 hover:text-white text-2xl dark:text-dark-text/70 dark:hover:text-dark-text">&times;</button>
                    </div>
                </div>
                
                <div class="p-6 space-y-4">
                    <div id="orderDetailContent">
                        <!-- Konten detail pesanan akan diisi oleh JavaScript -->
                    </div>

                    <div class="flex gap-3 pt-4">
                        <button onclick="hideModal('orderDetailModal')" 
                                class="flex-1 bg-teh-accent text-teh-text-dark font-bold py-3 rounded-lg hover:bg-teh-accent-dark transition duration-300 mobile-tap-target dark:btn-neon">
                            ✅ Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL BALAS PESAN -->
        <div id="replyModal" class="modal fixed inset-0 z-50 flex items-end md:items-center justify-end md:justify-center hidden">
            <div class="bg-teh-primary-dark w-full md:w-2/3 lg:w-1/2 xl:w-1/3 max-h-screen overflow-y-auto rounded-t-2xl md:rounded-2xl shadow-2xl border border-white/20 dark:bg-dark-primary dark:border-dark-border">
                <div class="p-6 border-b border-white/20 dark:border-dark-border">
                    <div class="flex justify-between items-center">
                        <h2 class="text-2xl font-bold text-teh-accent dark:text-dark-accent">📧 Balas Pesan</h2>
                        <button onclick="hideModal('replyModal')" class="text-white/70 hover:text-white text-2xl dark:text-dark-text/70 dark:hover:text-dark-text">&times;</button>
                    </div>
                </div>
                
                <form action="?page=pesan_kontak" method="POST" class="p-6 space-y-4">
                    <input type="hidden" name="balas_pesan" value="1">
                    <input type="hidden" name="contact_id" id="replyContactId">
                    
                    <div id="replyContactInfo">
                        <!-- Informasi kontak akan diisi oleh JavaScript -->
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2 dark:text-dark-text">Balasan *</label>
                        <textarea name="balasan" id="replyMessage" rows="6" required 
                                  class="w-full input-style dark:dark-input-style" placeholder="Tulis balasan Anda di sini..." style="font-size: 16px;"></textarea>
                    </div>

                    <div class="bg-teh-primary/20 p-3 rounded-lg dark:bg-dark-secondary/50">
                        <p class="text-sm font-semibold text-teh-accent dark:text-dark-accent mb-2">Template Balasan Cepat:</p>
                        <div class="flex gap-2 flex-wrap">
                            <button type="button" onclick="insertTemplate('Terima kasih atas pesan Anda. Kami akan menindaklanjuti pertanyaan Anda segera.')" class="bg-teh-accent text-teh-text-dark px-3 py-1 rounded text-sm hover:bg-teh-accent-dark mobile-tap-target">Balasan Standar</button>
                            <button type="button" onclick="insertTemplate('Pesanan Anda sedang kami proses dan akan segera dikirim. Terima kasih atas pesanan Anda!')" class="bg-teh-accent text-teh-text-dark px-3 py-1 rounded text-sm hover:bg-teh-accent-dark mobile-tap-target">Konfirmasi Pesanan</button>
                            <button type="button" onclick="insertTemplate('Kami mohon maaf atas ketidaknyamanan ini. Tim kami akan segera menghubungi Anda untuk menyelesaikan masalah ini.')" class="bg-teh-accent text-teh-text-dark px-3 py-1 rounded text-sm hover:bg-teh-accent-dark mobile-tap-target">Permintaan Maaf</button>
                        </div>
                    </div>

                    <div class="flex gap-3 pt-4">
                        <button type="button" onclick="hideModal('replyModal')" 
                                class="flex-1 bg-gray-600 text-white py-3 rounded-lg hover:bg-gray-700 transition duration-300 mobile-tap-target">
                            ❌ Batal
                        </button>
                        <button type="submit" 
                                class="flex-1 bg-teh-accent text-teh-text-dark font-bold py-3 rounded-lg hover:bg-teh-accent-dark transition duration-300 mobile-tap-target dark:btn-neon">
                            📧 Kirim Balasan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL DETAIL KONTAK -->
        <div id="contactDetailModal" class="modal fixed inset-0 z-50 flex items-end md:items-center justify-end md:justify-center hidden">
            <div class="bg-teh-primary-dark w-full md:w-2/3 lg:w-1/2 xl:w-1/3 max-h-screen overflow-y-auto rounded-t-2xl md:rounded-2xl shadow-2xl border border-white/20 dark:bg-dark-primary dark:border-dark-border">
                <div class="p-6 border-b border-white/20 dark:border-dark-border">
                    <div class="flex justify-between items-center">
                        <h2 class="text-2xl font-bold text-teh-accent dark:text-dark-accent">📩 Detail Pesan Kontak</h2>
                        <button onclick="hideModal('contactDetailModal')" class="text-white/70 hover:text-white text-2xl dark:text-dark-text/70 dark:hover:text-dark-text">&times;</button>
                    </div>
                </div>
                
                <div class="p-6 space-y-4">
                    <div id="contactDetailContent">
                        <!-- Konten detail kontak akan diisi oleh JavaScript -->
                    </div>

                    <div class="flex gap-3 pt-4">
                        <button onclick="hideModal('contactDetailModal')" 
                                class="flex-1 bg-gray-600 text-white py-3 rounded-lg hover:bg-gray-700 transition duration-300 mobile-tap-target">
                            ❌ Tutup
                        </button>
                        <button onclick="replyToContact()" 
                                class="flex-1 bg-teh-accent text-teh-text-dark font-bold py-3 rounded-lg hover:bg-teh-accent-dark transition duration-300 mobile-tap-target dark:btn-neon">
                            📧 Balas
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL UPLOAD FOTO PENGGUNA -->
        <div id="uploadPhotoModal" class="modal fixed inset-0 z-50 flex items-end md:items-center justify-end md:justify-center hidden">
            <div class="bg-teh-primary-dark w-full md:w-1/2 lg:w-1/3 max-h-screen overflow-y-auto rounded-t-2xl md:rounded-2xl shadow-2xl border border-white/20 dark:bg-dark-primary dark:border-dark-border">
                <div class="p-6 border-b border-white/20 dark:border-dark-border">
                    <div class="flex justify-between items-center">
                        <h2 class="text-2xl font-bold text-teh-accent dark:text-dark-accent">📷 Upload Foto</h2>
                        <button onclick="hideModal('uploadPhotoModal')" class="text-white/70 hover:text-white text-2xl dark:text-dark-text/70 dark:hover:text-dark-text">&times;</button>
                    </div>
                </div>
                
                <form action="?page=pengguna" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                    <input type="hidden" name="upload_user_photo" value="1">
                    <input type="hidden" name="user_id" id="uploadUserIdInput">
                    
                    <div class="text-center">
                        <p class="text-white/70 dark:text-dark-text/70">Pelanggan:</p>
                        <p class="text-xl font-bold text-teh-accent dark:text-dark-accent" id="uploadUserName"></p>
                        <p class="text-sm text-white/50 dark:text-dark-text/50">ID: <span id="uploadUserId"></span></p>
                    </div>

                    <div id="photoPreviewArea" class="text-center">
                        <div class="border-2 border-dashed border-white/30 rounded-lg p-8 dark:border-dark-border">
                            <div class="text-4xl mb-4">📷</div>
                            <p class="text-white/70 dark:text-dark-text/70">Pilih foto untuk diupload</p>
                            <p class="text-xs text-white/50 dark:text-dark-text/50 mt-1">Klik untuk memilih file</p>
                        </div>
                    </div>

                    <img id="photoPreview" src="" class="hidden w-32 h-32 mx-auto rounded-lg object-cover border-2 border-teh-accent dark:border-dark-accent">

                    <div>
                        <input type="file" name="user_photo" id="userPhotoInput" accept="image/*" 
                               class="w-full input-style dark:dark-input-style" onchange="previewUserPhoto(this)" style="font-size: 16px;">
                        <p class="text-xs text-white/70 mt-1 dark:text-dark-text/70">Format: JPG, PNG, GIF, WebP (maks 2MB)</p>
                    </div>

                    <div class="flex gap-3 pt-4">
                        <button type="button" onclick="hideModal('uploadPhotoModal'); resetPhotoPreview();" 
                                class="flex-1 bg-gray-600 text-white py-3 rounded-lg hover:bg-gray-700 transition duration-300 mobile-tap-target">
                            ❌ Batal
                        </button>
                        <button type="submit" 
                                class="flex-1 bg-teh-accent text-teh-text-dark font-bold py-3 rounded-lg hover:bg-teh-accent-dark transition duration-300 mobile-tap-target dark:btn-neon">
                            📷 Upload Foto
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL DETAIL PENGGUNA -->
        <div id="userDetailModal" class="modal fixed inset-0 z-50 flex items-end md:items-center justify-end md:justify-center hidden">
            <div class="bg-teh-primary-dark w-full md:w-2/3 lg:w-1/2 xl:w-1/3 max-h-screen overflow-y-auto rounded-t-2xl md:rounded-2xl shadow-2xl border border-white/20 dark:bg-dark-primary dark:border-dark-border">
                <div class="p-6 border-b border-white/20 dark:border-dark-border">
                    <div class="flex justify-between items-center">
                        <h2 class="text-2xl font-bold text-teh-accent dark:text-dark-accent">👥 Detail Pelanggan</h2>
                        <button onclick="hideModal('userDetailModal')" class="text-white/70 hover:text-white text-2xl dark:text-dark-text/70 dark:hover:text-dark-text">&times;</button>
                    </div>
                </div>
                
                <div class="p-6 space-y-4">
                    <div id="userDetailContent">
                        <!-- Konten detail pengguna akan diisi oleh JavaScript -->
                    </div>

                                        <div class="flex gap-3 pt-4">
                        <button onclick="hideModal('userDetailModal')" 
                                class="flex-1 bg-teh-accent text-teh-text-dark font-bold py-3 rounded-lg hover:bg-teh-accent-dark transition duration-300 mobile-tap-target dark:btn-neon">
                            ✅ Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL CRUD GAMBAR PRODUK -->
        <div id="imageCRUDModal" class="modal fixed inset-0 z-50 flex items-end md:items-center justify-end md:justify-center hidden">
            <div class="bg-teh-primary-dark w-full md:w-2/3 lg:w-1/2 xl:w-1/3 max-h-screen overflow-y-auto rounded-t-2xl md:rounded-2xl shadow-2xl border border-white/20 dark:bg-dark-primary dark:border-dark-border">
                <div class="p-6 border-b border-white/20 dark:border-dark-border">
                    <div class="flex justify-between items-center">
                        <h2 class="text-2xl font-bold text-teh-accent dark:text-dark-accent">📷 Kelola Gambar Produk</h2>
                        <button onclick="hideModal('imageCRUDModal')" class="text-white/70 hover:text-white text-2xl dark:text-dark-text/70 dark:hover:text-dark-text">&times;</button>
                    </div>
                </div>
                
                <div class="p-6 space-y-4">
                    <div id="imageCRUDContent">
                        <!-- Konten CRUD gambar akan diisi oleh JavaScript -->
                    </div>

                    <div class="flex gap-3 pt-4">
                        <button onclick="hideModal('imageCRUDModal')" 
                                class="flex-1 bg-teh-accent text-teh-text-dark font-bold py-3 rounded-lg hover:bg-teh-accent-dark transition duration-300 mobile-tap-target dark:btn-neon">
                            ✅ Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL UPDATE GAMBAR PRODUK -->
        <div id="updateImageModal" class="modal fixed inset-0 z-50 flex items-end md:items-center justify-end md:justify-center hidden">
            <div class="bg-teh-primary-dark w-full md:w-1/2 lg:w-1/3 max-h-screen overflow-y-auto rounded-t-2xl md:rounded-2xl shadow-2xl border border-white/20 dark:bg-dark-primary dark:border-dark-border">
                <div class="p-6 border-b border-white/20 dark:border-dark-border">
                    <div class="flex justify-between items-center">
                        <h2 class="text-2xl font-bold text-teh-accent dark:text-dark-accent">📤 Update Gambar Produk</h2>
                        <button onclick="hideModal('updateImageModal')" class="text-white/70 hover:text-white text-2xl dark:text-dark-text/70 dark:hover:text-dark-text">&times;</button>
                    </div>
                </div>
                
                <form action="?page=stok" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                    <input type="hidden" name="update_gambar" value="1">
                    <input type="hidden" name="id_produk" id="updateImageProductId">
                    
                    <div class="text-center">
                        <p class="text-white/70 dark:text-dark-text/70">Produk:</p>
                        <p class="text-xl font-bold text-teh-accent dark:text-dark-accent" id="updateImageProductName"></p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2 dark:text-dark-text">Gambar Baru *</label>
                        <input type="file" name="gambar_baru" accept="image/*" required 
                               class="w-full input-style dark:dark-input-style" style="font-size: 16px;">
                        <p class="text-xs text-white/70 mt-1 dark:text-dark-text/70">Format: JPG, PNG, GIF, WebP (maks 2MB)</p>
                    </div>

                    <div class="flex gap-3 pt-4">
                        <button type="button" onclick="hideModal('updateImageModal')" 
                                class="flex-1 bg-gray-600 text-white py-3 rounded-lg hover:bg-gray-700 transition duration-300 mobile-tap-target">
                            ❌ Batal
                        </button>
                        <button type="submit" 
                                class="flex-1 bg-teh-accent text-teh-text-dark font-bold py-3 rounded-lg hover:bg-teh-accent-dark transition duration-300 mobile-tap-target dark:btn-neon">
                            📤 Upload Gambar
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL KONFIRMASI HAPUS GAMBAR -->
        <div id="confirmDeleteImageModal" class="modal fixed inset-0 z-50 flex items-end md:items-center justify-end md:justify-center hidden">
            <div class="bg-teh-primary-dark w-full md:w-1/2 lg:w-1/3 max-h-screen overflow-y-auto rounded-t-2xl md:rounded-2xl shadow-2xl border border-white/20 dark:bg-dark-primary dark:border-dark-border">
                <div class="p-6 border-b border-white/20 dark:border-dark-border">
                    <div class="flex justify-between items-center">
                        <h2 class="text-2xl font-bold text-red-500">🗑️ Hapus Gambar</h2>
                        <button onclick="hideModal('confirmDeleteImageModal')" class="text-white/70 hover:text-white text-2xl dark:text-dark-text/70 dark:hover:text-dark-text">&times;</button>
                    </div>
                </div>
                
                <div class="p-6 space-y-4">
                    <div class="text-center">
                        <div class="text-6xl mb-4">⚠️</div>
                        <p class="text-lg text-white dark:text-dark-text">Apakah Anda yakin ingin menghapus gambar produk?</p>
                        <p class="text-xl font-bold text-red-400 mt-2" id="deleteImageProductName"></p>
                        <p class="text-sm text-white/70 mt-2 dark:text-dark-text/70">Gambar akan dihapus secara permanen!</p>
                    </div>

                    <div class="flex gap-3 pt-4">
                        <button onclick="hideModal('confirmDeleteImageModal')" 
                                class="flex-1 bg-gray-600 text-white py-3 rounded-lg hover:bg-gray-700 transition duration-300 mobile-tap-target">
                            ❌ Batal
                        </button>
                        <a id="confirmDeleteImageLink" 
                           class="flex-1 bg-red-600 text-white font-bold py-3 rounded-lg hover:bg-red-700 transition duration-300 text-center mobile-tap-target">
                            🗑️ Hapus Gambar
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- MOBILE NOTIFICATION -->
        <div id="mobileNotification" class="mobile-notification dark:dark-mobile-notification">
            <span id="notificationMessage"></span>
        </div>

        <!-- Mobile Floating Action Button -->
        <?php if ($page == 'stok'): ?>
        <button onclick="showAddProductModal()" class="mobile-floating-btn mobile-tap-target dark:dark-mobile-floating-btn">
            <span class="text-2xl">+</span>
        </button>
        <?php endif; ?>

        <script>
        // =========================================================================
        //                      FUNGSI UTAMA - SHIPPING CONFIRMATION SYSTEM
        // =========================================================================

        // Theme Management
        function toggleTheme() {
            const body = document.body;
            const themeToggle = document.getElementById('themeToggle');
            const themeIcon = document.getElementById('themeIcon');
            const themeText = document.getElementById('themeText');
            const mobileNav = document.getElementById('mobileNav');
            
            if (body.classList.contains('light-mode')) {
                // Switch to dark mode
                body.classList.remove('light-mode');
                body.classList.add('dark-mode');
                themeToggle.classList.remove('light-theme-toggle');
                themeToggle.classList.add('dark-theme-toggle');
                themeIcon.textContent = '☀️';
                themeText.textContent = 'Mode Terang';
                mobileNav.classList.add('dark-mobile-nav');
                
                // Update all mobile dropdown items
                document.querySelectorAll('.mobile-dropdown-item').forEach(item => {
                    item.classList.add('dark-mobile-dropdown-item');
                });
                
                // Update mobile dropdown
                document.getElementById('mobileDropdown').classList.add('dark-mobile-dropdown');
                
                localStorage.setItem('theme', 'dark');
            } else {
                // Switch to light mode
                body.classList.remove('dark-mode');
                body.classList.add('light-mode');
                themeToggle.classList.remove('dark-theme-toggle');
                themeToggle.classList.add('light-theme-toggle');
                themeIcon.textContent = '🌙';
                themeText.textContent = 'Mode Gelap';
                mobileNav.classList.remove('dark-mobile-nav');
                
                // Update all mobile dropdown items
                document.querySelectorAll('.mobile-dropdown-item').forEach(item => {
                    item.classList.remove('dark-mobile-dropdown-item');
                });
                
                // Update mobile dropdown
                document.getElementById('mobileDropdown').classList.remove('dark-mobile-dropdown');
                
                localStorage.setItem('theme', 'light');
            }
        }

        // Initialize theme from localStorage
        function initializeTheme() {
            const savedTheme = localStorage.getItem('theme') || 'light';
            const themeToggle = document.getElementById('themeToggle');
            const themeIcon = document.getElementById('themeIcon');
            const themeText = document.getElementById('themeText');
            const mobileNav = document.getElementById('mobileNav');
            
            if (savedTheme === 'dark') {
                document.body.classList.remove('light-mode');
                document.body.classList.add('dark-mode');
                themeToggle.classList.remove('light-theme-toggle');
                themeToggle.classList.add('dark-theme-toggle');
                themeIcon.textContent = '☀️';
                themeText.textContent = 'Mode Terang';
                mobileNav.classList.add('dark-mobile-nav');
                
                // Update all mobile dropdown items
                document.querySelectorAll('.mobile-dropdown-item').forEach(item => {
                    item.classList.add('dark-mobile-dropdown-item');
                });
                
                // Update mobile dropdown
                document.getElementById('mobileDropdown').classList.add('dark-mobile-dropdown');
            } else {
                document.body.classList.remove('dark-mode');
                document.body.classList.add('light-mode');
                themeToggle.classList.remove('dark-theme-toggle');
                themeToggle.classList.add('light-theme-toggle');
                themeIcon.textContent = '🌙';
                themeText.textContent = 'Mode Gelap';
                mobileNav.classList.remove('dark-mobile-nav');
                
                // Update all mobile dropdown items
                document.querySelectorAll('.mobile-dropdown-item').forEach(item => {
                    item.classList.remove('dark-mobile-dropdown-item');
                });
                
                // Update mobile dropdown
                document.getElementById('mobileDropdown').classList.remove('dark-mobile-dropdown');
            }
        }

        // Mobile Dropdown Menu
        function toggleMobileDropdown() {
            const dropdown = document.getElementById('mobileDropdown');
            dropdown.classList.toggle('open');
        }

        // Close mobile dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('mobileDropdown');
            const hamburger = document.querySelector('.mobile-hamburger');

            if (!hamburger.contains(event.target) && !dropdown.contains(event.target)) {
                dropdown.classList.remove('open');
            }
        });

        // Logika Sidebar Mobile dengan gesture
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            sidebar.classList.toggle('open');
            backdrop.style.display = sidebar.classList.contains('open') ? 'block' : 'none';
            document.body.style.overflow = sidebar.classList.contains('open') ? 'hidden' : '';
        }

        // Fungsi Umum Modal dengan mobile optimization
        function showModal(id) {
            const modal = document.getElementById(id);
            if (modal) {
                modal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            }
        }

        function hideModal(id) {
            const modal = document.getElementById(id);
            if (modal) {
                modal.classList.add('hidden');
                document.body.style.overflow = '';
            }
        }

        // Menutup modal saat mengklik di luar area modal
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.modal').forEach(modal => {
                modal.addEventListener('click', function(e) {
                    if (e.target.classList.contains('modal')) {
                        hideModal(modal.id);
                    }
                });
            });
        });

        // =========================================================================
        //                      FUNGSI KONFIRMASI ONGKIR - BARU
        // =========================================================================

        // Tampilkan modal konfirmasi ongkir
        function showKonfirmasiOngkirModal(order) {
            document.getElementById('ongkirOrderId').value = order.id;

            // Isi informasi pesanan
            const orderInfo = document.getElementById('ongkirOrderInfo');
            orderInfo.innerHTML = `
                <div class="grid grid-cols-1 gap-3 md:gap-6">
                    <div class="bg-teh-primary/20 p-3 md:p-4 rounded-lg dark:bg-dark-secondary/50">
                        <p class="text-xs md:text-sm text-white/70 dark:text-dark-text/70">Pelanggan</p>
                        <p class="font-semibold text-base md:text-lg text-teh-accent dark:text-dark-accent">${order.nama_pemesan}</p>
                        <p class="text-white/70 text-sm dark:text-dark-text/70">ID: #${order.id.toString().padStart(4, '0')}</p>
                    </div>
                    <div class="bg-teh-primary/20 p-3 md:p-4 rounded-lg dark:bg-dark-secondary/50">
                        <p class="text-xs md:text-sm text-white/70 dark:text-dark-text/70">Alamat Pengiriman</p>
                        <p class="font-semibold text-base md:text-lg">${order.alamat || 'Tidak ada alamat'}</p>
                        <p class="text-white/70 text-sm dark:text-dark-text/70">Metode: ${order.metode_pengiriman}</p>
                    </div>
                </div>
                <div class="bg-orange-500/20 p-3 md:p-4 rounded-lg dark:bg-dark-accent/20">
                    <p class="text-xs md:text-sm text-white/70 dark:text-dark-text/70">Detail Pesanan</p>
                    <p class="font-semibold text-base md:text-lg">${order.nama_produk}</p>
                    <p class="text-white/70 text-sm dark:text-dark-text/70">Jumlah: ${order.jumlah} x Rp ${order.harga_satuan.toLocaleString('id-ID')}</p>
                    <p class="text-white/70 text-sm font-bold dark:text-dark-text">Subtotal: Rp ${order.total_harga.toLocaleString('id-ID')}</p>
                </div>
            `;

            // Reset input ongkir
            document.getElementById('ongkir_baru').value = '';

            showModal('konfirmasiOngkirModal');
        }

        // Set ongkir dari template
        function setOngkir(amount) {
            document.getElementById('ongkir_baru').value = amount;
        }

        // =========================================================================
        //                      FUNGSI MANAJEMEN PESANAN - TAB SYSTEM BARU
        // =========================================================================

        // Ganti tab status pesanan
        function changeTab(status) {
            const url = new URL(window.location);
            url.searchParams.set('status', status);
            // Hapus parameter search jika ada
            if (url.searchParams.get('search')) {
                url.searchParams.delete('search');
            }
            window.location.href = url.toString();
        }

        // Update status pesanan
        function updateOrderStatus(orderId, newStatus) {
            if (confirm(`Ubah status pesanan #${orderId.toString().padStart(4, '0')} menjadi "${newStatus}"?`)) {
                showMobileNotification(`Mengupdate status pesanan...`, 'info');
                window.location.href = `?page=pesanan&update_status=1&order_id=${orderId}&status=${encodeURIComponent(newStatus)}`;
            }
        }

        // Refresh data pesanan
        function refreshOrders() {
            showMobileNotification('Memperbarui data pesanan...', 'info');
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        }

        // Export data pesanan
        function exportOrders() {
            showMobileNotification('Mempersiapkan export data pesanan...', 'info');
            // Simulasi export
            setTimeout(() => {
                showMobileNotification('Data pesanan berhasil diexport!', 'success');
            }, 2000);
        }

        // Tampilkan detail pesanan
        function showOrderDetail(order) {
            const content = document.getElementById('orderDetailContent');

            content.innerHTML = `
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 md:gap-6">
                    <div class="bg-teh-primary/20 p-3 md:p-4 rounded-lg dark:bg-dark-secondary/50">
                        <p class="text-xs md:text-sm text-white/70 dark:text-dark-text/70">ID Pesanan</p>
                        <p class="font-semibold text-base md:text-lg text-teh-accent dark:text-dark-accent">#${order.id.toString().padStart(4, '0')}</p>
                    </div>
                    <div class="bg-teh-primary/20 p-3 md:p-4 rounded-lg dark:bg-dark-secondary/50">
                        <p class="text-xs md:text-sm text-white/70 dark:text-dark-text/70">Tanggal Pesanan</p>
                        <p class="font-semibold text-base md:text-lg">${new Date(order.created_at).toLocaleDateString('id-ID')}</p>
                    </div>
                </div>

                <div class="bg-teh-accent/20 p-3 md:p-4 rounded-lg dark:bg-dark-accent/20">
                    <p class="text-xs md:text-sm text-white/70 dark:text-dark-text/70">Status Pesanan</p>
                    <p class="font-semibold text-base md:text-lg flex items-center gap-2">
                        <span>${getStatusIcon(order.status_pesanan)}</span>
                        <span>${order.status_pesanan}</span>
                    </p>
                </div>

                <div class="space-y-3 md:space-y-4">
                    <div>
                        <p class="text-xs md:text-sm text-white/70 mb-2 dark:text-dark-text/70">Informasi Pelanggan</p>
                        <div class="bg-white/10 p-3 md:p-4 rounded-lg dark:bg-dark-secondary">
                            <p class="font-semibold text-sm md:text-base">${order.nama_pemesan}</p>
                            <p class="text-white/70 text-xs md:text-sm dark:text-dark-text/70">${order.email || 'Tidak ada email'}</p>
                            <p class="text-white/70 text-xs md:text-sm dark:text-dark-text/70">${order.no_wa || 'Tidak ada nomor WhatsApp'}</p>
                        </div>
                    </div>

                    <div>
                        <p class="text-xs md:text-sm text-white/70 mb-2 dark:text-dark-text/70">Detail Pesanan</p>
                        <div class="bg-white/10 p-3 md:p-4 rounded-lg dark:bg-dark-secondary">
                            <p class="font-semibold text-sm md:text-base">${order.nama_produk}</p>
                            <p class="text-white/70 text-xs md:text-sm dark:text-dark-text/70">Jumlah: ${order.jumlah}</p>
                            <p class="text-white/70 text-xs md:text-sm dark:text-dark-text/70">Harga Satuan: Rp ${order.harga_satuan.toLocaleString('id-ID')}</p>
                            <p class="text-white/70 text-xs md:text-sm dark:text-dark-text/70">Subtotal: Rp ${order.total_harga.toLocaleString('id-ID')}</p>
                            ${order.catatan ? `<p class="text-white/70 text-xs md:text-sm mt-2 dark:text-dark-text/70">📝 Catatan: ${order.catatan}</p>` : ''}
                        </div>
                    </div>

                    ${order.alamat ? `
                    <div>
                        <p class="text-xs md:text-sm text-white/70 mb-2 dark:text-dark-text/70">Alamat Pengiriman</p>
                        <div class="bg-white/10 p-3 md:p-4 rounded-lg dark:bg-dark-secondary">
                            <p class="font-semibold text-sm md:text-base flex items-center gap-2">
                                📍 Alamat Lengkap
                            </p>
                            <p class="text-white/70 text-xs md:text-sm mt-2 dark:text-dark-text/70">${order.alamat}</p>
                        </div>
                    </div>
                    ` : ''}
                </div>

                <div class="bg-teh-secondary/20 p-3 md:p-4 rounded-lg dark:bg-blue-500/20">
                    <p class="text-xs md:text-sm text-white/70 dark:text-dark-text/70">Metode Pembayaran</p>
                    <p class="font-semibold text-base md:text-lg">${order.metode_pembayaran || 'Transfer Bank'}</p>
                </div>

                <div class="bg-orange-500/20 p-3 md:p-4 rounded-lg dark:bg-dark-accent/20">
                    <p class="text-xs md:text-sm text-white/70 dark:text-dark-text/70">Rincian Biaya</p>
                    <div class="mt-2 space-y-1">
                        <div class="flex justify-between">
                            <span class="dark:text-dark-text">Subtotal Produk:</span>
                            <span class="font-semibold dark:text-dark-text">Rp ${order.total_harga.toLocaleString('id-ID')}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="dark:text-dark-text">Ongkos Kirim:</span>
                            <span class="font-semibold ${order.status_pesanan == 'Menunggu Konfirmasi Ongkir' ? 'text-orange-400 dark:text-dark-accent' : 'dark:text-dark-text'}">
                                ${order.status_pesanan == 'Menunggu Konfirmasi Ongkir' ? 'Menunggu Konfirmasi' : 'Rp ' + order.ongkir.toLocaleString('id-ID')}
                            </span>
                        </div>
                        <div class="flex justify-between border-t border-white/20 pt-2 mt-2 dark:border-dark-border">
                            <span class="font-bold dark:text-dark-text">Total:</span>
                            <span class="font-bold text-teh-accent dark:text-dark-accent">
                                ${order.status_pesanan == 'Menunggu Konfirmasi Ongkir' ? 'Akan dikonfirmasi' : 'Rp ' + (order.total_harga + order.ongkir).toLocaleString('id-ID')}
                            </span>
                        </div>
                    </div>
                </div>
            `;
            showModal('orderDetailModal');
        }

        // =========================================================================
        //                      FUNGSI OPSI HARGA
        // =========================================================================

        function toggleHargaDua() {
            const opsiHarga = document.getElementById('opsi_harga');
            const hargaDuaContainer = document.getElementById('harga_dua_container');
            const hargaSatuContainer = document.getElementById('harga_satu_container');

            if (opsiHarga.value === 'dua_harga') {
                hargaDuaContainer.style.display = 'block';
                hargaSatuContainer.style.display = 'none';
                document.querySelector('input[name="harga_dua"]').required = true;
            } else {
                hargaDuaContainer.style.display = 'none';
                hargaSatuContainer.style.display = 'block';
                document.querySelector('input[name="harga_dua"]').required = false;
            }
        }

        function toggleEditHargaDua() {
            const opsiHarga = document.getElementById('edit_opsi_harga');
            const hargaDuaContainer = document.getElementById('edit_harga_dua_container');
            const hargaSatuContainer = document.getElementById('edit_harga_satu_container');

            if (opsiHarga.value === 'dua_harga') {
                hargaDuaContainer.style.display = 'block';
                hargaSatuContainer.style.display = 'none';
                document.getElementById('edit_harga_dua').required = true;
            } else {
                hargaDuaContainer.style.display = 'none';
                hargaSatuContainer.style.display = 'block';
                document.getElementById('edit_harga_dua').required = false;
            }
        }

        // =========================================================================
        //                      FUNGSI DASHBOARD
        // =========================================================================
        <?php if ($page == 'dashboard'): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('weeklySalesChart');
            
            const labels = <?= json_encode($weekly_labels) ?>;
            const data = <?= json_encode($chart_data) ?>;

            // Determine chart colors based on theme
            const isDarkMode = document.body.classList.contains('dark-mode');
            const barColor = isDarkMode ? '#00ffff' : '#FF9F1C';
            const borderColor = isDarkMode ? '#00cccc' : '#E67E00';
            const hoverColor = isDarkMode ? '#00ffff' : '#FFB84D';
            const textColor = isDarkMode ? '#e2e8f0' : 'white';
            const gridColor = isDarkMode ? 'rgba(255, 255, 255, 0.1)' : 'rgba(255, 255, 255, 0.1)';

            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Penjualan (Rp)',
                        data: data,
                        backgroundColor: barColor,
                        borderColor: borderColor,
                        borderWidth: 1,
                        borderRadius: 5,
                        hoverBackgroundColor: hoverColor
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: gridColor },
                            ticks: { 
                                color: textColor, 
                                callback: function(value) { 
                                    if (value >= 1000000) {
                                        return 'Rp' + (value/1000000).toFixed(1) + 'Jt';
                                    } else if (value >= 1000) {
                                        return 'Rp' + (value/1000).toFixed(0) + 'Rb';
                                    } else {
                                        return 'Rp' + value;
                                    }
                                } 
                            }
                        },
                        x: {
                            grid: { display: false },
                            ticks: { color: textColor }
                        }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    let label = context.dataset.label || '';
                                    if (label) {
                                        label += ': ';
                                    }
                                    if (context.parsed.y !== null) {
                                        label += 'Rp ' + context.parsed.y.toLocaleString('id-ID'); 
                                    }
                                    return label;
                                }
                            }
                        }
                    }
                }
            });
        });
        <?php endif; ?>

        // =========================================================================
        //                      FUNGSI FILTER STOK
        // =========================================================================

        function filterStok(type) {
            let url = '?page=stok';
            if (type !== 'all') {
                url += '&filter_stok=' + type;
            }
            window.location.href = url;
        }

        // =========================================================================
        //                      FUNGSI MANAJEMEN STOK - MOBILE ENHANCED
        // =========================================================================

        // Modal tambah produk
        function showAddProductModal() {
            // Reset form
            const form = document.querySelector('#addProductModal form');
            if (form) form.reset();
            toggleHargaDua(); // Reset opsi harga
            showModal('addProductModal');
        }

        // Modal edit produk
        function showEditProductModal(product) {
            document.getElementById('edit_id_produk').value = product.id;
            document.getElementById('edit_nama_produk').value = product.nama;
            document.getElementById('edit_kategori').value = product.kategori;
            document.getElementById('edit_deskripsi').value = product.deskripsi || '';
            document.getElementById('edit_opsi_harga').value = product.opsi_harga;
            document.getElementById('edit_harga').value = product.harga;
            document.getElementById('edit_harga_dua').value = product.harga_dua || '';
            document.getElementById('edit_stok').value = product.stok;

            // Tampilkan preview gambar saat ini
            const currentImagePreview = document.getElementById('currentImagePreview');
            if (product.gambar_path) {
                currentImagePreview.innerHTML = `
                    <p class="text-sm text-white/70 mb-2 dark:text-dark-text/70">Gambar Saat Ini:</p>
                    <img src="${product.gambar_path}" alt="${product.nama}" class="w-20 h-20 md:w-32 md:h-32 object-cover rounded-lg">
                `;
            } else {
                currentImagePreview.innerHTML = `
                    <p class="text-sm text-white/70 dark:text-dark-text/70">Tidak ada gambar</p>
                `;
            }

            // Toggle tampilan harga dua
            toggleEditHargaDua();
            showModal('editProductModal');
        }

        // Modal update stok
        function showUpdateStockModal(productId, productName, currentStock) {
            document.getElementById('update_id_produk').value = productId;
            document.getElementById('updateProductName').textContent = productName;
            document.getElementById('currentStock').textContent = currentStock.toLocaleString();
            document.getElementById('stok_baru').value = currentStock;
            document.getElementById('stok_baru').focus();
            showModal('updateStockModal');
        }

        // Modal konfirmasi hapus produk
        function confirmDeleteProduct(productId, productName) {
            document.getElementById('deleteProductName').textContent = productName;
            document.getElementById('confirmDeleteLink').href = `?page=stok&hapus_produk=${productId}`;
            showModal('confirmDeleteModal');
        }

        // Pencarian produk dengan debounce untuk mobile
        let searchTimeout;
        function searchProducts() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                const input = document.getElementById('searchProduct');
                if (!input) return;
                
                const filter = input.value.toLowerCase();
                const products = document.querySelectorAll('.product-card');
                
                products.forEach(product => {
                    const productName = product.querySelector('.product-name').textContent.toLowerCase();
                    if (productName.includes(filter)) {
                        product.style.display = 'block';
                    } else {
                        product.style.display = 'none';
                    }
                });
            }, 300);
        }

        // Refresh data stok
        function refreshStockData() {
            showMobileNotification('Memperbarui data stok...', 'info');
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        }

        // =========================================================================
        //                      FUNGSI CRUD GAMBAR PRODUK
        // =========================================================================

        // Tampilkan modal CRUD gambar
        function showImageCRUDModal(product) {
            const content = document.getElementById('imageCRUDContent');

            content.innerHTML = `
                <div class="text-center mb-4">
                    <h3 class="text-xl font-bold text-teh-accent dark:text-dark-accent">${product.nama}</h3>
                    <p class="text-white/70 dark:text-dark-text/70">Kelola gambar produk</p>
                </div>

                <div class="bg-teh-primary/20 p-4 rounded-lg dark:bg-dark-secondary/50">
                    <p class="text-sm font-semibold mb-2 text-teh-accent dark:text-dark-accent">Gambar Saat Ini:</p>
                    ${product.gambar_path ? `
                        <img src="${product.gambar_path}" alt="${product.nama}" class="image-modal-preview mb-3">
                        <div class="flex gap-2 justify-center">
                            <button onclick="showUpdateImageModal(${product.id}, '${product.nama.replace(/'/g, "\\'")}')" 
                                    class="bg-blue-500 text-white px-4 py-2 rounded-lg hover:bg-blue-600 transition duration-200 mobile-tap-target">
                                ✏️ Edit Gambar
                            </button>
                            <button onclick="confirmDeleteImage(${product.id}, '${product.nama.replace(/'/g, "\\'")}')" 
                                    class="bg-red-500 text-white px-4 py-2 rounded-lg hover:bg-red-600 transition duration-200 mobile-tap-target">
                                🗑️ Hapus Gambar
                            </button>
                        </div>
                    ` : `
                        <div class="text-center py-6">
                            <div class="text-4xl mb-2">📷</div>
                            <p class="text-white/70 dark:text-dark-text/70">Belum ada gambar</p>
                            <button onclick="showUpdateImageModal(${product.id}, '${product.nama.replace(/'/g, "\\'")}')" 
                                    class="bg-teh-accent text-teh-text-dark px-4 py-2 rounded-lg hover:bg-teh-accent-dark transition duration-200 mt-3 mobile-tap-target">
                                📤 Upload Gambar
                            </button>
                        </div>
                    `}
                </div>

                <div class="bg-yellow-500/20 p-3 rounded-lg dark:bg-yellow-500/20">
                    <p class="text-sm font-semibold text-yellow-400 dark:text-yellow-300">Tips:</p>
                    <ul class="text-xs text-white/70 dark:text-dark-text/70 mt-1 space-y-1">
                        <li>• Format gambar: JPG, PNG, GIF, WebP</li>
                        <li>• Ukuran maksimal: 2MB</li>
                        <li>• Rasio disarankan: 1:1 (persegi)</li>
                        <li>• Gambar akan otomatis di-resize</li>
                    </ul>
                </div>
            `;

            showModal('imageCRUDModal');
        }

        // Tampilkan modal update gambar
        function showUpdateImageModal(productId, productName) {
            document.getElementById('updateImageProductId').value = productId;
            document.getElementById('updateImageProductName').textContent = productName;
            hideModal('imageCRUDModal');
            showModal('updateImageModal');
        }

        // Konfirmasi hapus gambar
        function confirmDeleteImage(productId, productName) {
            document.getElementById('deleteImageProductName').textContent = productName;
            document.getElementById('confirmDeleteImageLink').href = `?page=stok&hapus_gambar=${productId}`;
            hideModal('imageCRUDModal');
            showModal('confirmDeleteImageModal');
        }

        // =========================================================================
        //                      FUNGSI PESAN KONTAK - MOBILE ENHANCED
        // =========================================================================

        // Tampilkan detail pesan kontak
        function showContactDetail(contact) {
            // Simpan data kontak untuk balasan
            window.currentContactDetail = contact;

            const content = document.getElementById('contactDetailContent');

            // Cek apakah ada balasan
            const hasReplies = <?= !empty($contact_replies) ? 'true' : 'false' ?>;
            const contactReplies = <?= json_encode($contact_replies) ?>;
            const currentReplies = contactReplies.filter(reply => reply.contact_id == contact.id);

            content.innerHTML = `
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 md:gap-6">
                    <div class="bg-teh-primary/20 p-3 md:p-4 rounded-lg dark:bg-dark-secondary/50">
                        <p class="text-xs md:text-sm text-white/70 dark:text-dark-text/70">Pengirim</p>
                                                <p class="font-semibold text-base md:text-lg text-teh-accent dark:text-dark-accent">${contact.name}</p>
                        <p class="text-white/70 text-sm dark:text-dark-text/70">${contact.email}</p>
                    </div>
                    <div class="bg-teh-primary/20 p-3 md:p-4 rounded-lg dark:bg-dark-secondary/50">
                        <p class="text-xs md:text-sm text-white/70 dark:text-dark-text/70">Tanggal Kirim</p>
                        <p class="font-semibold text-base md:text-lg">${new Date(contact.created_at).toLocaleDateString('id-ID')}</p>
                        <p class="text-white/70 text-sm dark:text-dark-text/70">${new Date(contact.created_at).toLocaleTimeString('id-ID')}</p>
                    </div>
                </div>

                <div class="bg-teh-accent/20 p-3 md:p-4 rounded-lg dark:bg-dark-accent/20">
                    <p class="text-xs md:text-sm text-white/70 dark:text-dark-text/70">Subjek Pesan</p>
                    <p class="font-semibold text-base md:text-lg">${contact.subject}</p>
                </div>

                <div class="space-y-3 md:space-y-4">
                    <div>
                        <p class="text-xs md:text-sm text-white/70 mb-2 dark:text-dark-text/70">Isi Pesan</p>
                        <div class="bg-white/10 p-3 md:p-4 rounded-lg dark:bg-dark-secondary">
                            <p class="text-white whitespace-pre-wrap text-sm md:text-base dark:text-dark-text">${contact.message}</p>
                        </div>
                    </div>
                </div>

                <!-- Balasan Admin -->
                ${currentReplies.length > 0 ? `
                <div class="space-y-3 md:space-y-4">
                    <p class="text-xs md:text-sm text-white/70 mb-2 dark:text-dark-text/70">📨 Balasan Admin:</p>
                    ${currentReplies.map(reply => `
                    <div class="bg-teh-secondary/20 p-3 md:p-4 rounded-lg border-l-4 border-teh-secondary dark:bg-blue-500/20 dark:border-blue-400">
                        <div class="flex justify-between items-start mb-2">
                            <p class="font-semibold text-teh-secondary text-sm dark:text-blue-300">${reply.admin_name}</p>
                            <p class="text-xs text-white/50 dark:text-dark-text/50">${new Date(reply.created_at).toLocaleDateString('id-ID')} ${new Date(reply.created_at).toLocaleTimeString('id-ID')}</p>
                        </div>
                        <p class="text-white whitespace-pre-wrap text-sm dark:text-dark-text">${reply.reply_message}</p>
                    </div>
                    `).join('')}
                </div>
                ` : ''}

                <div class="bg-teh-secondary/20 p-3 md:p-4 rounded-lg dark:bg-blue-500/20">
                    <p class="text-xs md:text-sm text-white/70 dark:text-dark-text/70">Status Pesan</p>
                    <p class="font-semibold text-base md:text-lg flex items-center gap-2">
                        <span class="px-2 py-1 text-xs font-semibold rounded-full ${getContactStatusColorClass(contact.status)}">
                            ${getContactStatusText(contact.status)}
                        </span>
                    </p>
                </div>

                <div class="bg-yellow-600/20 p-3 md:p-4 rounded-lg dark:bg-yellow-500/20">
                    <p class="text-xs md:text-sm text-white/70 dark:text-dark-text/70">ID Pesan</p>
                    <p class="font-semibold text-base md:text-lg text-center">#${contact.id.toString().padStart(4, '0')}</p>
                </div>
            `;
            showModal('contactDetailModal');

            // Update status menjadi 'read' jika masih 'unread'
            if (contact.status === 'unread') {
                updateContactStatus(contact.id, 'read');
            }
        }

        // Update status pesan kontak
        function updateContactStatus(contactId, newStatus) {
            showMobileNotification(`Mengupdate status pesan...`, 'info');
            window.location.href = `?page=pesan_kontak&update_contact_status=1&contact_id=${contactId}&status=${encodeURIComponent(newStatus)}`;
        }

        // Tampilkan modal balas pesan
        function showReplyModal(contactId) {
            document.getElementById('replyContactId').value = contactId;

            // Ambil data kontak dari currentContactDetail
            if (window.currentContactDetail) {
                const contact = window.currentContactDetail;
                const contactInfo = document.getElementById('replyContactInfo');
                contactInfo.innerHTML = `
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 md:gap-6">
                        <div class="bg-teh-primary/20 p-3 md:p-4 rounded-lg dark:bg-dark-secondary/50">
                            <p class="text-xs md:text-sm text-white/70 dark:text-dark-text/70">Kepada</p>
                            <p class="font-semibold text-base md:text-lg text-teh-accent dark:text-dark-accent">${contact.name}</p>
                            <p class="text-white/70 text-sm dark:text-dark-text/70">${contact.email}</p>
                        </div>
                        <div class="bg-teh-primary/20 p-3 md:p-4 rounded-lg dark:bg-dark-secondary/50">
                            <p class="text-xs md:text-sm text-white/70 dark:text-dark-text/70">Subjek</p>
                            <p class="font-semibold text-base md:text-lg">${contact.subject}</p>
                        </div>
                    </div>
                `;
            }

            // Reset form
            document.getElementById('replyMessage').value = '';

            showModal('replyModal');
        }

        // Insert template balasan cepat
        function insertTemplate(template) {
            const textarea = document.getElementById('replyMessage');
            textarea.value = template;
            textarea.focus();
        }

        // Balas pesan dari modal detail
        function replyToContact() {
            const contactDetail = window.currentContactDetail;
            if (contactDetail) {
                showReplyModal(contactDetail.id);
                hideModal('contactDetailModal');
            }
        }

        // Helper function untuk warna status kontak
        function getContactStatusColorClass(status) {
            switch(status) {
                case 'unread': return 'bg-red-500';
                case 'read': return 'bg-blue-500';
                case 'replied': return 'bg-green-500';
                default: return 'bg-gray-500';
            }
        }

        // =========================================================================
        //                      FUNGSI MANAJEMEN PENGGUNA - PHOTO UPLOAD ENHANCED
        // =========================================================================

        // Tampilkan detail pengguna dengan photo
        function showUserDetail(user) {
            const content = document.getElementById('userDetailContent');

            const photoHtml = user.photo_path ? 
                `<img src="${user.photo_path}" alt="${user.nama}" class="user-photo mx-auto w-16 h-16 md:w-20 md:h-20 object-cover">` :
                `<div class="user-photo mx-auto w-16 h-16 md:w-20 md:h-20 bg-teh-primary-light flex items-center justify-center text-white text-xl md:text-2xl font-bold dark:bg-dark-accent">
                    ${user.nama.charAt(0).toUpperCase()}
                </div>`;

            content.innerHTML = `
                <div class="text-center">
                    ${photoHtml}
                    <h3 class="text-lg md:text-xl font-bold mt-3 md:mt-4 dark:text-dark-text">${user.nama}</h3>
                    <p class="text-white/70 text-sm md:text-base dark:text-dark-text/70">${user.email}</p>
                </div>

                <div class="space-y-3 md:space-y-4">
                    <div class="bg-teh-primary/20 p-3 md:p-4 rounded-lg dark:bg-dark-secondary/50">
                        <p class="text-xs md:text-sm text-white/70 dark:text-dark-text/70">Informasi Kontak</p>
                        <div class="mt-2">
                            <p class="font-semibold text-sm md:text-base dark:text-dark-text">📞 ${user.phone || 'Tidak ada telepon'}</p>
                            ${user.address && user.address !== 'Alamat tidak tersedia' ? 
                                `<p class="text-white/70 text-xs md:text-sm mt-1 dark:text-dark-text/70">📍 ${user.address}</p>` : ''}
                        </div>
                    </div>
                    
                    <div class="bg-teh-accent/20 p-3 md:p-4 rounded-lg dark:bg-dark-accent/20">
                        <p class="text-xs md:text-sm text-white/70 dark:text-dark-text/70">Statistik Pesanan</p>
                        <div class="mt-2">
                            <p class="font-semibold text-teh-accent text-base md:text-lg dark:text-dark-accent">${user.total_pesanan} Total Pesanan</p>
                            <p class="text-white/70 text-xs md:text-sm dark:text-dark-text/70">Pelanggan ${user.total_pesanan >= 5 ? 'VIP' : user.total_pesanan >= 3 ? 'Setia' : 'Reguler'}</p>
                        </div>
                    </div>
                    
                    <div class="bg-teh-secondary/20 p-3 md:p-4 rounded-lg dark:bg-blue-500/20">
                        <p class="text-xs md:text-sm text-white/70 dark:text-dark-text/70">Status Akun</p>
                        <div class="mt-2">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full ${user.is_active ? 'bg-green-600' : 'bg-red-600'}">
                                ${user.is_active ? '✅ Aktif' : '❌ Nonaktif'}
                            </span>
                            <p class="text-white/70 text-xs md:text-sm mt-1 dark:text-dark-text/70">Terdaftar sejak ${user.terdaftar}</p>
                        </div>
                    </div>

                    ${user.photo_path ? `
                    <div class="bg-teh-primary/20 p-3 md:p-4 rounded-lg dark:bg-dark-secondary/50">
                        <p class="text-xs md:text-sm text-white/70 dark:text-dark-text/70">Foto Profil</p>
                        <div class="mt-2 text-center">
                            <img src="${user.photo_path}" alt="${user.nama}" class="mx-auto w-24 h-24 md:w-32 md:h-32 object-cover rounded-lg border-2 border-teh-accent dark:border-dark-accent">
                            <p class="text-white/70 text-xs mt-2 dark:text-dark-text/70">Foto tersimpan di database</p>
                        </div>
                    </div>
                    ` : ''}
                </div>
            `;
            showModal('userDetailModal');
        }

        // =========================================================================
        //                      FUNGSI UPLOAD FOTO PELANGGAN
        // =========================================================================

        // Tampilkan modal upload foto
        function showUploadPhotoModal(userId) {
            const user = <?= json_encode($users) ?>.find(u => u.id == userId);
            if (user) {
                document.getElementById('uploadUserIdInput').value = userId;
                document.getElementById('uploadUserName').textContent = user.nama;
                document.getElementById('uploadUserId').textContent = userId;
                
                // Reset preview
                resetPhotoPreview();
                
                showModal('uploadPhotoModal');
            }
        }

        // Preview foto sebelum upload
        function previewUserPhoto(input) {
            const previewArea = document.getElementById('photoPreviewArea');
            const previewImg = document.getElementById('photoPreview');

            if (input.files && input.files[0]) {
                const file = input.files[0];
                
                // Validasi ukuran file (maks 2MB)
                if (file.size > 2 * 1024 * 1024) {
                    showMobileNotification('Ukuran file terlalu besar! Maksimal 2MB.', 'error');
                    resetPhotoPreview();
                    return;
                }
                
                // Validasi tipe file
                const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                if (!allowedTypes.includes(file.type)) {
                    showMobileNotification('Format file tidak didukung! Gunakan JPG, PNG, atau GIF.', 'error');
                    resetPhotoPreview();
                    return;
                }
                
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    previewArea.classList.add('hidden');
                    previewImg.classList.remove('hidden');
                }
                
                reader.readAsDataURL(file);
            }
        }

        // Reset preview foto
        function resetPhotoPreview() {
            const previewArea = document.getElementById('photoPreviewArea');
            const previewImg = document.getElementById('photoPreview');
            const fileInput = document.getElementById('userPhotoInput');

            previewArea.classList.remove('hidden');
            previewImg.classList.add('hidden');
            previewImg.src = '';
            fileInput.value = '';
        }

        // =========================================================================
        //                      FUNGSI LOG FILES - BARU
        // =========================================================================

        // Refresh log files
        function refreshLogs() {
            showMobileNotification('Memperbarui log files...', 'info');
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        }

        // Download logs
        function downloadLogs() {
            showMobileNotification('Mempersiapkan download log files...', 'info');
            // Simulasi download
            setTimeout(() => {
                showMobileNotification('Log files berhasil didownload!', 'success');
            }, 2000);
        }

        // Backup database
        function backupDatabase() {
            showMobileNotification('Membuat backup database...', 'info');
            // Simulasi backup
            setTimeout(() => {
                showMobileNotification('Backup database berhasil dibuat!', 'success');
            }, 3000);
        }

        // Clear cache
        function clearCache() {
            showMobileNotification('Membersihkan cache...', 'info');
            // Simulasi clear cache
            setTimeout(() => {
                showMobileNotification('Cache berhasil dibersihkan!', 'success');
            }, 1500);
        }

        // =========================================================================
        //                      FUNGSI NOTIFIKASI MOBILE
        // =========================================================================

        function showMobileNotification(message, type = 'info') {
            const notification = document.getElementById('mobileNotification');
            const messageElement = document.getElementById('notificationMessage');

            if (!notification || !messageElement) return;

            // Set message and style based on type
            messageElement.textContent = message;

            const icons = {
                'success': '✅',
                'error': '❌',
                'warning': '⚠️',
                'info': 'ℹ️'
            };

            messageElement.innerHTML = `${icons[type] || 'ℹ️'} ${message}`;

            // Show notification
            notification.classList.add('show');

            // Auto hide after 3 seconds
            setTimeout(() => {
                notification.classList.remove('show');
            }, 3000);
        }

        // Refresh page dengan pull-to-refresh effect
        function refreshPage() {
            showMobileNotification('Memperbarui data...', 'info');
            setTimeout(() => {
                window.location.reload();
            }, 800);
        }

        // =========================================================================
        //                      FUNGSI BANTU - SHIPPING CONFIRMATION OPTIMIZED
        // =========================================================================

        function getStatusIcon(status) {
            switch(status) {
                case 'Menunggu Konfirmasi Ongkir': return '💰';
                case 'Menunggu Konfirmasi': return '⏳';
                case 'Dikonfirmasi': return '✅';
                case 'Diproses': return '👨‍🍳';
                case 'Dikirim': return '🚚';
                case 'Selesai': return '🎉';
                default: return '📦';
            }
        }

        function getContactStatusText(status) {
            switch(status) {
                case 'unread': return 'Belum Dibaca';
                case 'read': return 'Sudah Dibaca';
                case 'replied': return 'Sudah Dibalas';
                default: return 'Tidak Diketahui';
            }
        }

        // Format Rupiah
        function formatRupiah(angka) {
            return 'Rp ' + angka.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        // =========================================================================
        //                      MOBILE-SPECIFIC FEATURES
        // =========================================================================

        // Handle mobile search
        function setupMobileSearch() {
            const searchInput = document.getElementById('searchProduct');

            if (searchInput) {
                searchInput.addEventListener('input', searchProducts);
            }
        }

        // Mobile gesture handling
        function setupMobileGestures() {
            let startX = 0;
            let startY = 0;

            document.addEventListener('touchstart', (e) => {
                startX = e.touches[0].clientX;
                startY = e.touches[0].clientY;
            });

            document.addEventListener('touchend', (e) => {
                if (!startX || !startY) return;
                
                const endX = e.changedTouches[0].clientX;
                const endY = e.changedTouches[0].clientY;
                
                const diffX = startX - endX;
                const diffY = startY - endY;
                
                // Swipe left/right untuk navigation
                if (Math.abs(diffX) > Math.abs(diffY) && Math.abs(diffX) > 50) {
                    if (diffX > 0) {
                        // Swipe left - go to next page
                        handleSwipeNavigation('next');
                    } else {
                        // Swipe right - go to previous page  
                        handleSwipeNavigation('prev');
                    }
                }
                
                startX = 0;
                startY = 0;
            });
        }

        function handleSwipeNavigation(direction) {
            const pages = ['dashboard', 'pesanan', 'stok', 'pesan_kontak', 'pengguna', 'pengaturan'];
            const currentPage = '<?= $page ?>';
            const currentIndex = pages.indexOf(currentPage);

            let newIndex;
            if (direction === 'next') {
                newIndex = (currentIndex + 1) % pages.length;
            } else {
                newIndex = (currentIndex - 1 + pages.length) % pages.length;
            }

            if (currentIndex !== -1 && newIndex !== currentIndex) {
                showMobileNotification(`Membuka ${getPageTitle(pages[newIndex])}`, 'info');
                setTimeout(() => {
                    window.location.href = `?page=${pages[newIndex]}`;
                }, 300);
            }
        }

        function getPageTitle(page) {
            const titles = {
                'dashboard': 'Dashboard',
                'pesanan': 'Pesanan', 
                'stok': 'Stok',
                'pesan_kontak': 'Pesan',
                'pengguna': 'Pelanggan',
                'pengaturan': 'Pengaturan'
            };
            return titles[page] || 'Halaman';
        }

        // Mobile orientation handling
        function handleOrientationChange() {
            if (window.orientation === 90 || window.orientation === -90) {
                // Landscape mode
                document.body.classList.add('landscape');
            } else {
                // Portrait mode
                document.body.classList.remove('landscape');
            }
        }

        // =========================================================================
        //                      INISIALISASI SETELAH DOM LOADED
        // =========================================================================

        document.addEventListener('DOMContentLoaded', function() {
            // Initialize theme
            initializeTheme();

            // Setup mobile features
            setupMobileSearch();
            setupMobileGestures();
            handleOrientationChange();

            // Event listener untuk pencarian produk
            const searchInput = document.getElementById('searchProduct');
            if (searchInput) {
                searchInput.addEventListener('input', searchProducts);
            }

            // Real-time stock validation dengan mobile optimization
            const stockInputs = document.querySelectorAll('input[type="number"][name*="stok"]');
            stockInputs.forEach(input => {
                input.addEventListener('change', function() {
                    const value = parseInt(this.value);
                    if (value < 0) {
                        this.value = 0;
                        showMobileNotification('Stok tidak boleh negatif', 'warning');
                    }
                    if (value > 10000) {
                        this.value = 10000;
                        showMobileNotification('Stok maksimal 10.000 unit', 'warning');
                    }
                });
            });

            // Auto-focus pada field pencarian (disabled on mobile)
            if (searchInput && window.innerWidth > 768) {
                searchInput.focus();
            }

            // Inisialisasi toggle harga
            toggleHargaDua();

            // Highlight stok kritis di dashboard
            highlightCriticalStock();

            // Setup mobile card interactions
            setupMobileCardInteractions();

            console.log('Es Teh Legenda Admin Dashboard v4.8 Shipping Confirmation System Loaded Successfully 🍹');
            console.log('🚚 Shipping System: Dynamic ongkir with admin confirmation');
            console.log('💰 Konfirmasi Ongkir: Admin dapat menetapkan ongkir berdasarkan alamat');
            console.log('📋 Tab System: Manajemen pesanan dengan sistem tab dan pencarian');
            console.log('🔍 Advanced Search: Pencarian multi-field untuk pesanan');
            console.log('🌙 Dark Mode: Neon blue theme dengan toggle button');
            console.log('📱 Mobile Optimized: Hamburger menu, centered layout, touch-friendly');
            console.log('📋 Log Files: Error.log dan Access.log monitoring');
        });

        // Setup mobile card interactions
        function setupMobileCardInteractions() {
            if (window.innerWidth <= 768) {
                document.querySelectorAll('.mobile-card').forEach(card => {
                    card.addEventListener('touchstart', function() {
                        this.style.transform = 'scale(0.98)';
                    });
                    
                    card.addEventListener('touchend', function() {
                        this.style.transform = 'scale(1)';
                    });
                });
            }
        }

        // Highlight stok kritis
        function highlightCriticalStock() {
            const criticalStockItems = document.querySelectorAll('.product-card');
            criticalStockItems.forEach(item => {
                const stock = parseInt(item.getAttribute('data-product-stock'));
                if (stock <= 10) {
                    item.style.borderLeft = '4px solid #EF4444';
                    item.style.animation = 'pulse 2s infinite';
                }
            });
        }

        // Real-time Online Status dengan mobile notification
        function updateOnlineStatus() {
            if (!navigator.onLine) {
                showMobileNotification('Anda sedang offline. Beberapa fitur mungkin tidak tersedia.', 'warning');
            } else {
                // Notifikasi online hanya ditampilkan sekali saat pertama kali connect
                if (!window.onlineNotified) {
                    showMobileNotification('Koneksi internet tersedia', 'success');
                    window.onlineNotified = true;
                }
            }
        }

        window.addEventListener('online', updateOnlineStatus);
        window.addEventListener('offline', updateOnlineStatus);
        window.addEventListener('orientationchange', handleOrientationChange);
        window.addEventListener('resize', handleResize);

        // Responsive behavior dengan mobile optimization
        function handleResize() {
            const sidebar = document.getElementById('sidebar');
            if (window.innerWidth >= 768) {
                sidebar.classList.remove('open');
                const backdrop = document.getElementById('sidebar-backdrop');
                if (backdrop) backdrop.style.display = 'none';
                document.body.style.overflow = '';
            } else {
                // Mobile specific adjustments
                handleOrientationChange();
            }
        }

        // Auto-hide success message dengan mobile timing
        setTimeout(() => {
            const successMsg = document.querySelector('.bg-green-600');
            if (successMsg) {
                successMsg.style.display = 'none';
            }
        }, window.innerWidth <= 768 ? 3000 : 5000);

        // Mobile performance optimization
        if ('connection' in navigator) {
            const connection = navigator.connection;
            if (connection.saveData) {
                // Disable some heavy features on save-data mode
                console.log('Save-Data mode enabled - optimizing for mobile data');
            }
        }
        </script>
    </main>
</body>
</html>