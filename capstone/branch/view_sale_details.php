<?php
session_start();
include '../db.php';

// Check if user is logged in
if (!isset($_SESSION['username'])) {
    echo '<p style="color: red;">Unauthorized access</p>';
    exit();
}

// Get sale ID
$sale_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($sale_id <= 0) {
    echo '<p style="color: red;">Invalid sale ID</p>';
    exit();
}

// Get sale details
$sql = "
    SELECT 
        s.sale_id,
        s.customer_name,
        s.total_amount,
        s.payment_method,
        s.sale_date,
        b.branch_name
    FROM sales s
    LEFT JOIN branches b ON s.branch_id = b.id
    WHERE s.id = ?
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $sale_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo '<p style="color: red;">Sale not found</p>';
    exit();
}

$sale = $result->fetch_assoc();
$stmt->close();

// Get sale items
$sql_items = "
    SELECT 
        product_name,
        quantity,
        unit_price,
        subtotal
    FROM sale_items
    WHERE sale_id = ?
    ORDER BY id
";

$stmt_items = $conn->prepare($sql_items);
$stmt_items->bind_param("i", $sale_id);
$stmt_items->execute();
$items_result = $stmt_items->get_result();

$sale_items = [];
while ($row = $items_result->fetch_assoc()) {
    $sale_items[] = $row;
}

$stmt_items->close();
$conn->close();
?>

<style>
    .receipt-container {
        font-family: 'Courier New', monospace;
        max-width: 400px;
        margin: 0 auto;
    }
    
    .receipt-header {
        text-align: center;
        border-bottom: 2px dashed #333;
        padding-bottom: 10px;
        margin-bottom: 15px;
    }
    
    .receipt-header h2 {
        margin: 0 0 5px 0;
        font-size: 18px;
        font-weight: bold;
    }
    
    .receipt-info {
        font-size: 13px;
        margin-bottom: 15px;
        line-height: 1.6;
    }
    
    .receipt-info-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 5px;
    }
    
    .receipt-info-label {
        font-weight: bold;
        color: #666;
    }
    
    .items-table {
        width: 100%;
        margin-bottom: 15px;
        font-size: 13px;
        border-collapse: collapse;
    }
    
    .items-table th {
        text-align: left;
        padding: 8px 0;
        border-bottom: 1px solid #ddd;
        font-weight: bold;
    }
    
    .items-table td {
        padding: 8px 0;
        border-bottom: 1px dashed #eee;
    }
    
    .items-table .item-name {
        font-weight: 600;
    }
    
    .items-table .text-right {
        text-align: right;
    }
    
    .receipt-total {
        border-top: 2px solid #333;
        padding-top: 10px;
        margin-top: 10px;
    }
    
    .total-row {
        display: flex;
        justify-content: space-between;
        font-size: 16px;
        font-weight: bold;
        margin-top: 10px;
    }
    
    .receipt-footer {
        text-align: center;
        margin-top: 20px;
        padding-top: 15px;
        border-top: 2px dashed #333;
        font-size: 12px;
        color: #666;
    }
    
    .payment-badge {
        display: inline-block;
        padding: 4px 10px;
        background: #f0f0f0;
        border-radius: 4px;
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
    }
</style>

<div class="receipt-container">
    <!-- Receipt Header -->
    <div class="receipt-header">
        <h2>🧾 SALES RECEIPT</h2>
        <div style="font-size: 12px; color: #666;">
            <?= htmlspecialchars($sale['branch_name'] ?? 'Branch Store') ?>
        </div>
    </div>
    
    <!-- Receipt Info -->
    <div class="receipt-info">
        <div class="receipt-info-row">
            <span class="receipt-info-label">Receipt #:</span>
            <span><?= htmlspecialchars($sale['sale_id']) ?></span>
        </div>
        <div class="receipt-info-row">
            <span class="receipt-info-label">Date:</span>
            <span><?= date('M d, Y g:i A', strtotime($sale['sale_date'])) ?></span>
        </div>
        <div class="receipt-info-row">
            <span class="receipt-info-label">Customer:</span>
            <span><?= htmlspecialchars($sale['customer_name'] ?: 'Walk-in Customer') ?></span>
        </div>
        <div class="receipt-info-row">
            <span class="receipt-info-label">Payment:</span>
            <span class="payment-badge"><?= strtoupper($sale['payment_method']) ?></span>
        </div>
    </div>
    
    <!-- Items Table -->
    <table class="items-table">
        <thead>
            <tr>
                <th>Item</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Price</th>
                <th class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($sale_items as $item): ?>
            <tr>
                <td class="item-name"><?= htmlspecialchars($item['product_name']) ?></td>
                <td class="text-right"><?= $item['quantity'] ?></td>
                <td class="text-right">₱<?= number_format($item['unit_price'], 2) ?></td>
                <td class="text-right">₱<?= number_format($item['subtotal'], 2) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <!-- Total -->
    <div class="receipt-total">
        <div class="total-row">
            <span>TOTAL AMOUNT:</span>
            <span>₱<?= number_format($sale['total_amount'], 2) ?></span>
        </div>
    </div>
    
    <!-- Footer -->
    <div class="receipt-footer">
        <p style="margin: 5px 0;">Thank you for your purchase!</p>
        <p style="margin: 5px 0;">Please come again</p>
    </div>
</div>