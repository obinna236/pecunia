<?php
// index.php - The main landing page for the website

// Start the session to check for a logged-in user
session_start();

// Check if a user is logged in
$is_logged_in = isset($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pecunia - Perform Tasks, Earn Cash</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <!-- Google Font - Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #0e0e0e;
            color: #fff;
        }
        .highlight {
            color: #0f0;
        }
        .bg-card {
            background-color: #1e1e1e;
        }
        .text-neon-green {
            color: #0f0;
        }
        .border-neon-green {
            border-color: #0f0;
        }
        .bg-neon-green {
            background-color: #0f0;
        }
        .btn-primary {
            @apply bg-neon-green text-gray-900 font-bold py-3 px-6 rounded-lg transition duration-300 transform hover:scale-105;
        }
        .btn-secondary {
            @apply border-2 border-neon-green text-neon-green font-bold py-3 px-6 rounded-lg transition duration-300 transform hover:bg-neon-green hover:text-gray-900;
        }
        .card {
            @apply bg-card p-6 rounded-xl shadow-md transition-transform duration-300 hover:scale-105;
        }
        .icon-box {
            @apply w-16 h-16 flex items-center justify-center bg-neon-green text-gray-900 rounded-full mb-4;
        }
    </style>
</head>
<body class="antialiased">

    <!-- Header & Navigation -->
    <header class="bg-card text-white py-4 px-6 md:px-12 flex justify-between items-center fixed w-full top-0 z-50 shadow-lg">
        <a href="index.php" class="text-2xl font-extrabold text-neon-green tracking-tight">Pecunia</a>
        
        <!-- Desktop Navigation -->
        <nav class="hidden md:flex items-center space-x-6">
            <a href="#how-it-works" class="text-white hover:text-neon-green transition duration-200">How It Works</a>
            <a href="#features" class="text-white hover:text-neon-green transition duration-200">Features</a>
            <a href="#testimonials" class="text-white hover:text-neon-green transition duration-200">Testimonials</a>
            <?php if ($is_logged_in): ?>
                <a href="dashboard.php" class="btn-primary">Dashboard</a>
            <?php else: ?>
                <a href="login.php" class="text-white hover:text-neon-green transition duration-200">Log In</a>
                <a href="register.php" class="btn-primary">Sign Up</a>
            <?php endif; ?>
        </nav>
        
        <!-- Mobile Navigation Toggle -->
        <button id="menu-toggle" class="md:hidden text-white focus:outline-none">
            <i class="fas fa-bars text-2xl"></i>
        </button>
    </header>
    
    <!-- Mobile Menu (Hidden by default) -->
    <div id="mobile-menu" class="fixed top-0 left-0 w-full h-full bg-card transform -translate-x-full transition-transform duration-300 md:hidden z-40 p-8 pt-20 flex flex-col items-center space-y-6">
        <button id="close-menu" class="absolute top-4 right-4 text-white text-3xl focus:outline-none">
            <i class="fas fa-times"></i>
        </button>
        <a href="#how-it-works" class="text-white text-xl hover:text-neon-green transition duration-200">How It Works</a>
        <a href="#features" class="text-white text-xl hover:text-neon-green transition duration-200">Features</a>
        <a href="#testimonials" class="text-white text-xl hover:text-neon-green transition duration-200">Testimonials</a>
        <?php if ($is_logged_in): ?>
            <a href="dashboard.php" class="btn-primary w-full text-center">Dashboard</a>
        <?php else: ?>
            <a href="login.php" class="btn-secondary w-full text-center">Log In</a>
            <a href="register.php" class="btn-primary w-full text-center">Sign Up</a>
        <?php endif; ?>
    </div>

    <main class="pt-20">
        <!-- Hero Section -->
        <section id="hero" class="py-20 md:py-32 text-center bg-gray-900 border-b border-gray-800">
            <div class="container mx-auto px-4">
                <h1 class="text-4xl md:text-6xl font-extrabold leading-tight mb-4">
                    Perform <span class="highlight">Tasks</span>.
                    <br class="hidden md:block">
                    Earn <span class="highlight">Cash</span>.
                </h1>
                <p class="text-lg md:text-xl text-gray-400 mb-8 max-w-2xl mx-auto">
                    Pecunia is your platform to earn real money by completing simple tasks online.
                    Get paid for every action you take.
                </p>
                <div class="flex flex-col sm:flex-row justify-center space-y-4 sm:space-y-0 sm:space-x-4">
                    <?php if ($is_logged_in): ?>
                        <a href="dashboard.php" class="btn-primary">Go to Dashboard</a>
                    <?php else: ?>
                        <a href="register.php" class="btn-primary">Start Earning Now</a>
                        <a href="login.php" class="btn-secondary">Log In</a>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- How It Works Section -->
        <section id="how-it-works" class="py-20 md:py-24 bg-card">
            <div class="container mx-auto px-4">
                <h2 class="text-3xl md:text-4xl font-bold text-center mb-12">How It Works</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-8 text-center">
                    <div class="card">
                        <div class="icon-box mx-auto">
                            <i class="fas fa-tasks text-3xl"></i>
                        </div>
                        <h3 class="text-xl font-semibold mb-2">1. Find a Task</h3>
                        <p class="text-gray-400">Browse a variety of tasks from our dashboard. There's something for everyone.</p>
                    </div>
                    <div class="card">
                        <div class="icon-box mx-auto">
                            <i class="fas fa-money-bill-wave text-3xl"></i>
                        </div>
                        <h3 class="text-xl font-semibold mb-2">2. Complete the Task</h3>
                        <p class="text-gray-400">Follow the instructions to complete the task and submit your proof of work.</p>
                    </div>
                    <div class="card">
                        <div class="icon-box mx-auto">
                            <i class="fas fa-wallet text-3xl"></i>
                        </div>
                        <h3 class="text-xl font-semibold mb-2">3. Get Paid</h3>
                        <p class="text-gray-400">Once your submission is verified, the cash reward is instantly added to your balance.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Features Section -->
        <section id="features" class="py-20 md:py-24 border-b border-gray-800">
            <div class="container mx-auto px-4">
                <h2 class="text-3xl md:text-4xl font-bold text-center mb-12">Why Choose Pecunia?</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                    <div class="card">
                        <i class="fas fa-hand-holding-usd text-neon-green text-4xl mb-4"></i>
                        <h3 class="text-xl font-semibold mb-2">High-Paying Tasks</h3>
                        <p class="text-gray-400">Our tasks offer competitive rewards, ensuring your time is well spent.</p>
                    </div>
                    <div class="card">
                        <i class="fas fa-tachometer-alt text-neon-green text-4xl mb-4"></i>
                        <h3 class="text-xl font-semibold mb-2">Instant Payouts</h3>
                        <p class="text-gray-400">No waiting. Your earnings are credited to your balance as soon as tasks are verified.</p>
                    </div>
                    <div class="card">
                        <i class="fas fa-shield-alt text-neon-green text-4xl mb-4"></i>
                        <h3 class="text-xl font-semibold mb-2">Secure & Transparent</h3>
                        <p class="text-gray-400">We prioritize your security and provide a transparent earning process.</p>
                    </div>
                    <div class="card">
                        <i class="fas fa-mobile-alt text-neon-green text-4xl mb-4"></i>
                        <h3 class="text-xl font-semibold mb-2">Mobile-Friendly</h3>
                        <p class="text-gray-400">Access and complete tasks on the go, from any device, anywhere.</p>
                    </div>
                    <div class="card">
                        <i class="fas fa-users text-neon-green text-4xl mb-4"></i>
                        <h3 class="text-xl font-semibold mb-2">Dedicated Support</h3>
                        <p class="text-gray-400">Our support team is always ready to help you with any questions.</p>
                    </div>
                    <div class="card">
                        <i class="fas fa-chart-line text-neon-green text-4xl mb-4"></i>
                        <h3 class="text-xl font-semibold mb-2">Performance Tracking</h3>
                        <p class="text-gray-400">Monitor your earnings and track your progress with our detailed dashboard.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Testimonials Section -->
        <section id="testimonials" class="py-20 md:py-24 bg-card">
            <div class="container mx-auto px-4">
                <h2 class="text-3xl md:text-4xl font-bold text-center mb-12">What Our Users Say</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 max-w-4xl mx-auto">
                    <div class="p-6 rounded-xl border-2 border-gray-800">
                        <p class="text-gray-300 italic mb-4">
                            "Pecunia has been a game-changer for me. The tasks are easy, and the payments are super fast. I'm able to earn a decent side income without any hassle."
                        </p>
                        <div class="text-sm font-bold text-neon-green">- Jane Doe</div>
                    </div>
                    <div class="p-6 rounded-xl border-2 border-gray-800">
                        <p class="text-gray-300 italic mb-4">
                            "I was skeptical at first, but Pecunia delivered. The tasks are exactly as described, and I received my withdrawal without any issues. Highly recommended!"
                        </p>
                        <div class="text-sm font-bold text-neon-green">- John Smith</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Call to Action Section -->
        <section class="py-20 md:py-24 text-center">
            <div class="container mx-auto px-4">
                <h2 class="text-3xl md:text-4xl font-bold mb-4">Ready to Start Earning?</h2>
                <p class="text-lg md:text-xl text-gray-400 mb-8 max-w-2xl mx-auto">
                    Join thousands of satisfied users who are earning cash for their time and effort.
                </p>
                <?php if ($is_logged_in): ?>
                    <a href="dashboard.php" class="btn-primary">Head to Your Dashboard</a>
                <?php else: ?>
                    <a href="register.php" class="btn-primary">Sign Up for Free</a>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="bg-card text-gray-400 py-8">
        <div class="container mx-auto px-4 flex flex-col md:flex-row justify-between items-center text-center md:text-left">
            <p>&copy; 2023 Pecunia. All rights reserved.</p>
            <div class="flex space-x-6 mt-4 md:mt-0">
                <a href="#" class="hover:text-neon-green transition duration-200"><i class="fab fa-twitter"></i></a>
                <a href="#" class="hover:text-neon-green transition duration-200"><i class="fab fa-facebook-f"></i></a>
                <a href="#" class="hover:text-neon-green transition duration-200"><i class="fab fa-instagram"></i></a>
                <a href="#" class="hover:text-neon-green transition duration-200"><i class="fab fa-linkedin-in"></i></a>
            </div>
        </div>
    </footer>

    <!-- JavaScript for Mobile Menu Toggle -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const menuToggle = document.getElementById('menu-toggle');
            const mobileMenu = document.getElementById('mobile-menu');
            const closeMenu = document.getElementById('close-menu');

            menuToggle.addEventListener('click', () => {
                mobileMenu.classList.remove('-translate-x-full');
            });

            closeMenu.addEventListener('click', () => {
                mobileMenu.classList.add('-translate-x-full');
            });

            // Close mobile menu when a link is clicked
            mobileMenu.querySelectorAll('a').forEach(link => {
                link.addEventListener('click', () => {
                    mobileMenu.classList.add('-translate-x-full');
                });
            });
        });
    </script>

</body>
</html>
