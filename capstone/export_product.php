<?php
include "db.php";

// Re-use the exact logic from your main page to ensure data consistency
function getProductStatus($row) {
    $lpTier = $row['lp_tier'] ?? '';
    if ($lpTier === 'T1') return 'Critical';
    if ($lpTier === 'T2') return 'Monitored';
    if (!empty($row['pstatus']) && $row['pstatus'] === 'Expired') return 'Expired';
    
    $exp_date = $row['expiration'];
    if (empty($exp_date)) return 'Good';
    
    $today = new DateTime('today');
    $expiration = new DateTime($exp_date);
    
    if ($expiration < $today) return 'Expired';
    $diff = $today->diff($expiration);
    if ($diff->days <= 14) return 'Monitored';
    
    return 'Good';
}

// Get Filters
$selected_category = isset($_GET['category']) ? $_GET['category'] : '';
$selected_status = isset($_GET['status']) ? $_GET['status'] : '';

// 1. Fetch Data
$sql = "
    SELECT p.*, c.name AS category_name 
    FROM product p 
    LEFT JOIN tbl_category c ON p.id_category = c.id_category 
    WHERE 1=1
";

$params = [];
$types = "";
if ($selected_category !== '') {
    $sql .= " AND p.id_category = ?";
    $params[] = $selected_category;
    $types .= "i";
}

$sql .= " ORDER BY p.id_prod DESC";
$stmt = $conn->prepare($sql);
if (!empty($types)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

// 2. Set Headers for Excel Download
$filename = "Product_Export_" . date('Y-m-d') . ".xls";
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$filename\"");

// 3. Generate Table Output
echo '<table border="1">';
echo '<tr>
        <th style="background-color: #f2f2f2;">ID</th>
        <th style="background-color: #f2f2f2;">Product Name</th>
        <th style="background-color: #f2f2f2;">Category</th>
        <th style="background-color: #f2f2f2;">Price</th>
        <th style="background-color: #f2f2f2;">Quantity</th>
        <th style="background-color: #f2f2f2;">Expiration</th>
        <th style="background-color: #f2f2f2;">Status</th>
      </tr>';

while ($row = $result->fetch_assoc()) {
    $computed_status = getProductStatus($row);
    
    // Filter by status if requested
    if ($selected_status === '' || $selected_status === $computed_status) {
        echo '<tr>';
        echo '<td>' . $row['id_prod'] . '</td>';
        echo '<td>' . htmlspecialchars($row['product_name'] ?? $row['name']) . '</td>';
        echo '<td>' . htmlspecialchars($row['category_name'] ?? 'Uncategorized') . '</td>';
        echo '<td>' . number_format((float)$row['price'], 2) . '</td>';
        echo '<td>' . $row['quantity'] . '</td>';
        echo '<td>' . (!empty($row['expiration']) ? $row['expiration'] : 'N/A') . '</td>';
        echo '<td>' . $computed_status . '</td>';
        echo '</tr>';
    }
}
echo '</table>';
exit;