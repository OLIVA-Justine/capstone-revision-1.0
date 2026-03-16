<?php
session_start();
include '../db.php';

// Check if user is logged in (adjust based on your auth system)
if (!isset($_SESSION['username'])) {
    header('Location: ../login.php');
    exit();
}

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['errors'] = ['Invalid request method'];
    header('Location: branch-message.php');
    exit();
}

// Get branch_id from session (adjust based on your auth system)
// You might get this from your user table or session
$branch_id = $_SESSION['branch_id'] ?? 1; // Default to 1 if not set

// Validate and sanitize form inputs
$request_title = trim($_POST['request_title'] ?? '');
$priority = trim($_POST['priority'] ?? '');
$notes = trim($_POST['notes'] ?? '');
$products = $_POST['products'] ?? [];
$quantities = $_POST['quantities'] ?? [];

// Validation
$errors = [];

if (empty($request_title)) {
    $errors[] = "Request title is required";
}

if (empty($priority) || !in_array($priority, ['low', 'medium', 'high'])) {
    $errors[] = "Valid priority level is required";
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
    header('Location: branch-message.php');
    exit();
}

// Start transaction
$conn->begin_transaction();

try {
    // Generate unique request_id
    $year = date('Y');
    
    // Get the last request number for this year
    $sql_last = "SELECT request_id FROM stock_requests 
                 WHERE request_id LIKE 'REQ-$year-%' 
                 ORDER BY id DESC LIMIT 1";
    $result_last = $conn->query($sql_last);
    
    if ($result_last && $result_last->num_rows > 0) {
        $last_request = $result_last->fetch_assoc();
        $last_number = (int) substr($last_request['request_id'], -6);
        $new_number = $last_number + 1;
    } else {
        $new_number = 1;
    }
    
    $request_id = 'REQ-' . $year . '-' . str_pad($new_number, 6, '0', STR_PAD_LEFT);
    
    // Calculate total cost
    $total_cost = 0;
    $request_items = [];
    
    // Fetch product details and calculate total
    foreach ($products as $index => $product_id) {
        $qty = (int)$quantities[$index];
        
        // Get product info from branch_product
        $stmt_product = $conn->prepare("SELECT id_prod, name, price FROM product WHERE id_prod = ?");
        $stmt_product->bind_param("i", $product_id);
        $stmt_product->execute();
        $product_result = $stmt_product->get_result();
        
        if ($product_result->num_rows === 0) {
            throw new Exception("Product with ID $product_id not found");
        }
        
        $product = $product_result->fetch_assoc();
        $unit_price = (float)$product['price'];
        $item_total = $qty * $unit_price;
        $total_cost += $item_total;
        
        $request_items[] = [
            'product_id' => $product['id_prod'],
            'product_name' => $product['name'],
            'quantity' => $qty,
            'unit_price' => $unit_price
        ];
        
        $stmt_product->close();
    }
    
    // Insert into stock_requests table
    $stmt_request = $conn->prepare("
        INSERT INTO stock_requests 
        (request_id, branch_id, title, priority, status, notes, total_cost, created_at) 
        VALUES (?, ?, ?, ?, 'pending', ?, ?, NOW())
    ");
    
    $stmt_request->bind_param(
        "sisssd", 
        $request_id, 
        $branch_id, 
        $request_title, 
        $priority, 
        $notes, 
        $total_cost
    );
    
    if (!$stmt_request->execute()) {
        throw new Exception("Failed to create stock request: " . $stmt_request->error);
    }
    
    $request_db_id = $conn->insert_id;
    $stmt_request->close();
    
    // Insert request items
    $stmt_items = $conn->prepare("
        INSERT INTO stock_request_items 
        (request_id, product_id, product_name, quantity, unit_price) 
        VALUES (?, ?, ?, ?, ?)
    ");
    
    foreach ($request_items as $item) {
        $stmt_items->bind_param(
            "iisid",
            $request_db_id,
            $item['product_id'],
            $item['product_name'],
            $item['quantity'],
            $item['unit_price']
        );
        
        if (!$stmt_items->execute()) {
            throw new Exception("Failed to add request item: " . $stmt_items->error);
        }
    }
    
    $stmt_items->close();
    
    // Insert into status history (optional but recommended)
    $stmt_history = $conn->prepare("
        INSERT INTO request_status_history 
        (request_id, old_status, new_status, changed_by, notes) 
        VALUES (?, NULL, 'pending', ?, 'Request created')
    ");
    
    $user_id = $_SESSION['user_id'] ?? null;
    $stmt_history->bind_param("ii", $request_db_id, $user_id);
    $stmt_history->execute();
    $stmt_history->close();
    
    // Commit transaction
    $conn->commit();
    
    // Clear form data from session
    unset($_SESSION['form_data']);
    unset($_SESSION['errors']);
    
    // Success - redirect with success message
    $_SESSION['success_message'] = "Stock request submitted successfully! Request ID: $request_id";
    header('Location: branch-message.php');
    exit();
    
} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    
    // Log error (in production, use proper logging)
    error_log("Stock Request Error: " . $e->getMessage());
    
    // Store error in session
    $_SESSION['errors'] = ["An error occurred: " . $e->getMessage()];
    $_SESSION['form_data'] = $_POST;
    
    // Redirect back with error
    header('Location: branch-message.php');
    exit();
    
} finally {
    // Close connection
    $conn->close();
}
?>