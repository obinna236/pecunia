<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

require_once 'db.php';

$user_id = $_SESSION['user_id'];

// Fetch user data
$stmt = $pdo->prepare("SELECT username, balance, earnings FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Dummy chart data
$balance_data = [1000, 1500, 2000, 1800, 2200, $user['balance']];

// History: Earnings
$earningsStmt = $pdo->prepare("SELECT amount, created_at FROM earnings_history WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$earningsStmt->execute([$user_id]);
$earnings = $earningsStmt->fetchAll();

// Deposit History
$depositStmt = $pdo->prepare("SELECT amount, created_at FROM transactions WHERE user_id = ? AND type = 'deposit' ORDER BY created_at DESC LIMIT 5");
$depositStmt->execute([$user_id]);
$deposits = $depositStmt->fetchAll();

// Withdrawals
$withdrawStmt = $pdo->prepare("SELECT amount, created_at FROM transactions WHERE user_id = ? AND type = 'withdrawal' ORDER BY created_at DESC LIMIT 5");
$withdrawStmt->execute([$user_id]);
$withdrawals = $withdrawStmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Pecunia Dashboard</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/chart.js" />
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
      flex-direction: column;
    }

    /* Desktop Sidebar */
    .sidebar {
      width: 200px;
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
    }

    .sidebar a:hover, .sidebar a.active {
      background: var(--card-color);
      color: var(--highlight-color);
    }

    .main {
      flex-grow: 1;
      padding: 20px;
      margin-left: 240px; /* Space for the sidebar */
      transition: margin-left 0.3s ease-in-out;
    }

    .top-cards {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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
        font-size: 1rem;
        margin-bottom: 0.5rem;
    }

    .card p {
        font-size: 1.5rem;
        font-weight: bold;
        margin-top: 0;
    }

    .chart-container {
      background: var(--card-color);
      padding: 20px;
      border-radius: 12px;
      box-shadow: 0 0 8px rgba(15, 255, 0, 0.1);
      margin-bottom: 30px;
    }

    .history-section {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 20px;
    }

    .history-box {
      background: var(--card-color);
      padding: 15px;
      border-radius: 12px;
      box-shadow: 0 0 6px rgba(15, 255, 0, 0.1);
    }

    .history-box h4 {
      color: var(--highlight-color);
      margin-bottom: 10px;
      font-size: 1.1rem;
    }

    .history-box ul {
      list-style: none;
      padding: 0;
      margin: 0;
    }

    .history-box li {
      margin-bottom: 8px;
      font-size: 14px;
      border-bottom: 1px solid #333;
      padding-bottom: 5px;
    }
    
    .history-box li:last-child {
        border-bottom: none;
    }

    /* Mobile Nav */
    .mobile-nav {
      display: none; /* Hidden by default */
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


    /* --- Responsive Media Queries --- */

    @media (max-width: 768px) {
      .sidebar {
        transform: translateX(-100%);
      }

      .main {
        margin-left: 0;
        padding: 15px;
      }
      
      .history-section {
        grid-template-columns: 1fr; /* Stack history boxes on small screens */
      }
      
      .top-cards {
        grid-template-columns: repeat(2, 1fr); /* Two cards per row on smaller screens */
      }
    }

    @media (max-width: 576px) {
        .top-cards {
            grid-template-columns: 1fr; /* Stack cards on very small screens */
        }
        
        .main {
            padding-bottom: 80px; /* Space for the mobile nav */
        }
        
        .mobile-nav {
            display: flex;
        }
    }
  </style>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>

  <div class="sidebar">
    <h2>Pecunia</h2>
    <a href="dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a>
    <a ><i class="fas fa-tasks"></i> Tasks coming soon!!</a>
    <a href="deposit.php"><i class="fas fa-money-bill-wave"></i> Deposit</a>
    <a href="withdrawal.php"><i class="fas fa-hand-holding-usd"></i> Withdraw</a>
    <a href="user_history.php"><i class="fas fa-history"></i> History</a>
    <a href="referrals.php"><i class="fas fa-share-alt"></i> Referrals</a>
    <a href="profile.php"><i class="fas fa-user-circle"></i> Profile</a>
    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </div>

  <div class="main">
    <h1>Welcome, <?= htmlspecialchars($user['username']) ?></h1>

    <div class="top-cards">
      <div class="card">
        <h3>Balance</h3>
        <p>₦<?= number_format($user['balance'], 2) ?></p>
      </div>
      <div class="card">
        <h3>Earnings</h3>
        <p>₦<?= number_format($user['earnings'], 2) ?></p>
      </div>
      <div class="card">
        <h3>Deposit</h3>
        <p>₦<?= number_format(array_sum(array_column($deposits, 'amount')), 2) ?></p>
      </div>
      <div class="card">
        <h3>Tasks</h3>
        <p>0</p>
      </div>
    </div>

    <div class="chart-container">
      <canvas id="balanceChart"></canvas>
    </div>

    <div class="history-section">
      <div class="history-box">
        <h4>Earnings History</h4>
        <ul>
          <?php foreach ($earnings as $e): ?>
            <li>₦<?= number_format($e['amount'], 2) ?> - <?= $e['created_at'] ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <div class="history-box">
        <h4>Deposit History</h4>
        <ul>
          <?php foreach ($deposits as $d): ?>
            <li>₦<?= number_format($d['amount'], 2) ?> - <?= $d['created_at'] ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <div class="history-box">
        <h4>Withdrawal History</h4>
        <ul>
          <?php foreach ($withdrawals as $w): ?>
            <li>₦<?= number_format($w['amount'], 2) ?> - <?= $w['created_at'] ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
  </div>
  
  <div class="mobile-nav">
    <a href="dashboard.php" class="active"><i class="fas fa-home"></i><span>Home</span></a>
    <a href="deposit.php"><i class="fas fa-money-bill-wave"></i><span>Deposit</span></a>
    <a href="withdrawal.php"><i class="fas fa-hand-holding-usd"></i><span>Withdraw</span></a>
    <a href="referrals.php"><i class="fas fa-share-alt"></i><span>Referrals</span></a>
    <a href="profile.php"><i class="fas fa-user-circle"></i><span>Profile</span></a>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script>
    const ctx = document.getElementById('balanceChart').getContext('2d');
    const balanceChart = new Chart(ctx, {
      type: 'line',
      data: {
        labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Today'],
        datasets: [{
          label: 'Balance Progression',
          data: <?= json_encode($balance_data) ?>,
          borderColor: '#0f0',
          backgroundColor: 'rgba(0, 255, 0, 0.1)',
          tension: 0.3
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { labels: { color: '#fff' } }
        },
        scales: {
          x: { ticks: { color: '#fff' }, grid: { color: '#333' } },
          y: { ticks: { color: '#fff' }, grid: { color: '#333' } }
        }
      }
    });
  </script>
</body>
</html>