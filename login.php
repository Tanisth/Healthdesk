<?php
require_once 'config.php';
require_once 'includes/auth.php';

// ========== TEMPORARY DEBUG - REMOVE AFTER FIXING ==========
if (isset($_GET['debug'])) {
    $db = Database::getInstance();
    
    echo "<h3>1. DB Connection Test:</h3>";
    $test = $db->fetchOne("SELECT * FROM users WHERE email = ?", ['admin@healthdesk.com']);
    echo "<pre>User found: ";
    var_dump($test);
    echo "</pre>";
    
    echo "<h3>2. Password Verify Test:</h3>";
    if ($test) {
        $result = password_verify('admin123', $test['password']);
        echo "<pre>password_verify('admin123', stored_hash) = ";
        var_dump($result);
        echo "</pre>";
        
        echo "<h3>3. Stored hash:</h3>";
        echo "<pre>" . $test['password'] . "</pre>";
        
        echo "<h3>4. user_type stored:</h3>";
        echo "<pre>" . $test['user_type'] . "</pre>";
    } else {
        echo "<pre>No user found with that email!</pre>";
    }
    
    echo "<h3>5. Session status:</h3>";
    echo "<pre>";
    var_dump(session_status());
    var_dump($_SESSION);
    echo "</pre>";
    
    die("========== END DEBUG ==========");
}
// ========== END DEBUG ==========

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $userType = $_POST['user_type'] ?? 'patient';
    
    if (login($email, $password, $userType)) {
        if ($userType === 'admin') {
            header('Location: admin/dashboard.php');
        } else {
            header('Location: user/dashboard.php');
        }
        exit();
    } else {
        $message = 'Invalid email or password';
        $messageType = 'danger';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - HealthDesk</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <div class="container header-content">
            <a href="index.php" class="logo">HealthDesk</a>
            <nav>
                <ul class="nav-menu">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="login.php">Login</a></li>
                    <li><a href="register.php" class="btn btn-primary">Register</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        <section class="hero">
            <div class="container">
                <h1>Welcome to HealthDesk</h1>
                <p>Your trusted healthcare management system</p>
            </div>
        </section>

        <section class="container mt-4">
            <div class="card" style="max-width: 500px; margin: 0 auto;">
                <div class="card-header">Login</div>
                
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="user_type">Login As</label>
                        <select id="user_type" name="user_type" class="form-control">
                            <option value="patient">Patient</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="width: 100%;">Login</button>
                </form>
                
                <p class="mt-3 text-center">
                    Don't have an account? <a href="register.php">Register here</a>
                </p>
            </div>
        </section>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2026 HealthDesk. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>