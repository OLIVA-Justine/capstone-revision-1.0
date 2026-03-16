<?php 
// Start session only if none is active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Prevent browser caching (so back button won't reopen protected pages)
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// Check authentication and role
if (!isset($_SESSION['username']) || $_SESSION['position'] !== 'admin') {
    header('Location: login.php');
    exit();
}
?>
