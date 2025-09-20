<?php
session_start();
require_once('../config/config.php');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if user is logged in
if (isset($_SESSION['user_id'])) {
    // Unset all of the session variables
    $_SESSION = array();

    // Destroy the session
    session_destroy();

    // Redirect to login page
    header('Location: login.php');
    exit();
} else {
    // If user is not logged in, redirect to login page
    header('Location: login.php');
    exit();
}
?>
