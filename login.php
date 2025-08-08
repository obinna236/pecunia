<?php
include 'db.php';
session_start();

$msg = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email    = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        header('Location: dashboard.php');
        exit;
    } else {
        $msg = "Incorrect email or password.";
    }
}
?>


</html>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pecunia Login</title>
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
            <h1 class="text-5xl font-extrabold text-green-400 tracking-wider">Pecunia</h1>
            <p class="mt-4 text-gray-400 text-lg">Log in to your account</p>
        </div>

        <!-- Login Form -->
        <?php if (!empty($msg)) echo "<p>$msg</p>"; ?>

        <form id="loginForm" class="space-y-6" method="post">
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

            <!-- Submit Button -->
            <button
                type="submit"
                class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-3 px-4 rounded-lg transition duration-300 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 focus:ring-offset-gray-800 shadow-md hover:shadow-lg">
                Log In
            </button>
        </form>
        <p class="mt-4 text-center text-sm text-gray-400">
            Dont have an account?
            <a href="register.php" class="font-medium text-green-500 hover:text-green-400 transition-colors duration-300">Sign Up</a>
        </p>


        <!-- Message Box (replaces alert() for a better user experience) -->
        <div id="messageBox" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="bg-gray-700 rounded-lg shadow-xl p-6 max-w-sm w-full space-y-4">
                <h3 id="messageTitle" class="text-lg font-bold text-gray-100"></h3>
                <p id="messageText" class="text-gray-300"></p>
                <button onclick="hideMessage()" class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-2 rounded-lg">
                    OK
                </button>
            </div>
        </div>

    </div>