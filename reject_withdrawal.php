<?php
session_start();
require_once __DIR__ . '/admin_db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $withdrawalId = intval($_POST['id']);

    // Fetch withdrawal details
    $stmt = $conn->prepare("SELECT user_id, amount FROM withdrawals WHERE id = ? AND status = 'pending'");
    $stmt->bind_param("i", $withdrawalId);
    $stmt->execute();
    $result = $stmt->get_result();
    $withdrawal = $result->fetch_assoc();

    if ($withdrawal) {
        $userId = $withdrawal['user_id'];
        $amount = $withdrawal['amount'];

        // Update withdrawal status to rejected
        $updateStmt = $conn->prepare("UPDATE withdrawals SET status = 'rejected' WHERE id = ?");
        $updateStmt->bind_param("i", $withdrawalId);
        $updateStmt->execute();

        // Refund amount back to user's balance
        $refund = $conn->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
        $refund->bind_param("di", $amount, $userId);
        $refund->execute();

        $_SESSION['message'] = "❌ Withdrawal rejected and amount refunded.";
    } else {
        $_SESSION['error'] = "❌ Withdrawal not found or already processed.";
    }
}

header("Location: admin_dashboard.php");
exit();
?>
