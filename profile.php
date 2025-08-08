<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    die("Please log in to view this page.");
}

$userId = $_SESSION['user_id'];

// Handle form submission
$success = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $notify_email = isset($_POST['notify_email']) ? 1 : 0;
        $notify_sms = isset($_POST['notify_sms']) ? 1 : 0;

        $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, phone = ?, notify_email = ?, notify_sms = ? WHERE id = ?");
        if ($stmt->execute([$username, $email, $phone, $notify_email, $notify_sms, $userId])) {
            $success = "Profile updated successfully!";
        } else {
            $error = "Failed to update profile.";
        }
    }

    if (isset($_POST['change_password'])) {
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];

        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $stored = $stmt->fetchColumn();

        if (!password_verify($current, $stored)) {
            $error = "Current password is incorrect.";
        } elseif ($new !== $confirm) {
            $error = "New passwords do not match.";
        } else {
            $newHash = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            if ($stmt->execute([$newHash, $userId])) {
                $success = "Password changed successfully.";
            } else {
                $error = "Password update failed.";
            }
        }
    }
}

// Fetch user info
$stmt = $pdo->prepare("SELECT username, email, phone, notify_email, notify_sms FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Your Profile</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body {
            background-color: #121212;
            color: #e0e0e0;
            font-family: 'Segoe UI', sans-serif;
            margin: 0;
            padding: 20px;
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
        .container {
            max-width: 700px;
            margin: auto;
            margin-left: 240px; /* Adjust for desktop sidebar */
            width: 100%;
        }
        h2 {
            border-bottom: 2px solid #00ffcc;
            padding-bottom: 10px;
        }
        .card {
            background-color: #1e1e1e;
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
        }
        input,
        select {
            width: 100%;
            padding: 10px;
            background: #2a2a2a;
            color: #fff;
            border: 1px solid #444;
            border-radius: 4px;
            margin-top: 10px;
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-top: 10px;
        }
        .btn {
            background: #00ffcc;
            border: none;
            color: #000;
            font-weight: bold;
            padding: 10px 20px;
            cursor: pointer;
            border-radius: 4px;
        }
        .msg {
            margin-top: 15px;
            padding: 10px;
            border-radius: 5px;
        }
        .success {
            background-color: #154c29;
            color: #4ee879;
        }
        .error {
            background-color: #531c1c;
            color: #ff7272;
        }
        
        /* Responsive styles for mobile */
        @media (max-width: 768px) {
            .sidebar {
                display: none;
            }
            body {
                padding: 10px;
                display: block;
            }
            .container {
                margin: 0;
                max-width: 100%;
                padding: 10px;
            }
            .mobile-nav-toggle {
                display: block;
            }
            .card {
                padding: 15px;
            }
            input,
            select {
                margin-bottom: 15px;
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
        <a href="user_history.php">History</a>
        <a href="referrals.php">Referrals</a>
        <a href="profile.php" class="active">Profile</a>
        <a href="logout.php">Logout</a>
    </div>
    <div class="sidebar">
        <h2>Pecunia</h2>
        <a href="dashboard.php">Dashboard</a>
        <a>Tasks coming soon!!</a>
        <a href="deposit.php">Deposit</a>
        <a href="withdrawal.php">Withdraw</a>
        <a href="user_history.php">History</a>
        <a href="referrals.php">Referrals</a>
        <a href="profile.php" class="active">Profile</a>
        <a href="logout.php">Logout</a>
    </div>

    <div class="container">
        <h2>User Profile</h2>

        <?php if ($success): ?><div class="msg success"><?php echo $success; ?></div><?php endif; ?>
        <?php if ($error): ?><div class="msg error"><?php echo $error; ?></div><?php endif; ?>

        <div class="card">
            <form method="post">
                <h3>Update Profile</h3>
                <label>Username</label>
                <input type="text" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>

                <label>Email</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>

                <label>Phone</label>
                <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>">

                <label><input type="checkbox" name="notify_email" <?php echo $user['notify_email'] ? 'checked' : ''; ?>> Receive Email Notifications</label>
                <label><input type="checkbox" name="notify_sms" <?php echo $user['notify_sms'] ? 'checked' : ''; ?>> Receive SMS Notifications</label>

                <button type="submit" name="update_profile" class="btn">Save Changes</button>
            </form>
        </div>

        <div class="card">
            <form method="post">
                <h3>Change Password</h3>
                <label>Current Password</label>
                <input type="password" name="current_password" required>

                <label>New Password</label>
                <input type="password" name="new_password" required>

                <label>Confirm New Password</label>
                <input type="password" name="confirm_password" required>

                <button type="submit" name="change_password" class="btn">Change Password</button>
            </form>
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