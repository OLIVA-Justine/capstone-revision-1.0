<?php
include "db.php";

// 1. Logic remains untouched
function getProductStatus($row) {
    // Check if product has lp_tier set
    $lpTier = $row['lp_tier'] ?? '';
    
    if ($lpTier === 'T1') {
        return 'Critical';
    } elseif ($lpTier === 'T2') {
        return 'Monitored';
    }
    
    // Check manual status
    if (!empty($row['pstatus']) && $row['pstatus'] === 'Expired') {
        return 'Expired';
    }
    
    // Check expiration date
    $exp_date = $row['expiration'];
    if (empty($exp_date)) return 'Good';
    
    $today = new DateTime('today');
    $expiration = new DateTime($exp_date);
    
    if ($expiration < $today) return 'Expired';
    $diff = $today->diff($expiration);
    if ($diff->days <= 14) return 'Monitored';
    
    return 'Good';
}

function getCategories($conn) {
    $sql = "SELECT id_category, name FROM tbl_category ORDER BY name";
    $res = $conn->query($sql);
    $cats = [];
    if ($res) {
        while ($r = $res->fetch_assoc()) { $cats[] = $r; }
    }
    return $cats;
}

// Updated status options to include Critical
$status_options = ['Critical', 'Good', 'Monitored', 'Expired'];
$selected_category = isset($_GET['category_filter']) ? (int)$_GET['category_filter'] : '';
$selected_status = isset($_GET['status_filter']) ? trim($_GET['status_filter']) : '';

$categories = getCategories($conn);

$sql = "
    SELECT 
        p.id_prod,
        p.name AS product_name,
        p.price,
        p.quantity,
        p.created_at,
        p.id_category,
        p.expiration,
        p.pstatus,
        p.lp_tier,
        c.name AS category_name
    FROM product p
    LEFT JOIN tbl_category c ON p.id_category = c.id_category
    WHERE 1=1
";

$params = [];
$types = "";
if ($selected_category !== 0 && $selected_category !== '') {
    $sql .= " AND p.id_category = ?";
    $params[] = $selected_category;
    $types .= "i";
}

$sql .= " ORDER BY p.id_prod DESC";

$filtered_products = [];
if ($stmt = $conn->prepare($sql)) {
    if (!empty($types)) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $computed_status = getProductStatus($row);
        // Filter based on selected status
        if ($selected_status === '' || $selected_status === $computed_status) {
            $row['display_status'] = $computed_status;
            $filtered_products[] = $row;
        }
    }
}

$limit = 7; 
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $limit;

// Count total from filtered products array
$total_results = count($filtered_products);
$total_pages = ceil($total_results / $limit);

// Now slice the array for current page
$filtered_products = array_slice($filtered_products, $start, $limit);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <title>Manage Product Stock</title>
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/2.0.8/css/dataTables.dataTables.min.css">

    <style>
        :root { 
            --primary-color: #4f46e5; 
            --bg-color: #f3f4f6; 
            --dark: #374151;
        }
        
        body { 
            margin: 0; 
            font-family: 'Poppins', sans-serif; 
            background: rgba(71, 147, 227, 1);
        }

        .content-center-wrapper {
            padding: 30px; box-sizing: border-box; min-height: 100vh;  
        }

        .card { 
            background: white; 
            border-radius: 12px; 
            box-shadow: 0 4px 6px rgba(0,0,0,0.05); 
            border: 1px solid #e5e7eb; 
            overflow: visible; 
            margin-bottom: 30px;
        }

        .card-header { 
            background: #fff; 
            padding: 20px 25px; 
            font-weight: bold; 
            color: #374151; 
            font-size: 18px; 
            border-radius: 12px 12px 0 0;
        }

        table.dataTable { width: 100% !important; border-collapse: collapse !important; border: none !important; }
        table.dataTable thead th { 
            background: #f9fafb !important; 
            padding: 12px 20px !important; 
            font-size: 13px !important; 
            color: #374151 !important; 
            text-align: center !important; 
            border-bottom: 1px solid #e5e7eb !important; 
            border-top: 1px solid #e5e7eb !important; 
            text-transform: uppercase !important; 
            vertical-align: middle !important;
        }
        table.dataTable tbody td { 
            padding: 15px 20px !important; 
            border-bottom: 1px solid #f3f4f6 !important; 
            font-size: 14px !important; 
            color: #374151 !important; 
            text-align: center !important; 
            vertical-align: middle !important;
        }

        .badge-t1 { background: #fee2e2; color: #991b1b; padding: 2px 8px; border-radius: 10px; font-size: 11px; font-weight: 700; margin-left: 8px; }
        .badge-t2 { background: #ffedd5; color: #9a3412; padding: 2px 8px; border-radius: 10px; font-size: 11px; font-weight: 700; margin-left: 8px; }
        
        .status-pill { padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; display: inline-block; }
        .status-good { background: #dcfce7; color: #166534; }
        .status-critical, .status-expired { background: #fee2e2; color: #991b1b; }
        .status-monitored { background: #fef9c3; color: #854d0e; }

        .dropdown { position: relative; display: inline-block;  }
        .three-dots-btn { background: none; border: none; font-size: 20px; cursor: pointer; color: #9ca3af; padding: 5px 10px; }
        .dropdown-content { 
            display: none; position: absolute; right: 0; background-color: white; min-width: 180px; 
            box-shadow: 0px 8px 16px rgba(0,0,0,0.1); z-index: 9999; border-radius: 8px; border: 1px solid #e5e7eb;
        }

        .dropdown-content a { color: #374151; padding: 10px 15px; text-decoration: none; display: block; font-size: 13px; text-align: left; }
        .dropdown-content a:hover { background-color: #f3f4f6; }
        .show { display: block !important; }

        .filter-card-body { padding: 25px; }
        .filter-header { font-size: 18px; font-weight: bold; margin-bottom: 20px; color: var(--dark); }
        .form-label { display: block; font-size: 12px; margin-bottom: 5px; color: #6b7280; font-weight: 600; text-transform: uppercase; }
        .form-control { width: 100%; padding: 8px; border: 1px solid #e5e7eb; border-radius: 6px; font-size: 13px; height: 40px; }
        
        .btn { padding: 8px 16px; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; border: none; height: 40px; display: inline-flex; align-items: center; }
        .btn-success { background: #10b981; color: white; }
        .btn-secondary { background: #6b7280; color: white; }

        .dataTables_wrapper .dataTables_paginate .paginate_button.current {
            background: var(--primary-color) !important; color: white !important; border: 1px solid var(--primary-color) !important; border-radius: 4px;
        }

        .card-header { font-size: 26px; font-weight: 600; padding: 20px 0px 20px 15px; color: var(--dark); font-family: var(--poppins); }
        .card-body { padding: 1rem; }
        .filter-header { font-size: 26px; font-weight: 600; margin-top: 15px; margin-bottom: 20px; color: var(--dark); font-family: var(--poppins); }
        .filter-flex-group { display: flex; gap: 20px; align-items: flex-end; flex-wrap: wrap; justify-content: flex-start; }
        .filter-item { flex: 1 1 200px; }
        .filter-item-button { flex-grow: 0; height: 38px; }

        .head-title { display: flex; align-items: center; justify-content: space-between; grid-gap: 16px; flex-wrap: wrap; margin-bottom: 30px; }
        .head-title .left h1 { font-size: 36px; font-weight: 600; margin-bottom: 10px; color: var(--dark); }
        .head-title .btn-download { height: 36px; padding: 0 16px; border-radius: 36px; background: var(--primary-color); color: white; display: flex; justify-content: center; align-items: center; gap: 10px; font-weight: 500; }

        .pagination-container { padding: 15px 25px; display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #e5e7eb; }
        .page-link { padding: 6px 12px; border: 1px solid #d1d5db; border-radius: 4px; text-decoration: none; color: #374151; font-size: 13px; margin: 0 2px; }
        .page-link.active { background: var(--primary-color); color: white; border-color: var(--primary-color); }

        /* --- RESPONSIVE STYLES --- */
        @media (max-width: 1200px) {
            .filter-flex-group { flex-direction: column; gap: 15px; align-items: stretch; }
            .filter-item, .filter-item-button { flex: 1 1 100%; }
            .head-title .left h1 { font-size: 28px; }
            .card-header, .filter-header { font-size: 22px; }
            table.dataTable thead th, table.dataTable tbody td { font-size: 12px !important; padding: 10px !important; }
        }

        @media (max-width: 768px) {
            .head-title { flex-direction: column; gap: 10px; }
            .head-title .btn-download { width: 100%; justify-content: center; }
            .card-header, .filter-header { font-size: 20px; }
            .status-pill { font-size: 11px; padding: 3px 8px; }
            table.dataTable thead th, table.dataTable tbody td { font-size: 11px !important; padding: 8px !important; }
        }

        @media (max-width: 480px) {
            .filter-card-body { padding: 10px; }
            .head-title .left h1 { font-size: 22px; }
            .filter-header, .card-header { font-size: 18px; }
            .status-pill { font-size: 10px; padding: 2px 6px; }
            .page-link { padding: 4px 8px; font-size: 11px; }
            #productTable_wrapper { overflow-x: auto; }
        }
    </style>
</head>
<body>

<?php include "sidebar.php"; ?>


<div class="content-center-wrapper">
    <div class="card">
        <!-- FILTER CARD -->
        <div class="card-container card-shadow">
            <div class="filter-card-body">
                <div class="filter-header">Product Filters</div>

                <form method="GET" class="filter-flex-group">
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

                    <div class="filter-item-button">
                        <a href="export_product.php?category=<?= urlencode((string)$selected_category) ?>&status=<?= urlencode((string)$selected_status) ?>" class="btn btn-success">Export to Excel</a>
                    </div>

                    <?php if ($selected_category !== '' || $selected_status !== ''): ?>
                        <div class="filter-item-button">
                            <a href="stock.php" class="btn btn-secondary">Reset Filters</a>
                        </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">STOCK INVENTORY</div>
        <div class="p-50 mt-10">
            <table id="productTable" class="display">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Qty</th>
                        <th>Expiry Date</th>
                        <th>Status</th>
                        <th style="text-align: center;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($filtered_products as $row): 
                        $isTiered = $row['lp_tier'] ?? ''; 
                        $displayStatus = $row['display_status'];
                        
                        $statusText = $displayStatus;
                        $statusClass = "status-good";

                        if ($displayStatus === 'Critical') {
                            $statusClass = "status-critical";
                        } elseif ($displayStatus === 'Monitored') {
                            $statusClass = "status-monitored";
                        } elseif ($displayStatus === 'Expired') {
                            $statusClass = "status-expired";
                        }
                    ?>
                    <tr>
                        <td>#<?= $row["id_prod"] ?></td>
                        <td>
                            <strong><?= htmlspecialchars($row["product_name"]) ?></strong>
                            <?php if($isTiered === 'T1'): ?><span class="badge-t1">T1</span><?php endif; ?>
                            <?php if($isTiered === 'T2'): ?><span class="badge-t2">T2</span><?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($row["category_name"] ?? 'Uncategorized') ?></td>
                        <td>₱<?= number_format((float)$row["price"], 2) ?></td>
                        <td><?= $row["quantity"] ?></td>
                        <td><?= !empty($row["expiration"]) ? $row["expiration"] : 'N/A' ?></td>
                        <td><span class="status-pill <?= $statusClass ?>"><?= $statusText ?></span></td>
                        <td style="text-align: center;">
                            <div class="dropdown">
                                <button type="button" class="three-dots-btn" onclick="toggleDropdown(event, this)">⋮</button>
                                <div class="dropdown-content">
                                    <a href="manage_stock.php?edit=<?= $row['id_prod'] ?>">Manage Stock</a>
                                    <hr style="border:0; border-top:1px solid #eee; margin:5px 0;">
                                    <?php if ($isTiered): ?>
                                        <a href="update_lp_status.php?id=<?= $row['id_prod'] ?>&tier=None" style="color: #6b7280; font-size: 11px;">Remove Monitoring</a>
                                    <?php endif; ?>
                                    <a href="update_lp_status.php?id=<?= $row['id_prod'] ?>&status=Expired" style="color: #d9534f;">Mark Expired</a>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="pagination-container">
                <div style="font-size: 14px; color: #6b7280;">
                    Showing <?php echo ($start + 1); ?> to <?php echo min($start + $limit, $total_results); ?> of <?php echo $total_results; ?> products
                </div>
                <div>
                    <?php 
                    $params_str = http_build_query([
                        'category_filter' => $selected_category,
                        'status_filter' => $selected_status
                    ]);
                    ?>
                    <a href="?<?php echo $params_str; ?>&page=<?php echo max(1, $page - 1); ?>" class="page-link">Previous</a>
                    <?php for($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?<?php echo $params_str; ?>&page=<?php echo $i; ?>" class="page-link <?php echo ($page == $i) ? 'active' : ''; ?>"><?php echo $i; ?></a>
                    <?php endfor; ?>
                    <a href="?<?php echo $params_str; ?>&page=<?php echo min($total_pages, $page + 1); ?>" class="page-link">Next</a>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script type="text/javascript" src="https://cdn.datatables.net/2.0.8/js/dataTables.min.js"></script>


<script>
$(document).ready(function () {
    // Check if DataTable is already initialized and destroy it first
    if ($.fn.DataTable.isDataTable('#productTable')) {
        $('#productTable').DataTable().destroy();
    }
    
    var table = $('#productTable').DataTable({
        scrollX: true,
        pageLength: 10,
        lengthChange: false,
        paging: false,
        info: false,
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Search products..."
        }
    });

    // Fix table on window resize
    $(window).on('resize', function() {
        table.columns.adjust().draw();
    });
});

function toggleDropdown(event, button) {
    event.stopPropagation();
    const currentMenu = button.nextElementSibling;
    document.querySelectorAll('.dropdown-content').forEach(menu => {
        if (menu !== currentMenu) menu.classList.remove('show');
    });
    currentMenu.classList.toggle('show');
}

window.onclick = function(event) {
    if (!event.target.matches('.three-dots-btn')) {
        document.querySelectorAll('.dropdown-content').forEach(menu => menu.classList.remove('show'));
    }
}
</script>
</body>
</html>