<?php
session_start();
include 'db.php';

// Check if admin is logged in
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit();
}

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['errors'] = ['Invalid request method'];
    header('Location: manage_branch.php');
    exit();
}

// Get and sanitize form inputs
$firstname = trim($_POST['firstname'] ?? '');
$lastname = trim($_POST['lastname'] ?? '');
$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');
$position = trim($_POST['position'] ?? '');
$branch_id = (int)($_POST['branch_id'] ?? 0);

// Validation
$errors = [];

if (empty($firstname)) {
    $errors[] = "First name is required";
}

if (empty($lastname)) {
    $errors[] = "Last name is required";
}

if (empty($username)) {
    $errors[] = "Username is required";
} elseif (strlen($username) < 3) {
    $errors[] = "Username must be at least 3 characters";
}

if (empty($password)) {
    $errors[] = "Password is required";
} elseif (strlen($password) < 6) {
    $errors[] = "Password must be at least 6 characters";
}

if (empty($position)) {
    $errors[] = "Position is required";
}

if ($branch_id <= 0) {
    $errors[] = "Valid branch must be selected";
}

// Check if username already exists
if (empty($errors)) {
    $stmt_check = $conn->prepare("SELECT id FROM tbl_users WHERE username = ?");
    $stmt_check->bind_param("s", $username);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check->num_rows > 0) {
        $errors[] = "Username already exists. Please choose a different username.";
    }
    $stmt_check->close();
}

// If validation fails, redirect back with errors
if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    $_SESSION['form_data'] = $_POST;
    header('Location: manage_branch.php');
    exit();
}

// Hash password
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Insert into database
try {
    $stmt = $conn->prepare("
        INSERT INTO tbl_users 
        (firstname, lastname, username, password, position, branch_id, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $stmt->bind_param(
        "sssssi",
        $firstname,
        $lastname,
        $username,
        $hashed_password,
        $position,
        $branch_id
    );
    
    if ($stmt->execute()) {
        $user_id = $conn->insert_id;
        
        // Success
        $_SESSION['success_message'] = "User account created successfully! Username: $username";
        unset($_SESSION['form_data']);
        
        header('Location: manage_branch.php');
        exit();
    } else {
        throw new Exception("Failed to create user: " . $stmt->error);
    }
    
} catch (Exception $e) {
    error_log("Create User Error: " . $e->getMessage());
    
    $_SESSION['errors'] = ["An error occurred while creating the user. Please try again."];
    $_SESSION['form_data'] = $_POST;
    
    header('Location: manage_branch.php');
    exit();
    
} finally {
    if (isset($stmt)) {
        $stmt->close();
    }
    $conn->close();
}
?>