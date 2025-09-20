<?php
session_start();
include('config/config.php');

$cartCount = isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'qty')) : 0;
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $_SESSION['user_name'] ?? '';

$productsQuery = mysqli_query($conn, "SELECT id, nama_produk, deskripsi, harga, gambar, stok FROM products ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" />
<title>EsTehLegenda - Premium Bubble Tea & Es Teh Berkualitas</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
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
    --background-gradient: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
    --card-bg: rgba(255, 255, 255, 0.92);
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
    color: var(--text-color);
    line-height: 1.6;
    overflow-x: hidden;
    background: var(--background-gradient);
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
    background: rgba(26, 93, 26, 0.95);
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
/* Logo text with animated colors */
.logo-text {
    font-size: 24px;
    font-weight: 700;
    color: var(--white);
    display: flex;
    gap: 6px;
    user-select: none;
}
/* Animasi warna untuk tiap kata */
.logo-text span {
    display: inline-block;
    animation-duration: 3s;
    animation-iteration-count: infinite;
    animation-direction: alternate;
    transition: color 0.3s ease;
}
/* Es - warna orange animasi */
.logo-text .es {
    color: #FF9F1C;
    animation-name: colorPulseOrange;
}
/* Teh - warna hijau animasi */
.logo-text .teh {
    color: #2E8B57;
    animation-name: colorPulseGreen;
}
/* Legenda - warna hijau animasi (sama dengan Teh) */
.logo-text .legenda {
    color: #2E8B57;
    animation-name: colorPulseGreen;
}
/* Keyframes animasi warna */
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
/* Hover effect untuk interaksi UI */
.logo-text span:hover {
    filter: brightness(1.2);
    cursor: default;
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
.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 14px 32px;
    border-radius: 50px;
    text-decoration: none;
    font-weight: 600;
    transition: var(--transition);
    border: none;
    cursor: pointer;
    font-family: 'Poppins', sans-serif;
}
.btn-primary {
    background: var(--primary-color);
    color: var(--white);
    box-shadow: 0 4px 15px rgba(46, 139, 87, 0.4);
}
.btn-primary:hover {
    background: var(--primary-dark);
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(46, 139, 87, 0.5);
}
.btn-accent {
    background: var(--accent-color);
    color: var(--white);
    box-shadow: 0 4px 15px rgba(255, 159, 28, 0.4);
}
.btn-accent:hover {
    background: var(--accent-dark);
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(255, 159, 28, 0.5);
}
.btn-outline {
    background: transparent;
    color: var(--white);
    border: 2px solid var(--white);
}
.btn-outline:hover {
    background: var(--white);
    color: var(--primary-color);
}
/* Login/Profile button in header */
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
/* Hamburger menu button */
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
/* Hero Section */
.hero {
    padding: 160px 0 100px;
    background: linear-gradient(135deg, rgba(46, 139, 87, 0.85) 0%, rgba(106, 90, 205, 0.85) 100%), url('assets/img/hero-bg.jpg');
    background-size: cover;
    background-position: center;
    color: var(--white);
    position: relative;
    overflow: hidden;
    text-align: left;
}
.hero-content {
    max-width: 650px;
    position: relative;
    z-index: 2;
}
.hero-title {
    font-size: 3.5rem;
    margin-bottom: 20px;
    animation: fadeInUp 1s ease;
}
.hero-subtitle {
    font-size: 1.25rem;
    margin-bottom: 40px;
    opacity: 0.9;
    animation: fadeInUp 1s ease 0.2s;
    animation-fill-mode: both;
}
.hero-buttons {
    display: flex;
    gap: 15px;
    animation: fadeInUp 1s ease 0.4s;
    animation-fill-mode: both;
}
/* Products Section */
.products {
    padding: 100px 0;
    background: linear-gradient(to bottom, #f5f7fa 0%, #e4e8f0 100%);
}
.section-title {
    text-align: center;
    margin-bottom: 60px;
    position: relative;
}
.section-title h2 {
    font-size: 2.5rem;
    color: var(--primary-color);
    margin-bottom: 15px;
}
.section-title p {
    color: var(--text-light);
    max-width: 600px;
    margin: 0 auto;
}
.section-title:after {
    content: '';
    position: absolute;
    bottom: -20px;
    left: 50%;
    transform: translateX(-50%);
    width: 80px;
    height: 4px;
    background: var(--primary-color);
    border-radius: 2px;
}
/* Marquee wrapper and animation */
.product-marquee-wrapper {
    overflow: hidden;
    width: 100%;
    position: relative;
    padding: 20px 0;
    cursor: grab;
}
.product-marquee-wrapper:active {
    cursor: grabbing;
}
.product-marquee {
    display: flex;
    gap: 30px;
    animation: marqueeScrollRight 30s linear infinite;
    will-change: transform;
}
.product-card {
    min-width: 280px;
    flex-shrink: 0;
    background: var(--card-bg);
    border-radius: 15px;
    overflow: hidden;
    box-shadow: var(--shadow);
    border-top: 4px solid var(--primary-color);
    display: flex;
    flex-direction: column;
    transition: var(--transition);
    position: relative;
    cursor: pointer;
    will-change: transform;
    z-index: 0;
}
.product-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
}
/* Efek membesar saat klik */
.product-card.active {
    transform: scale(1.1);
    z-index: 10;
    box-shadow: 0 20px 40px rgba(0,0,0,0.25);
}
.product-badge {
    position: absolute;
    top: 15px;
    left: 15px;
    background: var(--accent-color);
    color: var(--white);
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    z-index: 2;
    box-shadow: 0 4px 10px rgba(255, 159, 28, 0.4);
}
.product-image {
    height: 220px;
    background: linear-gradient(45deg, var(--primary-light), var(--primary-color));
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    overflow: hidden;
}
.product-image img {
    max-width: 80%;
    max-height: 80%;
    object-fit: contain;
    transition: var(--transition);
}
.product-card:hover .product-image img {
    transform: scale(1.1);
}
.product-info {
    padding: 25px;
    flex-grow: 1;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}
.product-title {
    font-size: 1.25rem;
    margin-bottom: 10px;
    color: var(--text-color);
}
.product-description {
    color: var(--text-light);
    font-size: 0.9rem;
    margin-bottom: 15px;
    flex-grow: 1;
}
.product-price {
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--primary-color);
    margin-bottom: 20px;
}
@keyframes marqueeScrollRight {
    0% {
        transform: translateX(-50%);
    }
    100% {
        transform: translateX(0);
    }
}
/* Step-by-step Cara Memesan */
.order-steps {
    padding: 80px 0;
    background: linear-gradient(to bottom, #e4e8f0 0%, #d5dbe8 100%);
    position: relative;
    overflow: hidden;
}
.order-steps::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%232E8B57" fill-opacity="0.05" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,112C672,96,768,96,864,112C960,128,1056,160,1152,160C1248,160,1344,128,1392,112L1440,96L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>') top/cover no-repeat;
    z-index: 0;
}
.steps-container {
    position: relative;
    z-index: 1;
}
.steps-wrapper {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 30px;
    max-width: 1000px;
    margin: 0 auto;
}
.step {
    flex: 1 1 220px;
    background: var(--white);
    border-radius: 15px;
    padding: 30px;
    box-shadow: var(--shadow);
    text-align: center;
    transition: var(--transition);
    position: relative;
    overflow: hidden;
    opacity: 0;
    transform: translateY(30px);
}
.step::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 5px;
    background: var(--primary-color);
    transform: scaleX(0);
    transform-origin: left;
    transition: transform 0.5s ease;
}
.step:hover {
    transform: translateY(-10px);
    box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
}
.step:hover::before {
    transform: scaleX(1);
}
.step-icon {
    font-size: 50px;
    color: var(--primary-color);
    margin-bottom: 20px;
    transition: var(--transition);
}
.step:hover .step-icon {
    transform: scale(1.1);
    color: var(--accent-color);
}
.step-number {
    position: absolute;
    top: 15px;
    right: 15px;
    width: 30px;
    height: 30px;
    background: var(--primary-color);
    color: var(--white);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 14px;
}
.step h3 {
    margin-bottom: 15px;
    color: var(--primary-color);
    font-size: 1.3rem;
}
.step p {
    color: var(--text-light);
    font-size: 0.95rem;
    line-height: 1.6;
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
/* Splash Screen Styles */
#splash-screen {
    position: fixed;
    inset: 0;
    background-color: var(--primary-color);
    color: var(--white);
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    z-index: 2000;
    font-family: 'Playfair Display', serif;
    font-size: 2rem;
    text-align: center;
    padding: 20px;
    user-select: none;
    overflow: hidden;
}
#splash-screen .splash-text {
    display: flex;
    gap: 0.3rem;
    font-weight: 700;
    animation: fadeInScale 2s ease forwards;
}
#splash-screen .splash-text span {
    position: relative;
    display: inline-block;
    color: var(--white);
    text-shadow:
        0 0 5px rgba(255, 255, 255, 0.7),
        0 0 10px rgba(255, 255, 255, 0.5);
    animation: colorPulse 3s ease-in-out infinite alternate;
}
#splash-screen .splash-text span.es {
    color: #FF9F1C;
    text-shadow:
        0 0 8px #FF9F1C,
        0 0 15px #FF9F1C;
    animation-delay: 0s;
}
#splash-screen .splash-text span.teh {
    color: #A3D9A5;
    text-shadow:
        0 0 8px #A3D9A5,
        0 0 15px #A3D9A5;
    animation-delay: 1s;
}
#splash-screen .splash-text span.legenda {
    color: #D0E8D0;
    text-shadow:
        0 0 8px #D0E8D0,
        0 0 15px #D0E8D0;
    animation-delay: 2s;
}
@keyframes fadeInScale {
    0% {
        opacity: 0;
        transform: scale(0.8);
    }
    100% {
        opacity: 1;
        transform: scale(1);
    }
}
@keyframes colorPulse {
    0% {
        filter: brightness(1);
    }
    50% {
        filter: brightness(1.3);
    }
    100% {
        filter: brightness(1);
    }
}
/* Responsive */
@media (max-width: 992px) {
    .hero-title {
        font-size: 2.8rem;
    }
    .footer-container {
        grid-template-columns: repeat(2, 1fr);
    }
    .steps-wrapper {
        gap: 20px;
    }
    .step {
        flex: 1 1 45%;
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
    .hero {
        padding: 180px 15px 80px;
        text-align: center;
    }
    .hero-content {
        margin: 0 auto;
    }
    .hero-buttons {
        justify-content: center;
        flex-wrap: wrap;
    }
    .footer-container {
        grid-template-columns: 1fr;
        text-align: center;
    }
    .newsletter-form {
        align-items: center;
    }
    .newsletter-input {
        width: 100%;
        max-width: 300px;
    }
    .hamburger {
        display: flex;
    }
    .steps-wrapper {
        flex-direction: column;
    }
    .step {
        flex: 1 1 100%;
    }
}
@media (max-width: 576px) {
    .hero-title {
        font-size: 2.2rem;
    }
    .section-title h2 {
        font-size: 2rem;
    }
    .product-actions {
        flex-direction: column;
        align-items: stretch;
    }
    .quantity-selector {
        margin-bottom: 10px;
    }
    .btn {
        width: 100%;
        padding: 12px 0;
    }
    .step {
        padding: 20px;
    }
    .step-icon {
        font-size: 40px;
    }
    body {
        font-size: 14px;
    }
    .container {
        width: 95%;
        padding: 0 10px;
    }
    header .navbar {
        padding: 10px 0;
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
    .cart-icon {
        width: 38px;
        height: 38px;
        margin-left: 10px;
    }
    .cart-count {
        font-size: 10px;
        width: 18px;
        height: 18px;
        top: -4px;
        right: -4px;
    }
    .hero-subtitle {
        font-size: 1rem;
        margin-bottom: 30px;
    }
    .hero-buttons .btn {
        padding: 10px 24px;
        font-size: 0.9rem;
    }
    .product-card {
        min-width: 220px;
    }
    .product-image {
        height: 180px;
    }
    .product-title {
        font-size: 1.1rem;
    }
    .product-description {
        font-size: 0.8rem;
        margin-bottom: 10px;
    }
    .product-price {
        font-size: 1.2rem;
        margin-bottom: 15px;
    }
    .footer-col h3 {
        font-size: 1.2rem;
        margin-bottom: 20px;
    }
    .footer-links li {
        margin-bottom: 8px;
    }
    .footer-social a {
        width: 35px;
        height: 35px;
        font-size: 14px;
    }
    .newsletter-input {
        font-size: 0.9rem;
        padding: 10px 12px;
    }
    .btn-login-header,
    .btn-profile-header {
        margin-left: 10px;
        padding: 6px 14px;
        font-size: 0.9rem;
    }
    #splash-screen {
        font-size: 1.2rem !important;
        padding: 10px !important;
    }
    #splash-screen .splash-text {
        gap: 0.15rem !important;
        font-weight: 600 !important;
    }
    #splash-screen .splash-text span {
        font-size: 1.2rem !important;
    }
}
/* Promo Banner di kanan bawah, fixed dan diam saat scroll */
#promo-banner {
    position: fixed;
    bottom: 30px;
    right: 30px;
    background: linear-gradient(90deg, #FF9F1C, #FFB84D);
    color: white;
    padding: 15px 25px;
    border-radius: 50px;
    box-shadow: 0 8px 20px rgba(255, 159, 28, 0.6);
    font-weight: 700;
    font-size: 1.1rem;
    display: flex;
    align-items: center;
    gap: 12px;
    z-index: 1500;
    opacity: 0;
    pointer-events: none;
    user-select: none;
    transition: opacity 0.5s ease;
}
#promo-banner.show {
    opacity: 1;
    pointer-events: auto;
}
.promo-content {
    display: flex;
    align-items: center;
    gap: 10px;
}
.promo-icon {
    font-size: 1.5rem;
    animation: pulseGlow 2.5s infinite alternate;
    color: #fff;
}
@keyframes pulseGlow {
    0% {
        text-shadow: 0 0 5px #fff, 0 0 10px #fff;
        color: #fff;
    }
    50% {
        text-shadow: 0 0 15px #fff, 0 0 30px #fff;
        color: #fff;
    }
    100% {
        text-shadow: 0 0 5px #fff, 0 0 10px #fff;
        color: #fff;
    }
}
@media (max-width: 576px) {
    #promo-banner {
        bottom: 20px;
        right: 20px;
        font-size: 0.9rem;
        padding: 12px 20px;
        border-radius: 30px;
        width: auto;
    }
    .promo-icon {
        font-size: 1.2rem;
    }
}
</style>
</head>
<body>
<!-- Splash Screen -->
<div id="splash-screen" aria-live="polite" aria-label="Selamat datang di web Es Teh Legenda">
    <div class="splash-text" aria-label="Selamat datang di Es Teh Legenda">
        Selamat Datang di<br />
        <span class="es">Es</span> 
        <span class="teh">Teh</span> 
        <span class="legenda">Legenda</span>
    </div>
</div>

<!-- Header & Navigation -->
<header id="header">
    <div class="container">
        <nav class="navbar" role="navigation" aria-label="Primary Navigation">
            <a href="index.php" class="logo" aria-label="Beranda TehSegar">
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
                <li role="none"><a href="index.php" role="menuitem" tabindex="0" class="active">Beranda</a></li>
                <li role="none"><a href="pages/menu.php" role="menuitem" tabindex="0">Menu</a></li>
                <li role="none"><a href="pages/contact.php" role="menuitem" tabindex="0">Kontak</a></li>
                <?php if (!$isLoggedIn): ?>
                    <li role="none">
                        <a href="pages/login.php" class="btn-login-header" role="button" tabindex="0" aria-label="Login ke akun">
                            <i class="fas fa-sign-in-alt" style="margin-right: 6px;"></i> Login
                        </a>
                    </li>
                <?php else: ?>
                    <li role="none">
                        <a href="pages/akun.php" class="btn-profile-header" role="button" tabindex="0" aria-label="Profil pengguna">
                            <i class="fas fa-user-circle" style="margin-right: 6px;"></i> Profile
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
            
            <div class="header-actions">
                <a href="pages/cart.php" class="cart-icon" aria-label="Keranjang Belanja" role="button" tabindex="0">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="cart-count"><?= $cartCount ?></span>
                </a>
            </div>
        </nav>
    </div>
</header>

<!-- Promo Banner -->
<div id="promo-banner" role="region" aria-live="polite" aria-label="Promo spesial hari Jumat" tabindex="0">
    <div class="promo-content">
        <span class="promo-icon" aria-hidden="true"><i class="fas fa-gift"></i></span>
        <strong>Promo Jumat Spesial!</strong> Beli 3 varian Es Teh apapun, <span>Gratis 1 Es Teh Original</span> 🎉
    </div>
</div>

<!-- Hero Section -->
<section class="hero" id="home">
    <div class="container">
        <div class="hero-content">
            <h1 class="hero-title">Rasa Autentik, Kesegaran Setiap Tegukan</h1>
            <p class="hero-subtitle">Nikmati cita rasa teh premium berkualitas tinggi dengan racikan spesial kami untuk pengalaman minum teh yang tak terlupakan.</p>
            <div class="hero-buttons">
                <a href="pages/menu.php" class="btn btn-accent">Beli Sekarang</a>
                <a href="pages/about.php" class="btn btn-outline">Pelajari Lebih Lanjut</a>
            </div>
        </div>
    </div>
</section>

<!-- Products Section with marquee -->
<section class="products" id="products">
    <div class="container">
        <div class="section-title">
            <h2>Menu Andalan Kami</h2>
            <p>Nikmati berbagai pilihan bubble tea dan es teh premium dengan rasa yang autentik dan menyegarkan</p>
        </div>

        <div class="product-marquee-wrapper" aria-label="Daftar produk berjalan">
            <div class="product-marquee">
                <?php
                $products = [];
                if ($productsQuery && mysqli_num_rows($productsQuery) > 0) {
                    while ($product = mysqli_fetch_assoc($productsQuery)) {
                        $products[] = $product;
                    }
                    $productsLoop = array_merge($products, $products);
                    foreach ($productsLoop as $product):
                ?>
                <div class="product-card" aria-label="<?= htmlspecialchars($product['nama_produk']) ?>">
                    <?php if ((int)$product['stok'] > 10): ?>
                        <div class="product-badge">Terlaris</div>
                    <?php elseif ((int)$product['stok'] <= 3 && (int)$product['stok'] > 0): ?>
                        <div class="product-badge">Hampir Habis</div>
                    <?php endif; ?>
                    
                    <div class="product-image">
                        <img src="assets/img/<?= htmlspecialchars($product['gambar']) ?>" 
                             alt="<?= htmlspecialchars($product['nama_produk']) ?>" 
                             onerror="this.src='https://placehold.co/600x400?text=Gambar+Tidak+Tersedia'" 
                             loading="lazy" />
                    </div>
                    
                    <div class="product-info">
                        <h3 class="product-title"><?= htmlspecialchars($product['nama_produk']) ?></h3>
                        <p class="product-description"><?= nl2br(htmlspecialchars($product['deskripsi'])) ?></p>
                        <div class="product-price">Rp <?= number_format($product['harga'], 0, ',', '.') ?></div>
                    </div>
                </div>
                <?php
                    endforeach;
                } else {
                ?>
                <p class="text-center" style="color: var(--text-light);">
                    Belum ada produk yang tersedia.
                </p>
                <?php } ?>
            </div>
        </div>
    </div>
</section>

<!-- Step-by-step Cara Memesan -->
<section class="order-steps" aria-label="Cara Memesan">
    <div class="container steps-container">
        <div class="section-title">
            <h2>Cara Memesan</h2>
            <p>Ikuti langkah mudah berikut untuk memesan minuman favorit Anda</p>
        </div>
        
        <div class="steps-wrapper">
            <div class="step" id="step1">
                <div class="step-number">1</div>
                <div class="step-icon">
                    <i class="fasfa-search"></i>
                </div>
                <h3>Pilih Produk</h3>
                <p>Pilih minuman favorit Anda dari menu kami yang lengkap dan segar.</p>
            </div>
            
            <div class="step" id="step2">
                <div class="step-number">2</div>
                <div class="step-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <h3>Tambah ke Keranjang</h3>
                <p>Tambahkan produk ke keranjang belanja Anda dengan jumlah yang diinginkan.</p>
            </div>
            
            <div class="step" id="step3">
                <div class="step-number">3</div>
                <div class="step-icon">
                    <i class="fas fa-credit-card"></i>
                </div>
                <h3>Lakukan Pembayaran</h3>
                <p>Selesaikan pembayaran dengan metode yang tersedia secara mudah dan aman.</p>
            </div>
            
            <div class="step" id="step4">
                <div class="step-number">4</div>
                <div class="step-icon">
                    <i class="fas fa-truck"></i>
                </div>
                <h3>Pesanan Dikirim</h3>
                <p>Pesanan Anda akan segera diproses dan dikirim ke alamat tujuan.</p>
            </div>
        </div>
    </div>
</section>

<!-- About Section -->
<section class="about" style="background: linear-gradient(to right, var(--primary-color) 0%, var(--primary-dark) 100%); color: var(--white); padding: 80px 0;">
    <div class="container">
        <div class="about-content" style="display: flex; align-items: center; gap: 60px; flex-wrap: wrap;">
            <div class="about-image" style="flex: 1; min-width: 280px; position: relative; height: 280px; background: url('assets/img/about.jpg') center/cover no-repeat; border-radius: 15px;">
                <div class="about-image-badge" style="position: absolute; bottom: -20px; right: -20px; background: var(--accent-color); color: var(--white); width: 140px; height: 140px; border-radius: 50%; display: flex; flex-direction: column; align-items: center; justify-content: center; box-shadow: var(--shadow); font-weight: 700; font-size: 1.5rem;">
                    <span style="font-size: 2.5rem; line-height: 1;">100%</span>
                    <span>Alami</span>
                </div>
            </div>
            <div class="about-text" style="flex: 1; min-width: 280px;">
                <h2 style="font-size: 2.5rem; color: var(--white); margin-bottom: 25px;">Cerita Di Balik Kesegaran Teh Kami</h2>
                <p style="margin-bottom: 30px;">TehSegar hadir dengan misi menghadirkan pengalaman minum teh premium yang berbeda. Kami memilih hanya daun teh berkualitas tinggi dan mengolahnya dengan teknik modern yang menjaga cita rasa autentik.</p>
                
                <div class="about-features" style="margin: 30px 0;">
                    <div class="about-feature" style="display: flex; align-items: center; margin-bottom: 15px;">
                        <i class="fas fa-check" style="width: 24px; height: 24px; background: var(--accent-color); color: var(--white); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 15px; font-size: 12px;"></i>
                        <span>Bahan-bahan pilihan berkualitas premium</span>
                    </div>
                    <div class="about-feature" style="display: flex; align-items: center; margin-bottom: 15px;">
                        <i class="fas fa-check" style="width: 24px; height: 24px; background: var(--accent-color); color: var(--white); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 15px; font-size: 12px;"></i>
                        <span>Proses pembuatan yang higienis dan terkontrol</span>
                    </div>
                </div>
                
                <a href="pages/about.php" class="btn btn-accent">Jelajahi Lebih Lanjut</a>
            </div>
        </div>
    </div>
</section>

<!-- Footer -->
<footer>
    <div class="footer-container">
        <div class="footer-col">
            <h3>TehSegar</h3>
            <p>Menghadirkan kesegaran dan keautentikan rasa teh premium dalam setiap sajian untuk menemani hari-hari Anda.</p>
            <div class="footer-social">
                <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                <a href="#" aria-label="WhatsApp"><i class="fab fa-whatsapp"></i></a>
            </div>
        </div>
        
        <div class="footer-col">
            <h3>Produk Kami</h3>
            <ul class="footer-links">
                <li><a href="pages/menu.php">Bubble Tea</a></li>
                <li><a href="pages/menu.php">Green Tea</a></li>
                <li><a href="pages/menu.php">Thai Tea</a></li>
                <li><a href="pages/menu.php">Es Teh Original</a></li>
                <li><a href="pages/menu.php">Minuman Signature</a></li>
            </ul>
        </div>
        
        <div class="footer-col">
            <h3>Link Cepat</h3>
            <ul class="footer-links">
                <li><a href="index.php">Beranda</a></li>
                <li><a href="pages/menu.php">Menu</a></li>
                <li><a href="pages/contact.php">Kontak</a></li>
            </ul>
        </div>
        
        <div class="footer-col">
            <h3>Newsletter</h3>
            <form class="newsletter-form" action="pages/subscribe.php" method="post" aria-label="Form berlangganan newsletter">
                <input type="email" name="email" class="newsletter-input" placeholder="Masukkan email Anda" required aria-required="true" aria-label="Email" />
                <button type="submit" class="btn btn-primary" aria-label="Berlangganan newsletter">Berlangganan</button>
            </form>
        </div>
    </div>
    
    <div class="footer-bottom">
        &copy; <?= date('Y') ?> EsTehLegenda. Semua hak cipta dilindungi.
    </div>
</footer>

<script>
    // Splash screen fade out after 3 seconds
    window.addEventListener('load', () => {
        const splash = document.getElementById('splash-screen');
        setTimeout(() => {
            splash.style.opacity = '0';
            splash.style.pointerEvents = 'none';
            setTimeout(() => splash.remove(), 600);
        }, 3000);
        
        // Animate steps sequentially
        const steps = document.querySelectorAll('.step');
        steps.forEach((step, index) => {
            setTimeout(() => {
                step.style.animation = `fadeInUp 0.6s ease forwards`;
            }, 500 + (index * 300));
        });
    });

    // Hamburger menu toggle
    const hamburger = document.querySelector('.hamburger');
    const navLinks = document.querySelector('.nav-links');

    hamburger.addEventListener('click', () => {
        const expanded = hamburger.getAttribute('aria-expanded') === 'true' || false;
        hamburger.setAttribute('aria-expanded', !expanded);
        hamburger.classList.toggle('open');
        navLinks.classList.toggle('open');
    });

    // Marquee drag to scroll with momentum
    const marqueeWrapper = document.querySelector('.product-marquee-wrapper');
    const marquee = document.querySelector('.product-marquee');
    let isDown = false;
    let startX;
    let scrollLeft;
    let velocity = 0;
    let momentumID;
    let lastX;
    let lastTime;
    let animationPaused = false;

    function pauseAnimation() {
        if (!animationPaused) {
            marquee.style.animationPlayState = 'paused';
            animationPaused = true;
        }
    }

    function resumeAnimation() {
        if (animationPaused) {
            marquee.style.animationPlayState = 'running';
            animationPaused = false;
        }
    }

    marqueeWrapper.addEventListener('mousedown', (e) => {
        isDown = true;
        pauseAnimation();
        marqueeWrapper.classList.add('active');
        startX = e.pageX - marqueeWrapper.offsetLeft;
        scrollLeft = marqueeWrapper.scrollLeft;
        lastX = e.pageX;
        lastTime = Date.now();
        velocity = 0;
        cancelMomentumTracking();
        e.preventDefault();
    });

    marqueeWrapper.addEventListener('mousemove', (e) => {
        if (!isDown) return;
        e.preventDefault();
        const x = e.pageX - marqueeWrapper.offsetLeft;
        const walk = (x - startX) * 2;
        marqueeWrapper.scrollLeft = scrollLeft - walk;

        const now = Date.now();
        const dx = e.pageX - lastX;
        const dt = now - lastTime;
        velocity = dx / dt;
        lastX = e.pageX;
        lastTime = now;
    });

    marqueeWrapper.addEventListener('mouseup', () => {
        if (isDown) {
            isDown = false;
            marqueeWrapper.classList.remove('active');
            beginMomentumTracking();
        }
    });

    marqueeWrapper.addEventListener('mouseleave', () => {
        if (isDown) {
            isDown = false;
            marqueeWrapper.classList.remove('active');
            beginMomentumTracking();
        }
    });

    marqueeWrapper.addEventListener('touchstart', (e) => {
        isDown = true;
        pauseAnimation();
        startX = e.touches[0].pageX - marqueeWrapper.offsetLeft;
        scrollLeft = marqueeWrapper.scrollLeft;
        lastX = e.touches[0].pageX;
        lastTime = Date.now();
        velocity = 0;
        cancelMomentumTracking();
    });

    marqueeWrapper.addEventListener('touchmove', (e) => {
        if (!isDown) return;
        const x = e.touches[0].pageX - marqueeWrapper.offsetLeft;
        const walk = (x - startX) * 2;
        marqueeWrapper.scrollLeft = scrollLeft - walk;

        const now = Date.now();
        const dx = e.touches[0].pageX - lastX;
        const dt = now - lastTime;
        velocity = dx / dt;
        lastX = e.touches[0].pageX;
        lastTime = now;
    });

    marqueeWrapper.addEventListener('touchend', () => {
        isDown = false;
        beginMomentumTracking();
    });

    function beginMomentumTracking() {
        cancelMomentumTracking();
        momentumID = requestAnimationFrame(momentumLoop);
    }

    function cancelMomentumTracking() {
        cancelAnimationFrame(momentumID);
    }

    function momentumLoop() {
        marqueeWrapper.scrollLeft -= velocity * 20;
        velocity *= 0.95;

        if (Math.abs(velocity) > 0.02) {
            momentumID = requestAnimationFrame(momentumLoop);
        } else {
            resumeAnimation();
        }
    }

    // Toggle scale up saat klik produk
    document.querySelectorAll('.product-card').forEach(card => {
        card.addEventListener('click', () => {
            document.querySelectorAll('.product-card.active').forEach(activeCard => {
                if (activeCard !== card) {
                    activeCard.classList.remove('active');
                }
            });
            card.classList.toggle('active');
        });
    });

    // Promo banner hari Jumat di kanan bawah, fixed dan diam saat scroll
    window.addEventListener('load', () => {
        const promoBanner = document.getElementById('promo-banner');
        const today = new Date();
        const day = today.getDay(); // 5 = Jumat

        if (day === 5) { // Jumat
            promoBanner.classList.add('show');
            promoBanner.focus();
            setTimeout(() => {
                promoBanner.classList.remove('show');
            }, 10000);
        }
    });
</script>
</body>
</html>