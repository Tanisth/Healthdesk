<?php
require_once '../config.php';
require_once '../includes/auth.php';

requireUser();

$db = Database::getInstance();
$patientId = getCurrentPatientId();
$message = '';
$messageType = '';

// Handle payment
if (isset($_GET['pay']) && is_numeric($_GET['pay'])) {
    $billId = $_GET['pay'];
    $bill = $db->fetchOne(
        "SELECT * FROM bills WHERE id = ? AND patient_id = ?",
        [$billId, $patientId]
    );
    
    if ($bill && $bill['status'] === 'pending') {
        $result = $db->update('bills',
            [
                'status' => 'paid',
                'paid_amount' => $bill['total_amount']
            ],
            'id = ?',
            [$billId]
        );
        if ($result !== false) {
            $message = 'Payment successful';
            $messageType = 'success';
        }
    }
}

// Get all bills
$bills = $db->fetchAll(
    "SELECT b.*, a.appointment_date 
     FROM bills b 
     LEFT JOIN appointments a ON b.appointment_id = a.id 
     WHERE b.patient_id = ? 
     ORDER BY b.created_at DESC",
    [$patientId]
);

// Calculate totals
$totalPending = 0;
$totalPaid = 0;
foreach ($bills as $bill) {
    if ($bill['status'] === 'pending') {
        $totalPending += $bill['total_amount'];
    } elseif ($bill['status'] === 'paid') {
        $totalPaid += $bill['paid_amount'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bills & Payments - HealthDesk</title>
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
                    <li><a href="bills.php" class="active">Bills & Payments</a></li>
                    <li><a href="medical-history.php">Medical History</a></li>
                    <li><a href="profile.php">My Profile</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </aside>

            <div class="main-content">
                <h2>Bills & Payments</h2>
                <p class="mb-4" style="color: var(--text-gray);">View and manage your medical bills and payments.</p>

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
                            <p>Total Paid</p>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">Billing History</div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Bill ID</th>
                                    <th>Date</th>
                                    <th>Consultation</th>
                                    <th>Medicine</th>
                                    <th>Other</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($bills as $bill): ?>
                                <tr>
                                    <td>#<?php echo $bill['id']; ?></td>
                                    <td><?php echo date('M d, Y', strtotime($bill['created_at'])); ?></td>
                                    <td>$<?php echo number_format($bill['consultation_fee'], 2); ?></td>
                                    <td>$<?php echo number_format($bill['medicine_fee'], 2); ?></td>
                                    <td>$<?php echo number_format($bill['other_fee'], 2); ?></td>
                                    <td><strong>$<?php echo number_format($bill['total_amount'], 2); ?></strong></td>
                                    <td>
                                        <span class="badge badge-<?php 
                                            echo $bill['status'] === 'paid' ? 'success' : 'warning';
                                        ?>">
                                            <?php echo ucfirst($bill['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($bill['status'] === 'pending'): ?>
                                            <a href="bills.php?pay=<?php echo $bill['id']; ?>" 
                                               class="btn btn-primary" 
                                               style="padding: 0.25rem 0.5rem; font-size: 0.875rem;"
                                               onclick="return confirm('Confirm payment of $<?php echo number_format($bill['total_amount'], 2); ?>?');">
                                                Pay Now
                                            </a>
                                        <?php else: ?>
                                            <span style="color: var(--text-gray);">Paid</span>
                                        <?php endif; ?>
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
