<?php
require_once '../config.php';
require_once '../includes/auth.php';

requireUser();

$db = Database::getInstance();
$patientId = getCurrentPatientId();
$message = '';
$messageType = '';

// Get selected doctor
$selectedDoctorId = $_GET['doctor_id'] ?? '';
$selectedDoctor = null;

if ($selectedDoctorId) {
    $selectedDoctor = $db->fetchOne(
        "SELECT d.*, dep.name as department_name 
         FROM doctors d 
         LEFT JOIN departments dep ON d.department_id = dep.id 
         WHERE d.id = ? AND d.is_active = 1",
        [$selectedDoctorId]
    );
}

// Handle appointment booking
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $doctorId = $_POST['doctor_id'] ?? '';
    $appointmentDate = $_POST['appointment_date'] ?? '';
    $appointmentTime = $_POST['appointment_time'] ?? '';
    $reason = trim($_POST['reason'] ?? '');
    $isEmergency = isset($_POST['is_emergency']) ? 1 : 0;
    
    if (!$doctorId || !$appointmentDate || !$appointmentTime) {
        $message = 'Please fill in all required fields';
        $messageType = 'danger';
    } else {
        // Get today's token number for this doctor and date
        $tokenResult = $db->fetchOne(
            "SELECT COALESCE(MAX(token_number), 0) as max_token 
             FROM appointments 
             WHERE doctor_id = ? AND appointment_date = ?",
            [$doctorId, $appointmentDate]
        );
        $tokenNumber = $tokenResult['max_token'] + 1;
        
        $status = $isEmergency ? 'emergency' : 'pending';
        
        $appointmentId = $db->insert('appointments', [
            'patient_id' => $patientId,
            'doctor_id' => $doctorId,
            'appointment_date' => $appointmentDate,
            'appointment_time' => $appointmentTime,
            'status' => $status,
            'reason' => $reason,
            'token_number' => $tokenNumber
        ]);
        
        if ($appointmentId) {
            $message = 'Appointment booked successfully! Your token number is ' . $tokenNumber;
            $messageType = 'success';
        } else {
            $message = 'Failed to book appointment';
            $messageType = 'danger';
        }
    }
}

// Get all doctors for selection
$doctors = $db->fetchAll(
    "SELECT d.*, dep.name as department_name 
     FROM doctors d 
     LEFT JOIN departments dep ON d.department_id = dep.id 
     WHERE d.is_active = 1 
     ORDER BY d.first_name ASC"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment - HealthDesk</title>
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
                    <li><a href="book-appointment.php" class="active">Book Appointment</a></li>
                    <li><a href="doctors.php">Browse Doctors</a></li>
                    <li><a href="prescriptions.php">Prescriptions</a></li>
                    <li><a href="bills.php">Bills & Payments</a></li>
                    <li><a href="medical-history.php">Medical History</a></li>
                    <li><a href="profile.php">My Profile</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </aside>

            <div class="main-content">
                <h2>Book Appointment</h2>
                <p class="mb-4" style="color: var(--text-gray);">Schedule an appointment with our doctors.</p>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?>">
                        <?php echo htmlspecialchars($message); ?>
                        <?php if ($messageType === 'success'): ?>
                            <a href="appointments.php" class="btn btn-primary" style="margin-left: 1rem;">View Appointments</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-header">Book New Appointment</div>
                    <form method="POST">
                        <div class="form-group">
                            <label for="doctor_id">Select Doctor</label>
                            <select id="doctor_id" name="doctor_id" class="form-control" required>
                                <option value="">Choose a doctor...</option>
                                <?php foreach ($doctors as $doctor): ?>
                                    <option value="<?php echo $doctor['id']; ?>" 
                                            data-fee="<?php echo $doctor['consultation_fee']; ?>"
                                            data-availability="<?php echo htmlspecialchars($doctor['available_days']); ?>"
                                            data-hours="<?php echo htmlspecialchars($doctor['consultation_hours']); ?>"
                                            <?php echo $selectedDoctorId == $doctor['id'] ? 'selected' : ''; ?>>
                                        Dr. <?php echo htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']); ?> - 
                                        <?php echo htmlspecialchars($doctor['specialization']); ?> - 
                                        <?php echo htmlspecialchars($doctor['department_name'] ?? 'General'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div id="doctor-info" class="card" style="background-color: var(--light-bg); margin-bottom: 1rem; display: none;">
                            <p><strong>Consultation Fee:</strong> $<span id="fee-display">0.00</span></p>
                            <p><strong>Available Days:</strong> <span id="availability-display"></span></p>
                            <p><strong>Consultation Hours:</strong> <span id="hours-display"></span></p>
                        </div>

                        <div class="d-flex gap-2">
                            <div class="form-group" style="flex: 1;">
                                <label for="appointment_date">Appointment Date</label>
                                <input type="date" id="appointment_date" name="appointment_date" class="form-control" required min="<?php echo date('Y-m-d'); ?>">
                            </div>
                            <div class="form-group" style="flex: 1;">
                                <label for="appointment_time">Appointment Time</label>
                                <input type="time" id="appointment_time" name="appointment_time" class="form-control" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="reason">Reason for Visit</label>
                            <textarea id="reason" name="reason" class="form-control" rows="3" placeholder="Describe your symptoms or reason for consultation..."></textarea>
                        </div>

                        <div class="form-group">
                            <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                                <input type="checkbox" name="is_emergency" id="is_emergency">
                                <span>Mark as Emergency (Priority Handling)</span>
                            </label>
                        </div>

                        <button type="submit" class="btn btn-primary">Book Appointment</button>
                        <a href="doctors.php" class="btn btn-secondary">Browse Doctors</a>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2026 HealthDesk. All rights reserved.</p>
        </div>
    </footer>

    <script>
        document.getElementById('doctor_id').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const doctorInfo = document.getElementById('doctor-info');
            
            if (this.value) {
                document.getElementById('fee-display').textContent = selectedOption.dataset.fee;
                document.getElementById('availability-display').textContent = selectedOption.dataset.availability;
                document.getElementById('hours-display').textContent = selectedOption.dataset.hours;
                doctorInfo.style.display = 'block';
            } else {
                doctorInfo.style.display = 'none';
            }
        });

        // Initialize doctor info if a doctor is pre-selected
        if (document.getElementById('doctor_id').value) {
            document.getElementById('doctor_id').dispatchEvent(new Event('change'));
        }
    </script>
</body>
</html>
