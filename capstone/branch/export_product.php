<?php
include('../db.php');
session_start();

if (!isset($_SESSION['branch_id'])) {
    exit("Unauthorized access");
}

$branch_id = $_SESSION['branch_id'];

// --- 1. Helper Function (Must match your main page logic) ---
function getProductStatus($row) {
    if (!empty($row['status'])) return $row['status'];
    $exp_date = $row['expiration'];
    if (empty($exp_date)) return 'Good';
    $today = new DateTime('today');
    $expiration = new DateTime($exp_date);
    if ($expiration < $today) return 'Expired';
    return ($today->diff($expiration)->days <= 14) ? 'Monitored' : 'Good';
}

// --- 2. Capture Filters ---
$selected_category = isset($_GET['category']) ? (int)$_GET['category'] : '';
$selected_status = isset($_GET['status']) ? trim($_GET['status']) : '';

// --- 3. Query Setup ---
$sql = "SELECT p.*, c.name AS category_name 
        FROM branch_product p
        LEFT JOIN tbl_category c ON p.id_category = c.id_category
        WHERE p.branch_id = ?";

$params = [$branch_id];
$types = "i";

if ($selected_category > 0) {
    $sql .= " AND p.id_category = ?";
    $params[] = $selected_category;
    $types .= "i";
}

$sql .= " ORDER BY p.id DESC";

// --- 4. Fetch and Filter ---
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

// --- 5. CSV Headers ---
$filename = "Inventory_Export_" . date('Y-m-d') . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

$output = fopen('php://output', 'w');

// Set CSV Column Titles
fputcsv($output, ['ID', 'Product Name', 'Category', 'Price', 'Quantity', 'Expiration', 'Status']);

while ($row = $result->fetch_assoc()) {
    $computed_status = getProductStatus($row);

    // Filter by status manually (since it's computed in PHP)
    if ($selected_status === '' || $selected_status === $computed_status) {
        fputcsv($output, [
            $row['id'],
            $row['product_name'],
            $row['category_name'] ?? 'Uncategorized',
            number_format($row['price'], 2),
            $row['quantity'],
            !empty($row['expiration']) ? $row['expiration'] : 'N/A',
            $computed_status
        ]);
    }
}

fclose($output);
exit;
?>