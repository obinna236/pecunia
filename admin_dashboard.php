<?php
session_start();

// --- START: Merged db.php and config.php content ---

// This assumes your main site's database connection details are correct.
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

/**
 * config.php content
 * For this example, we'll use a simple hardcoded admin check.
 */
// Corrected to a single, valid constant definition
define('ADMIN_USER', 'admin333@gmail.com');
define('ADMIN_PASS', 'password123'); // !! Use a hashed password in production !!

// --- END: Merged db.php and config.php content ---


// Simple Admin Authentication Check
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    if (isset($_POST['admin_login'])) {
        if ($_POST['username'] === ADMIN_USER && $_POST['password'] === ADMIN_PASS) {
            $_SESSION['is_admin'] = true;
            header('Location: ' . htmlspecialchars($_SERVER['PHP_SELF']));
            exit();
        } else {
            $login_error = "Invalid credentials.";
        }
    }
?>
    <!-- Admin Login Page HTML -->
    <!DOCTYPE html>
    <html lang="en">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Admin Login</title>
        <style>
            body {
                font-family: 'Segoe UI', sans-serif;
                background-color: #0e0e0e;
                color: #fff;
                display: flex;
                justify-content: center;
                align-items: center;
                height: 100vh;
                margin: 0;
            }

            .login-container {
                background: #1e1e1e;
                padding: 40px;
                border-radius: 12px;
                box-shadow: 0 0 15px rgba(15, 255, 0, 0.2);
                width: 350px;
                text-align: center;
            }

            .login-container h2 {
                color: #0f0;
                margin-bottom: 20px;
            }

            .login-container input {
                width: 100%;
                padding: 12px;
                margin-bottom: 15px;
                background: #282828;
                border: 1px solid #1f1f1f;
                border-radius: 8px;
                color: #fff;
                box-sizing: border-box;
            }

            .login-container button {
                width: 100%;
                padding: 12px;
                background: #0f0;
                color: #1e1e1e;
                border: none;
                border-radius: 8px;
                font-weight: bold;
                cursor: pointer;
            }

            .error {
                color: #ff4d4d;
                margin-top: 10px;
            }
        </style>
    </head>

    <body>
        <div class="login-container">
            <h2>Admin Login</h2>
            <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                <input type="text" name="username" placeholder="Username" required>
                <input type="password" name="password" placeholder="Password" required>
                <button type="submit" name="admin_login">Log In</button>
                <?php if (isset($login_error)) echo "<p class='error'>$login_error</p>"; ?>
            </form>
        </div>
    </body>

    </html>
<?php
    exit();
}

// --- PHP Logic for Admin Panel ---

// Handle POST requests for approving or rejecting withdrawals or uploading tasks
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['approve_withdrawal'])) {
        $transaction_id = $_POST['transaction_id'];

        // Get withdrawal details to update user balance
        $stmt = $pdo->prepare("SELECT user_id, amount FROM withdrawals WHERE id = ? AND status='pending'");
        $stmt->execute([$transaction_id]);
        $withdrawal = $stmt->fetch();

        if ($withdrawal) {
            // Start a transaction for a consistent update
            $pdo->beginTransaction();
            try {
                // Update withdrawal status to 'completed'
                $stmt = $pdo->prepare("UPDATE withdrawals SET status = 'completed' WHERE id = ?");
                $stmt->execute([$transaction_id]);

                // Update user balance (assuming a dedicated earnings column, if not, adjust)
                $stmt = $pdo->prepare("UPDATE users SET balance = balance - ? WHERE id = ?");
                $stmt->execute([$withdrawal['amount'], $withdrawal['user_id']]);

                $pdo->commit();
                $message = "Withdrawal request #{$transaction_id} approved.";
            } catch (Exception $e) {
                $pdo->rollBack();
                $message = "Error: Could not approve withdrawal. " . $e->getMessage();
            }
        } else {
            $message = "Error: Withdrawal request not found or already processed.";
        }
    } elseif (isset($_POST['reject_withdrawal'])) {
        $transaction_id = $_POST['transaction_id'];

        $stmt = $pdo->prepare("SELECT id FROM withdrawals WHERE id = ? AND status='pending'");
        $stmt->execute([$transaction_id]);
        $withdrawal = $stmt->fetch();

        if ($withdrawal) {
            // Update withdrawal status to rejected
            $stmt = $pdo->prepare("UPDATE withdrawals SET status = 'rejected' WHERE id = ?");
            $stmt->execute([$transaction_id]);
            $message = "Withdrawal request #{$transaction_id} rejected.";
        } else {
            $message = "Error: Withdrawal request not found or already processed.";
        }
    } elseif (isset($_POST['upload_task'])) {
        $title = $_POST['task_title'];
        $description = $_POST['task_description'];
        $reward = $_POST['task_reward'];
        $task_url = $_POST['task_url']; // New line for task URL

        // IMPORTANT: You need to add a `task_url` column to your `tasks` table in the database
        // for this code to work. For example: `ALTER TABLE tasks ADD task_url VARCHAR(255) NULL;`
        $stmt = $pdo->prepare("INSERT INTO tasks (title, description, reward, task_url, created_at) VALUES (?, ?, ?, ?, NOW())");
        if ($stmt->execute([$title, $description, $reward, $task_url])) {
            $message = "Task '{$title}' uploaded successfully.";
        } else {
            $message = "Error uploading task: " . $stmt->errorInfo()[2];
        }
    }
}

// --- Fetch Data for the Dashboard ---
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_deposits = $pdo->query("SELECT SUM(amount) FROM transactions WHERE type='deposit'")->fetchColumn() ?? 0;
$total_withdrawals = $pdo->query("SELECT SUM(amount) FROM withdrawals WHERE status='completed'")->fetchColumn() ?? 0;

// Fetch pending withdrawal requests
$withdrawal_requests_stmt = $pdo->prepare("SELECT w.*, u.username FROM withdrawals w JOIN users u ON w.user_id = u.id WHERE w.status='pending' ORDER BY w.created_at ASC");
$withdrawal_requests_stmt->execute();
$withdrawal_requests = $withdrawal_requests_stmt->fetchAll();

// Fetch all tasks for the task management section
$all_tasks_stmt = $pdo->prepare("SELECT * FROM tasks ORDER BY created_at DESC");
$all_tasks_stmt->execute();
$all_tasks = $all_tasks_stmt->fetchAll();

// Fetch all users for the user details table
$all_users_stmt = $pdo->prepare("SELECT id, username, balance, earnings FROM users ORDER BY id DESC");
$all_users_stmt->execute();
$all_users = $all_users_stmt->fetchAll();

// Dummy chart data for site progress (e.g., user growth)
$chart_labels = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
$chart_data = [50, 75, 120, 150, 180, 200, $total_users];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pecunia Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --bg-color: #0e0e0e;
            --sidebar-color: #121212;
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
            display: flex;
        }

        .sidebar {
            width: 250px;
            background: var(--sidebar-color);
            height: 100vh;
            position: fixed;
            display: flex;
            flex-direction: column;
            padding: 20px;
            border-right: 1px solid var(--border-color);
            box-sizing: border-box;
            transition: transform 0.3s ease-in-out;
            z-index: 1000;
        }

        .sidebar h2 {
            color: var(--highlight-color);
            margin-bottom: 30px;
            text-align: center;
            font-size: 1.5rem;
        }

        .sidebar a {
            color: var(--link-color);
            text-decoration: none;
            padding: 12px;
            margin-bottom: 10px;
            border-radius: 8px;
            transition: 0.3s;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: var(--card-color);
            color: var(--highlight-color);
        }

        .main {
            flex-grow: 1;
            padding: 20px;
            margin-left: 270px;
            transition: margin-left 0.3s ease-in-out;
            width: calc(100% - 270px);
            box-sizing: border-box;
        }

        .main h1 {
            color: var(--highlight-color);
            margin-bottom: 30px;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .card {
            background: var(--card-color);
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 0 10px rgba(15, 255, 0, 0.1);
            text-align: center;
            transition: transform 0.3s;
        }

        .card:hover {
            transform: translateY(-5px);
        }

        .card h3 {
            color: var(--highlight-color);
            margin-bottom: 10px;
        }

        .card p {
            font-size: 2rem;
            margin: 0;
        }

        .section-container {
            background: var(--card-color);
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 0 8px rgba(15, 255, 0, 0.1);
            margin-bottom: 20px;
        }

        .section-container h2 {
            color: var(--highlight-color);
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 10px;
            margin-bottom: 20px;
        }

        /* Withdrawal Requests Table */
        .request-table,
        .task-table {
            width: 100%;
            border-collapse: collapse;
        }

        .request-table th,
        .request-table td,
        .task-table th,
        .task-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }

        .request-table th,
        .task-table th {
            color: var(--highlight-color);
            font-weight: normal;
            font-size: 0.9rem;
        }

        .request-table td button {
            background: #0f0;
            color: #1e1e1e;
            border: none;
            padding: 8px 12px;
            border-radius: 6px;
            cursor: pointer;
            margin-right: 5px;
        }

        .request-table .reject-button,
        .task-table .delete-button {
            background: #ff4d4d;
            color: white;
        }

        /* Forms */
        .form-section {
            display: grid;
            gap: 20px;
        }

        .form-section label {
            display: block;
            margin-bottom: 5px;
            color: var(--link-color);
        }

        .form-section input,
        .form-section textarea {
            width: 100%;
            padding: 10px;
            background: var(--sidebar-color);
            border: 1px solid var(--border-color);
            border-radius: 6px;
            color: var(--text-color);
            box-sizing: border-box;
        }

        .form-section button {
            background: var(--highlight-color);
            color: var(--sidebar-color);
            border: none;
            padding: 12px 20px;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        /* Mobile Nav */
        .mobile-nav {
            display: none;
            background: var(--sidebar-color);
            width: 100%;
            position: fixed;
            bottom: 0;
            left: 0;
            z-index: 999;
            justify-content: space-around;
            padding: 10px 0;
            border-top: 1px solid var(--border-color);
        }

        .mobile-nav a {
            color: var(--link-color);
            text-decoration: none;
            font-size: 0.75rem;
            text-align: center;
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .mobile-nav a i {
            font-size: 1.2rem;
            margin-bottom: 5px;
        }

        .mobile-nav a.active {
            color: var(--highlight-color);
        }

        .mobile-nav a span {
            display: none;
        }

        /* Chart container to control size */
        .chart-container {
            position: relative;
            max-width: 600px;
            margin: 0 auto;
        }

        /* --- Responsive Media Queries --- */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-400%);
                width: 0;
            }

            .main {
                margin-left: 0;
                padding: 15px;
                width: 100%;
            }

            .dashboard-grid {
                grid-template-columns: 1fr 1fr;
            }

            .mobile-nav {
                display: flex;
            }

            .chart-container {
                max-width: 100%;
            }
        }

        @media (max-width: 576px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }

            .main {
                padding-bottom: 80px;
            }

            .mobile-nav a span {
                display: block;
            }
        }
    </style>
</head>

<body>

    <!-- Desktop Sidebar -->
    <div class="sidebar">
        <h2>Pecunia Admin</h2>
        <a href="#overview" class="active"><i class="fas fa-chart-line"></i> Dashboard</a>
        <a href="#users"><i class="fas fa-users"></i> Users</a>
        <a href="#withdrawals"><i class="fas fa-hand-holding-usd"></i> Withdrawals</a>
        <a href="#tasks"><i class="fas fa-tasks"></i> Upload Tasks</a>
        <a href="#manage-tasks"><i class="fas fa-trash-alt"></i> Manage Tasks</a>
        <a href="?logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>

    <div class="main">
        <h1>Admin Dashboard</h1>

        <?php if ($message): ?>
            <div style="background: rgba(15, 255, 0, 0.1); color: #0f0; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <div class="dashboard-grid">
            <div class="card">
                <h3>Total Users</h3>
                <p><?= htmlspecialchars($total_users) ?></p>
            </div>
            <div class="card">
                <h3>Total Deposits</h3>
                <p>₦<?= number_format($total_deposits, 2) ?></p>
            </div>
            <div class="card">
                <h3>Total Withdrawals</h3>
                <p>₦<?= number_format($total_withdrawals, 2) ?></p>
            </div>
            <div class="card">
                <h3>Pending Withdrawals</h3>
                <p><?= count($withdrawal_requests) ?></p>
            </div>
        </div>

        <div id="overview" class="section-container">
            <h2>Site Progress Chart</h2>
            <div class="chart-container">
                <canvas id="progressChart"></canvas>
            </div>
        </div>

        <div id="withdrawals" class="section-container">
            <h2>Withdrawal Requests</h2>
            <?php if (!empty($withdrawal_requests)): ?>
                <table class="request-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Amount</th>
                            <th>Bank Name</th>
                            <th>Account No.</th>
                            <th>Account Name</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($withdrawal_requests as $request): ?>
                            <tr>
                                <td>#<?= htmlspecialchars($request['id']) ?></td>
                                <td><?= htmlspecialchars($request['username']) ?></td>
                                <td>₦<?= number_format($request['amount'], 2) ?></td>
                                <td><?= htmlspecialchars($request['bank_name'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($request['account_number'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($request['account_name'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($request['created_at']) ?></td>
                                <td>
                                    <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" style="display: inline-block;">
                                        <input type="hidden" name="transaction_id" value="<?= htmlspecialchars($request['id']) ?>">
                                        <button type="submit" name="approve_withdrawal">Approve</button>
                                    </form>
                                    <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" style="display: inline-block;">
                                        <input type="hidden" name="transaction_id" value="<?= htmlspecialchars($request['id']) ?>">
                                        <button type="submit" name="reject_withdrawal" class="reject-button">Reject</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No pending withdrawal requests.</p>
            <?php endif; ?>
        </div>

        <div id="tasks" class="section-container">
            <h2>Upload New Task</h2>
            <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="form-section">
                <div>
                    <label for="task_title">Task Title</label>
                    <input type="text" id="task_title" name="task_title" required>
                </div>
                <div>
                    <label for="task_description">Task Description</label>
                    <textarea id="task_description" name="task_description" rows="4" required></textarea>
                </div>
                <div>
                    <label for="task_reward">Task Reward (₦)</label>
                    <input type="number" step="0.01" id="task_reward" name="task_reward" required>
                </div>
                <div>
                    <label for="task_url">Task URL/Link</label>
                    <input type="url" id="task_url" name="task_url" placeholder="https://example.com/task-page" required>
                </div>
                <div>
                    <button type="submit" name="upload_task">Upload Task</button>
                </div>
            </form>
        </div>

        <div id="manage-tasks" class="section-container">
            <h2>Manage Tasks</h2>
            <?php if (!empty($all_tasks)): ?>
                <table class="task-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Reward</th>
                            <th>URL</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($all_tasks as $task): ?>
                            <tr>
                                <td>#<?= htmlspecialchars($task['id']) ?></td>
                                <td><?= htmlspecialchars($task['title']) ?></td>
                                <td>₦<?= number_format($task['reward'], 2) ?></td>
                                <td><a href="<?= htmlspecialchars($task['task_url']) ?>" target="_blank">View Task</a></td>
                                <td>
                                    <form method="post" action="delete_task.php" style="display: inline-block;">
                                        <input type="hidden" name="task_id" value="<?= htmlspecialchars($task['id']) ?>">
                                        <button type="submit" class="delete-button" onclick="return confirm('Are you sure you want to delete this task? This action cannot be undone.');">
                                            Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No tasks have been uploaded yet.</p>
            <?php endif; ?>
        </div>

        <div id="users" class="section-container">
            <h2>User Details & Performance</h2>
            <?php if (!empty($all_users)): ?>
                <table class="request-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Balance</th>
                            <th>Earnings</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($all_users as $user): ?>
                            <tr>
                                <td><?= htmlspecialchars($user['id']) ?></td>
                                <td><?= htmlspecialchars($user['username']) ?></td>
                                <td>₦<?= number_format($user['balance'], 2) ?></td>
                                <td>₦<?= number_format($user['earnings'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No users found.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Mobile Navigation Bar -->
    <div class="mobile-nav">
        <a href="#overview" class="active"><i class="fas fa-chart-line"></i><span>Dashboard</span></a>
        <a href="#users"><i class="fas fa-users"></i><span>Users</span></a>
        <a href="#withdrawals"><i class="fas fa-hand-holding-usd"></i><span>Withdrawals</span></a>
        <a href="#tasks"><i class="fas fa-tasks"></i><span>Tasks</span></a>
        <a href="#manage-tasks"><i class="fas fa-trash-alt"></i><span>Manage</span></a>
        <a href="?logout"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('progressChart').getContext('2d');
            const progressChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: <?= json_encode($chart_labels) ?>,
                    datasets: [{
                        label: 'User Growth',
                        data: <?= json_encode($chart_data) ?>,
                        backgroundColor: 'rgba(0, 255, 0, 0.6)',
                        borderColor: '#0f0',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        x: {
                            ticks: {
                                color: '#fff'
                            },
                            grid: {
                                color: '#333'
                            }
                        },
                        y: {
                            ticks: {
                                color: '#fff'
                            },
                            grid: {
                                color: '#333'
                            }
                        }
                    }
                }
            });

            // Add smooth scrolling for navigation links
            document.querySelectorAll('.sidebar a, .mobile-nav a').forEach(anchor => {
                anchor.addEventListener('click', function(e) {
                    const href = this.getAttribute('href');
                    if (href.startsWith('#')) {
                        e.preventDefault();
                        const target = document.querySelector(href);
                        if (target) {
                            window.scrollTo({
                                top: target.offsetTop - 20, // Adjust for padding
                                behavior: 'smooth'
                            });
                            document.querySelectorAll('.sidebar a, .mobile-nav a').forEach(link => {
                                link.classList.remove('active');
                            });
                            this.classList.add('active');
                        }
                    }
                });
            });

            // Highlight active link on initial load and scroll
            const sections = document.querySelectorAll('.section-container');
            const navLinks = document.querySelectorAll('.sidebar a, .mobile-nav a');

            const observer = new IntersectionObserver(entries => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const id = entry.target.getAttribute('id');
                        navLinks.forEach(link => {
                            link.classList.remove('active');
                            if (link.getAttribute('href') === `#${id}`) {
                                link.classList.add('active');
                            }
                        });
                    }
                });
            }, {
                threshold: 0.5
            }); // Adjust threshold as needed

            sections.forEach(section => {
                observer.observe(section);
            });
        });
    </script>

</body>

</html>
