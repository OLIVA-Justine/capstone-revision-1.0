<?php
session_start();
include 'db.php';

// Check if ID is provided
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];

    // Start a transaction to ensure both deletions happen or none at all
    $conn->begin_transaction();

    try {
        // 1. Delete the items associated with this request first
        $delete_items = $conn->prepare("DELETE FROM stock_request_items WHERE request_id = ?");
        $delete_items->bind_param("i", $id);
        $delete_items->execute();

        // 2. Delete the main request
        $delete_main = $conn->prepare("DELETE FROM stock_requests WHERE id = ?");
        $delete_main->bind_param("i", $id);
        $delete_main->execute();

        // 3. Commit changes
        $conn->commit();
        
        header("Location: request.php?msg=Request deleted successfully");
        exit();

    } catch (Exception $e) {
        // Rollback if something goes wrong
        $conn->rollback();
        header("Location: request.php?msg=Error deleting request: " . $e->getMessage());
        exit();
    }
} else {
    header("Location: request.php?msg=No ID provided");
    exit();
}