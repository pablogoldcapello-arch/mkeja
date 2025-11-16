<?php
// public/landlord/payments.php
require_once '../../src/config/config.php';
require_once '../../src/config/database.php';

if ($_SESSION['user_role'] != 'landlord') {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();
$landlord_id = $_SESSION['user_id'];

// Get landlord's payments with details
$query = "SELECT p.*, i.amount_due, u.name as tenant_name, un.unit_number, 
          prop.name as property_name, p.status as payment_status,
          p.payment_date as paid_date
          FROM payments p
          JOIN invoices i ON p.invoice_id = i.id
          JOIN tenants t ON i.tenant_id = t.id
          JOIN users u ON t.user_id = u.id
          JOIN units un ON i.unit_id = un.id
          JOIN properties prop ON un.property_id = prop.id
          WHERE prop.landlord_id = ?
          ORDER BY p.payment_date DESC";
$stmt = $db->prepare($query);
$stmt->execute([$landlord_id]);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate payment statistics
$total_payments = count($payments);
$total_revenue = array_sum(array_map(function($payment) { 
    return $payment['payment_status'] == 'completed' ? $payment['amount'] : 0; 
}, $payments));
$monthly_revenue = array_sum(array_map(function($payment) { 
    return ($payment['payment_status'] == 'completed' && date('Y-m') == date('Y-m', strtotime($payment['paid_date']))) ? $payment['amount'] : 0; 
}, $payments));
$average_payment = $total_payments > 0 ? $total_revenue / $total_payments : 0;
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
                <p>Landlord Portal</p>
            </div>
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="properties.php">My Properties</a></li>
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
                <h1>Payment History</h1>
                <div class="user-menu">
                    <span>Total Revenue: Ksh <?php echo number_format($total_revenue, 2); ?></span>
                </div>
            </div>

            <!-- Payment Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_payments; ?></div>
                    <div class="stat-label">Total Payments</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">Ksh <?php echo number_format($total_revenue, 2); ?></div>
                    <div class="stat-label">Total Revenue</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">Ksh <?php echo number_format($monthly_revenue, 2); ?></div>
                    <div class="stat-label">This Month</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">Ksh <?php echo number_format($average_payment, 2); ?></div>
                    <div class="stat-label">Average Payment</div>
                </div>
            </div>

            <!-- Payments Table -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">All Payments</h3>
                    <div class="filter-options">
                        <select id="paymentFilter" onchange="filterPayments()">
                            <option value="">All Status</option>
                            <option value="completed">Completed</option>
                            <option value="pending">Pending</option>
                            <option value="failed">Failed</option>
                        </select>
                        <select id="dateFilter" onchange="filterPayments()">
                            <option value="">All Time</option>
                            <option value="today">Today</option>
                            <option value="week">This Week</option>
                            <option value="month">This Month</option>
                        </select>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table" id="paymentsTable">
                        <thead>
                            <tr>
                                <th>Payment ID</th>
                                <th>Tenant & Property</th>
                                <th>Unit</th>
                                <th>Amount</th>
                                <th>Payment Date</th>
                                <th>Transaction Ref</th>
                                <th>Status</th>
                                <th>Receipt</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $payment): ?>
                            <tr data-status="<?php echo $payment['payment_status']; ?>" data-date="<?php echo date('Y-m-d', strtotime($payment['paid_date'])); ?>">
                                <td>#PMT-<?php echo str_pad($payment['id'], 4, '0', STR_PAD_LEFT); ?></td>
                                <td>
                                    <div><strong><?php echo htmlspecialchars($payment['tenant_name']); ?></strong></div>
                                    <div class="text-muted"><?php echo htmlspecialchars($payment['property_name']); ?></div>
                                </td>
                                <td><?php echo htmlspecialchars($payment['unit_number']); ?></td>
                                <td>
                                    <strong>Ksh <?php echo number_format($payment['amount'], 2); ?></strong>
                                    <?php if ($payment['amount'] < $payment['amount_due']): ?>
                                    <div class="text-warning">
                                        <small>Partial payment</small>
                                    </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo date('M j, Y g:i A', strtotime($payment['paid_date'])); ?>
                                </td>
                                <td>
                                    <code><?php echo $payment['transaction_ref'] ?: 'N/A'; ?></code>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $payment['payment_status'] == 'completed' ? 'paid' : 'pending'; ?>">
                                        <?php echo ucfirst($payment['payment_status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <button class="btn btn-primary btn-sm" onclick="generateReceipt(<?php echo $payment['id']; ?>)">
                                        Download
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>

                            <?php if (empty($payments)): ?>
                            <tr>
                                <td colspan="8" class="text-center">
                                    <div class="empty-state-sm">
                                        <div class="empty-icon">💰</div>
                                        <p>No payments found</p>
                                    </div>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Recent Payment Activity -->
            <div class="grid-2-col">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Recent Payment Activity</h3>
                    </div>
                    <div class="activity-list">
                        <?php 
                        $recent_payments = array_slice($payments, 0, 5);
                        foreach ($recent_payments as $payment): 
                        ?>
                        <div class="activity-item">
                            <div class="activity-icon">
                                <?php echo $payment['payment_status'] == 'completed' ? '✅' : '⏳'; ?>
                            </div>
                            <div class="activity-content">
                                <p class="activity-desc">
                                    <?php echo htmlspecialchars($payment['tenant_name']); ?> paid 
                                    Ksh <?php echo number_format($payment['amount'], 2); ?>
                                </p>
                                <p class="activity-meta">
                                    <?php echo date('M j, g:i A', strtotime($payment['paid_date'])); ?> • 
                                    <?php echo htmlspecialchars($payment['property_name']); ?>
                                </p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Payment Summary</h3>
                    </div>
                    <div class="payment-summary">
                        <div class="summary-item">
                            <span class="summary-label">Total Completed Payments</span>
                            <span class="summary-value">
                                <?php echo count(array_filter($payments, function($p) { return $p['payment_status'] == 'completed'; })); ?>
                            </span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Pending Payments</span>
                            <span class="summary-value">
                                <?php echo count(array_filter($payments, function($p) { return $p['payment_status'] == 'pending'; })); ?>
                            </span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Failed Payments</span>
                            <span class="summary-value">
                                <?php echo count(array_filter($payments, function($p) { return $p['payment_status'] == 'failed'; })); ?>
                            </span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Success Rate</span>
                            <span class="summary-value text-success">
                                <?php 
                                $completed = count(array_filter($payments, function($p) { return $p['payment_status'] == 'completed'; }));
                                echo $total_payments > 0 ? round(($completed / $total_payments) * 100) : 0; ?>%
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../js/landlord.js"></script>
    <script>
    function filterPayments() {
        const statusFilter = document.getElementById('paymentFilter').value;
        const dateFilter = document.getElementById('dateFilter').value;
        const rows = document.querySelectorAll('#paymentsTable tbody tr');
        const today = new Date().toISOString().split('T')[0];
        
        rows.forEach(row => {
            const status = row.getAttribute('data-status');
            const paymentDate = row.getAttribute('data-date');
            
            let dateMatch = true;
            if (dateFilter === 'today') {
                dateMatch = paymentDate === today;
            } else if (dateFilter === 'week') {
                const oneWeekAgo = new Date();
                oneWeekAgo.setDate(oneWeekAgo.getDate() - 7);
                dateMatch = paymentDate >= oneWeekAgo.toISOString().split('T')[0];
            } else if (dateFilter === 'month') {
                const oneMonthAgo = new Date();
                oneMonthAgo.setMonth(oneMonthAgo.getMonth() - 1);
                dateMatch = paymentDate >= oneMonthAgo.toISOString().split('T')[0];
            }
            
            const statusMatch = !statusFilter || status === statusFilter;
            
            if (statusMatch && dateMatch) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    function generateReceipt(paymentId) {
        // In a real app, this would generate and download a receipt
        alert('Receipt for payment #' + paymentId + ' would be generated and downloaded.');
    }
    </script>
</body>
</html>