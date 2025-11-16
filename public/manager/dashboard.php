<?php
// public/manager/dashboard.php
require_once '../../src/config/config.php';
require_once '../../src/config/database.php';

if ($_SESSION['user_role'] != 'manager') {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Get dashboard stats
$query = "SELECT 
    (SELECT COUNT(*) FROM properties) as total_properties,
    (SELECT COUNT(*) FROM units) as total_units,
    (SELECT COUNT(*) FROM tenants) as total_tenants,
    (SELECT COUNT(*) FROM invoices WHERE status = 'overdue') as overdue_invoices,
    (SELECT COUNT(*) FROM invoices WHERE status = 'paid' AND MONTH(payment_date) = MONTH(CURRENT_DATE())) as paid_this_month,
    (SELECT SUM(amount) FROM payments WHERE status = 'completed' AND MONTH(payment_date) = MONTH(CURRENT_DATE())) as monthly_revenue";

$stmt = $db->prepare($query);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get recent activities
$query = "SELECT 
    'payment' as type, p.payment_date as date, u.name as user_name, 
    CONCAT('Payment received - Ksh ', p.amount) as description
    FROM payments p
    JOIN invoices i ON p.invoice_id = i.id
    JOIN tenants t ON i.tenant_id = t.id
    JOIN users u ON t.user_id = u.id
    WHERE p.status = 'completed'
    UNION ALL
    SELECT 
    'invoice' as type, i.created_at as date, u.name as user_name,
    CONCAT('Invoice generated - Ksh ', i.amount_due) as description
    FROM invoices i
    JOIN tenants t ON i.tenant_id = t.id
    JOIN users u ON t.user_id = u.id
    ORDER BY date DESC
    LIMIT 10";

$activities = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Dashboard - M~Keja</title>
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
                    <li><a href="dashboard.php" class="active">Dashboard</a></li>
                    <li><a href="properties.php">Properties</a></li>
                    <li><a href="units.php">Units</a></li>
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
                <h1>Manager Dashboard</h1>
                <div class="user-menu">
                    <span>Welcome, <?php echo $_SESSION['user_name']; ?></span>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total_properties']; ?></div>
                    <div class="stat-label">Properties</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total_units']; ?></div>
                    <div class="stat-label">Total Units</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total_tenants']; ?></div>
                    <div class="stat-label">Tenants</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['overdue_invoices']; ?></div>
                    <div class="stat-label">Overdue</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['paid_this_month']; ?></div>
                    <div class="stat-label">Paid This Month</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">Ksh <?php echo number_format($stats['monthly_revenue'] ?? 0, 2); ?></div>
                    <div class="stat-label">Monthly Revenue</div>
                </div>
            </div>

            <div class="grid-2-col">
                <!-- Recent Activities -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Recent Activities</h3>
                    </div>
                    <div class="activity-list">
                        <?php foreach ($activities as $activity): ?>
                        <div class="activity-item">
                            <div class="activity-icon">
                                <?php echo $activity['type'] == 'payment' ? '💰' : '📄'; ?>
                            </div>
                            <div class="activity-content">
                                <p class="activity-desc"><?php echo $activity['description']; ?></p>
                                <p class="activity-meta">
                                    <?php echo $activity['user_name']; ?> • 
                                    <?php echo date('M j, g:i A', strtotime($activity['date'])); ?>
                                </p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Quick Actions</h3>
                    </div>
                    <div class="quick-actions">
                        <a href="properties.php?action=create" class="btn btn-primary btn-full">Add New Property</a>
                        <a href="units.php?action=create" class="btn btn-primary btn-full">Add New Unit</a>
                        <a href="tenants.php?action=create" class="btn btn-primary btn-full">Add New Tenant</a>
                        <a href="invoices.php?action=create" class="btn btn-primary btn-full">Generate Invoice</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>