<?php
include 'auth.php';
include 'cache.php';
include 'db.php';

if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

// Fetch the Branch Name based on the session ID
$branch_id = $_SESSION['branch_id'];
$branch_name = "Branch"; // Default fallback

$sql = "SELECT branch_name FROM branches WHERE id = ?"; // Adjust table/column names to match your DB
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $branch_id);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    $branch_name = $row['branch_name'];
}



$sql = "SELECT name, lp_tier, lp_active 
        FROM product 
        WHERE lp_active = 1 
        AND lp_tier IN ('T1', 'T2')
        LIMIT 5"; // Adjust limit as needed

$result = $conn->query($sql);



// Get recent PENDING stock requests only (last 5)
$sql_recent_requests = "
    SELECT 
        sr.id,
        sr.request_id,
        sr.title,
        sr.status,
        sr.created_at,
        b.branch_name,
        u.firstname,
        u.lastname
    FROM stock_requests sr
    LEFT JOIN branches b ON sr.branch_id = b.id
    LEFT JOIN tbl_users u ON sr.branch_id = u.branch_id
    WHERE sr.status = 'pending'
    ORDER BY sr.created_at DESC
    LIMIT 5
";

$recent_requests = [];
$result_recent = $conn->query($sql_recent_requests);
if ($result_recent) {
    while ($row = $result_recent->fetch_assoc()) {
        $recent_requests[] = $row;
    }
}

// Get count of pending requests for the box-info card
$sql_count_pending = "SELECT COUNT(*) as total FROM stock_requests WHERE status = 'pending'";
$result_count = $conn->query($sql_count_pending);
$pending_count = 0;
if ($result_count) {
    $count_row = $result_count->fetch_assoc();
    $pending_count = $count_row['total'];
}



// 2. Count active branches
$sql_branches = "SELECT COUNT(*) as total_branches FROM branches WHERE status = 'active'";
$result_branches = $conn->query($sql_branches);
$total_branches = 0;
if ($result_branches) {
    $branch_row = $result_branches->fetch_assoc();
    $total_branches = $branch_row['total_branches'];
}

// 3. Count total approved/completed requests sent to branches
$sql_sent_requests = "
    SELECT COUNT(*) as total_sent 
    FROM stock_requests 
    WHERE status IN ('approved', 'completed')
";
$result_sent = $conn->query($sql_sent_requests);
$total_sent = 0;
if ($result_sent) {
    $sent_row = $result_sent->fetch_assoc();
    $total_sent = $sent_row['total_sent'];
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href='https://unpkg.com/boxicons@2.0.9/css/boxicons.min.css' rel='stylesheet'>
  <title>Dashboard</title>
  <!-- <link rel="stylesheet" href="style.css?v=2"> -->
  <script type="text/javascript" src="src/app.js" defer></script>
  <style>
@import url('https://fonts.googleapis.com/css2?family=Lato:wght@400;700&family=Poppins:wght@400;500;600;700&display=swap');

* {
	margin: 0;
	padding: 0;
	box-sizing: border-box;
}

a {
	text-decoration: none;
}

li {
	list-style: none;
}

:root {
	--poppins: 'Poppins', sans-serif;
	--lato: 'Lato', sans-serif;

	--light: #F9F9F9;
	--blue: #3C91E6;
	--light-blue: #CFE8FF;
	--grey: #eee;
	--dark-grey: #AAAAAA;
	--dark: #342E37;
	--red: #DB504A;
	--yellow: #FFCE26;
	--light-yellow: #FFF2C6;
	--orange: #FD7238;
	--light-orange: #FFE0D3;
}

html {
	overflow-x: hidden;
}

body.dark {
	--light: #0C0C1E;
	--grey: #060714;
	--dark: #FBFBFB;
}

body {
	background: var(--grey);
	overflow-x: hidden;
}



.todo-list .label {
    font-size: 12px;
    padding: 2px 6px;
    border-radius: 4px;
    margin-left: 6px;
    background: #ffe0b2;
    color: #e65100;
    font-weight: 600;
}

.label:contains("50%") {
    background: #ffebee;
    color: #c62828;
}

.label:contains("B1T1") {
    background: #e8f5e9;
    color: #2e7d32;
}









/* CONTENT */
#content {
	position: relative;
	width: calc(100% - 100px);
	left: 50px;
	transition: .3s ease;
}




/* MAIN */
#content main {
	width: 100%;
	padding: 36px 24px;
	font-family: var(--poppins);
	max-height: 100vh;
	overflow-y: visible;
}
#content main .head-title {
	display: flex;
	align-items: center;
	justify-content: space-between;
	grid-gap: 16px;
	flex-wrap: wrap;
}
#content main .head-title .left h1 {
	font-size: 36px;
	font-weight: 600;
	margin-bottom: 10px;
	color: var(--dark);
}
#content main .head-title .left .breadcrumb {
	display: flex;
	align-items: center;
	grid-gap: 16px;
}
#content main .head-title .left .breadcrumb li {
	color: var(--dark);
}
#content main .head-title .left .breadcrumb li a {
	color: var(--dark-grey);
	pointer-events: none;
}
#content main .head-title .left .breadcrumb li a.active {
	color: var(--blue);
	pointer-events: unset;
}
#content main .head-title .btn-download {
	height: 36px;
	padding: 0 16px;
	border-radius: 36px;
	background: var(--blue);
	color: var(--light);
	display: flex;
	justify-content: center;
	align-items: center;
	grid-gap: 10px;
	font-weight: 500;
}




#content main .box-info {
	display: grid;
	grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
	grid-gap: 24px;
	margin-top: 36px;
}
#content main .box-info li {
	padding: 24px;
	background: var(--light);
	border-radius: 20px;
	display: flex;
	align-items: center;
	grid-gap: 24px;
}
#content main .box-info li .bx {
	width: 80px;
	height: 80px;
	border-radius: 10px;
	font-size: 36px;
	display: flex;
	justify-content: center;
	align-items: center;
}
#content main .box-info li:nth-child(1) .bx {
	background: var(--light-blue);
	color: var(--blue);
}
#content main .box-info li:nth-child(2) .bx {
	background: var(--light-yellow);
	color: var(--yellow);
}
#content main .box-info li:nth-child(3) .bx {
	background: var(--light-orange);
	color: var(--orange);
}
#content main .box-info li .text h3 {
	font-size: 24px;
	font-weight: 600;
	color: var(--dark);
}
#content main .box-info li .text p {
	color: var(--dark);	
}





#content main .table-data {
	display: flex;
	flex-wrap: wrap;
	grid-gap: 24px;
	margin-top: 24px;
	width: 100%;
	color: var(--dark);
}
#content main .table-data > div {
	border-radius: 20px;
	background: var(--light);
	padding: 24px;
	overflow-x: auto;
}
#content main .table-data .head {
	display: flex;
	align-items: center;
	grid-gap: 16px;
	margin-bottom: 24px;
}
#content main .table-data .head h3 {
	margin-right: auto;
	font-size: 24px;
	font-weight: 600;
}
#content main .table-data .head .bx {
	cursor: pointer;
}

#content main .table-data .order {
	flex-grow: 1;
	flex-basis: 500px;
}
#content main .table-data .order table {
	width: 100%;
	border-collapse: collapse;
}
#content main .table-data .order table th {
	padding-bottom: 12px;
	font-size: 13px;
	text-align: left;
	border-bottom: 1px solid var(--grey);
}
#content main .table-data .order table td {
	padding: 16px 0;
}
#content main .table-data .order table tr td:first-child {
	display: flex;
	align-items: center;
	grid-gap: 12px;
	padding-left: 6px;
}
#content main .table-data .order table td img {
	width: 36px;
	height: 36px;
	border-radius: 50%;
	object-fit: cover;
}
#content main .table-data .order table tbody tr:hover {
	background: var(--grey);
}
#content main .table-data .order table tr td .status {
	font-size: 10px;
	padding: 6px 16px;
	color: var(--light);
	border-radius: 20px;
	font-weight: 700;
}
#content main .table-data .order table tr td .status.completed {
	background: var(--blue);
}
#content main .table-data .order table tr td .status.process {
	background: var(--yellow);
}
#content main .table-data .order table tr td .status.pending {
	background: var(--light-yellow);
	color: var(--dark);
}


#content main .table-data .todo {
	flex-grow: 1;
	flex-basis: 300px;
}
#content main .table-data .todo .todo-list {
	width: 100%;
}
#content main .table-data .todo .todo-list li {
	width: 100%;
	margin-bottom: 16px;
	background: var(--grey);
	border-radius: 10px;
	padding: 14px 20px;
	display: flex;
	justify-content: space-between;
	align-items: center;
}
#content main .table-data .todo .todo-list li .bx {
	cursor: pointer;
}
#content main .table-data .todo .todo-list li.completed {
	border-left: 10px solid var(--blue);
}
#content main .table-data .todo .todo-list li.not-completed {
	border-left: 10px solid var(--orange);
}
#content main .table-data .todo .todo-list li:last-child {
	margin-bottom: 0;
}
/* MAIN */
/* CONTENT */






@media screen and (max-width: 768px) {
	#sidebar {
		width: 200px;
	}

	#content {
		width: calc(100% - 60px);
		left: 200px;
	}

	#content nav .nav-link {
		display: none;
	}
}






@media screen and (max-width: 576px) {
	#content nav form .form-input input {
		display: none;
	}

	#content nav form .form-input button {
		width: auto;
		height: auto;
		background: transparent;
		border-radius: none;
		color: var(--dark);
	}

	#content nav form.show .form-input input {
		display: block;
		width: 100%;
	}
	#content nav form.show .form-input button {
		width: 36px;
		height: 100%;
		border-radius: 0 36px 36px 0;
		color: var(--light);
		background: var(--red);
	}

	#content nav form.show ~ .notification,
	#content nav form.show ~ .profile {
		display: none;
	}

	#content main .box-info {
		grid-template-columns: 1fr;
	}

	#content main .table-data .head {
		min-width: 420px;
	}
	#content main .table-data .order table {
		min-width: 420px;
	}
	#content main .table-data .todo .todo-list {
		min-width: 420px;
	}
}


/* NAVBAR */
  </style>
</head>
<body>

 <?php include 'sidebar.php'; ?>

  <header class="topbar">
    
    <div class="profile">
      <img src="/project/icons/profile.jpg" alt="User profile picture" class="avatar">
      <span class="username">Justine</span>
    </div>
  </header>
    


	<!-- CONTENT -->
	<section id="content">

		<!-- MAIN -->
		<main>

		<div class="welcome-container">
            <i class='bx bxs-store' style="font-size: 80px; color: var(--blue); margin-bottom: 20px;"></i>
            
            <h1>Welcome, <span class="branch-highlight"><?php echo htmlspecialchars($branch_name); ?></span></h1>
            <p>You are logged in as <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong></p>
            
            <ul class="breadcrumb" style="display: flex; list-style: none; gap: 10px; margin-top: 20px;">
                <li><a class="active" href="#" style="color: var(--blue);">Dashboard</a></li>
                <li><i class='bx bx-chevron-right' style="color: var(--dark-grey);"></i></li>
                
            </ul>
        </div>

	
<ul class="box-info">
    <li>
        <i class='bx bxs-shopping-bag'></i>
        <span class="text">
            <h3><?= $pending_count ?></h3>
            <p>Pending Requests</p>
        </span>
    </li>
    <li>
        <i class='bx bxs-store'></i>
        <span class="text">
            <h3><?= $total_branches ?></h3>
            <p>Active Branches</p>
        </span>
    </li>
    <li>
        <i class='bx bxs-package'></i>
        <span class="text">
            <h3><?= $total_sent ?></h3>
            <p>Requests Processed</p>
        </span>
    </li>
</ul>


			<div class="table-data">
    <div class="order">
        <div class="head">
            <h3>Recent Stock Requests</h3>
            <a href="request.php" style="text-decoration: none;">
                <i class='bx bx-filter'></i>
            </a>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Branch</th>
                    <th>Request ID</th>
                    <th>Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if(!empty($recent_requests)): ?>
                    <?php foreach($recent_requests as $request): ?>
                    <tr>
                        <td>
                            <p><strong><?= htmlspecialchars($request['branch_name']) ?></strong></p>
                        </td>
                        <td><?= htmlspecialchars($request['request_id']) ?></td>
                        <td><?= date('M d, Y', strtotime($request['created_at'])) ?></td>
                        <td>
                            <span class="status pending">
                                Pending
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" style="text-align: center; padding: 20px; color: #999;">
                            No recent order
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

				</div>
				
		<div class="todo">
			<div class="head">
				<h3>Product First Out!</h3>
				<i class='bx bx-filter'></i>
			</div>

				<ul class="todo-list">
					<?php if ($result->num_rows > 0): ?>
						<?php while ($row = $result->fetch_assoc()): ?>
							<?php
							// AI Logic: Translate Tiers into Promo Labels
							$currentTier = $row['lp_tier'] ?? '';
							
							if ($currentTier === 'T1') {
								$labelText = '50% OFF';
								$statusClass = 'completed'; // Green/Blue theme
							} elseif ($currentTier === 'T2') {
								$labelText = 'Buy 1 Take 1';
								$statusClass = 'not-completed'; // Orange/Yellow theme
							} else {
								$labelText = 'No Active Promo';
								$statusClass = '';
							}
							?>

							<li class="<?= $statusClass ?>">
								<p>
									<strong><?= htmlspecialchars($row['name']) ?></strong>
									<span class="label" style="
										margin-left: 10px;
										padding: 2px 8px;
										border-radius: 4px;
										background: <?= ($currentTier === 'T1') ? '#DB504A' : '#FD7238' ?>;
										color: white;
										font-size: 11px;
									">
										<?= $labelText ?>
									</span>
								</p>
							</li>

									<?php endwhile; ?>
								<?php else: ?>
									<li class="not-completed">
										<p>No active AI-tiered promos found</p>
									</li>
								<?php endif; ?>
				</ul>

		</div>

			</div>
		</main>
		<!-- MAIN -->
	</section>
	<!-- CONTENT -->

</body>
</html>