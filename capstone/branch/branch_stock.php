<?php
include('../db.php');
session_start();

// 1. SECURITY CHECK: Must be logged in and have a branch_id
if (!isset($_SESSION['branch_id'])) {
    header("Location: ../login.php");
    exit;
}

$branch_id = $_SESSION['branch_id']; // This is the "Magic Link" to the specific branch

// 2. HELPER FUNCTIONS
function getProductStatus($row) {
    if (!empty($row['status'])) return $row['status'];
    $exp_date = $row['expiration'];
    if (empty($exp_date)) return 'Good';
    $today = new DateTime('today');
    $expiration = new DateTime($exp_date);
    if ($expiration < $today) return 'Expired';
    return ($today->diff($expiration)->days <= 14) ? 'Monitored' : 'Good';
}

function getCategories($conn) {
    $res = $conn->query("SELECT id_category, name FROM tbl_category ORDER BY name");
    return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
}

// 3. FILTER INPUTS
$status_options = ['Good', 'Monitored', 'Expired'];
$selected_category = isset($_GET['category_filter']) ? (int)$_GET['category_filter'] : '';
$selected_status = isset($_GET['status_filter']) ? trim($_GET['status_filter']) : '';
$categories = getCategories($conn);

// 4. MAIN QUERY: Filtered strictly by THIS branch_id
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

// 5. EXECUTION & STATUS FILTERING
$filtered_products = [];
if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $computed_status = getProductStatus($row);
        // Only include if no filter set OR if it matches the status filter
        if ($selected_status === '' || $selected_status === $computed_status) {
            $row['display_status'] = $computed_status;
            $filtered_products[] = $row;
        }
    }
}

// 6. PAGINATION (Based on the filtered array)
$limit = 10; 
$total_results = count($filtered_products);
$total_pages = ceil($total_results / $limit);
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$start = ($page - 1) * $limit;

// This is what you will loop through in your HTML table
$display_products = array_slice($filtered_products, $start, $limit);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Branch Inventory | Smart Retail</title>
    <style>
        :root { --sidebar-width: 250px; --primary-color: #4f46e5; --bg-color: #f3f4f6; }
        body { margin: 0; font-family: Poppins, 'Segoe UI', sans-serif; background-color: var(--bg-color); }
        .main-content { padding: 30px; box-sizing: border-box; min-height: 100vh; }
        
        /* Matching your Sales Page Card Style */
        .card { background: white; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border: 1px solid #e5e7eb; overflow: visible; margin-bottom: 100px; }
        .card-header { background: #fff; padding: 20px 25px; border-bottom: 1px solid #e5e7eb; font-weight: bold; color: #374151; font-size: 18px; }
        
        table { width: 100%; border-collapse: collapse; }
        th { background: #f9fafb; padding: 12px 20px; font-size: 13px; color: #374151 !important; ; text-align: left; border-bottom: 1px solid #e5e7eb; text-transform: uppercase; }
        td { padding: 15px 20px; border-bottom: 1px solid #f3f4f6; font-size: 14px; color: #374151; vertical-align: middle; }

        /* Status & Tier Badges */
        .badge-t1 { background: #fee2e2; color: #991b1b; padding: 2px 8px; border-radius: 10px; font-size: 11px; font-weight: 700; }
        .badge-t2 { background: #ffedd5; color: #9a3412; padding: 2px 8px; border-radius: 10px; font-size: 11px; font-weight: 700; }
        .status-pill { padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .status-good { background: #dcfce7; color: #166534; }
        .status-critical { background: #fee2e2; color: #991b1b; }
        .status-monitored { background: #fef9c3; color: #854d0e; }

        /* Three Dots Dropdown Style */
        .dropdown { position: relative; display: inline-block; }
        .three-dots-btn { background: none; border: none; font-size: 20px; cursor: pointer; color: #9ca3af; padding: 5px 10px; }
        .dropdown-content { 
            display: none; position: absolute; right: 0; background-color: white; min-width: 160px; 
            box-shadow: 0px 8px 16px rgba(0,0,0,0.1); z-index: 1001; border-radius: 8px; border: 1px solid #e5e7eb;
        }
        .dropdown-content a { color: #374151; padding: 10px 15px; text-decoration: none; display: block; font-size: 13px; }
        .dropdown-content a:hover { background-color: #f3f4f6; }
        .show { display: block; }

        .btn { padding: 2px 15px; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; border: none; height: 40px; display: inline-flex; align-items: center; }
        .btn-success { background: #10b981; color: white; }
        .btn-secondary { background: #6b7280; color: white; }

        /* Pagination Style (Matching Sales Page) */
        .pagination-container { padding: 15px 25px; display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #e5e7eb; }
        .page-link { padding: 6px 12px; border: 1px solid #d1d5db; border-radius: 4px; text-decoration: none; color: #374151; font-size: 13px; margin: 0 2px; }
        .page-link.active { background: var(--primary-color); color: white; border-color: var(--primary-color); }

        /* --- Filter Card Styles --- */
        .filter-card-body {
            padding: 15px;
            margin-bottom: 20px;
        }

        .filter-header {
        font-size: 26px;
        font-weight: 600;
        margin-top: 15px;
        margin-bottom: 20px;
        color: var(--dark);
    	font-family: var(--poppins);
        }

        .filter-flex-group {
            display: flex;
            gap: 20px;
            align-items: flex-end;
            flex-wrap: wrap;
            justify-content: flex-start;
        }
        .filter-item {
            flex: 1 1 200px; 
        }
        .filter-item-button {
            flex-grow: 0;
            height: 38px;
            
        }
        .form-label {
            display: block;
            font-size: 12px;
            margin-bottom: 5px;
            color: #324960;
            font-weight: bold;
        }
        .form-control {
            width: 100%;
            padding: 8px;
            border: 1px solid #ccc;
            border-radius: 3px;
            font-size: 12px;
            height: 38px;
        }
    </style>
</head>
<body>

<?php include('branch-sidebar.php'); ?>

<div class="main-content">

            <div class="card">

                <!-- FILTER CARD -->
                <div class="card-container card-shadow">
                    <div class="filter-card-body">
                        <div class="filter-header">
                            Product Filters
                        </div>

                        <form method="GET" class="filter-flex-group">

                            <!-- Category Dropdown -->
                            <div class="form-group filter-item">
                                <label class="form-label">Category Filter</label>
                                <select class="form-control" name="category_filter" onchange="this.form.submit()">
                                    <option value="">All Categories</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= (int)$cat['id_category'] ?>"
                                            <?= ($selected_category !== '' && (int)$selected_category === (int)$cat['id_category']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($cat['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Status Dropdown -->
                            <div class="form-group filter-item">
                                <label class="form-label">Status Filter</label>
                                <select class="form-control" name="status_filter" onchange="this.form.submit()">
                                    <option value="">All Statuses</option>
                                    <?php foreach ($status_options as $status): ?>
                                        <option value="<?= htmlspecialchars($status) ?>"
                                            <?= ($selected_status !== '' && $selected_status === $status) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($status) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Export Button -->
                            <div class="filter-item-button">
                                <a href="export_product.php?category=<?= $selected_category ?>&status=<?= urlencode($selected_status) ?>" 
                                    class="btn btn-success">
                                    Export to Excel
                                    </a>
                            </div>

                            <!-- Reset Button (If filters are active) -->
                            <?php if ($selected_category !== '' || $selected_status !== ''): ?>
                                <div class="filter-item-button">
                                    <a href="branch_stock.php" class="btn btn-secondary">
                                        Reset Filters
                                    </a>
                                </div>
                            <?php endif; ?>

                        </form>
                    </div>
                </div>
                <!-- END FILTER CARD -->


    </div>







    <div class="card">
        <div class="card-header">BRANCH STOCK INVENTORY</div>
        
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Product Name</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Qty</th>
                    <th>Expiration</th>
                    <th>Status</th>
                    <!-- <th style="text-align: center;">Action</th> -->
                </tr>
            </thead>
            <tbody>
    <?php if(!empty($display_products)): ?>
        <?php foreach($display_products as $row): 
            // Logic for status classes
            $statusClass = "status-good";
            $statusText = $row['display_status']; // Use the computed status from step 5
            
            if($statusText == 'Expired') { 
                $statusClass = "status-critical"; 
            } elseif($statusText == 'Monitored') { 
                $statusClass = "status-monitored"; 
            }
        ?>
        <tr>
            <td><?php echo $row['id']; ?></td>
            <td>
                <strong><?php echo htmlspecialchars($row['product_name']); ?></strong>
                <?php if(isset($row['lp_tier']) && $row['lp_tier'] == 'T1'): ?><span class="badge-t1">T1</span><?php endif; ?>
                <?php if(isset($row['lp_tier']) && $row['lp_tier'] == 'T2'): ?><span class="badge-t2">T2</span><?php endif; ?>
            </td>
            <td><?php echo htmlspecialchars($row['category_name'] ?? 'Uncategorized'); ?></td>
            <td>₱<?php echo number_format($row['price'], 2); ?></td>
            <td><?php echo $row['quantity']; ?></td>
            <td><?php echo !empty($row['expiration']) ? $row['expiration'] : 'N/A'; ?></td>
            <td><span class="status-pill <?php echo $statusClass; ?>"><?php echo $statusText; ?></span></td>
        </tr>
        <?php endforeach; ?>
    <?php else: ?>
        <tr><td colspan="7" style="text-align:center; padding: 30px;">No products found for this branch or filter.</td></tr>
    <?php endif; ?>
</tbody>
        </table>

        <div class="pagination-container">
            <div style="font-size: 14px; color: #6b7280;">
                Showing <?php echo ($start + 1); ?> to <?php echo min($start + $limit, $total_results); ?> of <?php echo $total_results; ?> products
            </div>
            <div>
                <a href="?page=<?php echo max(1, $page - 1); ?>" class="page-link">Previous</a>
                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?page=<?php echo $i; ?>" class="page-link <?php echo ($page == $i) ? 'active' : ''; ?>"><?php echo $i; ?></a>
                <?php endfor; ?>
                <a href="?page=<?php echo min($total_pages, $page + 1); ?>" class="page-link">Next</a>
            </div>
        </div>
    </div>
</div>

<script>
// function toggleDropdown(event, button) {
//     event.stopPropagation();
//     const currentMenu = button.nextElementSibling;
    
//     // Close all other menus
//     document.querySelectorAll('.dropdown-content').forEach(menu => {
//         if (menu !== currentMenu) menu.classList.remove('show');
//     });

//     currentMenu.classList.toggle('show');
// }

// Close menu if user clicks outside
// window.onclick = function(event) {
//     if (!event.target.matches('.three-dots-btn')) {
//         document.querySelectorAll('.dropdown-content').forEach(menu => menu.classList.remove('show'));
//     }
// }
</script>
</body>
</html>