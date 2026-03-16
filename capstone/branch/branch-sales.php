<?php 
session_start();
include '../db.php';

// Check if user is logged in
if (!isset($_SESSION['username'])) {
    header('Location: ../login.php');
    exit();
}

// Get branch_id from session
$branch_id = $_SESSION['branch_id'] ?? 1;

// Get available products from branch_product - ONLY FOR THIS BRANCH
$sql_products = "SELECT id_prod, product_name as name, quantity, price 
                 FROM branch_product 
                 WHERE branch_id = ? AND quantity > 0 
                 ORDER BY product_name";
$stmt_products = $conn->prepare($sql_products);
$stmt_products->bind_param("i", $branch_id);
$stmt_products->execute();
$products_result = $stmt_products->get_result();

// Get branch_id from session
$branch_id = $_SESSION['branch_id'] ?? 1;

// Pagination for sales history
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $limit;

// Get total count for pagination
$sql_count = "SELECT COUNT(*) as total FROM sales WHERE branch_id = ?";
$stmt_count = $conn->prepare($sql_count);
$stmt_count->bind_param("i", $branch_id);
$stmt_count->execute();
$count_result = $stmt_count->get_result();
$total_results = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_results / $limit);

// Get sales history from database
$sql_sales = "
    SELECT 
        s.id,
        s.sale_id,
        s.customer_name,
        s.total_amount,
        s.payment_method,
        s.sale_date,
        COUNT(si.id) as item_count
    FROM sales s
    LEFT JOIN sale_items si ON s.id = si.sale_id
    WHERE s.branch_id = ?
    GROUP BY s.id
    ORDER BY s.sale_date DESC
    LIMIT ?, ?
";

$stmt_sales = $conn->prepare($sql_sales);
$stmt_sales->bind_param("iii", $branch_id, $start, $limit);
$stmt_sales->execute();
$sales_result = $stmt_sales->get_result();

$sales_history = [];
while ($row = $sales_result->fetch_assoc()) {
    $sales_history[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Management - Branch</title>
    <link rel="stylesheet" href="../style.css">
    <script type="text/javascript" src="../src/app.js" defer></script>
    <script type="text/javascript" src="../src/light_up.js" defer></script>
    
    <style>
        * { box-sizing: border-box; }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: rgba(71, 147, 227, 1);
            margin: 0;
            display: flex;
        }

        .main-content {
            flex: 1;
            padding: 30px;
            margin-left: 0;
            transition: margin-left 0.3s ease;
            min-height: 100vh;
        }

        .content-wrapper {
            max-width: 1500px;
            margin: 0 auto;
        }

        .page-header {
            margin-bottom: 30px;
        }

        .page-header h1 {
            font-size: 28px;
            color: #1f2937;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .page-header p {
            color: #6b7280;
            font-size: 14px;
        }

        .card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            border: 1px solid #e5e7eb;
            overflow: hidden;
            margin-bottom: 30px;
        }

        .card-header {
            background: #fff;
            padding: 20px 25px;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header-title {
            font-weight: 600;
            color: #374151;
            font-size: 18px;
        }

        .card-body {
            padding: 25px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-label {
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-control {
            padding: 10px 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
            color: #374151;
            transition: all 0.2s;
            width: 100%;
        }

        .form-control:focus {
            outline: none;
            border-color: #494fff;
            box-shadow: 0 0 0 3px rgba(73, 79, 255, 0.1);
        }

        .product-selection {
            margin-top: 20px;
        }

        .product-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        .product-table th {
            background: #f9fafb;
            padding: 12px 15px;
            font-size: 13px;
            color: #6b7280;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
            font-weight: 600;
        }

        .product-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #f3f4f6;
            font-size: 14px;
            color: #374151;
        }

        .product-row {
            transition: background 0.2s;
        }

        .product-row:hover {
            background: #f9fafb;
        }

        .qty-input {
            width: 80px;
            padding: 6px 10px;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            font-size: 14px;
            text-align: center;
        }

        .remove-btn {
            background: #fee2e2;
            color: #dc2626;
            border: none;
            padding: 6px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 500;
            transition: all 0.2s;
        }

        .remove-btn:hover {
            background: #fecaca;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            text-decoration: none;
            font-size: 14px;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
        }

        .btn-primary {
            background: #494fff;
            color: white;
        }

        .btn-primary:hover {
            background: #3b3fd9;
        }

        .btn-secondary {
            background: #6b7280;
            color: white;
        }

        .btn-secondary:hover {
            background: #4b5563;
        }

        .btn-add {
            background: #10b981;
            color: white;
            font-size: 13px;
            padding: 8px 16px;
        }

        .btn-add:hover {
            background: #059669;
        }

        .btn-group {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #f9fafb;
            padding: 12px 20px;
            font-size: 13px;
            color: #6b7280;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }

        td {
            padding: 12px 20px;
            border-bottom: 1px solid #f3f4f6;
            font-size: 14px;
            color: #374151;
        }

        .action-link {
            color: #494fff;
            text-decoration: none;
            font-weight: 500;
            font-size: 13px;
            transition: color 0.2s;
        }

        .action-link:hover {
            color: #3b3fd9;
            text-decoration: underline;
        }

        .pagination-container {
            padding: 15px 25px;
            background: #fff;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid #e5e7eb;
        }

        .pagination-info {
            font-size: 14px;
            color: #6b7280;
        }

        .pagination-links {
            display: flex;
            gap: 5px;
        }

        .page-link {
            padding: 6px 12px;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            text-decoration: none;
            color: #374151;
            font-size: 13px;
            transition: all 0.2s;
        }

        .page-link:hover {
            background: #f3f4f6;
            border-color: #9ca3af;
        }

        .page-link.active {
            background: #494fff;
            color: white;
            border-color: #494fff;
        }

        .page-link.disabled {
            color: #9ca3af;
            pointer-events: none;
            background: #f9fafb;
        }

        .alert {
            padding: 12px 16px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-info {
            background: #dbeafe;
            color: #1e40af;
            border: 1px solid #93c5fd;
        }

        .total-amount-container {
            text-align: right;
            padding: 15px;
            background: #f0fdf4;
            border-radius: 6px;
            margin-top: 10px;
            border: 2px solid #86efac;
        }

        .total-amount-container strong {
            color: #166534;
            font-size: 18px;
        }

        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.4);
            backdrop-filter: blur(4px);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }

        .details-modal {
            background: white;
            width: 90%;
            max-width: 500px;
            border-radius: 12px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2);
            overflow: hidden;
            transform: scale(0.9);
            opacity: 0;
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        .modal-overlay.active .details-modal {
            transform: scale(1);
            opacity: 1;
        }

        .modal-header {
            padding: 15px 20px;
            background: #f9fafb;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-body {
            padding: 20px;
            max-height: 70vh;
            overflow-y: auto;
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 15px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .product-table {
                font-size: 12px;
            }

            .qty-input {
                width: 60px;
            }
        }
    </style>
</head>
<body>

<?php include "branch-sidebar.php"; ?>

<div class="main-content">
    <div class="content-wrapper">
        <div class="page-header">
            <h1>Sales Management</h1>
            <p>Record customer purchases with multiple products</p>
        </div>

        <!-- Add Sale Form -->
        <div class="card">
            <div class="card-header">
                <div class="header-title">Add New Sale</div>
            </div>
            <div class="card-body">
                <form id="saleForm" method="POST" action="process_add_sale.php">
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Customer Name (Optional)</label>
                            <input type="text" class="form-control" name="customer_name" placeholder="Juan Dela Cruz">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Payment Method</label>
                            <select class="form-control" name="payment_method" required>
                                <option value="">Select Payment Method</option>
                                <option value="cash">Cash</option>
                                <option value="gcash">GCash</option>
                                <option value="credit_card">Credit Card</option>
                                <option value="debit_card">Debit Card</option>
                            </select>
                        </div>
                    </div>

                    <!-- Product Selection -->
                    <div class="product-selection">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                            <label class="form-label" style="margin: 0;">Select Products</label>
                            <button type="button" class="btn btn-add" onclick="addProductRow()">+ Add Product</button>
                        </div>

                        <div class="alert alert-info">
                            🛒 <strong>Tip:</strong> Add all products the customer purchased in this transaction.
                        </div>

                        <table class="product-table">
                            <thead>
                                <tr>
                                    <th style="width: 50%">Product Name</th>
                                    <th style="width: 15%">Price</th>
                                    <th style="width: 15%">Quantity</th>
                                    <th style="width: 15%">Subtotal</th>
                                    <th style="width: 5%; text-align: center;">Action</th>
                                </tr>
                            </thead>
                            <tbody id="productTableBody">
                                <tr class="product-row">
                                    <td>
                                        <select class="form-control product-select" name="products[]" required>
                                            <option value="">-- Select Product --</option>
                                            <?php 
                                            $products_result->data_seek(0); 
                                            while($product = $products_result->fetch_assoc()): 
                                            ?>
                                                <option value="<?= $product['id_prod'] ?>" 
                                                        data-price="<?= $product['price'] ?>">
                                                    <?= htmlspecialchars($product['name']) ?> - ₱<?= number_format($product['price'], 2) ?>
                                                </option>
                                            <?php endwhile; ?>
                                        </select>
                                    </td>
                                    <td><span class="unit-price">₱0.00</span></td>
                                    <td><input type="number" class="qty-input" name="quantities[]" min="1" value="1" required></td>
                                    <td><strong class="subtotal">₱0.00</strong></td>
                                    <td style="text-align: center;">
                                        <button type="button" class="remove-btn" onclick="removeRow(this)">Remove</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>

                        <div class="total-amount-container">
                            <strong>Total Amount: <span id="totalAmount">₱0.00</span></strong>
                        </div>
                    </div>

                    <div class="btn-group">
                        <button type="button" class="btn btn-secondary" onclick="resetForm()">Cancel</button>
                        <button type="submit" class="btn btn-primary">💾 Record Sale</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Sales History -->
        <div class="card">
            <div class="card-header">
                <div class="header-title">Sales History</div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Sale ID</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Items</th>
                        <th>Total Amount</th>
                        <th>Payment</th>
                        <th style="text-align: center;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(!empty($sales_history)): ?>
                        <?php foreach ($sales_history as $sale): ?>
                        <tr>
                            <td><?= htmlspecialchars($sale['sale_id']) ?></td>
                            <td><?= htmlspecialchars($sale['customer_name'] ?: 'Walk-in Customer') ?></td>
                            <td><?= date('M d, Y g:i A', strtotime($sale['sale_date'])) ?></td>
                            <td><?= $sale['item_count'] ?> items</td>
                            <td><strong>₱<?= number_format($sale['total_amount'], 2) ?></strong></td>
                            <td><?= ucfirst($sale['payment_method']) ?></td>
                            <td style="text-align: center;">
                                <button type="button" onclick="viewDetails(<?= $sale['id'] ?>)" class="action-link" style="background:none; border:none; cursor:pointer;">
                                    View Receipt
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align:center; padding: 40px; color: #6b7280;">
                                No sales recorded yet. Add your first sale above!
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <div class="pagination-container">
                <div class="pagination-info">
                    Showing <?php echo ($start + 1); ?> to <?php echo min($start + $limit, $total_results); ?> of <?php echo $total_results; ?> sales
                </div>
                <div class="pagination-links">
                    <a href="?page=<?php echo max(1, $page - 1); ?>" class="page-link <?php echo ($page <= 1) ? 'disabled' : ''; ?>">Previous</a>
                    
                    <?php for($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?page=<?php echo $i; ?>" class="page-link <?php echo ($page == $i) ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>

                    <a href="?page=<?php echo min($total_pages, $page + 1); ?>" class="page-link <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">Next</a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal for viewing sale details -->
<div id="detailsModalOverlay" class="modal-overlay" onclick="closeModalOutside(event)">
    <div class="details-modal">
        <div class="modal-header">
            <h3 style="margin:0; font-size: 18px; color: #111827;">🧾 Sale Receipt</h3>
            <button type="button" style="background:none; border:none; font-size:24px; cursor:pointer;" onclick="closeModal()">&times;</button>
        </div>
        <div id="modalContent" class="modal-body"></div>
        <div style="padding: 15px; text-align: right; background: #f9fafb;">
            <button type="button" class="btn btn-secondary" onclick="closeModal()">Close</button>
        </div>
    </div>
</div>

<script>
    function addProductRow() {
        const tbody = document.getElementById('productTableBody');
        const firstRow = tbody.querySelector('.product-row');
        const newRow = firstRow.cloneNode(true);
        
        newRow.querySelector('select').value = '';
        newRow.querySelector('.qty-input').value = '1';
        newRow.querySelector('.unit-price').textContent = '₱0.00';
        newRow.querySelector('.subtotal').textContent = '₱0.00';
        
        tbody.appendChild(newRow);
        attachProductChangeListeners();
    }

    function removeRow(btn) {
        const tbody = document.getElementById('productTableBody');
        if (tbody.querySelectorAll('.product-row').length > 1) {
            btn.closest('tr').remove();
            calculateTotal();
        } else {
            alert('You must have at least one product in the sale.');
        }
    }

    function attachProductChangeListeners() {
        document.querySelectorAll('.product-select').forEach(select => {
            select.onchange = function() {
                const row = this.closest('tr');
                const option = this.options[this.selectedIndex];
                const price = parseFloat(option.dataset.price) || 0;
                
                row.querySelector('.unit-price').textContent = '₱' + price.toFixed(2);
                calculateRowSubtotal(row);
            };
        });

        document.querySelectorAll('.qty-input').forEach(input => {
            input.oninput = function() {
                const row = this.closest('tr');
                calculateRowSubtotal(row);
            };
        });
    }

    function calculateRowSubtotal(row) {
        const priceText = row.querySelector('.unit-price').textContent.replace('₱', '').replace(',', '');
        const price = parseFloat(priceText) || 0;
        const qty = parseInt(row.querySelector('.qty-input').value) || 0;
        const subtotal = price * qty;
        
        row.querySelector('.subtotal').textContent = '₱' + subtotal.toFixed(2);
        calculateTotal();
    }

    function calculateTotal() {
        let total = 0;
        document.querySelectorAll('.product-row').forEach(row => {
            const subtotalText = row.querySelector('.subtotal').textContent.replace('₱', '').replace(',', '');
            total += parseFloat(subtotalText) || 0;
        });
        
        document.getElementById('totalAmount').textContent = '₱' + total.toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    }

    function resetForm() {
        if (confirm('Are you sure you want to cancel? All entered data will be lost.')) {
            document.getElementById('saleForm').reset();
            const tbody = document.getElementById('productTableBody');
            while (tbody.querySelectorAll('.product-row').length > 1) {
                tbody.lastElementChild.remove();
            }
            calculateTotal();
        }
    }

    function viewDetails(saleId) {
        const overlay = document.getElementById('detailsModalOverlay');
        const content = document.getElementById('modalContent');
        
        overlay.style.display = 'flex';
        setTimeout(() => overlay.classList.add('active'), 10);

        content.innerHTML = '<p style="text-align:center; color:#666;">Loading receipt...</p>';

        fetch(`view_sale_details.php?id=${saleId}`)
            .then(response => response.text())
            .then(html => content.innerHTML = html)
            .catch(err => content.innerHTML = '<p style="color:red;">Failed to load receipt.</p>');
    }

    function closeModal() {
        const overlay = document.getElementById('detailsModalOverlay');
        overlay.classList.remove('active');
        setTimeout(() => overlay.style.display = 'none', 300);
    }

    function closeModalOutside(e) {
        if (e.target.id === 'detailsModalOverlay') {
            closeModal();
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        attachProductChangeListeners();
    });
</script>

</body>
</html>