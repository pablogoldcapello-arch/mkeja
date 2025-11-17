<?php
// public/tenant/payments.php
require_once '../../src/config/config.php';
require_once '../../src/config/database.php';

if ($_SESSION['user_role'] != 'tenant') {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];

// Get tenant's payment history
$query = "SELECT p.*, i.amount_due, i.due_date, un.unit_number, 
          p.name as property_name, p.status as payment_status,
          p.payment_date as paid_date, p.transaction_ref,
          p.mpesa_receipt
          FROM payments p
          JOIN invoices i ON p.invoice_id = i.id
          JOIN tenants t ON i.tenant_id = t.id
          JOIN units un ON i.unit_id = un.id
          JOIN properties p ON un.property_id = p.id
          WHERE t.user_id = ?
          ORDER BY p.payment_date DESC";

$stmt = $db->prepare($query);
$stmt->execute([$user_id]);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate payment statistics
$total_payments = count($payments);
$total_paid = array_sum(array_map(function($payment) { 
    return $payment['payment_status'] == 'completed' ? $payment['amount'] : 0; 
}, $payments));
$successful_payments = count(array_filter($payments, function($p) { 
    return $p['payment_status'] == 'completed'; 
}));
$success_rate = $total_payments > 0 ? ($successful_payments / $total_payments) * 100 : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment History - M~Keja</title>
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>M~Keja</h2>
                <p>Tenant Portal</p>
            </div>
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="invoices.php">My Invoices</a></li>
                    <li><a href="payments.php" class="active">Payment History</a></li>
                    <li><a href="receipts.php">Receipts</a></li>
                    <li><a href="profile.php">Profile</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>Payment History</h1>
                <div class="user-menu">
                    <span>Total Paid: Ksh <?php echo number_format($total_paid, 2); ?></span>
                </div>
            </div>

            <!-- Payment Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_payments; ?></div>
                    <div class="stat-label">Total Payments</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $successful_payments; ?></div>
                    <div class="stat-label">Successful</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">Ksh <?php echo number_format($total_paid, 2); ?></div>
                    <div class="stat-label">Total Amount</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo number_format($success_rate, 1); ?>%</div>
                    <div class="stat-label">Success Rate</div>
                </div>
            </div>

            <!-- Payments Table -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">All Payments</h3>
                    <div class="filter-options">
                        <select id="statusFilter" onchange="filterPayments()">
                            <option value="">All Status</option>
                            <option value="completed">Completed</option>
                            <option value="pending">Pending</option>
                            <option value="failed">Failed</option>
                        </select>
                        <select id="dateFilter" onchange="filterPayments()">
                            <option value="">All Time</option>
                            <option value="month">This Month</option>
                            <option value="quarter">Last 3 Months</option>
                            <option value="year">This Year</option>
                        </select>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table" id="paymentsTable">
                        <thead>
                            <tr>
                                <th>Payment ID</th>
                                <th>Invoice Period</th>
                                <th>Amount Paid</th>
                                <th>Invoice Amount</th>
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
                                <td><?php echo date('F Y', strtotime($payment['due_date'])); ?></td>
                                <td>
                                    <strong>Ksh <?php echo number_format($payment['amount'], 2); ?></strong>
                                    <?php if ($payment['amount'] < $payment['amount_due']): ?>
                                    <div class="text-warning">
                                        <small>Partial payment</small>
                                    </div>
                                    <?php endif; ?>
                                </td>
                                <td>Ksh <?php echo number_format($payment['amount_due'], 2); ?></td>
                                <td>
                                    <?php echo date('M j, Y g:i A', strtotime($payment['paid_date'])); ?>
                                </td>
                                <td>
                                    <code class="transaction-ref"><?php echo $payment['transaction_ref'] ?: 'N/A'; ?></code>
                                    <?php if ($payment['mpesa_receipt']): ?>
                                    <br><small>M-Pesa: <?php echo $payment['mpesa_receipt']; ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $payment['payment_status'] == 'completed' ? 'paid' : 'pending'; ?>">
                                        <?php echo ucfirst($payment['payment_status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($payment['payment_status'] == 'completed'): ?>
                                    <button class="btn btn-primary btn-sm" onclick="downloadReceipt(<?php echo $payment['id']; ?>)">
                                        Download
                                    </button>
                                    <?php else: ?>
                                    <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>

                            <?php if (empty($payments)): ?>
                            <tr>
                                <td colspan="8" class="text-center">
                                    <div class="empty-state-sm">
                                        <div class="empty-icon">💰</div>
                                        <p>No payments found</p>
                                        <a href="invoices.php" class="btn btn-primary btn-sm">View Invoices</a>
                                    </div>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Payment Summary -->
            <div class="grid-2-col">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Payment Summary</h3>
                    </div>
                    <div class="payment-summary">
                        <div class="summary-item">
                            <span class="summary-label">Total Payments Made</span>
                            <span class="summary-value"><?php echo $total_payments; ?></span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Successful Payments</span>
                            <span class="summary-value text-success"><?php echo $successful_payments; ?></span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Failed Payments</span>
                            <span class="summary-value text-danger">
                                <?php echo count(array_filter($payments, function($p) { return $p['payment_status'] == 'failed'; })); ?>
                            </span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Pending Payments</span>
                            <span class="summary-value text-warning">
                                <?php echo count(array_filter($payments, function($p) { return $p['payment_status'] == 'pending'; })); ?>
                            </span>
                        </div>
                    </div>
                </div>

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
                                    Payment of Ksh <?php echo number_format($payment['amount'], 2); ?> 
                                    for <?php echo date('F Y', strtotime($payment['due_date'])); ?>
                                </p>
                                <p class="activity-meta">
                                    <?php echo date('M j, g:i A', strtotime($payment['paid_date'])); ?> • 
                                    <?php echo ucfirst($payment['payment_status']); ?>
                                </p>
                            </div>
                        </div>
                        <?php endforeach; ?>

                        <?php if (empty($recent_payments)): ?>
                        <div class="text-center text-muted">
                            <p>No recent payments</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../js/tenant.js"></script>
    <script>
    function filterPayments() {
        const statusFilter = document.getElementById('statusFilter').value;
        const dateFilter = document.getElementById('dateFilter').value;
        const rows = document.querySelectorAll('#paymentsTable tbody tr');
        const today = new Date();
        
        rows.forEach(row => {
            const status = row.getAttribute('data-status');
            const paymentDate = new Date(row.getAttribute('data-date'));
            
            let dateMatch = true;
            if (dateFilter === 'month') {
                const oneMonthAgo = new Date();
                oneMonthAgo.setMonth(oneMonthAgo.getMonth() - 1);
                dateMatch = paymentDate >= oneMonthAgo;
            } else if (dateFilter === 'quarter') {
                const threeMonthsAgo = new Date();
                threeMonthsAgo.setMonth(threeMonthsAgo.getMonth() - 3);
                dateMatch = paymentDate >= threeMonthsAgo;
            } else if (dateFilter === 'year') {
                const oneYearAgo = new Date();
                oneYearAgo.setFullYear(oneYearAgo.getFullYear() - 1);
                dateMatch = paymentDate >= oneYearAgo;
            }
            
            const statusMatch = !statusFilter || status === statusFilter;
            
            if (statusMatch && dateMatch) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    function downloadReceipt(paymentId) {
        // In a real app, this would generate and download a receipt
        window.open(`receipt.php?payment_id=${paymentId}`, '_blank');
    }
    </script>
</body>
</html>