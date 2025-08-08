<?php
session_start();
require_once 'db.php';

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION['user_id'];

// Fetch deposits
$depositsStmt = $pdo->prepare("SELECT amount, status, created_at FROM deposits WHERE user_id = ? ORDER BY created_at DESC");
$depositsStmt->execute([$userId]);
$deposits = $depositsStmt->fetchAll();

// Fetch withdrawals
$withdrawalsStmt = $pdo->prepare("SELECT amount, status, created_at FROM withdrawals WHERE user_id = ? ORDER BY created_at DESC");
$withdrawalsStmt->execute([$userId]);
$withdrawals = $withdrawalsStmt->fetchAll();

// OPTIONAL: Fetch task earnings
$tasksStmt = $pdo->prepare("SELECT task_name, reward, created_at FROM task_earnings WHERE user_id = ? ORDER BY created_at DESC");
$tasksStmt->execute([$userId]);
$taskEarnings = $tasksStmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>User Transaction History</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body {
            font-family: Arial;
            background: #000;
            padding: 20px;
            color: #fff;
            margin: 0;
            display: flex;
        }
        .sidebar {
            width: 200px;
            background: #121212;
            height: 100vh;
            position: fixed;
            display: flex;
            flex-direction: column;
            padding: 20px;
            border-right: 1px solid #1f1f1f;
        }
        .sidebar h2 {
            color: #0f0;
            margin-bottom: 30px;
            text-align: center;
        }
        .sidebar a {
            color: #bbb;
            text-decoration: none;
            padding: 12px;
            margin-bottom: 10px;
            border-radius: 8px;
            transition: 0.3s;
        }
        .sidebar a:hover,
        .sidebar a.active {
            background: #1e1e1e;
            color: #0f0;
        }
        .mobile-nav-toggle {
            display: none;
            cursor: pointer;
            font-size: 30px;
            padding: 10px 15px;
            position: fixed;
            top: 10px;
            left: 10px;
            z-index: 1001;
            background: #1e1e1e;
            border-radius: 8px;
        }
        .mobile-sidebar {
            display: none;
            flex-direction: column;
            position: fixed;
            top: 0;
            left: 0;
            width: 250px;
            height: 100vh;
            background: #121212;
            padding: 20px;
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.5);
            transform: translateX(-100%);
            transition: transform 0.3s ease-in-out;
            z-index: 1000;
        }
        .mobile-sidebar.show {
            transform: translateX(0);
            display: flex;
        }
        .close-btn {
            position: absolute;
            top: 10px;
            right: 20px;
            font-size: 30px;
            cursor: pointer;
        }
        .main-content {
            margin-left: 240px; /* Adjust for desktop sidebar */
            padding: 20px;
            width: 100%;
        }
        h2 {
            color: #0f0;
            margin-top: 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 40px;
        }
        th,
        td {
            border: 1px solid #0f0;
            padding: 10px;
            text-align: left;
        }
        th {
            background: #333;
            color: white;
        }
        td.status-approved, td.status-completed {
            color: green;
        }
        td.status-rejected {
            color: red;
        }
        td.status-pending {
            color: orange;
        }

        /* Responsive Styles */
        @media screen and (max-width: 768px) {
            .sidebar {
                display: none;
            }
            body {
                display: block;
                padding: 10px;
            }
            .main-content {
                margin-left: 0;
                padding: 10px;
            }
            .mobile-nav-toggle {
                display: block;
            }
            table, thead, tbody, th, td, tr {
                display: block;
            }
            thead tr {
                position: absolute;
                top: -9999px;
                left: -9999px;
            }
            tr {
                border: 1px solid #0f0;
                margin-bottom: 10px;
            }
            td {
                border: none;
                border-bottom: 1px solid #0f0;
                position: relative;
                padding-left: 50%;
                text-align: right;
            }
            td:before {
                position: absolute;
                top: 50%;
                left: 6px;
                width: 45%;
                padding-right: 10px;
                white-space: nowrap;
                content: attr(data-label);
                transform: translateY(-50%);
                font-weight: bold;
                text-align: left;
            }
        }
    </style>
</head>
<body>
    <div class="mobile-nav-toggle" onclick="toggleSidebar()">☰</div>
    <div class="mobile-sidebar" id="mobile-sidebar">
        <div class="close-btn" onclick="toggleSidebar()">×</div>
        <h2>Pecunia</h2>
        <a href="dashboard.php">Dashboard</a>
        <a>Tasks coming soon!!</a>
        <a href="deposit.php">Deposit</a>
        <a href="withdrawal.php">Withdraw</a>
        <a href="user_history.php" class="active">History</a>
        <a href="referrals.php">Referrals</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php">Logout</a>
    </div>
    <div class="sidebar">
        <h2>Pecunia</h2>
        <a href="dashboard.php">Dashboard</a>
        <a>Tasks coming soon!!</a>
        <a href="deposit.php">Deposit</a>
        <a href="withdrawal.php">Withdraw</a>
        <a href="user_history.php" class="active">History</a>
        <a href="referrals.php">Referrals</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php">Logout</a>
    </div>

    <div class="main-content">
        <h2>Deposit History</h2>
        <table>
            <thead>
                <tr>
                    <th>Amount (₦)</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($deposits) > 0): ?>
                    <?php foreach ($deposits as $deposit): ?>
                        <tr>
                            <td data-label="Amount (₦)"><?= number_format($deposit['amount'], 2) ?></td>
                            <td data-label="Status" class="status-<?= strtolower($deposit['status']) ?>"><?= ucfirst($deposit['status']) ?></td>
                            <td data-label="Date"><?= date('d M Y, h:i A', strtotime($deposit['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="3">No deposits found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <h2>Withdrawal History</h2>
        <table>
            <thead>
                <tr>
                    <th>Amount (₦)</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($withdrawals) > 0): ?>
                    <?php foreach ($withdrawals as $withdrawal): ?>
                        <tr>
                            <td data-label="Amount (₦)"><?= number_format($withdrawal['amount'], 2) ?></td>
                            <td data-label="Status" class="status-<?= strtolower($withdrawal['status']) ?>"><?= ucfirst($withdrawal['status']) ?></td>
                            <td data-label="Date"><?= date('d M Y, h:i A', strtotime($withdrawal['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="3">No withdrawals found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <h2>Task Earnings</h2>
        <table>
            <thead>
                <tr>
                    <th>Task</th>
                    <th>Reward</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($taskEarnings)): ?>
                    <?php foreach ($taskEarnings as $task): ?>
                        <tr>
                            <td data-label="Task"><?= htmlspecialchars($task['task_name']) ?></td>
                            <td data-label="Reward">₦<?= number_format($task['reward'], 2) ?></td>
                            <td data-label="Date"><?= date('d M Y, h:i A', strtotime($task['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="3">No task earnings found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('mobile-sidebar');
            sidebar.classList.toggle('show');
        }
    </script>
</body>
</html>