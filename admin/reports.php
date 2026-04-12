<?php
require_once '../config.php';
require_once '../includes/auth.php';

requireAdmin();

$db = Database::getInstance();

// Get statistics for reports
$totalPatients = $db->fetchOne("SELECT COUNT(*) as count FROM patients")['count'];
$totalDoctors = $db->fetchOne("SELECT COUNT(*) as count FROM doctors WHERE is_active = 1")['count'];
$totalStaff = $db->fetchOne("SELECT COUNT(*) as count FROM staff WHERE is_active = 1")['count'];
$totalAppointments = $db->fetchOne("SELECT COUNT(*) as count FROM appointments")['count'];
$totalDepartments = $db->fetchOne("SELECT COUNT(*) as count FROM departments")['count'];

// Appointment statistics
$pendingAppointments = $db->fetchOne("SELECT COUNT(*) as count FROM appointments WHERE status = 'pending'")['count'];
$confirmedAppointments = $db->fetchOne("SELECT COUNT(*) as count FROM appointments WHERE status = 'confirmed'")['count'];
$completedAppointments = $db->fetchOne("SELECT COUNT(*) as count FROM appointments WHERE status = 'completed'")['count'];
$cancelledAppointments = $db->fetchOne("SELECT COUNT(*) as count FROM appointments WHERE status = 'cancelled'")['count'];
$emergencyAppointments = $db->fetchOne("SELECT COUNT(*) as count FROM appointments WHERE status = 'emergency'")['count'];

// Revenue statistics
$totalRevenue = $db->fetchOne("SELECT COALESCE(SUM(paid_amount), 0) as total FROM bills WHERE status = 'paid'")['total'];
$pendingRevenue = $db->fetchOne("SELECT COALESCE(SUM(total_amount), 0) as total FROM bills WHERE status = 'pending'")['total'];

// Monthly revenue (current month)
$currentMonthRevenue = $db->fetchOne(
    "SELECT COALESCE(SUM(paid_amount), 0) as total FROM bills WHERE status = 'paid' AND MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())"
)['total'];

// Top doctors by appointments
$topDoctors = $db->fetchAll(
    "SELECT d.first_name, d.last_name, d.specialization, COUNT(a.id) as appointment_count 
     FROM doctors d 
     LEFT JOIN appointments a ON d.id = a.doctor_id 
     WHERE d.is_active = 1 
     GROUP BY d.id 
     ORDER BY appointment_count DESC 
     LIMIT 5"
);

// Recent patient registrations
$recentRegistrations = $db->fetchAll(
    "SELECT * FROM patients ORDER BY created_at DESC LIMIT 10"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics - HealthDesk</title>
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
                    <li><a href="prescriptions.php">Prescriptions</a></li>
                    <li><a href="billing.php">Billing</a></li>
                    <li><a href="reports.php" class="active">Reports & Analytics</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </aside>

            <div class="main-content">
                <h2>Reports & Analytics</h2>
                <p class="mb-4" style="color: var(--text-gray);">Comprehensive statistics and insights for hospital operations.</p>

                <!-- Patient Statistics -->
                <div class="card mb-4">
                    <div class="card-header">Patient Statistics</div>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon blue">👥</div>
                            <div class="stat-info">
                                <h3><?php echo $totalPatients; ?></h3>
                                <p>Total Patients</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon green">📈</div>
                            <div class="stat-info">
                                <h3><?php echo count($recentRegistrations); ?></h3>
                                <p>New This Month</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Appointment Statistics -->
                <div class="card mb-4">
                    <div class="card-header">Appointment Statistics</div>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon blue">📅</div>
                            <div class="stat-info">
                                <h3><?php echo $totalAppointments; ?></h3>
                                <p>Total Appointments</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon orange">⏳</div>
                            <div class="stat-info">
                                <h3><?php echo $pendingAppointments; ?></h3>
                                <p>Pending</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon green">✓</div>
                            <div class="stat-info">
                                <h3><?php echo $confirmedAppointments; ?></h3>
                                <p>Confirmed</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon info">✅</div>
                            <div class="stat-info">
                                <h3><?php echo $completedAppointments; ?></h3>
                                <p>Completed</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon red">❌</div>
                            <div class="stat-info">
                                <h3><?php echo $cancelledAppointments; ?></h3>
                                <p>Cancelled</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon danger">🚨</div>
                            <div class="stat-info">
                                <h3><?php echo $emergencyAppointments; ?></h3>
                                <p>Emergency</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Revenue Statistics -->
                <div class="card mb-4">
                    <div class="card-header">Revenue Statistics</div>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon green">💰</div>
                            <div class="stat-info">
                                <h3>$<?php echo number_format($totalRevenue, 2); ?></h3>
                                <p>Total Revenue</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon orange">💳</div>
                            <div class="stat-info">
                                <h3>$<?php echo number_format($pendingRevenue, 2); ?></h3>
                                <p>Pending Revenue</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon blue">📊</div>
                            <div class="stat-info">
                                <h3>$<?php echo number_format($currentMonthRevenue, 2); ?></h3>
                                <p>This Month</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Staff & Department Statistics -->
                <div class="card mb-4">
                    <div class="card-header">Staff & Department Statistics</div>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon blue">👨‍⚕️</div>
                            <div class="stat-info">
                                <h3><?php echo $totalDoctors; ?></h3>
                                <p>Active Doctors</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon green">👨‍💼</div>
                            <div class="stat-info">
                                <h3><?php echo $totalStaff; ?></h3>
                                <p>Active Staff</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon orange">🏥</div>
                            <div class="stat-info">
                                <h3><?php echo $totalDepartments; ?></h3>
                                <p>Departments</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Top Doctors -->
                <div class="card mb-4">
                    <div class="card-header">Top Doctors by Appointments</div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Doctor</th>
                                    <th>Specialization</th>
                                    <th>Total Appointments</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($topDoctors as $doctor): ?>
                                <tr>
                                    <td>Dr. <?php echo htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($doctor['specialization']); ?></td>
                                    <td><strong><?php echo $doctor['appointment_count']; ?></strong></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Recent Registrations -->
                <div class="card">
                    <div class="card-header">Recent Patient Registrations</div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Phone</th>
                                    <th>Gender</th>
                                    <th>Registration Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentRegistrations as $patient): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($patient['phone']); ?></td>
                                    <td><?php echo ucfirst($patient['gender']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($patient['created_at'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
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
