<?php
require_once '../config.php';
require_once '../includes/auth.php';

requireAdmin();

$db = Database::getInstance();
$message = '';
$messageType = '';

// Handle add prescription
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_prescription'])) {
    $patientId = $_POST['patient_id'] ?? '';
    $doctorId = $_POST['doctor_id'] ?? '';
    $appointmentId = $_POST['appointment_id'] ?? '';
    $diagnosis = trim($_POST['diagnosis'] ?? '');
    $medicines = trim($_POST['medicines'] ?? '');
    $dosage = trim($_POST['dosage'] ?? '');
    $instructions = trim($_POST['instructions'] ?? '');
    
    $result = $db->insert('prescriptions', [
        'patient_id' => $patientId,
        'doctor_id' => $doctorId,
        'appointment_id' => $appointmentId ?: null,
        'diagnosis' => $diagnosis,
        'medicines' => $medicines,
        'dosage' => $dosage,
        'instructions' => $instructions
    ]);
    
    if ($result) {
        $message = 'Prescription added successfully';
        $messageType = 'success';
    }
}

// Handle delete prescription
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $prescriptionId = $_GET['delete'];
    $result = $db->delete('prescriptions', 'id = ?', [$prescriptionId]);
    if ($result !== false) {
        $message = 'Prescription deleted successfully';
        $messageType = 'success';
    }
}

// Get patients, doctors for dropdowns
$patients = $db->fetchAll("SELECT id, first_name, last_name FROM patients ORDER BY first_name ASC");
$doctors = $db->fetchAll("SELECT id, first_name, last_name FROM doctors WHERE is_active = 1 ORDER BY first_name ASC");

// Get prescriptions
$prescriptions = $db->fetchAll(
    "SELECT pr.*, p.first_name as patient_first, p.last_name as patient_last, 
            d.first_name as doc_first, d.last_name as doc_last 
     FROM prescriptions pr 
     JOIN patients p ON pr.patient_id = p.id 
     JOIN doctors d ON pr.doctor_id = d.id 
     ORDER BY pr.created_at DESC"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prescription Management - HealthDesk</title>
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
                    <li><a href="departments.php">Departments</a></li>
                    <li><a href="prescriptions.php" class="active">Prescriptions</a></li>
                    <li><a href="billing.php">Billing</a></li>
                    <li><a href="reports.php">Reports & Analytics</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </aside>

            <div class="main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Prescription Management</h2>
                    <a href="prescriptions.php?add=1" class="btn btn-primary">Create Prescription</a>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['add'])): ?>
                    <div class="card">
                        <div class="card-header">Create New Prescription</div>
                        <form method="POST">
                            <div class="d-flex gap-2">
                                <div class="form-group" style="flex: 1;">
                                    <label for="patient_id">Patient</label>
                                    <select id="patient_id" name="patient_id" class="form-control" required>
                                        <option value="">Select Patient</option>
                                        <?php foreach ($patients as $patient): ?>
                                            <option value="<?php echo $patient['id']; ?>">
                                                <?php echo htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group" style="flex: 1;">
                                    <label for="doctor_id">Doctor</label>
                                    <select id="doctor_id" name="doctor_id" class="form-control" required>
                                        <option value="">Select Doctor</option>
                                        <?php foreach ($doctors as $doctor): ?>
                                            <option value="<?php echo $doctor['id']; ?>">
                                                Dr. <?php echo htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="diagnosis">Diagnosis</label>
                                <textarea id="diagnosis" name="diagnosis" class="form-control" rows="3" required></textarea>
                            </div>

                            <div class="form-group">
                                <label for="medicines">Medicines</label>
                                <textarea id="medicines" name="medicines" class="form-control" rows="3" placeholder="List medicines (one per line)" required></textarea>
                            </div>

                            <div class="form-group">
                                <label for="dosage">Dosage</label>
                                <textarea id="dosage" name="dosage" class="form-control" rows="2" required></textarea>
                            </div>

                            <div class="form-group">
                                <label for="instructions">Instructions</label>
                                <textarea id="instructions" name="instructions" class="form-control" rows="3" required></textarea>
                            </div>

                            <button type="submit" name="save_prescription" class="btn btn-primary">Create Prescription</button>
                            <a href="prescriptions.php" class="btn btn-secondary">Cancel</a>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="card">
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Patient</th>
                                        <th>Doctor</th>
                                        <th>Diagnosis</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($prescriptions as $rx): ?>
                                    <tr>
                                        <td>#<?php echo $rx['id']; ?></td>
                                        <td><?php echo htmlspecialchars($rx['patient_first'] . ' ' . $rx['patient_last']); ?></td>
                                        <td>Dr. <?php echo htmlspecialchars($rx['doc_first'] . ' ' . $rx['doc_last']); ?></td>
                                        <td><?php echo htmlspecialchars(substr($rx['diagnosis'], 0, 50)) . '...'; ?></td>
                                        <td><?php echo date('M d, Y', strtotime($rx['created_at'])); ?></td>
                                        <td>
                                            <a href="prescriptions.php?delete=<?php echo $rx['id']; ?>" class="btn btn-danger" style="padding: 0.25rem 0.5rem; font-size: 0.875rem;" onclick="return confirm('Are you sure you want to delete this prescription?');">Delete</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if (empty($prescriptions)): ?>
                            <p class="text-center" style="color: var(--text-gray); padding: 2rem;">No prescriptions found.</p>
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
