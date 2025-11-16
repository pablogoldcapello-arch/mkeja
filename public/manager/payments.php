<?php
// public/manager/payments.php
require_once '../../src/config/config.php';
require_once '../../src/config/database.php';

if ($_SESSION['user_role'] != 'manager') {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Get all payments with details
$query = "SELECT p.*, i.amount_due, u.name as tenant_name, un.unit_number, 
          prop.name as property_name, p.status as payment_status
          FROM payments p
          JOIN invoices i ON p.invoice_id = i.id
          JOIN tenants t ON i.tenant_id = t.id
          JOIN users u ON t.user_id = u.id
          JOIN units un ON i.unit_id = un.id
          JOIN properties prop ON un.property_id = prop.id
          ORDER BY p.payment_date DESC";
$payments = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);

// Calculate payment statistics
$stats_query = "SELECT 
    COUNT(*) as total_payments,
    SUM(amount) as total_amount,
    AVG(amount) as average_amount,
    COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_payments
    FROM payments";
$stats = $db->query($stats_query)->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments - M~Keja</title>
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>M~Keja</h2>
                <p>Manager Portal</p>
            </div>
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="properties.php">Properties</a></li>
                    <li><a href="units.php">Units</a></li>
                    <li><a href="tenants.php">Tenants</a></li>
                    <li><a href="invoices.php">Invoices</a></li>
                    <li><a href="payments.php" class="active">Payments</a></li>
                    <li><a href="reports.php">Reports</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>Payments Management</h1>
                <div class="user-menu">
                    <span>Total Collected: Ksh <?php echo number_format($stats['total_amount'] ?? 0, 2); ?></span>
                </div>
            </div>

            <!-- Payment Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total_payments'] ?? 0; ?></div>
                    <div class="stat-label">Total Payments</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['completed_payments'] ?? 0; ?></div>
                    <div class="stat-label">Completed</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">Ksh <?php echo number_format($stats['total_amount'] ?? 0, 2); ?></div>
                    <div class="stat-label">Total Amount</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">Ksh <?php echo number_format($stats['average_amount'] ?? 0, 2); ?></div>
                    <div class="stat-label">Average Payment</div>
                </div>
            </div>

            <!-- Payments Table -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Payment History</h3>
                    <div class="filter-options">
                        <select id="paymentFilter" onchange="filterPayments()">
                            <option value="">All Status</option>
                            <option value="completed">Completed</option>
                            <option value="pending">Pending</option>
                            <option value="failed">Failed</option>
                        </select>
                    </div>
                </div>
                <table class="table" id="paymentsTable">
                    <thead>
                        <tr>
                            <th>Payment ID</th>
                            <th>Tenant</th>
                            <th>Property & Unit</th>
                            <th>Amount</th>
                            <th>Invoice Amount</th>
                            <th>Payment Date</th>
                            <th>Transaction Ref</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payments as $payment): ?>
                        <tr data-status="<?php echo $payment['payment_status']; ?>">
                            <td>#PMT-<?php echo str_pad($payment['id'], 4, '0', STR_PAD_LEFT); ?></td>
                            <td><?php echo htmlspecialchars($payment['tenant_name']); ?></td>
                            <td>
                                <div><?php echo htmlspecialchars($payment['property_name']); ?></div>
                                <div class="text-muted"><?php echo htmlspecialchars($payment['unit_number']); ?></div>
                            </td>
                            <td>Ksh <?php echo number_format($payment['amount'], 2); ?></td>
                            <td>Ksh <?php echo number_format($payment['amount_due'], 2); ?></td>
                            <td><?php echo date('M j, Y g:i A', strtotime($payment['payment_date'])); ?></td>
                            <td><?php echo $payment['transaction_ref'] ?: 'N/A'; ?></td>
                            <td>
                                <span class="badge badge-<?php echo $payment['payment_status'] == 'completed' ? 'paid' : 'pending'; ?>">
                                    <?php echo ucfirst($payment['payment_status']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="receipts.php?payment_id=<?php echo $payment['id']; ?>" class="btn btn-primary btn-sm">Receipt</a>
                                <?php if ($payment['payment_status'] == 'pending'): ?>
                                <a href="payments.php?action=confirm&id=<?php echo $payment['id']; ?>" class="btn btn-success btn-sm">Confirm</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="../js/manager.js"></script>
    <script>
    function filterPayments() {
        const statusFilter = document.getElementById('paymentFilter').value;
        const rows = document.querySelectorAll('#paymentsTable tbody tr');
        
        rows.forEach(row => {
            if (!statusFilter || row.getAttribute('data-status') === statusFilter) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }
    </script>
</body>
</html>