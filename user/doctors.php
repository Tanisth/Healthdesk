<?php
require_once '../config.php';
require_once '../includes/auth.php';

requireUser();

$db = Database::getInstance();

// Get filters
$departmentFilter = $_GET['department'] ?? '';
$searchFilter = $_GET['search'] ?? '';

// Build query
$sql = "SELECT d.*, dep.name as department_name 
        FROM doctors d 
        LEFT JOIN departments dep ON d.department_id = dep.id 
        WHERE d.is_active = 1";
$params = [];

if ($departmentFilter) {
    $sql .= " AND d.department_id = ?";
    $params[] = $departmentFilter;
}

if ($searchFilter) {
    $sql .= " AND (d.first_name LIKE ? OR d.last_name LIKE ? OR d.specialization LIKE ?)";
    $searchParam = "%$searchFilter%";
    $params = array_merge($params, [$searchParam, $searchParam, $searchParam]);
}

$sql .= " ORDER BY d.first_name ASC";

$doctors = $db->fetchAll($sql, $params);

// Get departments for filter
$departments = $db->fetchAll("SELECT * FROM departments ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Doctors - HealthDesk</title>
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
                    <li><a href="doctors.php" class="active">Browse Doctors</a></li>
                    <li><a href="prescriptions.php">Prescriptions</a></li>
                    <li><a href="bills.php">Bills & Payments</a></li>
                    <li><a href="medical-history.php">Medical History</a></li>
                    <li><a href="profile.php">My Profile</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </aside>

            <div class="main-content">
                <h2>Browse Doctors</h2>
                <p class="mb-4" style="color: var(--text-gray);">Find and book appointments with our experienced doctors.</p>

                <div class="card">
                    <form method="GET" class="d-flex gap-2" style="flex-wrap: wrap;">
                        <div class="form-group" style="flex: 1; min-width: 200px; margin-bottom: 0;">
                            <input type="text" name="search" class="form-control" placeholder="Search by name or specialization..." value="<?php echo htmlspecialchars($searchFilter); ?>">
                        </div>
                        <div class="form-group" style="flex: 1; min-width: 200px; margin-bottom: 0;">
                            <select name="department" class="form-control">
                                <option value="">All Departments</option>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?php echo $dept['id']; ?>" <?php echo $departmentFilter == $dept['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($dept['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">Filter</button>
                        <a href="doctors.php" class="btn btn-secondary">Clear</a>
                    </form>
                </div>

                <div class="d-flex gap-2 mt-4" style="flex-wrap: wrap;">
                    <?php foreach ($doctors as $doctor): ?>
                        <div class="card" style="flex: 1; min-width: 300px;">
                            <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem;">
                                <div style="width: 60px; height: 60px; background-color: var(--primary-color); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem;">
                                    <?php echo strtoupper(substr($doctor['first_name'], 0, 1)); ?>
                                </div>
                                <div>
                                    <h3 style="margin: 0;">Dr. <?php echo htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']); ?></h3>
                                    <p style="color: var(--text-gray); margin: 0;"><?php echo htmlspecialchars($doctor['specialization']); ?></p>
                                </div>
                            </div>
                            
                            <p style="color: var(--text-gray); margin-bottom: 0.5rem;">
                                <strong>Department:</strong> <?php echo htmlspecialchars($doctor['department_name'] ?? 'N/A'); ?>
                            </p>
                            <p style="color: var(--text-gray); margin-bottom: 0.5rem;">
                                <strong>Qualification:</strong> <?php echo htmlspecialchars($doctor['qualification']); ?>
                            </p>
                            <p style="color: var(--text-gray); margin-bottom: 0.5rem;">
                                <strong>Experience:</strong> <?php echo $doctor['experience_years']; ?> years
                            </p>
                            <p style="color: var(--text-gray); margin-bottom: 0.5rem;">
                                <strong>Consultation Fee:</strong> $<?php echo number_format($doctor['consultation_fee'], 2); ?>
                            </p>
                            <p style="color: var(--text-gray); margin-bottom: 1rem;">
                                <strong>Availability:</strong> <?php echo htmlspecialchars($doctor['available_days']); ?>
                            </p>
                            <p style="color: var(--text-gray); margin-bottom: 1rem;">
                                <strong>Hours:</strong> <?php echo htmlspecialchars($doctor['consultation_hours']); ?>
                            </p>
                            
                            <a href="book-appointment.php?doctor_id=<?php echo $doctor['id']; ?>" class="btn btn-primary" style="width: 100%;">Book Appointment</a>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if (empty($doctors)): ?>
                    <div class="card mt-4 text-center">
                        <p style="color: var(--text-gray); padding: 2rem;">No doctors found matching your criteria.</p>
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
