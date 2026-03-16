<?php
  include('db.php');


session_start();
// Assuming branch_id logic is still needed, though not in your column list, 
// I kept it to ensure your session logic doesn't break.
$branch_id = $_SESSION['branch_id']; 

  // --- 1. DETECT EDIT MODE ---
  $is_edit = false;
  $edit_data = [];
  if(isset($_GET['edit'])){
      $is_edit = true;
      $id = (int)$_GET['edit'];
      // Changed table to product and column to id_prod
      $res = $conn->query("SELECT * FROM product WHERE id_prod = $id");
      $edit_data = $res->fetch_assoc();
  }

  // --- 2. HANDLE ACTIONS ---
  if(isset($_POST['add_product']) || isset($_POST['update_product'])){
      $name = $conn->real_escape_string($_POST['name']);
      $cat  = (int)$_POST['id_category'];
      $prc  = $_POST['price'];
      $qty  = (int)$_POST['quantity'];
      $exp  = $_POST['expiration'];

      if(isset($_POST['update_product'])){
          $local_id = (int)$_POST['local_id'];
          // Updated Table and Column names
          $sql = "UPDATE product SET name='$name', id_category='$cat', price='$prc', quantity='$qty', expiration='$exp', updated_at=NOW() WHERE id_prod='$local_id'";
          $msg = "Product updated successfully!";
      } else {
          // Updated Table and Column names
          $sql = "INSERT INTO product (name, id_category, price, quantity, expiration, created_at) VALUES ('$name', '$cat', '$prc', '$qty', '$exp', NOW())";
          $msg = "Product added successfully!";
      }

      if($conn->query($sql)){
          echo "<script>alert('$msg'); window.location.href='manage_stock.php';</script>";
      }
  }

  // --- 3. HANDLE DELETE ---
  if(isset($_GET['delete'])){
      $id = (int)$_GET['delete'];
      // Updated Table and Column names
      if($conn->query("DELETE FROM product WHERE id_prod=$id")){
          header("Location: manage_stock.php");
      }
  }

  // --- 4. FETCH DATA ---
  $categories = $conn->query("SELECT * FROM tbl_category ORDER BY name ASC");
  // Updated JOIN and table names
  $products = $conn->query("SELECT p.*, c.name as cat_name FROM product p LEFT JOIN tbl_category c ON p.id_category = c.id_category ORDER BY p.id_prod DESC");






// --- 4. PAGINATION SETTINGS ---
$limit = 7; 
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$start = ($page - 1) * $limit;

// Get total count for pagination links
$total_query = $conn->query("SELECT COUNT(*) as total FROM product");
$total_data = $total_query->fetch_assoc();
$total_results = $total_data['total'];
$total_pages = ceil($total_results / $limit);

// Fetch only the 7 products for the CURRENT page using LIMIT
$products = $conn->query("SELECT p.*, c.name as cat_name 
                          FROM product p 
                          LEFT JOIN tbl_category c ON p.id_category = c.id_category 
                          ORDER BY p.id_prod DESC 
                          LIMIT $start, $limit");

// Prepare parameters for the links
$params = $_GET;
unset($params['page']);
$params_str = http_build_query($params);
if ($params_str) $params_str .= '&';


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <title>Manage Products</title>
    <style>
        :root { --primary-color: #4f46e5; --bg-color: #f3f4f6; --text-gray: #6b7280; }
        body { margin: 0; font-family: 'Poppins', sans-serif; background-color: var(--bg-color); display: flex; }
        .main-content { padding: 30px; box-sizing: border-box; min-height: 100vh; flex: 1; }
        .card { background: white; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); border: 1px solid #e5e7eb; overflow: hidden; margin-bottom: 30px; }
        .card-header { background: #f9fafb; padding: 15px 25px; border-bottom: 1px solid #e5e7eb; font-weight: 600; color: #374151; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { background: #f9fafb; padding: 12px 20px; font-size: 12px; color: var(--text-gray); border-bottom: 1px solid #e5e7eb; text-transform: uppercase; letter-spacing: 0.05em; }
        td { padding: 15px 20px; border-bottom: 1px solid #f3f4f6; font-size: 14px; color: #1f2937; }
        .input-field { border: 1px solid #d1d5db; border-radius: 6px; padding: 8px 12px; width: 100%; box-sizing: border-box; outline: none; transition: border 0.2s; }
        .input-field:focus { border-color: var(--primary-color); }
        .btn-add { background-color: var(--primary-color); color: white; padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; font-weight: 500; font-size: 14px; }
        .btn-add:hover { background-color: #4338ca; }
        .btn-edit { color: var(--primary-color); text-decoration: none; font-weight: 500; margin-right: 15px; }
        .btn-delete { color: #ef4444; text-decoration: none; font-weight: 500; }
        .badge-cat { background: #e0e7ff; color: #4338ca; padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: 600; }


        /* === PAGINATION STYLES === */
        .pagination-container {
            padding: 15px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid #e5e7eb;
            flex-wrap: wrap;
            gap: 10px;
        }

        .pagination-info {
            font-size: 14px;
            color: #6b7280;
        }

        .pagination-links {
            display: flex;
            gap: 4px;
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
        }

        .page-link.active {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        .page-link.disabled {
            opacity: 0.5;
            pointer-events: none;
        }

        /* Responsive */
        @media (max-width: 600px) {
            .pagination-container {
                flex-direction: column;
                align-items: stretch;
            }
            .pagination-links {
                justify-content: center;
            }
        }
    </style>
</head>
<body>

<?php include('sidebar.php'); ?>

<div class="main-content">
    <div class="card">
        <div class="card-header">
            <?php echo $is_edit ? "Modify Product" : "New Product Entry Interface"; ?>
        </div>
        <form method="post">
            <?php if($is_edit): ?>
                <input type="hidden" name="local_id" value="<?php echo $edit_data['id_prod']; ?>">
            <?php endif; ?>
            <table>
                <thead>
                    <tr>
                        <th>Product Name</th>
                        <th style="width: 200px;">Category</th>
                        <th style="width: 130px;">Price (₱)</th>
                        <th style="width: 100px;">Qty</th>
                        <th style="width: 160px;">Expiration</th>
                        <th style="text-align: center; width: 150px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <input type="text" name="name" class="input-field" placeholder="kimchi..." required 
                                   value="<?php echo $edit_data['name'] ?? ''; ?>">
                        </td>
                        <td>
                            <select name="id_category" class="input-field" required>
                                <option value="">Select Category</option>
                                <?php while($c = $categories->fetch_assoc()): ?>
                                    <option value="<?php echo $c['id_category']; ?>" 
                                        <?php if(($edit_data['id_category'] ?? '') == $c['id_category']) echo 'selected'; ?>>
                                        <?php echo $c['name']; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </td>
                        <td><input type="number" step="0.01" name="price" class="input-field" placeholder="0.00" required value="<?php echo $edit_data['price'] ?? ''; ?>"></td>
                        <td><input type="number" name="quantity" class="input-field" placeholder="0" required value="<?php echo $edit_data['quantity'] ?? ''; ?>"></td>
                        <td><input type="date" name="expiration" class="input-field" required value="<?php echo $edit_data['expiration'] ?? ''; ?>"></td>
                        <td style="text-align:center;">
                            <?php if($is_edit): ?>
                                <button type="submit" name="update_product" class="btn-add" style="background-color:#f0ad4e;">Update</button>
                                <a href="manage_stock.php" style="display:block; font-size:11px; margin-top:5px; color:var(--text-gray); text-decoration:none;">Cancel</a>
                            <?php else: ?>
                                <button type="submit" name="add_product" class="btn-add">Save Product</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </form>
    </div>

    <div class="card">
        <div class="card-header">Current Product Inventory</div>
        <table>
            <thead>
                <tr>
                    <th style="width: 80px;">ID</th>
                    <th>Product Name</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock Level</th>
                    <th>Expiry Date</th>
                    <th style="text-align: center;">Management</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $products->fetch_assoc()): ?>
                <tr>
                    <td>#<?php echo $row['id_prod']; ?></td>
                    <td><strong><?php echo htmlspecialchars($row['name']); ?></strong></td>
                    <td><span class="badge-cat"><?php echo htmlspecialchars($row['cat_name']); ?></span></td>
                    <td>₱<?php echo number_format($row['price'], 2); ?></td>
                    <td><?php echo $row['quantity']; ?></td>
                    <td><?php echo $row['expiration'] ? date('M d, Y', strtotime($row['expiration'])) : 'N/A'; ?></td>
                    <td style="text-align: center;">
                        <a href="?edit=<?php echo $row['id_prod']; ?>" class="btn-edit">Edit</a>
                        <a href="?delete=<?php echo $row['id_prod']; ?>" class="btn-delete"  onclick="confirmDelete(event, this.href)">Delete</a>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if($products->num_rows == 0): ?>
                    <tr><td colspan="7" style="text-align:center; color:#9ca3af; padding:40px;">No products found in inventory.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>




 <!-- PAGINATION -->
    <div class="pagination-container">
        <div class="pagination-info">
            Showing 
            <?= $total_results > 0 ? ($start + 1) : 0 ?> 
            to 
            <?= min($start + $limit, $total_results) ?> 
            of <?= $total_results ?> products
        </div>

        <div class="pagination-links">
            <!-- Previous -->
            <?php if ($page > 1): ?>
                <a href="?<?= $params_str ?>page=<?= $page - 1 ?>" class="page-link">Previous</a>
            <?php else: ?>
                <span class="page-link disabled">Previous</span>
            <?php endif; ?>

            <!-- Page Numbers -->
            <?php
            // Optional: Show limited page range (e.g., 1 2 ... 5 6 7 ... 10)
            // For simplicity, we show all pages (ok for < 50 pages)
            for ($i = 1; $i <= $total_pages; $i++): ?>
                <a 
                    href="?<?= $params_str ?>page=<?= $i ?>" 
                    class="page-link <?= $i === $page ? 'active' : '' ?>"
                >
                    <?= $i ?>
                </a>
            <?php endfor; ?>

            <!-- Next -->
            <?php if ($page < $total_pages): ?>
                <a href="?<?= $params_str ?>page=<?= $page + 1 ?>" class="page-link">Next</a>
            <?php else: ?>
                <span class="page-link disabled">Next</span>
            <?php endif; ?>
        </div>
    </div>
</div>


    </div>
</div>



<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script type="text/javascript" src="https://cdn.datatables.net/2.0.8/js/dataTables.min.js"></script>
<script>
    function confirmDelete(event, url) {
   event.preventDefault(); // Stop the link from opening immediately

   Swal.fire({
       title: 'Are you sure?',
       text: "You won't be able to revert this!",
       icon: 'warning',
       showCancelButton: true,
       confirmButtonColor: '#d33',
       cancelButtonColor: '#3085d6',
       confirmButtonText: 'Yes, delete it!'
   }).then((result) => {
       if (result.isConfirmed) {
           window.location.href = url; // Redirect to the delete URL if confirmed
       }
   })
}

</script>

</body>
</html>