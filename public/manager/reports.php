<?php
// public/manager/reports.php
require_once '../../src/config/config.php';
require_once '../../src/config/database.php';

if ($_SESSION['user_role'] != 'manager') {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Get report data
$monthly_revenue = $db->query("
    SELECT YEAR(payment_date) as year, MONTH(payment_date) as month, 
           SUM(amount) as revenue
    FROM payments 
    WHERE status = 'completed'
    GROUP BY YEAR(payment_date), MONTH(payment_date)
    ORDER BY year DESC, month DESC
    LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);

$property_performance = $db->query("
    SELECT p.name as property_name, 
           COUNT(DISTINCT un.id) as total_units,
           COUNT(DISTINCT t.id) as occupied_units,
           SUM(pm.amount) as total_revenue
    FROM properties p
    LEFT JOIN units un ON p.id = un.property_id
    LEFT JOIN tenants t ON un.id = t.unit_id
    LEFT JOIN invoices i ON t.id = i.tenant_id
    LEFT JOIN payments pm ON i.id = pm.invoice_id AND pm.status = 'completed'
    GROUP BY p.id
    ORDER BY total_revenue DESC
")->fetchAll(PDO::FETCH_ASSOC);

$tenant_reliability = $db->query("
    SELECT u.name as tenant_name, un.unit_number, p.name as property_name,
           ar.score as arrears_score,
           COUNT(i.id) as total_invoices,
           COUNT(CASE WHEN i.status = 'paid' THEN 1 END) as paid_invoices
    FROM tenants t
    JOIN users u ON t.user_id = u.id
    JOIN units un ON t.unit_id = un.id
    JOIN properties p ON un.property_id = p.id
    LEFT JOIN arrears_scores ar ON t.id = ar.tenant_id AND ar.month = YEAR(CURRENT_DATE())
    LEFT JOIN invoices i ON t.id = i.tenant_id
    GROUP BY t.id
    ORDER BY ar.score DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - M~Keja</title>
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
                    <li><a href="payments.php">Payments</a></li>
                    <li><a href="reports.php" class="active">Reports</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>Reports & Analytics</h1>
                <div class="user-menu">
                    <button class="btn btn-primary" onclick="window.print()">Print Reports</button>
                    <button class="btn btn-success" onclick="exportToExcel()">Export to Excel</button>
                </div>
            </div>

            <!-- Monthly Revenue Chart -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Monthly Revenue Trend</h3>
                </div>
                <div class="chart-container">
                    <div class="revenue-chart">
                        <?php foreach (array_reverse($monthly_revenue) as $revenue): ?>
                        <div class="chart-bar">
                            <div class="bar-label">
                                <?php echo date('M Y', mktime(0, 0, 0, $revenue['month'], 1, $revenue['year'])); ?>
                            </div>
                            <div class="bar-container">
                                <div class="bar-fill" style="height: <?php echo min(($revenue['revenue'] / 100000) * 100, 100); ?>%">
                                    <span class="bar-value">Ksh <?php echo number_format($revenue['revenue'], 0); ?></span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="grid-2-col">
                <!-- Property Performance -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Property Performance</h3>
                    </div>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Property</th>
                                <th>Units</th>
                                <th>Occupied</th>
                                <th>Revenue</th>
                                <th>Occupancy Rate</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($property_performance as $property): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($property['property_name']); ?></td>
                                <td><?php echo $property['total_units']; ?></td>
                                <td><?php echo $property['occupied_units']; ?></td>
                                <td>Ksh <?php echo number_format($property['total_revenue'] ?? 0, 2); ?></td>
                                <td>
                                    <?php 
                                    $rate = $property['total_units'] > 0 ? ($property['occupied_units'] / $property['total_units']) * 100 : 0;
                                    echo number_format($rate, 1) . '%';
                                    ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Tenant Reliability -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Top Tenants by Reliability</h3>
                    </div>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Tenant</th>
                                <th>Unit</th>
                                <th>Arrears Score</th>
                                <th>Payment Rate</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tenant_reliability as $tenant): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($tenant['tenant_name']); ?></td>
                                <td><?php echo htmlspecialchars($tenant['unit_number']); ?></td>
                                <td>
                                    <span class="arrears-score score-<?php echo getScoreClass($tenant['arrears_score']); ?>">
                                        <?php echo $tenant['arrears_score'] ?? 'N/A'; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php 
                                    $paymentRate = $tenant['total_invoices'] > 0 ? ($tenant['paid_invoices'] / $tenant['total_invoices']) * 100 : 100;
                                    echo number_format($paymentRate, 1) . '%';
                                    ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Overdue Analysis -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Overdue Analysis</h3>
                </div>
                <div class="overdue-stats">
                    <?php
                    $overdue_query = "SELECT 
                        COUNT(*) as total_overdue,
                        SUM(amount_due) as total_amount,
                        AVG(DATEDIFF(CURRENT_DATE, due_date)) as avg_days_late
                        FROM invoices 
                        WHERE status = 'overdue'";
                    $overdue_stats = $db->query($overdue_query)->fetch(PDO::FETCH_ASSOC);
                    ?>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $overdue_stats['total_overdue'] ?? 0; ?></div>
                            <div class="stat-label">Overdue Invoices</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number">Ksh <?php echo number_format($overdue_stats['total_amount'] ?? 0, 2); ?></div>
                            <div class="stat-label">Total Overdue Amount</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number"><?php echo number_format($overdue_stats['avg_days_late'] ?? 0, 1); ?></div>
                            <div class="stat-label">Avg Days Late</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../js/manager.js"></script>
    <script>
    function exportToExcel() {
        // Simple table export (in real app, use a library like SheetJS)
        alert('Export functionality would be implemented with a proper Excel export library.');
    }
    </script>
</body>
</html>

<?php
function getScoreClass($score) {
    if ($score === null) return 'na';
    if ($score >= 80) return 'excellent';
    if ($score >= 60) return 'good';
    if ($score >= 40) return 'fair';
    return 'poor';
}
?>