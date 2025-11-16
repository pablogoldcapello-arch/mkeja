<?php
// public/landlord/reports.php
require_once '../../src/config/config.php';
require_once '../../src/config/database.php';

if ($_SESSION['user_role'] != 'landlord') {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();
$landlord_id = $_SESSION['user_id'];

// Get financial reports
$monthly_revenue = $db->query("
    SELECT YEAR(p.payment_date) as year, MONTH(p.payment_date) as month, 
           SUM(p.amount) as revenue, COUNT(p.id) as payment_count
    FROM payments p
    JOIN invoices i ON p.invoice_id = i.id
    JOIN tenants t ON i.tenant_id = t.id
    JOIN units u ON t.unit_id = u.id
    JOIN properties prop ON u.property_id = prop.id
    WHERE p.status = 'completed' AND prop.landlord_id = $landlord_id
    GROUP BY YEAR(p.payment_date), MONTH(p.payment_date)
    ORDER BY year DESC, month DESC
    LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);

$property_performance = $db->query("
    SELECT p.name as property_name, 
           COUNT(DISTINCT u.id) as total_units,
           COUNT(DISTINCT t.id) as occupied_units,
           SUM(pm.amount) as total_revenue,
           COUNT(DISTINCT pm.id) as total_payments
    FROM properties p
    LEFT JOIN units u ON p.id = u.property_id
    LEFT JOIN tenants t ON u.id = t.unit_id
    LEFT JOIN invoices i ON t.id = i.tenant_id
    LEFT JOIN payments pm ON i.id = pm.invoice_id AND pm.status = 'completed'
    WHERE p.landlord_id = $landlord_id
    GROUP BY p.id
    ORDER BY total_revenue DESC
")->fetchAll(PDO::FETCH_ASSOC);

$tenant_reliability = $db->query("
    SELECT u.name as tenant_name, un.unit_number, p.name as property_name,
           ar.score as arrears_score,
           COUNT(i.id) as total_invoices,
           COUNT(CASE WHEN i.status = 'paid' THEN 1 END) as paid_invoices,
           COUNT(CASE WHEN i.status = 'overdue' THEN 1 END) as overdue_invoices
    FROM tenants t
    JOIN users u ON t.user_id = u.id
    JOIN units un ON t.unit_id = un.id
    JOIN properties p ON un.property_id = p.id
    LEFT JOIN arrears_scores ar ON t.id = ar.tenant_id AND ar.month = YEAR(CURRENT_DATE())
    LEFT JOIN invoices i ON t.id = i.tenant_id
    WHERE p.landlord_id = $landlord_id
    GROUP BY t.id
    ORDER BY ar.score DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// Calculate overall statistics
$overall_stats = $db->query("
    SELECT 
        COUNT(DISTINCT p.id) as total_properties,
        COUNT(DISTINCT u.id) as total_units,
        COUNT(DISTINCT t.id) as total_tenants,
        COALESCE(SUM(pm.amount), 0) as total_revenue,
        COUNT(DISTINCT pm.id) as total_payments
    FROM properties p
    LEFT JOIN units u ON p.id = u.property_id
    LEFT JOIN tenants t ON u.id = t.unit_id
    LEFT JOIN invoices i ON t.id = i.tenant_id
    LEFT JOIN payments pm ON i.id = pm.invoice_id AND pm.status = 'completed'
    WHERE p.landlord_id = $landlord_id
")->fetch(PDO::FETCH_ASSOC);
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
                <p>Landlord Portal</p>
            </div>
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="properties.php">My Properties</a></li>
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
                <h1>Financial Reports & Analytics</h1>
                <div class="user-menu">
                    <button class="btn btn-primary" onclick="window.print()">Print Reports</button>
                    <button class="btn btn-success" onclick="exportReports()">Export to Excel</button>
                </div>
            </div>

            <!-- Overall Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $overall_stats['total_properties']; ?></div>
                    <div class="stat-label">Properties</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $overall_stats['total_units']; ?></div>
                    <div class="stat-label">Total Units</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $overall_stats['total_tenants']; ?></div>
                    <div class="stat-label">Tenants</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">Ksh <?php echo number_format($overall_stats['total_revenue'], 2); ?></div>
                    <div class="stat-label">Total Revenue</div>
                </div>
            </div>

            <!-- Monthly Revenue Chart -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Monthly Revenue Trend</h3>
                </div>
                <div class="chart-container">
                    <div class="revenue-chart">
                        <?php 
                        $max_revenue = max(array_map(function($item) { return $item['revenue']; }, $monthly_revenue));
                        foreach (array_reverse($monthly_revenue) as $revenue): 
                            $height = $max_revenue > 0 ? ($revenue['revenue'] / $max_revenue) * 100 : 0;
                        ?>
                        <div class="chart-bar">
                            <div class="bar-label">
                                <?php echo date('M Y', mktime(0, 0, 0, $revenue['month'], 1, $revenue['year'])); ?>
                            </div>
                            <div class="bar-container">
                                <div class="bar-fill" style="height: <?php echo $height; ?>%">
                                    <span class="bar-value">Ksh <?php echo number_format($revenue['revenue'], 0); ?></span>
                                </div>
                            </div>
                            <div class="bar-meta">
                                <?php echo $revenue['payment_count']; ?> payments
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
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Property</th>
                                    <th>Units</th>
                                    <th>Occupied</th>
                                    <th>Revenue</th>
                                    <th>Occupancy</th>
                                    <th>Performance</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($property_performance as $property): 
                                    $occupancy_rate = $property['total_units'] > 0 ? ($property['occupied_units'] / $property['total_units']) * 100 : 0;
                                    $avg_revenue_per_unit = $property['occupied_units'] > 0 ? $property['total_revenue'] / $property['occupied_units'] : 0;
                                ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($property['property_name']); ?></strong></td>
                                    <td><?php echo $property['total_units']; ?></td>
                                    <td><?php echo $property['occupied_units']; ?></td>
                                    <td>Ksh <?php echo number_format($property['total_revenue'], 2); ?></td>
                                    <td><?php echo number_format($occupancy_rate, 1); ?>%</td>
                                    <td>
                                        <span class="performance-badge performance-<?php echo getPerformanceLevel($occupancy_rate); ?>">
                                            <?php echo getPerformanceText($occupancy_rate); ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Top Tenants -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Top Tenants by Reliability</h3>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Tenant</th>
                                    <th>Unit</th>
                                    <th>Score</th>
                                    <th>Paid/Total</th>
                                    <th>Rate</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($tenant_reliability as $tenant): 
                                    $payment_rate = $tenant['total_invoices'] > 0 ? ($tenant['paid_invoices'] / $tenant['total_invoices']) * 100 : 100;
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($tenant['tenant_name']); ?></td>
                                    <td><?php echo htmlspecialchars($tenant['unit_number']); ?></td>
                                    <td>
                                        <span class="arrears-score score-<?php echo getScoreClass($tenant['arrears_score']); ?>">
                                            <?php echo $tenant['arrears_score'] ?? 'N/A'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo $tenant['paid_invoices']; ?>/<?php echo $tenant['total_invoices']; ?></td>
                                    <td><?php echo number_format($payment_rate, 1); ?>%</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Financial Summary -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Financial Summary</h3>
                </div>
                <div class="financial-summary">
                    <div class="summary-grid">
                        <div class="summary-card">
                            <h4>This Month</h4>
                            <div class="summary-amount">
                                Ksh <?php 
                                $current_month = date('Y-m');
                                $month_revenue = array_sum(array_map(function($item) use ($current_month) {
                                    $item_month = $item['year'] . '-' . str_pad($item['month'], 2, '0', STR_PAD_LEFT);
                                    return $item_month == $current_month ? $item['revenue'] : 0;
                                }, $monthly_revenue));
                                echo number_format($month_revenue, 2);
                                ?>
                            </div>
                            <div class="summary-change">
                                <?php
                                $last_month = date('Y-m', strtotime('last month'));
                                $last_month_revenue = array_sum(array_map(function($item) use ($last_month) {
                                    $item_month = $item['year'] . '-' . str_pad($item['month'], 2, '0', STR_PAD_LEFT);
                                    return $item_month == $last_month ? $item['revenue'] : 0;
                                }, $monthly_revenue));
                                $change = $last_month_revenue > 0 ? (($month_revenue - $last_month_revenue) / $last_month_revenue) * 100 : 0;
                                $change_class = $change >= 0 ? 'text-success' : 'text-danger';
                                $change_icon = $change >= 0 ? '↗' : '↘';
                                ?>
                                <span class="<?php echo $change_class; ?>">
                                    <?php echo $change_icon; ?> <?php echo number_format(abs($change), 1); ?>%
                                </span>
                                from last month
                            </div>
                        </div>
                        
                        <div class="summary-card">
                            <h4>Average Rent</h4>
                            <div class="summary-amount">
                                Ksh <?php
                                $avg_rent = $overall_stats['total_units'] > 0 ? $overall_stats['total_revenue'] / $overall_stats['total_units'] : 0;
                                echo number_format($avg_rent, 2);
                                ?>
                            </div>
                            <div class="summary-meta">per unit</div>
                        </div>
                        
                        <div class="summary-card">
                            <h4>Collection Rate</h4>
                            <div class="summary-amount">
                                <?php
                                $total_invoices = $db->query("
                                    SELECT COUNT(*) as total 
                                    FROM invoices i
                                    JOIN tenants t ON i.tenant_id = t.id
                                    JOIN units u ON t.unit_id = u.id
                                    JOIN properties p ON u.property_id = p.id
                                    WHERE p.landlord_id = $landlord_id
                                ")->fetch(PDO::FETCH_ASSOC)['total'];
                                $paid_invoices = $db->query("
                                    SELECT COUNT(*) as paid 
                                    FROM invoices i
                                    JOIN tenants t ON i.tenant_id = t.id
                                    JOIN units u ON t.unit_id = u.id
                                    JOIN properties p ON u.property_id = p.id
                                    WHERE p.landlord_id = $landlord_id AND i.status = 'paid'
                                ")->fetch(PDO::FETCH_ASSOC)['paid'];
                                $collection_rate = $total_invoices > 0 ? ($paid_invoices / $total_invoices) * 100 : 0;
                                echo number_format($collection_rate, 1); ?>%
                            </div>
                            <div class="summary-meta">invoices paid</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../js/landlord.js"></script>
    <script>
    function exportReports() {
        alert('Report export functionality would be implemented with Excel export library.');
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

function getPerformanceLevel($rate) {
    if ($rate >= 90) return 'excellent';
    if ($rate >= 75) return 'good';
    if ($rate >= 60) return 'fair';
    return 'poor';
}

function getPerformanceText($rate) {
    if ($rate >= 90) return 'Excellent';
    if ($rate >= 75) return 'Good';
    if ($rate >= 60) return 'Fair';
    return 'Needs Attention';
}
?>