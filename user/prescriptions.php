<?php
require_once '../config.php';
require_once '../includes/auth.php';

requireUser();

$db = Database::getInstance();
$patientId = getCurrentPatientId();

// Get all prescriptions
$prescriptions = $db->fetchAll(
    "SELECT pr.*, d.first_name, d.last_name, d.specialization 
     FROM prescriptions pr 
     JOIN doctors d ON pr.doctor_id = d.id 
     WHERE pr.patient_id = ? 
     ORDER BY pr.created_at DESC",
    [$patientId]
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prescriptions - HealthDesk</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        @media print {
            body { background-color: white; }
            header, footer, .sidebar, .no-print { display: none !important; }
            .main-content { padding: 0; }
            .card { box-shadow: none; border: 1px solid #ddd; }
        }
    </style>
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
                    <li><a href="prescriptions.php" class="active">Prescriptions</a></li>
                    <li><a href="bills.php">Bills & Payments</a></li>
                    <li><a href="medical-history.php">Medical History</a></li>
                    <li><a href="profile.php">My Profile</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </aside>

            <div class="main-content">
                <h2>My Prescriptions</h2>
                <p class="mb-4" style="color: var(--text-gray);">View your medical prescriptions and treatment notes.</p>

                <div class="d-flex gap-2" style="flex-wrap: wrap;">
                    <?php foreach ($prescriptions as $rx): ?>
                        <div class="card" style="flex: 1; min-width: 300px;">
                            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem;">
                                <div>
                                    <h3 style="margin: 0;">Prescription #<?php echo $rx['id']; ?></h3>
                                    <p style="color: var(--text-gray); font-size: 0.875rem;">
                                        <?php echo date('M d, Y', strtotime($rx['created_at'])); ?>
                                    </p>
                                </div>
                                <button onclick="window.print()" class="btn btn-secondary no-print" style="padding: 0.25rem 0.5rem; font-size: 0.875rem;">🖨️ Print</button>
                            </div>
                            
                            <div style="background-color: var(--light-bg); padding: 1rem; border-radius: 0.375rem; margin-bottom: 1rem;">
                                <p style="margin: 0;"><strong>Doctor:</strong> Dr. <?php echo htmlspecialchars($rx['first_name'] . ' ' . $rx['last_name']); ?></p>
                                <p style="margin: 0.5rem 0;"><strong>Specialization:</strong> <?php echo htmlspecialchars($rx['specialization']); ?></p>
                            </div>
                            
                            <div style="margin-bottom: 1rem;">
                                <p style="font-weight: 500; margin-bottom: 0.5rem;">Diagnosis:</p>
                                <p style="color: var(--text-gray);"><?php echo htmlspecialchars($rx['diagnosis']); ?></p>
                            </div>
                            
                            <div style="margin-bottom: 1rem;">
                                <p style="font-weight: 500; margin-bottom: 0.5rem;">Medicines:</p>
                                <p style="color: var(--text-gray); white-space: pre-wrap;"><?php echo htmlspecialchars($rx['medicines']); ?></p>
                            </div>
                            
                            <div style="margin-bottom: 1rem;">
                                <p style="font-weight: 500; margin-bottom: 0.5rem;">Dosage:</p>
                                <p style="color: var(--text-gray);"><?php echo htmlspecialchars($rx['dosage']); ?></p>
                            </div>
                            
                            <div>
                                <p style="font-weight: 500; margin-bottom: 0.5rem;">Instructions:</p>
                                <p style="color: var(--text-gray);"><?php echo htmlspecialchars($rx['instructions']); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if (empty($prescriptions)): ?>
                    <div class="card text-center">
                        <p style="color: var(--text-gray); padding: 2rem;">No prescriptions found.</p>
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
