<?php
require_once '../config.php';
require_once '../includes/auth.php';

requireAdmin();

$db = Database::getInstance();
$message = '';
$messageType = '';

// Handle add/edit patient
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_patient'])) {
    $patientId = $_POST['patient_id'] ?? '';
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $dob = $_POST['date_of_birth'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $emergencyContact = trim($_POST['emergency_contact'] ?? '');
    $emergencyPhone = trim($_POST['emergency_phone'] ?? '');
    $bloodType = trim($_POST['blood_type'] ?? '');
    
    if ($patientId) {
        // Update existing patient
        $result = $db->update('patients',
            [
                'first_name' => $firstName,
                'last_name' => $lastName,
                'date_of_birth' => $dob,
                'gender' => $gender,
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
            $message = 'Patient updated successfully';
            $messageType = 'success';
        }
    } else {
        // Add new patient (requires creating user account first)
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (!$email || !$password) {
            $message = 'Email and password are required for new patients';
            $messageType = 'danger';
        } else {
            $db->getConnection()->beginTransaction();
            try {
                $userId = $db->insert('users', [
                    'email' => $email,
                    'password' => password_hash($password, PASSWORD_DEFAULT),
                    'user_type' => 'patient'
                ]);
                
                $patientId = $db->insert('patients', [
                    'user_id' => $userId,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'date_of_birth' => $dob,
                    'gender' => $gender,
                    'phone' => $phone,
                    'address' => $address,
                    'emergency_contact_name' => $emergencyContact,
                    'emergency_contact_phone' => $emergencyPhone,
                    'blood_type' => $bloodType
                ]);
                
                $db->getConnection()->commit();
                $message = 'Patient added successfully';
                $messageType = 'success';
            } catch (Exception $e) {
                $db->getConnection()->rollBack();
                $message = 'Failed to add patient: ' . $e->getMessage();
                $messageType = 'danger';
            }
        }
    }
}

// Handle delete patient
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $patientId = $_GET['delete'];
    $result = $db->delete('patients', 'id = ?', [$patientId]);
    if ($result !== false) {
        $message = 'Patient deleted successfully';
        $messageType = 'success';
    }
}

// Handle edit mode
$editPatient = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $editPatient = $db->fetchOne(
        "SELECT p.*, u.email FROM patients p JOIN users u ON p.user_id = u.id WHERE p.id = ?",
        [$_GET['edit']]
    );
}

// Get search filter
$searchFilter = $_GET['search'] ?? '';

// Get patients
$sql = "SELECT p.*, u.email FROM patients p JOIN users u ON p.user_id = u.id";
$params = [];
if ($searchFilter) {
    $sql .= " WHERE (p.first_name LIKE ? OR p.last_name LIKE ? OR p.phone LIKE ? OR u.email LIKE ?)";
    $searchParam = "%$searchFilter%";
    $params = [$searchParam, $searchParam, $searchParam, $searchParam];
}
$sql .= " ORDER BY p.created_at DESC";

$patients = $db->fetchAll($sql, $params);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Management - HealthDesk</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <header>
        <div class="container header-content">
            <a href="../index.php" class="logo">HealthDesk Admin</a>
            <nav>
                <ul class="nav-menu">
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="patients.php">Patients</a></li>
                    <li><a href="doctors.php">Doctors</a></li>
                    <li><a href="staff.php">Staff</a></li>
                    <li><a href="appointments.php">Appointments</a></li>
                    <li><a href="departments.php">Departments</a></li>
                    <li><a href="reports.php">Reports</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        <div class="dashboard-container">
            <aside class="sidebar">
                <div class="card" style="background-color: transparent; box-shadow: none;">
                    <h3 style="color: white; margin-bottom: 1rem;">Admin Panel</h3>
                </div>
                
                <ul class="sidebar-menu">
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="patients.php" class="active">Patient Management</a></li>
                    <li><a href="doctors.php">Doctor Management</a></li>
                    <li><a href="staff.php">Staff Management</a></li>
                    <li><a href="appointments.php">Appointments</a></li>
                    <li><a href="departments.php">Departments</a></li>
                    <li><a href="prescriptions.php">Prescriptions</a></li>
                    <li><a href="billing.php">Billing</a></li>
                    <li><a href="reports.php">Reports & Analytics</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </aside>

            <div class="main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Patient Management</h2>
                    <a href="patients.php?add=1" class="btn btn-primary">Add New Patient</a>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['add']) || $editPatient): ?>
                    <div class="card">
                        <div class="card-header"><?php echo $editPatient ? 'Edit Patient' : 'Add New Patient'; ?></div>
                        <form method="POST">
                            <input type="hidden" name="patient_id" value="<?php echo $editPatient['id'] ?? ''; ?>">
                            
                            <?php if (!$editPatient): ?>
                            <div class="form-group">
                                <label for="email">Email Address</label>
                                <input type="email" id="email" name="email" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label for="password">Password</label>
                                <input type="password" id="password" name="password" class="form-control" required minlength="6">
                            </div>
                            <?php endif; ?>

                            <div class="d-flex gap-2">
                                <div class="form-group" style="flex: 1;">
                                    <label for="first_name">First Name</label>
                                    <input type="text" id="first_name" name="first_name" class="form-control" value="<?php echo htmlspecialchars($editPatient['first_name'] ?? ''); ?>" required>
                                </div>
                                <div class="form-group" style="flex: 1;">
                                    <label for="last_name">Last Name</label>
                                    <input type="text" id="last_name" name="last_name" class="form-control" value="<?php echo htmlspecialchars($editPatient['last_name'] ?? ''); ?>" required>
                                </div>
                            </div>

                            <div class="d-flex gap-2">
                                <div class="form-group" style="flex: 1;">
                                    <label for="date_of_birth">Date of Birth</label>
                                    <input type="date" id="date_of_birth" name="date_of_birth" class="form-control" value="<?php echo htmlspecialchars($editPatient['date_of_birth'] ?? ''); ?>" required>
                                </div>
                                <div class="form-group" style="flex: 1;">
                                    <label for="gender">Gender</label>
                                    <select id="gender" name="gender" class="form-control" required>
                                        <option value="">Select Gender</option>
                                        <option value="male" <?php echo ($editPatient['gender'] ?? '') === 'male' ? 'selected' : ''; ?>>Male</option>
                                        <option value="female" <?php echo ($editPatient['gender'] ?? '') === 'female' ? 'selected' : ''; ?>>Female</option>
                                        <option value="other" <?php echo ($editPatient['gender'] ?? '') === 'other' ? 'selected' : ''; ?>>Other</option>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="phone">Phone Number</label>
                                <input type="tel" id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars($editPatient['phone'] ?? ''); ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="address">Address</label>
                                <textarea id="address" name="address" class="form-control" rows="3"><?php echo htmlspecialchars($editPatient['address'] ?? ''); ?></textarea>
                            </div>

                            <div class="d-flex gap-2">
                                <div class="form-group" style="flex: 1;">
                                    <label for="emergency_contact">Emergency Contact Name</label>
                                    <input type="text" id="emergency_contact" name="emergency_contact" class="form-control" value="<?php echo htmlspecialchars($editPatient['emergency_contact_name'] ?? ''); ?>">
                                </div>
                                <div class="form-group" style="flex: 1;">
                                    <label for="emergency_phone">Emergency Contact Phone</label>
                                    <input type="tel" id="emergency_phone" name="emergency_phone" class="form-control" value="<?php echo htmlspecialchars($editPatient['emergency_contact_phone'] ?? ''); ?>">
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="blood_type">Blood Type</label>
                                <select id="blood_type" name="blood_type" class="form-control">
                                    <option value="">Not specified</option>
                                    <option value="A+" <?php echo ($editPatient['blood_type'] ?? '') === 'A+' ? 'selected' : ''; ?>>A+</option>
                                    <option value="A-" <?php echo ($editPatient['blood_type'] ?? '') === 'A-' ? 'selected' : ''; ?>>A-</option>
                                    <option value="B+" <?php echo ($editPatient['blood_type'] ?? '') === 'B+' ? 'selected' : ''; ?>>B+</option>
                                    <option value="B-" <?php echo ($editPatient['blood_type'] ?? '') === 'B-' ? 'selected' : ''; ?>>B-</option>
                                    <option value="AB+" <?php echo ($editPatient['blood_type'] ?? '') === 'AB+' ? 'selected' : ''; ?>>AB+</option>
                                    <option value="AB-" <?php echo ($editPatient['blood_type'] ?? '') === 'AB-' ? 'selected' : ''; ?>>AB-</option>
                                    <option value="O+" <?php echo ($editPatient['blood_type'] ?? '') === 'O+' ? 'selected' : ''; ?>>O+</option>
                                    <option value="O-" <?php echo ($editPatient['blood_type'] ?? '') === 'O-' ? 'selected' : ''; ?>>O-</option>
                                </select>
                            </div>

                            <button type="submit" name="save_patient" class="btn btn-primary"><?php echo $editPatient ? 'Update Patient' : 'Add Patient'; ?></button>
                            <a href="patients.php" class="btn btn-secondary">Cancel</a>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="card">
                        <form method="GET" class="d-flex gap-2 mb-4">
                            <input type="text" name="search" class="form-control" placeholder="Search patients by name, phone, or email..." value="<?php echo htmlspecialchars($searchFilter); ?>">
                            <button type="submit" class="btn btn-primary">Search</button>
                            <a href="patients.php" class="btn btn-secondary">Clear</a>
                        </form>

                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th>Gender</th>
                                        <th>Blood Type</th>
                                        <th>Registered</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($patients as $patient): ?>
                                    <tr>
                                        <td><?php echo $patient['id']; ?></td>
                                        <td><?php echo htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($patient['email']); ?></td>
                                        <td><?php echo htmlspecialchars($patient['phone']); ?></td>
                                        <td><?php echo ucfirst($patient['gender']); ?></td>
                                        <td><?php echo $patient['blood_type'] ?: '-'; ?></td>
                                        <td><?php echo date('M d, Y', strtotime($patient['created_at'])); ?></td>
                                        <td>
                                            <a href="patients.php?edit=<?php echo $patient['id']; ?>" class="btn btn-primary" style="padding: 0.25rem 0.5rem; font-size: 0.875rem;">Edit</a>
                                            <a href="patients.php?delete=<?php echo $patient['id']; ?>" class="btn btn-danger" style="padding: 0.25rem 0.5rem; font-size: 0.875rem;" onclick="return confirm('Are you sure you want to delete this patient?');">Delete</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if (empty($patients)): ?>
                            <p class="text-center" style="color: var(--text-gray); padding: 2rem;">No patients found.</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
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
