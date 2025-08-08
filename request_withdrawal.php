<?php
session_start();
$user_id = $_SESSION['user_id']; // assuming login sets this
$conn = new mysqli("localhost", "root", "", "pecunia");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$amount = floatval($_POST['amount']);
$bank_name = $_POST['bank_name'];
$account_number = $_POST['account_number'];
$account_name = $_POST['account_name'];
$fee = 100.00;
$total_deducted = $amount + $fee;

// fetch current balance
$balance_query = $conn->prepare("SELECT balance FROM users WHERE id = ?");
$balance_query->bind_param("i", $user_id);
$balance_query->execute();
$balance_query->bind_result($balance);
$balance_query->fetch();
$balance_query->close();

if ($amount < 1000) {
    echo "❌ Minimum withdrawal is ₦1,000.";
} elseif ($balance < $total_deducted) {
    echo "❌ Insufficient balance.";
} else {
    // insert withdrawal request
    $stmt = $conn->prepare("INSERT INTO withdrawals (user_id, amount, fee, total_deducted, bank_name, account_number, account_name) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("idddsss", $user_id, $amount, $fee, $total_deducted, $bank_name, $account_number, $account_name);
    $stmt->execute();
    $stmt->close();

    // update balance
    $new_balance = $balance - $total_deducted;
    $update = $conn->prepare("UPDATE users SET balance = ? WHERE id = ?");
    $update->bind_param("di", $new_balance, $user_id);
    $update->execute();
    $update->close();

    echo "✅ Withdrawal of ₦" . number_format($amount) . " requested successfully.<br>";
    echo "Processing fee: ₦100<br>";
    echo "New balance: ₦" . number_format($new_balance) . "<br>";
    echo "<a href='dashboard.php'>← Go back to Dashboard</a>";
}
?>
