<?php 
include './auth.php'; 
include '../cache.php'; 
include '../db.php';

if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

// Fetch the Branch Name based on the session ID
$branch_id = $_SESSION['branch_id'];
$branch_name = "Branch"; // Default fallback

$sql = "SELECT branch_name FROM branches WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $branch_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $branch_name = $row['branch_name'];
}

// =============================================
// BRANCH-SPECIFIC QUERIES (filtered by branch_id)
// =============================================

// 1. Count THIS branch's PENDING stock requests
$sql_pending = "SELECT COUNT(*) as total FROM stock_requests WHERE status = 'pending' AND branch_id = ?";
$stmt_pending = $conn->prepare($sql_pending);
$stmt_pending->bind_param("i", $branch_id);
$stmt_pending->execute();
$pending_count = 0;
if ($row = $stmt_pending->get_result()->fetch_assoc()) {
    $pending_count = $row['total'];
}

// 2. Count THIS branch's total inventory items
$sql_inventory = "SELECT COUNT(*) as total FROM branch_product WHERE branch_id = ?";
$stmt_inventory = $conn->prepare($sql_inventory);
$stmt_inventory->bind_param("i", $branch_id);
$stmt_inventory->execute();
$inventory_count = 0;
if ($row = $stmt_inventory->get_result()->fetch_assoc()) {
    $inventory_count = $row['total'];
}

// 3. Count THIS branch's APPROVED/COMPLETED requests
$sql_approved = "SELECT COUNT(*) as total FROM stock_requests WHERE status IN ('approved', 'completed') AND branch_id = ?";
$stmt_approved = $conn->prepare($sql_approved);
$stmt_approved->bind_param("i", $branch_id);
$stmt_approved->execute();
$approved_count = 0;
if ($row = $stmt_approved->get_result()->fetch_assoc()) {
    $approved_count = $row['total'];
}

// 4. Get THIS branch's recent stock requests (last 5)
$sql_recent = "
    SELECT 
        sr.id,
        sr.request_id,
        sr.title,
        sr.status,
        sr.created_at
    FROM stock_requests sr
    WHERE sr.branch_id = ?
    ORDER BY sr.created_at DESC
    LIMIT 5
";
$stmt_recent = $conn->prepare($sql_recent);
$stmt_recent->bind_param("i", $branch_id);
$stmt_recent->execute();
$result_recent = $stmt_recent->get_result();
$recent_requests = [];
while ($row = $result_recent->fetch_assoc()) {
    $recent_requests[] = $row;
}

// 5. Get active promos (Product First Out)
$sql_promos = "SELECT name, lp_tier, lp_active 
               FROM product 
               WHERE lp_active = 1 
               AND lp_tier IN ('T1', 'T2')
               LIMIT 5";
$result_promos = $conn->query($sql_promos);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href='https://unpkg.com/boxicons@2.0.9/css/boxicons.min.css' rel='stylesheet'>
  <title>Dashboard</title>
  <script type="text/javascript" src="src/app.js" defer></script>
  <style>
@import url('https://fonts.googleapis.com/css2?family=Lato:wght@400;700&family=Poppins:wght@400;500;600;700&display=swap');

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

a { text-decoration: none; }
li { list-style: none; }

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
    --green: #4CAF50;
    --light-green: #E8F5E9;
}

html { overflow-x: hidden; }

body.dark {
    --light: #0C0C1E;
    --grey: #060714;
    --dark: #FBFBFB;
}

body {
    background: var(--grey);
    overflow-x: hidden;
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

/* WELCOME CONTAINER — your original style */
.welcome-container {
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    text-align: center;
    font-family: var(--poppins);
    padding-bottom: 10px;
}

.welcome-container h1 {
    font-size: 36px;
    font-weight: 600;
    color: var(--dark);
    margin-bottom: 8px;
}

.welcome-container p {
    font-size: 16px;
    color: var(--dark-grey);
}

.branch-highlight {
    color: var(--blue);
    text-transform: capitalize;
}

.welcome-container .breadcrumb {
    display: flex;
    list-style: none;
    gap: 10px;
    margin-top: 16px;
    align-items: center;
}

.welcome-container .breadcrumb li a {
    color: var(--dark-grey);
}

.welcome-container .breadcrumb li a.active {
    color: var(--blue);
}

/* BOX INFO */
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
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

#content main .box-info li:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 20px rgba(0,0,0,0.08);
}

#content main .box-info li .bx {
    width: 80px;
    height: 80px;
    border-radius: 10px;
    font-size: 36px;
    display: flex;
    justify-content: center;
    align-items: center;
    flex-shrink: 0;
}

/* Card 1 - Pending (Yellow) */
#content main .box-info li:nth-child(1) .bx {
    background: var(--light-yellow);
    color: var(--yellow);
}

/* Card 2 - Inventory (Blue) */
#content main .box-info li:nth-child(2) .bx {
    background: var(--light-blue);
    color: var(--blue);
}

/* Card 3 - Approved (Green) */
#content main .box-info li:nth-child(3) .bx {
    background: var(--light-green);
    color: var(--green);
}

#content main .box-info li .text h3 {
    font-size: 24px;
    font-weight: 600;
    color: var(--dark);
}

#content main .box-info li .text p {
    color: var(--dark-grey);
    font-size: 13px;
    margin-top: 2px;
}

/* TABLE DATA */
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

#content main .table-data .head .bx,
#content main .table-data .head a {
    cursor: pointer;
    color: var(--dark-grey);
    font-size: 20px;
}

#content main .table-data .head a:hover {
    color: var(--blue);
}

/* ORDER TABLE */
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
    font-size: 14px;
}

#content main .table-data .order table tr td:first-child {
    padding-left: 6px;
}

#content main .table-data .order table tbody tr:hover {
    background: var(--grey);
}

/* STATUS BADGES */
#content main .table-data .order table tr td .status {
    font-size: 10px;
    padding: 6px 16px;
    border-radius: 20px;
    font-weight: 700;
    display: inline-block;
}

#content main .table-data .order table tr td .status.completed {
    background: var(--light-blue);
    color: var(--blue);
}

#content main .table-data .order table tr td .status.approved {
    background: var(--light-green);
    color: var(--green);
}

#content main .table-data .order table tr td .status.pending {
    background: var(--light-yellow);
    color: #b8860b;
}

#content main .table-data .order table tr td .status.rejected {
    background: #ffebee;
    color: var(--red);
}

/* TODO / PROMO LIST */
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

.label {
    margin-left: 10px;
    padding: 2px 8px;
    border-radius: 4px;
    color: white;
    font-size: 11px;
    font-weight: 600;
}

/* EMPTY STATE */
.empty-state {
    text-align: center;
    padding: 30px 20px;
    color: var(--dark-grey);
}

.empty-state i {
    font-size: 40px;
    margin-bottom: 8px;
    display: block;
    opacity: 0.4;
}

.empty-state p { font-size: 13px; }

/* RESPONSIVE */
@media screen and (max-width: 768px) {
    #sidebar { width: 200px; }
    #content {
        width: calc(100% - 60px);
        left: 200px;
    }
    #content nav .nav-link { display: none; }
}

@media screen and (max-width: 576px) {
    #content nav form .form-input input { display: none; }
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
    #content nav form.show ~ .profile { display: none; }
    #content main .box-info { grid-template-columns: 1fr; }
    #content main .table-data .head { min-width: 420px; }
    #content main .table-data .order table { min-width: 420px; }
    #content main .table-data .todo .todo-list { min-width: 420px; }
}
  </style>
</head>
<body>

  <?php include 'branch-sidebar.php'; ?>

  <section id="content">
    <main>

      <!-- WELCOME CONTAINER — your original style kept intact -->
      <div class="welcome-container">
          <i class='bx bxs-store' style="font-size: 80px; color: var(--blue); margin-bottom: 20px;"></i>
          <h1>Welcome, <span class="branch-highlight"><?php echo htmlspecialchars($branch_name); ?></span></h1>
          <p>You are logged in as <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong></p>
          <ul class="breadcrumb">
              <li><a href="#">Dashboard</a></li>
              <li><i class='bx bx-chevron-right' style="color: var(--dark-grey);"></i></li>
              <li><a class="active" href="#">Home</a></li>
          </ul>
      </div>

      <!-- BOX INFO — Branch Specific -->
      <ul class="box-info">
          <li>
              <i class='bx bxs-hourglass bx'></i>
              <span class="text">
                  <h3><?= $pending_count ?></h3>
                  <p>My Pending Requests</p>
              </span>
          </li>
          <li>
              <i class='bx bxs-package bx'></i>
              <span class="text">
                  <h3><?= $inventory_count ?></h3>
                  <p>My Inventory Items</p>
              </span>
          </li>
          <li>
              <i class='bx bxs-check-circle bx'></i>
              <span class="text">
                  <h3><?= $approved_count ?></h3>
                  <p>My Approved Requests</p>
              </span>
          </li>
      </ul>

      <!-- TABLE DATA -->
      <div class="table-data">

          <!-- MY RECENT STOCK REQUESTS -->
          <div class="order">
              <div class="head">
                  <h3>My Recent Stock Requests</h3>
                  <a href="request.php" title="View All">
                      <i class='bx bx-link-external'></i>
                  </a>
              </div>
              <table>
                  <thead>
                      <tr>
                          <th>Request ID</th>
                          <th>Title</th>
                          <th>Date</th>
                          <th>Status</th>
                      </tr>
                  </thead>
                  <tbody>
                      <?php if (!empty($recent_requests)): ?>
                          <?php foreach ($recent_requests as $request): ?>
                          <tr>
                              <td><?= htmlspecialchars($request['request_id']) ?></td>
                              <td><?= htmlspecialchars($request['title'] ?? '—') ?></td>
                              <td><?= date('M d, Y', strtotime($request['created_at'])) ?></td>
                              <td>
                                  <?php
                                  $status = strtolower($request['status']);
                                  $statusClass = in_array($status, ['pending','approved','completed','rejected']) ? $status : 'pending';
                                  ?>
                                  <span class="status <?= $statusClass ?>">
                                      <?= ucfirst($request['status']) ?>
                                  </span>
                              </td>
                          </tr>
                          <?php endforeach; ?>
                      <?php else: ?>
                          <tr>
                              <td colspan="4">
                                  <div class="empty-state">
                                      <i class='bx bx-inbox'></i>
                                      <p>No stock requests found for your branch.</p>
                                  </div>
                              </td>
                          </tr>
                      <?php endif; ?>
                  </tbody>
              </table>
          </div>

          <!-- PRODUCT FIRST OUT / ACTIVE PROMOS -->
          <div class="todo">
              <div class="head">
                  <h3>Product First Out!</h3>
                  <i class='bx bx-filter'></i>
              </div>
              <ul class="todo-list">
                  <?php if ($result_promos && $result_promos->num_rows > 0): ?>
                      <?php while ($row = $result_promos->fetch_assoc()): ?>
                          <?php
                          $tier = $row['lp_tier'] ?? '';
                          if ($tier === 'T1') {
                              $labelText   = '50% OFF';
                              $labelColor  = '#DB504A';
                              $statusClass = 'completed';
                          } elseif ($tier === 'T2') {
                              $labelText   = 'Buy 1 Take 1';
                              $labelColor  = '#FD7238';
                              $statusClass = 'not-completed';
                          } else {
                              $labelText   = 'Promo';
                              $labelColor  = '#AAAAAA';
                              $statusClass = '';
                          }
                          ?>
                          <li class="<?= $statusClass ?>">
                              <p>
                                  <strong><?= htmlspecialchars($row['name']) ?></strong>
                                  <span class="label" style="background: <?= $labelColor ?>;">
                                      <?= $labelText ?>
                                  </span>
                              </p>
                          </li>
                      <?php endwhile; ?>
                  <?php else: ?>
                      <li class="not-completed">
                          <div class="empty-state" style="padding: 10px 0;">
                              <i class='bx bx-tag'></i>
                              <p>No active promos at the moment.</p>
                          </div>
                      </li>
                  <?php endif; ?>
              </ul>
          </div>

      </div>
    </main>
  </section>

  <script src="../src/light_up.js"></script>
</body>
</html>