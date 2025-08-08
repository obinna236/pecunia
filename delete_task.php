<?php
// delete_task.php - Handles the deletion of a task from the admin panel

session_start();

// --- START: Merged db.php content ---
// This part is included to ensure the script has a database connection.
// The connection details are taken from your admin.php file.
$host = 'localhost';
$db = 'pecunia';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
// --- END: Merged db.php content ---

// Check if the user is an admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    // If not an admin, redirect to the admin login page
    header('Location: admin_dashboard.php');
    exit();
}

$message = '';

// Check if the request is a POST request and has the task_id
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['task_id'])) {
    $task_id = $_POST['task_id'];

    // Use a transaction to ensure all database operations succeed or fail together
    $pdo->beginTransaction();

    try {
        // First, delete any records of this task from the user_completed_tasks table
        // This is important for database integrity to prevent orphaned data.
        $delete_completed_stmt = $pdo->prepare("DELETE FROM user_completed_tasks WHERE task_id = ?");
        $delete_completed_stmt->execute([$task_id]);

        // Now, delete the task itself from the tasks table
        $delete_task_stmt = $pdo->prepare("DELETE FROM tasks WHERE id = ?");
        $delete_task_stmt->execute([$task_id]);

        // Check if a task was actually deleted
        if ($delete_task_stmt->rowCount() > 0) {
            $pdo->commit();
            $message = "Task #{$task_id} has been deleted successfully.";
        } else {
            // No task was found with that ID
            $pdo->rollBack();
            $message = "Error: No task found with ID #{$task_id}.";
        }
    } catch (PDOException $e) {
        // An error occurred, so roll back the transaction
        $pdo->rollBack();
        $message = "An error occurred while deleting the task: " . $e->getMessage();
    }
} else {
    // If the request method is not POST or task_id is missing, set an error message
    $message = "Invalid request.";
}

// Store the message in the session to display it on the admin page
$_SESSION['message'] = $message;

// Redirect the user back to the admin page
header("Location: admin_dashboard.php");
exit();
?>
