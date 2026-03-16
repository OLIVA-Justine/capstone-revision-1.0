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

// Prevent deleting yourself
$current_username = $_SESSION['username'];
$stmt_check = $conn->prepare("SELECT username FROM tbl_users WHERE id = ?");
$stmt_check->bind_param("i", $user_id);
$stmt_check->execute();
$result_check = $stmt_check->get_result();

if ($result_check->num_rows === 0) {
    $_SESSION['errors'] = ['User not found'];
    header('Location: manage_branch.php');
    exit();
}

$user_to_delete = $result_check->fetch_assoc();

if ($user_to_delete['username'] === $current_username) {
    $_SESSION['errors'] = ['You cannot delete your own account'];
    header('Location: manage_branch.php');
    exit();
}

$stmt_check->close();

// Delete user
try {
    $stmt = $conn->prepare("DELETE FROM tbl_users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            $_SESSION['success_message'] = "User deleted successfully!";
        } else {
            $_SESSION['errors'] = ['User not found or already deleted'];
        }
    } else {
        throw new Exception("Failed to delete user: " . $stmt->error);
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    error_log("Delete User Error: " . $e->getMessage());
    $_SESSION['errors'] = ["An error occurred while deleting the user. Please try again."];
}

$conn->close();
header('Location: manage_branch.php');
exit();
?>