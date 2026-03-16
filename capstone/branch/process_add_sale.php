<?php
session_start();
include '../db.php';

// Check if user is logged in
if (!isset($_SESSION['username'])) {
    header('Location: ../login.php');
    exit();
}

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['errors'] = ['Invalid request method'];
    header('Location: branch-sales.php');
    exit();
}

// Get branch_id from session
$branch_id = $_SESSION['branch_id'] ?? 1;

// Get and sanitize form inputs
$customer_name = trim($_POST['customer_name'] ?? '');
$payment_method = trim($_POST['payment_method'] ?? '');
$products = $_POST['products'] ?? [];
$quantities = $_POST['quantities'] ?? [];

// Validation
$errors = [];

if (empty($payment_method) || !in_array($payment_method, ['cash', 'gcash', 'credit_card', 'debit_card'])) {
    $errors[] = "Valid payment method is required";
}

if (empty($products) || empty($quantities)) {
    $errors[] = "At least one product must be selected";
}

if (count($products) !== count($quantities)) {
    $errors[] = "Product and quantity mismatch";
}

// Check for empty products or invalid quantities
foreach ($products as $index => $product_id) {
    if (empty($product_id)) {
        $errors[] = "Product selection cannot be empty";
        break;
    }
    if (!isset($quantities[$index]) || $quantities[$index] <= 0) {
        $errors[] = "All quantities must be greater than 0";
        break;
    }
}

// If validation fails, redirect back with errors
if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    $_SESSION['form_data'] = $_POST;
    header('Location: branch-sales.php');
    exit();
}

// Start transaction
$conn->begin_transaction();

try {
    // Generate unique sale_id
    $year = date('Y');
    
    $sql_last = "SELECT sale_id FROM sales 
                 WHERE sale_id LIKE 'SALE-$year-%' 
                 ORDER BY id DESC LIMIT 1";
    $result_last = $conn->query($sql_last);
    
    if ($result_last && $result_last->num_rows > 0) {
        $last_sale = $result_last->fetch_assoc();
        $last_number = (int) substr($last_sale['sale_id'], -6);
        $new_number = $last_number + 1;
    } else {
        $new_number = 1;
    }
    
    $sale_id = 'SALE-' . $year . '-' . str_pad($new_number, 6, '0', STR_PAD_LEFT);
    
    // Calculate total amount and prepare sale items
    $total_amount = 0;
    $sale_items = [];
    
    foreach ($products as $index => $product_id) {
        $qty = (int)$quantities[$index];
        
        // Get product info from branch_product - CHECK BRANCH_ID TOO!
        $stmt_product = $conn->prepare("
            SELECT id_prod, product_name, price, quantity 
            FROM branch_product 
            WHERE id_prod = ? AND branch_id = ?
        ");
        $stmt_product->bind_param("ii", $product_id, $branch_id);
        $stmt_product->execute();
        $product_result = $stmt_product->get_result();
        
        if ($product_result->num_rows === 0) {
            throw new Exception("Product with ID $product_id not found or doesn't belong to your branch");
        }
        
        $product = $product_result->fetch_assoc();
        
        // Check if enough stock
        if ($product['quantity'] < $qty) {
            throw new Exception("Insufficient stock for product: " . $product['name'] . ". Available: " . $product['quantity']);
        }
        
        $unit_price = (float)$product['price'];
        $item_total = $qty * $unit_price;
        $total_amount += $item_total;
        
        $sale_items[] = [
            'product_id' => $product['id_prod'],
            'product_name' => $product['product_name'],
            'quantity' => $qty,
            'unit_price' => $unit_price
        ];
        
        $stmt_product->close();
    }
    
    // Insert into sales table
    $stmt_sale = $conn->prepare("
        INSERT INTO sales 
        (sale_id, branch_id, customer_name, total_amount, payment_method, sale_date) 
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    
    $stmt_sale->bind_param(
        "sisds", 
        $sale_id, 
        $branch_id, 
        $customer_name, 
        $total_amount, 
        $payment_method
    );
    
    if (!$stmt_sale->execute()) {
        throw new Exception("Failed to create sale: " . $stmt_sale->error);
    }
    
    $sale_db_id = $conn->insert_id;
    $stmt_sale->close();
    
    // Insert sale items and update stock
    $stmt_items = $conn->prepare("
        INSERT INTO sale_items 
        (sale_id, product_id, product_name, quantity, unit_price) 
        VALUES (?, ?, ?, ?, ?)
    ");
    
    $stmt_update_stock = $conn->prepare("
        UPDATE branch_product 
        SET quantity = quantity - ? 
        WHERE id_prod = ? AND branch_id = ?
    ");
    
    foreach ($sale_items as $item) {
        // Insert sale item
        $stmt_items->bind_param(
            "iisid",
            $sale_db_id,
            $item['product_id'],
            $item['product_name'],
            $item['quantity'],
            $item['unit_price']
        );
        
        if (!$stmt_items->execute()) {
            throw new Exception("Failed to add sale item: " . $stmt_items->error);
        }
        
        // Update stock - ONLY FOR THIS BRANCH
        $stmt_update_stock->bind_param("iii", $item['quantity'], $item['product_id'], $branch_id);
        
        if (!$stmt_update_stock->execute()) {
            throw new Exception("Failed to update stock for product ID: " . $item['product_id']);
        }
    }
    
    $stmt_items->close();
    $stmt_update_stock->close();
    
    // Commit transaction
    $conn->commit();
    
    // Clear form data from session
    unset($_SESSION['form_data']);
    unset($_SESSION['errors']);
    
    // Success - redirect with success message
    $_SESSION['success_message'] = "Sale recorded successfully! Sale ID: $sale_id | Total: ₱" . number_format($total_amount, 2);
    header('Location: branch-sales.php');
    exit();
    
} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    
    // Log error
    error_log("Add Sale Error: " . $e->getMessage());
    
    // Store error in session
    $_SESSION['errors'] = ["An error occurred: " . $e->getMessage()];
    $_SESSION['form_data'] = $_POST;
    
    // Redirect back with error
    header('Location: branch-sales.php');
    exit();
    
} finally {
    // Close connection
    $conn->close();
}
?>