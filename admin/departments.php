<?php
require_once '../config.php';
require_once '../includes/auth.php';

requireAdmin();

$db = Database::getInstance();
$message = '';
$messageType = '';

// Handle add/edit department
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_department'])) {
    $departmentId = $_POST['department_id'] ?? '';
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    
    $data = [
        'name' => $name,
        'description' => $description
    ];
    
    if ($departmentId) {
        $result = $db->update('departments', $data, 'id = ?', [$departmentId]);
        if ($result !== false) {
            $message = 'Department updated successfully';
            $messageType = 'success';
        }
    } else {
        $result = $db->insert('departments', $data);
        if ($result) {
            $message = 'Department added successfully';
            $messageType = 'success';
        }
    }
}

// Handle delete department
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $departmentId = $_GET['delete'];
    // Check if department has doctors
    $hasDoctors = $db->fetchOne("SELECT COUNT(*) as count FROM doctors WHERE department_id = ?", [$departmentId]);
    if ($hasDoctors['count'] > 0) {
        $message = 'Cannot delete department with assigned doctors';
        $messageType = 'danger';
    } else {
        $result = $db->delete('departments', 'id = ?', [$departmentId]);
        if ($result !== false) {
            $message = 'Department deleted successfully';
            $messageType = 'success';
        }
    }
}

// Handle edit mode
$editDepartment = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $editDepartment = $db->fetchOne("SELECT * FROM departments WHERE id = ?", [$_GET['edit']]);
}

// Get departments
$departments = $db->fetchAll("SELECT * FROM departments ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Department Management - HealthDesk</title>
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
                    <li><a href="staff.php">Staff Management</a></li>
                    <li><a href="appointments.php">Appointments</a></li>
                    <li><a href="departments.php" class="active">Departments</a></li>
                    <li><a href="prescriptions.php">Prescriptions</a></li>
                    <li><a href="billing.php">Billing</a></li>
                    <li><a href="reports.php">Reports & Analytics</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </aside>

            <div class="main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Department Management</h2>
                    <a href="departments.php?add=1" class="btn btn-primary">Add New Department</a>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['add']) || $editDepartment): ?>
                    <div class="card">
                        <div class="card-header"><?php echo $editDepartment ? 'Edit Department' : 'Add New Department'; ?></div>
                        <form method="POST">
                            <input type="hidden" name="department_id" value="<?php echo $editDepartment['id'] ?? ''; ?>">
                            
                            <div class="form-group">
                                <label for="name">Department Name</label>
                                <input type="text" id="name" name="name" class="form-control" value="<?php echo htmlspecialchars($editDepartment['name'] ?? ''); ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="description">Description</label>
                                <textarea id="description" name="description" class="form-control" rows="4"><?php echo htmlspecialchars($editDepartment['description'] ?? ''); ?></textarea>
                            </div>

                            <button type="submit" name="save_department" class="btn btn-primary"><?php echo $editDepartment ? 'Update Department' : 'Add Department'; ?></button>
                            <a href="departments.php" class="btn btn-secondary">Cancel</a>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="card">
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Description</th>
                                        <th>Doctors Count</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($departments as $dept): ?>
                                    <?php
                                    $doctorCount = $db->fetchOne("SELECT COUNT(*) as count FROM doctors WHERE department_id = ? AND is_active = 1", [$dept['id']])['count'];
                                    ?>
                                    <tr>
                                        <td><?php echo $dept['id']; ?></td>
                                        <td><?php echo htmlspecialchars($dept['name']); ?></td>
                                        <td><?php echo htmlspecialchars($dept['description']); ?></td>
                                        <td><?php echo $doctorCount; ?></td>
                                        <td>
                                            <a href="departments.php?edit=<?php echo $dept['id']; ?>" class="btn btn-primary" style="padding: 0.25rem 0.5rem; font-size: 0.875rem;">Edit</a>
                                            <?php if ($doctorCount == 0): ?>
                                                <a href="departments.php?delete=<?php echo $dept['id']; ?>" class="btn btn-danger" style="padding: 0.25rem 0.5rem; font-size: 0.875rem;" onclick="return confirm('Are you sure you want to delete this department?');">Delete</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if (empty($departments)): ?>
                            <p class="text-center" style="color: var(--text-gray); padding: 2rem;">No departments found.</p>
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
