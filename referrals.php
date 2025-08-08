<?php
session_start();

// In a production environment, you should use a configuration file for this.
// For this example, we'll include it directly.
try {
    $pdo = new PDO("mysql:host=localhost;dbname=pecunia;charset=utf8mb4", "root", "", [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Dummy auth check (use your own login logic)
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$userId = $_SESSION['user_id'];

// Fetch referral code
$stmt = $pdo->prepare("SELECT referral_code FROM users WHERE id = ?");
$stmt->execute([$userId]);
$referralCode = $stmt->fetchColumn();

// Generate referral link
$referralLink = "http://yourdomain.com/register.php?ref=$userId"; // Using userId for ref link is more direct.

// NOTE ON PERFORMANCE: The following recursive functions are simple for small datasets.
// For a production system with many users, this will be very slow. A single,
// optimized database query (e.g., using `WITH RECURSIVE`) or a flattened data structure
// would be far more efficient.

// Count referrals at each level
function countReferrals($pdo, $userId, $level = 1)
{
    if ($level === 1) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE referrer_id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
    
    // Recursive call for previous levels
    $previous = countReferrals($pdo, $userId, $level - 1);
    $current = [];

    // This loop performs a separate database query for each referral,
    // which is the main performance bottleneck.
    foreach ($previous as $refId) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE referrer_id = ?");
        $stmt->execute([$refId]);
        $current = array_merge($current, $stmt->fetchAll(PDO::FETCH_COLUMN));
    }
    return $current;
}

// Build referral tree
function buildReferralTree($pdo, $userId, $level = 1)
{
    $stmt = $pdo->prepare("SELECT id, username, email FROM users WHERE referrer_id = ?");
    $stmt->execute([$userId]);
    $refs = $stmt->fetchAll();

    $tree = [];
    foreach ($refs as $ref) {
        $entry = [
            'level' => $level,
            'user' => $ref,
            'children' => buildReferralTree($pdo, $ref['id'], $level + 1)
        ];
        $tree[] = $entry;
    }
    return $tree;
}

// Get totals
$level1 = countReferrals($pdo, $userId, 1);
$level2 = countReferrals($pdo, $userId, 2);
$level3 = countReferrals($pdo, $userId, 3);

// Build tree
$referralTree = buildReferralTree($pdo, $userId);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Your Referrals</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Use Tailwind CSS for a consistent, modern design -->
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap');
        body {
            font-family: 'Inter', sans-serif;
        }
        .container {
            max-width: 900px;
            margin: auto;
            padding: 20px;
        }
        .tree {
            list-style-type: none;
            padding-left: 20px;
        }
        .tree li {
            margin: 10px 0;
            color: #ccc;
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body class="bg-black text-gray-100 flex min-h-screen">

    <!-- Desktop Sidebar -->
    <div style="background-color: #1e1e1e;" class="sidebar hidden md:flex flex-col w-64 p-6 border-r border-gray-700">
        <h2 class="text-3xl font-extrabold text-green-400 mb-8">Pecunia</h2>
        <nav class="flex-1">
            <a href="dashboard.php" class="flex items-center p-3 rounded-lg text-gray-300 hover:bg-gray-700 hover:text-green-400 transition-colors duration-200">
                <i class="fas fa-tachometer-alt mr-3"></i>Dashboard
            </a>
            <a  class="flex items-center p-3 rounded-lg text-gray-300 hover:bg-gray-700 hover:text-green-400 transition-colors duration-200">
                <i class="fas fa-tasks mr-3"></i>Tasks coming soon!
            </a>
            <a href="deposit.php" class="flex items-center p-3 rounded-lg text-gray-300 hover:bg-gray-700 hover:text-green-400 transition-colors duration-200">
                <i class="fas fa-wallet mr-3"></i>Deposit
            </a>
            <a href="withdrawal.php" class="flex items-center p-3 rounded-lg text-gray-300 hover:bg-gray-700 hover:text-green-400 transition-colors duration-200">
                <i class="fas fa-hand-holding-usd mr-3"></i>Withdraw
            </a>
            <a href="user_history.php" class="flex items-center p-3 rounded-lg text-gray-300 hover:bg-gray-700 hover:text-green-400 transition-colors duration-200">
                <i class="fas fa-history mr-3"></i>History
            </a>
            <a href="referrals.php" class="flex items-center p-3 rounded-lg text-green-400 bg-gray-700 transition-colors duration-200">
                <i class="fas fa-users mr-3"></i>Referrals
            </a>
            <a href="profile.php" class="flex items-center p-3 rounded-lg text-gray-300 hover:bg-gray-700 hover:text-green-400 transition-colors duration-200">
                <i class="fas fa-user-circle mr-3"></i>Profile
            </a>
            <a href="logout.php" class="flex items-center p-3 rounded-lg text-gray-300 hover:bg-gray-700 hover:text-green-400 transition-colors duration-200 mt-auto">
                <i class="fas fa-sign-out-alt mr-3"></i>Logout
            </a>
        </nav>
    </div>

    <!-- Mobile Nav Toggle -->
    <div class="md:hidden p-4 fixed top-0 left-0 z-50">
        <button onclick="toggleSidebar()" class="text-green-400 focus:outline-none">
            <i class="fas fa-bars text-3xl"></i>
        </button>
    </div>

    <!-- Mobile Sidebar -->
    <div style="background-color: #1e1e1e;" id="mobile-sidebar" class="sidebar fixed top-0 left-0 w-64 p-6 z-40 transition-transform -translate-x-full md:hidden">
        <button onclick="toggleSidebar()" class="absolute top-4 right-4 text-gray-400 hover:text-white transition-colors duration-200">
            <i class="fas fa-times text-2xl"></i>
        </button>
        <h2 class="text-3xl font-extrabold text-green-400 mb-8">Pecunia</h2>
        <nav class="flex-1 flex flex-col">
            <a href="dashboard.php" class="flex items-center p-3 rounded-lg text-gray-300 hover:bg-gray-700 hover:text-green-400 transition-colors duration-200">
                <i class="fas fa-tachometer-alt mr-3"></i>Dashboard
            </a>
            <a href="tasks.php" class="flex items-center p-3 rounded-lg text-gray-300 hover:bg-gray-700 hover:text-green-400 transition-colors duration-200">
                <i class="fas fa-tasks mr-3"></i>Tasks
            </a>
            <a href="deposit.php" class="flex items-center p-3 rounded-lg text-gray-300 hover:bg-gray-700 hover:text-green-400 transition-colors duration-200">
                <i class="fas fa-wallet mr-3"></i>Deposit
            </a>
            <a href="withdrawal.php" class="flex items-center p-3 rounded-lg text-gray-300 hover:bg-gray-700 hover:text-green-400 transition-colors duration-200">
                <i class="fas fa-hand-holding-usd mr-3"></i>Withdraw
            </a>
            <a href="user_history.php" class="flex items-center p-3 rounded-lg text-gray-300 hover:bg-gray-700 hover:text-green-400 transition-colors duration-200">
                <i class="fas fa-history mr-3"></i>History
            </a>
            <a href="referrals.php" class="flex items-center p-3 rounded-lg text-green-400 bg-gray-700 transition-colors duration-200">
                <i class="fas fa-users mr-3"></i>Referrals
            </a>
            <a href="profile.php" class="flex items-center p-3 rounded-lg text-gray-300 hover:bg-gray-700 hover:text-green-400 transition-colors duration-200">
                <i class="fas fa-user-circle mr-3"></i>Profile
            </a>
            <a href="logout.php" class="flex items-center p-3 rounded-lg text-gray-300 hover:bg-gray-700 hover:text-green-400 transition-colors duration-200 mt-auto">
                <i class="fas fa-sign-out-alt mr-3"></i>Logout
            </a>
        </nav>
    </div>

    <div class="flex-1 md:ml-64 p-4">
        <div class="container">
            <h1 class="text-3xl font-bold text-green-400 mb-6">Referral Program</h1>

            <div style="background-color: #1e1e1e;" class=" p-6 rounded-lg shadow-xl mb-6">
                <h3 class="text-xl font-semibold mb-3">Your Referral Link:</h3>
                <div id="referralLink" class="bg-gray-700 p-4 rounded-lg text-gray-300 break-words flex items-center justify-between">
                    <span><?php echo htmlspecialchars($referralLink); ?></span>
                    <button onclick="copyToClipboard('<?php echo htmlspecialchars($referralLink); ?>')" class="ml-4 p-2 bg-green-600 rounded-lg text-white hover:bg-green-700 focus:outline-none">
                        <i class="fas fa-copy"></i>
                    </button>
                </div>
                <p id="copy-message" class="text-green-400 mt-2 hidden">Link copied!</p>
            </div>

            <div style="background-color: #1e1e1e;" class=" p-6 rounded-lg shadow-xl mb-6">
                <h3 class="text-xl font-semibold mb-3">Total Referrals</h3>
                <p class="text-lg mb-2"><span class="text-green-400 font-bold">Level 1:</span> <?php echo count($level1); ?></p>
                <p class="text-lg mb-2"><span class="text-green-400 font-bold">Level 2:</span> <?php echo count($level2); ?></p>
                <p class="text-lg"><span class="text-green-400 font-bold">Level 3:</span> <?php echo count($level3); ?></p>
            </div>

            <div style="background-color: #1e1e1e;" class=" p-6 rounded-lg shadow-xl">
                <h3 class="text-xl font-semibold mb-3">Referral Tree</h3>
                <?php
                function renderTree($tree)
                {
                    echo "<ul class='tree'>";
                    foreach ($tree as $node) {
                        echo "<li><span class='text-green-400 font-bold'>Level {$node['level']}</span>: "
                            . htmlspecialchars($node['user']['username']) . " ("
                            . htmlspecialchars($node['user']['email']) . ")</li>";
                        if (!empty($node['children'])) {
                            renderTree($node['children']);
                        }
                    }
                    echo "</ul>";
                }
                renderTree($referralTree);
                ?>
            </div>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('mobile-sidebar');
            sidebar.classList.toggle('-translate-x-full');
        }

        function copyToClipboard(text) {
            // Using a temporary textarea to copy text
            const tempInput = document.createElement('textarea');
            tempInput.value = text;
            document.body.appendChild(tempInput);
            tempInput.select();
            document.execCommand('copy');
            document.body.removeChild(tempInput);

            const message = document.getElementById('copy-message');
            message.classList.remove('hidden');
            setTimeout(() => {
                message.classList.add('hidden');
            }, 2000);
        }
    </script>
</body>
</html>
