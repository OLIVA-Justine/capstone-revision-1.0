<?php
require_once('../db.php');

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];

    // Optional: If you want to return the stock back to the inventory when a sale is deleted:
    /*
    $sale = $conn->query("SELECT prod_id, qty FROM sales WHERE id = $id")->fetch_assoc();
    $p_id = $sale['prod_id'];
    $qty = $sale['qty'];
    $conn->query("UPDATE product SET quantity = quantity + $qty WHERE id_prod = $p_id");
    */

    $sql = "DELETE FROM sales WHERE id = $id";

    if ($conn->query($sql)) {
        // Redirect back with a success message
        header("Location: sales.php?msg=deleted");
    } else {
        echo "Error: " . $conn->error;
    }
} else {
    header("Location: sales.php");
}
?>