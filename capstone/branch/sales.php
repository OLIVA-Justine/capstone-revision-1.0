    <?php
    require_once('../db.php');


    // --- PAGINATION LOGIC ---
    $limit = 10; // Number of records per page
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $start = ($page - 1) * $limit;

    // Get total records for pagination links
    $total_results = $conn->query("SELECT COUNT(*) as total FROM sales")->fetch_assoc()['total'];
    $total_pages = ceil($total_results / $limit);

    // Updated Query with LIMIT and OFFSET
    $sql = "SELECT s.id, s.qty, s.price, s.entrydate, p.name 
            FROM sales s 
            LEFT JOIN product p ON s.prod_id = p.id_prod 
            ORDER BY s.entrydate DESC 
            LIMIT $start, $limit";
    $result = $conn->query($sql);
    ?>

    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Manage Sales | Smart Retail</title>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <style>
            :root { --sidebar-width: 250px; --primary-color: #4f46e5; --bg-color: #f3f4f6; }
            body { margin: 0;  font-family: Poppins, 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: var(--bg-color); }
            .main-content { padding: 30px; box-sizing: border-box; min-height: 100vh; }
            
            .card { background: white; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border: 1px solid #e5e7eb; overflow: hidden; }
            .card-header { background: #fff; padding: 15px 25px; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center; }
            .header-title { font-weight: bold; color: #374151; }
            
            .btn { padding: 8px 16px; border-radius: 6px; cursor: pointer; font-weight: 500; text-decoration: none; font-size: 14px; border: none; display: inline-block; }
            .btn-add { background-color: #494fff; color: white; }
            .btn-export { background-color: #f0ad4e; color: white; margin-right: 10px; }

            table { width: 100%; border-collapse: collapse; }
            th { background: #f9fafb; padding: 12px 20px; font-size: 13px; color: #6b7280; text-align: left; border-bottom: 1px solid #e5e7eb; }
            td { padding: 12px 20px; border-bottom: 1px solid #f3f4f6; font-size: 14px; color: #374151; }
            
            /* --- PAGINATION STYLES --- */
            .pagination-container {
                padding: 15px 25px;
                background: #fff;
                display: flex;
                justify-content: space-between;
                align-items: center;
                border-top: 1px solid #e5e7eb;
            }
            .pagination-info { font-size: 14px; color: #6b7280; }
            .pagination-links { display: flex; gap: 5px; }
            .page-link {
                padding: 6px 12px;
                border: 1px solid #d1d5db;
                border-radius: 4px;
                text-decoration: none;
                color: #374151;
                font-size: 13px;
                transition: all 0.2s;
            }
            .page-link:hover { background: #f3f4f6; border-color: #9ca3af; }
            .page-link.active {
                background: var(--primary-color);
                color: white;
                border-color: var(--primary-color);
            }
            .page-link.disabled {
                color: #9ca3af;
                pointer-events: none;
                background: #f9fafb;
            }

            .action-btns a { padding: 5px 10px; border-radius: 4px; color: white; text-decoration: none; font-size: 12px; margin-right: 5px; }
            .edit { background: #f0ad4e; }
            .delete { background: #d9534f; }
        </style>
    </head>
    <body>

    <?php   include('branch-sidebar.php');?>

    <div class="main-content">
        <div class="card">
            <div class="card-header">
                <div class="header-title">ALL SALES</div>
                <div>
                    <a href="export_sales.php" class="btn btn-export">EXPORT TO EXCEL</a>
                    <a href="add_sales.php" class="btn btn-add">ADD SALE</a>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Product Name</th>
                        <th>Quantity</th>
                        <th>Total Price</th>
                        <th>Date Sold</th>
                        <th style="text-align: center;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($result && $result->num_rows > 0): ?>
                        <?php $count = $start + 1; while($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $count++; ?></td>
                                <td><?php echo htmlspecialchars($row['name']); ?></td>
                                <td><?php echo $row['qty']; ?></td>
                                <td><?php echo number_format($row['price'], 2); ?></td>
                                <td><?php echo date("Y-m-d", strtotime($row['entrydate'])); ?></td>
                                <td style="text-align: center;" class="action-btns">
                                    <a href="add_sales.php?id=<?php echo $row['id']; ?>" class="edit">Edit</a>
                                    <a href="delete_sale.php?id=<?php echo $row['id']; ?>" class="delete" onclick="confirmDelete(event, this.href)">Delete</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6" style="text-align:center; padding: 20px;">No sales found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <div class="pagination-container">
                <div class="pagination-info">
                    Showing <?php echo ($start + 1); ?> to <?php echo min($start + $limit, $total_results); ?> of <?php echo $total_results; ?> entries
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