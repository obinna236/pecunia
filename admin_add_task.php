<?php
// admin_add_task.php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add New Task - Admin</title>
</head>
<body>
    <h2>Add a New Task</h2>
    <form action="process_add_task.php" method="POST">
        <label>Task Title:</label><br>
        <input type="text" name="title" required><br><br>

        <label>Description:</label><br>
        <textarea name="description" rows="4" required></textarea><br><br>

        <input type="submit" value="Add Task">
    </form>

    <br>
    <a href="admin_dashboard.php">⬅ Back to Dashboard</a>
</body>
</html>
