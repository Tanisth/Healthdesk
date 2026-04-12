<?php
require_once '../config.php';
require_once '../includes/auth.php';

requireUser();

$db = Database::getInstance();
$patientId = getCurrentPatientId();
$message = '';
$messageType = '';

// Handle appointment cancellation
if (isset($_GET['cancel']) && is_numeric($_GET['cancel'])) {
    $appointmentId = $_GET['cancel'];
    $appointment = $db->fetchOne(
        "SELECT * FROM appointments WHERE id = ? AND patient_id = ? AND appointment_date >= CURDATE()",
        [$appointmentId, $patientId]
    );
    
    if ($appointment && $appointment['status'] !== 'cancelled') {
        $result = $db->update('appointments',
            ['status' => 'cancelled'],
            'id = ?',
            [$appointmentId]
        );
        if ($result !== false) {
            $message = 'Appointment cancelled successfully';
            $messageType = 'success';
        }
    }
}

// Get all appointments
$appointments = $db->fetchAll(
    "SELECT a.*, d.first_name, d.last_name, d.specialization 
     FROM appointments a 
     JOIN doctors d ON a.doctor_id = d.id 
     WHERE a.patient_id = ? 
     ORDER BY a.appointment_date DESC, a.appointment_time DESC",
    [$patientId]
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Appointments - HealthDesk</title>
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
                    <h3 style="color: white; margin-bottom: 1rem;">Patient Menu</h3>
                </div>
                
                <ul class="sidebar-menu">
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="appointments.php" class="active">My Appointments</a></li>
                    <li><a href="book-appointment.php">Book Appointment</a></li>
                    <li><a href="doctors.php">Browse Doctors</a></li>
                    <li><a href="prescriptions.php">Prescriptions</a></li>
                    <li><a href="bills.php">Bills & Payments</a></li>
                    <li><a href="medical-history.php">Medical History</a></li>
                    <li><a href="profile.php">My Profile</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </aside>

            <div class="main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>My Appointments</h2>
                    <a href="book-appointment.php" class="btn btn-primary">Book New Appointment</a>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <div class="card">
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Doctor</th>
                                    <th>Specialization</th>
                                    <th>Token</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($appointments as $apt): ?>
                                <tr>
                                    <td><?php echo date('M d, Y', strtotime($apt['appointment_date'])); ?></td>
                                    <td><?php echo date('h:i A', strtotime($apt['appointment_time'])); ?></td>
                                    <td>Dr. <?php echo htmlspecialchars($apt['first_name'] . ' ' . $apt['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($apt['specialization']); ?></td>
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
                                    <td>
                                        <?php if ($apt['status'] !== 'cancelled' && $apt['appointment_date'] >= date('Y-m-d')): ?>
                                            <a href="appointments.php?cancel=<?php echo $apt['id']; ?>" 
                                               class="btn btn-danger" 
                                               style="padding: 0.25rem 0.5rem; font-size: 0.875rem;"
                                               onclick="return confirm('Are you sure you want to cancel this appointment?');">
                                                Cancel
                                            </a>
                                        <?php else: ?>
                                            <span style="color: var(--text-gray);">-</span>
                                        <?php endif; ?>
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
