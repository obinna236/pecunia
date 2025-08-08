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

$msg = "";
$referrer_id_from_session = $_SESSION['referrer_id'] ?? null;

// Handle post-registration message
if (isset($_SESSION['message'])) {
    $msg = $_SESSION['message'];
    unset($_SESSION['message']);
}

// Check if a referral link was used
if (isset($_GET['ref'])) {
    // Sanitize the input to prevent security issues.
    $ref_id = filter_var($_GET['ref'], FILTER_SANITIZE_NUMBER_INT);
    $_SESSION['referrer_id'] = $ref_id;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Basic input validation
    if (empty($_POST['username']) || empty($_POST['email']) || empty($_POST['password'])) {
        $_SESSION['message'] = "Please fill in all fields.";
        header("Location: register.php" . (isset($_SESSION['referrer_id']) ? "?ref=" . $_SESSION['referrer_id'] : ""));
        exit;
    }

    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // Check if email already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->rowCount() > 0) {
        $_SESSION['message'] = "Email already in use.";
        header("Location: register.php" . (isset($_SESSION['referrer_id']) ? "?ref=" . $_SESSION['referrer_id'] : ""));
        exit;
    }

    // Hash the password securely. This is a crucial step!
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $referrer_id = $_SESSION['referrer_id'] ?? null;

    // Use a transaction for the registration and referral bonus process.
    // This ensures that all database operations succeed or fail together.
    $pdo->beginTransaction();
    try {
        // Insert new user
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, referrer_id) VALUES (?, ?, ?, ?)");
        $stmt->execute([$username, $email, $hashed_password, $referrer_id]);
        $new_user_id = $pdo->lastInsertId();

        // Referral Logic (3-level bonuses)
        if ($referrer_id) {
            // Level 1: Direct referrer
            giveReferralBonus($pdo, $referrer_id, $new_user_id, 1, 500);

            // Level 2
            $stmt = $pdo->prepare("SELECT referrer_id FROM users WHERE id = ?");
            $stmt->execute([$referrer_id]);
            $level2_referrer_id = $stmt->fetchColumn();

            if ($level2_referrer_id) {
                giveReferralBonus($pdo, $level2_referrer_id, $new_user_id, 2, 300);

                // Level 3
                $stmt->execute([$level2_referrer_id]);
                $level3_referrer_id = $stmt->fetchColumn();

                if ($level3_referrer_id) {
                    giveReferralBonus($pdo, $level3_referrer_id, $new_user_id, 3, 200);
                }
            }
        }

        $pdo->commit();
        $_SESSION['message'] = "Registration successful! Please log in.";
        header("Location: login.php");
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        // Log the error for debugging, but show a generic message to the user.
        error_log("Registration error: " . $e->getMessage());
        $_SESSION['message'] = "An error occurred during registration. Please try again.";
        header("Location: register.php" . (isset($_SESSION['referrer_id']) ? "?ref=" . $_SESSION['referrer_id'] : ""));
        exit;
    }
}

// Referral bonus function
function giveReferralBonus($pdo, $userId, $fromUser, $level, $amount)
{
    // Add referral record
    $stmt = $pdo->prepare("INSERT INTO referral_earnings (user_id, from_user_id, level, amount) VALUES (?, ?, ?, ?)");
    $stmt->execute([$userId, $fromUser, $level, $amount]);

    // Update user’s referral_bonus balance
    $stmt = $pdo->prepare("UPDATE users SET referral_bonus = referral_bonus + ? WHERE id = ?");
    $stmt->execute([$amount, $userId]);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pecunia Registration</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap');
        body {
            font-family: 'Inter', sans-serif;
        }
    </style>
</head>

<body class="bg-gray-900 text-gray-100 flex items-center justify-center min-h-screen p-4">

    <!-- Main Container for the Registration Form -->
    <div class="w-full max-w-md bg-gray-800 rounded-2xl shadow-2xl p-8 space-y-6">

        <!-- Site Name/Logo -->
        <div class="text-center">
            <h1 class="text-5xl font-extrabold text-green-400 tracking-wider">Pecunia</h1>
            <p class="mt-4 text-gray-400 text-lg">Create a new account</p>
        </div>

        <!-- Registration Form -->
        <form id="registerForm" class="space-y-6" method="POST">
            <!-- Username Input -->
            <div>
                <label for="username" class="block text-sm font-medium text-gray-300 mb-2">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    required
                    autocomplete="username"
                    class="w-full px-4 py-3 rounded-lg bg-gray-700 border border-gray-600 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition duration-300"
                    placeholder="john_doe">
            </div>

            <!-- Email Input -->
            <div>
                <label for="email" class="block text-sm font-medium text-gray-300 mb-2">Email address</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    required
                    autocomplete="email"
                    class="w-full px-4 py-3 rounded-lg bg-gray-700 border border-gray-600 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition duration-300"
                    placeholder="you@example.com">
            </div>

            <!-- Password Input -->
            <div>
                <label for="password" class="block text-sm font-medium text-gray-300 mb-2">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                    autocomplete="new-password"
                    class="w-full px-4 py-3 rounded-lg bg-gray-700 border border-gray-600 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition duration-300"
                    placeholder="••••••••">
            </div>

            <!-- Submit Button -->
            <button
                type="submit"
                class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-3 px-4 rounded-lg transition duration-300 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 focus:ring-offset-gray-800 shadow-md hover:shadow-lg">
                Register
            </button>
        </form>
        <!-- Login Link -->
        <p class="mt-4 text-center text-sm text-gray-400">
            Already have an account? or registered ?
            <a href="login.php" class="font-medium text-green-500 hover:text-green-400 transition-colors duration-300">Log in</a>
        </p>

        <!-- Message Box -->
        <div id="messageBox" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900 bg-opacity-75">
            <div class="bg-gray-700 rounded-lg shadow-xl p-6 max-w-sm w-full space-y-4">
                <h3 id="messageTitle" class="text-lg font-bold text-gray-100"></h3>
                <p id="messageText" class="text-gray-300"></p>
                <button onclick="hideMessage()" class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-2 rounded-lg">
                    OK
                </button>
            </div>
        </div>
    </div>
    <script>
        const messageBox = document.getElementById('messageBox');
        const messageTitle = document.getElementById('messageTitle');
        const messageText = document.getElementById('messageText');

        function showMessage(title, text) {
            messageTitle.innerText = title;
            messageText.innerText = text;
            messageBox.classList.remove('hidden');
        }

        function hideMessage() {
            messageBox.classList.add('hidden');
        }

        // Display a message if one exists from the session
        const phpMessage = "<?php echo addslashes($msg); ?>";
        if (phpMessage) {
            // A simple way to determine success or error.
            // You might want a more robust way to handle this in production.
            const title = phpMessage.includes("successful") ? "Success!" : "Error";
            showMessage(title, phpMessage);
        }
    </script>
</body>
</html>
