<?php
include "../db.php";
require '../cache.php';


// LOGIC:
// T1: Expiry <= 10 days AND Qty >= 1
// T2: Expiry <= 30 days AND Qty >= 1

// Reset status for items that no longer meet criteria (Optional, but keeps data clean)
$conn->query("UPDATE branch_product SET lp_tier = NULL, lp_active = 0 WHERE expiration > DATE_ADD(CURDATE(), INTERVAL 30 DAY)");

// Rule 1: Apply T1
$sqlT1 = "UPDATE branch_product 
          SET lp_tier = 'T1', lp_active = 1 
          WHERE expiration IS NOT NULL 
          AND DATEDIFF(expiration, CURDATE()) <= 10 
          AND DATEDIFF(expiration, CURDATE()) >= 0
          AND quantity >= 1"; // Set to 1 for testing

// Rule 2: Apply T2 (Only if not already T1)
$sqlT2 = "UPDATE branch_product 
          SET lp_tier = 'T2', lp_active = 1 
          WHERE (lp_tier IS NULL OR lp_tier = '')
          AND expiration IS NOT NULL 
          AND DATEDIFF(expiration, CURDATE()) <= 30 
          AND DATEDIFF(expiration, CURDATE()) > 10
          AND quantity >= 1"; // Set to 1 for testing

$conn->query($sqlT1);
$updatedT1 = $conn->affected_rows;

$conn->query($sqlT2);
$updatedT2 = $conn->affected_rows;

$total = $updatedT1 + $updatedT2;


// Redirect back with the count
header("Location: branch_stock.php?audit_complete=" . $total);
exit();
?>