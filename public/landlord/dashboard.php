<?php
// public/landlord/dashboard.php
require_once '../../src/config/config.php';
require_once '../../src/config/database.php';
require_once '../../src/models/User.php';
require_once '../../src/models/Invoice.php';

// Check if user is landlord
if ($_SESSION['user_role'] != 'landlord') {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Get dashboard stats
$query = "SELECT 
    (SELECT COUNT(*) FROM units) as total_units,
    (SELECT COUNT(*) FROM units WHERE status = 'occupied') as occupied_units,
    (SELECT COUNT(*) FROM invoices WHERE status = 'paid' AND MONTH(due_date) = MONTH(CURRENT_DATE())) as paid_invoices,
    (SELECT COUNT(*) FROM invoices WHERE status = 'overdue') as overdue_invoices";

$stmt = $db->prepare($query);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get recent payments
$query = "SELECT p.*, u.name as tenant_name, un.unit_number 
          FROM payments p 
          JOIN invoices i ON p.invoice_id = i.id 
          JOIN tenants t ON i.tenant_id = t.id 
          JOIN users u ON t.user_id = u.id 
          JOIN units un ON i.unit_id = un.id 
          ORDER BY p.payment_date DESC 
          LIMIT 5";
$recent_payments = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - M~Keja</title>
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>M~Keja</h2>
                <p>Landlord Portal</p>
            </div>
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="dashboard.php" class="active">Dashboard</a></li>
                    <li><a href="properties.php">Properties</a></li>
                    <li><a href="tenants.php">Tenants</a></li>
                    <li><a href="invoices.php">Invoices</a></li>
                    <li><a href="payments.php">Payments</a></li>
                    <li><a href="reports.php">Reports</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>Dashboard</h1>
                <div class="user-menu">
                    <span>Welcome, <?php echo $_SESSION['user_name']; ?></span>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total_units']; ?></div>
                    <div class="stat-label">Total Units</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['occupied_units']; ?></div>
                    <div class="stat-label">Occupied Units</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['paid_invoices']; ?></div>
                    <div class="stat-label">Paid This Month</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['overdue_invoices']; ?></div>
                    <div class="stat-label">Overdue Invoices</div>
                </div>
            </div>

            <!-- Recent Payments -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Recent Payments</h3>
                </div>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tenant</th>
                            <th>Unit</th>
                            <th>Amount</th>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_payments as $payment): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($payment['tenant_name']); ?></td>
                            <td><?php echo htmlspecialchars($payment['unit_number']); ?></td>
                            <td>Ksh <?php echo number_format($payment['amount'], 2); ?></td>
                            <td><?php echo date('M j, Y', strtotime($payment['payment_date'])); ?></td>
                            <td><span class="badge badge-paid">Completed</span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>