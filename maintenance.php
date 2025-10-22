<?php
// File: maintenance.php
// Digunakan saat website sedang dalam perbaikan

// Set header status maintenance
header('HTTP/1.1 503 Service Temporarily Unavailable');
header('Retry-After: 7200'); // 2 jam

// Simulasi waktu maintenance (bisa disesuaikan)
$maintenanceStart = "2024-01-15 10:00:00";
$maintenanceEnd = "2024-01-15 14:00:00";
$currentTime = date('Y-m-d H:i:s');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Website Sedang Dalam Perbaikan - EsTehLegenda Djasmin</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #2E8B57;
            --primary-dark: #1A5D1A;
            --accent-color: #FF9F1C;
            --accent-dark: #E67E00;
            --secondary-color: #6A5ACD;
            --white: #FFFFFF;
            --text-color: #2C3E50;
            --background-gradient: linear-gradient(135deg, #2E8B57 0%, #6A5ACD 100%);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--background-gradient);
            color: var(--white);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            line-height: 1.6;
            padding: 20px;
        }

        .maintenance-container {
            max-width: 600px;
            width: 100%;
            text-align: center;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(15px);
            padding: 50px 40px;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.2);
            animation: fadeInUp 1s ease-out;
        }

        .logo {
            margin-bottom: 30px;
        }

        .logo-icon {
            width: 80px;
            height: 80px;
            background: var(--accent-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            color: var(--white);
            font-size: 36px;
            box-shadow: 0 8px 20px rgba(255, 159, 28, 0.4);
        }

        .logo-text {
            font-family: 'Playfair Display', serif;
            font-size: 2.2rem;
            font-weight: 700;
            display: flex;
            justify-content: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .logo-text .es, .logo-text .teh, .logo-text .legenda {
            color: #FF9F1C;
        }

        .logo-text .djasmin {
            color: #90EE90;
            animation: blinkEffect 2s ease-in-out infinite;
        }

        @keyframes blinkEffect {
            0% { 
                color: #90EE90; 
                text-shadow: 0 0 5px #90EE90;
            }
            50% { 
                color: #32CD32; 
                text-shadow: 0 0 10px #32CD32, 0 0 20px #32CD32;
            }
            100% { 
                color: #90EE90; 
                text-shadow: 0 0 5px #90EE90;
            }
        }

        .maintenance-icon {
            font-size: 4rem;
            color: var(--accent-color);
            margin-bottom: 25px;
            animation: bounce 2s infinite;
        }

        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% {
                transform: translateY(0);
            }
            40% {
                transform: translateY(-10px);
            }
            60% {
                transform: translateY(-5px);
            }
        }

        h1 {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            margin-bottom: 20px;
            color: var(--white);
            text-shadow: 1px 1px 3px rgba(0,0,0,0.3);
        }

        .subtitle {
            font-size: 1.2rem;
            margin-bottom: 30px;
            opacity: 0.95;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.2);
        }

        .info-box {
            background: rgba(255, 255, 255, 0.15);
            border-radius: 15px;
            padding: 25px;
            margin: 30px 0;
            border-left: 4px solid var(--accent-color);
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .info-item:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }

        .info-label {
            font-weight: 500;
            opacity: 0.9;
        }

        .info-value {
            font-weight: 600;
            color: var(--accent-color);
        }

        .progress-container {
            margin: 30px 0;
        }

        .progress-text {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 0.9rem;
        }

        .progress-bar {
            width: 100%;
            height: 8px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--accent-color), var(--secondary-color));
            border-radius: 10px;
            width: 65%;
            animation: progressAnimation 3s ease-in-out infinite;
        }

        @keyframes progressAnimation {
            0% { width: 60%; }
            50% { width: 70%; }
            100% { width: 60%; }
        }

        .contact-info {
            margin-top: 30px;
            padding-top: 25px;
            border-top: 1px solid rgba(255, 255, 255, 0.2);
        }

        .contact-title {
            font-size: 1.1rem;
            margin-bottom: 15px;
            color: var(--accent-color);
            font-weight: 600;
        }

        .contact-links {
            display: flex;
            justify-content: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .contact-link {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--white);
            text-decoration: none;
            padding: 10px 20px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 25px;
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .contact-link:hover {
            background: var(--accent-color);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 159, 28, 0.4);
        }

        .countdown {
            margin: 25px 0;
            font-size: 1.1rem;
            font-weight: 600;
        }

        .countdown-number {
            color: var(--accent-color);
            font-size: 1.3rem;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .maintenance-container {
                padding: 40px 25px;
                margin: 20px;
            }

            h1 {
                font-size: 2rem;
            }

            .logo-text {
                font-size: 1.8rem;
            }

            .logo-icon {
                width: 70px;
                height: 70px;
                font-size: 30px;
            }

            .contact-links {
                flex-direction: column;
                align-items: center;
            }

            .contact-link {
                width: 100%;
                max-width: 250px;
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            .maintenance-container {
                padding: 30px 20px;
            }

            h1 {
                font-size: 1.7rem;
            }

            .logo-text {
                font-size: 1.5rem;
                gap: 4px;
            }

            .subtitle {
                font-size: 1rem;
            }

            .info-box {
                padding: 20px;
            }

            .maintenance-icon {
                font-size: 3rem;
            }
        }
    </style>
</head>
<body>
    <div class="maintenance-container">
        <div class="logo">
            <div class="logo-icon">
                <i class="fas fa-mug-hot"></i>
            </div>
            <div class="logo-text">
                <span class="es">Es</span>
                <span class="teh">Teh</span>
                <span class="legenda">Legenda</span>
                <span class="djasmin">Djasmin</span>
            </div>
        </div>

        <div class="maintenance-icon">
            <i class="fas fa-tools"></i>
        </div>

        <h1>Website Sedang Dalam Perbaikan</h1>
        
        <p class="subtitle">
            Kami sedang melakukan peningkatan untuk memberikan pengalaman yang lebih baik bagi Anda.
            Terima kasih atas pengertiannya.
        </p>

        <div class="info-box">
            <div class="info-item">
                <span class="info-label">Mulai Maintenance:</span>
                <span class="info-value"><?= date('d M Y H:i', strtotime($maintenanceStart)) ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Perkiraan Selesai:</span>
                <span class="info-value"><?= date('d M Y H:i', strtotime($maintenanceEnd)) ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Status:</span>
                <span class="info-value" style="color: #FF9F1C;">Dalam Proses</span>
            </div>
        </div>

        <div class="progress-container">
            <div class="progress-text">
                <span>Progress Perbaikan</span>
                <span>65%</span>
            </div>
            <div class="progress-bar">
                <div class="progress-fill"></div>
            </div>
        </div>

        <div class="countdown">
            <span>Perkiraan waktu tersisa: </span>
            <span class="countdown-number" id="countdown-timer">--:--:--</span>
        </div>

        <div class="contact-info">
            <div class="contact-title">Butuh Bantuan Darurat?</div>
            <div class="contact-links">
                <a href="https://wa.me/628123456789" class="contact-link" target="_blank">
                    <i class="fab fa-whatsapp"></i>
                    <span>WhatsApp</span>
                </a>
                <a href="mailto:info@estehlegenda.com" class="contact-link">
                    <i class="fas fa-envelope"></i>
                    <span>Email</span>
                </a>
                <a href="tel:+628123456789" class="contact-link">
                    <i class="fas fa-phone"></i>
                    <span>Telepon</span>
                </a>
            </div>
        </div>
    </div>

    <script>
        // Countdown timer
        function updateCountdown() {
            const maintenanceEnd = new Date('<?= $maintenanceEnd ?>').getTime();
            const now = new Date().getTime();
            const distance = maintenanceEnd - now;

            if (distance < 0) {
                document.getElementById('countdown-timer').textContent = 'Selesai';
                document.getElementById('countdown-timer').style.color = '#90EE90';
                return;
            }

            const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((distance % (1000 * 60)) / 1000);

            document.getElementById('countdown-timer').textContent = 
                `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
        }

        // Update countdown every second
        setInterval(updateCountdown, 1000);
        updateCountdown(); // Initial call

        // Auto-refresh page when maintenance is over (optional)
        function checkMaintenanceStatus() {
            const maintenanceEnd = new Date('<?= $maintenanceEnd ?>').getTime();
            const now = new Date().getTime();
            
            if (now > maintenanceEnd) {
                // Uncomment the line below to enable auto-refresh when maintenance ends
                // window.location.reload();
            }
        }

        setInterval(checkMaintenanceStatus, 30000); // Check every 30 seconds
    </script>
</body>
</html>