<?php
session_start();
include 'db.php';

// Check if admin is logged in
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit();
}

// Get filter parameters
$selected_branch = $_GET['branch_filter'] ?? '';
$date_range = $_GET['date_range'] ?? 'this_month';

// Calculate date range
$start_date = '';
$end_date = date('Y-m-d');

switch($date_range) {
    case 'today':
        $start_date = date('Y-m-d');
        break;
    case 'this_week':
        $start_date = date('Y-m-d', strtotime('-7 days'));
        break;
    case 'this_month':
        $start_date = date('Y-m-01');
        break;
    case 'last_month':
        $start_date = date('Y-m-01', strtotime('-1 month'));
        $end_date = date('Y-m-t', strtotime('-1 month'));
        break;
    case 'this_year':
        $start_date = date('Y-01-01');
        break;
}

// Build branch filter condition - Check if branch_id column exists
$has_branch_id = false;
$check_column = $conn->query("SHOW COLUMNS FROM sales LIKE 'branch_id'");
if ($check_column && $check_column->num_rows > 0) {
    $has_branch_id = true;
}

$branch_condition = "";
$branch_params = [];
if ($selected_branch !== '' && $has_branch_id) {
    $branch_condition = "AND s.branch_id = ?";
    $branch_params[] = $selected_branch;
}

// 1. Get total sales
$sql_total_sales = "
    SELECT COUNT(*) as total_sales, SUM(total_amount) as total_revenue
    FROM sales s
    WHERE s.sale_date BETWEEN ? AND ?
    $branch_condition
";
$stmt = $conn->prepare($sql_total_sales);
$params = [$start_date, $end_date];
if (!empty($branch_params)) $params = array_merge($params, $branch_params);
$stmt->bind_param(str_repeat('s', count($params)), ...$params);
$stmt->execute();
$result = $stmt->get_result();
$sales_data = $result->fetch_assoc();

// 2. Get pending requests count
$sql_pending = "SELECT COUNT(*) as pending FROM stock_requests WHERE status = 'pending'";
if ($selected_branch !== '') {
    $sql_pending .= " AND branch_id = ?";
}
$stmt_pending = $conn->prepare($sql_pending);
if ($selected_branch !== '') {
    $stmt_pending->bind_param("i", $selected_branch);
}
$stmt_pending->execute();
$pending_result = $stmt_pending->get_result();
$pending_data = $pending_result->fetch_assoc();

// 3. Get total products
if ($selected_branch !== '') {
    $sql_products = "SELECT SUM(quantity) as total_stock FROM branch_product WHERE branch_id = ?";
    $stmt_products = $conn->prepare($sql_products);
    $stmt_products->bind_param("i", $selected_branch);
    $stmt_products->execute();
    $product_result = $stmt_products->get_result();
} else {
    $sql_products = "SELECT SUM(quantity) as total_stock FROM product";
    $product_result = $conn->query($sql_products);
}
$product_data = $product_result->fetch_assoc();

// 4. Get top selling products
$sql_top_products = "
    SELECT 
        si.product_name,
        SUM(si.quantity) as total_sold,
        SUM(si.subtotal) as total_revenue,
        b.branch_name
    FROM sale_items si
    JOIN sales s ON si.sale_id = s.id
    LEFT JOIN branches b ON s.branch_id = b.id
    WHERE s.sale_date BETWEEN ? AND ?
    $branch_condition
    GROUP BY si.product_name, b.branch_name
    ORDER BY total_sold DESC
    LIMIT 10
";
$stmt_top = $conn->prepare($sql_top_products);
$stmt_top->bind_param(str_repeat('s', count($params)), ...$params);
$stmt_top->execute();
$top_products = $stmt_top->get_result();

// 5. Get branch performance
$sql_branch_perf = "
    SELECT 
        b.branch_name,
        COALESCE(COUNT(s.id), 0) as total_transactions,
        COALESCE(SUM(s.total_amount), 0) as total_revenue,
        (SELECT COUNT(*) FROM stock_requests WHERE branch_id = b.id AND status = 'pending') as pending_requests
    FROM branches b
    LEFT JOIN sales s ON " . ($has_branch_id ? "b.id = s.branch_id AND " : "") . "s.sale_date BETWEEN ? AND ?
    WHERE b.status = 'active'
    GROUP BY b.id, b.branch_name
    ORDER BY total_revenue DESC
";
$stmt_branch = $conn->prepare($sql_branch_perf);
$stmt_branch->bind_param("ss", $start_date, $end_date);
$stmt_branch->execute();
$branch_performance = $stmt_branch->get_result();

// 6. Get daily sales for chart (last 7 days)
$sql_chart = "
    SELECT 
        DATE(sale_date) as date,
        COUNT(*) as transactions,
        SUM(total_amount) as revenue
    FROM sales s
    WHERE sale_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    " . ($has_branch_id && $selected_branch !== '' ? "AND s.branch_id = ?" : "") . "
    GROUP BY DATE(sale_date)
    ORDER BY date ASC
";
$stmt_chart = $conn->prepare($sql_chart);
if ($has_branch_id && $selected_branch !== '') {
    $stmt_chart->bind_param("i", $selected_branch);
}
$stmt_chart->execute();
$chart_data = $stmt_chart->get_result();

$chart_labels = [];
$chart_values = [];
while ($row = $chart_data->fetch_assoc()) {
    $chart_labels[] = date('M d', strtotime($row['date']));
    $chart_values[] = $row['revenue'];
}

// Get branches for filter
$branches = [];
$branch_query = $conn->query("SELECT id, branch_name FROM branches WHERE status = 'active' ORDER BY branch_name");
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
    <title>Reports & Analytics</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

        /* Filter Card */
        .filter-card {
            background: white;
            border-radius: 12px;
            padding: 20px 25px;
            margin-bottom: 30px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            border: 1px solid #e5e7eb;
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-label {
            font-size: 12px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
            text-transform: uppercase;
        }

        .form-control {
            padding: 10px 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
            color: #374151;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            font-size: 14px;
            border: none;
            transition: all 0.2s;
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
        }

        .btn-export {
            background: #10b981;
            color: white;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            border: 1px solid #e5e7eb;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 15px;
        }

        .stat-icon.blue { background: #dbeafe; color: #1e40af; }
        .stat-icon.green { background: #dcfce7; color: #166534; }
        .stat-icon.orange { background: #fef3c7; color: #92400e; }
        .stat-icon.purple { background: #f3e8ff; color: #6b21a8; }

        .stat-label {
            font-size: 13px;
            color: #6b7280;
            font-weight: 500;
            margin-bottom: 8px;
        }

        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: #1f2937;
        }

        /* Card */
        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            border: 1px solid #e5e7eb;
            overflow: hidden;
            margin-bottom: 30px;
        }

        .card-header {
            padding: 20px 25px;
            border-bottom: 1px solid #e5e7eb;
            font-weight: 600;
            color: #374151;
            font-size: 18px;
        }

        .card-body {
            padding: 25px;
        }

        /* Table */
        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #f9fafb;
            padding: 12px 15px;
            font-size: 13px;
            color: #6b7280;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
            font-weight: 600;
        }

        td {
            padding: 12px 15px;
            border-bottom: 1px solid #f3f4f6;
            font-size: 14px;
            color: #374151;
        }

        tr:hover {
            background: #f9fafb;
        }

        .chart-container {
            position: relative;
            height: 300px;
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<?php include "sidebar.php"; ?>

<div class="main-content">
    <div class="content-wrapper">
        
        <div class="page-header">
            <h1>📊 Reports & Analytics</h1>
            <p>Comprehensive business insights and performance metrics</p>
        </div>

        <!-- Filters -->
        <div class="filter-card">
            <form method="GET" class="filter-grid">
                <div class="form-group">
                    <label class="form-label">Branch</label>
                    <select class="form-control" name="branch_filter" onchange="this.form.submit()">
                        <option value="">All Branches</option>
                        <?php foreach($branches as $branch): ?>
                            <option value="<?= $branch['id'] ?>" <?= ($selected_branch == $branch['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($branch['branch_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Date Range</label>
                    <select class="form-control" name="date_range" onchange="this.form.submit()">
                        <option value="today" <?= ($date_range == 'today') ? 'selected' : '' ?>>Today</option>
                        <option value="this_week" <?= ($date_range == 'this_week') ? 'selected' : '' ?>>This Week</option>
                        <option value="this_month" <?= ($date_range == 'this_month') ? 'selected' : '' ?>>This Month</option>
                        <option value="last_month" <?= ($date_range == 'last_month') ? 'selected' : '' ?>>Last Month</option>
                        <option value="this_year" <?= ($date_range == 'this_year') ? 'selected' : '' ?>>This Year</option>
                    </select>
                </div>

                <div class="form-group">
                    <a href="export_reports.php?branch=<?= $selected_branch ?>&range=<?= $date_range ?>" class="btn btn-export">
                        📥 Export Excel
                    </a>
                </div>
            </form>
        </div>

        <!-- Stats Overview -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue">💰</div>
                <div class="stat-label">Total Revenue</div>
                <div class="stat-value">₱<?= number_format($sales_data['total_revenue'] ?? 0, 2) ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-icon green">📦</div>
                <div class="stat-label">Total Sales</div>
                <div class="stat-value"><?= number_format($sales_data['total_sales'] ?? 0) ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-icon orange">⏳</div>
                <div class="stat-label">Pending Requests</div>
                <div class="stat-value"><?= $pending_data['pending'] ?? 0 ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-icon purple">📊</div>
                <div class="stat-label">Total Stock</div>
                <div class="stat-value"><?= number_format($product_data['total_stock'] ?? 0) ?></div>
            </div>
        </div>

        <!-- Sales Trend Chart -->
        <div class="card">
            <div class="card-header">📈 Sales Trend (Last 7 Days)</div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="salesChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Top Products -->
        <div class="card">
            <div class="card-header">🏆 Top Selling Products</div>
            <div class="card-body">
                <table>
                    <thead>
                        <tr>
                            <th>Product Name</th>
                            <th>Quantity Sold</th>
                            <th>Revenue</th>
                            <th>Branch</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($product = $top_products->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($product['product_name']) ?></strong></td>
                            <td><?= number_format($product['total_sold']) ?></td>
                            <td>₱<?= number_format($product['total_revenue'], 2) ?></td>
                            <td><?= htmlspecialchars($product['branch_name'] ?? 'N/A') ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Branch Performance -->
        <div class="card">
            <div class="card-header">🏢 Branch Performance</div>
            <div class="card-body">
                <table>
                    <thead>
                        <tr>
                            <th>Branch</th>
                            <th>Transactions</th>
                            <th>Revenue</th>
                            <th>Pending Requests</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($branch = $branch_performance->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($branch['branch_name']) ?></strong></td>
                            <td><?= number_format($branch['total_transactions'] ?? 0) ?></td>
                            <td>₱<?= number_format($branch['total_revenue'] ?? 0, 2) ?></td>
                            <td><?= $branch['pending_requests'] ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<script>
    // Sales Trend Chart
    const ctx = document.getElementById('salesChart').getContext('2d');
    const salesChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($chart_labels) ?>,
            datasets: [{
                label: 'Revenue (₱)',
                data: <?= json_encode($chart_values) ?>,
                borderColor: '#4f46e5',
                backgroundColor: 'rgba(79, 70, 229, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'top'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '₱' + value.toLocaleString();
                        }
                    }
                }
            }
        }
    });
</script>

</body>
</html>