<?php
require_once 'config.php';
require_once 'includes/auth.php';

$db = Database::getInstance();

// Get statistics for landing page
$totalDoctors = $db->fetchOne("SELECT COUNT(*) as count FROM doctors WHERE is_active = 1")['count'];
$totalDepartments = $db->fetchOne("SELECT COUNT(*) as count FROM departments")['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HealthDesk - Hospital Management System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <div class="container header-content">
            <a href="index.php" class="logo">HealthDesk</a>
            <nav>
                <ul class="nav-menu">
                    <li><a href="index.php">Home</a></li>
                    <?php if (isLoggedIn()): ?>
                        <?php if (isUser()): ?>
                            <li><a href="user/dashboard.php" class="btn btn-primary">Dashboard</a></li>
                        <?php elseif (isAdmin()): ?>
                            <li><a href="admin/dashboard.php" class="btn btn-primary">Admin Dashboard</a></li>
                        <?php endif; ?>
                        <li><a href="logout.php">Logout</a></li>
                    <?php else: ?>
                        <li><a href="login.php">Login</a></li>
                        <li><a href="register.php">Register</a></li>
                    <?php endif; ?>
                    <li class="theme-toggle">
                        <label class="switch">
                            <input type="checkbox" id="darkModeToggle">
                            <span class="slider round"></span>
                        </label>
                        <span class="theme-label">🌙</span>
                    </li>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        <section class="hero">
            <div class="container">
                <h1>Welcome to HealthDesk</h1>
                <p>Your trusted healthcare management system for seamless patient care and hospital administration</p>
                <div class="d-flex gap-2" style="justify-content: center; margin-top: 2rem;">
                    <?php if (!isLoggedIn()): ?>
                        <a href="register.php" class="btn btn-primary">Get Started</a>
                        <a href="login.php" class="btn btn-outline">Login</a>
                    <?php else: ?>
                        <?php if (isUser()): ?>
                            <a href="user/dashboard.php" class="btn btn-primary">Go to Dashboard</a>
                        <?php else: ?>
                            <a href="admin/dashboard.php" class="btn btn-primary">Admin Dashboard</a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="container mt-4">
            <h2 class="text-center mb-4">Why Choose HealthDesk?</h2>
            <div class="d-flex gap-2" style="flex-wrap: wrap;">
                <div class="card" style="flex: 1; min-width: 250px; text-align: center;">
                    <div style="font-size: 3rem; margin-bottom: 1rem;">👨‍⚕️</div>
                    <h3>Expert Doctors</h3>
                    <p style="color: var(--text-gray);">Access to <?php echo $totalDoctors; ?>+ qualified specialists across various departments</p>
                </div>
                <div class="card" style="flex: 1; min-width: 250px; text-align: center;">
                    <div style="font-size: 3rem; margin-bottom: 1rem;">📅</div>
                    <h3>Easy Booking</h3>
                    <p style="color: var(--text-gray);">Book appointments online with real-time availability and token management</p>
                </div>
                <div class="card" style="flex: 1; min-width: 250px; text-align: center;">
                    <div style="font-size: 3rem; margin-bottom: 1rem;">💊</div>
                    <h3>Digital Prescriptions</h3>
                    <p style="color: var(--text-gray);">Access your prescriptions and medical history anytime, anywhere</p>
                </div>
                <div class="card" style="flex: 1; min-width: 250px; text-align: center;">
                    <div style="font-size: 3rem; margin-bottom: 1rem;">💳</div>
                    <h3>Secure Payments</h3>
                    <p style="color: var(--text-gray);">Track and pay your bills online with transparent pricing</p>
                </div>
            </div>
        </section>

        <section class="container mt-4 mb-4">
            <div class="card" style="background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%); color: white;">
                <div class="d-flex" style="align-items: center; gap: 2rem; flex-wrap: wrap;">
                    <div style="flex: 1; min-width: 300px;">
                        <h2 style="margin-bottom: 1rem;">For Patients</h2>
                        <ul style="list-style: none; line-height: 2;">
                            <li>✓ Register and manage your profile</li>
                            <li>✓ Book appointments with your preferred doctors</li>
                            <li>✓ View your medical history and prescriptions</li>
                            <li>✓ Track and pay bills online</li>
                            <li>✓ Access emergency appointment booking</li>
                        </ul>
                    </div>
                    <div style="flex: 1; min-width: 300px;">
                        <h2 style="margin-bottom: 1rem;">For Administrators</h2>
                        <ul style="list-style: none; line-height: 2;">
                            <li>✓ Manage patient records efficiently</li>
                            <li>✓ Oversee doctor and staff schedules</li>
                            <li>✓ Monitor appointments and department operations</li>
                            <li>✓ Generate comprehensive reports and analytics</li>
                            <li>✓ Streamline billing and prescription management</li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <section class="container mb-4">
            <h2 class="text-center mb-4">Our Departments</h2>
            <div class="stats-grid">
                <?php
                $departments = $db->fetchAll("SELECT * FROM departments LIMIT 6");
                foreach ($departments as $dept):
                ?>
                <div class="card" style="text-align: center;">
                    <div style="font-size: 2rem; margin-bottom: 0.5rem;">🏥</div>
                    <h3><?php echo htmlspecialchars($dept['name']); ?></h3>
                    <p style="color: var(--text-gray);"><?php echo htmlspecialchars($dept['description']); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2026 HealthDesk. All rights reserved.</p>
            <p style="color: #9ca3af; font-size: 0.875rem; margin-top: 0.5rem;">A comprehensive hospital management system built with PHP</p>
        </div>
    </footer>

    <script>
        // Dark Mode Toggle
        const darkModeToggle = document.getElementById('darkModeToggle');
        const themeLabel = document.querySelector('.theme-label');
        
        // Check for saved preference or system preference
        const savedTheme = localStorage.getItem('darkMode');
        const systemPrefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        
        if (savedTheme === 'true' || (!savedTheme && systemPrefersDark)) {
            document.body.classList.add('dark-mode');
            darkModeToggle.checked = true;
            themeLabel.textContent = '☀️';
        }
        
        // Toggle dark mode
        darkModeToggle.addEventListener('change', function() {
            if (this.checked) {
                document.body.classList.add('dark-mode');
                localStorage.setItem('darkMode', 'true');
                themeLabel.textContent = '☀️';
            } else {
                document.body.classList.remove('dark-mode');
                localStorage.setItem('darkMode', 'false');
                themeLabel.textContent = '🌙';
            }
        });
        
        // Click on label to toggle
        themeLabel.addEventListener('click', function() {
            darkModeToggle.checked = !darkModeToggle.checked;
            darkModeToggle.dispatchEvent(new Event('change'));
        });
    </script>
</body>
</html>
