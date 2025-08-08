<?php
// process_add_task.php
require 'db.php';
session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);

    $stmt = $pdo->prepare("INSERT INTO tasks (title, description) VALUES (?, ?)");
    if ($stmt->execute([$title, $description])) {
        echo "✅ Task added successfully. <a href='admin_add_task.php'>Add another</a> or <a href='admin_dashboard.php'>Go back</a>";
    } else {
        echo "❌ Failed to add task.";
    }
} else {
    header("Location: admin_add_task.php");
}
