<?php
// public/tenant/dashboard.php
require_once '../../src/config/config.php';
require_once '../../src/config/database.php';
require_once '../../src/models/Invoice.php';

// Check if user is tenant
if ($_SESSION['user_role'] != 'tenant') {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();
$invoice = new Invoice($db);

// Get tenant's invoices
$tenant_id = 1; // In real app, get from session
$stmt = $invoice->getByTenant($tenant_id);
$invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tenant Dashboard - M~Keja</title>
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
                    <li><a href="dashboard.php" class="active">Dashboard</a></li>
                    <li><a href="invoices.php">My Invoices</a></li>
                    <li><a href="payments.php">Payment History</a></li>
                    <li><a href="receipts.php">Receipts</a></li>
                    <li><a href="profile.php">Profile</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>My Dashboard</h1>
                <div class="user-menu">
                    <span>Welcome, <?php echo $_SESSION['user_name']; ?></span>
                </div>
            </div>

            <!-- Current Invoice -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Current Rent Invoice</h3>
                </div>
                <?php if (count($invoices) > 0): ?>
                    <?php $current_invoice = $invoices[0]; ?>
                    <div class="invoice-details">
                        <div class="invoice-amount">
                            <h2>Ksh <?php echo number_format($current_invoice['amount_due'], 2); ?></h2>
                            <p>Due: <?php echo date('F j, Y', strtotime($current_invoice['due_date'])); ?></p>
                        </div>
                        <div class="invoice-meta">
                            <p><strong>Unit:</strong> <?php echo htmlspecialchars($current_invoice['unit_number']); ?></p>
                            <p><strong>Property:</strong> <?php echo htmlspecialchars($current_invoice['property_name']); ?></p>
                            <p><strong>Status:</strong> 
                                <span class="badge badge-<?php echo $current_invoice['status']; ?>">
                                    <?php echo ucfirst($current_invoice['status']); ?>
                                </span>
                            </p>
                        </div>
                        <?php if ($current_invoice['status'] == 'pending'): ?>
                        <button class="btn btn-primary" onclick="payRent(<?php echo $current_invoice['id']; ?>)">
                            Pay Rent Now
                        </button>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <p>No current invoices.</p>
                <?php endif; ?>
            </div>

            <!-- Recent Invoices -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Rent History</h3>
                </div>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Month</th>
                            <th>Amount</th>
                            <th>Due Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($invoices as $inv): ?>
                        <tr>
                            <td><?php echo date('F Y', strtotime($inv['due_date'])); ?></td>
                            <td>Ksh <?php echo number_format($inv['amount_due'], 2); ?></td>
                            <td><?php echo date('M j, Y', strtotime($inv['due_date'])); ?></td>
                            <td>
                                <span class="badge badge-<?php echo $inv['status']; ?>">
                                    <?php echo ucfirst($inv['status']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($inv['status'] == 'pending'): ?>
                                <button class="btn btn-primary btn-sm" 
                                        onclick="payRent(<?php echo $inv['id']; ?>)">
                                    Pay
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="../js/payments.js"></script>
</body>
</html>