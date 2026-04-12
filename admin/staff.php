<?php
require_once '../config.php';
require_once '../includes/auth.php';

requireAdmin();

$db = Database::getInstance();
$message = '';
$messageType = '';

// Handle add/edit staff
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_staff'])) {
    $staffId = $_POST['staff_id'] ?? '';
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $role = trim($_POST['role'] ?? '');
    $departmentId = $_POST['department_id'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    
    $data = [
        'first_name' => $firstName,
        'last_name' => $lastName,
        'role' => $role,
        'department_id' => $departmentId ?: null,
        'phone' => $phone,
        'email' => $email
    ];
    
    if ($staffId) {
        $result = $db->update('staff', $data, 'id = ?', [$staffId]);
        if ($result !== false) {
            $message = 'Staff updated successfully';
            $messageType = 'success';
        }
    } else {
        $result = $db->insert('staff', $data);
        if ($result) {
            $message = 'Staff added successfully';
            $messageType = 'success';
        }
    }
}

// Handle delete staff
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $staffId = $_GET['delete'];
    $result = $db->update('staff', ['is_active' => 0], 'id = ?', [$staffId]);
    if ($result !== false) {
        $message = 'Staff deactivated successfully';
        $messageType = 'success';
    }
}

// Handle edit mode
$editStaff = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $editStaff = $db->fetchOne("SELECT * FROM staff WHERE id = ?", [$_GET['edit']]);
}

// Get departments
$departments = $db->fetchAll("SELECT * FROM departments ORDER BY name ASC");

// Get staff
$staff = $db->fetchAll(
    "SELECT s.*, dep.name as department_name 
     FROM staff s 
     LEFT JOIN departments dep ON s.department_id = dep.id 
     WHERE s.is_active = 1 
     ORDER BY s.first_name ASC"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Management - HealthDesk</title>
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
                    <li><a href="doctors.php">Doctor Management</a></li>
                    <li><a href="staff.php" class="active">Staff Management</a></li>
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
                    <h2>Staff Management</h2>
                    <a href="staff.php?add=1" class="btn btn-primary">Add New Staff</a>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['add']) || $editStaff): ?>
                    <div class="card">
                        <div class="card-header"><?php echo $editStaff ? 'Edit Staff' : 'Add New Staff'; ?></div>
                        <form method="POST">
                            <input type="hidden" name="staff_id" value="<?php echo $editStaff['id'] ?? ''; ?>">
                            
                            <div class="d-flex gap-2">
                                <div class="form-group" style="flex: 1;">
                                    <label for="first_name">First Name</label>
                                    <input type="text" id="first_name" name="first_name" class="form-control" value="<?php echo htmlspecialchars($editStaff['first_name'] ?? ''); ?>" required>
                                </div>
                                <div class="form-group" style="flex: 1;">
                                    <label for="last_name">Last Name</label>
                                    <input type="text" id="last_name" name="last_name" class="form-control" value="<?php echo htmlspecialchars($editStaff['last_name'] ?? ''); ?>" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="role">Role</label>
                                <input type="text" id="role" name="role" class="form-control" value="<?php echo htmlspecialchars($editStaff['role'] ?? ''); ?>" placeholder="e.g., Nurse, Receptionist, Technician" required>
                            </div>

                            <div class="form-group">
                                <label for="department_id">Department</label>
                                <select id="department_id" name="department_id" class="form-control">
                                    <option value="">Select Department</option>
                                    <?php foreach ($departments as $dept): ?>
                                        <option value="<?php echo $dept['id']; ?>" <?php echo ($editStaff['department_id'] ?? '') == $dept['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($dept['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="d-flex gap-2">
                                <div class="form-group" style="flex: 1;">
                                    <label for="phone">Phone</label>
                                    <input type="tel" id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars($editStaff['phone'] ?? ''); ?>">
                                </div>
                                <div class="form-group" style="flex: 1;">
                                    <label for="email">Email</label>
                                    <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($editStaff['email'] ?? ''); ?>">
                                </div>
                            </div>

                            <button type="submit" name="save_staff" class="btn btn-primary"><?php echo $editStaff ? 'Update Staff' : 'Add Staff'; ?></button>
                            <a href="staff.php" class="btn btn-secondary">Cancel</a>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="card">
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Role</th>
                                        <th>Department</th>
                                        <th>Phone</th>
                                        <th>Email</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($staff as $member): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($member['role']); ?></td>
                                        <td><?php echo htmlspecialchars($member['department_name'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($member['phone']); ?></td>
                                        <td><?php echo htmlspecialchars($member['email']); ?></td>
                                        <td>
                                            <a href="staff.php?edit=<?php echo $member['id']; ?>" class="btn btn-primary" style="padding: 0.25rem 0.5rem; font-size: 0.875rem;">Edit</a>
                                            <a href="staff.php?delete=<?php echo $member['id']; ?>" class="btn btn-danger" style="padding: 0.25rem 0.5rem; font-size: 0.875rem;" onclick="return confirm('Are you sure you want to deactivate this staff member?');">Deactivate</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if (empty($staff)): ?>
                            <p class="text-center" style="color: var(--text-gray); padding: 2rem;">No staff members found.</p>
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
