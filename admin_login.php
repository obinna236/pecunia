<?php
// Start a session to store user data.
session_start();

// --- START: Merged db.php and config.php content ---
// In a real application, you would include these from separate files.
// Database connection details
$host = 'localhost';
$db = 'pecunia';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    // Stop the script if the database connection fails.
    die("Connection failed: " . $e->getMessage());
}

// Admin credentials - Use a strong, hashed password in production!
define('ADMIN_USER', 'admin333@gmail.com');
define('ADMIN_PASS', 'password123');

// --- END: Merged db.php and config.php content ---

// Check if the login form has been submitted.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if the submitted username and password match the defined admin credentials.
    // This is a simple authentication method for demonstration.
    if (isset($_POST['username']) && isset($_POST['password'])) {
        if ($_POST['username'] === ADMIN_USER && $_POST['password'] === ADMIN_PASS) {
            // Set a session variable to confirm the user is a logged-in admin.
            $_SESSION['is_admin'] = true;

            // Redirect the admin to the main admin panel page.
            header('Location: admin_dashboard.php');
            exit();
        } else {
            $login_error = "Invalid username or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pecunia Admin Login</title>
    <!-- Use Tailwind CSS for rapid, responsive styling -->
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Use a clean, modern font */
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap');

        body {
            font-family: 'Inter', sans-serif;
        }
    </style>
</head>
<body class="bg-gray-900 text-gray-100 flex items-center justify-center min-h-screen p-4">

    <!-- Main Container for the Login Form -->
    <div class="w-full max-w-md bg-gray-800 rounded-2xl shadow-2xl p-8 space-y-6">

        <!-- Site Name/Logo -->
        <div class="text-center">
            <h1 class="text-5xl font-extrabold text-green-400 tracking-wider">Pecunia Admin</h1>
            <p class="mt-4 text-gray-400 text-lg">Log in to your admin account</p>
        </div>

        <!-- Login Form -->
        <form id="loginForm" class="space-y-6" method="post">
            <div>
                <label for="username" class="block text-sm font-medium text-gray-300 mb-2">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    required
                    autocomplete="username"
                    class="w-full px-4 py-3 rounded-lg bg-gray-700 border border-gray-600 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition duration-300"
                    placeholder="admin@example.com">
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-gray-300 mb-2">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    class="w-full px-4 py-3 rounded-lg bg-gray-700 border border-gray-600 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition duration-300"
                    placeholder="••••••••">
            </div>
            
            <!-- Display login error message if it exists -->
            <?php if (isset($login_error)): ?>
                <p class="text-center text-red-400 text-sm mt-4"><?= htmlspecialchars($login_error) ?></p>
            <?php endif; ?>

            <!-- Submit Button -->
            <button
                type="submit"
                class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-3 px-4 rounded-lg transition duration-300 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 focus:ring-offset-gray-800 shadow-md hover:shadow-lg">
                Log In
            </button>
        </form>

    </div>
</body>
</html>
