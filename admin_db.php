<?php
$host = "localhost";
$username = "root";
$password = "";
$database = "pecunia";

// Admin DB connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Admin DB Connection failed: " . $conn->connect_error);
}
?>
