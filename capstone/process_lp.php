<?php
include "db.php";

if (!isset($_GET['id'], $_GET['action'])) {
    header("Location: expirystock.php");
    exit;
}

$id = (int) $_GET['id'];
$action = trim($_GET['action']);

$allowed_actions = [
    'sold',
    'discount_50',
    'b1t1',
    'clearance',
    'waste'
];

if (!in_array($action, $allowed_actions)) {
    header("Location: expirystock.php");
    exit;
}

/**
 * IMPORTANT:
 * We DO NOT touch lp_active
 * We ONLY update lp_action
 */
$stmt = $conn->prepare("
    UPDATE product
    SET lp_action = ?
    WHERE id_prod = ?
      AND lp_action NOT IN ('sold','waste')
");


$stmt->bind_param("si", $action, $id);
$stmt->execute();
$stmt->close();

header("Location: expirystock.php");
exit;
