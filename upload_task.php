<?php
include 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $desc = $_POST['description'];
    $reward = $_POST['reward'];

    $stmt = $conn->prepare("INSERT INTO tasks (title, description, reward) VALUES (?, ?, ?)");
    $stmt->bind_param("ssd", $title, $desc, $reward);
    $stmt->execute();

    header("Location: admin_dashboard.php");
    exit();
}
?>
