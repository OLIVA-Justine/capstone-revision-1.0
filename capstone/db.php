<?php
$host = "localhost";
$user = "root"; // default in XAMPP
$pass = "";     // empty password by default
$db   = "db_capstone";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
