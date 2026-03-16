<?php
include '../db.php';

/**
 * EXPIRY FALLBACK STATUS
 */
function getExpiryStatus($exp_date) {
    if (empty($exp_date) || $exp_date == '0000-00-00') return 'Good';

    try {
        $today = new DateTimeImmutable('today');
        $expiration = new DateTimeImmutable($exp_date);
    } catch (Exception $e) {
        return 'Good';
    }

    if ($expiration < $today) return 'Expired';

    $diff = $today->diff($expiration);
    if ($diff->invert === 0 && $diff->days <= 7) return 'Due';

    return 'Good';
}

/**
 * LP ACTION → STATUS LABEL
 */
function getLpStatusLabel($lp_action, $expiration) {
    switch ($lp_action) {
        case 'discount_50': return '50% Off';
        case 'b1t1':        return 'Buy 1 Take 1';
        case 'clearance':   return 'Clearance Sale';
        case 'sold':        return 'Confirmed Sold';
        case 'waste':       return 'Expired / Waste';
        default:            return getExpiryStatus($expiration);
    }
}

/**
 * CATEGORIES
 */
function getCategories($conn) {
    $cats = [];
    $res = $conn->query("SELECT id_category, name FROM tbl_category ORDER BY name");
    if ($res) {
        while ($r = $res->fetch_assoc()) $cats[] = $r;
    }
    return $cats;
}

/* FILTERS */
$selected_category = $_GET['category_filter'] ?? '';
$selected_tier = $_GET['tier_filter'] ?? '';

/* SQL */
$sql = "
    SELECT 
        p.id_prod,
        p.product_name AS product_name,
        p.quantity,
        p.expiration,
        p.lp_tier,
        p.lp_action,
        p.lp_active,
        c.name AS category_name
    FROM branch_product p
    LEFT JOIN tbl_category c ON p.id_category = c.id_category
    WHERE p.lp_active = 1
";

$params = [];
$types = "";

if ($selected_category !== '') {
    $sql .= " AND p.id_category = ?";
    $params[] = $selected_category;
    $types .= "i";
}

if ($selected_tier !== '') {
    $sql .= " AND p.lp_tier = ?";
    $params[] = $selected_tier;
    $types .= "s";
}

$sql .= " ORDER BY p.id_prod DESC";

$filtered_products = [];
$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$res = $stmt->get_result();

while ($row = $res->fetch_assoc()) {
    $row['status'] = getLpStatusLabel(
        $row['lp_action'] ?? 'none',
        $row['expiration']
    );
    $filtered_products[] = $row;
}

$categories = getCategories($conn);
$tier_options = ['T1','T2'];

// PAGINATION
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $limit;
$total_results = count($filtered_products);
$total_pages = ceil($total_results / $limit);
$filtered_products = array_slice($filtered_products, $start, $limit);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <link rel="stylesheet" href="../style.css">
    <script type="text/javascript" src="src/app.js" defer></script>
    <script type="text/javascript" src="../src/light_up.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <title>Expiry Stock</title>

    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/2.0.8/css/dataTables.dataTables.min.css">

<style>
    /* --- Core Responsive Layout --- */
    * {
        box-sizing: border-box;
    }
    
    body {
        font-family: 'Poppins', sans-serif;
        -webkit-font-smoothing: antialiased;
        background: rgba(71, 147, 227, 1);
        margin: 0;
        display: flex; /* Helps sidebar and content sit side-by-side */
    }

    /* Adjusts the body area relative to your sidebar */
    .main-content-area {
        flex: 1; 
        width: 100%;
        min-height: 100vh;
        padding-top: 80px; /* Space for top header if any */
        padding-bottom: 40px;
        transition: all 0.3s ease;
    }

    .content-center-wrapper {
        width: 95%;
        max-width: 1500px; /* Limits width on ultra-wide screens */
        margin: 0 auto;
    }

    /* --- Responsive Cards --- */
    .card-container, .card {
        width: 100%;
        background-color: white;
        border-radius: 8px;
        box-shadow: 0px 10px 20px rgba(0, 0, 0, 0.1);
        border: 1px solid #e5e7eb;
        margin-bottom: 30px;
        overflow: hidden;
    }

    /* --- Responsive Filters --- */
    .filter-card-body { padding: 25px; }
    .filter-header { font-size: 20px; font-weight: bold; margin-bottom: 20px; color: #374151; }
    
    .filter-flex-group {
        display: flex;
        gap: 15px;
        align-items: flex-end;
        flex-wrap: wrap; /* Allows filters to stack on mobile */
    }

    .filter-item { flex: 1 1 200px; }
    .filter-item-button { flex: 0 0 auto; }

    .form-label { display: block; font-size: 12px; margin-bottom: 5px; color: #6b7280; font-weight: 600; text-transform: uppercase; }
    .form-control { width: 100%; padding: 8px; border: 1px solid #e5e7eb; border-radius: 6px; font-size: 13px; height: 40px; }

    /* --- Buttons --- */
    .btn { padding: 8px 16px; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; border: none; height: 40px; display: inline-flex; align-items: center; text-decoration: none; transition: 0.2s; }
    .btn-success { background: #10b981; color: white; }
    .btn-secondary { background: #6b7280; color: white; }

    /* --- Table Styles --- */
    .card-header { padding: 25px; border-bottom: 1px solid #e5e7eb; }
    .header-title { font-weight: bold; color: #374151; font-size: 20px; }

    /* CRITICAL: Horizontal scroll for table on small screens */
    .table-responsive {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    table { width: 100%; border-collapse: collapse; min-width: 900px; }
    th { background: #f9fafb; padding: 12px 20px; font-size: 13px; color: #6b7280; text-align: left; border-bottom: 1px solid #e5e7eb; }
    td { padding: 12px 20px; border-bottom: 1px solid #f3f4f6; font-size: 14px; color: #374151; }

    /* Statuses & Rows */
    .row-urgent { background-color: #fef2f2 !important; }
    .row-warning { background-color: #fefce8 !important; }
    .row-expired { background-color: #f9fafb !important; color: #9ca3af; text-decoration: line-through; }
    .status-Good { color: #16a34a; font-weight: 600; }
    .status-Due { color: #eab308; font-weight: 600; }
    .status-Expired { color: #dc2626; font-weight: 600; }
    .badge-tier { padding: 4px 10px; border-radius: 4px; font-size: 11px; font-weight: 600; display: inline-block; text-transform: uppercase; }
    .badge-tier.t1 { background: #dc2626; color: white; }
    .badge-tier.t2 { background: #f97316; color: white; }
    .font-bold { font-weight: 600; }

    /* Dropdown */
    .dropdown { position: relative; display: inline-block; }
    .three-dots-btn { background: none; border: none; font-size: 20px; cursor: pointer; color: #6b7280; }
    .dropdown-content { display: none; position: absolute; right: 0; background-color: #fff; min-width: 200px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); z-index: 100; border-radius: 6px; border: 1px solid #e5e7eb; }
    .dropdown-content.show { display: block; }
    .dropdown-content a { color: #374151; padding: 12px 16px; text-decoration: none; display: block; font-size: 13px; }
    .dropdown-content a:hover { background: #f9fafb; }

    /* Pagination */
    .pagination-container { padding: 15px 25px; background: #fff; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
    .pagination-links { display: flex; gap: 5px; }
    .page-link { padding: 6px 12px; border: 1px solid #d1d5db; border-radius: 4px; text-decoration: none; color: #374151; font-size: 13px; }
    .page-link.active { background: #494fff; color: white; border-color: #494fff; }
    .page-link.disabled { color: #9ca3af; pointer-events: none; background: #f9fafb; }
</style>
</head>
<body>

    <?php include "branch-sidebar.php"; ?>

    <div class="main-content-area">
        <div class="content-center-wrapper">

            <div class="card-container">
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
                            <label class="form-label">Tier Filter</label>
                            <select class="form-control" name="tier_filter" onchange="this.form.submit()">
                                <option value="">All Tiers</option>
                                <?php foreach ($tier_options as $tier): ?>
                                    <option value="<?= htmlspecialchars($tier) ?>" 
                                        <?= ($selected_tier === $tier) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($tier) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="filter-item-button">
                            <a href="export_product.php?category=<?= urlencode((string)$selected_category) ?>&tier=<?= urlencode((string)$selected_tier) ?>" class="btn btn-success">
                                Export to Excel
                            </a>
                        </div>

                        <?php if ($selected_category !== '' || $selected_tier !== ''): ?>
                            <div class="filter-item-button">
                                <a href="branch-expirystock.php" class="btn btn-secondary">Reset Filters</a>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <div class="header-title">Product Expiration Monitoring</div>
                </div>

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Category</th>
                                <th>Qty</th>
                                <th>Expiry Date</th>
                                <th style="text-align:center">Days Left</th>
                                <th style="text-align:center">Tier</th>
                                <th style="text-align:center">Status</th>
                                <th style="text-align:center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(!empty($filtered_products)): ?>
                                <?php foreach ($filtered_products as $row):
                                    $lpTier = $row['lp_tier'] ?? '';
                                    $saleTag = $row['pstatus'] ?? '';
                                    $days_left = "N/A";
                                    $row_class = "";

                                    if (!empty($row['expiration'])) {
                                        $days_left = floor((strtotime($row['expiration']) - time()) / 86400);
                                        if ($days_left <= 0) $row_class = "row-expired";
                                        elseif ($days_left <= 7) $row_class = "row-urgent";
                                        elseif ($days_left <= 30) $row_class = "row-warning";
                                    }
                                ?>
                                <tr class="<?= $row_class ?>">
                                    <td class="font-bold"><?= htmlspecialchars($row['product_name']) ?></td>
                                    <td><?= htmlspecialchars($row['category_name']) ?></td>
                                    <td><?= (int)$row['quantity'] ?></td>
                                    <td><?= $row['expiration'] ?: 'N/A' ?></td>
                                    <td style="text-align:center"><strong><?= is_numeric($days_left) ? $days_left.'d' : 'N/A' ?></strong></td>
                                    <td style="text-align:center">
                                        <span class="badge-tier <?= strtolower($row['lp_tier']) ?>">
                                            <?= $row['lp_tier'] ?>
                                        </span>
                                    </td>
                                    <td style="text-align:center" class="<?= $row['lp_action'] === 'sold' ? 'status-Good' : ($row['lp_action'] === 'waste' ? 'status-Expired' : '') ?>">
                                        <?= htmlspecialchars($row['status']) ?>
                                    </td>
                                    <td style="text-align:center">
                                        <div class="dropdown">
                                            <button class="three-dots-btn" onclick="toggleDropdown(event,this)">⋮</button>
                                            <div class="dropdown-content">
                                                <?php if ($saleTag !== 'SOLD'): ?>
                                                    <a href="process_lp.php?id=<?= $row['id_prod'] ?>&action=sold" style="color: #16a34a; font-weight: bold;">✅ Confirmed Sold</a>
                                                    <a href="process_lp.php?id=<?= $row['id_prod'] ?>&action=waste" style="color: #dc2626;">🗑️ Mark as Waste</a>
                                                    <a href="process_lp.php?id=<?= $row['id_prod'] ?>&action=reset" style="font-size: 11px;">❌ Not an LP Risk</a>
                                                <?php else: ?>
                                                    <a href="process_lp.php?id=<?= $row['id_prod'] ?>&action=reset">🔄 Undo / Re-list</a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="8" style="text-align:center; padding: 20px;">No products found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="pagination-container">
                    <div class="pagination-info">
                        Showing <?= ($start + 1) ?> to <?= min($start + $limit, $total_results) ?> of <?= $total_results ?> entries
                    </div>
                    <div class="pagination-links">
                        <a href="?page=<?= max(1, $page - 1) ?>" class="page-link <?= ($page <= 1) ? 'disabled' : '' ?>">Prev</a>
                        <?php for($i = 1; $i <= $total_pages; $i++): ?>
                            <a href="?page=<?= $i ?>" class="page-link <?= ($page == $i) ? 'active' : '' ?>"><?= $i ?></a>
                        <?php endfor; ?>
                        <a href="?page=<?= min($total_pages, $page + 1) ?>" class="page-link <?= ($page >= $total_pages) ? 'disabled' : '' ?>">Next</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script>
        function toggleDropdown(event, btn) {
            event.stopPropagation();
            document.querySelectorAll('.dropdown-content').forEach(menu => {
                if (menu !== btn.nextElementSibling) menu.classList.remove('show');
            });
            btn.nextElementSibling.classList.toggle('show');
        }
        document.addEventListener('click', function(e) {
            if (!e.target.matches('.three-dots-btn')) {
                document.querySelectorAll('.dropdown-content').forEach(m => m.classList.remove('show'));
            }
        });
    </script>
</body>
</html>