<?php
// ajax.php
require('../db.php'); 

if(isset($_POST['search_query'])){
    $search = $conn->real_escape_string($_POST['search_query']);
    
    // Using LIKE to find products. Ensure 'product' table and 'name' column are correct.
$sql = "SELECT id, product_name, price, quantity FROM branch_product 
            WHERE product_name LIKE '%$search%' 
            AND quantity > 0 
            LIMIT 5";
    $result = $conn->query($sql);

  if($result && $result->num_rows > 0){
        while($row = $result->fetch_assoc()){
            // 2. Map 'product_name' to 'name' so your JS addProductToTable() still works
            $productData = [
                'id' => $row['id'],
                'name'    => $row['product_name'],
                'price'   => $row['price'],
                'qty'     => $row['quantity']
            ];
            // We pass the whole $row to the JS function
            echo "<div class='suggestion-item' onclick='addProductToTable(" . json_encode($row) . ")'>";
            echo htmlspecialchars($row['product_name']);
            echo "</div>";
        }
    } else {
        echo "<div class='suggestion-item' style='color: #9ca3af; cursor: default;'>No product found.</div>";
    }
}
?>