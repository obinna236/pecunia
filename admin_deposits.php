<?php
session_start();
require 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit();
}

// Approve logic
if (isset($_GET['approve_id'])) {
    $stmt = $conn->prepare("UPDATE deposits SET status='approved' WHERE id=?");
    $stmt->execute([$_GET['approve_id']]);
    header("Location: admin_deposits.php");
    exit();
}

$deposits = $conn->query("SELECT d.*, u.full_name FROM deposits d JOIN users u ON d.user_id = u.id ORDER BY d.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin - Deposits</title>
    <style>
        body { font-family: Arial; padding: 20px; background: #f9f9f9; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ccc; padding: 8px; }
        th { background: #0a74da; color: #fff; }
        a.btn { color: white; background: green; padding: 5px 10px; text-decoration: none; border-radius: 3px; }
        a.btn:hover { background: darkgreen; }
    </style>
</head>
<body>
    <h2>Deposit Requests</h2>
    <a href="admin_dashboard.php">← Back to Dashboard</a>
    <table>
        <tr>
            <th>#</th>
            <th>User</th>
            <th>Amount</th>
            <th>Method</th>
            <th>Status</th>
            <th>Date</th>
            <th>Action</th>
        </tr>
        <?php foreach ($deposits as $index => $row): ?>
        <tr>
            <td><?= $index + 1 ?></td>
            <td><?= htmlspecialchars($row['full_name']) ?></td>
            <td>₦<?= number_format($row['amount'], 2) ?></td>
            <td><?= htmlspecialchars($row['payment_method']) ?></td>
            <td><?= htmlspecialchars($row['status']) ?></td>
            <td><?= $row['created_at'] ?></td>
            <td>
                <?php if ($row['status'] == 'pending'): ?>
                    <a class="btn" href="?approve_id=<?= $row['id'] ?>">Approve</a>
                <?php else: ?>
                    ✅ Approved
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>
