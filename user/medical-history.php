<?php
require_once '../config.php';
require_once '../includes/auth.php';

requireUser();

$db = Database::getInstance();
$patientId = getCurrentPatientId();

// Get medical history
$medicalHistory = $db->fetchAll(
    "SELECT mh.*, d.first_name, d.last_name, d.specialization 
     FROM medical_history mh 
     LEFT JOIN doctors d ON mh.doctor_id = d.id 
     WHERE mh.patient_id = ? 
     ORDER BY mh.visit_date DESC",
    [$patientId]
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medical History - HealthDesk</title>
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
                    <li><a href="appointments.php">My Appointments</a></li>
                    <li><a href="book-appointment.php">Book Appointment</a></li>
                    <li><a href="doctors.php">Browse Doctors</a></li>
                    <li><a href="prescriptions.php">Prescriptions</a></li>
                    <li><a href="bills.php">Bills & Payments</a></li>
                    <li><a href="medical-history.php" class="active">Medical History</a></li>
                    <li><a href="profile.php">My Profile</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </aside>

            <div class="main-content">
                <h2>Medical History</h2>
                <p class="mb-4" style="color: var(--text-gray);">View your past visits, diagnoses, and treatments.</p>

                <div class="card">
                    <?php if ($medicalHistory): ?>
                        <?php foreach ($medicalHistory as $history): ?>
                            <div style="padding: 1.5rem; border-bottom: 1px solid var(--border-color);">
                                <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem;">
                                    <div>
                                        <h3 style="margin: 0;">Visit on <?php echo date('M d, Y', strtotime($history['visit_date'])); ?></h3>
                                        <?php if ($history['first_name']): ?>
                                            <p style="color: var(--text-gray); margin: 0.5rem 0;">
                                                Attended by: Dr. <?php echo htmlspecialchars($history['first_name'] . ' ' . $history['last_name']); ?>
                                                (<?php echo htmlspecialchars($history['specialization']); ?>)
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                    <span class="badge badge-info">Record #<?php echo $history['id']; ?></span>
                                </div>
                                
                                <div style="margin-bottom: 1rem;">
                                    <p style="font-weight: 500; margin-bottom: 0.5rem;">Diagnosis:</p>
                                    <p style="color: var(--text-gray);"><?php echo htmlspecialchars($history['diagnosis'] ?: 'Not recorded'); ?></p>
                                </div>
                                
                                <div style="margin-bottom: 1rem;">
                                    <p style="font-weight: 500; margin-bottom: 0.5rem;">Treatment:</p>
                                    <p style="color: var(--text-gray);"><?php echo htmlspecialchars($history['treatment'] ?: 'Not recorded'); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-center" style="color: var(--text-gray); padding: 2rem;">No medical history records found.</p>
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
