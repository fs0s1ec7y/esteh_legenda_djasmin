<?php
session_start();
include('../config/config.php');

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_email = $_SESSION['user_email'];
$user_name = $_SESSION['user_name'] ?? '';

// Hitung jumlah item di cart untuk ditampilkan di header
$cartCount = isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'qty')) : 0;

// MODIFIKASI: Hitung pesanan baru berdasarkan user_id
$newOrdersQuery = "SELECT COUNT(*) as new_orders FROM pemesanan WHERE user_id='$user_id' AND status_pesanan='Menunggu Konfirmasi'";
$newOrdersResult = mysqli_query($conn, $newOrdersQuery);
$newOrdersData = mysqli_fetch_assoc($newOrdersResult);
$newOrdersCount = $newOrdersData['new_orders'];

// MODIFIKASI: Ambil semua pesanan user berdasarkan user_id
$ordersQuery = "SELECT * FROM pemesanan WHERE user_id='$user_id' ORDER BY tanggal_pemesanan DESC";
$ordersResult = mysqli_query($conn, $ordersQuery);
$orders = [];
while ($row = mysqli_fetch_assoc($ordersResult)) {
    $orders[] = $row;
}

// MODIFIKASI: Hitung statistik pesanan berdasarkan user_id
$statsQuery = "SELECT 
    COUNT(*) as total_orders,
    SUM(total_harga) as total_spent,
    AVG(total_harga) as avg_order,
    COUNT(CASE WHEN status_pesanan = 'Selesai' THEN 1 END) as completed_orders,
    COUNT(CASE WHEN status_pesanan = 'Menunggu Konfirmasi' THEN 1 END) as pending_orders,
    COUNT(CASE WHEN status_pesanan = 'Diproses' THEN 1 END) as processing_orders,
    COUNT(CASE WHEN status_pesanan = 'Dibatalkan' THEN 1 END) as cancelled_orders
    FROM pemesanan 
    WHERE user_id='$user_id'";
$statsResult = mysqli_query($conn, $statsQuery);
$stats = mysqli_fetch_assoc($statsResult);

$isLoggedIn = isset($_SESSION['user_id']);

// Handle filter
$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';

// MODIFIKASI: Filter query berdasarkan user_id
$whereClause = "user_id='$user_id'";
if ($filter !== 'all') {
    $whereClause .= " AND status_pesanan='$filter'";
}
if (!empty($search)) {
    $whereClause .= " AND (nama_produk LIKE '%$search%' OR id LIKE '%$search%' OR email LIKE '%$search%')";
}

// Get filtered orders
$filteredOrdersQuery = "SELECT * FROM pemesanan WHERE $whereClause ORDER BY tanggal_pemesanan DESC";
$filteredOrdersResult = mysqli_query($conn, $filteredOrdersQuery);
$filteredOrders = [];
while ($row = mysqli_fetch_assoc($filteredOrdersResult)) {
    $filteredOrders[] = $row;
}

$error_msg = $_SESSION['error'] ?? '';
$success_msg = $_SESSION['success'] ?? '';
unset($_SESSION['error'], $_SESSION['success']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" />
<title>Riwayat Pesanan - Es Teh Legenda</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
<script src="https://cdn.tailwindcss.com"></script>
<style>
:root {
    --primary-color: #2E8B57;
    --primary-dark: #1A5D1A;
    --primary-light: #7FB685;
    --accent-color: #FF9F1C;
    --accent-dark: #E67E00;
    --secondary-color: #6A5ACD;
    --secondary-light: #9370DB;
    --text-color: #2C3E50;
    --text-light: #7F8C8D;
    --background-light: #F8F9FA;
    --background-gradient: linear-gradient(135deg, rgba(46, 139, 87, 0.85) 0%, rgba(106, 90, 205, 0.85) 100%);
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
    color: var(--text-color);
    line-height: 1.6;
    overflow-x: hidden;
    background: var(--background-gradient), url('../assets/img/hero-bg.jpg');
    background-size: cover;
    background-position: center;
    min-height: 100vh;
    touch-action: manipulation;
}
h1, h2, h3, h4, h5 {
    font-family: 'Playfair Display', serif;
    font-weight: 700;
    line-height: 1.3;
}
.container {
    width: 90%;
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 15px;
}
/* Header & Navigation */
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
    background: rgba(46, 139, 87, 0.95);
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
}
.logo-text span {
    display: inline-block;
    animation-duration: 3s;
    animation-iteration-count: infinite;
    animation-direction: alternate;
    transition: color 0.3s ease;
}
.logo-text .es {
    color: #FF9F1C;
    animation-name: colorPulseOrange;
}
.logo-text .teh {
    color: #2E8B57;
    animation-name: colorPulseGreen;
}
.logo-text .legenda {
    color: #2E8B57;
    animation-name: colorPulseGreen;
}
@keyframes colorPulseOrange {
    0% { color: #FF9F1C; }
    50% { color: #FFB84D; }
    100% { color: #FF9F1C; }
}
@keyframes colorPulseGreen {
    0% { color: #2E8B57; }
    50% { color: #4CAF50; }
    100% { color: #2E8B57; }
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
.cart-icon, .orders-icon, .notifications-icon {
    width: 45px;
    height: 45px;
    border-radius: 50%;
    background: var(--accent-color);
    color: var(--white);
    display: flex;
    align-items: center;
    justify-content: center;
    margin-left: 15px;
    cursor: pointer;
    transition: var(--transition);
    position: relative;
    box-shadow: 0 4px 10px rgba(255, 159, 28, 0.4);
    text-decoration: none;
}
.cart-icon:hover, .orders-icon:hover, .notifications-icon:hover {
    background: var(--accent-dark);
    transform: translateY(-3px);
    box-shadow: 0 6px 15px rgba(255, 159, 28, 0.5);
}
.cart-count, .orders-count, .notifications-count {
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
/* Main Orders Section */
.orders-section {
    padding: 160px 0 80px;
    position: relative;
    min-height: 100vh;
}
.orders-container {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.95) 0%, rgba(248, 249, 250, 0.95) 100%);
    border-radius: 20px;
    padding: 40px;
    box-shadow: var(--shadow-lg);
    position: relative;
    z-index: 1;
    max-width: 1200px;
    margin: 0 auto;
    border-top: 4px solid var(--primary-color);
    animation: fadeInUp 0.8s ease;
    backdrop-filter: blur(10px);
}
.orders-header {
    text-align: center;
    margin-bottom: 30px;
    position: relative;
}
.orders-header h1 {
    font-size: 2.5rem;
    color: var(--primary-color);
    margin-bottom: 10px;
    text-shadow: 1px 1px 2px rgba(0,0,0,0.1);
}
.orders-header::after {
    content: '';
    position: absolute;
    bottom: -15px;
    left: 50%;
    transform: translateX(-50%);
    width: 80px;
    height: 4px;
    background: linear-gradient(90deg, var(--primary-color), var(--accent-color));
    border-radius: 2px;
}
/* Dashboard Stats */
.dashboard-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}
.stat-card {
    background: linear-gradient(135deg, 
        rgba(46, 139, 87, 0.1) 0%, 
        rgba(255, 159, 28, 0.1) 50%, 
        rgba(106, 90, 205, 0.1) 100%);
    border-radius: 15px;
    padding: 20px;
    text-align: center;
    border-left: 4px solid var(--primary-color);
    transition: var(--transition);
    position: relative;
    overflow: hidden;
}
.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
}
.stat-card.warning {
    border-left-color: var(--accent-color);
}
.stat-card.success {
    border-left-color: #28a745;
}
.stat-card.info {
    border-left-color: var(--secondary-color);
}
.stat-card.danger {
    border-left-color: #dc3545;
}
.stat-icon {
    font-size: 2rem;
    margin-bottom: 10px;
    color: var(--primary-color);
}
.stat-card.warning .stat-icon {
    color: var(--accent-color);
}
.stat-card.success .stat-icon {
    color: #28a745;
}
.stat-card.info .stat-icon {
    color: var(--secondary-color);
}
.stat-card.danger .stat-icon {
    color: #dc3545;
}
.stat-number {
    font-size: 1.8rem;
    font-weight: 700;
    color: var(--text-color);
    margin-bottom: 5px;
}
.stat-label {
    font-size: 0.9rem;
    color: var(--text-light);
    font-weight: 500;
}
/* Filter and Search */
.filter-search-container {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    flex-wrap: wrap;
    gap: 20px;
    background: rgba(46, 139, 87, 0.05);
    padding: 20px;
    border-radius: 15px;
    border-left: 4px solid var(--primary-color);
}
.filter-buttons {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}
.filter-btn {
    padding: 10px 20px;
    border: 2px solid var(--primary-light);
    border-radius: 25px;
    background: var(--white);
    color: var(--text-color);
    font-weight: 500;
    cursor: pointer;
    transition: var(--transition);
    font-size: 14px;
}
.filter-btn:hover,
.filter-btn.active {
    background: var(--primary-color);
    border-color: var(--primary-color);
    color: var(--white);
}
.search-box {
    flex: 1;
    min-width: 250px;
    position: relative;
}
.search-box input {
    width: 100%;
    padding: 12px 20px 12px 45px;
    border: 2px solid var(--primary-light);
    border-radius: 50px;
    background: var(--white);
    color: var(--text-color);
    font-size: 16px;
    transition: var(--transition);
}
.search-box input::placeholder {
    color: var(--text-light);
}
.search-box input:focus {
    outline: none;
    border-color: var(--accent-color);
    box-shadow: 0 0 10px rgba(255, 159, 28, 0.3);
}
.search-icon {
    position: absolute;
    left: 18px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--text-light);
    font-size: 18px;
}
/* Orders Grid */
.orders-grid {
    display: grid;
    gap: 20px;
}
.order-card {
    background: var(--white);
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    border-left: 4px solid var(--primary-color);
    transition: var(--transition);
    position: relative;
}
.order-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}
.order-card.pending {
    border-left-color: var(--accent-color);
}
.order-card.completed {
    border-left-color: #28a745;
}
.order-card.cancelled {
    border-left-color: #dc3545;
}
.order-card.proses {
    border-left-color: var(--secondary-color);
}
.order-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 1px solid rgba(0,0,0,0.1);
}
.order-id {
    font-weight: 700;
    color: var(--primary-color);
    font-size: 1.2rem;
}
.order-date {
    color: var(--text-light);
    font-size: 0.9rem;
}
.order-status {
    padding: 6px 15px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: uppercase;
}
.status-pending {
    background: rgba(255, 159, 28, 0.2);
    color: var(--accent-dark);
}
.status-completed {
    background: rgba(40, 167, 69, 0.2);
    color: #28a745;
}
.status-cancelled {
    background: rgba(220, 53, 69, 0.2);
    color: #dc3545;
}
.status-proses {
    background: rgba(106, 90, 205, 0.2);
    color: var(--secondary-color);
}
.order-details {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr;
    gap: 15px;
    margin-bottom: 15px;
}
.order-product {
    font-weight: 600;
    color: var(--text-color);
}
.order-quantity {
    text-align: center;
    color: var(--text-light);
}
.order-price {
    text-align: right;
    font-weight: 600;
    color: var(--primary-color);
}
.order-meta {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
    margin-bottom: 15px;
    padding: 15px;
    background: rgba(46, 139, 87, 0.05);
    border-radius: 10px;
}
.meta-item {
    display: flex;
    flex-direction: column;
    gap: 5px;
}
.meta-label {
    font-size: 0.8rem;
    color: var(--text-light);
    font-weight: 500;
}
.meta-value {
    font-size: 0.9rem;
    color: var(--text-color);
    font-weight: 600;
}
.order-total {
    text-align: right;
    font-weight: 700;
    font-size: 1.2rem;
    color: var(--primary-dark);
    border-top: 1px solid rgba(0,0,0,0.1);
    padding-top: 15px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.total-label {
    font-size: 1rem;
    color: var(--text-color);
}
.total-amount {
    color: var(--primary-color);
}
.no-orders {
    text-align: center;
    padding: 60px 40px;
    color: var(--text-light);
}
.no-orders i {
    font-size: 4rem;
    margin-bottom: 20px;
    color: var(--primary-light);
}
.no-orders h3 {
    font-size: 1.5rem;
    margin-bottom: 10px;
    color: var(--text-color);
}
.no-orders p {
    font-size: 1rem;
    margin-bottom: 20px;
}
.btn-primary {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 12px 24px;
    background: var(--primary-color);
    color: var(--white);
    border: none;
    border-radius: 50px;
    font-weight: 600;
    text-decoration: none;
    transition: var(--transition);
    cursor: pointer;
    gap: 8px;
}
.btn-primary:hover {
    background: var(--primary-dark);
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(46, 139, 87, 0.4);
}
/* Message Styles */
.message {
    padding: 15px 20px;
    border-radius: 10px;
    margin-bottom: 25px;
    font-weight: 600;
    text-align: center;
    animation: slideIn 0.5s ease;
}
.error-message {
    background: linear-gradient(135deg, #f8d7da, #f5c6cb);
    color: #721c24;
    border: 1px solid #f1b0b7;
    box-shadow: 0 4px 15px rgba(220, 53, 69, 0.2);
}
.success-message {
    background: linear-gradient(135deg, #d4edda, #c3e6cb);
    color: #155724;
    border: 1px solid #b1dfbb;
    box-shadow: 0 4px 15px rgba(40, 167, 69, 0.2);
}
/* Footer */
footer {
    background: rgba(44, 62, 80, 0.95);
    color: var(--white);
    padding: 60px 0 30px;
    margin-top: 80px;
}
.footer-content {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 40px;
    margin-bottom: 40px;
}
.footer-column h3 {
    font-size: 1.3rem;
    margin-bottom: 20px;
    color: var(--accent-color);
}
.footer-links {
    list-style: none;
}
.footer-links li {
    margin-bottom: 10px;
}
.footer-links a {
    color: rgba(255, 255, 255, 0.7);
    text-decoration: none;
    transition: var(--transition);
}
.footer-links a:hover {
    color: var(--accent-color);
    padding-left: 5px;
}
.social-links {
    display: flex;
    gap: 15px;
    margin-top: 20px;
}
.social-links a {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.1);
    color: var(--white);
    display: flex;
    align-items: center;
    justify-content: center;
    transition: var(--transition);
    min-height: 40px;
}
.social-links a:hover {
    background: var(--accent-color);
    transform: translateY(-3px) rotate(360deg);
    animation-duration: 0.5s;
}
.footer-bottom {
    text-align: center;
    padding-top: 30px;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    color: rgba(255, 255, 255, 0.5);
    font-size: 14px;
}
.footer-bottom .love {
    color: #ff6b6b;
    animation: heartbeat 1.5s ease-in-out infinite;
    display: inline-block;
}
@keyframes heartbeat {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.1); }
}
/* Animations */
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
@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateX(-20px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}
@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.05); }
    100% { transform: scale(1); }
}
.pulse-notification {
    animation: pulse 2s infinite;
}
/* Responsive */
@media (max-width: 992px) {
    .orders-container {
        max-width: 95%;
        padding: 30px;
    }
    .orders-header h1 {
        font-size: 2.2rem;
    }
    .dashboard-stats {
        grid-template-columns: repeat(2, 1fr);
    }
    .filter-search-container {
        flex-direction: column;
        align-items: stretch;
    }
    .search-box {
        min-width: auto;
    }
}
@media (max-width: 768px) {
    .navbar {
        flex-direction: row;
        padding: 15px 0;
        align-items: center;
    }
    .nav-links {
        position: fixed;
        top: 70px;
        right: 0;
        background: rgba(46, 139, 87, 0.95);
        height: calc(100vh - 70px);
        width: 250px;
        flex-direction: column;
        align-items: flex-start;
        padding: 20px;
        gap: 20px;
        transform: translateX(100%);
        transition: transform 0.3s ease-in-out;
        box-shadow: -2px 0 8px rgba(0,0,0,0.2);
        border-radius: 0 0 0 15px;
        z-index: 1050;
    }
    .nav-links.open {
        transform: translateX(0);
    }
    .nav-links li {
        margin: 0;
        width: 100%;
    }
    .nav-links a {
        width: 100%;
        padding: 10px 15px;
        font-size: 1.1rem;
        display: block;
    }
    .header-actions {
        margin-left: 10px;
    }
    .orders-section {
        padding: 140px 0 60px;
    }
    .orders-container {
        margin: 0 15px;
        padding: 25px;
    }
    .dashboard-stats {
        grid-template-columns: 1fr;
    }
    .order-details {
        grid-template-columns: 1fr;
        gap: 10px;
    }
    .order-quantity, .order-price {
        text-align: left;
    }
    .order-meta {
        grid-template-columns: 1fr;
        gap: 10px;
    }
    .order-total {
        flex-direction: column;
        gap: 10px;
        align-items: flex-start;
    }
    .hamburger {
        display: flex;
    }
    footer {
        padding: 40px 0 20px;
    }
}
@media (max-width: 576px) {
    .orders-section {
        padding: 120px 0 40px;
    }
    .orders-container {
        padding: 20px;
        margin: 0 10px;
    }
    .orders-header h1 {
        font-size: 1.8rem;
    }
    .logo-img {
        width: 40px;
        height: 40px;
        font-size: 20px;
        margin-right: 6px;
    }
    .logo-text {
        font-size: 18px;
        gap: 4px;
    }
    .nav-links a {
        font-size: 1rem;
        padding: 8px 12px;
    }
    .cart-icon, .orders-icon, .notifications-icon {
        width: 38px;
        height: 38px;
        margin-left: 8px;
    }
    .cart-count, .orders-count, .notifications-count {
        font-size: 10px;
        width: 18px;
        height: 18px;
        top: -4px;
        right: -4px;
    }
    .order-header {
        flex-direction: column;
        gap: 10px;
        align-items: flex-start;
    }
    .filter-buttons {
        justify-content: center;
    }
    .filter-btn {
        padding: 8px 16px;
        font-size: 0.85rem;
    }
    .footer-column {
        text-align: center;
    }
    .social-links {
        justify-content: center;
    }
}
</style>
</head>
<body>
    <!-- Header & Navigation -->
    <header id="header">
        <div class="container">
            <nav class="navbar" role="navigation" aria-label="Primary Navigation">
                <a href="../index.php" class="logo" aria-label="Beranda Es Teh Legenda">
                    <div class="logo-img" aria-hidden="true">
                        <i class="fas fa-mug-hot"></i>
                    </div>
                    <div class="logo-text" aria-label="Es Teh Legenda">
                        <span class="es">Es</span> 
                        <span class="teh">Teh</span> 
                        <span class="legenda">Legenda</span>
                    </div>
                </a>

                <button class="hamburger" aria-label="Toggle menu" aria-expanded="false" aria-controls="primary-menu">
                    <div></div>
                    <div></div>
                    <div></div>
                </button>
                
                <ul class="nav-links" id="primary-menu" role="menubar">
                    <li role="none"><a href="../index.php" role="menuitem" tabindex="0">Beranda</a></li>
                    <li role="none"><a href="menu.php" role="menuitem" tabindex="0">Menu</a></li>
                    <li role="none"><a href="contact.php" role="menuitem" tabindex="0">Kontak</a></li>
                    <li role="none"><a href="akun.php" role="menuitem" tabindex="0">Profil</a></li>
                    <li role="none"><a href="orders.php" role="menuitem" tabindex="0" class="active">Pesanan</a></li>
                </ul>
                
                <div class="header-actions">
                    <a href="cart.php" class="cart-icon" aria-label="Keranjang Belanja" role="button" tabindex="0">
                        <i class="fas fa-shopping-cart"></i>
                        <?php if ($cartCount > 0): ?>
                            <span class="cart-count" aria-live="polite" aria-atomic="true"><?= $cartCount ?></span>
                        <?php endif; ?>
                    </a>

                    <a href="#orders" class="notifications-icon" aria-label="Notifikasi" role="button" tabindex="0">
                        <i class="fas fa-bell"></i>
                        <?php if ($newOrdersCount > 0): ?>
                            <span class="notifications-count pulse-notification" aria-live="polite" aria-atomic="true"><?= $newOrdersCount ?></span>
                        <?php endif; ?>
                    </a>
                </div>
            </nav>
        </div>
    </header>

    <!-- Orders Section -->
    <section class="orders-section" role="main" aria-labelledby="orders-title">
        <div class="container">
            <div class="orders-container">
                <div class="orders-header">
                    <h1 id="orders-title">Riwayat Pesanan</h1>
                    <p>Lihat dan kelola semua pesanan Anda di satu tempat</p>
                </div>

                <?php if ($error_msg): ?>
                    <div class="message error-message" role="alert" aria-live="assertive"><?= htmlspecialchars($error_msg) ?></div>
                <?php endif; ?>
                <?php if ($success_msg): ?>
                    <div class="message success-message" role="alert" aria-live="polite"><?= htmlspecialchars($success_msg) ?></div>
                <?php endif; ?>

                <!-- Dashboard Stats -->
                <div class="dashboard-stats">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-clipboard-list"></i>
                        </div>
                        <div class="stat-number"><?= $stats['total_orders'] ?? 0 ?></div>
                        <div class="stat-label">Total Pesanan</div>
                    </div>
                    <div class="stat-card warning">
                        <div class="stat-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-number"><?= $stats['pending_orders'] ?? 0 ?></div>
                        <div class="stat-label">Menunggu Konfirmasi</div>
                    </div>
                    <div class="stat-card success">
                        <div class="stat-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-number"><?= $stats['completed_orders'] ?? 0 ?></div>
                        <div class="stat-label">Selesai</div>
                    </div>
                    <div class="stat-card info">
                        <div class="stat-icon">
                            <i class="fas fa-coins"></i>
                        </div>
                        <div class="stat-number">Rp <?= number_format($stats['total_spent'] ?? 0, 0, ',', '.') ?></div>
                        <div class="stat-label">Total Pengeluaran</div>
                    </div>
                </div>

                <!-- Filter and Search -->
                <div class="filter-search-container">
                    <div class="filter-buttons">
                        <button class="filter-btn <?= $filter === 'all' ? 'active' : '' ?>" data-filter="all">
                            Semua
                        </button>
                        <button class="filter-btn <?= $filter === 'Menunggu Konfirmasi' ? 'active' : '' ?>" data-filter="Menunggu Konfirmasi">
                            Menunggu
                        </button>
                        <button class="filter-btn <?= $filter === 'Diproses' ? 'active' : '' ?>" data-filter="Diproses">
                            Diproses
                        </button>
                        <button class="filter-btn <?= $filter === 'Selesai' ? 'active' : '' ?>" data-filter="Selesai">
                            Selesai
                        </button>
                        <button class="filter-btn <?= $filter === 'Dibatalkan' ? 'active' : '' ?>" data-filter="Dibatalkan">
                            Dibatalkan
                        </button>
                    </div>
                    
                    <div class="search-box">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" id="searchInput" placeholder="Cari pesanan berdasarkan produk, ID, atau email..." value="<?= htmlspecialchars($search) ?>" aria-label="Pencarian pesanan">
                    </div>
                </div>

                <!-- Orders Grid -->
                <div class="orders-grid" id="ordersGrid">
                    <?php if (!empty($filteredOrders)): ?>
                        <?php foreach ($filteredOrders as $order): 
                            $statusClass = '';
                            $statusText = '';
                            switch($order['status_pesanan']) {
                                case 'Menunggu Konfirmasi':
                                    $statusClass = 'pending';
                                    $statusText = 'Menunggu Konfirmasi';
                                    break;
                                case 'Diproses':
                                    $statusClass = 'proses';
                                    $statusText = 'Diproses';
                                    break;
                                case 'Selesai':
                                    $statusClass = 'completed';
                                    $statusText = 'Selesai';
                                    break;
                                case 'Dibatalkan':
                                    $statusClass = 'cancelled';
                                    $statusText = 'Dibatalkan';
                                    break;
                                default:
                                    $statusClass = 'pending';
                                    $statusText = $order['status_pesanan'];
                            }
                        ?>
                        <div class="order-card <?= $statusClass ?>">
                            <div class="order-header">
                                <div>
                                    <div class="order-id">#<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?></div>
                                    <div class="order-date"><?= date('d F Y H:i', strtotime($order['tanggal_pemesanan'])) ?></div>
                                </div>
                                <div class="order-status status-<?= $statusClass ?>">
                                    <?= $statusText ?>
                                </div>
                            </div>
                            
                            <div class="order-details">
                                <div class="order-product">
                                    <strong><?= htmlspecialchars($order['nama_produk']) ?></strong>
                                    <?php if (!empty($order['catatan'])): ?>
                                        <br><small>Catatan: <?= htmlspecialchars($order['catatan']) ?></small>
                                    <?php endif; ?>
                                </div>
                                <div class="order-quantity">
                                    <?= $order['jumlah'] ?> item
                                </div>
                                <div class="order-price">
                                    Rp <?= number_format($order['harga_satuan'], 0, ',', '.') ?>
                                </div>
                            </div>
                            
                            <div class="order-meta">
                                <div class="meta-item">
                                    <span class="meta-label">Email</span>
                                    <span class="meta-value"><?= htmlspecialchars($order['email'] ?? $user_email) ?></span>
                                </div>
                                <div class="meta-item">
                                    <span class="meta-label">Metode Pembayaran</span>
                                    <span class="meta-value"><?= htmlspecialchars($order['metode_pembayaran']) ?></span>
                                </div>
                                <div class="meta-item">
                                    <span class="meta-label">Metode Pengiriman</span>
                                    <span class="meta-value"><?= htmlspecialchars($order['metode_pengiriman'] ?? 'Ambil di Tempat') ?></span>
                                </div>
                                <?php if (!empty($order['ongkir']) && $order['ongkir'] > 0): ?>
                                <div class="meta-item">
                                    <span class="meta-label">Ongkos Kirim</span>
                                    <span class="meta-value">Rp <?= number_format($order['ongkir'], 0, ',', '.') ?></span>
                                </div>
                                <?php endif; ?>
                                <div class="meta-item">
                                    <span class="meta-label">Alamat Pengiriman</span>
                                    <span class="meta-value"><?= htmlspecialchars($order['alamat'] ?? '-') ?></span>
                                </div>
                            </div>
                            
                            <div class="order-total">
                                <span class="total-label">Total Pembayaran:</span>
                                <span class="total-amount">Rp <?= number_format($order['total_harga'], 0, ',', '.') ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-orders">
                            <i class="fas fa-clipboard-list"></i>
                            <h3>Belum Ada Pesanan</h3>
                            <p>Anda belum memiliki pesanan. Yuk, pesan minuman favoritmu sekarang!</p>
                            <a href="menu.php" class="btn-primary">
                                <i class="fas fa-utensils"></i> Pesan Sekarang
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-column">
                    <h3>Es Teh Legenda</h3>
                    <p>Menghadirkan cita rasa es teh legendaris sejak 1985. Setiap tegukan adalah cerita, setiap rasa adalah kenangan.</p>
                    <div class="social-links">
                        <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                        <a href="#" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                        <a href="#" aria-label="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                    </div>
                </div>
                <div class="footer-column">
                    <h3>Link Cepat</h3>
                    <ul class="footer-links">
                        <li><a href="../index.php">Beranda</a></li>
                        <li><a href="menu.php">Menu</a></li>
                        <li><a href="contact.php">Kontak</a></li>
                        <li><a href="akun.php">Profil Saya</a></li>
                        <li><a href="orders.php">Pesanan Saya</a></li>
                    </ul>
                </div>
                <div class="footer-column">
                    <h3>Kontak</h3>
                    <ul class="footer-links">
                        <li><i class="fas fa-map-marker-alt"></i> Jl. Legenda No. 123, Jakarta</li>
                        <li><i class="fas fa-phone"></i> (021) 1234-5678</li>
                        <li><i class="fas fa-envelope"></i> info@estehlegenda.com</li>
                        <li><i class="fas fa-clock"></i> Buka setiap hari 08:00 - 22:00</li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?= date('Y') ?> Es Teh Legenda. All rights reserved. Dibuat dengan <span class="love">❤️</span> untuk pecinta es teh.</p>
            </div>
        </div>
    </footer>

    <script>
        // Mobile Navigation
        const hamburger = document.querySelector('.hamburger');
        const navLinks = document.querySelector('.nav-links');

        if (hamburger && navLinks) {
            hamburger.addEventListener('click', () => {
                const expanded = hamburger.getAttribute('aria-expanded') === 'true';
                hamburger.setAttribute('aria-expanded', !expanded);
                hamburger.classList.toggle('open');
                navLinks.classList.toggle('open');
                
                // Close menu saat klik link di mobile
                if (!expanded) {
                    document.querySelectorAll('.nav-links a').forEach(link => {
                        link.addEventListener('click', () => {
                            hamburger.setAttribute('aria-expanded', 'false');
                            hamburger.classList.remove('open');
                            navLinks.classList.remove('open');
                        });
                    });
                }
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
            }
        });

        // Header scroll effect
        const header = document.getElementById('header');
        window.addEventListener('scroll', () => {
            if (window.scrollY > 100) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
        });

        // Filter functionality
        document.querySelectorAll('.filter-btn').forEach(button => {
            button.addEventListener('click', function() {
                const filter = this.getAttribute('data-filter');
                const search = document.getElementById('searchInput').value;
                
                // Update URL dengan parameter filter
                const url = new URL(window.location);
                url.searchParams.set('filter', filter);
                if (search) {
                    url.searchParams.set('search', search);
                } else {
                    url.searchParams.delete('search');
                }
                
                window.location.href = url.toString();
            });
        });

        // Search functionality
        const searchInput = document.getElementById('searchInput');
        let searchTimeout;
        
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                const filter = document.querySelector('.filter-btn.active')?.getAttribute('data-filter') || 'all';
                const search = this.value;
                
                const url = new URL(window.location);
                url.searchParams.set('search', search);
                url.searchParams.set('filter', filter);
                
                window.location.href = url.toString();
            }, 500);
        });

        // Enter key untuk search
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                const filter = document.querySelector('.filter-btn.active')?.getAttribute('data-filter') || 'all';
                const search = this.value;
                
                const url = new URL(window.location);
                url.searchParams.set('search', search);
                url.searchParams.set('filter', filter);
                
                window.location.href = url.toString();
            }
        });

        // Auto-hide messages after 5 seconds
        setTimeout(() => {
            const messages = document.querySelectorAll('.message');
            messages.forEach(message => {
                message.style.opacity = '0';
                message.style.transform = 'translateY(-20px)';
                setTimeout(() => message.remove(), 500);
            });
        }, 5000);

        // Real-time notification pulse
        function pulseNotification() {
            const notifications = document.querySelectorAll('.pulse-notification');
            if (notifications.length > 0) {
                setInterval(() => {
                    notifications.forEach(notification => {
                        notification.style.animation = 'none';
                        setTimeout(() => {
                            notification.style.animation = 'pulse 2s infinite';
                        }, 10);
                    });
                }, 4000);
            }
        }
        pulseNotification();

        console.log('Orders page loaded successfully! Total orders: <?= count($filteredOrders) ?>');
        console.log('Filter: <?= $filter ?>, Search: <?= $search ?>');
        console.log('User ID: <?= $user_id ?>, Email: <?= $user_email ?>');
    </script>
</body>
</html>