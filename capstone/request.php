<?php 
session_start();
include 'db.php';

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $limit;

// Filters
$status_filter = $_GET['status_filter'] ?? '';
$branch_filter = $_GET['branch_filter'] ?? '';
$priority_filter = $_GET['priority_filter'] ?? '';

// Build query
$sql = "SELECT 
    sr.id,
    sr.request_id,
    sr.title,
    sr.priority,
    sr.status,
    sr.notes,
    sr.created_at,
    sr.branch_id,
    b.branch_name,
    COUNT(sri.id) as item_count,
    SUM(sri.quantity * sri.unit_price) as total_cost
FROM stock_requests sr
LEFT JOIN branches b ON sr.branch_id = b.id
LEFT JOIN stock_request_items sri ON sr.id = sri.request_id
WHERE 1=1";

$params = [];
$types = "";

if ($status_filter !== '') {
    $sql .= " AND sr.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if ($branch_filter !== '') {
    $sql .= " AND sr.branch_id = ?";
    $params[] = $branch_filter;
    $types .= "i";
}

if ($priority_filter !== '') {
    $sql .= " AND sr.priority = ?";
    $params[] = $priority_filter;
    $types .= "s";
}

$sql .= " GROUP BY sr.id ORDER BY sr.created_at DESC";

// Get all requests for counting
$stmt_all = $conn->prepare($sql);
if (!empty($params)) {
    $stmt_all->bind_param($types, ...$params);
}
$stmt_all->execute();
$all_results = $stmt_all->get_result();
$total_results = $all_results->num_rows;
$total_pages = ceil($total_results / $limit);

// Get paginated results
$sql .= " LIMIT ?, ?";
$params[] = $start;
$params[] = $limit;
$types .= "ii";

$filtered_requests = [];
$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $filtered_requests[] = $row;
}

// Get branches for filter
$branches = [];
$branch_query = $conn->query("SELECT id, branch_name FROM branches ORDER BY branch_name");
if ($branch_query) {
    while ($b = $branch_query->fetch_assoc()) {
        $branches[] = $b;
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Requests - Admin</title>
    <link rel="stylesheet" href="style.css">
    <script type="text/javascript" src="src/app.js" defer></script>
    <script type="text/javascript" src="src/light_up.js" defer></script>
    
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
            min-height: 100vh;
        }

        .content-wrapper {
            max-width: 1600px;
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

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            border: 1px solid #e5e7eb;
        }

        .stat-label {
            font-size: 13px;
            color: #6b7280;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        .stat-value {
            font-size: 28px;
            font-weight: 700;
            color: #374151;
        }

        .stat-icon {
            font-size: 24px;
            margin-bottom: 10px;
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

        /* Filter Section */
        .filter-flex-group {
            display: flex;
            gap: 20px;
            align-items: flex-end;
            flex-wrap: wrap;
        }

        .filter-item {
            flex: 1 1 200px;
        }

        .filter-item-button {
            flex-grow: 0;
        }

        .form-label {
            display: block;
            font-size: 12px;
            margin-bottom: 5px;
            color: #6b7280;
            font-weight: 600;
            text-transform: uppercase;
        }

        .form-control {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
            height: 40px;
            color: #374151;
        }

        .form-control:focus {
            outline: none;
            border-color: #494fff;
            box-shadow: 0 0 0 3px rgba(73, 79, 255, 0.1);
        }

        /* Buttons */
        .btn {
            padding: 8px 16px;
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
            height: 40px;
        }

        .btn-success {
            background: #10b981;
            color: white;
        }

        .btn-success:hover {
            background: #059669;
        }

        .btn-secondary {
            background: #6b7280;
            color: white;
        }

        .btn-secondary:hover {
            background: #4b5563;
        }

        .btn-export {
            background: #f0ad4e;
            color: white;
        }

        .btn-export:hover {
            background: #ec971f;
        }

        /* Table Styles */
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
            font-weight: 600;
        }

        td {
            padding: 12px 20px;
            border-bottom: 1px solid #f3f4f6;
            font-size: 14px;
            color: #374151;
        }

        th:last-child, td:last-child {
            text-align: center;
        }

        tr:hover {
            background: #f9fafb;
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

        /* Priority Badges */
        .priority-high {
            background: #fee2e2;
            color: #991b1b;
        }

        .priority-medium {
            background: #fef3c7;
            color: #92400e;
        }

        .priority-low {
            background: #dbeafe;
            color: #1e40af;
        }

        /* Dropdown Actions */
        .dropdown {
            position: relative;
            display: inline-block;
        }

        .three-dots-btn {
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            padding: 0 10px;
            color: #6b7280;
            transition: color 0.2s;
        }

        .three-dots-btn:hover {
            color: #374151;
        }

       .dropdown-content {
        display: none;
        position: absolute;
        right: 10px;          /* Align near the three dots */
        top: 30px;            /* Push it below the dots */
        background-color: #ffffff;
        min-width: 210px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        z-index: 9999;        /* Force it to the very top layer */
        border-radius: 8px;
        border: 1px solid #e5e7eb;
        padding: 10px 0;
        }

        /* 3. CRITICAL: Prevent the table from cutting off the menu */
        .card {
            overflow: visible !important; /* Change from hidden to visible */
        }

        td {
            overflow: visible !important;
            position: relative; /* Helps z-index calculation */
        }

        .dropdown-content.show {
            display: block;
        }

        .dropdown-content a {
            color: #374151;
            padding: 12px 16px;
            text-decoration: none;
            display: block;
            font-size: 14px;
            transition: background 0.2s;
        }

        .dropdown-content a:hover {
            background-color: #f3f4f6;
        }

        .dropdown-content hr {
            margin: 0;
            border: none;
            border-top: 1px solid #e5e7eb;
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

        /* Font weight */
        .font-bold {
            font-weight: 600;
            color: #1f2937;
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 15px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .filter-flex-group {
                flex-direction: column;
            }

            .filter-item {
                width: 100%;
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

<?php include "sidebar.php"; ?>

<div class="main-content">
    <div class="content-wrapper">
        
        <!-- Page Header -->
        <div class="page-header">
            <h1>Stock Requests Management</h1>
            <p>Review and manage branch requests</p>
        </div>

        <!-- Stats Overview -->
        <!-- <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">⏳</div>
                <div class="stat-label">Pending Requests</div>
                <div class="stat-value">8</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">✅</div>
                <div class="stat-label">Approved Today</div>
                <div class="stat-value">5</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🚨</div>
                <div class="stat-label">High Priority</div>
                <div class="stat-value"></div>
            </div> -->
            <!-- <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-label">Total Value</div>
                <div class="stat-value">₱45.2K</div>
            </div> -->
        </div>

        <!-- Filter Card -->
        <div class="card">
            <div class="card-body">
                <form method="GET" class="filter-flex-group">
                    
                    <div class="filter-item">
                        <label class="form-label">Branch Filter</label>
                        <select class="form-control" name="branch_filter" onchange="this.form.submit()">
                            <option value="">All Branches</option>
                            <?php foreach ($branches as $branch): ?>
                                <option value="<?= $branch['id'] ?>" <?= ($branch_filter == $branch['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($branch['branch_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-item">
                        <label class="form-label">Status Filter</label>
                        <select class="form-control" name="status_filter" onchange="this.form.submit()">
                            <option value="">All Statuses</option>
                            <option value="pending" <?= ($status_filter == 'pending') ? 'selected' : '' ?>>Pending</option>
                            <option value="approved" <?= ($status_filter == 'approved') ? 'selected' : '' ?>>Approved</option>
                            <option value="rejected" <?= ($status_filter == 'rejected') ? 'selected' : '' ?>>Rejected</option>
                            <option value="completed" <?= ($status_filter == 'completed') ? 'selected' : '' ?>>Completed</option>
                        </select>
                    </div>

                    <div class="filter-item">
                        <label class="form-label">Priority Filter</label>
                        <select class="form-control" name="priority_filter" onchange="this.form.submit()">
                            <option value="">All Priorities</option>
                            <option value="high" <?= ($priority_filter == 'high') ? 'selected' : '' ?>>High</option>
                            <option value="medium" <?= ($priority_filter == 'medium') ? 'selected' : '' ?>>Medium</option>
                            <option value="low" <?= ($priority_filter == 'low') ? 'selected' : '' ?>>Low</option>
                        </select>
                    </div>

                    <div class="filter-item-button">
                        <a href="export_requests.php" class="btn btn-export">EXPORT TO EXCEL</a>
                    </div>

                    <?php if ($status_filter !== '' || $branch_filter !== '' || $priority_filter !== ''): ?>
                        <div class="filter-item-button">
                            <a href="request.php" class="btn btn-secondary">Reset Filters</a>
                        </div>
                    <?php endif; ?>

                </form>
            </div>
        </div>

        <!-- Requests Table -->
        <div class="card">
            <div class="card-header">
                <div class="header-title">All Stock Requests</div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Request ID</th>
                        <th>Branch</th>
                        <th>Title</th>
                        <th>Date</th>
                        <th>Priority</th>
                        <th>Items</th>
                        <th>Total Cost</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(!empty($filtered_requests)): ?>
                        <?php foreach ($filtered_requests as $request): ?>
                            <tr>
                                <td class="font-bold"><?= htmlspecialchars($request['request_id']) ?></td>
                                <td><?= htmlspecialchars($request['branch_name']) ?></td>
                                <td><?= htmlspecialchars($request['title']) ?></td>
                                <td><?= date('M d, Y', strtotime($request['created_at'])) ?></td>
                                <td>
                                    <span class="status-badge priority-<?= strtolower($request['priority']) ?>">
                                        <?= ucfirst($request['priority']) ?>
                                    </span>
                                </td>
                                <td><?= $request['item_count'] ?> items</td>
                                <td>₱<?= number_format($request['total_cost'], 2) ?></td>
                                <td>
                                    <span class="status-badge status-<?= strtolower($request['status']) ?>">
                                        <?= ucfirst($request['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="dropdown">
                                        <button class="three-dots-btn" onclick="toggleDropdown(event, this)">⋮</button>
                                               <div class="dropdown-content">
                                         <a href="javascript:void(0)" onclick="viewDetails(<?= $request['id'] ?>)" style="color:#494fff; font-weight:600;">
                                            🔍 View Details
                                        </a>
                                        
                                        <?php if ($request['status'] === 'pending'): ?>
                                            <hr>
                                            <a href="process_request.php?id=<?= $request['id'] ?>&action=approve" style="color: #16a34a; font-weight: 600;">✅ Approve</a>
                                            <a href="#" style="color: #dc2626; font-weight: 600;" onclick="confirmReject(<?= $request['id'] ?>)">❌ Reject</a>
                                        <?php endif; ?>

                                        <?php if ($request['status'] === 'approved'): ?>
                                            <hr>
                                            <a href="javascript:void(0)" onclick="openDeliverModal(<?= $request['id'] ?>)" style="color: #f59e0b; font-weight:600;">
                                                🚚 Deliver Stock
                                            </a>
                                        <?php endif; ?>

                                        <?php if (in_array($request['status'], ['completed', 'delivered'])): ?>
                                            <hr>
                                            <span style="color: #0369a1; font-weight: 600; padding: 12px 16px; display:block; font-size:13px;">📦 Order Finished</span>
                                        <?php endif; ?>

                                        <!-- <hr>
                                        <a href="print_request.php?id=<?= $request['id'] ?>" target="_blank">🖨️ Print Request</a> -->
                                        
                                        <?php if (in_array($request['status'], ['rejected', 'completed', 'delivered'])): ?>
                                            <hr>
                                            <a href="delete_request.php?id=<?= $request['id'] ?>" 
                                            style="color: #dc2626; font-weight: 600;" 
                                            onclick="return confirm('Delete this record permanently?')">
                                            🗑️ Delete Request
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                 </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" style="text-align:center; padding: 40px; color: #6b7280;">
                                No stock requests found.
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
                    <?php 
                    $params_str = http_build_query([
                        'status_filter' => $status_filter,
                        'branch_filter' => $branch_filter,
                        'priority_filter' => $priority_filter
                    ]);
                    ?>
                    <a href="?<?php echo $params_str; ?>&page=<?php echo max(1, $page - 1); ?>" class="page-link <?php echo ($page <= 1) ? 'disabled' : ''; ?>">Previous</a>
                    
                    <?php for($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?<?php echo $params_str; ?>&page=<?php echo $i; ?>" class="page-link <?php echo ($page == $i) ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>

                    <a href="?<?php echo $params_str; ?>&page=<?php echo min($total_pages, $page + 1); ?>" class="page-link <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">Next</a>
                </div>
            </div>
        </div>

    </div>
</div>


<!-- MODAL FOR VIEW DETAILS -->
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


<!-- MODAL FOR DELIVERY  -->
 <div id="deliverModal" class="modal" style="display:none; position:fixed; z-index:1000; left:0; top:0; width:100%; height:100%; background: rgba(0,0,0,0.5);">
    <div class="modal-content" style="background:#fff; margin:10% auto; padding:20px; width:60%; border-radius:8px; box-shadow: 0 4px 15px rgba(0,0,0,0.2);">
        <span onclick="closeDeliverModal()" style="float:right; cursor:pointer; font-size:24px;">&times;</span>
        <h3>Confirm Delivery Dispatch</h3>
        <hr>
        <div id="deliverDetails">
            <p>Loading details...</p>
        </div>
        <div style="text-align:right; margin-top:20px;">
            <form action="process_request.php" method="GET">
                <input type="hidden" name="id" id="deliver_request_id">
                <input type="hidden" name="action" value="deliver">
                <button type="button" onclick="closeDeliverModal()" style="padding:10px; margin-right:10px;">Cancel</button>
                <button type="submit" style="background:#16a34a; color:white; border:none; padding:10px 20px; border-radius:4px; cursor:pointer;">
                    Confirm & Deduct Stock
                </button>
            </form>
        </div>
    </div>
</div>

<script>
function toggleDropdown(event, button) {
    event.stopPropagation(); // Prevents the click from closing immediately
    
    // Close all other open dropdowns first
    document.querySelectorAll('.dropdown-content').forEach(content => {
        if (content !== button.nextElementSibling) {
            content.style.display = 'none';
        }
    });

    // Toggle the current one
    const menu = button.nextElementSibling;
    menu.style.display = (menu.style.display === 'block') ? 'none' : 'block';
}

// Close dropdown if user clicks anywhere else on the screen
window.onclick = function(event) {
    if (!event.target.matches('.three-dots-btn')) {
        document.querySelectorAll('.dropdown-content').forEach(content => {
            content.style.display = 'none';
        });
    }
}


    // MODAL JS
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
    fetch(`branch/view_request_details.php?id=${requestId}`)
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

function confirmReject(id) {
    let reason = prompt("Please enter the reason for rejection:");
    if (reason != null && reason != "") {
        window.location.href = `process_request.php?id=${id}&action=reject&reason=${encodeURIComponent(reason)}`;
    }
}



// MODAL JS FOR DELIVER
function openDeliverModal(requestId) {
    document.getElementById('deliver_request_id').value = requestId;
    document.getElementById('deliverModal').style.display = 'block';

    // Fetch product details using Fetch API
    fetch('get_delivery_details.php?id=' + requestId)
        .then(response => response.text())
        .then(data => {
            document.getElementById('deliverDetails').innerHTML = data;
        });
}

function closeDeliverModal() {
    document.getElementById('deliverModal').style.display = 'none';
}
</script>

</body>
</html>