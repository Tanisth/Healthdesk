<?php
require_once '../config.php';
require_once '../includes/auth.php';

requireAdmin();

$db = Database::getInstance();

// Get statistics
$totalPatients = $db->fetchOne("SELECT COUNT(*) as count FROM patients")['count'];
$totalDoctors = $db->fetchOne("SELECT COUNT(*) as count FROM doctors WHERE is_active = 1")['count'];
$totalStaff = $db->fetchOne("SELECT COUNT(*) as count FROM staff WHERE is_active = 1")['count'];
$totalAppointments = $db->fetchOne("SELECT COUNT(*) as count FROM appointments WHERE appointment_date >= CURDATE()")['count'];
$totalDepartments = $db->fetchOne("SELECT COUNT(*) as count FROM departments")['count'];

$pendingAppointments = $db->fetchOne("SELECT COUNT(*) as count FROM appointments WHERE status = 'pending'")['count'];
$emergencyAppointments = $db->fetchOne("SELECT COUNT(*) as count FROM appointments WHERE status = 'emergency'")['count'];
$totalRevenue = $db->fetchOne("SELECT COALESCE(SUM(paid_amount), 0) as total FROM bills WHERE status = 'paid'")['total'];

// Get recent appointments
$recentAppointments = $db->fetchAll(
    "SELECT a.*, p.first_name, p.last_name, d.first_name as doc_first_name, d.last_name as doc_last_name 
     FROM appointments a 
     JOIN patients p ON a.patient_id = p.id 
     JOIN doctors d ON a.doctor_id = d.id 
     ORDER BY a.created_at DESC LIMIT 5"
);

// Get recent patients
$recentPatients = $db->fetchAll(
    "SELECT * FROM patients ORDER BY created_at DESC LIMIT 5"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - HealthDesk</title>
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
                    <li><a href="dashboard.php" class="active">Dashboard</a></li>
                    <li><a href="patients.php">Patient Management</a></li>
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
                <h2>Admin Dashboard</h2>
                <p class="mb-4" style="color: var(--text-gray);">Overview of hospital operations and statistics.</p>

                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon blue">👥</div>
                        <div class="stat-info">
                            <h3><?php echo $totalPatients; ?></h3>
                            <p>Total Patients</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon green">👨‍⚕️</div>
                        <div class="stat-info">
                            <h3><?php echo $totalDoctors; ?></h3>
                            <p>Active Doctors</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon orange">📅</div>
                        <div class="stat-info">
                            <h3><?php echo $totalAppointments; ?></h3>
                            <p>Upcoming Appointments</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon red">💰</div>
                        <div class="stat-info">
                            <h3>$<?php echo number_format($totalRevenue, 2); ?></h3>
                            <p>Total Revenue</p>
                        </div>
                    </div>
                </div>

                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon blue">👨‍💼</div>
                        <div class="stat-info">
                            <h3><?php echo $totalStaff; ?></h3>
                            <p>Total Staff</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon green">🏥</div>
                        <div class="stat-info">
                            <h3><?php echo $totalDepartments; ?></h3>
                            <p>Departments</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon orange">⏳</div>
                        <div class="stat-info">
                            <h3><?php echo $pendingAppointments; ?></h3>
                            <p>Pending Appointments</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon red">🚨</div>
                        <div class="stat-info">
                            <h3><?php echo $emergencyAppointments; ?></h3>
                            <p>Emergency Cases</p>
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2" style="flex-wrap: wrap;">
                    <div class="card" style="flex: 1; min-width: 400px;">
                        <div class="card-header">Recent Appointments</div>
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Patient</th>
                                        <th>Doctor</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentAppointments as $apt): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($apt['first_name'] . ' ' . $apt['last_name']); ?></td>
                                        <td>Dr. <?php echo htmlspecialchars($apt['doc_first_name'] . ' ' . $apt['doc_last_name']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($apt['appointment_date'])); ?></td>
                                        <td><span class="badge badge-<?php 
                                            echo match($apt['status']) {
                                                'confirmed' => 'success',
                                                'pending' => 'warning',
                                                'cancelled' => 'danger',
                                                'completed' => 'info',
                                                'emergency' => 'danger',
                                                default => 'info'
                                            };
                                        ?>"><?php echo ucfirst($apt['status']); ?></span></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <a href="appointments.php" class="btn btn-outline" style="color: var(--primary-color); border-color: var(--primary-color); margin-top: 1rem;">View All Appointments</a>
                    </div>

                    <div class="card" style="flex: 1; min-width: 400px;">
                        <div class="card-header">Recent Patients</div>
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Phone</th>
                                        <th>Registered</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentPatients as $patient): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($patient['phone']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($patient['created_at'])); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <a href="patients.php" class="btn btn-outline" style="color: var(--primary-color); border-color: var(--primary-color); margin-top: 1rem;">View All Patients</a>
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
