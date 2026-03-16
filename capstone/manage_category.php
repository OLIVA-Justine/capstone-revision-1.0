<?php
include 'db.php';

// --- PHP Logic for CRUD Operations (Reverted to original structure) ---

// Add Category
if (isset($_POST['add_category'])) {
    $name = $_POST['name'];
    $desc = $_POST['description'];

    $stmt = $conn->prepare("INSERT INTO tbl_category (name, description) VALUES (?, ?)");
    $stmt->bind_param("ss", $name, $desc);
    $stmt->execute();
    $stmt->close();
    // Redirect to prevent form resubmission
    header("Location: manage_category.php");
    exit;
}

// EDIT category - fetch data
$edit_id = null;
$edit_category = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $result_edit = $conn->query("SELECT * FROM tbl_category WHERE id_category = $edit_id");
    if ($result_edit && $result_edit->num_rows > 0) {
        $edit_category = $result_edit->fetch_assoc();
    }
}

// UPDATE category
if (isset($_POST['update_category'])) {
    $id = intval($_POST['id_category']);
    // Using original syntax with real_escape_string
    $name = $conn->real_escape_string($_POST['name']);
    $description = $conn->real_escape_string($_POST['description']);

    $conn->query("UPDATE tbl_category SET name='$name', description='$description' WHERE id_category=$id");
    header("Location: manage_category.php");
    exit;
}

// Delete Category
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM tbl_category WHERE id_category=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header("Location: manage_category.php");
    exit;
}

// Get All Categories for Display
$result = $conn->query("SELECT * FROM tbl_category ORDER BY id_category DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Categories</title>
    <!-- Include your custom styles from style.css here if needed -->
    <link rel="stylesheet" href="style.css"> 
    
    <style>
        /* Define color variables if they are used elsewhere (e.g., in sidebar.php) */
        :root {
            --base-clr: #f8f9fa; /* Light background for page-body */
            --primary-clr: #0d6efd; /* Added Primary Blue for theme consistency */
            --sidebar-width: 250px; /* Placeholder width for sidebar */
            --bs-gutter-x: 1.5rem; /* Standard Bootstrap gutter */
        }
        
        /*
        * Base Styling and Utilities
        * Replaces Bootstrap's base classes
        */
        .page-body {
            /* bg-light */
            background-color: var(--base-clr);
        }

        .main-content-area {
            /* container-fluid mt-4 */
            /* Adjusted width to leave space for the sidebar */
            width: calc(100% - var(--sidebar-width)); 
            padding-right: 0.75rem;
            padding-left: 0.75rem;
            padding-bottom: 80px; 
            margin-right: auto;
            margin-left: auto;
            margin-top: 80px !important; /* mt-4 */
            
            /* If the sidebar is NOT fixed, remove 'width: calc...' and use 'max-width' instead */
        }

        .shadow-sm {
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075) !important;
        }

        .mt-2 { margin-top: 0.5rem !important; }
        .mb-3 { margin-bottom: 1rem !important; }
        .p-0 { padding: 0 !important; }

        /*
        * Grid System (Custom)
        */
        .custom-row {
            /* row */
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-start; /* Default to left-align columns */
            margin-right: -0.75rem; /* Equivalent to Bootstrap's negative gutter */
            margin-left: -0.75rem; /* Equivalent to Bootstrap's negative gutter */
        }

        .col-5-of-12,
        .col-7-of-12 {
            /* Base column padding (gutter) */
            padding-right: 0.75rem;
            padding-left: 0.75rem;
            box-sizing: border-box; /* Ensures padding is included in width */
        }

        .col-5-of-12 {
            /* col-md-5 equivalent (41.66667% for 5/12) */
            flex: 0 0 auto;
            width: 41.66667%;
        }

        .col-7-of-12 {
            /* col-md-7 equivalent (58.33333% for 7/12) */
            flex: 0 0 auto;
            width: 58.33333%;
        }


        /*
        * Card Component
        */
        .card {
            position: relative;
            display: flex;
            flex-direction: column;
            min-width: 0;
            word-wrap: break-word;
            background-color: #fff;
            background-clip: border-box;
            border: 1px solid rgba(0, 0, 0, 0.125);
            border-radius: 0.375rem; /* Slightly rounded corners */
        }

        .card-header {
            padding: 0.5rem 1rem;
            margin-bottom: 0;
            background-color: rgba(0, 0, 0, 0.03);
            border-bottom: 1px solid rgba(0, 0, 0, 0.125);
            border-top-left-radius: calc(0.375rem - 1px);
            border-top-right-radius: calc(0.375rem - 1px);
        }

        .card-body {
            flex: 1 1 auto;
            padding: 1rem 1rem;
        }

        .card-footer {
            padding: 0.5rem 1rem;
            background-color: rgba(0, 0, 0, 0.03);
            border-top: 1px solid rgba(0, 0, 0, 0.125);
            border-bottom-left-radius: calc(0.375rem - 1px);
            border-bottom-right-radius: calc(0.375rem - 1px);
        }

        /*
        * Form Elements
        */
        .form-group {
            margin-bottom: 1rem;
        }

        .form-label {
            color: black;
            margin-bottom: 0.5rem;
            display: inline-block;
        }

        .form-control {
            display: block;
            box-sizing: border-box;
            width: 100%;
            padding: 0.375rem 0.75rem;
            font-size: 1rem;
            font-weight: 400;
            line-height: 1.5;
            color: #212529;
            background-color: #fff;
            background-clip: padding-box;
            border: 1px solid #ced4da;
            appearance: none;
            border-radius: 0.375rem;
            transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }

        .form-control:focus {
            color: #212529;
            background-color: #fff;
            border-color: #86b7fe;
            outline: 0;
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
        }

        /*
        * Table Styling
        */
        .custom-table {
            width: 100%;
            margin-bottom: 1rem;
            color: #212529;
            vertical-align: top;
            border-color: #dee2e6;
            border-collapse: collapse;
        }

        /* Table Column Alignment */
        .custom-table th, .custom-table td {
            text-align: center;
        }
        .custom-table th:nth-child(1), .custom-table td:nth-child(1) { text-align: center; } 
        .custom-table th:nth-child(2), .custom-table td:nth-child(2) { text-align: left; } 
        .custom-table th:nth-child(3), .custom-table td:nth-child(3) { text-align: left; } 
        .custom-table th:nth-child(4), .custom-table td:nth-child(4) { text-align: center; }

        .custom-table > :not(caption) > * > * {
            padding: 0.5rem 0.5rem;
            background-color: var(--bs-table-bg);
            border-bottom-width: 1px;
            box-shadow: inset 0 0 0 9999px var(--bs-table-accent-bg);
            vertical-align: middle;
        }
        
        /* Striped rows */
        .striped-table > tbody > tr:nth-of-type(odd) > * {
            background-color: rgba(0, 0, 0, 0.05);
        }
        
        /* Hover effect */
        .hover-table > tbody > tr:hover > * {
            background-color: rgba(0, 0, 0, 0.075);
        }

        /* --- STYLED TABLE THEME (PRIMARY) --- */
        .table-primary-theme { 
            /* Light blue background for header row */
            --bs-table-bg: #cfe2ff; 
            --bs-table-border-color: #9ec5fe;
            color: #084298; /* Dark blue text */
        }
        .table-primary-theme th { color: inherit; }

        /*
        * Colors and Typography
        */
        .bg-primary-theme { background-color: var(--primary-clr) !important; } /* Blue for headers */
        .bg-danger { background-color: #dc3545 !important; } 
        .text-white { color: #fff !important; }
        .fw-bold { font-weight: 700 !important; }

        /*
        * Button Styling
        */
        .btn {
            display: inline-block;
            font-weight: 400;
            line-height: 1.5;
            color: #212529;
            text-align: center;
            text-decoration: none;
            vertical-align: middle;
            cursor: pointer;
            user-select: none;
            background-color: transparent;
            border: 1px solid transparent;
            padding: 0.375rem 0.75rem;
            font-size: 1rem;
            border-radius: 0.375rem;
            transition: color 0.15s ease-in-out, background-color 0.15s ease-in-out, border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }

        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
            border-radius: 0.25rem;
        }

        .btn.btn-secondary.w-100.mt-2 {
            width: calc(100% - 1.5rem) !important; 
            margin-left: auto !important;
            margin-right: auto !important;
        }

        .w-100 { width: 100% !important; }

        /* Primary Button (Blue) */
        .btn-primary {
            color: #fff; background-color: #0d6efd; border-color: #0d6efd;
        }
        .btn-primary:hover {
            background-color: #0b5ed7; border-color: #0a58ca;
        }

        /* Danger Button (Red) */
        .btn-danger {
            color: #fff; background-color: #dc3545; border-color: #dc3545;
        }
        .btn-danger:hover {
            background-color: #bb2d3b; border-color: #b02a37;
        }

        /* Secondary Button (Gray) */
        .btn-secondary {
            color: #fff; background-color: #6c757d; border-color: #6c757d;
        }
        .btn-secondary:hover {
            background-color: #5c636a; border-color: #565e64;
        }

        /* Success Button (Green) */
        .btn-success {
            color: #fff; background-color: #198754; border-color: #198754;
        }
        .btn-success:hover {
            background-color: #157347; border-color: #146c43;
        }

        /* Actions in Table Cells */
        td .btn {
            margin-right: 0.25rem;
        }

        .description-cell {
            max-width: 200px; 
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Small screen spacing - Ensures stacking on mobile */
        @media (max-width: 768px) {
            .custom-row {
                flex-direction: column;
            }

            .col-5-of-12,
            .col-7-of-12 {
                width: 100%;
                margin-bottom: 1rem;
            }
        }
    </style>
</head>
<body class="page-body">

<?php include 'sidebar.php'; ?>

<div class="main-content-area mt-4">

    <!-- MAIN CONTENT ROW (Form and Table Side-by-Side on Desktop) -->
    <div class="custom-row">

        <!-- LEFT COLUMN (Form) -->
        <div class="col-5-of-12">
            <div class="card shadow-sm">
                <!-- Changed bg-danger to bg-primary-theme for a standard primary look -->
                <div class="card-header bg-primary-theme text-white fw-bold">
                    <?= $edit_category ? "Edit Category" : "Add New Category" ?>
                </div>

                <div class="card-body">
                    <form method="POST" action="manage_category.php">
                        <?php if ($edit_category): ?>
                            <input type="hidden" name="id_category" value="<?= $edit_category['id_category'] ?>">
                            <!-- Keep original update action name for consistency -->
                            <input type="hidden" name="update_category" value="1"> 
                        <?php else: ?>
                            <!-- Keep original add action name for consistency -->
                            <input type="hidden" name="add_category" value="1">
                        <?php endif; ?>

                        <div class="form-group mb-2">
                            <label class="form-label">Category Name</label>
                            <input type="text" class="form-control" name="name" required
                                value="<?= htmlspecialchars($edit_category['name'] ?? '') ?>">
                        </div>

                        <div class="form-group mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description"><?= htmlspecialchars($edit_category['description'] ?? '') ?></textarea>
                        </div>

                        <?php if ($edit_category): ?>
                            <!-- Update button stays primary (blue) -->
                            <button type="submit" class="btn btn-primary w-100">Update Category</button>
                            <a href="manage_category.php" class="btn btn-secondary w-100 mt-2">Cancel</a>
                        <?php else: ?>
                            <!-- Save button changed from danger (red) to success (green) -->
                            <button type="submit" class="btn btn-success w-100">Save Category</button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>


        <!-- RIGHT COLUMN (Table) -->
        <div class="col-7-of-12">
            <div class="card shadow-sm">
                <!-- Changed bg-danger to bg-primary-theme for a standard primary look -->
                <div class="card-header bg-primary-theme text-white fw-bold">
                    Current Categories
                </div>

                <div class="card-body p-0">
                    <table class="custom-table striped-table hover-table mb-0">
                        <!-- Changed table-danger to table-primary-theme -->
                        <thead class="table-primary-theme">
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Description</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                                $counter = 1;
                                // Check if $result is valid and contains rows before looping
                                if ($result && $result->num_rows > 0) {
                                    while ($row = $result->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= $counter++ ?></td>
                                            <td style="text-align: left;"><?= htmlspecialchars($row['name']) ?></td>
                                            <!-- Title attribute shows full description on hover -->
                                            <td class="description-cell" title="<?= htmlspecialchars($row['description']) ?>" style="text-align: left;">
                                                <?= htmlspecialchars($row['description']) ?>
                                            </td>
                                            <td>
                                                <!-- Links changed to category.php -->
                                                <a href="manage_category.php?edit=<?= $row['id_category'] ?>" class="btn btn-sm btn-primary">Edit</a>
                                                <!-- Delete button stays danger (red) -->
                                                <a href="manage_category.php?delete=<?= $row['id_category'] ?>" class="btn btn-sm btn-danger">Delete</a>
                                            </td>
                                        </tr>
                                <?php endwhile; 
                                } else { ?>
                                    <tr>
                                        <td colspan="4" style="text-align: center; padding: 1rem;">No categories found.</td>
                                    </tr>
                                <?php } ?>
                        </tbody>
                    </table>
                </div>

                <div class="card-footer">
                    <!-- Export button uses the green success style -->
                    <a href="export_category.php" class="btn btn-success btn-sm">Export to Excel</a>
                </div>
            </div>
        </div>
    </div>

</div>


</body>
</html>