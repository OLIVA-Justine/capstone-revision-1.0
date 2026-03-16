<?php
include "db.php";

// 1. Get the ID of the product
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    // 2. Check if the user is assigning a TIER (T1 or T2)
    if (isset($_GET['tier'])) {
        $tier = $_GET['tier'];
        
        // When moving to a tier, we also activate the LP flag
        $sql = "UPDATE product SET 
                lp_tier = ?, 
                lp_active = 1 
                WHERE id_prod = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $tier, $id);
        $stmt->execute();
    } 
    
    // 3. Check if the user is changing the STATUS (Expired, Sold, etc.)
    elseif (isset($_GET['status'])) {
        $status = $_GET['status'];
        
        // When marking as Expired or Sold, we usually turn OFF the LP flag
        $sql = "UPDATE product SET 
                status = ?, 
                lp_active = 0 
                WHERE id_prod = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $status, $id);
        $stmt->execute();
    }
}

// 4. Redirect back to the page they came from
// This detects if they were on stock.php or the LP page
$referrer = $_SERVER['HTTP_REFERER'] ?? 'stock.php';
header("Location: " . $referrer);
exit();
?>