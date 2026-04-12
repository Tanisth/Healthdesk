<?php
require_once '../config.php';
require_once '../includes/auth.php';

requireUser();

$db = Database::getInstance();
$patientId = getCurrentPatientId();

// Get patient info
$patient = $db->fetchOne(
    "SELECT p.*, u.email FROM patients p JOIN users u ON p.user_id = u.id WHERE p.id = ?",
    [$patientId]
);

// Get upcoming appointments
$upcomingAppointments = $db->fetchAll(
    "SELECT a.*, d.first_name, d.last_name, d.specialization 
     FROM appointments a 
     JOIN doctors d ON a.doctor_id = d.id 
     WHERE a.patient_id = ? AND a.appointment_date >= CURDATE() AND a.status != 'cancelled'
     ORDER BY a.appointment_date ASC, a.appointment_time ASC LIMIT 5",
    [$patientId]
);

// Get recent prescriptions
$recentPrescriptions = $db->fetchAll(
    "SELECT pr.*, d.first_name, d.last_name 
     FROM prescriptions pr 
     JOIN doctors d ON pr.doctor_id = d.id 
     WHERE pr.patient_id = ? 
     ORDER BY pr.created_at DESC LIMIT 3",
    [$patientId]
);

// Get pending bills
$pendingBills = $db->fetchAll(
    "SELECT * FROM bills WHERE patient_id = ? AND status = 'pending' ORDER BY created_at DESC",
    [$patientId]
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Dashboard - HealthDesk</title>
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
                    <li><a href="dashboard.php" class="active">Dashboard</a></li>
                    <li><a href="appointments.php">My Appointments</a></li>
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
                <h2>Patient Dashboard</h2>
                <p class="mb-4" style="color: var(--text-gray);">Welcome back! Here's an overview of your healthcare journey.</p>

                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon blue">📅</div>
                        <div class="stat-info">
                            <h3><?php echo count($upcomingAppointments); ?></h3>
                            <p>Upcoming Appointments</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon green">💊</div>
                        <div class="stat-info">
                            <h3><?php echo count($recentPrescriptions); ?></h3>
                            <p>Recent Prescriptions</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon orange">💳</div>
                        <div class="stat-info">
                            <h3><?php echo count($pendingBills); ?></h3>
                            <p>Pending Bills</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon red">🏥</div>
                        <div class="stat-info">
                            <h3>Active</h3>
                            <p>Account Status</p>
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2" style="flex-wrap: wrap;">
                    <div class="card" style="flex: 1; min-width: 300px;">
                        <div class="card-header">Upcoming Appointments</div>
                        <?php if ($upcomingAppointments): ?>
                            <div class="table-responsive">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Doctor</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($upcomingAppointments as $apt): ?>
                                        <tr>
                                            <td><?php echo date('M d, Y', strtotime($apt['appointment_date'])); ?> at <?php echo date('h:i A', strtotime($apt['appointment_time'])); ?></td>
                                            <td>Dr. <?php echo htmlspecialchars($apt['first_name'] . ' ' . $apt['last_name']); ?></td>
                                            <td><span class="badge badge-<?php echo $apt['status'] === 'confirmed' ? 'success' : 'warning'; ?>"><?php echo ucfirst($apt['status']); ?></span></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <a href="appointments.php" class="btn btn-outline" style="color: var(--primary-color); border-color: var(--primary-color); margin-top: 1rem;">View All Appointments</a>
                        <?php else: ?>
                            <p class="text-center" style="color: var(--text-gray); padding: 2rem;">No upcoming appointments</p>
                            <a href="book-appointment.php" class="btn btn-primary" style="margin-top: 1rem;">Book an Appointment</a>
                        <?php endif; ?>
                    </div>

                    <div class="card" style="flex: 1; min-width: 300px;">
                        <div class="card-header">Recent Prescriptions</div>
                        <?php if ($recentPrescriptions): ?>
                            <?php foreach ($recentPrescriptions as $rx): ?>
                                <div style="padding: 1rem 0; border-bottom: 1px solid var(--border-color);">
                                    <p style="font-weight: 500;">Dr. <?php echo htmlspecialchars($rx['first_name'] . ' ' . $rx['last_name']); ?></p>
                                    <p style="color: var(--text-gray); font-size: 0.875rem;"><?php echo date('M d, Y', strtotime($rx['created_at'])); ?></p>
                                    <p style="margin-top: 0.5rem;"><?php echo htmlspecialchars(substr($rx['diagnosis'], 0, 100)) . '...'; ?></p>
                                </div>
                            <?php endforeach; ?>
                            <a href="prescriptions.php" class="btn btn-outline" style="color: var(--primary-color); border-color: var(--primary-color); margin-top: 1rem;">View All Prescriptions</a>
                        <?php else: ?>
                            <p class="text-center" style="color: var(--text-gray); padding: 2rem;">No prescriptions yet</p>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($pendingBills): ?>
                <div class="card mt-4">
                    <div class="card-header">Pending Bills</div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Bill ID</th>
                                    <th>Date</th>
                                    <th>Total Amount</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pendingBills as $bill): ?>
                                <tr>
                                    <td>#<?php echo $bill['id']; ?></td>
                                    <td><?php echo date('M d, Y', strtotime($bill['created_at'])); ?></td>
                                    <td>$<?php echo number_format($bill['total_amount'], 2); ?></td>
                                    <td><span class="badge badge-warning">Pending</span></td>
                                    <td><a href="bills.php" class="btn btn-primary" style="padding: 0.25rem 0.75rem; font-size: 0.875rem;">Pay Now</a></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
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
