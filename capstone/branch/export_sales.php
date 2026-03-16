<?php
require_once('../db.php');

$filename = "Sales_Report_" . date('Ymd') . ".csv";
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename=' . $filename);

$output = fopen('php://output', 'w');
fputcsv($output, array('ID', 'Product', 'Qty', 'Total Price', 'Date'));

$sql = "SELECT s.id, s.qty, s.price, s.entrydate, p.name 
        FROM sales s 
        LEFT JOIN product p ON s.prod_id = p.id_prod 
        ORDER BY s.entrydate DESC";
$result = $conn->query($sql);

while($row = $result->fetch_assoc()) {
    fputcsv($output, array($row['id'], $row['name'], $row['qty'], $row['price'], $row['entrydate']));
}
fclose($output);
?>