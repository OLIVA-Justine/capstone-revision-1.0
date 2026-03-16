<?php
// Start session only if none is active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Prevent browser caching
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// Check if user is logged in (any role)
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}
?>
