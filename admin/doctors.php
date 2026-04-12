<?php
require_once '../config.php';
require_once '../includes/auth.php';

requireAdmin();

$db = Database::getInstance();
$message = '';
$messageType = '';

// Handle add/edit doctor
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_doctor'])) {
    $doctorId = $_POST['doctor_id'] ?? '';
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $specialization = trim($_POST['specialization'] ?? '');
    $departmentId = $_POST['department_id'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $qualification = trim($_POST['qualification'] ?? '');
    $experienceYears = $_POST['experience_years'] ?? 0;
    $consultationFee = $_POST['consultation_fee'] ?? 0;
    $availableDays = trim($_POST['available_days'] ?? '');
    $consultationHours = trim($_POST['consultation_hours'] ?? '');
    
    $data = [
        'first_name' => $firstName,
        'last_name' => $lastName,
        'specialization' => $specialization,
        'department_id' => $departmentId ?: null,
        'phone' => $phone,
        'email' => $email,
        'qualification' => $qualification,
        'experience_years' => $experienceYears,
        'consultation_fee' => $consultationFee,
        'available_days' => $availableDays,
        'consultation_hours' => $consultationHours
    ];
    
    if ($doctorId) {
        $result = $db->update('doctors', $data, 'id = ?', [$doctorId]);
        if ($result !== false) {
            $message = 'Doctor updated successfully';
            $messageType = 'success';
        }
    } else {
        $result = $db->insert('doctors', $data);
        if ($result) {
            $message = 'Doctor added successfully';
            $messageType = 'success';
        }
    }
}

// Handle delete doctor
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $doctorId = $_GET['delete'];
    $result = $db->update('doctors', ['is_active' => 0], 'id = ?', [$doctorId]);
    if ($result !== false) {
        $message = 'Doctor deactivated successfully';
        $messageType = 'success';
    }
}

// Handle edit mode
$editDoctor = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $editDoctor = $db->fetchOne("SELECT * FROM doctors WHERE id = ?", [$_GET['edit']]);
}

// Get departments
$departments = $db->fetchAll("SELECT * FROM departments ORDER BY name ASC");

// Get doctors
$doctors = $db->fetchAll(
    "SELECT d.*, dep.name as department_name 
     FROM doctors d 
     LEFT JOIN departments dep ON d.department_id = dep.id 
     WHERE d.is_active = 1 
     ORDER BY d.first_name ASC"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Management - HealthDesk</title>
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
                    <li><a href="patients.php">Patient Management</a></li>
                    <li><a href="doctors.php" class="active">Doctor Management</a></li>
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
                    <h2>Doctor Management</h2>
                    <a href="doctors.php?add=1" class="btn btn-primary">Add New Doctor</a>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['add']) || $editDoctor): ?>
                    <div class="card">
                        <div class="card-header"><?php echo $editDoctor ? 'Edit Doctor' : 'Add New Doctor'; ?></div>
                        <form method="POST">
                            <input type="hidden" name="doctor_id" value="<?php echo $editDoctor['id'] ?? ''; ?>">
                            
                            <div class="d-flex gap-2">
                                <div class="form-group" style="flex: 1;">
                                    <label for="first_name">First Name</label>
                                    <input type="text" id="first_name" name="first_name" class="form-control" value="<?php echo htmlspecialchars($editDoctor['first_name'] ?? ''); ?>" required>
                                </div>
                                <div class="form-group" style="flex: 1;">
                                    <label for="last_name">Last Name</label>
                                    <input type="text" id="last_name" name="last_name" class="form-control" value="<?php echo htmlspecialchars($editDoctor['last_name'] ?? ''); ?>" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="specialization">Specialization</label>
                                <input type="text" id="specialization" name="specialization" class="form-control" value="<?php echo htmlspecialchars($editDoctor['specialization'] ?? ''); ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="department_id">Department</label>
                                <select id="department_id" name="department_id" class="form-control">
                                    <option value="">Select Department</option>
                                    <?php foreach ($departments as $dept): ?>
                                        <option value="<?php echo $dept['id']; ?>" <?php echo ($editDoctor['department_id'] ?? '') == $dept['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($dept['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="d-flex gap-2">
                                <div class="form-group" style="flex: 1;">
                                    <label for="phone">Phone</label>
                                    <input type="tel" id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars($editDoctor['phone'] ?? ''); ?>">
                                </div>
                                <div class="form-group" style="flex: 1;">
                                    <label for="email">Email</label>
                                    <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($editDoctor['email'] ?? ''); ?>">
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="qualification">Qualification</label>
                                <input type="text" id="qualification" name="qualification" class="form-control" value="<?php echo htmlspecialchars($editDoctor['qualification'] ?? ''); ?>" required>
                            </div>

                            <div class="d-flex gap-2">
                                <div class="form-group" style="flex: 1;">
                                    <label for="experience_years">Experience (Years)</label>
                                    <input type="number" id="experience_years" name="experience_years" class="form-control" value="<?php echo htmlspecialchars($editDoctor['experience_years'] ?? ''); ?>" min="0">
                                </div>
                                <div class="form-group" style="flex: 1;">
                                    <label for="consultation_fee">Consultation Fee ($)</label>
                                    <input type="number" id="consultation_fee" name="consultation_fee" class="form-control" value="<?php echo htmlspecialchars($editDoctor['consultation_fee'] ?? ''); ?>" min="0" step="0.01">
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="available_days">Available Days</label>
                                <input type="text" id="available_days" name="available_days" class="form-control" value="<?php echo htmlspecialchars($editDoctor['available_days'] ?? ''); ?>" placeholder="e.g., Monday, Wednesday, Friday">
                            </div>

                            <div class="form-group">
                                <label for="consultation_hours">Consultation Hours</label>
                                <input type="text" id="consultation_hours" name="consultation_hours" class="form-control" value="<?php echo htmlspecialchars($editDoctor['consultation_hours'] ?? ''); ?>" placeholder="e.g., 9:00 AM - 5:00 PM">
                            </div>

                            <button type="submit" name="save_doctor" class="btn btn-primary"><?php echo $editDoctor ? 'Update Doctor' : 'Add Doctor'; ?></button>
                            <a href="doctors.php" class="btn btn-secondary">Cancel</a>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="card">
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Specialization</th>
                                        <th>Department</th>
                                        <th>Phone</th>
                                        <th>Experience</th>
                                        <th>Fee</th>
                                        <th>Availability</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($doctors as $doctor): ?>
                                    <tr>
                                        <td>Dr. <?php echo htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($doctor['specialization']); ?></td>
                                        <td><?php echo htmlspecialchars($doctor['department_name'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($doctor['phone']); ?></td>
                                        <td><?php echo $doctor['experience_years']; ?> years</td>
                                        <td>$<?php echo number_format($doctor['consultation_fee'], 2); ?></td>
                                        <td><?php echo htmlspecialchars($doctor['available_days']); ?></td>
                                        <td>
                                            <a href="doctors.php?edit=<?php echo $doctor['id']; ?>" class="btn btn-primary" style="padding: 0.25rem 0.5rem; font-size: 0.875rem;">Edit</a>
                                            <a href="doctors.php?delete=<?php echo $doctor['id']; ?>" class="btn btn-danger" style="padding: 0.25rem 0.5rem; font-size: 0.875rem;" onclick="return confirm('Are you sure you want to deactivate this doctor?');">Deactivate</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if (empty($doctors)): ?>
                            <p class="text-center" style="color: var(--text-gray); padding: 2rem;">No doctors found.</p>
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
