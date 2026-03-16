<?php
session_start();
include '../db.php'; 

$current_branch = $_SESSION['branch_id'];
$request_id = (int)$_GET['id'];

if ($request_id > 0) {
    $conn->begin_transaction();

    try {
        $sql = "SELECT product_id, quantity FROM stock_request_items WHERE request_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $request_id);
        $stmt->execute();
        $items_result = $stmt->get_result(); 

        while ($item = $items_result->fetch_assoc()) {
            $p_id = $item['product_id'];
            $qty = $item['quantity'];

            $check = $conn->prepare("SELECT id FROM branch_product WHERE id_prod = ? AND branch_id = ?");
            $check->bind_param("ii", $p_id, $current_branch);
            $check->execute();
            $exists = $check->get_result()->num_rows > 0;

            if ($exists) {
                $update = $conn->prepare("UPDATE branch_product SET quantity = quantity + ?, last_updated = NOW() WHERE id_prod = ? AND branch_id = ?");
                $update->bind_param("iii", $qty, $p_id, $current_branch);
                $update->execute();
            } else {
                // Fetch from ADMIN table (tbl_product)
                // Note: using 'name' as you specified for Admin table
                $master_sql = "SELECT name, id_category, price, expiration, lp_tier FROM product WHERE id_prod = ?";
                $master_stmt = $conn->prepare($master_sql);
                $master_stmt->bind_param("i", $p_id);
                $master_stmt->execute();
                $master_data = $master_stmt->get_result()->fetch_assoc();

                if ($master_data) {
                    // Insert into BRANCH table (branch_product)
                    $insert = $conn->prepare("INSERT INTO branch_product 
                        (id_prod, branch_id, product_name, id_category, price, quantity, expiration, lp_tier, last_updated) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                    
                    // Column mapping:
                    // id_prod (i), branch_id (i), product_name (s), id_category (i), price (d), quantity (i), expiration (s), lp_tier (s)
                    // The string for bind_param should be: "iisidiss"
                    $types = "iisidiss"; 
                    
                    $insert->bind_param($types, 
                        $p_id,                         // id_prod
                        $current_branch,               // branch_id
                        $master_data['name'],          // product_name (from admin 'name')
                        $master_data['id_category'],   // id_category
                        $master_data['price'],         // price
                        $qty,                          // quantity
                        $master_data['expiration'],    // expiration
                        $master_data['lp_tier']        // lp_tier
                    );
                    $insert->execute();
                }
            }
        }

        $done = $conn->prepare("UPDATE stock_requests SET status = 'completed', completed_at = NOW() WHERE id = ?");
        $done->bind_param("i", $request_id);
        $done->execute();

        $conn->commit();
        header("Location: branch_stock.php?msg=Success");
        exit();
        
    } catch (Exception $e) {
        $conn->rollback();
        echo "Error: " . $e->getMessage();
    }
}