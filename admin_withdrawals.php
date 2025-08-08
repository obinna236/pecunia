<?php
require_once __DIR__ . '/admin_db.php';

// Handle approval/rejection
if (isset($_GET['approve'])) {
    $id = intval($_GET['approve']);
    $conn->query("UPDATE withdrawals SET status = 'approved', approved_at = NOW() WHERE id = $id");
} elseif (isset($_GET['reject'])) {
    $id = intval($_GET['reject']);
    $conn->query("UPDATE withdrawals SET status = 'rejected' WHERE id = $id");
}

// Fetch withdrawal requests
$sql = "SELECT w.*, u.email 
        FROM withdrawals w 
        JOIN users u ON w.user_id = u.id 
        ORDER BY w.requested_at DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Withdrawals - Admin</title>
    <style>
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        th, td {
            padding: 10px;
            border: 1px solid #ddd;
        }
        th {
            background: #007bff;
            color: white;
        }
        .actions a {
            margin-right: 10px;
            text-decoration: none;
        }
        .approve { color: green; }
        .reject { color: red; }
    </style>
</head>
<body>

<h2>Withdrawals</h2>

<table>
    <tr>
        <th>User</th>
        <th>Amount</th>
        <th>Bank</th>
        <th>Account No.</th>
        <th>Account Name</th>
        <th>Date</th>
        <th>Status</th>
        <th>Actions</th>
    </tr>

    <?php while($row = $result->fetch_assoc()): ?>
    <tr>
        <td><?= htmlspecialchars($row['email']) ?></td>
        <td>₦<?= number_format($row['amount'], 2) ?></td>
        <td><?= htmlspecialchars($row['bank_name']) ?></td>
        <td><?= htmlspecialchars($row['account_number']) ?></td>
        <td><?= htmlspecialchars($row['account_name']) ?></td>
        <td><?= date('M d, Y', strtotime($row['requested_at'])) ?></td>
        <td><?= ucfirst($row['status']) ?></td>
        <td class="actions">
            <?php if ($row['status'] == 'pending'): ?>
                <a href="?approve=<?= $row['id'] ?>" class="approve">✅ Approve</a>
                <a href="?reject=<?= $row['id'] ?>" class="reject">❌ Reject</a>
            <?php else: ?>
                <span>N/A</span>
            <?php endif; ?>
        </td>
    </tr>
    <?php endwhile; ?>

</table>

</body>
</html>
