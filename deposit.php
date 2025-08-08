<?php
session_start();

// === 1. User Auth Check ===
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];

// === 2. Connect to the correct database 'pecunia' ===
$conn = new mysqli("localhost", "root", "", "pecunia");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// === 3. Fetch user info ===
$sql = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// === 4. Calculate total deposits (optional) ===
$depositSql = "SELECT SUM(amount) as total FROM deposits WHERE user_id = ?";
$dStmt = $conn->prepare($depositSql);
$dStmt->bind_param("i", $user_id);
$dStmt->execute();
$dResult = $dStmt->get_result();
$depositData = $dResult->fetch_assoc();
$totalDeposits = $depositData["total"] ?? 0;
?>

<!DOCTYPE html>
<html>
<head>
    <title>Make Deposit</title>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://js.paystack.co/v1/inline.js"></script>
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', sans-serif;
            background-color: #0f0f0f;
            color: #fff;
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
        .sidebar a:hover, .sidebar a.active {
            background: #1e1e1e;
            color: #0f0;
        }
        /* Mobile-specific styles for the hamburger menu */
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
        .container {
            max-width: 1100px;
            margin: auto;
            padding: 30px 20px;
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-left: 240px; /* Adjust for desktop sidebar */
        }
        .box {
            background: #1a1a1a;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 0 10px rgba(0,255,0,0.2);
            flex: 1;
            min-width: 300px;
        }
        .box h3 {
            margin-top: 0;
            margin-bottom: 15px;
            color: #0f0;
        }
        .amount-input {
            width: 100%;
            padding: 12px;
            border-radius: 8px;
            border: 1px solid #444;
            background: #111;
            color: #fff;
            margin-bottom: 15px;
            font-size: 16px;
        }
        .quick-buttons button {
            background: #222;
            color: #fff;
            border: 1px solid #333;
            padding: 10px 20px;
            margin: 5px;
            border-radius: 6px;
            cursor: pointer;
            transition: 0.2s;
        }
        .quick-buttons button:hover {
            background: #0f0;
            color: #000;
        }
        .method {
            padding: 15px;
            margin-bottom: 10px;
            background: #121212;
            border-radius: 8px;
            border: 2px solid transparent;
            cursor: pointer;
        }
        .method.active {
            border-color: #0f0;
            background: #161616;
        }
        .method.active2 {
            border-color: #0f0;
            background: #161616;
        }
        .right-box {
            min-width: 240px;
            flex: none;
        }
        .summary-item {
            display: flex;
            justify-content: space-between;
            margin: 10px 0;
            font-size: 15px;
        }
        .summary-item span:last-child {
            font-weight: bold;
        }
        .btn-submit {
            background: #0f0;
            border: none;
            color: #000;
            padding: 12px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            margin-top: 20px;
            width: 100%;
            font-size: 16px;
        }
        /* Media query for mobile devices */
        @media screen and (max-width: 768px) {
            .sidebar {
                display: none; /* Hides the desktop sidebar */
            }
            body {
                display: block;
            }
            .container {
                padding: 20px 10px;
                margin-left: 0;
                flex-direction: column;
            }
            .box {
                min-width: unset; /* Allows boxes to take up the full width */
            }
            .mobile-nav-toggle {
                display: block; /* Shows the hamburger menu */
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
        <a href="deposit.php" class="active">Deposit</a>
        <a href="withdrawal.php">Withdraw</a>
        <a href="user_history.php">History</a>
        <a href="referrals.php">Referrals</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php">Logout</a>
    </div>
    <div class="sidebar">
        <h2>Pecunia</h2>
        <a href="dashboard.php">Dashboard</a>
        <a>Tasks coming soon!!</a>
        <a href="deposit.php" class="active">Deposit</a>
        <a href="withdrawal.php">Withdraw</a>
        <a href="user_history.php">History</a>
        <a href="referrals.php">Referrals</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php">Logout</a>
    </div>

    <div class="container">
        <div class="box" style="flex: 2;">
            <h2>Make Deposit</h2>
            <p style="color:#aaa;">Add funds to your investment account</p>

            <div style="margin-top: 30px;">
                <h3>Select Amount</h3>
                <input type="number" id="amount" class="amount-input" placeholder="Enter Amount (₦)" value="5000" min="1000">

                <div class="quick-buttons">
                    <?php foreach ([1000, 5000, 6000, 7000, 8000, 10000] as $amt): ?>
                        <button onclick="setAmount(<?= $amt ?>)">₦<?= number_format($amt) ?></button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div style="margin-top: 30px;">
                <h3>Available Payment Method</h3>
                <div class="method active" id="cardOption">
                    <strong>💳 Debit/Credit Card</strong><br><small>Fee: 2.5% | Instant</small>
                </div>
                <div class="method active2" id="bankOption">
                    <strong>🏦 Bank Transfer</strong><br><small>Fee: Free | 1 business days</small>
                </div>
            </div>

            <button class="btn-submit" onclick="payNow()">Deposit Now</button>
        </div>

        <div class="box right-box">
            <h3>Account Summary</h3>
            <div class="summary-item"><span>Current Balance</span><span>₦<?= number_format($user['balance'], 2) ?></span></div>
            <div class="summary-item"><span>Total Deposits</span><span>₦<?= number_format($totalDeposits ?? 0, 2) ?></span></div>
            <div class="summary-item"><span>Total Earnings</span><span style="color:#0f0;">₦<?= number_format($user['earnings'], 2) ?></span></div>

            <hr style="border: 1px solid #333; margin: 20px 0;">

            <h3>Deposit Limits</h3>
            <div class="summary-item"><span>Minimum</span><span>₦1,000</span></div>
            <div class="summary-item"><span>Max (Daily)</span><span>₦1,000,000</span></div>
            <div class="summary-item"><span>Max (Monthly)</span><span>₦10,000,000</span></div>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('mobile-sidebar');
            sidebar.classList.toggle('show');
        }

        function setAmount(val) {
            document.getElementById('amount').value = val;
        }

        function payNow() {
            let amount = document.getElementById('amount').value;
            if (amount < 1000) {
                alert("Minimum deposit is ₦1,000");
                return;
            }

            PaystackPop.setup({
                key: 'pk_live_def7dc8da6b023edb7c1c5de995247e9b75917eb', // Replace with your real key
                email: '<?= $user['email'] ?>',
                amount: amount * 100,
                currency: "NGN",
                metadata: {
                    custom_fields: [
                        {
                            display_name: "User ID",
                            variable_name: "user_id",
                            value: '<?= $user_id ?>'
                        }
                    ]
                },
                callback: function(response) {
                    window.location.href = "verify_payment.php?reference=" + response.reference + "&amount=" + amount;
                },
                onClose: function() {
                    alert('Payment window closed.');
                }
            }).openIframe();
        }

        document.getElementById('cardOption').addEventListener('click', () => {
            document.getElementById('cardOption').classList.add('active');
            document.getElementById('bankOption').classList.add('active');
        });

        document.getElementById('bankOption').addEventListener('click', () => {
            ;
        });
    </script>
</body>
</html>