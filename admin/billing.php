<?php
require_once '../config.php';
require_once '../includes/auth.php';

requireAdmin();

$db = Database::getInstance();
$message = '';
$messageType = '';

// Handle add bill
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_bill'])) {
    $patientId = $_POST['patient_id'] ?? '';
    $appointmentId = $_POST['appointment_id'] ?? '';
    $consultationFee = $_POST['consultation_fee'] ?? 0;
    $medicineFee = $_POST['medicine_fee'] ?? 0;
    $otherFee = $_POST['other_fee'] ?? 0;
    $totalAmount = $consultationFee + $medicineFee + $otherFee;
    
    $result = $db->insert('bills', [
        'patient_id' => $patientId,
        'appointment_id' => $appointmentId ?: null,
        'consultation_fee' => $consultationFee,
        'medicine_fee' => $medicineFee,
        'other_fee' => $otherFee,
        'total_amount' => $totalAmount,
        'status' => 'pending',
        'paid_amount' => 0
    ]);
    
    if ($result) {
        $message = 'Bill created successfully';
        $messageType = 'success';
    }
}

// Handle payment
if (isset($_GET['pay']) && is_numeric($_GET['pay'])) {
    $billId = $_GET['pay'];
    $bill = $db->fetchOne("SELECT * FROM bills WHERE id = ?", [$billId]);
    
    if ($bill && $bill['status'] === 'pending') {
        $result = $db->update('bills',
            ['status' => 'paid', 'paid_amount' => $bill['total_amount']],
            'id = ?',
            [$billId]
        );
        if ($result !== false) {
            $message = 'Payment recorded successfully';
            $messageType = 'success';
        }
    }
}

// Handle delete bill
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $billId = $_GET['delete'];
    $result = $db->delete('bills', 'id = ?', [$billId]);
    if ($result !== false) {
        $message = 'Bill deleted successfully';
        $messageType = 'success';
    }
}

// Get patients for dropdown
$patients = $db->fetchAll("SELECT id, first_name, last_name FROM patients ORDER BY first_name ASC");

// Get bills
$bills = $db->fetchAll(
    "SELECT b.*, p.first_name, p.last_name, a.appointment_date 
     FROM bills b 
     JOIN patients p ON b.patient_id = p.id 
     LEFT JOIN appointments a ON b.appointment_id = a.id 
     ORDER BY b.created_at DESC"
);

// Calculate totals
$totalPending = 0;
$totalPaid = 0;
$totalRevenue = 0;
foreach ($bills as $bill) {
    if ($bill['status'] === 'pending') {
        $totalPending += $bill['total_amount'];
    } elseif ($bill['status'] === 'paid') {
        $totalPaid += $bill['paid_amount'];
    }
    $totalRevenue += $bill['paid_amount'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Billing Management - HealthDesk</title>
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
                    <li><a href="billing.php" class="active">Billing</a></li>
                    <li><a href="reports.php">Reports & Analytics</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </aside>

            <div class="main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Billing Management</h2>
                    <a href="billing.php?add=1" class="btn btn-primary">Create New Bill</a>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon orange">💳</div>
                        <div class="stat-info">
                            <h3>$<?php echo number_format($totalPending, 2); ?></h3>
                            <p>Pending Amount</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon green">✓</div>
                        <div class="stat-info">
                            <h3>$<?php echo number_format($totalPaid, 2); ?></h3>
                            <p>Total Collected</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon blue">💰</div>
                        <div class="stat-info">
                            <h3>$<?php echo number_format($totalRevenue, 2); ?></h3>
                            <p>Total Revenue</p>
                        </div>
                    </div>
                </div>

                <?php if (isset($_GET['add'])): ?>
                    <div class="card">
                        <div class="card-header">Create New Bill</div>
                        <form method="POST">
                            <div class="form-group">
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

                            <div class="d-flex gap-2">
                                <div class="form-group" style="flex: 1;">
                                    <label for="consultation_fee">Consultation Fee ($)</label>
                                    <input type="number" id="consultation_fee" name="consultation_fee" class="form-control" value="0" min="0" step="0.01">
                                </div>
                                <div class="form-group" style="flex: 1;">
                                    <label for="medicine_fee">Medicine Fee ($)</label>
                                    <input type="number" id="medicine_fee" name="medicine_fee" class="form-control" value="0" min="0" step="0.01">
                                </div>
                                <div class="form-group" style="flex: 1;">
                                    <label for="other_fee">Other Fee ($)</label>
                                    <input type="number" id="other_fee" name="other_fee" class="form-control" value="0" min="0" step="0.01">
                                </div>
                            </div>

                            <button type="submit" name="save_bill" class="btn btn-primary">Create Bill</button>
                            <a href="billing.php" class="btn btn-secondary">Cancel</a>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="card">
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Bill ID</th>
                                        <th>Patient</th>
                                        <th>Date</th>
                                        <th>Consultation</th>
                                        <th>Medicine</th>
                                        <th>Other</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($bills as $bill): ?>
                                    <tr>
                                        <td>#<?php echo $bill['id']; ?></td>
                                        <td><?php echo htmlspecialchars($bill['first_name'] . ' ' . $bill['last_name']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($bill['created_at'])); ?></td>
                                        <td>$<?php echo number_format($bill['consultation_fee'], 2); ?></td>
                                        <td>$<?php echo number_format($bill['medicine_fee'], 2); ?></td>
                                        <td>$<?php echo number_format($bill['other_fee'], 2); ?></td>
                                        <td><strong>$<?php echo number_format($bill['total_amount'], 2); ?></strong></td>
                                        <td>
                                            <span class="badge badge-<?php echo $bill['status'] === 'paid' ? 'success' : 'warning'; ?>">
                                                <?php echo ucfirst($bill['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($bill['status'] === 'pending'): ?>
                                                <a href="billing.php?pay=<?php echo $bill['id']; ?>" class="btn btn-primary" style="padding: 0.25rem 0.5rem; font-size: 0.875rem;" onclick="return confirm('Mark as paid?');">Mark Paid</a>
                                            <?php endif; ?>
                                            <a href="billing.php?delete=<?php echo $bill['id']; ?>" class="btn btn-danger" style="padding: 0.25rem 0.5rem; font-size: 0.875rem;" onclick="return confirm('Are you sure you want to delete this bill?');">Delete</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if (empty($bills)): ?>
                            <p class="text-center" style="color: var(--text-gray); padding: 2rem;">No bills found.</p>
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
