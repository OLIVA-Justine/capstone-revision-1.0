<?php 
session_start();
include '../db.php';


// Get available products from branch_product
$sql_products = "SELECT id_prod, name, quantity, price FROM product WHERE quantity > 0 ORDER BY name";
$products_result = $conn->query($sql_products);

// Get branch_id from session (adjust based on your auth system)
$branch_id = $_SESSION['branch_id'] ?? 1; // Change this based on your session setup

// Pagination for request history
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $limit;

// Get total count for pagination
$sql_count = "SELECT COUNT(*) as total FROM stock_requests WHERE branch_id = ?";
$stmt_count = $conn->prepare($sql_count);
$stmt_count->bind_param("i", $branch_id);
$stmt_count->execute();
$count_result = $stmt_count->get_result();
$total_results = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_results / $limit);

// Get request history from database
$sql_requests = "
    SELECT 
        sr.id,
        sr.request_id,
        sr.title,
        sr.priority,
        sr.status,
        sr.created_at,
        COUNT(sri.id) as item_count
    FROM stock_requests sr
    LEFT JOIN stock_request_items sri ON sr.id = sri.request_id
    WHERE sr.branch_id = ?
    GROUP BY sr.id
    ORDER BY sr.created_at DESC
    LIMIT ?, ?
";

$stmt_requests = $conn->prepare($sql_requests);
$stmt_requests->bind_param("iii", $branch_id, $start, $limit);
$stmt_requests->execute();
$requests_result = $stmt_requests->get_result();

$request_history = [];
while ($row = $requests_result->fetch_assoc()) {
    $request_history[] = $row;
}


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Request - Branch</title>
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

        /* Main Content Area - Adjusts based on sidebar */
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

        /* Page Header */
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

        /* Card Styles */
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

        /* Form Styles */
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

        textarea.form-control {
            min-height: 100px;
            resize: vertical;
        }

        /* Product Selection Table */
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

        /* Buttons */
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

        /* Request History Table */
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

        /* Status Badges */
        .status-badge {
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }

        .status-approved {
            background: #dcfce7;
            color: #166534;
        }

        .status-rejected {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-completed {
            background: #dbeafe;
            color: #1e40af;
        }

        /* Action Links */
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

        /* Pagination */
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

        /* Alert Messages */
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

        .total-cost-container {
            text-align: right;
            padding: 15px;
            background: #f9fafb;
            border-radius: 6px;
            margin-top: 10px;
        }

        .total-cost-container strong {
            color: #374151;
            font-size: 16px;
        }

        /* Responsive adjustments */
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

        /* The background overlay - stays fixed over the whole screen */
.modal-overlay {
    display: none; /* Hidden by default */
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.4); /* Dim the background */
    backdrop-filter: blur(4px); /* Modern blur effect */
    z-index: 9999; /* Higher than sidebar and everything else */
    align-items: center;
    justify-content: center;
}

/* The actual box that pops up */
.details-modal {
    background: white;
    width: 90%;
    max-width: 500px;
    border-radius: 12px;
    box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2);
    overflow: hidden;
    transform: scale(0.9); /* Start slightly smaller for animation */
    opacity: 0;
    transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1); /* Bouncy smooth pop */
}

/* Class to trigger the animation */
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
    </style>
</head>
<body>

<?php include "branch-sidebar.php"; ?>

<div class="main-content">
    <div class="content-wrapper">
        <!-- Page Header -->
        <div class="page-header">
            <h1>Stock Request</h1>
            <p>Request products from main inventory</p>
        </div>

        <!-- New Request Form -->
        <div class="card">
            <div class="card-header">
                <div class="header-title">Create New Stock Request</div>
            </div>
            <div class="card-body">
                <form id="requestForm" method="POST" action="process_stock_request.php">
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Request Title</label>
                            <input type="text" class="form-control" name="request_title" placeholder="Weekly Restock.." required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Priority Level</label>
                            <select class="form-control" name="priority" required>
                                <option value="">Select Priority</option>
                                <option value="low">Low - Can wait 5-7 days</option>
                                <option value="medium">Medium - Needed in 2-3 days</option>
                                <option value="high">High - Urgent (Within 24hrs)</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Additional Notes</label>
                        <textarea class="form-control" name="notes" placeholder="Add any special instructions or reasons for this request..."></textarea>
                    </div>

                    <!-- Product Selection -->
                    <div class="product-selection">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                            <label class="form-label" style="margin: 0;">Select Products</label>
                            <button type="button" class="btn btn-add" onclick="addProductRow()">+ Add Product</button>
                        </div>

                        <div class="alert alert-info">
                            💡 <strong>Tip:</strong> Select products from the dropdown and specify the quantity you need.
                        </div>

                      <table class="product-table">
                            <thead>
                                <tr>
                                    <th style="width: 70%">Product Name</th>
                                    <th style="width: 20%">Quantity</th>
                                    <th style="width: 10%; text-align: center;">Action</th>
                                </tr>
                            </thead>
                            <tbody id="productTableBody">
                                <tr class="product-row">
                                    <td>
                                        <select class="form-control" name="products[]" required>
                                            <option value="">-- Select Product --</option>
                                            <?php 
                                            $products_result->data_seek(0); 
                                            while($product = $products_result->fetch_assoc()): 
                                            ?>
                                                <option value="<?= $product['id_prod'] ?>">
                                                    <?= htmlspecialchars($product['name']) ?>
                                                </option>
                                            <?php endwhile; ?>
                                        </select>
                                    </td>
                                    <td><input type="number" class="qty-input" name="quantities[]" min="1" placeholder="0" required></td>
                                    <td style="text-align: center;">
                                        <button type="button" class="remove-btn" onclick="removeRow(this)">Remove</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>


                    <div class="btn-group">
                        <button type="button" class="btn btn-secondary" onclick="resetForm()">Cancel</button>
                        <button type="submit" class="btn btn-primary">📤 Submit Request</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Request History -->
        <div class="card">
            <div class="card-header">
                <div class="header-title">Request History</div>
                <div>
                    <select class="form-control" style="width: 200px;" onchange="filterRequests(this.value)">
                        <option value="all">All Requests</option>
                        <option value="pending">Pending</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                        <option value="completed">Completed</option>
                    </select>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Request ID</th>
                        <th>Title</th>
                        <th>Date Requested</th>
                        <th>Priority</th>
                        <th>Items</th>
                        <th>Status</th>
                        <th style="text-align: center;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(!empty($request_history)): ?>
                        <?php foreach ($request_history as $request): 
                            // Determine priority badge color
                            $priority_color = match($request['priority']) {
                                'high' => 'background: #fee2e2; color: #991b1b;',
                                'medium' => 'background: #fef3c7; color: #92400e;',
                                'low' => 'background: #dbeafe; color: #1e40af;',
                                default => 'background: #f3f4f6; color: #374151;'
                            };
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($request['request_id']) ?></td>
                            <td><?= htmlspecialchars($request['title']) ?></td>
                            <td><?= date('Y-m-d', strtotime($request['created_at'])) ?></td>
                            <td>
                                <span class="status-badge" style="<?= $priority_color ?>">
                                    <?= ucfirst($request['priority']) ?>
                                </span>
                            </td>
                            <td><?= $request['item_count'] ?> items</td>
                            <td>
                                <span class="status-badge status-<?= strtolower($request['status']) ?>">
                                    <?= ucfirst($request['status']) ?>
                                </span>
                            </td>
                            <td style="text-align: center;">
                                <button type="button" onclick="viewDetails(<?= $request['id'] ?>)" class="action-link" style="background:none; border:none; cursor:pointer; color:#494fff; font-weight:600;">
                                    View Details
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align:center; padding: 40px; color: #6b7280;">
                                No requests found. Create your first stock request above!
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <div class="pagination-container">
                <div class="pagination-info">
                    Showing <?php echo ($start + 1); ?> to <?php echo min($start + $limit, $total_results); ?> of <?php echo $total_results; ?> requests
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

<div id="detailsModalOverlay" class="modal-overlay" onclick="closeModalOutside(event)">
    <div class="details-modal">
        <div class="modal-header">
            <h3 style="margin:0; font-size: 18px; color: #111827;">Request Details</h3>
            <button type="button" style="background:none; border:none; font-size:24px; cursor:pointer;" onclick="closeModal()">&times;</button>
        </div>
        <div id="modalContent" class="modal-body">
            </div>
        <div style="padding: 15px; text-align: right; background: #f9fafb;">
            <button type="button" class="btn btn-secondary" onclick="closeModal()">Close</button>
        </div>
    </div>
</div>

<script>
    // 1. Add Product Row
    function addProductRow() {
        const tbody = document.getElementById('productTableBody');
        // We use the class selector to ensure we clone the correct structure
        const firstRow = tbody.querySelector('.product-row');
        const newRow = firstRow.cloneNode(true);
        
        // Reset all inputs in the new row
        newRow.querySelector('select').value = '';
        newRow.querySelector('.qty-input').value = '';
        
        tbody.appendChild(newRow);
        attachProductChangeListeners();
    }

    // 2. Remove Product Row
    function removeRow(btn) {
        const tbody = document.getElementById('productTableBody');
        if (tbody.querySelectorAll('.product-row').length > 1) {
            btn.closest('tr').remove();
        } else {
            alert('You must have at least one product in your request.');
        }
    }

    // 3. Handle Product Selection (Cleaned of Price Logic)
    function attachProductChangeListeners() {
        // We no longer need to update price spans or calculate totals here
        document.querySelectorAll('select[name="products[]"]').forEach(select => {
            select.onchange = function() {
                // Logic for price removal: Simply placeholder for future needs
            };
        });
    }

    // 4. Reset Form
    function resetForm() {
        if (confirm('Are you sure you want to cancel? All entered data will be lost.')) {
            document.getElementById('requestForm').reset();
            const tbody = document.getElementById('productTableBody');
            // Keep only the first row
            while (tbody.querySelectorAll('.product-row').length > 1) {
                tbody.lastElementChild.remove();
            }
        }
    }

    // 5. Success Toast/Modal Logic
    function initSuccessModal() {
        const toast = document.getElementById('successToast');
        if (toast) {
            setTimeout(() => toast.classList.add('show'), 100);
            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 500);
            }, 4000);
        }
    }

    // Initialize all listeners on page load
    document.addEventListener('DOMContentLoaded', function() {
        attachProductChangeListeners();
        initSuccessModal();
    });




    function viewDetails(requestId) {
    const overlay = document.getElementById('detailsModalOverlay');
    const content = document.getElementById('modalContent');
    
    // 1. Show the overlay immediately
    overlay.style.display = 'flex';
    
    // 2. Trigger the smooth "pop" animation after a tiny delay
    setTimeout(() => {
        overlay.classList.add('active');
    }, 10);

    content.innerHTML = '<p style="text-align:center; color:#666;">Loading items...</p>';

    // 3. Fetch your receipt data
    fetch(`view_request_details.php?id=${requestId}`)
        .then(response => response.text())
        .then(html => {
            content.innerHTML = html;
        })
        .catch(err => {
            content.innerHTML = '<p style="color:red;">Failed to load details.</p>';
        });
}

function closeModal() {
    const overlay = document.getElementById('detailsModalOverlay');
    overlay.classList.remove('active');
    // Wait for animation to finish before hiding
    setTimeout(() => {
        overlay.style.display = 'none';
    }, 300);
}

// Close if they click the dark area
function closeModalOutside(e) {
    if (e.target.id === 'detailsModalOverlay') {
        closeModal();
    }
}
</script>





</body>
</html>