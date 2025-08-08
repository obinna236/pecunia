<?php
// tasks.php - User's main task page

session_start();

// --- START: Merged db.php content ---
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


// Check if the user is logged in, if not, redirect to the login page
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$tasks = [];
$completed_tasks_ids = [];

// Check for a success or error message from the complete_task.php script
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']); // Clear the message after displaying
}

// Fetch user's current balance
$stmt = $pdo->prepare("SELECT balance FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();
$user_balance = $user['balance'] ?? 0;

// Use a try-catch block to handle the case where the 'user_completed_tasks' or 'tasks' table is missing
try {
    // First, fetch the IDs of all tasks the current user has completed
    $completed_tasks_stmt = $pdo->prepare("SELECT task_id FROM user_completed_tasks WHERE user_id = ?");
    $completed_tasks_stmt->execute([$user_id]);
    $completed_tasks_ids = $completed_tasks_stmt->fetchAll(PDO::FETCH_COLUMN, 0);

    // Fetch all available tasks from the `tasks` table uploaded by the admin
    $tasks_stmt = $pdo->prepare("SELECT * FROM tasks ORDER BY created_at DESC");
    $tasks_stmt->execute();
    $tasks = $tasks_stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // This is the error handler for the 'table not found' error
    if ($e->getCode() == '42S02') {
        $message = "Database error: One or more required tables (tasks, user_completed_tasks) are missing. Please create them.";
    } else {
        $message = "An unexpected database error occurred: " . $e->getMessage();
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Available Tasks</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --bg-color: #0e0e0e;
            --card-color: #1e1e1e;
            --border-color: #1f1f1f;
            --highlight-color: #0f0;
            --text-color: #fff;
            --link-color: #bbb;
        }

        body {
            margin: 0;
            font-family: 'Segoe UI', sans-serif;
            background-color: var(--bg-color);
            color: var(--text-color);
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        .container {
            width: 100%;
            max-width: 800px;
            margin: 0 auto;
        }
        
        .header {
            width: 100%;
            background: var(--card-color);
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 1px solid var(--border-color);
        }
        
        .header h1 {
            color: var(--highlight-color);
            font-size: 1.5rem;
            margin: 0;
        }
        
        .header .balance {
            font-size: 1.2rem;
            color: var(--text-color);
        }

        .task-grid {
            display: grid;
            gap: 20px;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        }
        
        .task-card {
            background: var(--card-color);
            padding: 20px;
            border-radius: 12px;
            display: flex;
            flex-direction: column;
            border: 1px solid var(--border-color);
            box-shadow: 0 4px 10px rgba(15, 255, 0, 0.1);
        }
        
        .task-card h3 {
            color: var(--highlight-color);
            margin: 0 0 10px;
            font-size: 1.2rem;
        }
        
        .task-card p {
            font-size: 0.9rem;
            line-height: 1.5;
            flex-grow: 1; /* Allow description to take up available space */
        }
        
        .task-details {
            margin-top: 15px;
            border-top: 1px solid var(--border-color);
            padding-top: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .task-details .reward {
            font-size: 1.1rem;
            font-weight: bold;
        }
        
        .task-details .action-buttons {
            display: flex;
            gap: 10px;
        }
        
        .task-details .action-buttons a, 
        .task-details .action-buttons button {
            padding: 8px 15px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
            cursor: pointer;
            transition: background-color 0.3s;
            border: none;
        }
        
        .task-details .action-buttons .task-link {
            background: #2e2e2e;
            color: var(--highlight-color);
        }
        .task-details .action-buttons .task-link:hover { background: #3c3c3c; }

        .task-details .action-buttons .complete-task {
            background: var(--highlight-color);
            color: var(--bg-color);
        }
        .task-details .action-buttons .complete-task:hover:enabled {
            background: #00cc00;
        }

        .task-details .complete-task:disabled {
            background-color: #555;
            color: #aaa;
            cursor: not-allowed;
        }

        .task-details .completed-text {
            color: var(--highlight-color);
            font-weight: bold;
        }

        .message {
            background: rgba(15, 255, 0, 0.1);
            color: var(--highlight-color);
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            width: 100%;
            max-width: 800px;
        }

        /* Mobile specific styles */
        @media (max-width: 500px) {
            body { padding: 10px; }
            .header { flex-direction: column; align-items: flex-start; gap: 10px; }
            .header h1 { font-size: 1.2rem; }
            .header .balance { font-size: 1rem; }
            .task-grid { grid-template-columns: 1fr; }
            .task-details { flex-direction: column; align-items: flex-start; gap: 10px; }
            .task-details .action-buttons { flex-direction: row; width: 100%; }
            .task-details .action-buttons a, 
            .task-details .action-buttons button { flex: 1; text-align: center; }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>Available Tasks</h1>
        <div class="balance">
            Your Balance: ₦<?= number_format($user_balance, 2) ?>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="message"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <div class="task-grid">
        <?php foreach ($tasks as $task): ?>
            <?php 
            // Check if the user has already completed the task.
            $is_completed = in_array($task['id'], $completed_tasks_ids);
            ?>
            <div class="task-card">
                <h3><?= htmlspecialchars($task['title']) ?></h3>
                <p><?= htmlspecialchars($task['description']) ?></p>
                <div class="task-details">
                    <span class="reward">
                        Reward: ₦<?= number_format($task['reward'], 2) ?>
                    </span>
                    <div class="action-buttons">
                        <?php if ($is_completed): ?>
                            <span class="completed-text">Completed</span>
                        <?php else: ?>
                            <?php if (!empty($task['task_url'])): ?>
                                <!-- Added a data-task-id attribute to the link to identify the correct button -->
                                <a href="<?= htmlspecialchars($task['task_url']) ?>" class="task-link" target="_blank" data-task-id="<?= htmlspecialchars($task['id']) ?>">Go to Task</a>
                            <?php endif; ?>
                            <form method="post" action="complete_task.php">
                                <!-- This hidden input field sends the task ID to the server. -->
                                <input type="hidden" name="task_id" value="<?= htmlspecialchars($task['id']) ?>">
                                <!-- The button starts disabled and will be enabled by the script after the link is clicked -->
                                <button type="submit" class="complete-task" disabled data-task-id="<?= htmlspecialchars($task['id']) ?>">
                                    <span class="button-text">Complete Task</span>
                                    <span class="countdown"></span>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        // Find all 'Go to Task' links with a data-task-id attribute
        const links = document.querySelectorAll('.task-link[data-task-id]');

        links.forEach(link => {
            link.addEventListener('click', (event) => {
                // Prevent the link from navigating immediately
                event.preventDefault();

                const taskId = event.target.dataset.taskId;
                const button = document.querySelector(`.complete-task[data-task-id='${taskId}']`);

                if (button && button.disabled) {
                    let countdown = 20;
                    const countdownSpan = button.querySelector('.countdown');
                    const buttonTextSpan = button.querySelector('.button-text');

                    buttonTextSpan.textContent = 'Waiting';
                    countdownSpan.textContent = ` (${countdown}s)`;
                    
                    const timer = setInterval(() => {
                        countdown--;
                        if (countdown >= 0) {
                            countdownSpan.textContent = ` (${countdown}s)`;
                        }
                        
                        if (countdown <= 0) {
                            clearInterval(timer);
                            button.disabled = false;
                            countdownSpan.textContent = '';
                            buttonTextSpan.textContent = 'Complete Task';
                        }
                    }, 1000);
                }

                // Now, open the link in a new tab after the countdown starts
                window.open(event.target.href, '_blank');
            });
        });
    });
</script>

</body>
</html>
