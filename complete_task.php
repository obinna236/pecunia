<?php
// complete_task.php - Handles the completion of a task

session_start();

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    // If not logged in, redirect them to the login page
    header("Location: login.php");
    exit();
}

// --- START: Merged db.php content ---
// This part is included to ensure the script has a database connection.
// In a real application, you'd typically include a separate 'db.php' file.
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


$user_id = $_SESSION['user_id'];
$message = '';

// Check if the request is a POST request and has the task_id
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['task_id'])) {
    $task_id = $_POST['task_id'];

    // Use a transaction to ensure all database operations succeed or fail together
    $pdo->beginTransaction();

    try {
        // First, check if the user has already completed this task
        $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM user_completed_tasks WHERE user_id = ? AND task_id = ?");
        $check_stmt->execute([$user_id, $task_id]);
        $already_completed = $check_stmt->fetchColumn();

        if ($already_completed > 0) {
            $message = "You have already completed this task.";
            // Commit the transaction, as no changes were made
            $pdo->commit(); 
        } else {
            // Fetch the task reward
            $task_stmt = $pdo->prepare("SELECT reward FROM tasks WHERE id = ?");
            $task_stmt->execute([$task_id]);
            $task = $task_stmt->fetch();

            if ($task) {
                $reward = $task['reward'];

                // Update the user's balance
                $update_balance_stmt = $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
                $update_balance_stmt->execute([$reward, $user_id]);

                // Record the completed task
                $record_completion_stmt = $pdo->prepare("INSERT INTO user_completed_tasks (user_id, task_id, completed_at) VALUES (?, ?, NOW())");
                $record_completion_stmt->execute([$user_id, $task_id]);

                // All operations were successful, so commit the transaction
                $pdo->commit();
                $message = "Task completed successfully! ₦" . number_format($reward, 2) . " has been added to your balance.";
            } else {
                // Task not found
                $message = "Error: The selected task was not found.";
                $pdo->rollBack();
            }
        }

    } catch (PDOException $e) {
        // An error occurred, so roll back the transaction
        $pdo->rollBack();
        $message = "An error occurred while completing the task: " . $e->getMessage();
    }
} else {
    // If the request method is not POST or task_id is missing, set an error message
    $message = "Invalid request.";
}

// Store the message in the session to display it on the tasks page
$_SESSION['message'] = $message;

// Redirect the user back to the tasks page
header("Location: tasks.php");
exit();
?>
