<?php
session_start();
$host = 'localhost';
$user = 'root';
$pass = '';
$db = 'pecunia';

$conn = new mysqli($host, $user, $pass, $db);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['user_id'] ?? 0;

// Fetch user balance
$balance = 0;
$pending = 0;
$total_withdrawn = 0;

$user_query = $conn->prepare("SELECT balance FROM users WHERE id = ?");
$user_query->bind_param("i", $user_id);
$user_query->execute();
$user_query->bind_result($balance);
$user_query->fetch();
$user_query->close();

// Fetch withdrawal stats
$pending_query = $conn->prepare("SELECT SUM(amount) FROM withdrawals WHERE user_id = ? AND status = 'pending'");
$pending_query->bind_param("i", $user_id);
$pending_query->execute();
$pending_query->bind_result($pending);
$pending_query->fetch();
$pending_query->close();

$total_query = $conn->prepare("SELECT SUM(amount) FROM withdrawals WHERE user_id = ? AND status = 'completed'");
$total_query->bind_param("i", $user_id);
$total_query->execute();
$total_query->bind_result($total_withdrawn);
$total_query->fetch();
$total_query->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Withdraw Funds - Pecunia</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body {
            background-color: #121212;
            color: #fff;
            font-family: 'Segoe UI', sans-serif;
            padding: 20px;
            margin: 0;
            display: flex; /* Ensures sidebar and main content are side-by-side on desktop */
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
        .sidebar a:hover, .sidebar a.active {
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
        .withdrawal-container {
            max-width: 800px;
            margin: auto;
            background: #1e1e1e;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 0 10px #0f0;
            margin-left: 240px; /* Adjust for desktop sidebar */
        }
        h2 {
            color: #0f0;
            text-align: center;
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-top: 15px;
            margin-bottom: 5px;
            font-weight: bold;
        }
        input, select {
            width: 100%;
            padding: 10px;
            border-radius: 6px;
            border: 1px solid #444;
            background-color: #222;
            color: #fff;
        }
        .summary-box {
            background-color: #2a2a2a;
            padding: 15px;
            border-radius: 10px;
            margin-top: 20px;
            border-left: 4px solid #0f0;
        }
        .summary-box p {
            margin: 6px 0;
        }
        .submit-btn {
            background-color: #0f0;
            color: #000;
            font-weight: bold;
            padding: 12px;
            width: 100%;
            border: none;
            border-radius: 6px;
            margin-top: 20px;
            cursor: pointer;
            transition: background 0.3s;
        }
        .submit-btn:hover {
            background-color: #0f0;
        }
        .stats {
            margin-top: 30px;
            padding: 20px;
            background-color: #2a2a2a;
            border-radius: 10px;
            display: flex;
            justify-content: space-between;
        }
        .stats div {
            flex: 1;
            padding: 10px;
            text-align: center;
        }
        .stats div:not(:last-child) {
            border-right: 1px solid #333;
        }
        .limit-box {
            margin-top: 25px;
            padding: 15px;
            background-color: #1c1c1c;
            border-radius: 10px;
        }
        .limit-box h4 {
            margin-bottom: 10px;
            color: #0f0;
        }
        .limit-box p {
            margin: 4px 0;
        }
        @media screen and (max-width: 768px) {
            .sidebar {
                display: none;
            }
            body {
                padding: 10px;
                display: block;
            }
            .withdrawal-container {
                max-width: 100%;
                margin-left: 0;
                padding: 20px 15px;
            }
            .stats {
                flex-direction: column;
            }
            .stats div {
                border-right: none !important;
                border-bottom: 1px solid #333;
            }
            .stats div:last-child {
                border-bottom: none;
            }
            .mobile-nav-toggle {
                display: block;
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
        <a href="withdrawal.php" class="active">Withdraw</a>
        <a href="user_history.php">History</a>
        <a href="referrals.php">Referrals</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php">Logout</a>
    </div>
    <div class="sidebar">
        <h2>Pecunia</h2>
        <a href="dashboard.php" >Dashboard</a>
        <a >Tasks coming soon!!</a>
        <a href="deposit.php" >Deposit</a>
        <a href="withdrawal.php" class="active">Withdraw</a>
        <a href="user_history.php">History</a>
        <a href="referrals.php">Referrals</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php">Logout</a>
    </div>

    <div class="withdrawal-container">
        <h2>Withdraw Funds</h2>
        <p>Withdraw funds from your investment account</p>

        <label>Available Balance</label>
        <input type="text" readonly value="₦<?php echo number_format($balance); ?>">

        <form method="POST" action="request_withdrawal.php">
            <label>Enter Amount (₦)</label>
            <input type="number" name="amount" min="1000" required>

            <label>Bank Name</label>
            <select name="bank_name" required>
                <option value="">Select Bank</option>
                <option value="Access Bank">Access Bank</option>
                <option value="UBA">UBA</option>
                <option value="GTBank">GTBank</option>
                <option value="First Bank">First Bank</option>
                <option value="Kuda">Kuda</option>
                </select>

            <label>Account Number</label>
            <input type="text" name="account_number" pattern="\d{10}" required>

            <label>Account Name</label>
            <input type="text" name="account_name" required>

            <div class="summary-box">
                <p><strong>Withdrawal Amount:</strong> ₦0</p>
                <p><strong>Processing Fee:</strong> ₦100</p>
                <p><strong>You'll Receive:</strong> ₦0</p>
            </div>

            <button type="submit" class="submit-btn">Request Withdrawal</button>
        </form>

        <div class="stats">
            <div>
                <strong>Available</strong>
                <p>₦<?php echo number_format($balance); ?></p>
            </div>
            <div>
                <strong>Pending</strong>
                <p>₦<?php echo number_format($pending); ?></p>
            </div>
            <div>
                <strong>Total Withdrawn</strong>
                <p>₦<?php echo number_format($total_withdrawn); ?></p>
            </div>
        </div>

        <div class="limit-box">
            <h4>Withdrawal Limits</h4>
            <p><strong>Minimum:</strong> ₦1,000</p>
            <p><strong>Maximum (Daily):</strong> ₦500,000</p>
            <p><strong>Maximum (Monthly):</strong> ₦5,000,000</p>
        </div>
    </div>
    
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('mobile-sidebar');
            sidebar.classList.toggle('show');
        }
    </script>
</body>
</html>