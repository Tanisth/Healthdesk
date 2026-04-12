<?php
require_once '../config.php';
require_once '../includes/auth.php';

requireUser();

$db = Database::getInstance();
$patientId = getCurrentPatientId();
$message = '';
$messageType = '';

// Get patient info
$patient = $db->fetchOne(
    "SELECT p.*, u.email FROM patients p JOIN users u ON p.user_id = u.id WHERE p.id = ?",
    [$patientId]
);

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $emergencyContact = trim($_POST['emergency_contact'] ?? '');
    $emergencyPhone = trim($_POST['emergency_phone'] ?? '');
    $bloodType = trim($_POST['blood_type'] ?? '');
    
    $result = $db->update('patients',
        [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'phone' => $phone,
            'address' => $address,
            'emergency_contact_name' => $emergencyContact,
            'emergency_contact_phone' => $emergencyPhone,
            'blood_type' => $bloodType
        ],
        'id = ?',
        [$patientId]
    );
    
    if ($result !== false) {
        $message = 'Profile updated successfully';
        $messageType = 'success';
        // Refresh patient data
        $patient = $db->fetchOne(
            "SELECT p.*, u.email FROM patients p JOIN users u ON p.user_id = u.id WHERE p.id = ?",
            [$patientId]
        );
    } else {
        $message = 'Failed to update profile';
        $messageType = 'danger';
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if ($newPassword !== $confirmPassword) {
        $message = 'New passwords do not match';
        $messageType = 'danger';
    } elseif (strlen($newPassword) < 6) {
        $message = 'Password must be at least 6 characters';
        $messageType = 'danger';
    } else {
        $result = changePassword(getCurrentUserId(), $currentPassword, $newPassword);
        $message = $result['message'];
        $messageType = $result['success'] ? 'success' : 'danger';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - HealthDesk</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <header>
        <div class="container header-content">
            <a href="../index.php" class="logo">HealthDesk</a>
            <nav>
                <ul class="nav-menu">
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="appointments.php">Appointments</a></li>
                    <li><a href="doctors.php">Doctors</a></li>
                    <li><a href="prescriptions.php">Prescriptions</a></li>
                    <li><a href="bills.php">Bills</a></li>
                    <li><a href="profile.php">Profile</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        <div class="dashboard-container">
            <aside class="sidebar">
                <div class="card" style="background-color: transparent; box-shadow: none;">
                    <h3 style="color: white; margin-bottom: 1rem;">Welcome,</h3>
                    <p style="color: #d1d5db; margin-bottom: 1.5rem;">
                        <?php echo htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']); ?>
                    </p>
                </div>
                
                <ul class="sidebar-menu">
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="appointments.php">My Appointments</a></li>
                    <li><a href="book-appointment.php">Book Appointment</a></li>
                    <li><a href="doctors.php">Browse Doctors</a></li>
                    <li><a href="prescriptions.php">Prescriptions</a></li>
                    <li><a href="bills.php">Bills & Payments</a></li>
                    <li><a href="medical-history.php">Medical History</a></li>
                    <li><a href="profile.php" class="active">My Profile</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </aside>

            <div class="main-content">
                <h2>My Profile</h2>
                <p class="mb-4" style="color: var(--text-gray);">Manage your personal information and account settings.</p>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-header">Personal Information</div>
                    <form method="POST">
                        <div class="d-flex gap-2">
                            <div class="form-group" style="flex: 1;">
                                <label for="first_name">First Name</label>
                                <input type="text" id="first_name" name="first_name" class="form-control" value="<?php echo htmlspecialchars($patient['first_name']); ?>" required>
                            </div>
                            <div class="form-group" style="flex: 1;">
                                <label for="last_name">Last Name</label>
                                <input type="text" id="last_name" name="last_name" class="form-control" value="<?php echo htmlspecialchars($patient['last_name']); ?>" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($patient['email']); ?>" disabled>
                            <small style="color: var(--text-gray);">Contact admin to change email</small>
                        </div>

                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars($patient['phone']); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="address">Address</label>
                            <textarea id="address" name="address" class="form-control" rows="3"><?php echo htmlspecialchars($patient['address']); ?></textarea>
                        </div>

                        <div class="d-flex gap-2">
                            <div class="form-group" style="flex: 1;">
                                <label for="emergency_contact">Emergency Contact Name</label>
                                <input type="text" id="emergency_contact" name="emergency_contact" class="form-control" value="<?php echo htmlspecialchars($patient['emergency_contact_name']); ?>">
                            </div>
                            <div class="form-group" style="flex: 1;">
                                <label for="emergency_phone">Emergency Contact Phone</label>
                                <input type="tel" id="emergency_phone" name="emergency_phone" class="form-control" value="<?php echo htmlspecialchars($patient['emergency_contact_phone']); ?>">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="blood_type">Blood Type</label>
                            <select id="blood_type" name="blood_type" class="form-control">
                                <option value="">Not specified</option>
                                <option value="A+" <?php echo $patient['blood_type'] === 'A+' ? 'selected' : ''; ?>>A+</option>
                                <option value="A-" <?php echo $patient['blood_type'] === 'A-' ? 'selected' : ''; ?>>A-</option>
                                <option value="B+" <?php echo $patient['blood_type'] === 'B+' ? 'selected' : ''; ?>>B+</option>
                                <option value="B-" <?php echo $patient['blood_type'] === 'B-' ? 'selected' : ''; ?>>B-</option>
                                <option value="AB+" <?php echo $patient['blood_type'] === 'AB+' ? 'selected' : ''; ?>>AB+</option>
                                <option value="AB-" <?php echo $patient['blood_type'] === 'AB-' ? 'selected' : ''; ?>>AB-</option>
                                <option value="O+" <?php echo $patient['blood_type'] === 'O+' ? 'selected' : ''; ?>>O+</option>
                                <option value="O-" <?php echo $patient['blood_type'] === 'O-' ? 'selected' : ''; ?>>O-</option>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary">Update Profile</button>
                    </form>
                </div>

                <div class="card mt-4">
                    <div class="card-header">Change Password</div>
                    <form method="POST">
                        <div class="form-group">
                            <label for="current_password">Current Password</label>
                            <input type="password" id="current_password" name="current_password" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <input type="password" id="new_password" name="new_password" class="form-control" required minlength="6">
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                        </div>

                        <button type="submit" name="change_password" class="btn btn-danger">Change Password</button>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2026 HealthDesk. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>
