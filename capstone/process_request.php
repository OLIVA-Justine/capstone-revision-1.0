<?php
session_start();
include 'db.php';

$admin_id = $_SESSION['user_id'] ?? 0; 

if (isset($_GET['id']) && isset($_GET['action'])) {
    $id = (int)$_GET['id'];
    $action = $_GET['action'];
    $now = date('Y-m-d H:i:s');

    if ($action === 'approve') {
        $sql = "UPDATE stock_requests SET status = 'approved', approved_by = ?, approved_at = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isi", $admin_id, $now, $id);
        $stmt->execute();
    } 
    elseif ($action === 'reject') {
        $reason = $_GET['reason'] ?? 'No reason provided.';
        $sql = "UPDATE stock_requests SET status = 'rejected', rejected_reason = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $reason, $id);
        $stmt->execute();
    }
    // --- NEW DELIVER LOGIC ---
    elseif ($action === 'deliver') {
        $conn->begin_transaction();
        try {
            // 1. Get items to deduct
            $item_query = "SELECT product_id, quantity FROM stock_request_items WHERE request_id = ?";
            $stmt_items = $conn->prepare($item_query);
            $stmt_items->bind_param("i", $id);
            $stmt_items->execute();
            $items = $stmt_items->get_result();

            while ($item = $items->fetch_assoc()) {
                $p_id = $item['product_id'];
                $qty = $item['quantity'];
                // 2. Deduct from your 'product' table
                $update_stock = $conn->prepare("UPDATE product SET quantity = quantity - ? WHERE id_prod = ?");
                $update_stock->bind_param("ii", $qty, $p_id);
                $update_stock->execute();
            }

            // 3. Inside process_request.php under the 'deliver' action:
            $status_stmt = $conn->prepare("UPDATE stock_requests SET status = 'shipped' WHERE id = ?");
            $status_stmt->bind_param("i", $id);
            $status_stmt->execute();

            $conn->commit();
            $action = "deliver"; // For the success message
        } catch (Exception $e) {
            $conn->rollback();
            die("Error: " . $e->getMessage());
        }
    }
    

    header("Location: request.php?msg=Request " . ucfirst($action) . "ed successfully");
    exit();
}