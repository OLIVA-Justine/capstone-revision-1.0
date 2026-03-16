<?php
session_start();
include 'db.php';

// Check if admin is logged in
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit();
}

// Get branches for dropdown
$branches = [];
$branch_query = $conn->query("SELECT id, branch_name FROM branches WHERE status = 'active' ORDER BY branch_name");
if ($branch_query) {
    while ($b = $branch_query->fetch_assoc()) {
        $branches[] = $b;
    }
}

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $limit;

// Filters
$branch_filter = $_GET['branch_filter'] ?? '';
$position_filter = $_GET['position_filter'] ?? '';

// Build query
$sql = "SELECT u.*, b.branch_name 
        FROM tbl_users u 
        LEFT JOIN branches b ON u.branch_id = b.id 
        WHERE 1=1";

$params = [];
$types = "";

if ($branch_filter !== '') {
    $sql .= " AND u.branch_id = ?";
    $params[] = $branch_filter;
    $types .= "i";
}

if ($position_filter !== '') {
    $sql .= " AND u.position = ?";
    $params[] = $position_filter;
    $types .= "s";
}

$sql .= " ORDER BY u.created_at DESC";

// Get all users for counting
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

$users = [];
$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}

// Position options
$positions = ['Admin', 'User'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Branch Users</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    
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
            border-bottom: 1px solid #e5e7eb;
        }

        .card-body {
            padding: 25px;
        }

        /* Form Styles */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-label {
            display: block;
            font-size: 12px;
            margin-bottom: 8px;
            color: #374151;
            font-weight: 600;
            text-transform: uppercase;
        }

        .form-control {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
            color: #374151;
            transition: all 0.2s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }

        /* Buttons */
        .btn {
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            font-size: 14px;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
            text-decoration: none;
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background: #4338ca;
        }

        .btn-secondary {
            background: #6b7280;
            color: white;
        }

        .btn-success {
            background: #10b981;
            color: white;
        }

        .btn-group {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }

        /* Table Styles */
        table.dataTable { 
            width: 100% !important; 
            border-collapse: collapse !important; 
            border: none !important; 
        }
        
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

        /* Status Badges */
        .badge {
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .badge-admin {
            background: #dbeafe;
            color: #1e40af;
        }

        .badge-manager {
            background: #dcfce7;
            color: #166534;
        }

        .badge-staff {
            background: #fef3c7;
            color: #92400e;
        }

        .badge-cashier {
            background: #f3e8ff;
            color: #6b21a8;
        }

        /* Dropdown */
        .dropdown {
            position: relative;
            display: inline-block;
        }

        .three-dots-btn {
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            color: #9ca3af;
            padding: 5px 10px;
        }

        .dropdown-content {
            display: none;
            position: absolute;
            right: 0;
            background-color: white;
            min-width: 160px;
            box-shadow: 0px 8px 16px rgba(0,0,0,0.1);
            z-index: 1001;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
        }

        .dropdown-content a {
            color: #374151;
            padding: 10px 15px;
            text-decoration: none;
            display: block;
            font-size: 13px;
            text-align: left;
        }

        .dropdown-content a:hover {
            background-color: #f3f4f6;
        }

        .show {
            display: block !important;
        }

        /* Filter Section */
        .filter-card-body {
            padding: 25px;
        }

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

        /* Pagination */
        .pagination-container {
            padding: 15px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid #e5e7eb;
        }

        .page-link {
            padding: 6px 12px;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            text-decoration: none;
            color: #374151;
            font-size: 13px;
            margin: 0 2px;
        }

        .page-link.active {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        /* Alert Messages */
        .alert {
            padding: 12px 16px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .alert-success {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }

        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .filter-flex-group {
                flex-direction: column;
            }
            
            .filter-item {
                width: 100%;
            }
        }
    </style>
</head>
<body>

<?php include "sidebar.php"; ?>

<div class="main-content">
    <div class="content-wrapper">
        
        <!-- Page Header -->
        <div class="page-header">
            <h1>👥 Manage Branch Users</h1>
            <p>Create and manage user accounts for different branches</p>
        </div>

        <?php if(isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success">
                ✅ <?= htmlspecialchars($_SESSION['success_message']) ?>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <?php if(isset($_SESSION['errors'])): ?>
            <div class="alert alert-error">
                <?php foreach($_SESSION['errors'] as $error): ?>
                    <p>❌ <?= htmlspecialchars($error) ?></p>
                <?php endforeach; ?>
            </div>
            <?php unset($_SESSION['errors']); ?>
        <?php endif; ?>

        <!-- Create User Form -->
        <div class="card">
            <div class="card-header">Create New User Account</div>
            <div class="card-body">
                <form method="POST" action="process_create_user.php">
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">First Name</label>
                            <input type="text" class="form-control" name="firstname" placeholder="justine" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Last Name</label>
                            <input type="text" class="form-control" name="lastname" placeholder="oli" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" name="username" placeholder="" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Password</label>
                            <input type="password" class="form-control" name="password" placeholder="••••••••" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Position</label>
                            <select class="form-control" name="position" required>
                                <option value="">Select Position</option>
                                <?php foreach($positions as $pos): ?>
                                    <option value="<?= htmlspecialchars($pos) ?>"><?= htmlspecialchars($pos) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Assign Branch</label>
                            <select class="form-control" name="branch_id" required>
                                <option value="">Select Branch</option>
                                <?php foreach($branches as $branch): ?>
                                    <option value="<?= $branch['id'] ?>"><?= htmlspecialchars($branch['branch_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="btn-group">
                        <button type="reset" class="btn btn-secondary">Clear Form</button>
                        <button type="submit" class="btn btn-primary">➕ Create User</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Filter Card -->
        <div class="card">
            <div class="filter-card-body">
                <form method="GET" class="filter-flex-group">
                    
                    <div class="filter-item">
                        <label class="form-label">Branch Filter</label>
                        <select class="form-control" name="branch_filter" onchange="this.form.submit()">
                            <option value="">All Branches</option>
                            <?php foreach($branches as $branch): ?>
                                <option value="<?= $branch['id'] ?>" <?= ($branch_filter == $branch['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($branch['branch_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-item">
                        <label class="form-label">Position Filter</label>
                        <select class="form-control" name="position_filter" onchange="this.form.submit()">
                            <option value="">All Positions</option>
                            <?php foreach($positions as $pos): ?>
                                <option value="<?= $pos ?>" <?= ($position_filter == $pos) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($pos) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <?php if($branch_filter !== '' || $position_filter !== ''): ?>
                        <div class="filter-item-button">
                            <a href="manage_branch.php" class="btn btn-secondary">Reset Filters</a>
                        </div>
                    <?php endif; ?>

                </form>
            </div>
        </div>

        <!-- Users Table -->
        <div class="card">
            <div class="card-header">All Users</div>

            <table class="dataTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Username</th>
                        <th>Branch</th>
                        <th>Position</th>
                        <th>Created</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(!empty($users)): ?>
                        <?php foreach($users as $user): 
                            // Determine badge class
                            $badge_class = match($user['position']) {
                                'Admin' => 'badge-admin',
                                'Branch Manager' => 'badge-manager',
                                'Branch Staff' => 'badge-staff',
                                'Cashier' => 'badge-cashier',
                                default => 'badge-staff'
                            };
                        ?>
                        <tr>
                            <td>#<?= $user['id'] ?></td>
                            <td><strong><?= htmlspecialchars($user['firstname'] . ' ' . $user['lastname']) ?></strong></td>
                            <td><?= htmlspecialchars($user['username']) ?></td>
                            <td><?= htmlspecialchars($user['branch_name'] ?? 'Unassigned') ?></td>
                            <td><span class="badge <?= $badge_class ?>"><?= htmlspecialchars($user['position']) ?></span></td>
                            <td><?= date('M d, Y', strtotime($user['created_at'])) ?></td>
                            <td>
                                <div class="dropdown">
                                    <button type="button" class="three-dots-btn" onclick="toggleDropdown(event, this)">⋮</button>
                                    <div class="dropdown-content">
                                        <a href="edit_user.php?id=<?= $user['id'] ?>">✏️ Edit User</a>
                                        <a href="reset_password.php?id=<?= $user['id'] ?>">🔑 Reset Password</a>
                                        <hr style="border:0; border-top:1px solid #eee; margin:5px 0;">
                                        <a href="delete_user.php?id=<?= $user['id'] ?>" style="color: #dc2626;" onclick="return confirm('Delete this user?')">🗑️ Delete</a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align:center; padding: 40px; color: #6b7280;">
                                No users found. Create your first user account above!
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <div class="pagination-container">
                <div style="font-size: 14px; color: #6b7280;">
                    Showing <?php echo ($start + 1); ?> to <?php echo min($start + $limit, $total_results); ?> of <?php echo $total_results; ?> users
                </div>
                <div>
                    <?php 
                    $params_str = http_build_query([
                        'branch_filter' => $branch_filter,
                        'position_filter' => $position_filter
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

<script>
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