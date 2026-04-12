<?php
require_once '../config.php';
require_once '../includes/auth.php';

requireAdmin();

$db = Database::getInstance();
$message = '';
$messageType = '';

// Handle status update
if (isset($_GET['status']) && isset($_GET['appointment_id'])) {
    $appointmentId = $_GET['appointment_id'];
    $newStatus = $_GET['status'];
    
    $validStatuses = ['pending', 'confirmed', 'cancelled', 'completed'];
    if (in_array($newStatus, $validStatuses)) {
        $result = $db->update('appointments', ['status' => $newStatus], 'id = ?', [$appointmentId]);
        if ($result !== false) {
            $message = 'Appointment status updated successfully';
            $messageType = 'success';
        }
    }
}

// Handle delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $appointmentId = $_GET['delete'];
    $result = $db->delete('appointments', 'id = ?', [$appointmentId]);
    if ($result !== false) {
        $message = 'Appointment deleted successfully';
        $messageType = 'success';
    }
}

// Get filters
$statusFilter = $_GET['status_filter'] ?? '';
$dateFilter = $_GET['date_filter'] ?? '';

// Build query
$sql = "SELECT a.*, p.first_name, p.last_name, d.first_name as doc_first_name, d.last_name as doc_last_name 
        FROM appointments a 
        JOIN patients p ON a.patient_id = p.id 
        JOIN doctors d ON a.doctor_id = d.id";
$params = [];

if ($statusFilter) {
    $sql .= " WHERE a.status = ?";
    $params[] = $statusFilter;
}

if ($dateFilter) {
    $sql .= $statusFilter ? " AND" : " WHERE";
    $sql .= " a.appointment_date = ?";
    $params[] = $dateFilter;
}

$sql .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC";

$appointments = $db->fetchAll($sql, $params);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointment Management - HealthDesk</title>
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
                    <li><a href="appointments.php" class="active">Appointments</a></li>
                    <li><a href="departments.php">Departments</a></li>
                    <li><a href="prescriptions.php">Prescriptions</a></li>
                    <li><a href="billing.php">Billing</a></li>
                    <li><a href="reports.php">Reports & Analytics</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </aside>

            <div class="main-content">
                <h2>Appointment Management</h2>
                <p class="mb-4" style="color: var(--text-gray);">View and manage all appointments.</p>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <div class="card">
                    <form method="GET" class="d-flex gap-2 mb-4">
                        <select name="status_filter" class="form-control" style="flex: 1;">
                            <option value="">All Statuses</option>
                            <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="confirmed" <?php echo $statusFilter === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                            <option value="cancelled" <?php echo $statusFilter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            <option value="completed" <?php echo $statusFilter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="emergency" <?php echo $statusFilter === 'emergency' ? 'selected' : ''; ?>>Emergency</option>
                        </select>
                        <input type="date" name="date_filter" class="form-control" style="flex: 1;" value="<?php echo htmlspecialchars($dateFilter); ?>">
                        <button type="submit" class="btn btn-primary">Filter</button>
                        <a href="appointments.php" class="btn btn-secondary">Clear</a>
                    </form>

                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Patient</th>
                                    <th>Doctor</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Token</th>
                                    <th>Status</th>
                                    <th>Reason</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($appointments as $apt): ?>
                                <tr>
                                    <td>#<?php echo $apt['id']; ?></td>
                                    <td><?php echo htmlspecialchars($apt['first_name'] . ' ' . $apt['last_name']); ?></td>
                                    <td>Dr. <?php echo htmlspecialchars($apt['doc_first_name'] . ' ' . $apt['doc_last_name']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($apt['appointment_date'])); ?></td>
                                    <td><?php echo date('h:i A', strtotime($apt['appointment_time'])); ?></td>
                                    <td><strong>#<?php echo $apt['token_number']; ?></strong></td>
                                    <td>
                                        <span class="badge badge-<?php 
                                            echo match($apt['status']) {
                                                'confirmed' => 'success',
                                                'pending' => 'warning',
                                                'cancelled' => 'danger',
                                                'completed' => 'info',
                                                'emergency' => 'danger',
                                                default => 'info'
                                            };
                                        ?>">
                                            <?php echo ucfirst($apt['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars(substr($apt['reason'], 0, 50)) . (strlen($apt['reason']) > 50 ? '...' : ''); ?></td>
                                    <td>
                                        <select onchange="window.location.href='appointments.php?status=' + this.value + '&appointment_id=<?php echo $apt['id']; ?>'" class="form-control" style="padding: 0.25rem; font-size: 0.875rem; width: auto;">
                                            <option value="">Update Status</option>
                                            <option value="pending">Pending</option>
                                            <option value="confirmed">Confirmed</option>
                                            <option value="completed">Completed</option>
                                            <option value="cancelled">Cancelled</option>
                                        </select>
                                        <a href="appointments.php?delete=<?php echo $apt['id']; ?>" class="btn btn-danger" style="padding: 0.25rem 0.5rem; font-size: 0.875rem; margin-top: 0.25rem;" onclick="return confirm('Are you sure you want to delete this appointment?');">Delete</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if (empty($appointments)): ?>
                        <p class="text-center" style="color: var(--text-gray); padding: 2rem;">No appointments found.</p>
                    <?php endif; ?>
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
