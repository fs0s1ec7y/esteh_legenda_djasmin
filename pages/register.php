<?php
session_start();
include('../config/config.php');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $phone = $_POST['phone'];
    $address = $_POST['address'];

    // Handle file upload
    $target_dir = "../uploads/";
    
    // Generate unique filename to prevent overwriting
    $file_extension = pathinfo($_FILES["photo"]["name"], PATHINFO_EXTENSION);
    $unique_filename = uniqid() . '.' . $file_extension;
    $target_file = $target_dir . $unique_filename;
    
    $uploadOk = 1;
    $imageFileType = strtolower($file_extension);

    // Check if image file is an actual image
    $check = getimagesize($_FILES["photo"]["tmp_name"]);
    if($check === false) {
        $_SESSION['error'] = "File yang diupload bukan gambar.";
        $uploadOk = 0;
    }

    // Check file size (max 2MB)
    if ($_FILES["photo"]["size"] > 2097152) {
        $_SESSION['error'] = "Maaf, ukuran file terlalu besar (maksimal 2MB).";
        $uploadOk = 0;
    }

    // Allow certain file formats
    $allowed_extensions = array("jpg", "jpeg", "png", "gif");
    if(!in_array($imageFileType, $allowed_extensions)) {
        $_SESSION['error'] = "Maaf, hanya file JPG, JPEG, PNG & GIF yang diperbolehkan.";
        $uploadOk = 0;
    }

    if ($uploadOk == 0) {
        header('Location: register.php');
        exit();
    } else {
        if (move_uploaded_file($_FILES["photo"]["tmp_name"], $target_file)) {
            $query = "INSERT INTO users (name, email, password, phone, address, photo) VALUES ('$name', '$email', '$password', '$phone', '$address', '$unique_filename')";
            if (mysqli_query($conn, $query)) {
                $_SESSION['success'] = "Registrasi berhasil! Silakan login.";
                header('Location: login.php');
                exit();
            } else {
                $_SESSION['error'] = "Error: " . mysqli_error($conn);
                header('Location: register.php');
                exit();
            }
        } else {
            $_SESSION['error'] = "Maaf, terjadi error saat mengupload file.";
            header('Location: register.php');
            exit();
        }
    }
}

$error_msg = isset($_SESSION['error']) ? $_SESSION['error'] : '';
$success_msg = isset($_SESSION['success']) ? $_SESSION['success'] : '';
unset($_SESSION['error']);
unset($_SESSION['success']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Register - TehSegar</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <style>
        :root {
            --primary-color: #2E8B57;
            --primary-dark: #1A5D1A;
            --accent-color: #FF9F1C;
            --accent-dark: #E67E00;
            --text-color: #2C3E50;
            --background-gradient: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            --white: #FFFFFF;
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            --transition: all 0.3s ease;
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Poppins', sans-serif;
            background: var(--background-gradient);
            color: var(--text-color);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .form-container {
            background: var(--white);
            padding: 40px 30px;
            border-radius: 15px;
            box-shadow: var(--shadow);
            width: 100%;
            max-width: 400px;
            position: relative;
            z-index: 1;
        }
        h1 {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            font-size: 2.5rem;
            color: var(--primary-color);
            margin-bottom: 20px;
            text-align: center;
        }
        p.subtitle {
            text-align: center;
            color: #555;
            margin-bottom: 30px;
            font-size: 1rem;
        }
        form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        label {
            font-weight: 600;
            margin-bottom: 6px;
            display: block;
        }
        input[type="text"],
        input[type="email"],
        input[type="password"],
        textarea,
        input[type="file"] {
            padding: 12px 15px;
            border: 1px solid #ccc;
            border-radius: 50px;
            font-size: 1rem;
            font-family: 'Poppins', sans-serif;
            transition: border-color 0.3s ease;
            width: 100%;
            resize: vertical;
        }
        input[type="text"]:focus,
        input[type="email"]:focus,
        input[type="password"]:focus,
        textarea:focus,
        input[type="file"]:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 8px var(--accent-color);
        }
        textarea {
            min-height: 80px;
        }
        .btn-register {
            background: var(--primary-color);
            color: var(--white);
            padding: 14px 0;
            border: none;
            border-radius: 50px;
            font-weight: 700;
            font-size: 1.1rem;
            cursor: pointer;
            transition: var(--transition);
            box-shadow: 0 4px 15px rgba(46, 139, 87, 0.4);
        }
        .btn-register:hover {
            background: var(--primary-dark);
            box-shadow: 0 8px 20px rgba(46, 139, 87, 0.5);
            transform: translateY(-3px);
        }
        .error-message {
            background: #f8d7da;
            color: #842029;
            border: 1px solid #f5c2c7;
            padding: 12px 15px;
            border-radius: 10px;
            margin-bottom: 15px;
            text-align: center;
            font-weight: 600;
        }
        .success-message {
            background: #d1e7dd;
            color: #0f5132;
            border: 1px solid #badbcc;
            padding: 12px 15px;
            border-radius: 10px;
            margin-bottom: 15px;
            text-align: center;
            font-weight: 600;
        }
        .register-link {
            text-align: center;
            margin-top: 15px;
            font-size: 0.9rem;
        }
        .register-link a {
            color: var(--accent-color);
            font-weight: 600;
            text-decoration: none;
            transition: color 0.3s ease;
        }
        .register-link a:hover {
            color: var(--accent-dark);
            text-decoration: underline;
        }
        .preview-image {
            max-width: 150px;
            max-height: 150px;
            margin-top: 10px;
            display: none;
            border-radius: 15px;
            object-fit: cover;
        }
        /* Responsive */
        @media (max-width: 480px) {
            .form-container {
                padding: 30px 20px;
            }
            h1 {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <div class="form-container" role="main" aria-labelledby="register-title">
        <?php if ($error_msg): ?>
            <div class="error-message" role="alert" aria-live="assertive">
                <?= htmlspecialchars($error_msg) ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success_msg): ?>
            <div class="success-message" role="alert" aria-live="polite">
                <?= htmlspecialchars($success_msg) ?>
            </div>
        <?php endif; ?>

        <h1 id="register-title">Daftar Akun</h1>
        <p class="subtitle">Bergabunglah dengan kami dan nikmati kesegaran teh alami</p>

        <form method="POST" enctype="multipart/form-data" onsubmit="return validateForm()">
            <label for="name">Nama Lengkap</label>
            <input type="text" name="name" id="name" required placeholder="Nama Lengkap" />

            <label for="email">Alamat Email</label>
            <input type="email" name="email" id="email" required placeholder="you@example.com" />

            <label for="phone">Nomor Telepon</label>
            <input type="text" name="phone" id="phone" required placeholder="Nomor Telepon" />

            <label for="address">Alamat Lengkap</label>
            <textarea name="address" id="address" required placeholder="Alamat Lengkap"></textarea>

            <label for="photo">Foto Profil (Maksimal 2MB)</label>
            <input type="file" name="photo" id="photo" accept="image/*" required onchange="previewImage(this)" />
            <img id="imagePreview" class="preview-image" alt="Preview Gambar" />

            <label for="password">Password</label>
            <input type="password" name="password" id="password" required placeholder="••••••••" />

            <button type="submit" class="btn-register" aria-label="Daftar akun baru">Daftar</button>
        </form>

        <p class="register-link">
            Sudah punya akun? 
            <a href="login.php" aria-label="Login ke akun">Login sekarang</a>
        </p>
    </div>

    <script>
        function previewImage(input) {
            const preview = document.getElementById('imagePreview');
            const file = input.files[0];
            
            if (file) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                }
                
                reader.readAsDataURL(file);
            } else {
                preview.style.display = 'none';
                preview.src = '';
            }
        }

        function validateForm() {
            const photo = document.getElementById('photo');
            const maxSize = 2 * 1024 * 1024; // 2MB
            
            if (photo.files[0] && photo.files[0].size > maxSize) {
                alert('Ukuran file terlalu besar (maksimal 2MB)');
                return false;
            }
            
            return true;
        }
    </script>
</body>
</html>