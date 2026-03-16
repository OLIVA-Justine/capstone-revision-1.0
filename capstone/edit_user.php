<?php
session_start();
include 'db.php';

// Check if admin is logged in
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit();
}

// Get user ID from URL
$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($user_id <= 0) {
    $_SESSION['errors'] = ['Invalid user ID'];
    header('Location: manage_branch.php');
    exit();
}

// Get user data
$stmt = $conn->prepare("SELECT * FROM tbl_users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['errors'] = ['User not found'];
    header('Location: manage_branch.php');
    exit();
}

$user = $result->fetch_assoc();
$stmt->close();

// Get branches for dropdown
$branches = [];
$branch_query = $conn->query("SELECT id, branch_name FROM branches WHERE status = 'active' ORDER BY branch_name");
if ($branch_query) {
    while ($b = $branch_query->fetch_assoc()) {
        $branches[] = $b;
    }
}

// Position options
$positions = ['Admin', 'User'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User</title>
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
            max-width: 800px;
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

        .btn-secondary:hover {
            background: #4b5563;
        }

        .btn-group {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }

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

        .alert-info {
            background: #dbeafe;
            color: #1e40af;
            border: 1px solid #93c5fd;
        }

        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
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
            <h1>✏️ Edit User</h1>
            <p>Update user account information</p>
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

        <div class="alert alert-info">
            ℹ️ Leave password field empty to keep current password
        </div>

        <!-- Edit User Form -->
        <div class="card">
            <div class="card-header">Edit User: <?= htmlspecialchars($user['username']) ?></div>
            <div class="card-body">
                <form method="POST" action="process_edit_user.php">
                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">First Name</label>
                            <input type="text" class="form-control" name="firstname" 
                                   value="<?= htmlspecialchars($user['firstname']) ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Last Name</label>
                            <input type="text" class="form-control" name="lastname" 
                                   value="<?= htmlspecialchars($user['lastname']) ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" name="username" 
                                   value="<?= htmlspecialchars($user['username']) ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">New Password (Optional)</label>
                            <input type="password" class="form-control" name="password" 
                                   placeholder="Leave blank to keep current password">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Position</label>
                            <select class="form-control" name="position" required>
                                <option value="">Select Position</option>
                                <?php foreach($positions as $pos): ?>
                                    <option value="<?= htmlspecialchars($pos) ?>" 
                                            <?= ($user['position'] === $pos) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($pos) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Assign Branch</label>
                            <select class="form-control" name="branch_id" required>
                                <option value="">Select Branch</option>
                                <?php foreach($branches as $branch): ?>
                                    <option value="<?= $branch['id'] ?>" 
                                            <?= ($user['branch_id'] == $branch['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($branch['branch_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="btn-group">
                        <a href="manage_branch.php" class="btn btn-secondary">↩️ Cancel</a>
                        <button type="submit" class="btn btn-primary">💾 Save Changes</button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>

</body>
</html>