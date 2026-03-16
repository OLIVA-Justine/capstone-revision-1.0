<?php
include 'db.php';
$id = $_GET['id'];

$sql = "SELECT sri.*, p.name, p.quantity as warehouse_stock 
        FROM stock_request_items sri 
        JOIN product p ON sri.product_id = p.id_prod 
        WHERE sri.request_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$items = $stmt->get_result();

echo "<table border='1' width='100%' style='border-collapse:collapse; text-align:left;'>
        <thead>
            <tr style='background:#f4f4f4;'>
                <th>Product</th>
                <th>Requested Qty</th>
                <th>Warehouse Stock</th>
            </tr>
        </thead>
        <tbody>";

while($row = $items->fetch_assoc()) {
    $color = ($row['warehouse_stock'] < $row['quantity']) ? 'red' : 'green';
    echo "<tr>
            <td>{$row['name']}</td>
            <td>{$row['quantity']}</td>
            <td style='color:$color'>{$row['warehouse_stock']}</td>
          </tr>";
}
echo "</tbody></table>";
?>