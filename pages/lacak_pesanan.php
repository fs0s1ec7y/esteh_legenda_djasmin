<?php
session_start();
include('../config/config.php');

$pageTitle = "Lacak Pesanan - EsTehLegenda Djasmin";
$cartCount = isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'qty')) : 0;
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $_SESSION['user_name'] ?? '';

// Handle form submission
$orderData = null;
$errorMessage = '';
$orderId = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'])) {
    $orderId = trim($_POST['order_id']);
    
    if (!empty($orderId)) {
        // Cari pesanan berdasarkan ID
        $query = $conn->prepare("SELECT * FROM pemesanan WHERE id = ?");
        $query->bind_param('i', $orderId);
        $query->execute();
        $result = $query->get_result();
        
        if ($result->num_rows > 0) {
            $orderData = $result->fetch_assoc();
        } else {
            $errorMessage = "Pesanan dengan ID #" . htmlspecialchars($orderId) . " tidak ditemukan.";
        }
        $query->close();
    } else {
        $errorMessage = "Silakan masukkan ID pesanan Anda.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #2E8B57;
            --primary-dark: #1A5D1A;
            --primary-light: #7FB685;
            --accent-color: #FF9F1C;
            --accent-dark: #E67E00;
            --secondary-color: #6A5ACD;
            --secondary-light: #9370DB;
            --success-color: #27ae60;
            --warning-color: #f39c12;
            --info-color: #3498db;
            --danger-color: #e74c3c;
            --text-color: #2C3E50;
            --text-light: #7F8C8D;
            --background-light: #F8F9FA;
            --white: #FFFFFF;
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            --shadow-lg: 0 20px 40px rgba(0, 0, 0, 0.2);
            --transition: all 0.3s ease;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, rgba(46, 139, 87, 0.1) 0%, rgba(106, 90, 205, 0.1) 100%);
            color: var(--text-color);
            line-height: 1.6;
            min-height: 100vh;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Header & Navigation Styles */
        header {
            background: rgba(46, 139, 87, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: var(--shadow);
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            z-index: 1000;
            transition: var(--transition);
        }
        
        header.scrolled {
            padding: 10px 0;
            background: rgba(46, 139, 87, 0.98);
        }
        
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 0;
            transition: var(--transition);
            position: relative;
        }
        
        .logo {
            display: flex;
            align-items: center;
            text-decoration: none;
            margin-right: 20px;
            cursor: default !important;
            pointer-events: none;
        }
        
        .logo-img {
            width: 50px;
            height: 50px;
            background: var(--accent-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 10px;
            color: var(--white);
            font-size: 24px;
            box-shadow: 0 4px 10px rgba(255, 159, 28, 0.4);
        }
        
        .logo-text {
            font-size: 24px;
            font-weight: 700;
            color: var(--white);
            display: flex;
            gap: 6px;
            user-select: none;
            cursor: default !important;
        }
        
        .logo-text span {
            display: inline-block;
            animation-duration: 3s;
            animation-iteration-count: infinite;
            animation-direction: alternate;
            transition: color 0.3s ease;
            cursor: default !important;
        }
        
        .logo-text .es {
            color: #FF9F1C;
            animation: none;
        }
        
        .logo-text .teh {
            color: #FF9F1C;
            animation: none;
        }
        
        .logo-text .legenda {
            color: #FF9F1C;
            animation: none;
        }
        
        .logo-text .djasmin {
            color: #90EE90;
            animation-name: blinkEffect;
            animation-duration: 2s;
            animation-iteration-count: infinite;
            animation-timing-function: ease-in-out;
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
        
        .nav-links {
            display: flex;
            list-style: none;
        }
        
        .nav-links li {
            margin-left: 30px;
        }
        
        .nav-links a {
            text-decoration: none;
            color: var(--white);
            font-weight: 500;
            transition: var(--transition);
            position: relative;
        }
        
        .nav-links a:after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 0;
            height: 2px;
            background-color: var(--accent-color);
            transition: var(--transition);
        }
        
        .nav-links a:hover,
        .nav-links a.active {
            color: var(--accent-color);
        }
        
        .nav-links a:hover:after,
        .nav-links a.active:after {
            width: 100%;
        }
        
        .header-actions {
            display: flex;
            align-items: center;
        }
        
        .cart-icon {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: var(--accent-color);
            color: var(--white);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-left: 20px;
            cursor: pointer;
            transition: var(--transition);
            position: relative;
            box-shadow: 0 4px 10px rgba(255, 159, 28, 0.4);
        }
        
        .cart-icon:hover {
            background: var(--accent-dark);
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(255, 159, 28, 0.5);
        }
        
        .cart-count {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--secondary-color);
            color: var(--white);
            font-size: 12px;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }
        
        .btn-login-header,
        .btn-profile-header {
            margin-left: 20px;
            padding: 8px 18px;
            background: var(--primary-color);
            color: var(--white);
            border-radius: 50px;
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
            cursor: pointer;
            border: none;
            transition: var(--transition);
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .btn-login-header:hover,
        .btn-profile-header:hover {
            background: var(--primary-dark);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(46, 139, 87, 0.5);
        }
        
        /* Hamburger Menu */
        .hamburger {
            display: none;
            flex-direction: column;
            justify-content: space-around;
            width: 28px;
            height: 22px;
            background: transparent;
            border: none;
            cursor: pointer;
            padding: 0;
            z-index: 1100;
        }
        
        .hamburger:focus {
            outline: none;
        }
        
        .hamburger div {
            width: 28px;
            height: 3px;
            background: var(--white);
            border-radius: 2px;
            transition: all 0.3s linear;
            position: relative;
            transform-origin: 1px;
        }
        
        .hamburger.open div:nth-child(1) {
            transform: rotate(45deg);
        }
        
        .hamburger.open div:nth-child(2) {
            opacity: 0;
        }
        
        .hamburger.open div:nth-child(3) {
            transform: rotate(-45deg);
        }
        
        /* Tracking Header */
        .tracking-header {
            background: linear-gradient(135deg, rgba(46, 139, 87, 0.95) 0%, rgba(26, 93, 26, 0.95) 100%);
            color: white;
            padding: 180px 0 80px;
            text-align: center;
            margin-bottom: 40px;
            position: relative;
            overflow: hidden;
        }
        
        .tracking-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23ffffff" fill-opacity="0.1" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,112C672,96,768,96,864,112C960,128,1056,160,1152,160C1248,160,1344,128,1392,112L1440,96L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>') bottom/cover no-repeat;
            z-index: 1;
        }
        
        .tracking-header .container {
            position: relative;
            z-index: 2;
        }
        
        .tracking-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 3.5rem;
            margin-bottom: 20px;
            text-shadow: 2px 2px 8px rgba(0,0,0,0.3);
        }
        
        .tracking-header p {
            font-size: 1.3rem;
            opacity: 0.95;
            max-width: 600px;
            margin: 0 auto;
            text-shadow: 1px 1px 4px rgba(0,0,0,0.3);
        }
        
        /* Animated Background Elements */
        .floating-elements {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: 1;
        }
        
        .floating-element {
            position: absolute;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: float 6s ease-in-out infinite;
        }
        
        .floating-element:nth-child(1) {
            width: 80px;
            height: 80px;
            top: 20%;
            left: 10%;
            animation-delay: 0s;
        }
        
        .floating-element:nth-child(2) {
            width: 60px;
            height: 60px;
            top: 60%;
            right: 15%;
            animation-delay: 2s;
        }
        
        .floating-element:nth-child(3) {
            width: 100px;
            height: 100px;
            bottom: 20%;
            left: 20%;
            animation-delay: 4s;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }
        
        /* Tracking Form */
        .tracking-form {
            background: var(--white);
            border-radius: 20px;
            padding: 50px;
            box-shadow: var(--shadow);
            margin-bottom: 50px;
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
            border: 1px solid rgba(46, 139, 87, 0.1);
        }
        
        .tracking-form::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--primary-light));
            border-radius: 20px 20px 0 0;
        }
        
        .form-group {
            margin-bottom: 30px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 15px;
            font-weight: 600;
            color: var(--text-color);
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-input {
            width: 100%;
            padding: 18px 25px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            font-size: 1.1rem;
            transition: var(--transition);
            background: var(--white);
        }
        
        .form-input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(46, 139, 87, 0.1);
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 18px 35px;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1.1rem;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            gap: 10px;
        }
        
        .btn-primary {
            background: var(--primary-color);
            color: white;
            box-shadow: 0 4px 15px rgba(46, 139, 87, 0.3);
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(46, 139, 87, 0.4);
        }
        
        .btn-block {
            width: 100%;
        }
        
        /* Tracking Result */
        .tracking-result {
            background: var(--white);
            border-radius: 20px;
            padding: 50px;
            box-shadow: var(--shadow);
            margin-bottom: 50px;
            border: 1px solid rgba(46, 139, 87, 0.1);
            display: <?= $orderData ? 'block' : 'none' ?>;
            position: relative;
        }
        
        .tracking-result::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--primary-light));
            border-radius: 20px 20px 0 0;
        }
        
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            padding-bottom: 25px;
            border-bottom: 2px solid rgba(46, 139, 87, 0.1);
        }
        
        .order-id {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary-color);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .order-date {
            color: var(--text-light);
            font-size: 1.1rem;
            margin-top: 5px;
        }
        
        .status-timeline {
            position: relative;
            padding: 40px 0;
        }
        
        .timeline-line {
            position: absolute;
            left: 35px;
            top: 0;
            bottom: 0;
            width: 4px;
            background: linear-gradient(to bottom, var(--primary-light), var(--primary-color), var(--primary-dark));
            z-index: 1;
            border-radius: 2px;
        }
        
        .timeline-step {
            position: relative;
            margin-bottom: 50px;
            padding-left: 100px;
            z-index: 2;
        }
        
        .timeline-icon {
            position: absolute;
            left: 0;
            top: 0;
            width: 70px;
            height: 70px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            color: white;
            z-index: 3;
            box-shadow: 0 4px 15px rgba(46, 139, 87, 0.3);
            transition: var(--transition);
            background: var(--primary-color);
        }
        
        .timeline-content {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 15px;
            border-left: 4px solid var(--primary-color);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            transition: var(--transition);
        }
        
        .timeline-title {
            font-weight: 700;
            margin-bottom: 8px;
            color: var(--text-color);
            font-size: 1.2rem;
        }
        
        .timeline-desc {
            color: var(--text-light);
            font-size: 1rem;
            line-height: 1.5;
        }
        
        /* Status Colors */
        .step-active .timeline-icon {
            background: var(--accent-color);
            transform: scale(1.1);
            box-shadow: 0 8px 25px rgba(255, 159, 28, 0.4);
        }
        
        .step-active .timeline-content {
            border-left-color: var(--accent-color);
            transform: translateX(10px);
            background: linear-gradient(135deg, #fff8f0 0%, #fff 100%);
        }
        
        .step-completed .timeline-icon {
            background: var(--primary-color);
            box-shadow: 0 4px 15px rgba(46, 139, 87, 0.4);
        }
        
        .step-completed .timeline-content {
            border-left-color: var(--primary-color);
            background: linear-gradient(135deg, #f0f9f0 0%, #fff 100%);
        }
        
        .step-pending .timeline-icon {
            background: #bdc3c7;
        }
        
        .step-pending .timeline-content {
            border-left-color: #bdc3c7;
            opacity: 0.7;
        }
        
        .order-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-top: 40px;
        }
        
        .detail-card {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 15px;
            border-left: 4px solid var(--primary-color);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            transition: var(--transition);
        }
        
        .detail-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            background: linear-gradient(135deg, #f0f9f0 0%, #fff 100%);
        }
        
        .detail-label {
            font-weight: 600;
            color: var(--text-light);
            font-size: 0.95rem;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .detail-value {
            font-weight: 600;
            color: var(--text-color);
            font-size: 1.2rem;
        }
        
        /* Error Message */
        .error-message {
            background: linear-gradient(135deg, rgba(231, 76, 60, 0.1) 0%, rgba(192, 57, 43, 0.1) 100%);
            border: 2px solid rgba(231, 76, 60, 0.3);
            color: #c0392b;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            text-align: center;
            font-weight: 600;
        }
        
        /* Success Message */
        .success-message {
            background: linear-gradient(135deg, rgba(46, 139, 87, 0.1) 0%, rgba(39, 174, 96, 0.1) 100%);
            border: 2px solid rgba(46, 139, 87, 0.3);
            color: var(--primary-color);
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            text-align: center;
            font-weight: 600;
        }
        
        /* Back to Home */
        .back-home {
            text-align: center;
            margin-top: 50px;
        }
        
        .back-home a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 12px;
            padding: 15px 30px;
            background: var(--white);
            border: 2px solid var(--primary-color);
            border-radius: 12px;
            transition: var(--transition);
            box-shadow: 0 4px 15px rgba(46, 139, 87, 0.2);
        }
        
        .back-home a:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(46, 139, 87, 0.3);
        }
        
        /* Loading Animation */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: var(--white);
            animation: spin 1s ease-in-out infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Floating Action Button */
        .fab {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 60px;
            height: 60px;
            background: var(--primary-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            box-shadow: 0 4px 15px rgba(46, 139, 87, 0.4);
            cursor: pointer;
            transition: var(--transition);
            z-index: 1000;
            text-decoration: none;
        }
        
        .fab:hover {
            background: var(--primary-dark);
            transform: scale(1.1);
            box-shadow: 0 8px 25px rgba(46, 139, 87, 0.6);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .nav-links {
                position: fixed;
                top: 70px;
                right: 0;
                background: rgba(46, 139, 87, 0.98);
                backdrop-filter: blur(20px);
                height: calc(100vh - 70px);
                width: 280px;
                flex-direction: column;
                align-items: flex-start;
                padding: 30px 25px;
                gap: 0;
                transform: translateX(100%);
                transition: transform 0.3s ease-in-out;
                box-shadow: -5px 0 25px rgba(0,0,0,0.3);
                border-radius: 20px 0 0 20px;
                z-index: 1050;
                border-left: 3px solid var(--accent-color);
            }
            
            .nav-links.open {
                transform: translateX(0);
                animation: slideInFromRight 0.3s ease-out;
            }
            
            @keyframes slideInFromRight {
                from {
                    transform: translateX(100%);
                    opacity: 0;
                }
                to {
                    transform: translateX(0);
                    opacity: 1;
                }
            }
            
            .nav-links li {
                margin: 0;
                width: 100%;
                border-bottom: 1px solid rgba(255,255,255,0.1);
            }
            
            .nav-links li:last-child {
                border-bottom: none;
                margin-top: 20px;
                padding-top: 20px;
                border-top: 1px solid rgba(255,255,255,0.1);
            }
            
            .nav-links a {
                width: 100%;
                padding: 16px 20px;
                font-size: 1.1rem;
                display: block;
                border-radius: 10px;
                transition: all 0.3s ease;
                position: relative;
                overflow: hidden;
            }
            
            .nav-links a:before {
                content: '';
                position: absolute;
                left: 0;
                top: 0;
                height: 100%;
                width: 0;
                background: var(--accent-color);
                transition: width 0.3s ease;
                z-index: -1;
            }
            
            .nav-links a:hover,
            .nav-links a.active {
                color: var(--white);
                transform: translateX(10px);
            }
            
            .nav-links a:hover:before,
            .nav-links a.active:before {
                width: 5px;
            }
            
            .nav-links a:hover:after,
            .nav-links a.active:after {
                display: none;
            }
            
            .header-actions {
                margin-left: 10px;
            }
            
            .hamburger {
                display: flex;
            }
            
            .tracking-header {
                padding: 140px 0 60px;
            }
            
            .tracking-header h1 {
                font-size: 2.5rem;
            }
            
            .tracking-header p {
                font-size: 1.1rem;
            }
            
            .tracking-form, .tracking-result {
                padding: 30px 25px;
                margin: 0 15px 40px;
            }
            
            .order-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .timeline-step {
                padding-left: 80px;
            }
            
            .timeline-icon {
                width: 60px;
                height: 60px;
                font-size: 1.5rem;
            }
            
            .order-details {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 480px) {
            .tracking-header h1 {
                font-size: 2rem;
            }
            
            .tracking-form, .tracking-result {
                padding: 25px 20px;
                margin: 0 10px 30px;
            }
            
            .timeline-step {
                padding-left: 70px;
            }
            
            .timeline-icon {
                width: 50px;
                height: 50px;
                font-size: 1.3rem;
            }
            
            .btn {
                padding: 15px 25px;
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header & Navigation -->
    <header id="header">
        <div class="container">
            <nav class="navbar" role="navigation" aria-label="Primary Navigation">
                <!-- Logo tidak bisa diklik -->
                <div class="logo" aria-label="EsTehLegenda Djasmin">
                    <div class="logo-img" aria-hidden="true">
                        <i class="fas fa-mug-hot"></i>
                    </div>
                    <div class="logo-text" aria-label="Es Teh Legenda Djasmin">
                        <span class="es">Es</span> 
                        <span class="teh">Teh</span> 
                        <span class="legenda">Legenda</span>
                        <span class="djasmin">Djasmin</span>
                    </div>
                </div>

                <!-- Hamburger Menu -->
                <button class="hamburger" aria-label="Toggle menu" aria-expanded="false" aria-controls="primary-menu">
                    <div></div>
                    <div></div>
                    <div></div>
                </button>
                
                <ul class="nav-links" id="primary-menu" role="menubar">
                    <li role="none"><a href="../index.php" role="menuitem" tabindex="0">Beranda</a></li>
                    <li role="none"><a href="menu.php" role="menuitem" tabindex="0">Menu</a></li>
                    <li role="none"><a href="contact.php" role="menuitem" tabindex="0">Kontak</a></li>
                    <li role="none"><a href="lacak_pesanan.php" role="menuitem" tabindex="0" class="active">Lacak Pesanan</a></li>
                    <?php if (!$isLoggedIn): ?>
                        <li role="none">
                            <a href="login.php" class="btn-login-header" role="button" tabindex="0" aria-label="Login ke akun">
                                <i class="fas fa-sign-in-alt" style="margin-right: 6px;"></i> Login
                            </a>
                        </li>
                    <?php else: ?>
                        <li role="none">
                            <a href="akun.php" class="btn-profile-header" role="button" tabindex="0" aria-label="Profil pengguna">
                                <i class="fas fa-user-circle" style="margin-right: 6px;"></i> Profile
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
                
                <div class="header-actions">
                    <a href="cart.php" class="cart-icon" aria-label="Keranjang Belanja" role="button" tabindex="0">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="cart-count"><?= $cartCount ?></span>
                    </a>
                </div>
            </nav>
        </div>
    </header>

    <!-- Animated Background Elements -->
    <div class="floating-elements">
        <div class="floating-element"></div>
        <div class="floating-element"></div>
        <div class="floating-element"></div>
    </div>

    <!-- Tracking Header -->
    <div class="tracking-header">
        <div class="container">
            <h1><i class="fas fa-search-location" style="margin-right: 15px;"></i>Lacak Pesanan Anda</h1>
            <p>Masukkan ID pesanan Anda untuk melihat status terkini dan estimasi pengiriman</p>
        </div>
    </div>

    <div class="container">
        <!-- Tracking Form -->
        <div class="tracking-form">
            <form method="POST" action="" id="trackingForm">
                <div class="form-group">
                    <label class="form-label" for="order_id">
                        <i class="fas fa-receipt" style="color: var(--primary-color);"></i>ID Pesanan
                    </label>
                    <input type="text" 
                           id="order_id" 
                           name="order_id" 
                           class="form-input" 
                           placeholder="Contoh: 1001, 1002, ..." 
                           value="<?= htmlspecialchars($orderId) ?>"
                           required>
                    <small style="color: var(--text-light); margin-top: 10px; display: block; font-size: 0.9rem;">
                        <i class="fas fa-info-circle" style="margin-right: 5px;"></i>
                        ID pesanan dapat ditemukan di email konfirmasi atau halaman riwayat pesanan Anda
                    </small>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block" id="submitBtn">
                    <i class="fas fa-search"></i> Lacak Pesanan
                </button>
            </form>
            
            <?php if ($errorMessage): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle" style="margin-right: 10px;"></i>
                    <?= $errorMessage ?>
                </div>
            <?php endif; ?>
            
            <?php if ($orderData): ?>
                <div class="success-message">
                    <i class="fas fa-check-circle" style="margin-right: 10px;"></i>
                    Pesanan ditemukan! Lihat detail di bawah.
                </div>
            <?php endif; ?>
        </div>

        <!-- Tracking Result -->
        <?php if ($orderData): ?>
        <div class="tracking-result" id="trackingResult">
            <div class="order-header">
                <div>
                    <div class="order-id">
                                                <i class="fas fa-hashtag" style="color: var(--accent-color);"></i>
                        Pesanan #<?= str_pad($orderData['id'], 4, '0', STR_PAD_LEFT) ?>
                    </div>
                    <div class="order-date">
                        <i class="far fa-calendar-alt" style="margin-right: 5px;"></i>
                        Tanggal Pesan: <?= date('d/m/Y H:i', strtotime($orderData['created_at'])) ?>
                    </div>
                </div>
                <div style="text-align: right;">
                    <div style="font-size: 1.4rem; font-weight: 700; color: var(--primary-color);">
                        Rp <?= number_format($orderData['total_harga'], 0, ',', '.') ?>
                    </div>
                    <div style="color: var(--text-light); font-size: 1rem;">
                        <i class="fas fa-credit-card" style="margin-right: 5px;"></i>
                        <?= $orderData['metode_pembayaran'] ?? 'Transfer Bank' ?>
                    </div>
                </div>
            </div>

            <!-- Status Timeline -->
            <div class="status-timeline">
                <div class="timeline-line"></div>
                
                <?php
                // Status yang konsisten dengan admin/dashboard.php
                $statuses = [
                    'Menunggu Konfirmasi' => [
                        'icon' => 'fas fa-clock',
                        'desc' => 'Pesanan sedang menunggu konfirmasi dari admin',
                        'active' => in_array($orderData['status_pesanan'], ['Menunggu Konfirmasi', 'Dikonfirmasi', 'Diproses', 'Dikirim', 'Selesai'])
                    ],
                    'Dikonfirmasi' => [
                        'icon' => 'fas fa-check-circle',
                        'desc' => 'Pesanan telah dikonfirmasi dan sedang dipersiapkan',
                        'active' => in_array($orderData['status_pesanan'], ['Dikonfirmasi', 'Diproses', 'Dikirim', 'Selesai'])
                    ],
                    'Diproses' => [
                        'icon' => 'fas fa-cogs',
                        'desc' => 'Pesanan sedang diproses di dapur kami',
                        'active' => in_array($orderData['status_pesanan'], ['Diproses', 'Dikirim', 'Selesai'])
                    ],
                    'Dikirim' => [
                        'icon' => 'fas fa-truck',
                        'desc' => 'Pesanan sedang dalam pengiriman',
                        'active' => in_array($orderData['status_pesanan'], ['Dikirim', 'Selesai'])
                    ],
                    'Selesai' => [
                        'icon' => 'fas fa-flag-checkered',
                        'desc' => 'Pesanan telah selesai dan diterima',
                        'active' => $orderData['status_pesanan'] === 'Selesai'
                    ]
                ];
                
                $currentStatus = $orderData['status_pesanan'];
                ?>
                
                <?php foreach ($statuses as $status => $info): ?>
                <div class="timeline-step <?php
                    if ($status === $currentStatus) echo 'step-active';
                    elseif ($info['active']) echo 'step-completed';
                    else echo 'step-pending';
                ?>">
                    <div class="timeline-icon">
                        <i class="<?= $info['icon'] ?>"></i>
                    </div>
                    <div class="timeline-content">
                        <div class="timeline-title"><?= $status ?></div>
                        <div class="timeline-desc"><?= $info['desc'] ?></div>
                        <?php if ($status === $currentStatus): ?>
                        <div style="color: var(--accent-color); font-weight: 600; margin-top: 10px; font-size: 0.95rem; display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-circle" style="font-size: 8px;"></i> Status Saat Ini
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Order Details -->
            <div class="order-details">
                <div class="detail-card">
                    <div class="detail-label">
                        <i class="fas fa-user" style="color: var(--primary-color);"></i>Nama Pemesan
                    </div>
                    <div class="detail-value"><?= htmlspecialchars($orderData['nama_pemesan']) ?></div>
                </div>
                
                <div class="detail-card">
                    <div class="detail-label">
                        <i class="fas fa-phone" style="color: var(--primary-color);"></i>Telepon
                    </div>
                    <div class="detail-value"><?= htmlspecialchars($orderData['telepon'] ?? '-') ?></div>
                </div>
                
                <?php if (!empty($orderData['alamat'])): ?>
                <div class="detail-card">
                    <div class="detail-label">
                        <i class="fas fa-map-marker-alt" style="color: var(--primary-color);"></i>Alamat Pengiriman
                    </div>
                    <div class="detail-value"><?= htmlspecialchars($orderData['alamat']) ?></div>
                </div>
                <?php endif; ?>
                
                <div class="detail-card">
                    <div class="detail-label">
                        <i class="fas fa-box" style="color: var(--primary-color);"></i>Produk
                    </div>
                    <div class="detail-value">
                        <?= htmlspecialchars($orderData['nama_produk']) ?> 
                        <br><small style="color: var(--text-light); font-weight: normal;">(x<?= $orderData['jumlah'] ?>)</small>
                        <br><small style="color: var(--accent-color); font-weight: 600;">
                            Rp <?= number_format($orderData['total_harga'] / $orderData['jumlah'], 0, ',', '.') ?> per item
                        </small>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($orderData['catatan'])): ?>
            <div class="detail-card" style="grid-column: 1 / -1; margin-top: 25px;">
                <div class="detail-label">
                    <i class="fas fa-sticky-note" style="color: var(--primary-color);"></i>Catatan Khusus
                </div>
                <div class="detail-value" style="font-weight: normal; font-style: italic;">
                    "<?= htmlspecialchars($orderData['catatan']) ?>"
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Back to Home -->
        <div class="back-home">
            <a href="../index.php">
                <i class="fas fa-arrow-left"></i> Kembali ke Beranda
            </a>
        </div>
    </div>

    <!-- Floating Action Button -->
    <a href="#top" class="fab">
        <i class="fas fa-arrow-up"></i>
    </a>

    <script>
        // Mobile Navigation dengan hamburger
        const hamburger = document.querySelector('.hamburger');
        const navLinks = document.querySelector('.nav-links');

        if (hamburger && navLinks) {
            hamburger.addEventListener('click', () => {
                const isOpen = hamburger.getAttribute('aria-expanded') === 'true';
                hamburger.setAttribute('aria-expanded', !isOpen);
                hamburger.classList.toggle('open');
                navLinks.classList.toggle('open');
                
                // Prevent body scroll when menu is open
                document.body.style.overflow = navLinks.classList.contains('open') ? 'hidden' : '';
            });

            // Close mobile menu on link click
            navLinks.querySelectorAll('a').forEach(link => {
                link.addEventListener('click', () => {
                    hamburger.classList.remove('open');
                    navLinks.classList.remove('open');
                    hamburger.setAttribute('aria-expanded', 'false');
                    document.body.style.overflow = '';
                });
            });
        }

        // Close menu saat resize ke desktop
        window.addEventListener('resize', () => {
            if (window.innerWidth > 768) {
                if (navLinks) navLinks.classList.remove('open');
                if (hamburger) {
                    hamburger.classList.remove('open');
                    hamburger.setAttribute('aria-expanded', 'false');
                }
                document.body.style.overflow = '';
            }
        });

        // Enhanced mobile menu functionality
        function handleMobileMenu() {
            // Close menu when clicking outside
            document.addEventListener('click', (e) => {
                if (navLinks && navLinks.classList.contains('open') && 
                    !navLinks.contains(e.target) && 
                    !hamburger.contains(e.target)) {
                    hamburger.click();
                }
            });

            // Handle escape key for mobile menu
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && navLinks && navLinks.classList.contains('open')) {
                    hamburger.click();
                }
            });
        }

        // Initialize mobile menu functionality
        handleMobileMenu();

        // Header scroll effect
        const header = document.getElementById('header');
        window.addEventListener('scroll', () => {
            if (window.scrollY > 100) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
        });

        // Auto-focus pada input field
        document.addEventListener('DOMContentLoaded', function() {
            const orderIdInput = document.getElementById('order_id');
            if (orderIdInput) {
                orderIdInput.focus();
            }
            
            // Smooth scroll ke hasil tracking jika ada
            <?php if ($orderData): ?>
                setTimeout(() => {
                    document.getElementById('trackingResult').scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }, 800);
            <?php endif; ?>
        });
        
        // Form validation dengan loading state
        document.getElementById('trackingForm').addEventListener('submit', function(e) {
            const orderId = document.getElementById('order_id').value.trim();
            const submitBtn = document.getElementById('submitBtn');
            
            if (!orderId) {
                e.preventDefault();
                alert('Silakan masukkan ID pesanan Anda.');
                document.getElementById('order_id').focus();
                return;
            }
            
            // Add loading state
            submitBtn.innerHTML = '<div class="loading"></div> Mencari...';
            submitBtn.disabled = true;
            
            // Re-enable after 5 seconds (safety measure)
            setTimeout(() => {
                submitBtn.innerHTML = '<i class="fas fa-search"></i> Lacak Pesanan';
                submitBtn.disabled = false;
            }, 5000);
        });
        
        // Add scroll animation for timeline
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };
        
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateX(0)';
                }
            });
        }, observerOptions);
        
        // Observe timeline steps
        document.querySelectorAll('.timeline-step').forEach((step, index) => {
            step.style.opacity = '0';
            step.style.transform = 'translateX(-20px)';
            step.style.transition = 'all 0.6s ease ' + (index * 0.2) + 's';
            observer.observe(step);
        });
        
        // Add hover effects for detail cards
        document.querySelectorAll('.detail-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-5px)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });

        // Mobile optimizations
        document.addEventListener('DOMContentLoaded', function() {
            // Optimasi touch targets untuk mobile
            if (window.innerWidth <= 768) {
                document.querySelectorAll('.btn, .cart-icon').forEach(element => {
                    element.style.minHeight = '44px';
                    element.style.minWidth = '44px';
                });

                // Smooth scrolling untuk iOS
                document.body.style.webkitOverflowScrolling = 'touch';
                
                // Prevent zoom on input focus di iOS
                document.querySelectorAll('input, select, textarea').forEach(element => {
                    element.style.fontSize = '16px';
                });
            }
        });

        // Keyboard navigation untuk accessibility
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                // Close mobile menu jika terbuka
                if (navLinks && navLinks.classList.contains('open')) {
                    hamburger.click();
                }
            }
        });

        // Prevent double-tap zoom pada iOS
        let lastTouchEnd = 0;
        document.addEventListener('touchend', function (event) {
            const now = (new Date()).getTime();
            if (now - lastTouchEnd <= 300) {
                event.preventDefault();
            }
            lastTouchEnd = now;
        }, false);

        // Loading animation untuk images
        document.querySelectorAll('img').forEach(img => {
            img.addEventListener('load', function() {
                this.style.opacity = '1';
                this.style.transition = 'opacity 0.3s ease';
            });
            
            // Set initial opacity untuk efek fade in
            img.style.opacity = '0';
            
            // Handle error images
            img.addEventListener('error', function() {
                this.src = 'https://placehold.co/600x400/2E8B57/FFFFFF?text=Gambar+Tidak+Tersedia';
                this.alt = 'Gambar tidak tersedia';
                this.style.opacity = '1';
            });
        });

        // Enhanced hover effects untuk desktop
        if (window.innerWidth > 768) {
            document.querySelectorAll('.social-link').forEach(link => {
                link.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-3px) scale(1.1)';
                });
                
                link.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) scale(1)';
                });
            });
        }

        // Final initialization message
        console.log('✅ Lacak Pesanan page loaded dengan header navigation yang lengkap!');
        console.log('✅ Hamburger menu berfungsi untuk mobile');
        console.log('✅ Form tracking dengan validasi dan loading state');
        console.log('✅ Timeline animasi saat scroll');
        console.log('✅ Tampilan responsif untuk semua device');
    </script>
</body>
</html>